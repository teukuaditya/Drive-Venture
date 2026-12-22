<?php

namespace App\Services;

use App\Support\CheckoutShippingQuote;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\ProductSizeStock;

class CheckoutService
{
    /**
     * Resolve shipping quote and return a normalized result.
     *
     * @param array<int, array{id:mixed,qty:mixed}> $items
     * @return array{ok:bool,cost:int,message:?string}
     */
    public static function resolveShipping(string $courier, string $service, array $items): array
    {
        $courier = strtolower(trim($courier));
        $service = strtolower(trim($service));

        if ($courier === '' && $service === '') {
            return ['ok' => true, 'cost' => 0, 'message' => null];
        }

        $quote = CheckoutShippingQuote::resolve(
            $courier,
            $service,
            collect($items)->map(fn ($item) => ['id' => $item['id'] ?? null, 'qty' => $item['qty'] ?? $item['quantity'] ?? 1])->all()
        );

        if (! ($quote['ok'] ?? false)) {
            return ['ok' => false, 'cost' => 0, 'message' => $quote['message'] ?? 'Ongkir tidak valid.'];
        }

        return ['ok' => true, 'cost' => (int) ($quote['cost'] ?? 0), 'message' => null];
    }

    public static function calculateGrandTotal(int $itemsTotal, int $shippingCost, int $discount): int
    {
        return max(0, $itemsTotal + $shippingCost - $discount);
    }

    /**
     * @return array{ok:bool,message:?string}
     */
    public static function validateMinimumOrder(int $itemsTotal, int $shippingCost, int $discount, int $minOrder): array
    {
        $total = self::calculateGrandTotal($itemsTotal, $shippingCost, $discount);
        if ($minOrder > 0 && $total < $minOrder) {
            return [
                'ok' => false,
                'message' => 'Minimum pembelian adalah Rp '.number_format($minOrder, 0, ',', '.').'.',
            ];
        }

        return ['ok' => true, 'message' => null];
    }

    /**
     * Resolve a coupon code and discount amount.
     *
     * @return array{ok:bool,coupon_code:?string,discount:int,message:?string}
     */
    public static function resolveCouponDiscount(?string $couponCode, int $itemsTotal, bool $forUpdate = false): array
    {
        $couponCode = \App\Models\Coupon::normalizeCode($couponCode ?? '');
        if ($couponCode === '') {
            return ['ok' => true, 'coupon_code' => null, 'discount' => 0, 'message' => null];
        }

        $coupon = \App\Models\Coupon::findUsableByCode($couponCode, $itemsTotal, $forUpdate);
        if (! $coupon) {
            return [
                'ok' => false,
                'coupon_code' => $couponCode,
                'discount' => 0,
                'message' => 'Kupon tidak valid atau tidak dapat digunakan.',
            ];
        }

        return [
            'ok' => true,
            'coupon_code' => $couponCode,
            'discount' => $coupon->discountFor($itemsTotal),
            'message' => null,
        ];
    }

    /**
     * Atomically increment coupon usage if applicable.
     *
     * @return array{ok:bool,message:?string}
     */
    public static function reserveCoupon(?string $couponCode, int $discount): array
    {
        $couponCode = \App\Models\Coupon::normalizeCode($couponCode ?? '');
        if ($couponCode === '' || $discount <= 0) {
            return ['ok' => true, 'message' => null];
        }

        $affected = \App\Models\Coupon::where('code', $couponCode)->where(function ($q) {
            $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
        })->increment('used_count');

        if ($affected === 0) {
            return ['ok' => false, 'message' => 'Kupon sudah habis atau tidak dapat digunakan.'];
        }

        return ['ok' => true, 'message' => null];
    }

