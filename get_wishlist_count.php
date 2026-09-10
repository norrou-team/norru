<?php
require_once __DIR__ . '/style/admin/inc/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$count = 0;
if (isset($_SESSION['customer']['cust_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM favories WHERE id_client = ?");
        $stmt->execute([$_SESSION['customer']['cust_id']]);
        $count = (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        error_log('get_wishlist_count error: ' . $e->getMessage());
        $count = 0;
    }
}

echo json_encode(['count' => $count]);
