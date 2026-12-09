<?php

namespace App\Support;

class CheckoutNormalizer
{
    /** Allowed payment_type enum values in transactions table. */
    public const PAYMENT_TYPES = [
        'credit_card', 'bank_transfer', 'ewallet', 'gopay',
        'qris', 'cstore', 'kredivo', 'akulaku',
    ];

    public const COURIERS = ['JNE', 'POS', 'SICEPAT'];

    /**
     * Map Midtrans/free-form payment type to the enum values stored in DB.
     */
    public static function paymentType(?string $type): string
    {
        $type = strtolower(trim((string) $type));

        if (in_array($type, self::PAYMENT_TYPES, true)) {
            return $type;
        }

        if (str_contains($type, 'card')) {
            return 'credit_card';
        }

        if (preg_match('/(va|bank|echannel|bca|bni|bri|mandiri|permata)/', $type)) {
            return 'bank_transfer';
        }

        return $type === '' ? 'bank_transfer' : 'ewallet';
    }

    /** Only JNE/POS/SICEPAT are valid in the courier enum column. */
    public static function courier(?string $courier): ?string
    {
        $courier = strtoupper(trim((string) $courier));

        return in_array($courier, self::COURIERS, true) ? $courier : null;
    }
}