    /**
     * Build a normalized transaction payload for checkout creation.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function buildTransactionPayload(array $data): array
    {
        $couponCode = \App\Models\Coupon::normalizeCode((string) ($data['coupon_code'] ?? ''));

        return [
            'order_id' => $data['order_id'],
            'user_id' => $data['user_id'],
            'gross_amount' => (int) $data['gross_amount'],
            'subtotal_items' => (int) $data['subtotal_items'],
            'shipping_cost' => (int) ($data['shipping_cost'] ?? 0),
            'discount' => (int) ($data['discount'] ?? 0),
            'coupon_code' => $couponCode !== '' ? $couponCode : null,
            'service_fee' => (int) ($data['service_fee'] ?? 0),
            'grand_total' => (int) $data['grand_total'],
            'is_cost_estimated' => (bool) ($data['is_cost_estimated'] ?? false),
            'payment_type' => $data['payment_type'] ?? null,
            'transaction_status' => $data['transaction_status'] ?? \App\Models\Transaction::PAYMENT_PENDING,
            'transaction_time' => $data['transaction_time'] ?? now(),
            'customer_name' => $data['customer_name'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'recipient_phone' => $data['recipient_phone'] ?? null,
            'shipping_address' => $data['shipping_address'] ?? null,
            'shipping_city' => $data['shipping_city'] ?? null,
            'shipping_province' => $data['shipping_province'] ?? null,
            'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
            'courier' => $data['courier'] ?? null,
            'courier_service' => $data['courier_service'] ?? null,
            'snap_token' => $data['snap_token'] ?? null,
        ];
    }

    /**
     * Validate a cart/request line against a locked product.
     *
     * @return array{ok:bool,message:?string,variant:?string}
     */
    public static function validateStockLine($product, $variant, int $qty): array
    {
        $variant = ($variant === '' || $variant === null) ? null : (string) $variant;

        if ($product->hasSizeOptions() && ! $variant) {
            return [
                'ok' => false,
                'message' => "Pilih ukuran untuk produk '{$product->title}' terlebih dahulu.",
                'variant' => null,
            ];
        }

        $availableStock = $product->stockForSize($variant);
        if ($availableStock < $qty) {
            return [
                'ok' => false,
                'message' => "Stok untuk produk '{$product->title}'".($variant ? " ukuran {$variant}" : '')." tidak mencukupi. Sisa stok: {$availableStock}",
                'variant' => $variant,
            ];
        }

        return ['ok' => true, 'message' => null, 'variant' => $variant];
    }

