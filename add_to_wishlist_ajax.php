<?php
// Toggle favorite (favories) via AJAX
// Returns JSON: { status: 'success'|'login'|'error', action: 'added'|'removed' }

// Include only config (no HTML) and ensure session available
require_once __DIR__ . '/style/admin/inc/config.php'; // defines $pdo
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

if (!isset($_SESSION['customer']['cust_id'])) {
    echo json_encode(['status' => 'login']);
    exit;
}

$client_id = (int) $_SESSION['customer']['cust_id'];
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM favories WHERE id_produit = ? AND id_client = ?");
    $stmt->execute([$product_id, $client_id]);
    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        $del = $pdo->prepare("DELETE FROM favories WHERE id_produit = ? AND id_client = ?");
        $del->execute([$product_id, $client_id]);
        // new count
        $c = $pdo->prepare("SELECT COUNT(*) FROM favories WHERE id_client = ?");
        $c->execute([$client_id]);
        $count = (int) $c->fetchColumn();
        echo json_encode(['status' => 'success', 'action' => 'removed', 'count' => $count]);
    } else {
        $ins = $pdo->prepare("INSERT INTO favories (id_client, id_produit) VALUES (?,?)");
        $ins->execute([$client_id, $product_id]);
        
        // Track wishlist_add event in analytics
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
                    track_analytics_event($pdo, [
                        'event_type' => 'wishlist_add',
                        'boutique_id' => $boutique_id,
                        'product_id' => $product_id,
                        'cust_id' => $client_id,
                        'page' => 'wishlist',
                        'event_value' => ['action' => 'added']
                    ]);
                }
            }
        } catch (Exception $te) {
            error_log('Wishlist analytics tracking error: ' . $te->getMessage());
            // Continue even if tracking fails
        }
        
        // new count
        $c = $pdo->prepare("SELECT COUNT(*) FROM favories WHERE id_client = ?");
        $c->execute([$client_id]);
        $count = (int) $c->fetchColumn();
        echo json_encode(['status' => 'success', 'action' => 'added', 'count' => $count]);
    }
} catch (Exception $e) {
    error_log('Wishlist AJAX error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erreur serveur']);
}
