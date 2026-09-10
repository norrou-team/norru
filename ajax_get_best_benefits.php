<?php
// ajax_get_best_benefits.php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/style/admin/inc/config.php';
require_once __DIR__ . '/includes/CouponManager.php';
require_once __DIR__ . '/includes/LoyaltyManager.php';

try {
    $customerId = $_SESSION['customer']['cust_id'] ?? null;

    // Rebuild cartItems from session
    $arr_cart_p_id = isset($_SESSION['cart_p_id']) && is_array($_SESSION['cart_p_id']) ? array_values($_SESSION['cart_p_id']) : [];
    $arr_cart_p_name = isset($_SESSION['cart_p_name']) && is_array($_SESSION['cart_p_name']) ? array_values($_SESSION['cart_p_name']) : [];
    $arr_cart_p_current_price = isset($_SESSION['cart_p_current_price']) && is_array($_SESSION['cart_p_current_price']) ? array_values($_SESSION['cart_p_current_price']) : [];
    $arr_cart_p_qty = isset($_SESSION['cart_p_qty']) && is_array($_SESSION['cart_p_qty']) ? array_values($_SESSION['cart_p_qty']) : [];
    $arr_cart_p_featured_photo = isset($_SESSION['cart_p_featured_photo']) && is_array($_SESSION['cart_p_featured_photo']) ? array_values($_SESSION['cart_p_featured_photo']) : [];
    $arr_cart_size_name = isset($_SESSION['cart_size_name']) && is_array($_SESSION['cart_size_name']) ? array_values($_SESSION['cart_size_name']) : [];
    $arr_cart_color_name = isset($_SESSION['cart_color_name']) && is_array($_SESSION['cart_color_name']) ? array_values($_SESSION['cart_color_name']) : [];
    $arr_nom_boutique = isset($_SESSION['cart_p_boutiques']) && is_array($_SESSION['cart_p_boutiques']) ? array_values($_SESSION['cart_p_boutiques']) : [];

    $count = count($arr_cart_p_id);
    $cartItems = [];
    $cartTotal = 0.0;
    for ($i=0;$i<$count;$i++){
        $price = floatval($arr_cart_p_current_price[$i] ?? 0.0);
        $qty = max(0, (int)($arr_cart_p_qty[$i] ?? 0));
        $subtotal = round($price * $qty, 2);
        $cartTotal += $subtotal;
        $cartItems[] = [
            'p_id' => (int)($arr_cart_p_id[$i] ?? 0),
            'name' => $arr_cart_p_name[$i] ?? '',
            'price' => $price,
            'qty' => $qty,
            'subtotal' => $subtotal,
            'photo' => $arr_cart_p_featured_photo[$i] ?? '',
            'size' => $arr_cart_size_name[$i] ?? '',
            'color' => $arr_cart_color_name[$i] ?? '',
            'boutique' => is_numeric($arr_nom_boutique[$i] ?? null) ? (int)$arr_nom_boutique[$i] : $arr_nom_boutique[$i] ?? null
        ];
    }

    $cMgr = new CouponManager($pdo);
    $lMgr = new LoyaltyManager($pdo);

    $customer_points = 0;
    if ($customerId) {
        $customer_points = (int)$lMgr->getPoints($customerId, null);
    }
    $conversion = floatval($lMgr->getConversionRate());
    $availablePointsDeduction = round($customer_points * $conversion, 2);

    $best = $cMgr->getBestBenefits($cartItems, round($cartTotal,2), $availablePointsDeduction, $customerId);

    echo json_encode([
        'success' => true,
        'cart_total' => number_format($cartTotal,2,'.',''),
        'available_points' => $customer_points,
        'available_points_deduction' => number_format($availablePointsDeduction,2,'.',''),
        'best' => $best
    ]);
    exit;

} catch (Exception $e) {
    error_log('ajax_get_best_benefits error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'Erreur serveur']);
    exit;
}
