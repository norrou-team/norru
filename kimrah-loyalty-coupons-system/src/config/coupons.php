<?php
// Configuration settings for the coupon management system

return [
    'coupon' => [
        'default_discount_type' => 'percentage', // Default discount type for coupons
        'max_discount_value' => 100.00, // Maximum discount value allowed
        'min_purchase_amount' => 10.00, // Minimum purchase amount to apply a coupon
        'coupon_code_length' => 10, // Length of generated coupon codes
        'expiration_days' => 30, // Default expiration period for coupons in days
        'max_uses_per_coupon' => 100, // Maximum number of times a coupon can be used
        'auto_apply' => false, // Whether coupons should be applied automatically at checkout
    ],
    'store_specific' => [
        'enabled' => true, // Enable store-specific coupons
        'global_coupons' => true, // Allow global coupons that can be used in any store
    ],
    'notifications' => [
        'enabled' => true, // Enable notifications for coupon usage
        'email' => [
            'enabled' => true, // Enable email notifications
            'template' => 'coupon_notification', // Email template for notifications
        ],
    ],
];
?>