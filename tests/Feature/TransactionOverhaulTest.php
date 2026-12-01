<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TransactionOverhaulTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create();
    }

    private function makeProduct(int $stock = 10): Product
    {
        $category = \App\Models\Category::query()->first();
        if (! $category) {
            $category = \App\Models\Category::create(['category_name' => 'TESTCAT '.uniqid()]);
        }

        return Product::create([
            'category_id' => $category->id,
            'brand' => 'TEST',
            'title' => 'Produk Test '.uniqid(),
            'description' => 'desc',
            'price' => 90000,
            'stock' => $stock,
            'weight' => 100,
        ]);
    }

    private function makeTransaction(array $overrides = [], int $stock = 10): Transaction
    {
        $user = $this->makeUser();
        $product = $this->makeProduct($stock);
        $trx = Transaction::create(array_merge([
            'order_id' => 'TEST-ORDER-'.uniqid(),
            'user_id' => $user->id,
            'customer_name' => 'Tester',
            'gross_amount' => 235000,
            'subtotal_items' => 180000,
            'shipping_cost' => 55000,
            'discount' => 0,
            'service_fee' => 0,
            'grand_total' => 235000,
            'is_cost_estimated' => false,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_time' => now(),
        ], $overrides));

        TransactionDetail::create([
            'transaction_id' => $trx->id,
            'product_id' => $product->id,
            'product_name' => $product->title,
            'product_image' => null,
            'variant' => '42',
            'quantity' => 2,
            'price' => 90000,
            'subtotal' => 180000,
        ]);

        return $trx->fresh(['details.product']);
    }

    public function test_grand_total_uses_separate_cost_components(): void
    {
        $trx = $this->makeTransaction();

        $computed = (int) $trx->subtotal_items + (int) $trx->shipping_cost + (int) $trx->service_fee - (int) $trx->discount;
        $this->assertSame(235000, $computed);
        $this->assertSame((int) $trx->grand_total, $computed);
        $this->assertSame((int) $trx->gross_amount, (int) $trx->grand_total);
    }

    public function test_midtrans_expire_sets_shipping_cancelled_and_restores_stock_once(): void
    {
        config(['midtrans.server_key' => 'test-server-key']);
        config(['midtrans.is_production' => false]);

        $trx = $this->makeTransaction(['transaction_status' => 'pending'], 5);
        $product = $trx->details->first()->product;
        $initialStock = $product->stock; // 5

        $payload = [
            'order_id' => $trx->order_id,
            'status_code' => '200',
            'gross_amount' => (string) $trx->gross_amount,
            'transaction_status' => 'expire',
            'transaction_id' => 'gw-123',
            'payment_type' => 'qris',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key');

        $this->postJson('/api/midtrans/callback', $payload)->assertOk();
        $trx->refresh();
        $product->refresh();

        $this->assertSame('expire', $trx->transaction_status);
        $this->assertSame('dibatalkan', $trx->shipping_status);
        $this->assertSame($initialStock + 2, $product->stock);
        $this->assertDatabaseHas('transaction_status_logs', [
            'transaction_id' => $trx->id,
            'type' => 'payment',
            'new_status' => 'expire',
        ]);
        $this->assertDatabaseHas('transaction_status_logs', [
            'transaction_id' => $trx->id,
            'type' => 'shipping',
            'new_status' => 'dibatalkan',
        ]);

        // Idempotent: kirim callback expire lagi, stok tidak boleh bertambah lagi.
        $this->postJson('/api/midtrans/callback', $payload)->assertOk();
        $product->refresh();
        $this->assertSame($initialStock + 2, $product->stock);
    }

    public function test_admin_show_displays_cost_breakdown_and_estimated_note(): void
    {
        $admin = User::where('email', 'admin@demo.com')->first();
        if (! $admin) {
            $admin = User::factory()->create(['is_admin' => true, 'email' => 'admin-test-'.uniqid().'@demo.com']);
        }

        $trx = $this->makeTransaction(['is_cost_estimated' => true]);

        $response = $this->actingAs($admin)->get(route('admin.transactions.show', $trx));
        $response->assertOk();
        $response->assertSee('Rp 235.000');
        $response->assertSee('Rincian biaya diperkirakan (data lama)');
    }
}
