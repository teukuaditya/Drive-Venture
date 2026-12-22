<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\MidtransSignature;
use App\Support\AddressFormatter;
use App\Support\CheckoutNormalizer;
use App\Support\CheckoutShippingQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransController extends Controller
{
    public function __construct()
    {
        // Temuan audit K5: kredensial dibaca lewat config (cacheable),
        // BUKAN env() langsung yang mengembalikan null setelah config:cache.
        // Nilai aktual diambil dari .env — dijadikan aman karena config sudah
        // meng-merge via config/midtrans.php.
        Config::$serverKey = config('midtrans.server_key');
        Config::$clientKey = config('midtrans.client_key');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    /**
     * Generate Snap Token dari Midtrans.
     * Membuat/reservasi transaksi pending + mengunci stok secara atomik agar
     * dua checkout bersamaan tidak bisa oversell stok terakhir.
     */
    public function getSnapToken(Request $request)
    {
        if (empty(Config::$serverKey)) {
            return response()->json(['error' => 'ServerKey is missing or invalid.'], 500);
        }

        $orderId = $request->input('order_id');
        $grossAmount = (int) $request->input('gross_amount');
        $customer = $request->input('customer_details', []);
        $items = $request->input('items', []);

        if (! $orderId || ! $grossAmount || empty($customer)) {
            return response()->json([
                'error' => 'Missing required parameters (order_id / gross_amount / customer_details).',
            ], 400);
        }
        if (! is_array($items) || empty($items)) {
            return response()->json(['error' => 'Invalid items format (must be non-empty array)'], 422);
        }

        $user = $request->user() ?? Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        $productIds = collect($items)->pluck('id')->filter()->unique()->values()->all();
        $cartItems = Cart::where('user_id', $user->id)
            ->whereIn('product_id', $productIds)
            ->get()
            ->keyBy('product_id');

        foreach ($items as $item) {
            $productId = $item['id'] ?? null;
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $cartItem = $cartItems->get($productId);
            if (! $cartItem || $qty > (int) $cartItem->quantity) {
                return response()->json(['error' => 'Item checkout tidak valid atau tidak sesuai keranjang.'], 422);
            }
        }

        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');
        $itemDetails = [];
        $calculatedItemsTotal = 0;
        $lines = [];
        foreach ($items as $item) {
            $productId = $item['id'] ?? null;
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $product = $products->get($productId);
            $price = $product ? (int) $product->price : (int) ($item['price'] ?? 0);
            $name = $product
                ? trim($product->brand.' - '.$product->title.(! empty($item['product_size']) ? ' - '.$item['product_size'] : ''))
                : trim(($item['product_brand'] ?? '').' - '.($item['product_title'] ?? ''));
            $itemDetails[] = [
                'id' => (string) ($productId ?? 'unknown'),
                'quantity' => $qty,
                'name' => mb_substr($name, 0, 50),
                'price' => $price,
            ];
            $calculatedItemsTotal += ($price * $qty);
            $lines[] = ['product_id' => $productId, 'qty' => $qty, 'price' => $price, 'size' => $item['product_size'] ?? null];
        }

        $shipping = $this->resolveShippingQuote($request, $items);
        if (isset($shipping['error'])) {
            return $shipping['error'];
        }
        $shippingCost = $shipping['cost'];
        if ($shipping['item']) {
            $itemDetails[] = $shipping['item'];
        }

        $couponCode = Coupon::normalizeCode($request->input('coupon_code', ''));
        $discount = 0;
        if ($couponCode !== '') {
            $coupon = Coupon::findUsableByCode($couponCode, $calculatedItemsTotal);
            if (! $coupon) {
                return response()->json(['error' => 'Kupon tidak valid atau tidak dapat digunakan.'], 422);
            }
            $discount = $coupon->discountFor($calculatedItemsTotal);
            if ($discount > 0) {
                $itemDetails[] = [
                    'id' => 'DISCOUNT',
                    'quantity' => 1,
                    'name' => 'Discount '.$couponCode,
                    'price' => -$discount,
                ];
            }
        }

        $verifiedGrossAmount = \App\Services\CheckoutService::calculateGrandTotal($calculatedItemsTotal, $shippingCost, $discount);
        $minOrder = (int) Setting::getValue('min_order_amount', 0);
        $minOrderCheck = \App\Services\CheckoutService::validateMinimumOrder($calculatedItemsTotal, $shippingCost, $discount, $minOrder);
        if (! $minOrderCheck['ok']) {
            return response()->json(['error' => $minOrderCheck['message']], 422);
        }

        $courier = strtolower(trim((string) $request->input('courier', '')));
        $service = strtolower(trim((string) $request->input('service', '')));
        $address = AddressFormatter::parse($user->address);
        $paymentType = CheckoutNormalizer::paymentType($request->input('payment_type'));
        $customerName = $user->name ?? ($customer['first_name'] ?? null);

        // Reserve stock + create pending transaction atomically (idempotent by order_id).
        $reservation = DB::transaction(function () use ($orderId, $user, $productIds, $lines, $calculatedItemsTotal, $shippingCost, $discount, $couponCode, $verifiedGrossAmount, $courier, $service, $address, $paymentType, $customerName) {
            $existing = Transaction::with('details')->where('order_id', $orderId)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->user_id !== (int) $user->id) {
                    return ['error' => response()->json(['error' => 'Order ID sudah digunakan.'], 409)];
                }
                if ($existing->isPaid()) {
                    return ['error' => response()->json(['error' => 'Transaksi sudah dibayar.'], 409)];
                }
                if ($existing->isTerminalPaymentFailure()) {
                    return ['error' => response()->json(['error' => 'Transaksi sudah berakhir. Silakan buat pesanan baru.'], 409)];
                }
                // Pending existing: reuse, do not decrement stock again.
                if (! empty($existing->snap_token)) {
                    return ['transaction' => $existing, 'created' => false, 'reuse_token' => $existing->snap_token];
                }

                return ['transaction' => $existing, 'created' => false];
            }

            $lockedProducts = Product::with(['category', 'sizeStocks'])->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
            $cartItems = Cart::where('user_id', $user->id)->whereIn('product_id', $productIds)->get();
            $detailRows = [];
            foreach ($lines as $line) {
                $product = $lockedProducts->get($line['product_id']);
                if (! $product) {
                    return ['error' => response()->json(['error' => 'Produk tidak ditemukan.'], 404)];
                }
                $variant = ($line['size'] ?? null);
                $cartMatch = $cartItems->first(function ($c) use ($line, $variant) {
                    if ((int) $c->product_id !== (int) $line['product_id']) {
                        return false;
                    }
                    if ($variant !== null && $variant !== '') {
                        return (string) $c->size === (string) $variant;
                    }

                    return true;
                });
                if (($variant === null || $variant === '') && $cartMatch?->size) {
                    $variant = $cartMatch->size;
                }
                $variant = ($variant === '' || $variant === null) ? null : (string) $variant;
                if ($product->hasSizeOptions() && ! $variant) {
                    return ['error' => response()->json(['error' => "Pilih ukuran untuk produk '{$product->title}' terlebih dahulu."], 422)];
                }
                $availableStock = $product->stockForSize($variant);
                if ($availableStock < $line['qty']) {
                    return ['error' => response()->json([
                        'error' => "Stok untuk produk '{$product->title}'".($variant ? " ukuran {$variant}" : '')." tidak mencukupi. Sisa stok: {$availableStock}",
                    ], 422)];
                }
                $detailRows[] = ['product' => $product, 'qty' => $line['qty'], 'price' => $line['price'], 'variant' => $variant];
            }

            if ($couponCode !== '' && $discount > 0) {
                $affected = Coupon::where('code', $couponCode)->where(function ($q) {
                    $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
                })->increment('used_count');
                if ($affected === 0) {
                    return ['error' => response()->json(['error' => 'Kupon sudah habis atau tidak dapat digunakan.'], 422)];
                }
            }

            $transaction = Transaction::create([
                'order_id' => $orderId,
                'user_id' => $user->id,
                'gross_amount' => $verifiedGrossAmount,
                'subtotal_items' => $calculatedItemsTotal,
                'shipping_cost' => $shippingCost,
                'discount' => $discount,
                'coupon_code' => $couponCode !== '' ? $couponCode : null,
                'service_fee' => 0,
                'grand_total' => $verifiedGrossAmount,
                'is_cost_estimated' => false,
                'payment_type' => $paymentType,
                'transaction_status' => Transaction::PAYMENT_PENDING,
                'transaction_time' => now(),
                'customer_name' => $customerName,
                'recipient_name' => $address['recipient_name'] ?? ($user->name ?? null),
                'recipient_phone' => $address['recipient_phone'] ?? null,
                'shipping_address' => $address['street_address'] ?? null,
                'shipping_city' => $address['destination_name'] ?? null,
                'shipping_province' => null,
                'shipping_postal_code' => null,
                'courier' => CheckoutNormalizer::courier($courier),
                'courier_service' => $service !== '' ? strtoupper($service) : null,
            ]);

            foreach ($detailRows as $row) {
                $product = $row['product'];
                $image = $product->primaryImagePath();
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->title ?? 'Produk dihapus',
                    'product_image' => is_string($image) ? $image : null,
                    'variant' => $row['variant'],
                    'quantity' => $row['qty'],
                    'price' => $row['price'],
                    'subtotal' => $row['qty'] * $row['price'],
                ]);
                $variant = $row['variant'] ?: null;
                $sizeRowQuery = \App\Models\ProductSizeStock::where('product_id', $product->id);
                if ($variant === null) {
                    $sizeRowQuery->whereNull('size');
                } else {
                    $sizeRowQuery->where('size', $variant);
                }
                $sizeRow = $sizeRowQuery->lockForUpdate()->first();
                if (! $sizeRow && $variant !== null) {
                    $sizeRow = \App\Models\ProductSizeStock::where('product_id', $product->id)->whereNull('size')->lockForUpdate()->first();
                }
                if ($sizeRow) {
                    $sizeRow->decrement('stock', $row['qty']);
                }
                $product->decrement('stock', $row['qty']);
            }

            Cart::where('user_id', $user->id)->whereIn('product_id', $productIds)->delete();
            $transaction->logStatus('payment', null, Transaction::PAYMENT_PENDING, 'system', 'Transaksi pending dibuat dan stok direservasi saat snap token.');
            $transaction->logStatus('shipping', null, $transaction->shipping_status, 'system', 'Status pengiriman awal (menunggu pembayaran).');

            return ['transaction' => $transaction, 'created' => true];
        });

        if (isset($reservation['error'])) {
            return $reservation['error'];
        }

        $transaction = $reservation['transaction'];
        $createdReservation = $reservation['created'];
        if (! empty($reservation['reuse_token'])) {
            return response()->json(['token' => $reservation['reuse_token']]);
        }

        $finishUrl = url('/user/orders/order-history');
        $params = [
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $verifiedGrossAmount],
            'customer_details' => [
                'first_name' => $user->name ?? ($customer['first_name'] ?? ''),
                'email' => $user->email ?? ($customer['email'] ?? ''),
                'phone' => $user->phone ?? ($customer['phone'] ?? ''),
            ],
            'item_details' => $itemDetails,
            'callbacks' => ['finish' => $finishUrl, 'unfinish' => $finishUrl, 'error' => $finishUrl],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
            $transaction->snap_token = $snapToken;
            $transaction->save();

            return response()->json(['token' => $snapToken]);
        } catch (\Exception $e) {
            $message = $e->getMessage();
            Log::error('Midtrans getSnapToken error', ['message' => $message, 'order_id' => $orderId]);

            // Lepaskan reservasi hanya jika transaksi baru dibuat oleh request ini dan masih pending.
            if ($createdReservation) {
                DB::transaction(function () use ($orderId) {
                    $tx = Transaction::with(['details.product'])->where('order_id', $orderId)->lockForUpdate()->first();
                    if ($tx && $tx->transaction_status === Transaction::PAYMENT_PENDING && ! $tx->isPaid()) {
                        $tx->restoreDetailStock();
                        if ($tx->coupon_code) {
                            Coupon::where('code', $tx->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
                        }
                        $tx->transaction_status = Transaction::PAYMENT_FAILURE;
                        $tx->shipping_status = Transaction::SHIPPING_DIBATALKAN;
                        $tx->save();
                        $tx->logStatus('payment', Transaction::PAYMENT_PENDING, Transaction::PAYMENT_FAILURE, 'system', 'Gagal membuat Snap Token; reservasi stok dilepas.');
                    }
                });
            }

            $isUnauthorized = str_contains($message, '401') || str_contains(strtolower($message), 'unauthorized');
            if ($isUnauthorized) {
                return response()->json(['error' => 'Kunci Midtrans ditolak (401 Unauthorized). Salin ulang Server Key & Client Key dari Midtrans Dashboard > Settings > Access Keys, lalu perbarui MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env dan jalankan: php artisan config:clear.'], 500);
            }

            return response()->json(['error' => 'Gagal membuat Snap Token: '.$message], 500);
        }
    }

    /**
     * Callback dari Midtrans (notifikasi server-to-server)
     */
    public function handleMidtransCallback(Request $request)
    {
        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');

        Log::info('Midtrans callback received', [
            'order_id' => $orderId,
            'transaction_status' => $request->input('transaction_status'),
            'status_code' => $statusCode,
            'payment_type' => $request->input('payment_type'),
            'fraud_status' => $request->input('fraud_status'),
        ]);

        // Temuan audit K5: baca lewat config, BUKAN env() (rusak setelah config:cache)
        if (! MidtransSignature::isValid($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Midtrans callback invalid signature', ['order_id' => $orderId]);

            return response()->json(['error' => 'Invalid Signature Key'], 403);
        }

        $transaction = Transaction::with(['details.product'])->where('order_id', $orderId)->first();

        if (! $transaction) {
            Log::error('Transaction not found', ['order_id' => $orderId]);

            return response()->json(['error' => 'Transaction not found'], 404);
        }

        $oldStatus = (string) $transaction->transaction_status;
        $newStatus = (string) $request->input('transaction_status');

        if ($oldStatus === Transaction::PAYMENT_SETTLEMENT) {
            Log::info('Transaction already settled, skipping update.', ['order_id' => $orderId]);

            return response()->json(['success' => 'Transaction is already settled']);
        }

        DB::transaction(function () use ($orderId, $request, $newStatus, $grossAmount) {
            $settled = in_array($newStatus, [Transaction::PAYMENT_SETTLEMENT, Transaction::PAYMENT_CAPTURE], true);
            if ($newStatus === Transaction::PAYMENT_CAPTURE && $request->input('fraud_status') === 'challenge') {
                $settled = false;
            }
            $transaction = Transaction::with(['details.product'])->where('order_id', $orderId)->lockForUpdate()->first();
            if (! $transaction) {
                return;
            }

            $oldStatus = (string) $transaction->transaction_status;
            if ($oldStatus === Transaction::PAYMENT_SETTLEMENT) {
                return;
            }
            $oldShipping = $transaction->shipping_status;

            // Metadata pembayaran terverifikasi
            $transaction->payment_gateway_transaction_id = $request->input('transaction_id') ?: $transaction->payment_gateway_transaction_id;
            $normalizedPaymentType = \App\Support\CheckoutNormalizer::paymentType((string) $request->input('payment_type', ''));
            $transaction->payment_type = $normalizedPaymentType ?: $transaction->payment_type;
            $transaction->payment_metadata = [
                'transaction_id' => $request->input('transaction_id'),
                'order_id' => $request->input('order_id'),
                'transaction_status' => $request->input('transaction_status'),
                'status_code' => $request->input('status_code'),
                'payment_type' => $request->input('payment_type'),
                'gross_amount' => $request->input('gross_amount'),
                'fraud_status' => $request->input('fraud_status'),
                'settlement_time' => $request->input('settlement_time'),
                'transaction_time' => $request->input('transaction_time'),
                'expiry_time' => $request->input('expiry_time'),
                'currency' => $request->input('currency'),
                'received_at' => now()->toIso8601String(),
            ];

            if ((int) $transaction->gross_amount !== (int) $grossAmount) {
                Log::warning('Midtrans callback gross_amount mismatch', [
                    'order_id' => $orderId,
                    'expected' => $transaction->gross_amount,
                    'received' => $grossAmount,
                ]);
                if (! empty($transaction->gross_amount)) {
                    abort(422, 'Gross amount mismatch.');
                }
                $transaction->gross_amount = $grossAmount;
            }

            $paidAt = $request->input('settlement_time') ?: $request->input('transaction_time');
            $transaction->save();
            $transaction->applyVerifiedPaymentStatus($newStatus, $settled, 'midtrans', 'Callback Midtrans: '.$newStatus, $paidAt);
        });

        Log::info('Transaction updated successfully', [
            'order_id' => $orderId,
            'old_status' => $oldStatus,
            'new_status' => $transaction->fresh()->transaction_status,
        ]);

        return response()->json(['success' => 'Transaction status updated successfully']);
    }

    private function resolveShippingQuote(Request $request, array $items): array
    {
        $courier = strtolower(trim((string) $request->input('courier', '')));
        $service = strtolower(trim((string) $request->input('service', '')));

        $resolved = \App\Services\CheckoutService::resolveShipping(
            $courier,
            $service,
            collect($items)->map(fn ($item) => ['id' => $item['id'] ?? null, 'qty' => $item['quantity'] ?? 1])->all()
        );

        if (! $resolved['ok']) {
            return ['error' => response()->json(['error' => $resolved['message'] ?? 'Ongkir tidak valid.'], 422)];
        }

        $shippingCost = (int) $resolved['cost'];
        if ($shippingCost <= 0) {
            return ['cost' => 0, 'item' => null];
        }

        return [
            'cost' => $shippingCost,
            'item' => [
                'id' => 'shipping',
                'quantity' => 1,
                'name' => mb_substr('Shipping ('.strtoupper($courier).' - '.strtoupper($service).')', 0, 50),
                'price' => $shippingCost,
            ],
        ];
    }
}
