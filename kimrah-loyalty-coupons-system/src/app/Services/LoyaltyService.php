<?php

namespace App\Services;

use App\Models\LoyaltyPoints;
use App\Models\LoyaltyTransaction;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTier;
use App\Models\Reward;
use App\Models\RewardRedemption;

class LoyaltyService
{
    protected $loyaltyPointsModel;
    protected $loyaltyTransactionModel;
    protected $loyaltyProgramModel;
    protected $loyaltyTierModel;
    protected $rewardModel;
    protected $rewardRedemptionModel;

    public function __construct()
    {
        $this->loyaltyPointsModel = new LoyaltyPoints();
        $this->loyaltyTransactionModel = new LoyaltyTransaction();
        $this->loyaltyProgramModel = new LoyaltyProgram();
        $this->loyaltyTierModel = new LoyaltyTier();
        $this->rewardModel = new Reward();
        $this->rewardRedemptionModel = new RewardRedemption();
    }

    public function earnPoints($customerId, $boutiqueId, $amountSpent)
    {
        $loyaltyProgram = $this->loyaltyProgramModel->getActiveProgramByBoutique($boutiqueId);
        $pointsEarned = $amountSpent * $loyaltyProgram->points_per_dollar;

        $this->loyaltyPointsModel->addPoints($customerId, $boutiqueId, $pointsEarned);
        $this->recordTransaction($customerId, $boutiqueId, 'earn', $pointsEarned);
    }

    public function redeemPoints($customerId, $boutiqueId, $pointsToRedeem)
    {
        $currentPoints = $this->loyaltyPointsModel->getPointsBalance($customerId, $boutiqueId);

        if ($currentPoints < $pointsToRedeem) {
            throw new \Exception("Insufficient points.");
        }

        $this->loyaltyPointsModel->subtractPoints($customerId, $boutiqueId, $pointsToRedeem);
        $this->recordTransaction($customerId, $boutiqueId, 'spend', $pointsToRedeem);
    }

    protected function recordTransaction($customerId, $boutiqueId, $transactionType, $points)
    {
        $this->loyaltyTransactionModel->createTransaction([
            'customer_id' => $customerId,
            'boutique_id' => $boutiqueId,
            'transaction_type' => $transactionType,
            'points' => $points,
            'points_balance_after' => $this->loyaltyPointsModel->getPointsBalance($customerId, $boutiqueId),
        ]);
    }

    public function upgradeTier($customerId, $boutiqueId)
    {
        $pointsBalance = $this->loyaltyPointsModel->getPointsBalance($customerId, $boutiqueId);
        $newTier = $this->loyaltyTierModel->getTierByPoints($pointsBalance, $boutiqueId);

        if ($newTier) {
            $this->loyaltyPointsModel->updateTier($customerId, $boutiqueId, $newTier->tier_level);
        }
    }

    public function getRewards($boutiqueId)
    {
        return $this->rewardModel->getActiveRewards($boutiqueId);
    }

    public function redeemReward($customerId, $rewardId)
    {
        $reward = $this->rewardModel->find($rewardId);

        if (!$reward) {
            throw new \Exception("Reward not found.");
        }

        $this->rewardRedemptionModel->createRedemption([
            'customer_id' => $customerId,
            'reward_id' => $rewardId,
            'points_spent' => $reward->points_cost,
        ]);
    }
}