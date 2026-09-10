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

include('style/admin/inc/config.php');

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

$rawId = $rawBody['id'] ?? $_POST['id'] ?? $_GET['id'] ?? null;
if (!is_scalar($rawId)) {
    echo json_encode(['success' => false, 'error' => 'ID invalide']);
    exit;
}

$idString = trim((string)$rawId);
if ($idString === '') {
    echo json_encode(['success' => false, 'error' => 'ID manquant']);
    exit;
}

$table = null;
if (strpos($idString, 'follow-') === 0 || strpos($idString, 'follow-event-') === 0) {
    $table = (strpos($idString, 'follow-event-') === 0) ? 'notification' : 'follow';
} elseif (strpos($idString, 'product-') === 0) {
    $table = 'notification';
}

if ($table === null) {
    echo json_encode(['success' => false, 'error' => 'Type de notification non supporté']);
    exit;
}

if (!preg_match('/(\d+)$/', $idString, $matches)) {
    echo json_encode(['success' => false, 'error' => 'ID numérique introuvable']);
    exit;
}

$numericId = (int)$matches[1];
if ($numericId <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID numérique invalide']);
    exit;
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

    if ($table === 'follow') {
        $ids = [$id_session];
        if ($vendorBoutiqueId > 0) $ids[] = $vendorBoutiqueId;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$numericId], $ids);
        $stmt = $pdo->prepare("UPDATE follow SET vues = 2 WHERE id = ? AND id_following IN ($placeholders) LIMIT 1");
        $stmt->execute($params);
    } else {
        if ($vendorBoutiqueId > 0) {
            $stmt = $pdo->prepare('UPDATE notification SET vues = 2 WHERE id = ? AND (id_follower = ? OR id_boutique = ?) LIMIT 1');
            $stmt->execute([$numericId, $id_session, $vendorBoutiqueId]);
        } else {
            $stmt = $pdo->prepare('UPDATE notification SET vues = 2 WHERE id = ? AND id_follower = ? LIMIT 1');
            $stmt->execute([$numericId, $id_session]);
        }
    }

    if ($stmt->rowCount() < 1) {
        echo json_encode(['success' => false, 'error' => 'Notification introuvable ou accès refusé']);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
?>
