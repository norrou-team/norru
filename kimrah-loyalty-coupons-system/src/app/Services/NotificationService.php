<?php

namespace App\Services;

use App\Models\LoyaltyPoints;
use App\Models\CouponUsage;
use App\Models\LoyaltyTransaction;
use App\Models\LoyaltyNotification;

class NotificationService
{
    protected $loyaltyPointsModel;
    protected $couponUsageModel;
    protected $loyaltyTransactionModel;
    protected $loyaltyNotificationModel;

    public function __construct()
    {
        $this->loyaltyPointsModel = new LoyaltyPoints();
        $this->couponUsageModel = new CouponUsage();
        $this->loyaltyTransactionModel = new LoyaltyTransaction();
        $this->loyaltyNotificationModel = new LoyaltyNotification();
    }

    public function notifyPointsEarned($customerId, $points)
    {
        // Logic to notify the customer about earned points
        $notification = [
            'customer_id' => $customerId,
            'notification_type' => 'points_earned',
            'title' => 'Points Earned!',
            'message' => "You have earned {$points} loyalty points.",
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $this->loyaltyNotificationModel->create($notification);
    }

    public function notifyPointsSpent($customerId, $points)
    {
        // Logic to notify the customer about spent points
        $notification = [
            'customer_id' => $customerId,
            'notification_type' => 'points_spent',
            'title' => 'Points Spent!',
            'message' => "You have spent {$points} loyalty points.",
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $this->loyaltyNotificationModel->create($notification);
    }

    public function notifyCouponUsed($customerId, $couponCode, $discountAmount)
    {
        // Logic to notify the customer about coupon usage
        $notification = [
            'customer_id' => $customerId,
            'notification_type' => 'coupon_used',
            'title' => 'Coupon Used!',
            'message' => "You have used coupon '{$couponCode}' and received a discount of {$discountAmount}.",
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $this->loyaltyNotificationModel->create($notification);
    }

    public function notifyTierUpgrade($customerId, $newTier)
    {
        // Logic to notify the customer about tier upgrade
        $notification = [
            'customer_id' => $customerId,
            'notification_type' => 'tier_upgrade',
            'title' => 'Congratulations!',
            'message' => "You have been upgraded to the '{$newTier}' tier.",
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $this->loyaltyNotificationModel->create($notification);
    }
}