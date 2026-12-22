<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('carts')) {
            return;
        }

        // Normalize NULL size to empty string for consistent uniqueness.
        DB::table('carts')->whereNull('size')->update(['size' => '']);

        $driver = Schema::getConnection()->getDriverName();

        // Dedupe existing rows by (user_id, product_id, size): keep latest row, merge quantity.
        $duplicates = DB::table('carts')
            ->select('user_id', 'product_id', 'size', DB::raw('MAX(id) as keep_id'), DB::raw('SUM(quantity) as total_qty'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('user_id', 'product_id', 'size')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table('carts')->where('id', $dup->keep_id)->update(['quantity' => (int) $dup->total_qty]);
            DB::table('carts')
                ->where('user_id', $dup->user_id)
                ->where('product_id', $dup->product_id)
                ->where('size', $dup->size)
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE carts MODIFY size VARCHAR(50) NOT NULL DEFAULT ''");
        } elseif ($driver === 'pgsql') {
            DB::statement("ALTER TABLE carts ALTER COLUMN size SET DEFAULT ''");
            DB::statement("UPDATE carts SET size = '' WHERE size IS NULL");
            DB::statement("ALTER TABLE carts ALTER COLUMN size SET NOT NULL");
        } else {
            // sqlite: skip schema alteration
            return;
        }

        // Add unique index if not already present.
        $indexName = 'carts_user_product_size_unique';
        $exists = false;
        if ($driver === 'mysql') {
            $exists = collect(DB::select("SHOW INDEX FROM carts WHERE Key_name = ?", [$indexName]))->isNotEmpty();
        } elseif ($driver === 'pgsql') {
            $exists = collect(DB::select('SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?', ['carts', $indexName]))->isNotEmpty();
        }
        if (! $exists) {
            Schema::table('carts', function (Blueprint $table) use ($indexName) {
                $table->unique(['user_id', 'product_id', 'size'], $indexName);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('carts')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            return;
        }

        $indexName = 'carts_user_product_size_unique';
        $exists = false;
        if ($driver === 'mysql') {
            $exists = collect(DB::select("SHOW INDEX FROM carts WHERE Key_name = ?", [$indexName]))->isNotEmpty();
        } elseif ($driver === 'pgsql') {
            $exists = collect(DB::select('SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?', ['carts', $indexName]))->isNotEmpty();
        }

        if ($exists) {
            Schema::table('carts', function (Blueprint $table) use ($indexName) {
                $table->dropUnique($indexName);
            });
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE carts MODIFY size VARCHAR(50) NULL DEFAULT NULL");
        } elseif ($driver === 'pgsql') {
            DB::statement('ALTER TABLE carts ALTER COLUMN size DROP NOT NULL');
            DB::statement("ALTER TABLE carts ALTER COLUMN size DROP DEFAULT");
        }
    }
};
