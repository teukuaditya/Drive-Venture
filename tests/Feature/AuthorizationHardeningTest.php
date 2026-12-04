<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthorizationHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_access_admin_coupon_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $coupon = Coupon::create([
            'code' => 'TESTAUTH', 'type' => 'fixed', 'value' => 1000, 'min_order' => 0, 'is_active' => true, 'used_count' => 0,
        ]);

        $this->actingAs($user)->get(route('admin.coupons.index'))->assertRedirect('/');
        $this->actingAs($user)->post(route('admin.coupons.store'), ['code' => 'X', 'type' => 'fixed', 'value' => 1])->assertRedirect('/');
        $this->actingAs($user)->delete(route('admin.coupons.destroy', $coupon))->assertRedirect('/');
    }

    public function test_non_admin_cannot_update_refund_status(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $tx = Transaction::create([
            'order_id' => 'AUTH-'.uniqid(), 'user_id' => $user->id, 'gross_amount' => 1000,
            'subtotal_items' => 1000, 'shipping_cost' => 0, 'discount' => 0, 'service_fee' => 0,
            'grand_total' => 1000, 'is_cost_estimated' => false, 'payment_type' => 'qris',
            'transaction_status' => 'settlement', 'transaction_time' => now(), 'customer_name' => $user->name,
        ]);

        $this->actingAs($user)->patch(route('admin.transactions.refund.update', $tx), ['refund_status' => 'approved'])
            ->assertRedirect('/');
    }

    public function test_user_cannot_access_other_users_invoice_or_snap_token(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $tx = Transaction::create([
            'order_id' => 'INV-'.uniqid(), 'user_id' => $other->id, 'gross_amount' => 1000,
            'subtotal_items' => 1000, 'shipping_cost' => 0, 'discount' => 0, 'service_fee' => 0,
            'grand_total' => 1000, 'is_cost_estimated' => false, 'payment_type' => 'qris',
            'transaction_status' => 'settlement', 'transaction_time' => now(), 'customer_name' => $other->name,
            'snap_token' => 'snap-secret',
        ]);

        $this->actingAs($user)->get(route('user.order.invoice', $tx->order_id))->assertNotFound();
        $this->actingAs($user)->get('/user/orders/snap-token?order_id='.$tx->order_id)->assertNotFound();
    }

    public function test_user_cannot_modify_other_users_cart_item(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $cat = Category::first() ?? Category::create(['category_name' => 'CAT '.uniqid()]);
        $product = Product::create([
            'category_id' => $cat->id, 'brand' => 'T', 'title' => 'P '.uniqid(), 'description' => 'd',
            'price' => 10000, 'stock' => 10, 'weight' => 100,
        ]);
        $cart = Cart::create(['user_id' => $other->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => 'M']);

        $this->actingAs($user)->putJson(route('user.cart.update', $cart->id), ['quantity' => 2, 'size' => 'M'])
            ->assertStatus(404);
        $this->assertDatabaseHas('carts', ['id' => $cart->id, 'quantity' => 1]);
    }

    public function test_user_cannot_delete_other_users_review(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $cat = Category::first() ?? Category::create(['category_name' => 'CAT '.uniqid()]);
        $product = Product::create([
            'category_id' => $cat->id, 'brand' => 'T', 'title' => 'P '.uniqid(), 'description' => 'd',
            'price' => 10000, 'stock' => 10, 'weight' => 100,
        ]);
        $review = Review::create(['user_id' => $other->id, 'product_id' => $product->id, 'rating' => 5, 'comment' => 'ok']);

        $this->actingAs($user)->delete(route('user.reviews.destroy', $review))->assertForbidden();
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }

    public function test_non_admin_cannot_access_admin_management_pages(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.products.index'))->assertRedirect('/');
        $this->actingAs($user)->get(route('admin.categories.index'))->assertRedirect('/');
        $this->actingAs($user)->get(route('admin.users.index'))->assertRedirect('/');
        $this->actingAs($user)->get(route('admin.transactions.index'))->assertRedirect('/');
        $this->actingAs($user)->get(route('admin.settings.index'))->assertRedirect('/');
    }

    public function test_non_admin_cannot_mutate_admin_resources(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $cat = Category::first() ?? Category::create(['category_name' => 'CAT '.uniqid()]);
        $product = Product::create([
            'category_id' => $cat->id, 'brand' => 'T', 'title' => 'P '.uniqid(), 'description' => 'd',
            'price' => 10000, 'stock' => 10, 'weight' => 100,
        ]);
        $targetUser = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->post(route('admin.categories.store'), [])->assertRedirect('/');
        $this->actingAs($user)->patch(route('admin.categories.update', $cat), [])->assertRedirect('/');
        $this->actingAs($user)->delete(route('admin.categories.destroy', $cat))->assertRedirect('/');

        $this->actingAs($user)->post(route('admin.products.store'), [])->assertRedirect('/');
        $this->actingAs($user)->patch(route('admin.products.update', $product), [])->assertRedirect('/');
        $this->actingAs($user)->delete(route('admin.products.destroy', $product))->assertRedirect('/');

        $this->actingAs($user)->post(route('admin.users.store'), [])->assertRedirect('/');
        $this->actingAs($user)->patch(route('admin.users.update', $targetUser), [])->assertRedirect('/');
        $this->actingAs($user)->delete(route('admin.users.destroy', $targetUser))->assertRedirect('/');
    }
}
