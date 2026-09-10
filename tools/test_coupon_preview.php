<?php
// Simple CLI/browser test for CouponManager::previewCoupon
require_once __DIR__ . '/../admin/inc/config.php';
require_once __DIR__ . '/../includes/CouponManager.php';

header('Content-Type: application/json; charset=utf-8');

$code = $_GET['code'] ?? ($_POST['code'] ?? 'WELCOME10');

$cartItems = [
    ['p_id' => 1, 'category_id' => 2, 'boutique' => null, 'subtotal' => 100.00],
    ['p_id' => 2, 'category_id' => 3, 'boutique' => null, 'subtotal' => 50.00]
];

try {
    $cMgr = new CouponManager($pdo);
    $res = $cMgr->previewCoupon($code, $cartItems, null);
    echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}

