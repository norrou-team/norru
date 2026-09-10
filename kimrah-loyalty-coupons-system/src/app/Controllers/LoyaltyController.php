<?php

namespace App\Controllers;

use App\Services\LoyaltyService;
use App\Services\CouponService;
use App\Models\LoyaltyPoints;
use App\Models\LoyaltyTransaction;
use App\Models\RewardRedemption;

class LoyaltyController
{
    protected $loyaltyService;
    protected $couponService;

    public function __construct()
    {
        $this->loyaltyService = new LoyaltyService();
        $this->couponService = new CouponService();
    }

    public function earnPoints($customerId, $boutiqueId, $amountSpent)
    {
        $pointsEarned = $this->loyaltyService->calculatePoints($amountSpent, $boutiqueId);
        $this->loyaltyService->addPoints($customerId, $boutiqueId, $pointsEarned);
        return [
            'status' => 'success',
            'points_earned' => $pointsEarned
        ];
    }

    public function redeemReward($customerId, $rewardId)
    {
        $redemption = $this->loyaltyService->redeemReward($customerId, $rewardId);
        return $redemption;
    }

    public function getLoyaltyPoints($customerId, $boutiqueId)
    {
        $points = $this->loyaltyService->getPointsBalance($customerId, $boutiqueId);
        return [
            'status' => 'success',
            'points_balance' => $points
        ];
    }

    public function upgradeTier($customerId, $boutiqueId)
    {
        $newTier = $this->loyaltyService->checkTierUpgrade($customerId, $boutiqueId);
        return [
            'status' => 'success',
            'new_tier' => $newTier
        ];
    }

    public function applyCoupon($customerId, $couponCode, $orderTotal)
    {
        $result = $this->couponService->applyCoupon($customerId, $couponCode, $orderTotal);
        return $result;
    }
}