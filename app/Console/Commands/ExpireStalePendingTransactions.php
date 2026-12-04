<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Transaction as MidtransTransaction;

class ExpireStalePendingTransactions extends Command
{
    protected $signature = 'transactions:expire-stale-pending {--hours=24 : Minimum age in hours} {--limit=100 : Max transactions} {--dry-run : Show only}';

    protected $description = 'Verifikasi transaksi pending lama ke Midtrans dan terapkan status terminal jika terkonfirmasi.';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $limit = max(1, (int) $this->option('limit'));
        $dry = (bool) $this->option('dry-run');
        $cutoff = now()->subHours($hours);

        $transactions = Transaction::where('transaction_status', Transaction::PAYMENT_PENDING)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $processed = 0;
        foreach ($transactions as $transaction) {
            $verified = $this->verify($transaction->order_id);
            if (! $verified) {
                continue;
            }
            $status = (string) ($verified['transaction_status'] ?? 'pending');
            $settled = in_array($status, [Transaction::PAYMENT_SETTLEMENT, Transaction::PAYMENT_CAPTURE], true);
            if ($status === Transaction::PAYMENT_CAPTURE && ($verified['fraud_status'] ?? null) === 'challenge') {
                $settled = false;
            }

            $isTerminal = $settled || in_array($status, Transaction::TERMINAL_PAYMENT_FAILURES, true);
            if (! $isTerminal) {
                continue; // still pending at Midtrans, do not force-expire locally
            }

            $this->line(($dry ? '[dry-run] ' : '')."{$transaction->order_id}: {$transaction->transaction_status} -> {$status}");
            if ($dry) {
                $processed++;

                continue;
            }

            DB::transaction(function () use ($transaction, $status, $settled, $verified) {
                $locked = Transaction::with(['details.product'])->whereKey($transaction->id)->lockForUpdate()->first();
                if (! $locked || $locked->transaction_status !== Transaction::PAYMENT_PENDING) {
                    return;
                }
                $locked->payment_gateway_transaction_id = $verified['transaction_id'] ?? $locked->payment_gateway_transaction_id;
                $locked->payment_type = $verified['payment_type'] ?? $locked->payment_type;
                $locked->payment_metadata = array_merge($locked->payment_metadata ?? [], [
                    'stale_check_status' => $status,
                    'stale_check_at' => now()->toIso8601String(),
                ]);
                $locked->save();
                $paidAt = $verified['settlement_time'] ?? $verified['transaction_time'] ?? null;
                $locked->applyVerifiedPaymentStatus($status, $settled, 'system', 'Stale pending diverifikasi Midtrans: '.$status, $paidAt);
            });
            $processed++;
        }

        $this->info("Selesai. {$processed} transaksi pending stale diproses.");

        return self::SUCCESS;
    }

    private function verify(string $orderId): ?array
    {
        $serverKey = config('midtrans.server_key');
        if (! $serverKey) {
            return null;
        }
        try {
            Config::$serverKey = $serverKey;
            Config::$isProduction = (bool) config('midtrans.is_production', false);
            $status = MidtransTransaction::status($orderId);
            $status = json_decode(json_encode($status), true);

            return is_array($status) ? $status : null;
        } catch (\Throwable $e) {
            Log::debug('ExpireStalePending verify skipped', ['order_id' => $orderId, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
