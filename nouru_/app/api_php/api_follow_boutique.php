<?php
/**
 * api_follow_boutique.php — Mobile Follow / Unfollow a boutique
 * POST { boutique_id: number }
 * Returns: { success, is_following, followers_count }
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_follow_boutique');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Bind mobile session via X-Session-Id header
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_push_helpers.php';

$cust_id = isset($_SESSION['customer']['cust_id']) ? (int)$_SESSION['customer']['cust_id'] : 0;
if ($cust_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$boutique_id = (int)($input['boutique_id'] ?? 0);
if ($boutique_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'boutique_id invalide']);
    exit;
}

// Prevent following own boutique
$ownerStmt = $pdo->prepare('SELECT id_proprietaire, nom_boutique FROM tbl_boutiques WHERE id = ? AND actif = 1 LIMIT 1');
$ownerStmt->execute([$boutique_id]);
$ownerRow = $ownerStmt->fetch(PDO::FETCH_ASSOC);
if (!$ownerRow) {
    echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
    exit;
}
$ownerCustomerId = (int)($ownerRow['id_proprietaire'] ?? 0);
$boutiqueName = trim((string)($ownerRow['nom_boutique'] ?? 'Boutique'));
if ($ownerCustomerId === $cust_id) {
    echo json_encode(['success' => false, 'error' => 'Vous ne pouvez pas suivre votre propre boutique']);
    exit;
}

try {
    $followerName = trim((string)($_SESSION['customer']['cust_name'] ?? ''));
    if ($followerName === '') {
        $nameStmt = $pdo->prepare('SELECT cust_name FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $nameStmt->execute([$cust_id]);
        $followerName = trim((string)($nameStmt->fetchColumn() ?: ''));
    }

    // Check current follow status
    $checkStmt = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
    $checkStmt->execute([$cust_id, $boutique_id]);
    $alreadyFollowing = (bool)$checkStmt->fetchColumn();

    if ($alreadyFollowing) {
        // Unfollow
        $pdo->prepare('DELETE FROM follow WHERE id_follower = ? AND id_following = ?')
            ->execute([$cust_id, $boutique_id]);
        $isFollowing = false;
        $action = 'unfollow';
    } else {
        // Follow
        $notif = 'vous avez un nouveau abonner ' . $followerName;
        $pdo->prepare('INSERT INTO follow (id_follower, id_following, notification) VALUES (?, ?, ?)')
            ->execute([$cust_id, $boutique_id, $notif]);
        $isFollowing = true;
        $action = 'follow';
    }

    // Persist a detailed notification event for supplier timeline (follow + unfollow)
    $eventMessage = $action === 'follow'
        ? sprintf('[FOLLOW_EVENT] %s a commence a suivre votre boutique "%s".', $followerName !== '' ? $followerName : 'Un utilisateur', $boutiqueName)
        : sprintf('[FOLLOW_EVENT] %s s\'est desabonne de votre boutique "%s".', $followerName !== '' ? $followerName : 'Un utilisateur', $boutiqueName);

    try {
        $columnsStmt = $pdo->query('SHOW COLUMNS FROM notification');
        $availableColumns = [];
        foreach ($columnsStmt->fetchAll(PDO::FETCH_ASSOC) as $colRow) {
            $name = (string)($colRow['Field'] ?? '');
            if ($name !== '') {
                $availableColumns[$name] = true;
            }
        }

        $insertCols = [];
        $insertVals = [];
        $insertParams = [];

        if (isset($availableColumns['id_follower'])) {
            $insertCols[] = 'id_follower';
            $insertVals[] = '?';
            $insertParams[] = $ownerCustomerId;
        }
        if (isset($availableColumns['id_boutique'])) {
            $insertCols[] = 'id_boutique';
            $insertVals[] = '?';
            $insertParams[] = $boutique_id;
        }
        if (isset($availableColumns['notification'])) {
            $insertCols[] = 'notification';
            $insertVals[] = '?';
            $insertParams[] = $eventMessage;
        }
        if (isset($availableColumns['vues'])) {
            $insertCols[] = 'vues';
            $insertVals[] = '?';
            $insertParams[] = 0;
        }
        if (isset($availableColumns['date_du_suiveur'])) {
            $insertCols[] = 'date_du_suiveur';
            $insertVals[] = '?';
            $insertParams[] = date('Y-m-d H:i:s');
        }
        if (isset($availableColumns['created_at'])) {
            $insertCols[] = 'created_at';
            $insertVals[] = '?';
            $insertParams[] = date('Y-m-d H:i:s');
        }

        if (!empty($insertCols)) {
            $sql = 'INSERT INTO notification (' . implode(', ', $insertCols) . ') VALUES (' . implode(', ', $insertVals) . ')';
            $pdo->prepare($sql)->execute($insertParams);

            send_expo_push_to_user($pdo, $ownerCustomerId, $action === 'follow' ? 'Nouveau abonné !' : 'Désabonnement', $eventMessage, [
                'type' => 'follow',
                'boutique_id' => $boutique_id,
                'follower_id' => $cust_id,
                'action' => $action,
            ]);
        }
    } catch (Throwable $ignored) {
        // Best effort only: keep follow/unfollow successful even if notification insert fails.
    }

    // Get updated followers count
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM follow WHERE id_following = ?');
    $countStmt->execute([$boutique_id]);
    $followersCount = (int)$countStmt->fetchColumn();

    echo json_encode([
        'success'         => true,
        'is_following'    => $isFollowing,
        'followers_count' => $followersCount,
        'action'          => $action,
        'event_message'   => $eventMessage,
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