    /**
     * Reserve/create a pending order atomically. Caller must wrap in DB transaction.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function reservePendingOrder(array $data): array
    {
        $orderId = (string) $data['order_id'];
        $user = $data['user'];
        $productIds = $data['product_ids'] ?? [];
        $lines = $data['lines'] ?? [];

        $existing = Transaction::with('details')->where('order_id', $orderId)->lockForUpdate()->first();
        if ($existing) {
            if ((int) $existing->user_id !== (int) $user->id) {
                return [
                    'ok' => false,
                    'status' => (int) ($data['existing_mismatch_status'] ?? 409),
                    'message' => (string) ($data['existing_mismatch_message'] ?? 'Order ID sudah digunakan.'),
                ];
            }

            if (($data['reject_paid_existing'] ?? true) && $existing->isPaid()) {
                return ['ok' => false, 'status' => 409, 'message' => 'Transaksi sudah dibayar.'];
            }
            if (($data['reject_terminal_existing'] ?? true) && $existing->isTerminalPaymentFailure()) {
                return ['ok' => false, 'status' => 409, 'message' => 'Transaksi sudah berakhir. Silakan buat pesanan baru.'];
            }

            if (($data['update_existing_pending'] ?? false)) {
                $snapToken = $data['snap_token'] ?? null;
                $paymentType = $data['payment_type'] ?? null;
                if (! empty($snapToken)) {
                    $existing->snap_token = $snapToken;
                }
                if (! empty($paymentType)) {
                    $existing->payment_type = $paymentType;
                }
                if ($existing->isDirty()) {
                    $existing->save();
                }
                if (($data['delete_cart_on_existing'] ?? false)) {
                    \App\Models\Cart::where('user_id', $user->id)->whereIn('product_id', $productIds)->delete();
                }

                return ['ok' => true, 'created' => false, 'transaction' => $existing, 'updated_existing' => true];
            }

            if (! empty($existing->snap_token)) {
                return ['ok' => true, 'created' => false, 'transaction' => $existing, 'reuse_token' => $existing->snap_token];
            }

            return ['ok' => true, 'created' => false, 'transaction' => $existing];
        }

        $detailRows = $data['detail_rows'] ?? null;
        if (! is_array($detailRows)) {
            $lockedProducts = \App\Models\Product::with(['category', 'sizeStocks'])->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
            $cartItems = \App\Models\Cart::where('user_id', $user->id)->whereIn('product_id', $productIds)->get();
            $detailRows = [];
            foreach ($lines as $line) {
                $product = $lockedProducts->get($line['product_id']);
                if (! $product) {
                    return ['ok' => false, 'status' => 404, 'message' => 'Produk tidak ditemukan.'];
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
                $stockCheck = self::validateStockLine($product, $variant, (int) $line['qty']);
                if (! $stockCheck['ok']) {
                    return ['ok' => false, 'status' => 422, 'message' => $stockCheck['message']];
                }
                $variant = $stockCheck['variant'];
                $detailRows[] = ['product' => $product, 'qty' => (int) $line['qty'], 'price' => (int) $line['price'], 'variant' => $variant];
            }
        }

        $couponReservation = self::reserveCoupon($data['coupon_code'] ?? null, (int) ($data['discount'] ?? 0));
        if (! $couponReservation['ok']) {
            return ['ok' => false, 'status' => 422, 'message' => $couponReservation['message']];
        }

        $transaction = Transaction::create(self::buildTransactionPayload([
            'order_id' => $orderId,
            'user_id' => $user->id,
            'gross_amount' => (int) $data['gross_amount'],
            'subtotal_items' => (int) $data['subtotal_items'],
            'shipping_cost' => (int) ($data['shipping_cost'] ?? 0),
            'discount' => (int) ($data['discount'] ?? 0),
            'coupon_code' => $data['coupon_code'] ?? null,
            'service_fee' => 0,
            'grand_total' => (int) $data['grand_total'],
            'is_cost_estimated' => false,
            'payment_type' => $data['payment_type'] ?? null,
            'transaction_status' => Transaction::PAYMENT_PENDING,
            'transaction_time' => $data['transaction_time'] ?? now(),
            'customer_name' => $data['customer_name'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'recipient_phone' => $data['recipient_phone'] ?? null,
            'shipping_address' => $data['shipping_address'] ?? null,
            'shipping_city' => $data['shipping_city'] ?? null,
            'shipping_province' => $data['shipping_province'] ?? null,
            'shipping_postal_code' => $data['shipping_postal_code'] ?? null,
            'courier' => $data['courier'] ?? null,
            'courier_service' => $data['courier_service'] ?? null,
            'snap_token' => $data['snap_token'] ?? null,
        ]));

        self::finalizePendingTransaction(
            $transaction,
            $detailRows,
            (int) $user->id,
            $productIds,
            (string) ($data['payment_log_message'] ?? 'Transaksi pending dibuat dan stok direservasi saat snap token.')
        );

        return ['ok' => true, 'created' => true, 'transaction' => $transaction];
    }

    /**
     * Finalize a pending transaction after it has been created.
     */
    public static function finalizePendingTransaction(Transaction $transaction, array $detailRows, int $userId, array $productIds, string $paymentLogMessage): void
    {
        self::createDetailsAndReserveStock($transaction, $detailRows);

        \App\Models\Cart::where('user_id', $userId)->whereIn('product_id', $productIds)->delete();
        $transaction->logStatus('payment', null, Transaction::PAYMENT_PENDING, 'system', $paymentLogMessage);
        $transaction->logStatus('shipping', null, $transaction->shipping_status, 'system', 'Status pengiriman awal (menunggu pembayaran).');
    }

    /**
     * Create transaction details and decrement stock for reserved lines.
     *
     * @param array<int, array{product:mixed,qty:int,price:int,variant:mixed}> $lines
     */
    public static function createDetailsAndReserveStock(Transaction $transaction, array $lines): void
    {
        foreach ($lines as $line) {
            $product = $line['product'];
            $qty = (int) $line['qty'];
            $price = (int) $line['price'];
            $image = $product->primaryImagePath();
            $variant = $line['variant'] ?? null;
            $variant = ($variant === '' || $variant === null) ? null : (string) $variant;

            TransactionDetail::create([
                'transaction_id' => $transaction->id,
                'product_id' => $product->id,
                'product_name' => $product->title ?? 'Produk dihapus',
                'product_image' => is_string($image) ? $image : null,
                'variant' => $variant,
                'quantity' => $qty,
                'price' => $price,
                'subtotal' => $qty * $price,
            ]);

            $sizeRowQuery = ProductSizeStock::where('product_id', $product->id);
            if ($variant === null) {
                $sizeRowQuery->whereNull('size');
            } else {
                $sizeRowQuery->where('size', $variant);
            }
            $sizeRow = $sizeRowQuery->lockForUpdate()->first();
            if (! $sizeRow && $variant !== null) {
                $sizeRow = ProductSizeStock::where('product_id', $product->id)->whereNull('size')->lockForUpdate()->first();
            }
            if ($sizeRow) {
                $sizeRow->decrement('stock', $qty);
            }
            $product->decrement('stock', $qty);
        }
    }
}
