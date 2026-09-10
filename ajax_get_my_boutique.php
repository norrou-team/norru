<?php
/**
 * ajax_get_my_boutique.php
 * Renvoie la boutique principale du fournisseur connecté.
 *
 * Auth : session PHP (X-Session-Id ou cookie). On résout cust_id depuis
 *        $_SESSION['customer'] posé par ajax_login_customer.php.
 *
 * Sortie JSON :
 *   { success: true, boutique: { boutique_id, nom_boutique, type_boutique_id } }
 *   { success: false, error: 'unauthorized'|'not_fournisseur'|'no_boutique' }
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$customer = $_SESSION['customer'] ?? null;
if (!$customer || empty($customer['cust_id'])) {
    echo json_encode(['success' => false, 'error' => 'unauthorized']);
    exit;
}

$type = strtolower((string)($customer['type_user'] ?? ''));
if ($type !== 'fournisseur') {
    echo json_encode(['success' => false, 'error' => 'not_fournisseur']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT id, nom_boutique, type_boutique, description_boutique, actif
        FROM tbl_boutiques
        WHERE id_proprietaire = ?
        ORDER BY actif DESC, id ASC
        LIMIT 1
    ");
    $stmt->execute([(int)$customer['cust_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo json_encode(['success' => false, 'error' => 'no_boutique']);
        exit;
    }
    echo json_encode([
        'success'  => true,
        'boutique' => [
            'boutique_id'         => (int)$row['id'],
            'nom_boutique'        => (string)$row['nom_boutique'],
            'type_boutique_id'    => (int)$row['type_boutique'], // VARCHAR contenant l'id
            'description_boutique'=> (string)$row['description_boutique'],
            'actif'               => (int)$row['actif'],
        ],
    ]);
} catch (Exception $e) {
    error_log('ajax_get_my_boutique error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
