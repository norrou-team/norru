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


if (!isset($_SESSION['customer']['cust_id'])) {
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

$cust_id = $_SESSION['customer']['cust_id'];
$rt_id = intval($_POST['rt_id'] ?? 0);
$vote_type = $_POST['vote_type'] ?? '';

if (!$rt_id || !in_array($vote_type, ['like', 'dislike'])) {
    echo json_encode(['error' => 'invalid']);
    exit;
}

// Vérifier si le client a déjà voté
$stmt = $pdo->prepare("SELECT vote_type FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ?");
$stmt->execute([$rt_id, $cust_id]);
$existing = $stmt->fetchColumn();

if ($existing) {
    if ($existing === $vote_type) {
        // Supprimer le vote (annulation)
        $pdo->prepare("DELETE FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ?")->execute([$rt_id, $cust_id]);
    } else {
        // Changer de type de vote
        $pdo->prepare("UPDATE tbl_rating_votes SET vote_type = ?, vote_time = NOW() WHERE rt_id = ? AND cust_id = ?")
            ->execute([$vote_type, $rt_id, $cust_id]);
    }
} else {
    // Nouveau vote
    $pdo->prepare("INSERT INTO tbl_rating_votes (rt_id, cust_id, vote_type) VALUES (?, ?, ?)")
        ->execute([$rt_id, $cust_id, $vote_type]);
}

// Retourner les nouveaux totaux
$likeCount = $pdo->query("SELECT COUNT(*) FROM tbl_rating_votes WHERE rt_id = $rt_id AND vote_type = 'like'")->fetchColumn();
$dislikeCount = $pdo->query("SELECT COUNT(*) FROM tbl_rating_votes WHERE rt_id = $rt_id AND vote_type = 'dislike'")->fetchColumn();

echo json_encode([
    'success' => true,
    'likes' => $likeCount,
    'dislikes' => $dislikeCount,
    'user_vote' => $vote_type
]);
