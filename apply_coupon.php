<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/style/admin/inc/config.php';


$code = trim($_POST['coupon_code']);

$stmt = $pdo->prepare("SELECT * FROM tbl_coupons WHERE code = ? AND actif = 1");
$stmt->execute([$code]);
$cp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cp) {
    $_SESSION['coupon_error'] = "Coupon invalide ou expiré.";
    header("Location: checkout.php");
    exit;
}

$discount = 0;

// Coupon fixe
if ($cp['type'] == 'fixed') {
    $discount = $cp['value'];
}

// Coupon en %
else if ($cp['type'] == 'percent') {
    $cart_total = 0;
    foreach ($_SESSION['cart_p_current_price'] as $i => $price) {
        $cart_total += $price * $_SESSION['cart_p_qty'][$i];
    }
    $discount = ($cart_total * $cp['value']) / 100;
}

// Stockage du coupon
$_SESSION['coupon_applied'] = true;
$_SESSION['coupon_code'] = $cp['code'];
$_SESSION['coupon_discount'] = $discount;

header("Location: checkout.php");
exit;
?>

