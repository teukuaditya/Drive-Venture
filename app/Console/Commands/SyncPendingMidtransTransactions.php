<?php

namespace App\Console\Commands;

use App\Services\MidtransPaymentSync;
use Illuminate\Console\Command;

class SyncPendingMidtransTransactions extends Command
{
    protected $signature = 'transactions:sync-pending-midtrans {--limit=50 : Maksimum transaksi pending yang dicek}';

    protected $description = 'Sinkronkan status transaksi pending dengan Midtrans API.';

    public function handle(MidtransPaymentSync $sync): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $synced = $sync->syncPending($limit);
        $this->info("Selesai. {$synced} transaksi diperbarui.");

        return self::SUCCESS;
    }
}
