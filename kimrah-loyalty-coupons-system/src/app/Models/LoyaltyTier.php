<?php

namespace App\Models;

class LoyaltyTier
{
    private $id;
    private $boutiqueId;
    private $tierName;
    private $tierLevel;
    private $minPoints;
    private $pointsMultiplier;
    private $discountPercentage;
    private $freeShipping;
    private $earlyAccess;
    private $birthdayBonus;
    private $benefits;

    public function __construct($id, $boutiqueId, $tierName, $tierLevel, $minPoints, $pointsMultiplier, $discountPercentage, $freeShipping, $earlyAccess, $birthdayBonus, $benefits)
    {
        $this->id = $id;
        $this->boutiqueId = $boutiqueId;
        $this->tierName = $tierName;
        $this->tierLevel = $tierLevel;
        $this->minPoints = $minPoints;
        $this->pointsMultiplier = $pointsMultiplier;
        $this->discountPercentage = $discountPercentage;
        $this->freeShipping = $freeShipping;
        $this->earlyAccess = $earlyAccess;
        $this->birthdayBonus = $birthdayBonus;
        $this->benefits = $benefits;
    }

    // Getters and Setters

    public function getId()
    {
        return $this->id;
    }

    public function getBoutiqueId()
    {
        return $this->boutiqueId;
    }

    public function getTierName()
    {
        return $this->tierName;
    }

    public function getTierLevel()
    {
        return $this->tierLevel;
    }

    public function getMinPoints()
    {
        return $this->minPoints;
    }

    public function getPointsMultiplier()
    {
        return $this->pointsMultiplier;
    }

    public function getDiscountPercentage()
    {
        return $this->discountPercentage;
    }

    public function hasFreeShipping()
    {
        return $this->freeShipping;
    }

    public function hasEarlyAccess()
    {
        return $this->earlyAccess;
    }

    public function getBirthdayBonus()
    {
        return $this->birthdayBonus;
    }

    public function getBenefits()
    {
        return $this->benefits;
    }
}