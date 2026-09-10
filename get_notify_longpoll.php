<?php
require_once __DIR__ . '/style/admin/inc/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// Long-poll endpoint: accepts ?last=NN which is the last-known count on client.
// It will wait (up to $maxWait seconds) for a change in notification count and then return the new count.

$maxWait = 25; // seconds (keep under common PHP timeout limits)
$interval = 1; // seconds between checks
$last = isset($_GET['last']) ? (int) $_GET['last'] : -1;

$count = 0;
if (isset($_SESSION['customer']['cust_id'])) {
    $cust_id = (int) $_SESSION['customer']['cust_id'];
    // If client didn't provide last, just return current count immediately
    try {
        $stmt_m = $pdo->prepare("SELECT COUNT(*) FROM tbl_messages WHERE receiver_id = ? AND vus = 0");
        $stmt_m->execute([$cust_id]);
        $unread = (int) $stmt_m->fetchColumn();
    } catch (Exception $e) {
        $unread = 0;
    }
    try {
        $stmt_n = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE id_follower = ?");
        $stmt_n->execute([$cust_id]);
        $notif = (int) $stmt_n->fetchColumn();
    } catch (Exception $e) {
        $notif = 0;
    }
    $count = $unread + $notif;
}

if ($last < 0) {
    echo json_encode(['count' => $count]);
    exit;
}

// If already different, return immediately
if ($count !== $last) {
    echo json_encode(['count' => $count]);
    exit;
}

// Otherwise wait until changed or timeout
$start = time();
while ((time() - $start) < $maxWait) {
    sleep($interval);
    // Recalculate
    try {
        $stmt_m = $pdo->prepare("SELECT COUNT(*) FROM tbl_messages WHERE receiver_id = ? AND vus = 0");
        $stmt_m->execute([$cust_id]);
        $unread = (int) $stmt_m->fetchColumn();
    } catch (Exception $e) {
        $unread = 0;
    }
    try {
        $stmt_n = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE id_follower = ?");
        $stmt_n->execute([$cust_id]);
        $notif = (int) $stmt_n->fetchColumn();
    } catch (Exception $e) {
        $notif = 0;
    }
    $newCount = $unread + $notif;
    if ($newCount !== $last) {
        echo json_encode(['count' => $newCount]);
        exit;
    }
}

// Timeout, return unchanged count (client will reconnect)
echo json_encode(['count' => $count]);

?>
