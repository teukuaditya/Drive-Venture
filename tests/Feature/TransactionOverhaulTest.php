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
            $admin = User::factory()->admin()->create(['email' => 'admin-test-'.uniqid().'@demo.com']);
        }

        $trx = $this->makeTransaction(['is_cost_estimated' => true]);

        $response = $this->actingAs($admin)->get(route('admin.transactions.show', $trx));
        $response->assertOk();
        $response->assertSee('Rp 235.000');
        $response->assertSee('Cost breakdown is estimated (legacy data).');
    }

    public function test_create_transaction_is_idempotent_and_does_not_double_decrement_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        \App\Models\Cart::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => 'M']);

        $payload = [
            'order_id' => 'TEST-IDEMP-'.uniqid(),
            'gross_amount' => (int) $product->price,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-'.uniqid(),
            'customer_name' => $user->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'dummy-snap',
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => 'M']],
        ];

        $this->actingAs($user)->postJson('/user/checkout/createTransaction', $payload)->assertOk();
        $product->refresh();
        $this->assertSame(4, $product->stock);
        $this->assertDatabaseCount('transactions', 1);

        $this->actingAs($user)->postJson('/user/checkout/createTransaction', $payload)->assertOk();
        $product->refresh();
        $this->assertSame(4, $product->stock);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_create_transaction_rejects_when_stock_insufficient(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(1);
        \App\Models\Cart::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => 'M']);

        $payload = [
            'order_id' => 'TEST-STOCK-'.uniqid(),
            'gross_amount' => (int) $product->price,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-'.uniqid(),
            'customer_name' => $user->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'dummy-snap',
            'items' => [['id' => $product->id, 'quantity' => 2, 'size' => 'M']],
        ];

        $resp = $this->actingAs($user)->postJson('/user/checkout/createTransaction', $payload);
        $resp->assertStatus(422);
        $product->refresh();
        $this->assertSame(1, $product->stock);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_second_checkout_fails_when_last_stock_already_reserved(): void
    {
        $product = $this->makeProduct(1);
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        \App\Models\Cart::create(['user_id' => $userA->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => 'M']);
        \App\Models\Cart::create(['user_id' => $userB->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => 'M']);

        $payloadA = [
            'order_id' => 'TEST-RACE-A-'.uniqid(),
            'gross_amount' => (int) $product->price,
            'payment_type' => 'qris',
            'customer_name' => $userA->name,
            'snap_token' => 'dummy-a',
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => 'M']],
        ];
        $payloadB = [
            'order_id' => 'TEST-RACE-B-'.uniqid(),
            'gross_amount' => (int) $product->price,
            'payment_type' => 'qris',
            'customer_name' => $userB->name,
            'snap_token' => 'dummy-b',
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => 'M']],
        ];

        $this->actingAs($userA)->postJson('/user/checkout/createTransaction', $payloadA)->assertOk();
        $respB = $this->actingAs($userB)->postJson('/user/checkout/createTransaction', $payloadB);
        $respB->assertStatus(422);

        $product->refresh();
        $this->assertSame(0, $product->stock);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_expire_stale_pending_command_dry_run_is_safe_without_midtrans_key(): void
    {
        config(['midtrans.server_key' => null]);
        $this->makeTransaction(['transaction_status' => 'pending', 'created_at' => now()->subDays(2)]);

        $this->artisan('transactions:expire-stale-pending --hours=24 --dry-run')
            ->assertExitCode(0);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_product_upload_rejects_svg(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::factory()->admin()->create(['email' => 'admin-svg-'.uniqid().'@demo.com']);
        $category = \App\Models\Category::first() ?? \App\Models\Category::create(['category_name' => 'CAT-'.uniqid()]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'brand' => 'Test',
            'title' => 'Produk SVG',
            'description' => 'desc',
            'price' => 10000,
            'stock' => 1,
            'weight' => 100,
            'image1' => \Illuminate\Http\UploadedFile::fake()->create('test.svg', 10, 'image/svg+xml'),
        ]);

        $response->assertSessionHasErrors(['image1']);
    }

    public function test_create_transaction_creates_pending_order_and_clears_cart(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        \App\Models\Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'size' => '',
        ]);

        $orderId = 'CT-'.uniqid();

        $response = $this->actingAs($user)->postJson('/user/checkout/createTransaction', [
            'order_id' => $orderId,
            'gross_amount' => 180000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-'.uniqid(),
            'customer_name' => $user->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'snap-'.uniqid(),
            'items' => [['id' => $product->id, 'quantity' => 2, 'size' => '']],
        ]);

        $response->assertOk()->assertJson(['success' => true, 'order_id' => $orderId]);

        $transaction = Transaction::where('order_id', $orderId)->firstOrFail();
        $this->assertSame('pending', $transaction->transaction_status);
        $this->assertSame(2, $transaction->details()->sum('quantity'));
        $this->assertDatabaseMissing('carts', ['user_id' => $user->id, 'product_id' => $product->id]);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_create_transaction_existing_order_is_idempotent(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5);
        \App\Models\Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'size' => '',
        ]);

        $orderId = 'CT-IDEMP-'.uniqid();
        $payload = [
            'order_id' => $orderId,
            'gross_amount' => 90000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-'.uniqid(),
            'customer_name' => $user->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'snap-'.uniqid(),
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => '']],
        ];

        $first = $this->actingAs($user)->postJson('/user/checkout/createTransaction', $payload);
        $first->assertOk()->assertJson(['success' => true]);

        // Simulate duplicate submit after cart was already cleared.
        $second = $this->actingAs($user)->postJson('/user/checkout/createTransaction', $payload);
        $second->assertOk()->assertJson(['success' => true, 'message' => 'Transaction already exists']);

        $this->assertSame(1, Transaction::where('order_id', $orderId)->count());
        $this->assertSame(4, $product->fresh()->stock);
    }
}
