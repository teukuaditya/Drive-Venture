<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->string('type', 20); // payment|shipping
            $table->string('old_status')->nullable();
            $table->string('new_status')->nullable();
            $table->string('actor')->nullable(); // system|midtrans|admin:{id}
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['transaction_id', 'created_at']);
        });

        // Backfill: satu log awal per transaksi dari status saat ini.
        $now = now();
        $transactions = DB::table('transactions')->select('id', 'transaction_status', 'shipping_status', 'created_at')->get();
        $rows = [];
        foreach ($transactions as $trx) {
            $rows[] = [
                'transaction_id' => $trx->id,
                'type' => 'payment',
                'old_status' => null,
                'new_status' => $trx->transaction_status,
                'actor' => 'system',
                'note' => 'Data awal (backfill)',
                'created_at' => $trx->created_at ?? $now,
                'updated_at' => $trx->created_at ?? $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('transaction_status_logs')->insert($chunk);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_status_logs');
    }
};
