<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
$limit = isset($_GET['limit']) ? min(200, (int)$_GET['limit']) : 50;

if (!$boutique_id) {
    echo json_encode(['success'=>false,'error'=>'missing_boutique_id']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT event_type, page, product_id, cust_id, session_id, event_value, ip_address, user_agent, created_at
        FROM tbl_analytics_events
        WHERE boutique_id = ?
        ORDER BY created_at DESC
        LIMIT ?");
    $stmt->bindValue(1, $boutique_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success'=>true,'events'=>$rows]);
} catch (Exception $e) {
    error_log('ajax_dashboard_live_events error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error']);
}
