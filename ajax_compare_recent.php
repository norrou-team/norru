<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
$limit = isset($_GET['limit']) ? min(20, (int)$_GET['limit']) : 5;

if (!$boutique_id || !$product_id) { echo json_encode(['success'=>false,'error'=>'missing_params']); exit; }

try {
    $stmt = $pdo->prepare("SELECT product_id, cust_id, session_id, ip_address, event_value, created_at FROM tbl_analytics_events WHERE boutique_id = ? AND product_id = ? AND event_type = 'compare_add' ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $boutique_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $product_id, PDO::PARAM_INT);
    $stmt->bindValue(3, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'rows'=>$rows]);
} catch (Exception $e) {
    error_log('ajax_compare_recent error: '.$e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error']);
}

