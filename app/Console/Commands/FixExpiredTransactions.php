<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Models\TransactionStatusLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixExpiredTransactions extends Command
{
    protected $signature = 'transactions:fix-expired {--dry-run : Tampilkan perubahan tanpa menyimpan} {--restock : Coba kembalikan stok jika tidak ada indikasi sudah diproses}';

    protected $description = 'Perbaiki transaksi expired/cancel/failure/deny yang status pengirimannya masih menggantung.';

    public function handle(): int
    {
        $terminal = ['expire', 'cancel', 'failure', 'deny'];
        $query = Transaction::with(['details.product'])
            ->whereIn('transaction_status', $terminal)
            ->where(function ($q) {
                $q->whereNull('shipping_status')
                    ->orWhere('shipping_status', '!=', Transaction::SHIPPING_DIBATALKAN);
            });

        $count = 0;
        $query->orderBy('id')->chunkById(100, function ($transactions) use (&$count, $terminal) {
            foreach ($transactions as $transaction) {
                DB::transaction(function () use ($transaction, $terminal, &$count) {
                    $locked = Transaction::with(['details.product'])->whereKey($transaction->id)->lockForUpdate()->first();
                    if (! $locked) {
                        return;
                    }
                    if (! in_array($locked->transaction_status, $terminal, true)) {
                        return;
                    }
                    if ($locked->shipping_status === Transaction::SHIPPING_DIBATALKAN) {
                        return;
                    }

                    $oldShipping = $locked->shipping_status;
                    $hasTerminalProcessingLog = TransactionStatusLog::where('transaction_id', $locked->id)
                        ->where('type', 'payment')
                        ->whereIn('new_status', $terminal)
                        ->where('note', '!=', 'Data awal (backfill)')
                        ->exists();
                    $alreadyFixed = TransactionStatusLog::where('transaction_id', $locked->id)
                        ->where('note', 'like', '%Data fix expired%')
                        ->exists();

                    $dry = (bool) $this->option('dry-run');
                    $doRestock = ! $dry && ! $alreadyFixed && ! $hasTerminalProcessingLog && (bool) $this->option('restock');
                    if ($doRestock) {
                        foreach ($locked->details as $detail) {
                            if ($detail->product) {
                                $detail->product->increment('stock', $detail->quantity);
                            }
                        }
                    }

                    if (! $dry) {
                        $locked->shipping_status = Transaction::SHIPPING_DIBATALKAN;
                        $locked->delivered_at = null;
                        $locked->save();

                        $stockNote = $doRestock
                            ? ' Stok dikembalikan.'
                            : ($hasTerminalProcessingLog || $alreadyFixed ? ' Stok tidak diubah (sudah pernah diproses/fix).' : ' Stok tidak diubah otomatis; jalankan dengan --restock jika perlu.');

                        TransactionStatusLog::create([
                            'transaction_id' => $locked->id,
                            'type' => 'shipping',
                            'old_status' => $oldShipping,
                            'new_status' => Transaction::SHIPPING_DIBATALKAN,
                            'actor' => 'system',
                            'note' => 'Data fix expired: pengiriman dibatalkan otomatis.'.$stockNote,
                        ]);
                    }

                    $count++;
                    $this->line(($dry ? '[dry-run] ' : '')."Fixed transaction #{$locked->id} ({$locked->order_id})");
                });
            }
        });

        $this->info("Selesai. {$count} transaksi diperiksa/diperbaiki.");

        return self::SUCCESS;
    }
}
