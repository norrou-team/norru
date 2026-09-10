<?php

namespace App\Models;

use Database\DatabaseConnection;

class LoyaltyPoints
{
    private $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance();
    }

    public function getPointsBalance($customerId, $boutiqueId)
    {
        $stmt = $this->db->prepare("SELECT points_balance FROM tbl_loyalty_points WHERE customer_id = ? AND boutique_id = ?");
        $stmt->execute([$customerId, $boutiqueId]);
        return $stmt->fetchColumn() ?: 0;
    }

    public function earnPoints($customerId, $boutiqueId, $points)
    {
        $stmt = $this->db->prepare("INSERT INTO tbl_loyalty_points (customer_id, boutique_id, points_balance, points_earned) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE points_balance = points_balance + ?, points_earned = points_earned + ?");
        $stmt->execute([$customerId, $boutiqueId, $points, $points, $points, $points]);
    }

    public function spendPoints($customerId, $boutiqueId, $points)
    {
        $stmt = $this->db->prepare("UPDATE tbl_loyalty_points SET points_balance = points_balance - ? WHERE customer_id = ? AND boutique_id = ? AND points_balance >= ?");
        $stmt->execute([$points, $customerId, $boutiqueId, $points]);
        return $stmt->rowCount() > 0;
    }

    public function getPointsHistory($customerId, $boutiqueId)
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_loyalty_transactions WHERE customer_id = ? AND boutique_id = ? ORDER BY created_at DESC");
        $stmt->execute([$customerId, $boutiqueId]);
        return $stmt->fetchAll();
    }
}