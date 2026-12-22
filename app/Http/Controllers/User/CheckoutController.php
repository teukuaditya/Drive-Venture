<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutAddressRequest;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Support\AddressFormatter;
use App\Support\CheckoutNormalizer;
use App\Support\CheckoutShippingQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    // Menangani GET request untuk menampilkan halaman checkout
    public function index()
    {
        // Ambil data cart untuk user yang sedang login
        $selectedItemIds = request('cartItems') ? explode(',', request('cartItems')) : [];
        $cartItems = Cart::whereIn('id', $selectedItemIds)
            ->where('user_id', Auth::id())
            ->with('product')
            ->get();

        // Hitung total cart
        $cartTotal = $cartItems->sum(function ($item) {
            return $item->product->price * $item->quantity;
        });

        // Parsing alamat disatukan lewat AddressFormatter (temuan audit T1)
        $parsed = AddressFormatter::parse(Auth::user()->address);

        // Kirim data ke view
        return view('pages.user.checkout.index', array_merge($parsed, [
            'cartItems' => $cartItems,
            'cartTotal' => $cartTotal,
        ]));
    }

    // Menangani POST request untuk memproses data checkout
    public function store(CheckoutAddressRequest $request)
    {
        $data = $request->validated();

        // Update address user (format seragam lewat AddressFormatter)
        Auth::user()->update([
            'address' => AddressFormatter::format($data),
        ]);

        return redirect()->route('user.checkout.index')->with('success', 'Address updated successfully.');
    }

    /**
     * Menyimpan transaksi setelah pembayaran dari popup Midtrans.
     *
     * PENTING (temuan audit K2): harga & total TIDAK dibaca dari request.
     * Server menghitung ulang dari database produk agar tidak bisa dimanipulasi.
     */
    public function createTransaction(Request $request)
    {
        try {
            $items = $request->input('items', []);
            if (empty($items) || ! is_array($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Items tidak ditemukan di request.',
                ], 422);
            }

            $productIds = collect($items)->pluck('id')->unique()->values()->all();
            $cartItems = Cart::where('user_id', Auth::id())
                ->whereIn('product_id', $productIds)
                ->get();

            $address = AddressFormatter::parse(Auth::user()->address);

            // 3. SIMPAN TRANSAKSI + DETAIL + UPDATE STOK (DALAM DB TRANSACTION)
            DB::beginTransaction();

            $existing = Transaction::where('order_id', $request->order_id)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->user_id !== (int) Auth::id()) {
                    DB::rollBack();

                    return response()->json(['success' => false, 'message' => 'Order tidak valid.'], 403);
                }
                // Idempotent: transaksi sudah dibuat (mis. reservasi saat snap token).
                // Jangan decrement stok lagi.
                $existing->snap_token = $request->snap_token ?: $existing->snap_token;
                $existing->payment_type = CheckoutNormalizer::paymentType($request->payment_type ?: $existing->payment_type);
                $existing->save();
                Cart::where('user_id', Auth::id())->whereIn('product_id', $productIds)->delete();
                DB::commit();

                return response()->json([
                    'success' => true,
                    'order_id' => $existing->order_id,
                    'message' => 'Transaction already exists',
                ]);
            }

            /**
             * KUNCI BARIS (temuan audit T3): lockForUpdate mencegah oversell
             * ketika dua request membeli item terakhir bersamaan.
             */
            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 1. VALIDASI STOK + hitung ulang gross_amount dari database
            $grossAmount = 0;
            $lines = [];
            foreach ($items as $item) {
                $productId = $item['id'] ?? null;
                $qty = (int) ($item['quantity'] ?? 0);

                if (! $productId || $qty <= 0) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => 'Data item tidak valid.',
                    ], 422);
                }

                /** @var \App\Models\Product|null $product */
                $product = $products->get($productId);

                if (! $product) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => "Produk dengan ID {$productId} tidak ditemukan.",
                    ], 404);
                }

                $requestedSize = $item['size'] ?? $item['product_size'] ?? null;
                $cartMatch = $cartItems->first(function ($c) use ($productId, $requestedSize) {
                    if ((int) $c->product_id !== (int) $productId) {
                        return false;
                    }
                    if ($requestedSize !== null && $requestedSize !== '') {
                        return (string) $c->size === (string) $requestedSize;
                    }

                    return true;
                });
                $variant = $cartMatch?->size ?? ($requestedSize ?: null);
                $variant = ($variant === '' || $variant === null) ? null : (string) $variant;

                $product->loadMissing(['category', 'sizeStocks']);
                $requiresSize = $product->hasSizeOptions();
                if ($requiresSize && ! $variant) {
                    DB::rollBack();

                    return response()->json(['success' => false, 'message' => "Pilih ukuran untuk produk '{$product->title}' terlebih dahulu."], 422);
                }

                $availableStock = $product->stockForSize($variant);
                if ($availableStock < $qty) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => "Stok untuk produk '{$product->title}'".($variant ? " ukuran {$variant}" : '')." tidak mencukupi. Sisa stok: {$availableStock}",
                    ], 422);
                }

                // Harga diambil dari DATABASE, bukan dari payload client (K2)
                $price = (int) $product->price;
                $grossAmount += $price * $qty;

                $lines[] = ['product' => $product, 'qty' => $qty, 'price' => $price, 'variant' => $variant];
            }

            // 2. GROSS AMOUNT dihitung server-side (item DB + ongkir dari quote tersimpan)
            $courier = strtolower(trim((string) $request->input('courier', '')));
            $courierService = strtolower(trim((string) $request->input('courier_service', '')));
            $shippingCost = 0;
            if ($courier !== '' || $courierService !== '') {
                $resolvedShipping = \App\Services\CheckoutService::resolveShipping(
                    $courier,
                    $courierService,
                    collect($lines)->map(fn ($l) => ['id' => $l['product']->id, 'qty' => $l['qty']])->all()
                );
                if (! $resolvedShipping['ok']) {
                    DB::rollBack();

                    return response()->json([
                        'success' => false,
                        'message' => $resolvedShipping['message'] ?? 'Ongkir tidak valid.',
                    ], 422);
                }
                $shippingCost = (int) $resolvedShipping['cost'];
            }
            $couponCode = Coupon::normalizeCode($request->input('coupon_code', ''));
            $discount = 0;
            if ($couponCode !== '') {
                $coupon = Coupon::findUsableByCode($couponCode, $grossAmount, forUpdate: true);
                if (! $coupon) {
                    DB::rollBack();

                    return response()->json(['success' => false, 'message' => 'Kupon tidak valid atau tidak dapat digunakan.'], 422);
                }
                $discount = $coupon->discountFor($grossAmount);
            }

            $storedGross = \App\Services\CheckoutService::calculateGrandTotal($grossAmount, $shippingCost, $discount);

            $minOrder = (int) Setting::getValue('min_order_amount', 0);
            $minOrderCheck = \App\Services\CheckoutService::validateMinimumOrder($grossAmount, $shippingCost, $discount, $minOrder);
            if (! $minOrderCheck['ok']) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => $minOrderCheck['message'],
                ], 422);
            }

            $transaction = Transaction::create([
                'order_id' => $request->order_id,
                'user_id' => Auth::id(),
                'gross_amount' => $storedGross,
                'subtotal_items' => $grossAmount,
                'shipping_cost' => $shippingCost,
                'discount' => $discount,
                'coupon_code' => $couponCode !== '' ? $couponCode : null,
                'service_fee' => 0,
                'grand_total' => $storedGross,
                'is_cost_estimated' => false,
                'payment_type' => CheckoutNormalizer::paymentType($request->payment_type),
                // Status selalu dimulai dari "pending" — PERUBAHAN hanya boleh
                // dilakukan webhook Midtrans yang tervarifikasi (temuan audit K1)
                'transaction_status' => 'pending',
                'transaction_time' => now(),
                'customer_name' => $request->customer_name,
                'recipient_name' => $address['recipient_name'] ?? $request->customer_name,
                'recipient_phone' => $address['recipient_phone'] ?? null,
                'shipping_address' => $address['street_address'] ?? null,
                'shipping_city' => $address['destination_name'] ?? null,
                'shipping_province' => null,
                'shipping_postal_code' => null,
                'courier' => CheckoutNormalizer::courier($courier),
                'courier_service' => $courierService !== '' ? strtoupper($courierService) : $request->courier_service,
                'snap_token' => $request->snap_token,
            ]);

            // Hapus produk dari cart user
            Cart::where('user_id', Auth::id())
                ->whereIn('product_id', $productIds)
                ->delete();

            if ($couponCode !== '' && $discount > 0) {
                $affected = Coupon::where('code', $couponCode)->where(function ($q) {
                    $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
                })->increment('used_count');
                if ($affected === 0) {
                    DB::rollBack();

                    return response()->json(['success' => false, 'message' => 'Kupon sudah habis atau tidak dapat digunakan.'], 422);
                }
            }

            // Simpan detail transaksi + update stok produk
            foreach ($lines as $line) {
                $product = $line['product'];
                $qty = $line['qty'];
                $price = $line['price'];
                $image = $product->primaryImagePath();

                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->title ?? 'Produk dihapus',
                    'product_image' => is_string($image) ? $image : null,
                    'variant' => $line['variant'] ?: null,
                    'quantity' => $qty,
                    'price' => $price,
                    'subtotal' => $qty * $price,
                ]);

                $variant = $line['variant'] ?: null;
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
                    $sizeRow->decrement('stock', $qty);
                }
                $product->decrement('stock', $qty);
            }

            $transaction->logStatus('payment', null, 'pending', 'system', 'Transaksi dibuat saat checkout.');
            $transaction->logStatus('shipping', null, $transaction->shipping_status, 'system', 'Status pengiriman awal (menunggu pembayaran).');

            DB::commit();
            session()->forget('checkout_shipping_quote');

            return response()->json([
                'success' => true,
                'order_id' => $transaction->order_id,
                'message' => 'Transaction created successfully',
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Order ID sudah pernah dipakai. Coba lagi.',
            ], 409);
        } catch (\Throwable $e) {
            DB::rollBack();

            // Detail error hanya ke log — JANGAN bocor ke client (temuan audit S5)
            Log::error('createTransaction error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan transaksi. Coba lagi.',
            ], 500);
        }
    }

    public function applyCoupon(Request $request)
    {
        $code = Coupon::normalizeCode($request->input('coupon_code', ''));
        $subtotal = max(0, (int) $request->input('subtotal', 0));
        if ($code === '') {
            return response()->json(['success' => false, 'message' => 'Kode kupon wajib diisi.'], 422);
        }
        $coupon = Coupon::findUsableByCode($code, $subtotal);
        if (! $coupon) {
            return response()->json(['success' => false, 'message' => 'Kupon tidak valid atau tidak dapat digunakan.'], 422);
        }
        $discount = $coupon->discountFor($subtotal);

        return response()->json([
            'success' => true,
            'coupon_code' => $coupon->code,
            'discount' => $discount,
            'message' => 'Kupon berhasil diterapkan.',
        ]);
    }
}
