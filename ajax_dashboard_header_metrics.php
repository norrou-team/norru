<?php
header('Content-Type: application/json; charset=utf-8');

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
$boutique_name = isset($_GET['boutique']) ? trim($_GET['boutique']) : '';

$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$cacheKey = $boutique_id ? 'b_' . $boutique_id : 'bn_' . substr(md5($boutique_name),0,8);
$customerId = isset($_SESSION['customer']['cust_id']) ? (int)$_SESSION['customer']['cust_id'] : 0;
if ($customerId > 0) {
    $cacheKey .= '_c_' . $customerId;
}
$cacheFile = $cacheDir . '/header_metrics_' . $cacheKey . '.json';
$ttl = 8; // seconds

if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $ttl)) {
    echo file_get_contents($cacheFile);
    exit;
}

$resp = ['success' => true, 'data' => [], 'last_update' => date('c')];

try {
    // helper
    $get_count = function($sql, $params = []) use ($pdo){
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    };

    // static counts
    $resp['data']['products_count'] = $boutique_name !== '' ? $get_count('SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ?', [$boutique_name]) : $get_count('SELECT COUNT(*) FROM tbl_product');
    $resp['data']['unread_messages'] = $boutique_id ? $get_count('SELECT COUNT(*) FROM tbl_customer_message_privee WHERE cust_id = ? AND vues = 0', [$boutique_id]) : 0;
    $resp['data']['orders_pending'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status = 'Pending' AND nom_boutique = ?", [$boutique_name]) : 0;
    $resp['data']['orders_completed_today'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status = 'Completed' AND nom_boutique = ? AND DATE(payment_date) = CURDATE()", [$boutique_name]) : 0;
    $resp['data']['orders_completed_yesterday'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status = 'Completed' AND nom_boutique = ? AND DATE(payment_date) = (CURDATE() - INTERVAL 1 DAY)", [$boutique_name]) : 0;
    $resp['data']['shipping_completed_today'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE shipping_status = 'Completed' AND nom_boutique = ? AND DATE(payment_date) = CURDATE()", [$boutique_name]) : 0;
    if ($boutique_id > 0) {
        $resp['data']['subscribers_active'] = $get_count('SELECT COUNT(*) FROM follow WHERE id_following = ?', [$boutique_id]);
    } elseif ($customerId > 0) {
        $resp['data']['subscribers_active'] = $get_count(
            'SELECT COUNT(*)
             FROM follow f
             INNER JOIN tbl_boutiques b ON b.id = f.id_following
             WHERE b.id_proprietaire = ?',
            [$customerId]
        );
    } else {
        $resp['data']['subscribers_active'] = 0;
    }
    $resp['data']['available_shipping'] = $get_count('SELECT COUNT(*) FROM tbl_shipping_cost');
    $resp['data']['top_categories'] = $get_count('SELECT COUNT(*) FROM tbl_top_category');
    $resp['data']['mid_categories'] = $get_count('SELECT COUNT(*) FROM tbl_mid_category');
    $resp['data']['end_categories'] = $get_count('SELECT COUNT(*) FROM tbl_end_category');

    // page views today vs yesterday (analytics)
    if ($boutique_id) {
        $resp['data']['pageviews_today'] = $get_count('SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = ? AND DATE(created_at) = CURDATE()', [$boutique_id, 'page_view']);
        $resp['data']['pageviews_yesterday'] = $get_count('SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = ? AND DATE(created_at) = (CURDATE() - INTERVAL 1 DAY)', [$boutique_id, 'page_view']);
    } else {
        $resp['data']['pageviews_today'] = $get_count("SELECT COUNT(*) FROM tbl_analytics_events WHERE event_type = 'page_view' AND DATE(created_at) = CURDATE()");
        $resp['data']['pageviews_yesterday'] = $get_count("SELECT COUNT(*) FROM tbl_analytics_events WHERE event_type = 'page_view' AND DATE(created_at) = (CURDATE() - INTERVAL 1 DAY)");
    }

    // compute deltas (percent)
    $resp['data']['delta_orders_completed'] = 0;
    if ($resp['data']['orders_completed_yesterday'] > 0) {
        $resp['data']['delta_orders_completed'] = round(100 * ($resp['data']['orders_completed_today'] - $resp['data']['orders_completed_yesterday']) / max(1, $resp['data']['orders_completed_yesterday']), 1);
    } elseif ($resp['data']['orders_completed_today'] > 0) {
        $resp['data']['delta_orders_completed'] = 100.0;
    }

    $resp['data']['delta_pageviews'] = 0;
    if ($resp['data']['pageviews_yesterday'] > 0) {
        $resp['data']['delta_pageviews'] = round(100 * ($resp['data']['pageviews_today'] - $resp['data']['pageviews_yesterday']) / max(1, $resp['data']['pageviews_yesterday']), 1);
    } elseif ($resp['data']['pageviews_today'] > 0) {
        $resp['data']['delta_pageviews'] = 100.0;
    }

    $resp['last_update'] = date('c');

} catch (Exception $e) {
    $resp = ['success' => false, 'error' => 'server_error', 'message' => $e->getMessage()];
}

$json = json_encode($resp);
@file_put_contents($cacheFile, $json, LOCK_EX);
echo $json;
exit;

?>
