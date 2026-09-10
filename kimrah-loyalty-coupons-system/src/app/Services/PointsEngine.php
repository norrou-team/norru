<?php

namespace App\Services;

use App\Models\LoyaltyPoints;
use App\Models\LoyaltyTransaction;
use App\Models\LoyaltyProgram;

class PointsEngine
{
    protected $loyaltyPointsModel;
    protected $loyaltyTransactionModel;
    protected $loyaltyProgramModel;

    public function __construct()
    {
        $this->loyaltyPointsModel = new LoyaltyPoints();
        $this->loyaltyTransactionModel = new LoyaltyTransaction();
        $this->loyaltyProgramModel = new LoyaltyProgram();
    }

    public function calculatePoints($amountSpent, $boutiqueId)
    {
        $loyaltyProgram = $this->loyaltyProgramModel->getActiveProgramByBoutique($boutiqueId);
        if (!$loyaltyProgram) {
            return 0;
        }

        $pointsEarned = $amountSpent * $loyaltyProgram->points_per_dollar;
        return (int) $pointsEarned;
    }

    public function addPointsToCustomer($customerId, $boutiqueId, $points)
    {
        $loyaltyPoints = $this->loyaltyPointsModel->getPointsByCustomerAndBoutique($customerId, $boutiqueId);
        $newBalance = $loyaltyPoints->points_balance + $points;

        $this->loyaltyPointsModel->updatePointsBalance($customerId, $boutiqueId, $newBalance);
        $this->recordTransaction($customerId, $boutiqueId, $points, 'earn');
    }

    public function spendPoints($customerId, $boutiqueId, $points)
    {
        $loyaltyPoints = $this->loyaltyPointsModel->getPointsByCustomerAndBoutique($customerId, $boutiqueId);
        if ($loyaltyPoints->points_balance < $points) {
            throw new \Exception("Insufficient points.");
        }

        $newBalance = $loyaltyPoints->points_balance - $points;
        $this->loyaltyPointsModel->updatePointsBalance($customerId, $boutiqueId, $newBalance);
        $this->recordTransaction($customerId, $boutiqueId, $points, 'spend');
    }

    protected function recordTransaction($customerId, $boutiqueId, $points, $transactionType)
    {
        $this->loyaltyTransactionModel->createTransaction([
            'customer_id' => $customerId,
            'boutique_id' => $boutiqueId,
            'transaction_type' => $transactionType,
            'points' => $points,
            'points_balance_after' => $this->loyaltyPointsModel->getPointsByCustomerAndBoutique($customerId, $boutiqueId)->points_balance,
        ]);
    }
}