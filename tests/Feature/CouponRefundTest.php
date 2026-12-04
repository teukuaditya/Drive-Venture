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

class CouponRefundTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(): User
    {
        return User::factory()->create();
    }

    private function makeProduct(int $stock = 10, int $price = 100000): Product
    {
        $cat = Category::first() ?? Category::create(['category_name' => 'CAT '.uniqid()]);

        return Product::create([
            'category_id' => $cat->id,
            'brand' => 'TEST',
            'title' => 'Produk '.uniqid(),
            'description' => 'desc',
            'price' => $price,
            'stock' => $stock,
            'weight' => 100,
        ]);
    }

    private function makeCoupon(array $overrides = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'PROMO'.strtoupper(uniqid()),
            'type' => 'fixed',
            'value' => 10000,
            'min_order' => 0,
            'max_uses' => 100,
            'used_count' => 0,
            'is_active' => true,
        ], $overrides));
    }

    public function test_apply_coupon_returns_discount(): void
    {
        $user = $this->makeUser();
        $coupon = $this->makeCoupon(['code' => 'HEMAT10', 'type' => 'fixed', 'value' => 10000]);

        $resp = $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'HEMAT10',
            'subtotal' => 100000,
        ]);
        $resp->assertOk()->assertJson(['success' => true, 'discount' => 10000]);
    }

    public function test_apply_coupon_rejects_invalid_or_inactive(): void
    {
        $user = $this->makeUser();
        $this->makeCoupon(['code' => 'INACTIVE', 'is_active' => false]);

        $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'INACTIVE', 'subtotal' => 100000,
        ])->assertStatus(422);

        $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'TIDAKADA', 'subtotal' => 100000,
        ])->assertStatus(422);
    }

    public function test_apply_coupon_respects_min_order_and_max_uses(): void
    {
        $user = $this->makeUser();
        $this->makeCoupon(['code' => 'MIN50', 'min_order' => 50000]);
        $this->makeCoupon(['code' => 'LIMITED', 'max_uses' => 1, 'used_count' => 1]);

        $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'MIN50', 'subtotal' => 20000,
        ])->assertStatus(422);

        $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'LIMITED', 'subtotal' => 100000,
        ])->assertStatus(422);
    }

    public function test_create_transaction_applies_coupon_discount(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(5, 100000);
        Cart::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1, 'size' => 'M']);
        $coupon = $this->makeCoupon(['code' => 'DISC10K', 'type' => 'fixed', 'value' => 10000]);

        $payload = [
            'order_id' => 'COUP-'.uniqid(),
            'gross_amount' => 90000,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_id' => 'trx-'.uniqid(),
            'customer_name' => $user->name,
            'courier' => '',
            'courier_service' => '',
            'snap_token' => 'dummy-snap',
            'coupon_code' => 'DISC10K',
            'items' => [['id' => $product->id, 'quantity' => 1, 'size' => 'M']],
        ];

        $this->actingAs($user)->postJson('/user/checkout/createTransaction', $payload)->assertOk();
        $tx = Transaction::first();
        $this->assertSame(10000, (int) $tx->discount);
        $this->assertSame('DISC10K', $tx->coupon_code);
        $this->assertSame(90000, (int) $tx->gross_amount);
        $coupon->refresh();
        $this->assertSame(1, $coupon->used_count);
    }

    public function test_user_can_request_refund_for_paid_order_only_once(): void
    {
        $user = $this->makeUser();
        $tx = Transaction::create([
            'order_id' => 'REF-'.uniqid(),
            'user_id' => $user->id,
            'gross_amount' => 100000,
            'subtotal_items' => 100000,
            'shipping_cost' => 0,
            'discount' => 0,
            'service_fee' => 0,
            'grand_total' => 100000,
            'is_cost_estimated' => false,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'transaction_time' => now(),
            'customer_name' => $user->name,
        ]);

        $this->actingAs($user)->post(route('user.order.refund.request', $tx->order_id), ['reason' => 'Barang rusak'])
            ->assertRedirect();
        $tx->refresh();
        $this->assertSame('requested', $tx->refund_status);
        $this->assertSame('Barang rusak', $tx->refund_reason);
        $this->assertDatabaseHas('app_notifications', [
            'target_role' => 'admin',
            'type' => 'refund_status',
            'title' => 'Permintaan Refund Baru',
        ]);

        $this->actingAs($user)->post(route('user.order.refund.request', $tx->order_id), ['reason' => 'Lagi'])
            ->assertRedirect();
        $tx->refresh();
        $this->assertSame('Barang rusak', $tx->refund_reason);
    }

    public function test_user_cannot_request_refund_for_unpaid_order(): void
    {
        $user = $this->makeUser();
        $tx = Transaction::create([
            'order_id' => 'REF2-'.uniqid(),
            'user_id' => $user->id,
            'gross_amount' => 100000,
            'subtotal_items' => 100000,
            'shipping_cost' => 0,
            'discount' => 0,
            'service_fee' => 0,
            'grand_total' => 100000,
            'is_cost_estimated' => false,
            'payment_type' => 'qris',
            'transaction_status' => 'pending',
            'transaction_time' => now(),
            'customer_name' => $user->name,
        ]);

        $this->actingAs($user)->post(route('user.order.refund.request', $tx->order_id), ['reason' => 'Test'])
            ->assertRedirect();
        $tx->refresh();
        $this->assertSame('none', $tx->refund_status ?? 'none');
    }

    public function test_user_cannot_refund_other_users_order(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $tx = Transaction::create([
            'order_id' => 'REF3-'.uniqid(),
            'user_id' => $other->id,
            'gross_amount' => 100000,
            'subtotal_items' => 100000,
            'shipping_cost' => 0,
            'discount' => 0,
            'service_fee' => 0,
            'grand_total' => 100000,
            'is_cost_estimated' => false,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'transaction_time' => now(),
            'customer_name' => $other->name,
        ]);

        $this->actingAs($user)->post(route('user.order.refund.request', $tx->order_id), ['reason' => 'Hack'])
            ->assertNotFound();
    }

    public function test_admin_coupon_percent_cannot_exceed_100(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resp = $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'BADPCT',
            'type' => 'percent',
            'value' => 150,
            'min_order' => 0,
            'is_active' => 1,
        ]);
        $resp->assertSessionHasErrors('value');
        $this->assertDatabaseMissing('coupons', ['code' => 'BADPCT']);
    }

    public function test_admin_refund_status_transition_is_validated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->makeUser();
        $tx = Transaction::create([
            'order_id' => 'REFTR-'.uniqid(),
            'user_id' => $user->id,
            'gross_amount' => 100000,
            'subtotal_items' => 100000,
            'shipping_cost' => 0,
            'discount' => 0,
            'service_fee' => 0,
            'grand_total' => 100000,
            'is_cost_estimated' => false,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'transaction_time' => now(),
            'customer_name' => $user->name,
            'refund_status' => 'refunded',
        ]);

        $this->actingAs($admin)->patch(route('admin.transactions.refund.update', $tx), ['refund_status' => 'none'])
            ->assertSessionHasErrors('refund_status');
        $tx->refresh();
        $this->assertSame('refunded', $tx->refund_status);

        $tx2 = Transaction::create([
            'order_id' => 'REFTR2-'.uniqid(),
            'user_id' => $user->id,
            'gross_amount' => 100000,
            'subtotal_items' => 100000,
            'shipping_cost' => 0,
            'discount' => 0,
            'service_fee' => 0,
            'grand_total' => 100000,
            'is_cost_estimated' => false,
            'payment_type' => 'qris',
            'transaction_status' => 'settlement',
            'transaction_time' => now(),
            'customer_name' => $user->name,
            'refund_status' => 'requested',
        ]);
        $this->actingAs($admin)->patch(route('admin.transactions.refund.update', $tx2), ['refund_status' => 'approved'])
            ->assertRedirect();
        $tx2->refresh();
        $this->assertSame('approved', $tx2->refund_status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $user->id,
            'type' => 'refund_status',
        ]);
    }

    public function test_coupon_expiry_and_start_boundaries_are_enforced(): void
    {
        $user = $this->makeUser();
        $this->makeCoupon(['code' => 'EXPIRED', 'ends_at' => now()->subMinute()]);
        $this->makeCoupon(['code' => 'FUTURE', 'starts_at' => now()->addDay()]);

        $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'EXPIRED', 'subtotal' => 100000,
        ])->assertStatus(422);

        $this->actingAs($user)->postJson(route('user.checkout.apply-coupon'), [
            'coupon_code' => 'FUTURE', 'subtotal' => 100000,
        ])->assertStatus(422);
    }
}
