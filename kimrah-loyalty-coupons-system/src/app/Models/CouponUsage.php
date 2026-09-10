<?php

namespace App\Models;

use Database\DatabaseConnection;

class CouponUsage
{
    private $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance();
    }

    public function recordUsage($couponId, $customerId, $orderId, $boutiqueId, $discountAmount, $orderTotal)
    {
        $stmt = $this->db->prepare("INSERT INTO tbl_coupon_usage (coupon_id, customer_id, order_id, boutique_id, discount_amount, order_total) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$couponId, $customerId, $orderId, $boutiqueId, $discountAmount, $orderTotal]);
    }

    public function getUsageByCustomer($customerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_coupon_usage WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function getUsageByCoupon($couponId)
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_coupon_usage WHERE coupon_id = ?");
        $stmt->execute([$couponId]);
        return $stmt->fetchAll();
    }

    public function getUsageByOrder($orderId)
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_coupon_usage WHERE order_id = ?");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}