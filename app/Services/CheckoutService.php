<?php

namespace App\Services;

use App\Support\CheckoutShippingQuote;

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
}
