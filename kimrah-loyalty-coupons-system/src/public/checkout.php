<?php
require('../config/database.php');
require('../app/Controllers/CheckoutController.php');

session_start();

$checkoutController = new CheckoutController();

// Handle form submission for applying coupons and processing the checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $couponCode = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';
    $checkoutResult = $checkoutController->processCheckout($couponCode);

    if ($checkoutResult['success']) {
        // Redirect to a success page or display a success message
        header('Location: success.php');
        exit;
    } else {
        $_SESSION['checkout_error'] = $checkoutResult['message'];
    }
}

// Fetch loyalty points and available coupons for the user
$loyaltyPoints = $checkoutController->getLoyaltyPoints($_SESSION['customer']['cust_id']);
$availableCoupons = $checkoutController->getAvailableCoupons($_SESSION['customer']['cust_id']);

require('../views/checkout.views.php');
?>