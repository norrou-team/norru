<?php
require_once '../config/database.php';

// Seed initial loyalty programs
$loyaltyPrograms = [
    ['boutique_id' => 1, 'program_name' => 'Standard Loyalty Program', 'points_per_dollar' => 1.00, 'welcome_bonus' => 100, 'min_order_for_points' => 10.00],
    ['boutique_id' => 2, 'program_name' => 'Premium Loyalty Program', 'points_per_dollar' => 1.50, 'welcome_bonus' => 200, 'min_order_for_points' => 20.00],
];

foreach ($loyaltyPrograms as $program) {
    $stmt = $pdo->prepare("INSERT INTO tbl_loyalty_programs (boutique_id, program_name, points_per_dollar, welcome_bonus, min_order_for_points) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$program['boutique_id'], $program['program_name'], $program['points_per_dollar'], $program['welcome_bonus'], $program['min_order_for_points']]);
}

// Seed initial coupons
$coupons = [
    ['coupon_code' => 'WELCOME10', 'boutique_id' => null, 'coupon_type' => 'percentage', 'discount_value' => 10.00, 'min_purchase' => 50.00, 'max_uses' => null, 'description' => '10% off your first order', 'valid_from' => date('Y-m-d H:i:s'), 'valid_until' => date('Y-m-d H:i:s', strtotime('+1 year'))],
    ['coupon_code' => 'FREESHIP50', 'boutique_id' => null, 'coupon_type' => 'free_shipping', 'discount_value' => 0.00, 'min_purchase' => 50.00, 'max_uses' => null, 'description' => 'Free shipping on orders over $50', 'valid_from' => date('Y-m-d H:i:s'), 'valid_until' => date('Y-m-d H:i:s', strtotime('+6 months'))],
];

foreach ($coupons as $coupon) {
    $stmt = $pdo->prepare("INSERT INTO tbl_coupons (coupon_code, boutique_id, coupon_type, discount_value, min_purchase, max_uses, description, valid_from, valid_until, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute([$coupon['coupon_code'], $coupon['boutique_id'], $coupon['coupon_type'], $coupon['discount_value'], $coupon['min_purchase'], $coupon['max_uses'], $coupon['description'], $coupon['valid_from'], $coupon['valid_until']]);
}

echo "Loyalty programs and coupons seeded successfully.";
?>