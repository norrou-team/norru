<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\LoyaltyPoints;
use Exception;

class CouponService
{
    protected $couponModel;
    protected $couponUsageModel;
    protected $loyaltyPointsModel;

    public function __construct()
    {
        $this->couponModel = new Coupon();
        $this->couponUsageModel = new CouponUsage();
        $this->loyaltyPointsModel = new LoyaltyPoints();
    }

    public function validateCoupon($couponCode, $customerId, $orderTotal)
    {
        $coupon = $this->couponModel->findByCode($couponCode);

        if (!$coupon || !$coupon->is_active) {
            throw new Exception('Coupon is not valid or has expired.');
        }

        if ($orderTotal < $coupon->min_purchase) {
            throw new Exception('Minimum purchase amount not met for this coupon.');
        }

        if ($coupon->max_uses && $coupon->uses_count >= $coupon->max_uses) {
            throw new Exception('This coupon has reached its maximum usage limit.');
        }

        return $coupon;
    }

    public function applyCoupon($couponCode, $customerId, $orderTotal)
    {
        $coupon = $this->validateCoupon($couponCode, $customerId, $orderTotal);
        $discountAmount = $this->calculateDiscount($coupon, $orderTotal);

        $this->recordCouponUsage($coupon->id, $customerId, $discountAmount, $orderTotal);

        return $discountAmount;
    }

    protected function calculateDiscount($coupon, $orderTotal)
    {
        switch ($coupon->coupon_type) {
            case 'percentage':
                return ($coupon->discount_value / 100) * $orderTotal;
            case 'fixed':
                return min($coupon->discount_value, $orderTotal);
            case 'free_shipping':
                return 0; // Handle free shipping logic separately
            default:
                return 0;
        }
    }

    protected function recordCouponUsage($couponId, $customerId, $discountAmount, $orderTotal)
    {
        $this->couponUsageModel->create([
            'coupon_id' => $couponId,
            'customer_id' => $customerId,
            'discount_amount' => $discountAmount,
            'order_total' => $orderTotal,
        ]);

        $this->couponModel->incrementUsageCount($couponId);
    }
}