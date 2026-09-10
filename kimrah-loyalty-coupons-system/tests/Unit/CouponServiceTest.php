<?php

use PHPUnit\Framework\TestCase;
use App\Services\CouponService;
use App\Models\Coupon;

class CouponServiceTest extends TestCase
{
    protected $couponService;

    protected function setUp(): void
    {
        $this->couponService = new CouponService();
    }

    public function testApplyValidCoupon()
    {
        $coupon = new Coupon([
            'coupon_code' => 'SAVE20',
            'discount_value' => 20.00,
            'min_purchase' => 100.00,
            'is_active' => 1
        ]);

        $result = $this->couponService->applyCoupon($coupon, 150.00);
        $this->assertEquals(130.00, $result['total']);
        $this->assertEquals(20.00, $result['discount']);
    }

    public function testApplyInvalidCoupon()
    {
        $coupon = new Coupon([
            'coupon_code' => 'INVALID',
            'is_active' => 0
        ]);

        $result = $this->couponService->applyCoupon($coupon, 150.00);
        $this->assertEquals(150.00, $result['total']);
        $this->assertEquals(0.00, $result['discount']);
    }

    public function testApplyCouponBelowMinimumPurchase()
    {
        $coupon = new Coupon([
            'coupon_code' => 'SAVE20',
            'discount_value' => 20.00,
            'min_purchase' => 100.00,
            'is_active' => 1
        ]);

        $result = $this->couponService->applyCoupon($coupon, 50.00);
        $this->assertEquals(50.00, $result['total']);
        $this->assertEquals(0.00, $result['discount']);
    }

    public function testCouponUsageLimit()
    {
        $coupon = new Coupon([
            'coupon_code' => 'LIMITED',
            'max_uses' => 1,
            'uses_count' => 1,
            'is_active' => 1
        ]);

        $result = $this->couponService->applyCoupon($coupon, 150.00);
        $this->assertEquals(150.00, $result['total']);
        $this->assertEquals(0.00, $result['discount']);
    }
}