<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
$boutique_name = isset($_GET['boutique']) ? trim($_GET['boutique']) : '';

// Sans boutique précisée : celle du vendeur connecté (jamais les chiffres de toute la plateforme).
if ($boutique_id <= 0 && $boutique_name === '') {
    require_once __DIR__ . '/_commerce_finance.php';
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    nf_start_session();
    $ownerId = nf_customer_id(false);
    if ($ownerId > 0) {
        $own = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $own->execute([$ownerId]);
        if ($row = $own->fetch(PDO::FETCH_ASSOC)) { $boutique_id = (int)$row['id']; $boutique_name = (string)$row['nom_boutique']; }
    }
}
if ($boutique_id > 0 && $boutique_name === '') {
    $nm = $pdo->prepare('SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
    $nm->execute([$boutique_id]);
    $boutique_name = (string)($nm->fetchColumn() ?: '');
}

$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$cacheKey = $boutique_id ? 'b_' . $boutique_id : 'bn_' . substr(md5($boutique_name),0,8);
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
    $get_value = function($sql, $params = []) use ($pdo){
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    };
    $table_exists = function($table) use ($pdo) {
        try {
            $stmt = $pdo->prepare('SHOW TABLES LIKE ?');
            $stmt->execute([$table]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    };
    $owner_id = 0;
    if ($boutique_id) {
        $owner_id = (int)($get_value('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1', [$boutique_id]) ?: 0);
    }

    // static counts
    $resp['data']['products_count'] = $boutique_name !== '' ? $get_count('SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ?', [$boutique_name]) : $get_count('SELECT COUNT(*) FROM tbl_product');
    // Messages non lus des conversations de la boutique (même règle que la messagerie : destinataire = vendeur ou boutique).
    $resp['data']['unread_messages'] = 0;
    if ($owner_id > 0 && $boutique_id && $table_exists('tbl_messages') && $table_exists('tbl_conversations')) {
        $resp['data']['unread_messages'] = $get_count('SELECT COUNT(*) FROM tbl_messages m JOIN tbl_conversations c ON c.conv_id = m.conv_id
            WHERE c.boutique_id = ? AND c.cust_id <> ? AND m.vus = 0 AND (m.receiver_id = ? OR m.receiver_id = ?)', [$boutique_id, $owner_id, $owner_id, $boutique_id]);
    }
    // Stock faible : produits en ligne avec 3 unités ou moins (seuil des notifications vendeur).
    $resp['data']['low_stock_products'] = $boutique_name !== '' ? $get_count('SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND (p_is_active = 1 OR actif = 1) AND CAST(p_qty AS SIGNED) <= 3', [$boutique_name]) : 0;
    $resp['data']['orders_pending'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status = 'Pending' AND nom_boutique = ?", [$boutique_name]) : 0;
    $resp['data']['orders_completed_today'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status = 'Completed' AND nom_boutique = ? AND DATE(payment_date) = CURDATE()", [$boutique_name]) : 0;
    $resp['data']['orders_completed_yesterday'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status = 'Completed' AND nom_boutique = ? AND DATE(payment_date) = (CURDATE() - INTERVAL 1 DAY)", [$boutique_name]) : 0;
    $resp['data']['shipping_completed_today'] = $boutique_name !== '' ? $get_count("SELECT COUNT(*) FROM tbl_payment_boutique WHERE shipping_status = 'Completed' AND nom_boutique = ? AND DATE(payment_date) = CURDATE()", [$boutique_name]) : 0;
    $resp['data']['subscribers_active'] = ($boutique_id && $table_exists('follow')) ? $get_count('SELECT COUNT(DISTINCT id_follower) FROM follow WHERE id_following = ?', [$boutique_id]) : 0;
    $resp['data']['followers_count'] = $resp['data']['subscribers_active'];
    $resp['data']['avg_rating'] = ($boutique_id && $table_exists('tbl_boutique_reviews')) ? round((float)$get_value('SELECT COALESCE(AVG(average_rating), 0) FROM tbl_boutique_reviews WHERE boutique_id = ?', [$boutique_id]), 1) : 0;
    $resp['data']['reviews_count'] = ($boutique_id && $table_exists('tbl_boutique_reviews')) ? $get_count('SELECT COUNT(*) FROM tbl_boutique_reviews WHERE boutique_id = ?', [$boutique_id]) : 0;
    $resp['data']['product_reviews_count'] = ($boutique_name !== '' && $table_exists('tbl_rating')) ? $get_count('SELECT COUNT(*) FROM tbl_rating r INNER JOIN tbl_product p ON p.p_id = r.p_id WHERE p.nom_boutique = ?', [$boutique_name]) : 0;
    $resp['data']['product_avg_rating'] = ($boutique_name !== '' && $table_exists('tbl_rating')) ? round((float)$get_value('SELECT COALESCE(AVG(r.rating), 0) FROM tbl_rating r INNER JOIN tbl_product p ON p.p_id = r.p_id WHERE p.nom_boutique = ?', [$boutique_name]), 1) : 0;
    $resp['data']['available_shipping'] = $get_count('SELECT COUNT(*) FROM tbl_shipping_cost');
    // Zones de livraison de CETTE boutique (available_shipping compte celles de toute la plateforme).
    $resp['data']['shipping_zones'] = ($boutique_id && $table_exists('tbl_shipping_rules')) ? $get_count('SELECT COUNT(*) FROM tbl_shipping_rules WHERE boutique_id = ?', [$boutique_id]) : 0;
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
