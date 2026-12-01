<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_details', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('product_id');
            $table->string('product_image')->nullable()->after('product_name');
            $table->string('variant', 100)->nullable()->after('product_image');
        });

        // Backfill snapshot dari produk saat ini. Jika produk terhapus, beri label jelas.
        $details = DB::table('transaction_details')
            ->leftJoin('products', 'products.id', '=', 'transaction_details.product_id')
            ->select('transaction_details.id', 'products.title', 'products.image')
            ->get();

        foreach ($details as $detail) {
            $image = $detail->image;
            if (is_string($image)) {
                $decoded = json_decode($image, true);
                if (is_array($decoded)) {
                    $image = $decoded[0] ?? null;
                }
            }
            DB::table('transaction_details')->where('id', $detail->id)->update([
                'product_name' => $detail->title ?: 'Produk dihapus',
                'product_image' => $image ?: null,
                'variant' => null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('transaction_details', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'product_image', 'variant']);
        });
    }
};
