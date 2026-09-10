<?php

namespace App\Models;

class Reward
{
    private $id;
    private $boutiqueId;
    private $rewardName;
    private $rewardType;
    private $pointsCost;
    private $rewardValue;
    private $stockQuantity;
    private $isActive;
    private $createdAt;

    public function __construct($id, $boutiqueId, $rewardName, $rewardType, $pointsCost, $rewardValue, $stockQuantity, $isActive, $createdAt)
    {
        $this->id = $id;
        $this->boutiqueId = $boutiqueId;
        $this->rewardName = $rewardName;
        $this->rewardType = $rewardType;
        $this->pointsCost = $pointsCost;
        $this->rewardValue = $rewardValue;
        $this->stockQuantity = $stockQuantity;
        $this->isActive = $isActive;
        $this->createdAt = $createdAt;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getBoutiqueId()
    {
        return $this->boutiqueId;
    }

    public function getRewardName()
    {
        return $this->rewardName;
    }

    public function getRewardType()
    {
        return $this->rewardType;
    }

    public function getPointsCost()
    {
        return $this->pointsCost;
    }

    public function getRewardValue()
    {
        return $this->rewardValue;
    }

    public function getStockQuantity()
    {
        return $this->stockQuantity;
    }

    public function isActive()
    {
        return $this->isActive;
    }

    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    public function redeemReward($quantity)
    {
        if ($this->stockQuantity >= $quantity) {
            $this->stockQuantity -= $quantity;
            return true;
        }
        return false;
    }
}