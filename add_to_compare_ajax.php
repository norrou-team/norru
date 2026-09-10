<?php
// Toggle compare list in session via AJAX
// Returns JSON: { status: 'success'|'error', action: 'added'|'removed', count: n, message?:'' }

// Include only config (no HTML) and ensure session available
require_once __DIR__ . '/style/admin/inc/config.php';
// Allow session binding from mobile clients (send X-Session-Id header)
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

$product_id = intval($_POST['product_id'] ?? 0);
if ($product_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Produit invalide']);
    exit;
}

if (!isset($_SESSION['compare']) || !is_array($_SESSION['compare'])) {
    $_SESSION['compare'] = [];
}

$max_compare = 4; // limite
$key = array_search($product_id, $_SESSION['compare']);
if ($key !== false) {
    // retirer
    unset($_SESSION['compare'][$key]);
    $_SESSION['compare'] = array_values($_SESSION['compare']);
    echo json_encode(['status' => 'success', 'action' => 'removed', 'count' => count($_SESSION['compare'])]);
    exit;
}

if (count($_SESSION['compare']) >= $max_compare) {
    echo json_encode(['status' => 'error', 'message' => 'Limite de comparaison atteinte (' . $max_compare . ')']);
    exit;
}

$_SESSION['compare'][] = $product_id;

// Track compare_add event in analytics
try {
    require_once __DIR__ . '/analytics_helper.php';
    
    // Get boutique_id from product
    $bstmt = $pdo->prepare("SELECT nom_boutique FROM tbl_product WHERE p_id = ?");
    $bstmt->execute([$product_id]);
    $nom_boutique = $bstmt->fetchColumn();
    if ($nom_boutique) {
        $bid_stmt = $pdo->prepare("SELECT id FROM tbl_boutiques WHERE nom_boutique = ?");
        $bid_stmt->execute([$nom_boutique]);
        $boutique_id = $bid_stmt->fetchColumn();
        
        if ($boutique_id) {
            $cust_id = isset($_SESSION['customer']['cust_id']) ? (int)$_SESSION['customer']['cust_id'] : null;
            
            track_analytics_event($pdo, [
                'event_type' => 'compare_add',
                'boutique_id' => $boutique_id,
                'product_id' => $product_id,
                'cust_id' => $cust_id,
                'page' => 'compare',
                'event_value' => ['action' => 'added']
            ]);
        }
    }
} catch (Exception $te) {
    error_log('Compare analytics tracking error: ' . $te->getMessage());
    // Continue even if tracking fails
}

echo json_encode(['status' => 'success', 'action' => 'added', 'count' => count($_SESSION['compare'])]);
