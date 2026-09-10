<?php

namespace App\Controllers;

use App\Services\CouponService;
use App\Services\LoyaltyService;
use App\Models\Coupon;
use App\Models\CouponUsage;

class CouponController
{
    protected $couponService;
    protected $loyaltyService;

    public function __construct()
    {
        $this->couponService = new CouponService();
        $this->loyaltyService = new LoyaltyService();
    }

    public function createCoupon($data)
    {
        // Validate and create a new coupon
        $coupon = new Coupon($data);
        return $this->couponService->create($coupon);
    }

    public function validateCoupon($code, $customerId, $storeId)
    {
        // Validate the coupon code for the given customer and store
        return $this->couponService->validate($code, $customerId, $storeId);
    }

    public function applyCoupon($code, $customerId, $orderTotal, $storeId)
    {
        // Apply the coupon to the order and return the discount
        $validationResult = $this->validateCoupon($code, $customerId, $storeId);
        if ($validationResult['is_valid']) {
            $discount = $this->couponService->apply($code, $orderTotal);
            $this->logCouponUsage($code, $customerId, $storeId, $discount);
            return $discount;
        }
        return null;
    }

    protected function logCouponUsage($code, $customerId, $storeId, $discount)
    {
        // Log the coupon usage
        $couponUsage = new CouponUsage([
            'coupon_code' => $code,
            'customer_id' => $customerId,
            'store_id' => $storeId,
            'discount_amount' => $discount,
        ]);
        $this->couponService->logUsage($couponUsage);
    }
}