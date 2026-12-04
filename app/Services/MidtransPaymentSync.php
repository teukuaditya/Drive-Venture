<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Transaction as MidtransTransaction;

class MidtransPaymentSync
{
    public function syncPending(int $limit = 50): int
    {
        $synced = 0;
        $transactions = Transaction::where('transaction_status', Transaction::PAYMENT_PENDING)
            ->latest('created_at')
            ->limit($limit)
            ->get();

        foreach ($transactions as $transaction) {
            try {
                Config::$serverKey = config('midtrans.server_key');
                Config::$isProduction = (bool) config('midtrans.is_production', false);
                $status = MidtransTransaction::status($transaction->order_id);
                $status = json_decode(json_encode($status), true);
                $status = is_array($status) ? $status : [];
                $verifiedStatus = $status['transaction_status'] ?? null;
                if ($verifiedStatus && $verifiedStatus !== Transaction::PAYMENT_PENDING) {
                    $this->applySyncedPaymentStatus($transaction, $verifiedStatus, $status);
                    $synced++;
                }
            } catch (\Throwable $e) {
                Log::debug('Midtrans pending sync skipped', [
                    'order_id' => $transaction->order_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $synced;
    }

    public function applySyncedPaymentStatus(Transaction $transaction, string $verifiedStatus, array $payload): void
    {
        DB::transaction(function () use ($transaction, $verifiedStatus, $payload) {
            $locked = Transaction::with(['details.product'])->whereKey($transaction->id)->lockForUpdate()->first();
            if (! $locked) {
                return;
            }

            $oldPayment = (string) $locked->transaction_status;
            if ($oldPayment === Transaction::PAYMENT_SETTLEMENT || $oldPayment === $verifiedStatus) {
                return;
            }

            $locked->payment_gateway_transaction_id = $payload['transaction_id'] ?? $locked->payment_gateway_transaction_id;
            $locked->payment_type = $payload['payment_type'] ?? $locked->payment_type;
            $locked->payment_metadata = array_merge($locked->payment_metadata ?? [], [
                'sync_transaction_id' => $payload['transaction_id'] ?? null,
                'sync_status' => $payload['transaction_status'] ?? $verifiedStatus,
                'sync_settlement_time' => $payload['settlement_time'] ?? null,
                'sync_received_at' => now()->toIso8601String(),
            ]);

            $settled = in_array($verifiedStatus, [Transaction::PAYMENT_SETTLEMENT, Transaction::PAYMENT_CAPTURE], true);
            if ($verifiedStatus === Transaction::PAYMENT_CAPTURE && ($payload['fraud_status'] ?? null) === 'challenge') {
                $settled = false;
            }
            $paidAt = $payload['settlement_time'] ?? $payload['transaction_time'] ?? null;
            $locked->save();

            $locked->applyVerifiedPaymentStatus($verifiedStatus, $settled, 'system', 'Auto-sync Midtrans: '.$verifiedStatus, $paidAt);

            $transaction->forceFill($locked->only([
                'transaction_status', 'shipping_status', 'payment_gateway_transaction_id',
                'paid_at', 'payment_metadata', 'payment_type', 'delivered_at',
            ]));
        });
    }
}
