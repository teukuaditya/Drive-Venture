<?php

namespace Tests\Feature;

use App\Models\Coupon;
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
}
