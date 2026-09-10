<?php

function generateCouponCode($length = 10) {
    return strtoupper(bin2hex(random_bytes($length / 2)));
}

function validateCouponCode($code) {
    // Add logic to validate the coupon code format
    return preg_match('/^[A-Z0-9]{5,10}$/', $code);
}

function formatCurrency($amount) {
    return number_format($amount, 2, '.', ',');
}

function calculateDiscount($originalPrice, $discountValue, $discountType) {
    switch ($discountType) {
        case 'percentage':
            return $originalPrice * ($discountValue / 100);
        case 'fixed':
            return min($originalPrice, $discountValue);
        default:
            return 0;
    }
}

function getLoyaltyPoints($amountSpent, $pointsPerDollar) {
    return floor($amountSpent * $pointsPerDollar);
}

function isCouponActive($validFrom, $validUntil) {
    $currentDate = new DateTime();
    return $currentDate >= new DateTime($validFrom) && $currentDate <= new DateTime($validUntil);
}

function notifyUser($message) {
    // Logic to send notifications to the user
    // This could be an email, SMS, or in-app notification
}

?>