<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['transaction_status', 'created_at'], 'transactions_status_created_idx');
            $table->index(['shipping_status', 'created_at'], 'transactions_shipping_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_status_created_idx');
            $table->dropIndex('transactions_shipping_created_idx');
        });
    }
};
