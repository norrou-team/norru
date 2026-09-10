<?php
require_once __DIR__ . '/style/admin/inc/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$count = 0;
if (isset($_SESSION['customer']['cust_id'])) {
    $cust_id = (int) $_SESSION['customer']['cust_id'];
    try {
        // unread messages
        $stmt_m = $pdo->prepare("SELECT COUNT(*) FROM tbl_messages WHERE receiver_id = ? AND vus = 0");
        $stmt_m->execute([$cust_id]);
        $unread = (int) $stmt_m->fetchColumn();
    } catch (Exception $e) {
        error_log('get_notify_count messages error: ' . $e->getMessage());
        $unread = 0;
    }

    try {
        // notifications (follower notifications)
        $stmt_n = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE id_follower = ?");
        $stmt_n->execute([$cust_id]);
        $notif = (int) $stmt_n->fetchColumn();
    } catch (Exception $e) {
        error_log('get_notify_count notification error: ' . $e->getMessage());
        $notif = 0;
    }

    $count = $unread + $notif;
}

echo json_encode(['count' => $count]);
