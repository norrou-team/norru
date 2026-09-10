<?php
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
require_once __DIR__ . '/style/admin/inc/config.php';

$response = ['success' => false];
if (!isset($_SESSION['customer']['cust_id'])) {
    echo json_encode($response);
    exit;
}

$cust_id = $_SESSION['customer']['cust_id'];
$product_id = intval($_GET['product_id'] ?? 0);

$stmt = $pdo->prepare("SELECT comment, rating, images FROM tbl_rating WHERE p_id=? AND cust_id=?");
$stmt->execute([$product_id, $cust_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if ($review) {
    $response = [
        'success' => true,
        'data' => [
            'comment' => $review['comment'],
            'rating' => $review['rating'],
            'images' => json_decode($review['images'] ?? '[]')
        ]
    ];
}

echo json_encode($response);
exit;
?>
