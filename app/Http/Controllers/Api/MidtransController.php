<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionStatusLog;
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
     * Generate Snap Token dari Midtrans
     */
    public function getSnapToken(Request $request)
    {
        // Cek server key
        if (empty(Config::$serverKey)) {
            return response()->json([
                'error' => 'ServerKey is missing or invalid.',
            ], 500);
        }

        // ===========================
        // Ambil data dasar dari request
        // ===========================
        $orderId = $request->input('order_id');
        $grossAmount = (int) $request->input('gross_amount');
        $customer = $request->input('customer_details', []);

        if (! $orderId || ! $grossAmount || empty($customer)) {
            return response()->json([
                'error' => 'Missing required parameters (order_id / gross_amount / customer_details).',
                'debug' => [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                    'customer_details' => $customer,
                ],
            ], 400);
        }

        // ===========================
        //  Ambil items dengan aman & hitung ulang harga dari database (K2)
        // ===========================
        $items = $request->input('items', []);

        if (! is_array($items) || empty($items)) {
            return response()->json([
                'error' => 'Invalid items format (must be non-empty array)',
            ], 422);
        }

        // Pastikan request berasal dari user yang login dan item milik cart-nya.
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
                return response()->json([
                    'error' => 'Item checkout tidak valid atau tidak sesuai keranjang.',
                ], 422);
            }
        }

        $productIds = collect($items)->pluck('id')->filter()->unique()->values()->all();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $itemDetails = [];
        $calculatedItemsTotal = 0;

        foreach ($items as $item) {
            $productId = $item['id'] ?? null;
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $product = $products->get($productId);

            // Gunakan harga asli dari database untuk mencegah price tampering (K2)
            $price = $product ? (int) $product->price : (int) ($item['price'] ?? 0);
            $name = $product ? trim($product->brand.' - '.$product->title.(! empty($item['product_size']) ? ' - '.$item['product_size'] : ''))
                             : trim(($item['product_brand'] ?? '').' - '.($item['product_title'] ?? ''));

            $itemDetails[] = [
                'id' => (string) ($productId ?? 'unknown'),
                'quantity' => $qty,
                'name' => mb_substr($name, 0, 50),
                'price' => $price,
            ];

            $calculatedItemsTotal += ($price * $qty);
        }

        // ===========================
        //  Tambah Ongkir (server-side dari quote tersimpan)
        // ===========================
        $courier = strtolower(trim((string) $request->input('courier', '')));
        $service = strtolower(trim((string) $request->input('service', '')));
        $shippingCost = 0;

        if ($courier !== '' || $service !== '') {
            $quote = session('checkout_shipping_quote');
            $quoteOk = is_array($quote)
                && ($quote['courier'] ?? '') === $courier
                && isset($quote['services'][$service])
                && (int) ($quote['created_at'] ?? 0) >= now()->subHours(2)->timestamp;

            $cartSignature = sha1(collect($items)->map(function ($item) {
                $pid = $item['id'] ?? null;
                $qty = max(1, (int) ($item['quantity'] ?? 1));

                return $pid.':'.$qty;
            })->sort()->implode('|'));
            if ($quoteOk && ! empty($quote['cart_signature']) && $quote['cart_signature'] !== $cartSignature) {
                $quoteOk = false;
            }

            if (! $quoteOk) {
                return response()->json([
                    'error' => 'Quote ongkir tidak valid/kadaluarsa. Silakan pilih layanan pengiriman lagi.',
                ], 422);
            }

            $shippingCost = max(0, (int) ($quote['services'][$service]['cost_raw'] ?? 0));
            $itemDetails[] = [
                'id' => 'shipping',
                'quantity' => 1,
                'name' => mb_substr('Shipping ('.strtoupper($courier).' - '.strtoupper($service).')', 0, 50),
                'price' => $shippingCost,
            ];
        }

        // Total gross amount yang diverifikasi di server
        $verifiedGrossAmount = $calculatedItemsTotal + $shippingCost;

        $minOrder = (int) Setting::getValue('min_order_amount', 0);
        if ($minOrder > 0 && $verifiedGrossAmount < $minOrder) {
            return response()->json([
                'error' => 'Minimum pembelian adalah Rp '.number_format($minOrder, 0, ',', '.').'.',
            ], 422);
        }

        // ===========================
        //  Build payload ke Midtrans
        // ===========================
        $finishUrl = url('/user/orders/order-history');

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $verifiedGrossAmount,
            ],
            'customer_details' => [
                'first_name' => $user->name ?? ($customer['first_name'] ?? ''),
                'email' => $user->email ?? ($customer['email'] ?? ''),
                'phone' => $user->phone ?? ($customer['phone'] ?? ''),
            ],
            'item_details' => $itemDetails,
            'callbacks' => [
                'finish' => $finishUrl,
                'unfinish' => $finishUrl,
                'error' => $finishUrl,
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);

            return response()->json([
                'token' => $snapToken,
            ]);
        } catch (\Exception $e) {
            $message = $e->getMessage();

            Log::error('Midtrans getSnapToken error', [
                'message' => $message,
                'params' => $params,
            ]);

            $isUnauthorized = str_contains($message, '401')
                || str_contains(strtolower($message), 'unauthorized');

            if ($isUnauthorized) {
                return response()->json([
                    'error' => 'Kunci Midtrans ditolak (401 Unauthorized). Salin ulang Server Key & Client Key dari Midtrans Dashboard > Settings > Access Keys, lalu perbarui MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env dan jalankan: php artisan config:clear. Jika IP Whitelist aktif, tambahkan IP publik server atau nonaktifkan untuk sandbox.',
                ], 500);
            }

            return response()->json([
                'error' => 'Gagal membuat Snap Token: '.$message,
            ], 500);
        }
    }

    /**
     * Callback dari Midtrans (notifikasi server-to-server)
     */
    public function handleMidtransCallback(Request $request)
    {
        Log::info('Midtrans Callback Received:', ['data' => $request->all()]);

        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');
        // Temuan audit K5: baca lewat config, BUKAN env() (rusak setelah config:cache)
        $serverKey = config('midtrans.server_key');
        $signatureSecretKey = config('midtrans.signature_key') ?: $serverKey;

        // ===========================
        //  Validasi signature (mendukung Signature Secret Key & Server Key)
        // ===========================
        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$signatureSecretKey);
        $fallbackSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if ($signatureKey !== $expectedSignature && $signatureKey !== $fallbackSignature) {
            Log::warning('Invalid Signature Key:', ['order_id' => $orderId]);

            return response()->json([
                'error' => 'Invalid Signature Key',
            ], 403);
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
            $transaction->payment_type = $request->input('payment_type') ?: $transaction->payment_type;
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
                if (empty($transaction->gross_amount)) {
                    $transaction->gross_amount = $grossAmount;
                }
            }

            if ($settled) {
                $transaction->transaction_status = Transaction::PAYMENT_SETTLEMENT;
                $paidAt = $request->input('settlement_time') ?: $request->input('transaction_time');
                $transaction->paid_at = $transaction->paid_at ?: ($paidAt ? now()->parse($paidAt) : now());
            } elseif (in_array($newStatus, Transaction::TERMINAL_PAYMENT_FAILURES, true)) {
                if (! in_array($oldStatus, array_merge(Transaction::TERMINAL_PAYMENT_FAILURES, [Transaction::PAYMENT_SETTLEMENT]), true)) {
                    foreach ($transaction->details as $detail) {
                        if ($detail->product) {
                            $detail->product->increment('stock', $detail->quantity);
                        }
                    }
                    Log::info('Stock restored because payment failed/expired.', ['order_id' => $orderId]);
                }
                $transaction->transaction_status = $newStatus;
                $transaction->shipping_status = Transaction::SHIPPING_DIBATALKAN;
                $transaction->delivered_at = null;
            } elseif ($newStatus === Transaction::PAYMENT_PENDING && $oldStatus !== Transaction::PAYMENT_SETTLEMENT) {
                $transaction->transaction_status = $newStatus;
            }

            $transaction->save();

            if ($oldStatus !== $transaction->transaction_status) {
                TransactionStatusLog::create([
                    'transaction_id' => $transaction->id,
                    'type' => 'payment',
                    'old_status' => $oldStatus,
                    'new_status' => $transaction->transaction_status,
                    'actor' => 'midtrans',
                    'note' => 'Callback Midtrans: '.$newStatus,
                ]);
            }
            if ($oldShipping !== $transaction->shipping_status) {
                TransactionStatusLog::create([
                    'transaction_id' => $transaction->id,
                    'type' => 'shipping',
                    'old_status' => $oldShipping,
                    'new_status' => $transaction->shipping_status,
                    'actor' => 'midtrans',
                    'note' => 'Pengiriman dibatalkan karena pembayaran '.$transaction->transaction_status.'.',
                ]);
            }
        });

        Log::info('Transaction updated successfully', [
            'order_id' => $orderId,
            'old_status' => $oldStatus,
            'new_status' => $transaction->fresh()->transaction_status,
        ]);

        return response()->json(['success' => 'Transaction status updated successfully']);
    }
}
