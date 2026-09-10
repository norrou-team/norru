<?php

namespace App\Models;

class Coupon
{
    private $id;
    private $couponCode;
    private $boutiqueId;
    private $couponType;
    private $discountValue;
    private $maxDiscount;
    private $minPurchase;
    private $maxUses;
    private $usesCount;
    private $maxUsesPerCustomer;
    private $appliesTo;
    private $targetIds;
    private $stackable;
    private $combinableWithPoints;
    private $autoApply;
    private $description;
    private $termsConditions;
    private $validFrom;
    private $validUntil;
    private $isActive;

    public function __construct($data)
    {
        $this->id = $data['id'] ?? null;
        $this->couponCode = $data['coupon_code'] ?? '';
        $this->boutiqueId = $data['boutique_id'] ?? null;
        $this->couponType = $data['coupon_type'] ?? '';
        $this->discountValue = $data['discount_value'] ?? 0;
        $this->maxDiscount = $data['max_discount'] ?? null;
        $this->minPurchase = $data['min_purchase'] ?? 0;
        $this->maxUses = $data['max_uses'] ?? null;
        $this->usesCount = $data['uses_count'] ?? 0;
        $this->maxUsesPerCustomer = $data['max_uses_per_customer'] ?? 1;
        $this->appliesTo = $data['applies_to'] ?? 'all';
        $this->targetIds = $data['target_ids'] ?? '';
        $this->stackable = $data['stackable'] ?? false;
        $this->combinableWithPoints = $data['combinable_with_points'] ?? true;
        $this->autoApply = $data['auto_apply'] ?? false;
        $this->description = $data['description'] ?? '';
        $this->termsConditions = $data['terms_conditions'] ?? '';
        $this->validFrom = $data['valid_from'] ?? null;
        $this->validUntil = $data['valid_until'] ?? null;
        $this->isActive = $data['is_active'] ?? true;
    }

    // Getters and Setters for each property...

    public function getId()
    {
        return $this->id;
    }

    public function getCouponCode()
    {
        return $this->couponCode;
    }

    public function getBoutiqueId()
    {
        return $this->boutiqueId;
    }

    public function getCouponType()
    {
        return $this->couponType;
    }

    public function getDiscountValue()
    {
        return $this->discountValue;
    }

    public function getMaxDiscount()
    {
        return $this->maxDiscount;
    }

    public function getMinPurchase()
    {
        return $this->minPurchase;
    }

    public function getMaxUses()
    {
        return $this->maxUses;
    }

    public function getUsesCount()
    {
        return $this->usesCount;
    }

    public function getMaxUsesPerCustomer()
    {
        return $this->maxUsesPerCustomer;
    }

    public function getAppliesTo()
    {
        return $this->appliesTo;
    }

    public function getTargetIds()
    {
        return $this->targetIds;
    }

    public function isStackable()
    {
        return $this->stackable;
    }

    public function isCombinableWithPoints()
    {
        return $this->combinableWithPoints;
    }

    public function isAutoApply()
    {
        return $this->autoApply;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getTermsConditions()
    {
        return $this->termsConditions;
    }

    public function getValidFrom()
    {
        return $this->validFrom;
    }

    public function getValidUntil()
    {
        return $this->validUntil;
    }

    public function isActive()
    {
        return $this->isActive;
    }
}