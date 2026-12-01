<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('subtotal_items')->nullable()->after('gross_amount');
            $table->unsignedBigInteger('shipping_cost')->nullable()->after('subtotal_items');
            $table->unsignedBigInteger('discount')->default(0)->after('shipping_cost');
            $table->unsignedBigInteger('service_fee')->default(0)->after('discount');
            $table->unsignedBigInteger('grand_total')->nullable()->after('service_fee');
            $table->boolean('is_cost_estimated')->default(false)->after('grand_total');

            $table->string('recipient_name')->nullable()->after('customer_name');
            $table->string('recipient_phone', 30)->nullable()->after('recipient_name');
            $table->text('shipping_address')->nullable()->after('recipient_phone');
            $table->string('shipping_city')->nullable()->after('shipping_address');
            $table->string('shipping_province')->nullable()->after('shipping_city');
            $table->string('shipping_postal_code', 20)->nullable()->after('shipping_province');

            $table->string('payment_gateway_transaction_id')->nullable()->after('payment_type');
            $table->timestamp('paid_at')->nullable()->after('transaction_time');
            $table->json('payment_metadata')->nullable()->after('paid_at');
        });

        // Backfill data lama: grand_total = gross_amount, subtotal dari sum detail, shipping = selisih.
        $transactions = DB::table('transactions')->select('id', 'gross_amount')->get();
        foreach ($transactions as $trx) {
            $subtotal = (int) DB::table('transaction_details')
                ->where('transaction_id', $trx->id)
                ->sum('subtotal');
            $grandTotal = (int) ($trx->gross_amount ?? 0);
            $shippingCost = max($grandTotal - $subtotal, 0);
            DB::table('transactions')->where('id', $trx->id)->update([
                'subtotal_items' => $subtotal,
                'shipping_cost' => $shippingCost,
                'discount' => 0,
                'service_fee' => 0,
                'grand_total' => $grandTotal,
                'is_cost_estimated' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal_items',
                'shipping_cost',
                'discount',
                'service_fee',
                'grand_total',
                'is_cost_estimated',
                'recipient_name',
                'recipient_phone',
                'shipping_address',
                'shipping_city',
                'shipping_province',
                'shipping_postal_code',
                'payment_gateway_transaction_id',
                'paid_at',
                'payment_metadata',
            ]);
        });
    }
};
