<?php
// This script generates unique coupon codes for the system.

require_once '../app/Models/Coupon.php';
require_once '../app/Services/CouponService.php';

$couponService = new CouponService();

// Function to generate a random coupon code
function generateCouponCode($length = 10) {
    return strtoupper(substr(bin2hex(random_bytes($length)), 0, $length));
}

// Number of coupons to generate
$numCoupons = 100; // Adjust as needed

// Array to hold generated coupon codes
$generatedCoupons = [];

for ($i = 0; $i < $numCoupons; $i++) {
    $couponCode = generateCouponCode();
    
    // Check if the coupon code already exists
    while ($couponService->couponExists($couponCode)) {
        $couponCode = generateCouponCode();
    }
    
    // Create a new coupon
    $coupon = new Coupon();
    $coupon->setCouponCode($couponCode);
    $coupon->setDiscountValue(10.00); // Example discount value
    $coupon->setMinPurchase(50.00); // Example minimum purchase
    $coupon->setIsActive(true);
    
    // Save the coupon to the database
    $couponService->createCoupon($coupon);
    
    $generatedCoupons[] = $couponCode;
}

// Output the generated coupon codes
echo "Generated Coupon Codes:\n";
foreach ($generatedCoupons as $code) {
    echo $code . "\n";
}
?>