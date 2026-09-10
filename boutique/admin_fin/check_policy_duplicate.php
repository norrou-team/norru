<?php
// Use minimal includes to avoid sending HTML before JSON
require_once(__DIR__ . '/inc/config.php');
require_once(__DIR__ . '/inc/functions.php');
header('Content-Type: application/json; charset=utf-8');

$boutique_id = isset($_POST['boutique_id']) ? (int)$_POST['boutique_id'] : null;
$policy_type = isset($_POST['policy_type']) ? trim($_POST['policy_type']) : '';
$title = isset($_POST['title']) ? trim($_POST['title']) : '';

if (!$boutique_id || !$policy_type || $title === '') {
    echo json_encode(['ok' => false, 'error' => 'Paramètres manquants']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT policy_id FROM tbl_boutique_policies WHERE boutique_id = ? AND policy_type = ? AND LOWER(title) = LOWER(?) LIMIT 1");
    $stmt->execute([$boutique_id, $policy_type, $title]);
    $exists = (bool)$stmt->fetch();
    echo json_encode(['ok' => true, 'exists' => $exists]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

?>
