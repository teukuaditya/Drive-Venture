<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CheckoutRaceConditionTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create();
    }

    private function makeProduct(int $stock = 1, int $price = 90000): Product
    {
        $category = Category::query()->first() ?? Category::create(['category_name' => 'RACE-'.uniqid()]);

        return Product::create([
            'category_id' => $category->id,
            'brand' => 'TEST',
            'title' => 'Produk Race '.uniqid(),
            'description' => 'desc',
            'price' => $price,
            'stock' => $stock,
            'weight' => 100,
        ]);
    }

    public function test_second_checkout_fails_when_stock_already_reserved(): void
    {
        $product = $this->makeProduct(1, 90000);
        $userA = $this->makeUser();
        $userB = $this->makeUser();

        Cart::create(['user_id' => $userA->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => '']);
        Cart::create(['user_id' => $userB->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => '']);

        $payloadA = [
            'order_id' => 'RACE-A-'.uniqid(),
            'gross_amount' => 90000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-a-'.uniqid(),
            'customer_name' => $userA->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'snap-a-'.uniqid(),
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => '']],
        ];
        $payloadB = [
            'order_id' => 'RACE-B-'.uniqid(),
            'gross_amount' => 90000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-b-'.uniqid(),
            'customer_name' => $userB->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'snap-b-'.uniqid(),
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => '']],
        ];

        $first = $this->actingAs($userA)->postJson('/user/checkout/createTransaction', $payloadA);
        $first->assertOk()->assertJson(['success' => true]);

        $second = $this->actingAs($userB)->postJson('/user/checkout/createTransaction', $payloadB);
        $second->assertStatus(422);
        $second->assertJson(['success' => false]);

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(1, Transaction::where('order_id', $payloadA['order_id'])->count());
        $this->assertSame(0, Transaction::where('order_id', $payloadB['order_id'])->count());
    }

    public function test_coupon_usage_limit_is_enforced_across_competing_checkouts(): void
    {
        $coupon = Coupon::create([
            'code' => 'RACE1',
            'type' => 'fixed',
            'value' => 10000,
            'min_order' => 0,
            'max_discount' => null,
            'max_uses' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $productA = $this->makeProduct(5, 90000);
        $productB = $this->makeProduct(5, 90000);

        Cart::create(['user_id' => $userA->id, 'product_id' => $productA->id, 'quantity' => 1, 'size' => '']);
        Cart::create(['user_id' => $userB->id, 'product_id' => $productB->id, 'quantity' => 1, 'size' => '']);

        $payloadA = [
            'order_id' => 'RACE-C-A-'.uniqid(),
            'gross_amount' => 90000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-ca-'.uniqid(),
            'customer_name' => $userA->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'snap-ca-'.uniqid(),
            'coupon_code' => 'RACE1',
            'items' => [['id' => $productA->id, 'quantity' => 1, 'size' => '']],
        ];
        $payloadB = [
            'order_id' => 'RACE-C-B-'.uniqid(),
            'gross_amount' => 90000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-cb-'.uniqid(),
            'customer_name' => $userB->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'snap-cb-'.uniqid(),
            'coupon_code' => 'RACE1',
            'items' => [['id' => $productB->id, 'quantity' => 1, 'size' => '']],
        ];

        $first = $this->actingAs($userA)->postJson('/user/checkout/createTransaction', $payloadA);
        $first->assertOk()->assertJson(['success' => true]);

        $second = $this->actingAs($userB)->postJson('/user/checkout/createTransaction', $payloadB);
        $second->assertStatus(422);
        $second->assertJson(['success' => false]);

        $coupon->refresh();
        $this->assertSame(1, (int) $coupon->used_count);
        $this->assertSame(1, Transaction::where('order_id', $payloadA['order_id'])->count());
        $this->assertSame(0, Transaction::where('order_id', $payloadB['order_id'])->count());
    }
}
