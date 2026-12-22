<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transactions')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE transactions MODIFY payment_type VARCHAR(50) NOT NULL");
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE transactions ALTER COLUMN payment_type TYPE VARCHAR(50)");
            DB::statement("ALTER TABLE transactions ALTER COLUMN payment_type SET NOT NULL");
        }

        // sqlite: enum is stored as TEXT affinity; no-op.
    }

    public function down(): void
    {
        if (! Schema::hasTable('transactions')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE transactions MODIFY payment_type ENUM('credit_card','bank_transfer','ewallet','gopay','qris','cstore','kredivo','akulaku') NOT NULL");
        }

        // pgsql/sqlite: no-op (best effort)
    }
};
