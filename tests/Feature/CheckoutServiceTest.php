<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_calculate_grand_total_clamps_to_zero(): void
    {
        $this->assertSame(0, CheckoutService::calculateGrandTotal(10000, 5000, 20000));
        $this->assertSame(15000, CheckoutService::calculateGrandTotal(10000, 5000, 0));
    }

    public function test_validate_minimum_order(): void
    {
        $fail = CheckoutService::validateMinimumOrder(10000, 5000, 0, 20000);
        $this->assertFalse($fail['ok']);
        $this->assertStringContainsString('Minimum pembelian', (string) $fail['message']);

        $ok = CheckoutService::validateMinimumOrder(10000, 10000, 0, 20000);
        $this->assertTrue($ok['ok']);
        $this->assertNull($ok['message']);
    }

    public function test_resolve_coupon_discount_normalizes_and_returns_discount(): void
    {
        Coupon::create([
            'code' => 'HEMAT10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 0,
            'max_discount' => null,
            'max_uses' => null,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $result = CheckoutService::resolveCouponDiscount(' hemat10 ', 100000);

        $this->assertTrue($result['ok']);
        $this->assertSame('HEMAT10', $result['coupon_code']);
        $this->assertSame(10000, $result['discount']);
    }

    public function test_resolve_coupon_discount_rejects_invalid_code(): void
    {
        $result = CheckoutService::resolveCouponDiscount('TIDAKADA', 100000);

        $this->assertFalse($result['ok']);
        $this->assertSame('TIDAKADA', $result['coupon_code']);
        $this->assertSame(0, $result['discount']);
        $this->assertSame('Kupon tidak valid atau tidak dapat digunakan.', $result['message']);
    }

    public function test_reserve_coupon_increments_usage_and_blocks_exhausted_coupon(): void
    {
        Coupon::create([
            'code' => 'LIMIT1',
            'type' => 'fixed',
            'value' => 5000,
            'min_order' => 0,
            'max_discount' => null,
            'max_uses' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $first = CheckoutService::reserveCoupon('LIMIT1', 5000);
        $second = CheckoutService::reserveCoupon('LIMIT1', 5000);

        $this->assertTrue($first['ok']);
        $this->assertFalse($second['ok']);
        $this->assertSame('Kupon sudah habis atau tidak dapat digunakan.', $second['message']);
        $this->assertDatabaseHas('coupons', ['code' => 'LIMIT1', 'used_count' => 1]);
    }

    public function test_reserve_coupon_skips_when_no_discount_or_empty_code(): void
    {
        Coupon::create([
            'code' => 'SKIPME',
            'type' => 'fixed',
            'value' => 5000,
            'min_order' => 0,
            'max_discount' => null,
            'max_uses' => 1,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $empty = CheckoutService::reserveCoupon('', 5000);
        $noDiscount = CheckoutService::reserveCoupon('SKIPME', 0);

        $this->assertTrue($empty['ok']);
        $this->assertTrue($noDiscount['ok']);
        $this->assertDatabaseHas('coupons', ['code' => 'SKIPME', 'used_count' => 0]);
    }
}
