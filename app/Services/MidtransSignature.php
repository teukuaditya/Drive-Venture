<?php

namespace App\Services;

class MidtransSignature
{
    /**
     * Verify Midtrans notification signature.
     * Uses configured signature_key when present, otherwise server_key.
     * Accepts server_key fallback for backward compatibility with existing configs/tests.
     */
    public static function isValid(mixed $orderId, mixed $statusCode, mixed $grossAmount, mixed $signatureKey): bool
    {
        $serverKey = (string) config('midtrans.server_key');
        $signatureSecretKey = (string) (config('midtrans.signature_key') ?: $serverKey);
        $payload = (string) $orderId.(string) $statusCode.(string) $grossAmount;

        $expectedSignature = hash('sha512', $payload.$signatureSecretKey);
        $fallbackSignature = hash('sha512', $payload.$serverKey);

        return hash_equals($expectedSignature, (string) $signatureKey)
            || hash_equals($fallbackSignature, (string) $signatureKey);
    }
}
