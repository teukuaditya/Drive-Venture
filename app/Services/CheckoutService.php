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
