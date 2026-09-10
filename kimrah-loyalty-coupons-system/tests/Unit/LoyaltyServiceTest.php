<?php

use PHPUnit\Framework\TestCase;
use App\Services\LoyaltyService;
use App\Models\LoyaltyPoints;
use App\Models\LoyaltyTransaction;

class LoyaltyServiceTest extends TestCase
{
    protected $loyaltyService;

    protected function setUp(): void
    {
        $this->loyaltyService = new LoyaltyService();
    }

    public function testEarnPoints()
    {
        $customerId = 1;
        $boutiqueId = 1;
        $amountSpent = 100; // Assuming 1 point per dollar

        $points = $this->loyaltyService->earnPoints($customerId, $boutiqueId, $amountSpent);

        $this->assertEquals(100, $points);
    }

    public function testRedeemPoints()
    {
        $customerId = 1;
        $boutiqueId = 1;
        $pointsToRedeem = 50;

        $result = $this->loyaltyService->redeemPoints($customerId, $boutiqueId, $pointsToRedeem);

        $this->assertTrue($result);
    }

    public function testGetPointsBalance()
    {
        $customerId = 1;
        $boutiqueId = 1;

        $balance = $this->loyaltyService->getPointsBalance($customerId, $boutiqueId);

        $this->assertIsInt($balance);
    }

    public function testUpgradeTier()
    {
        $customerId = 1;
        $boutiqueId = 1;

        $this->loyaltyService->earnPoints($customerId, $boutiqueId, 2000); // Assuming this upgrades the tier

        $tier = $this->loyaltyService->getCustomerTier($customerId, $boutiqueId);

        $this->assertEquals('Gold', $tier);
    }

    public function testTransactionHistory()
    {
        $customerId = 1;
        $boutiqueId = 1;

        $transactions = $this->loyaltyService->getTransactionHistory($customerId, $boutiqueId);

        $this->assertIsArray($transactions);
        $this->assertNotEmpty($transactions);
    }
}