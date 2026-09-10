<?php
// ajax_get_profile.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
function _resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    }
    if (!is_string($sid)) {
        return null;
    }

    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = _resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}

if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$cust_id = $_SESSION['customer']['cust_id'] ?? null;
if (!$cust_id) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

try{
    $stmt = $pdo->prepare('SELECT cust_firstname, cust_lastname, cust_email, cust_b_name, photo_profil, cust_phone, cust_address, cust_city, cust_country FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $stmt->execute([$cust_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$row){
        echo json_encode(['success' => false, 'error' => 'Profil introuvable']);
        exit;
    }

    $user = [
        'firstname' => $row['cust_firstname'] ?? '',
        'lastname'  => $row['cust_lastname'] ?? '',
        'email'     => $row['cust_email'] ?? '',
        'display_name' => $row['cust_b_name'] ?? '',
        'full_name' => trim(($row['cust_firstname'] ?? '') . ' ' . ($row['cust_lastname'] ?? '')) ?: ($row['cust_b_name'] ?? ''),
        'photo' => $row['photo_profil'] ?? null,
        'phone' => $row['cust_phone'] ?? '',
        'address' => $row['cust_address'] ?? '',
        'city' => $row['cust_city'] ?? '',
        'country' => $row['cust_country'] ?? ''
    ];

    echo json_encode(['success' => true, 'user' => $user]);
    exit;

} catch (Exception $e){
    error_log('ajax_get_profile error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    exit;
}

?>
