<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('shipping_status')->nullable()->after('snap_token');
            $table->string('shipping_resi')->nullable()->after('shipping_status');
            $table->timestamp('shipped_at')->nullable()->after('shipping_resi');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['shipping_status', 'shipping_resi', 'shipped_at', 'delivered_at']);
        });
    }
};
