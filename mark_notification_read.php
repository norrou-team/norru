<?php
header('Content-Type: application/json; charset=utf-8');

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
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("style/admin/inc/config.php");

$customer = $_SESSION['customer'] ?? null;
$id_session = is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0) : 0;
if ($id_session <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$rawBody = json_decode(file_get_contents('php://input'), true);
if (!is_array($rawBody)) {
    $rawBody = [];
}

$scope = (string)($rawBody['scope'] ?? $_POST['scope'] ?? $_GET['scope'] ?? 'all');
$rawId = $rawBody['id'] ?? $_POST['id'] ?? $_GET['id'] ?? null;
$messageId = 0;
if (is_scalar($rawId)) {
    $idString = (string)$rawId;
    if (preg_match('/(\d+)/', $idString, $matches)) {
        $messageId = (int)$matches[1];
    }
}

try {
    $vendorBoutiqueId = 0;
    try {
        $vb = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE id_proprietaire = ? LIMIT 1');
        $vb->execute([$id_session]);
        $vendorBoutiqueId = (int)($vb->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        $vendorBoutiqueId = 0;
    }

    if ($scope === 'notifications' || $scope === 'all') {
        $pdo->prepare("UPDATE follow SET vues = 1 WHERE id_following = ? AND vues = 0")
            ->execute([$id_session]);
        $pdo->prepare("UPDATE notification SET vues = 1 WHERE id_follower = ? AND vues = 0")
            ->execute([$id_session]);
        if ($vendorBoutiqueId > 0) {
            $pdo->prepare("UPDATE follow SET vues = 1 WHERE id_following = ? AND vues = 0")
                ->execute([$vendorBoutiqueId]);
            $pdo->prepare("UPDATE notification SET vues = 1 WHERE id_boutique = ? AND vues = 0")
                ->execute([$vendorBoutiqueId]);
        }
    }

    if ($scope === 'messages' || $scope === 'all') {
        $receiverIds = [$id_session];
        $placeholders = implode(',', array_fill(0, count($receiverIds), '?'));
        if ($messageId > 0) {
            $params = $receiverIds;
            $params[] = $messageId;
            $pdo->prepare("UPDATE tbl_messages SET vus = 1 WHERE receiver_id IN ($placeholders) AND msg_id = ? AND vus = 0")
                ->execute($params);
        } else {
            $pdo->prepare("UPDATE tbl_messages SET vus = 1 WHERE receiver_id IN ($placeholders) AND vus = 0")
                ->execute($receiverIds);
        }
    }

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
?>
