<?php

namespace App\Support;

class CheckoutShippingQuote
{
    /**
     * Build a stable signature for the cart items included in a shipping quote.
     *
     * @param  iterable<int, array{id:mixed, qty:int|float|string}>  $items
     */
    public static function cartSignature(iterable $items): string
    {
        return sha1(collect($items)
            ->map(fn ($item) => ($item['id'] ?? '').':'.max(1, (int) ($item['qty'] ?? 1)))
            ->sort()
            ->implode('|'));
    }

    /**
     * Validate the stored checkout shipping quote against the selected courier/service and cart.
     *
     * @param  iterable<int, array{id:mixed, qty:int|float|string}>  $items
     * @return array{ok:bool,cost?:int,message?:string}
     */
    public static function resolve(string $courier, string $service, iterable $items): array
    {
        $courier = strtolower(trim($courier));
        $service = strtolower(trim($service));
        $quote = session('checkout_shipping_quote');

        $quoteOk = is_array($quote)
            && ($quote['courier'] ?? '') === $courier
            && isset($quote['services'][$service])
            && (int) ($quote['created_at'] ?? 0) >= now()->subHours(2)->timestamp;

        if ($quoteOk && ! empty($quote['cart_signature'])) {
            $quoteOk = hash_equals((string) $quote['cart_signature'], self::cartSignature($items));
        }

        if (! $quoteOk) {
            return [
                'ok' => false,
                'message' => 'Quote ongkir tidak valid/kadaluarsa. Silakan pilih layanan pengiriman lagi.',
            ];
        }

        return [
            'ok' => true,
            'cost' => max(0, (int) ($quote['services'][$service]['cost_raw'] ?? 0)),
        ];
    }
}
