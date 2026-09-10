<?php

namespace App\Models;

class LoyaltyProgram
{
    private $id;
    private $boutiqueId;
    private $programName;
    private $pointsPerDollar;
    private $welcomeBonus;
    private $minOrderForPoints;
    private $isActive;
    private $createdAt;
    private $updatedAt;

    public function __construct($boutiqueId, $programName, $pointsPerDollar = 1.00, $welcomeBonus = 0, $minOrderForPoints = 0.00, $isActive = true)
    {
        $this->boutiqueId = $boutiqueId;
        $this->programName = $programName;
        $this->pointsPerDollar = $pointsPerDollar;
        $this->welcomeBonus = $welcomeBonus;
        $this->minOrderForPoints = $minOrderForPoints;
        $this->isActive = $isActive;
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    public function getId()
    {
        return $this->id;
    }

    public function getBoutiqueId()
    {
        return $this->boutiqueId;
    }

    public function getProgramName()
    {
        return $this->programName;
    }

    public function getPointsPerDollar()
    {
        return $this->pointsPerDollar;
    }

    public function getWelcomeBonus()
    {
        return $this->welcomeBonus;
    }

    public function getMinOrderForPoints()
    {
        return $this->minOrderForPoints;
    }

    public function isActive()
    {
        return $this->isActive;
    }

    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }

    public function updateProgram($programName, $pointsPerDollar, $welcomeBonus, $minOrderForPoints, $isActive)
    {
        $this->programName = $programName;
        $this->pointsPerDollar = $pointsPerDollar;
        $this->welcomeBonus = $welcomeBonus;
        $this->minOrderForPoints = $minOrderForPoints;
        $this->isActive = $isActive;
        $this->updatedAt = new \DateTime();
    }
}