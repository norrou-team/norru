<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');
require 'ip_geo_lookup.php';

// 1. Accept a client-reported page and product_id (preferred)
//    Example: active_users.php?id=123&page=boutique&product_id=456
$reported_page = isset($_REQUEST['page']) ? strtolower(substr((string)$_REQUEST['page'],0,64)) : null;
$reported_product = isset($_REQUEST['product_id']) ? (int)$_REQUEST['product_id'] : null;

// Map reported page names to internal values
$current_page = null;
$product_id = null;
if ($reported_page) {
    if (in_array($reported_page, ['cart','product','item','produit'], true)) {
        $current_page = 'product';
        $product_id = $reported_product ?: (isset($_GET['id']) ? (int)$_GET['id'] : null);
    } elseif (in_array($reported_page, ['boutique','store','shop'], true)) {
        $current_page = 'boutique';
        $product_id = null;
    } elseif (in_array($reported_page, ['categories','category','cat'], true)) {
        $current_page = 'category';
        $product_id = null;
    } else {
        // unknown but store the raw reported value truncated
        $current_page = substr($reported_page,0,64);
        $product_id = $reported_product;
    }
} else {
    // Fallback: try to infer from referer or request URI
    $ref = $_SERVER['HTTP_REFERER'] ?? $_SERVER['REQUEST_URI'] ?? '';
    $ref_path = parse_url($ref, PHP_URL_PATH) ?: '';
    $ref_base = basename($ref_path);
    // keep previous behavior where relevant
    if (isset($_GET['id']) && $ref_base === 'cart.php') {
        $current_page = 'product';
        $product_id = (int)$_GET['id'];
    } elseif ($ref_base === 'boutique.php') {
        $current_page = 'boutique';
        $product_id = null;
    } elseif ($ref_base === 'categories.php') {
        $current_page = 'category';
        $product_id = null;
    } else {
        $current_page = $ref_base ?: 'unknown';
        $product_id = null;
    }
}

// Accept boutique_id from either 'boutique_id' or 'id' parameter
$boutique_id = intval($_GET['boutique_id'] ?? $_GET['id'] ?? $_POST['boutique_id'] ?? $_POST['id'] ?? 0);

// Reject requests with boutique_id = 0 (invalid)
if ($boutique_id === 0) {
    echo json_encode(['error' => 'missing_boutique_id']);
    exit;
}

$cust_id = $_SESSION['customer']['cust_id'] ?? null;
$is_logged_in = isset($_SESSION['customer']['cust_id']) ? 1 : 0;
$referrer = $_SERVER['HTTP_REFERER'] ?? null;
$user_agent = $_SERVER['HTTP_USER_AGENT'];

if(preg_match('/mobile|android|iphone|ipad|phone/i', $user_agent)){
    $device_type = 'mobile';
} elseif(preg_match('/tablet/i', $user_agent)){
    $device_type = 'tablet';
} else {
    $device_type = 'desktop';
}



$session_id = session_id();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

$geo = geo_lookup($ip);
// Normalize geo fields and truncate to safe lengths
if (!is_array($geo)) $geo = [];
$geo_country = isset($geo['country']) && $geo['country'] !== null ? substr((string)$geo['country'],0,150) : '';
$geo_city = isset($geo['city']) && $geo['city'] !== null ? substr((string)$geo['city'],0,150) : '';
$geo_continent = isset($geo['continent']) && $geo['continent'] !== null ? substr((string)$geo['continent'],0,150) : '';
$geo_isp = isset($geo['isp']) && $geo['isp'] !== null ? substr((string)$geo['isp'],0,150) : '';

 $stmt = $pdo->prepare(
    "INSERT INTO tbl_active_users
    (boutique_id, cust_id, is_logged_in, session_id, ip_address, user_agent, current_page, referrer,device_type, product_id, country, city, continent, isp, last_seen)
    VALUES (:b, :c,:is_logged_in, :s, :ip, :ua, :current_page, :referrer, :device_type,:product_id, :country, :city, :continent, :isp, NOW())
    ON DUPLICATE KEY UPDATE
        last_seen = NOW(),
        ip_address = VALUES(ip_address),
        user_agent = VALUES(user_agent),
        current_page = VALUES(current_page),
        referrer = VALUES(referrer),
        device_type = VALUES(device_type),
        product_id = VALUES(product_id),
        country = VALUES(country),
        city = VALUES(city),
        continent = VALUES(continent),
        isp = VALUES(isp)"
 );

 try {
    // Cleanup stale rows older than 5 minutes to keep table size small
    try {
        $cleanupSql = "DELETE FROM tbl_active_users WHERE last_seen < DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
        $cleanupStmt = $pdo->prepare($cleanupSql);
        $cleanupStmt->execute();
    } catch (Exception $ce) {
        $logLine = date('c') . " ACTIVE_USERS_CLEANUP_ERROR " . $ce->getMessage() . "\n";
        @file_put_contents(__DIR__ . '/style/admin/inc/analytics_debug.log', $logLine, FILE_APPEND);
        error_log($logLine);
        // continue even if cleanup fails
    }

    $stmt->execute([
        ':b' => $boutique_id,
        ':c' => $cust_id,
        ':is_logged_in'=> $is_logged_in,
        ':s' => $session_id,
        ':ip' => $ip,
        ':ua' => $agent,
        ':current_page' => $current_page,
        ':referrer' => $referrer,
        ':device_type' => $device_type,
        ':product_id' => $product_id,
        ':country' => $geo_country,
        ':city' => $geo_city,
        ':continent' => $geo_continent,
        ':isp' => $geo_isp
    ]);
} catch (Exception $e) {
    $logLine = date('c') . " ACTIVE_USERS_INSERT_ERROR " . $e->getMessage() . " GEO=" . json_encode($geo) . "\n";
    @file_put_contents(__DIR__ . '/style/admin/inc/analytics_debug.log', $logLine, FILE_APPEND);
    error_log($logLine);
    echo json_encode(['error' => 'db_error']);
    exit;
}

// Count active users
$c = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM tbl_active_users
    WHERE boutique_id = ?
      AND last_seen >= (NOW() - INTERVAL 5 MINUTE)
");
$c->execute([$boutique_id]);

echo json_encode([
    'active_users' => $c->fetchColumn()
]);
