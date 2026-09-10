<?php

namespace App\Models;

use DateTime;

class RewardRedemption
{
    private $id;
    private $customerId;
    private $rewardId;
    private $boutiqueId;
    private $pointsSpent;
    private $couponCode;
    private $status;
    private $redeemedAt;
    private $expiresAt;
    private $usedAt;

    public function __construct($customerId, $rewardId, $pointsSpent, $boutiqueId = null, $couponCode = null)
    {
        $this->customerId = $customerId;
        $this->rewardId = $rewardId;
        $this->pointsSpent = $pointsSpent;
        $this->boutiqueId = $boutiqueId;
        $this->couponCode = $couponCode;
        $this->status = 'active';
        $this->redeemedAt = new DateTime();
        $this->expiresAt = (new DateTime())->modify("+30 days");
    }

    public function getId()
    {
        return $this->id;
    }

    public function getCustomerId()
    {
        return $this->customerId;
    }

    public function getRewardId()
    {
        return $this->rewardId;
    }

    public function getBoutiqueId()
    {
        return $this->boutiqueId;
    }

    public function getPointsSpent()
    {
        return $this->pointsSpent;
    }

    public function getCouponCode()
    {
        return $this->couponCode;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getRedeemedAt()
    {
        return $this->redeemedAt;
    }

    public function getExpiresAt()
    {
        return $this->expiresAt;
    }

    public function getUsedAt()
    {
        return $this->usedAt;
    }

    public function setStatus($status)
    {
        $this->status = $status;
    }

    public function setUsedAt($usedAt)
    {
        $this->usedAt = $usedAt;
    }
}