<?php
return [
    'loyalty' => [
        'enabled' => true,
        'default_points_per_dollar' => 1,
        'welcome_bonus' => 100,
        'min_order_for_points' => 10.00,
        'tiers' => [
            'bronze' => [
                'min_points' => 0,
                'points_multiplier' => 1.00,
                'discount_percentage' => 0,
                'free_shipping' => false,
            ],
            'silver' => [
                'min_points' => 500,
                'points_multiplier' => 1.25,
                'discount_percentage' => 5,
                'free_shipping' => false,
            ],
            'gold' => [
                'min_points' => 2000,
                'points_multiplier' => 1.50,
                'discount_percentage' => 10,
                'free_shipping' => true,
            ],
            'platinum' => [
                'min_points' => 5000,
                'points_multiplier' => 2.00,
                'discount_percentage' => 15,
                'free_shipping' => true,
            ],
        ],
    ],
];
?>