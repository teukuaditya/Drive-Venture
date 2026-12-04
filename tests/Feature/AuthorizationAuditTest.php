<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthorizationAuditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_cannot_update_other_users_cart_item(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $cat = Category::first() ?? Category::create(['category_name' => 'C-'.uniqid()]);
        $product = Product::create(['category_id' => $cat->id, 'brand' => 'B', 'title' => 'T', 'description' => 'd', 'price' => 1000, 'stock' => 10, 'weight' => 100]);
        $cart = Cart::create(['user_id' => $owner->id, 'product_id' => $product->id, 'quantity' => 1]);

        $resp = $this->actingAs($other)->putJson(route('user.cart.update', $cart->id), ['quantity' => 2]);
        $resp->assertStatus(404);
        $this->assertSame(1, $cart->fresh()->quantity);
    }

    public function test_user_cannot_delete_other_users_cart_item(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $cat = Category::first() ?? Category::create(['category_name' => 'C-'.uniqid()]);
        $product = Product::create(['category_id' => $cat->id, 'brand' => 'B', 'title' => 'T', 'description' => 'd', 'price' => 1000, 'stock' => 10, 'weight' => 100]);
        $cart = Cart::create(['user_id' => $owner->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($other)->delete(route('user.cart.remove', $cart->id));
        $this->assertDatabaseHas('carts', ['id' => $cart->id]);
    }

    public function test_user_cannot_view_other_users_order_snap_token(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $orderId = 'ORD-AUDIT-'.uniqid();
        Transaction::create([
            'order_id' => $orderId, 'user_id' => $owner->id, 'customer_name' => 'A',
            'gross_amount' => 1000, 'payment_type' => 'qris', 'transaction_status' => 'pending',
            'transaction_time' => now(), 'snap_token' => 'secret-token',
        ]);

        $resp = $this->actingAs($other)->getJson('/user/orders/snap-token?order_id='.$orderId);
        $resp->assertStatus(404);
    }
}
