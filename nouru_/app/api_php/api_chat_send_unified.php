<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_chat_send_unified');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _send_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $raw = json_decode(file_get_contents('php://input'), true) ?: [];
        $sid = $raw['session_id'] ?? null;
    }
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

function _send_web_base(): string {
    $s = str_replace('\\', '/', trim((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $p = strpos($s, $marker);
        if ($p !== false) {
            $projectPath = rtrim(substr($s, 0, $p), '/');
            break;
        }
    }
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $projectPath;
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _send_parse_media_json($raw): array {
    if ($raw === null) return [];
    if (is_array($raw)) return array_values(array_filter(array_map('strval', $raw)));
    $s = trim((string)$raw);
    if ($s === '') return [];
    $decoded = json_decode($s, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return array_values(array_filter(array_map('strval', $decoded)));
    }
    return [$s];
}

function _send_to_media_url(string $path, string $base): string {
    $p = str_replace('\\', '/', trim($path));
    if ($p === '') return '';
    if (preg_match('#^https?://#i', $p)) return $p;
    if ($base === '') return $p;
    if ($p[0] === '/') return $base . $p;
    return $base . '/' . ltrim($p, '/');
}

function _send_media_summary_label(array $mediaPaths): string {
    if (count($mediaPaths) === 0) return 'Message';
    $allVideo = true;
    $allImage = true;
    foreach ($mediaPaths as $path) {
        $isVideo = (bool)preg_match('/\.(mp4|mov|webm|m4v|avi|mkv)$/i', (string)$path);
        $allVideo = $allVideo && $isVideo;
        $allImage = $allImage && !$isVideo;
    }
    if ($allVideo) return count($mediaPaths) > 1 ? 'Vidéos' : 'Vidéo';
    if ($allImage) return count($mediaPaths) > 1 ? 'Photos' : 'Photo';
    return 'Média';
}

function _send_decode_reply_message(string $message): array {
    if (strpos($message, '[[auto_reply]]') === 0) {
        $message = preg_replace('/^\[\[auto_reply\]\]\n?/s', '', $message) ?? $message;
    }

    if (preg_match('/^\[\[reply:(\d+):(\d):([A-Za-z0-9\-_]*)\]\]\n?(.*)$/s', $message, $matches)) {
        $encoded = (string)$matches[3];
        $padding = strlen($encoded) % 4;
        if ($padding > 0) {
            $encoded .= str_repeat('=', 4 - $padding);
        }
        $preview = base64_decode(strtr($encoded, '-_', '+/'), true);
        return [
            'message' => (string)$matches[4],
            'reply_to_id' => (int)$matches[1],
            'reply_has_media' => (bool)((int)$matches[2]),
            'reply_preview' => is_string($preview) ? $preview : '',
        ];
    }

    return [
        'message' => $message,
        'reply_to_id' => null,
        'reply_has_media' => false,
        'reply_preview' => null,
    ];
}

function _send_encode_reply_message(string $message, int $replyToId, string $replyPreview, bool $replyHasMedia): string {
    if ($replyToId <= 0) {
        return $message;
    }
    $encodedPreview = rtrim(strtr(base64_encode($replyPreview), '+/', '-_'), '=');
    return sprintf('[[reply:%d:%d:%s]]\n%s', $replyToId, $replyHasMedia ? 1 : 0, $encodedPreview, $message);
}

function _send_ensure_conversation_integrity(PDO $pdo): void {
    try {
        $dupStmt = $pdo->query("
            SELECT cust_id, boutique_id, GROUP_CONCAT(conv_id ORDER BY last_update DESC, conv_id DESC) AS ids, COUNT(*) AS cnt
            FROM tbl_conversations
            WHERE cust_id > 0 AND boutique_id > 0
            GROUP BY cust_id, boutique_id
            HAVING cnt > 1
            LIMIT 100
        ");
        $dups = $dupStmt ? $dupStmt->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($dups as $dup) {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string)($dup['ids'] ?? '')))));
            if (count($ids) < 2) continue;
            $keep = array_shift($ids);
            foreach ($ids as $oldConvId) {
                $pdo->prepare('UPDATE tbl_messages SET conv_id = ? WHERE conv_id = ?')->execute([$keep, $oldConvId]);
                $pdo->prepare('DELETE FROM tbl_conversations WHERE conv_id = ?')->execute([$oldConvId]);
            }
            $lastStmt = $pdo->prepare('SELECT message, created_at FROM tbl_messages WHERE conv_id = ? ORDER BY created_at DESC, msg_id DESC LIMIT 1');
            $lastStmt->execute([$keep]);
            $last = $lastStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($last) {
                $pdo->prepare('UPDATE tbl_conversations SET last_message = ?, last_update = ? WHERE conv_id = ?')
                    ->execute([(string)($last['message'] ?? ''), (string)($last['created_at'] ?? date('Y-m-d H:i:s')), $keep]);
            }
        }
        // Index uniq_customer_boutique: appliquer scripts/migrate-conversation-integrity.php hors requete API.
    } catch (Throwable $e) {
        // Best effort: messaging must keep working even if legacy schema cannot be altered.
    }
}

function _send_vendor_auto_reply_table_exists(PDO $pdo): bool {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'tbl_vendor_auto_replies'");
        return $stmt && (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function _send_insert_vendor_auto_reply(PDO $pdo, int $convId, int $boutiqueId, int $customerId, int $ownerId): ?array {
    if ($convId <= 0 || $boutiqueId <= 0 || $customerId <= 0 || $ownerId <= 0 || $customerId === $ownerId) {
        return null;
    }
    if (!_send_vendor_auto_reply_table_exists($pdo)) {
        return null;
    }

    try {
        $cfgStmt = $pdo->prepare('SELECT enabled, message FROM tbl_vendor_auto_replies WHERE boutique_id = ? AND vendor_id = ? LIMIT 1');
        $cfgStmt->execute([$boutiqueId, $ownerId]);
        $cfg = $cfgStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $message = trim((string)($cfg['message'] ?? ''));
        if (!$cfg || (int)($cfg['enabled'] ?? 0) !== 1 || $message === '') {
            return null;
        }

        $alreadyStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_messages WHERE conv_id = ? AND sender_id = ? AND receiver_id = ? AND message LIKE '[[auto_reply]]%' LIMIT 1");
        $alreadyStmt->execute([$convId, $ownerId, $customerId]);
        if ((int)$alreadyStmt->fetchColumn() > 0) {
            return null;
        }

        $stored = "[[auto_reply]]\n" . $message;
        $insert = $pdo->prepare('INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu, created_at, media) VALUES (?, ?, ?, ?, 0, 0, NOW(), NULL)');
        $insert->execute([$convId, $ownerId, $customerId, $stored]);
        $msgId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE tbl_conversations SET last_message = ?, last_update = NOW(), archived_by_cust = 0, archived_by_vendor = 0 WHERE conv_id = ? LIMIT 1')
            ->execute([$stored, $convId]);

        return [
            'id' => $msgId,
            'sender_id' => $ownerId,
            'receiver_id' => $customerId,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s'),
            'is_mine' => false,
            'vus' => 0,
            'lu' => 0,
            'is_read' => false,
            'media_urls' => [],
            'reply_to_id' => null,
            'reply_preview' => null,
            'reply_has_media' => false,
        ];
    } catch (Throwable $e) {
        return null;
    }
}

$sid = _send_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_push_helpers.php';

$customer = $_SESSION['customer'] ?? null;
$me = is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0) : 0;
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
$isJson = strpos($contentType, 'application/json') !== false;

$convId = 0;
$receiverId = 0;
$boutiqueId = 0;
$message = '';
$replyToId = 0;
$replyPreview = '';
$replyHasMedia = false;
$mediaPaths = [];

if ($isJson) {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $convId = (int)($input['conv_id'] ?? 0);
    $receiverId = (int)($input['receiver_id'] ?? 0);
    $boutiqueId = (int)($input['boutique_id'] ?? 0);
    $message = trim((string)($input['message'] ?? ''));
    $replyToId = (int)($input['reply_to_id'] ?? 0);
    $replyPreview = trim((string)($input['reply_preview'] ?? ''));
    $replyHasMedia = in_array((string)($input['reply_has_media'] ?? ''), ['1', 'true', 'yes'], true);
    $mediaPaths = _send_parse_media_json($input['media'] ?? null);
} else {
    $convId = (int)($_POST['conv_id'] ?? 0);
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    $boutiqueId = (int)($_POST['boutique_id'] ?? 0);
    $message = trim((string)($_POST['message'] ?? ''));
    $replyToId = (int)($_POST['reply_to_id'] ?? 0);
    $replyPreview = trim((string)($_POST['reply_preview'] ?? ''));
    $replyHasMedia = in_array((string)($_POST['reply_has_media'] ?? ''), ['1', 'true', 'yes'], true);

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'webm', 'm4v', 'avi', 'mkv'];
    $uploadDir = dirname(__FILE__, 4) . '/uploads/chat';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }

    $filesData = $_FILES['media'] ?? ($_FILES['media[]'] ?? null);
    if (is_array($filesData) && isset($filesData['name'])) {
        $names = $filesData['name'];
        $tmps = $filesData['tmp_name'] ?? [];
        $errors = $filesData['error'] ?? [];
        if (!is_array($names)) {
            $names = [$names];
            $tmps = [$filesData['tmp_name'] ?? ''];
            $errors = [$filesData['error'] ?? UPLOAD_ERR_NO_FILE];
        }
        for ($i = 0; $i < count($names); $i++) {
            $name = (string)($names[$i] ?? '');
            $tmp = (string)($tmps[$i] ?? '');
            $err = (int)($errors[$i] ?? UPLOAD_ERR_NO_FILE);
            if ($name === '' || $tmp === '' || $err !== UPLOAD_ERR_OK) continue;
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) continue;
            $targetFile = 'chat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetAbs = $uploadDir . '/' . $targetFile;
            if (@move_uploaded_file($tmp, $targetAbs)) {
                $mediaPaths[] = 'uploads/chat/' . $targetFile;
            }
        }
    }
}

if ($message === '' && count($mediaPaths) === 0) {
    echo json_encode(['success' => false, 'error' => 'Message ou média requis']);
    exit;
}

try {
    $baseUrl = _send_web_base();
    _send_ensure_conversation_integrity($pdo);
    $conversation = null;
    $ownerId = 0;
    $isVendorOwner = false;
    $autoReplyItem = null;

    if ($convId > 0) {
        $convStmt = $pdo->prepare('SELECT conv_id, cust_id, boutique_id FROM tbl_conversations WHERE conv_id = ? LIMIT 1');
        $convStmt->execute([$convId]);
        $conversation = $convStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$conversation) {
            echo json_encode(['success' => false, 'error' => 'Conversation introuvable']);
            exit;
        }
        $boutiqueId = (int)($conversation['boutique_id'] ?? 0);
        $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $ownerStmt->execute([$boutiqueId]);
        $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
        $isVendorOwner = $ownerId === $me;
        if (!$isVendorOwner && (int)($conversation['cust_id'] ?? 0) !== $me) {
            echo json_encode(['success' => false, 'error' => 'Accès refusé']);
            exit;
        }
    }

    if ($boutiqueId <= 0 && $receiverId > 0) {
        $boutiqueId = $receiverId;
    }
    if ($boutiqueId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Boutique invalide']);
        exit;
    }

    if ($ownerId <= 0) {
        $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $ownerStmt->execute([$boutiqueId]);
        $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
        $isVendorOwner = $ownerId === $me;
    }

    $customerId = $conversation ? (int)($conversation['cust_id'] ?? 0) : 0;
    if (!$isVendorOwner) {
        $customerId = $customerId > 0 ? $customerId : $me;
    } elseif ($customerId <= 0) {
        $customerId = (int)($receiverId ?: 0);
    }

    if ($customerId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Client invalide']);
        exit;
    }

    // Messaging participants are always tbl_customer.cust_id values.
    // boutique_id is kept only as the commerce context of the conversation.
    $senderId = $me;
    $targetReceiverId = $isVendorOwner ? $customerId : $ownerId;
    $pushTargetUserId = $targetReceiverId;

    if ($targetReceiverId <= 0 || $targetReceiverId === $senderId) {
        echo json_encode(['success' => false, 'error' => 'Destinataire invalide']);
        exit;
    }

    $pdo->beginTransaction();

    if ($convId <= 0) {
        $convUpsert = $pdo->prepare("\n            INSERT INTO tbl_conversations (cust_id, boutique_id, last_message, last_update, status, archived_by_cust, archived_by_vendor)\n            VALUES (:cust_id, :boutique_id, :last_message, NOW(), 'active', 0, 0)\n            ON DUPLICATE KEY UPDATE\n                last_message = VALUES(last_message),\n                last_update = NOW(),\n                archived_by_cust = 0,\n                archived_by_vendor = 0,\n                conv_id = LAST_INSERT_ID(conv_id)\n        ");
        $convUpsert->execute([
            'cust_id' => $customerId,
            'boutique_id' => $boutiqueId,
            'last_message' => $message !== '' ? $message : _send_media_summary_label($mediaPaths),
        ]);
        $convId = (int)$pdo->lastInsertId();
        if ($convId === 0) {
            $fallback = $pdo->prepare('SELECT conv_id FROM tbl_conversations WHERE cust_id = ? AND boutique_id = ? LIMIT 1');
            $fallback->execute([$customerId, $boutiqueId]);
            $convId = (int)($fallback->fetchColumn() ?: 0);
        }
    } else {
        $convUpdate = $pdo->prepare('UPDATE tbl_conversations SET last_message = ?, last_update = NOW(), archived_by_cust = 0, archived_by_vendor = 0 WHERE conv_id = ? LIMIT 1');
        $convUpdate->execute([$message !== '' ? $message : _send_media_summary_label($mediaPaths), $convId]);
    }

    $msgMediaJson = count($mediaPaths) > 0 ? json_encode($mediaPaths, JSON_UNESCAPED_SLASHES) : null;
    $storedMessage = _send_encode_reply_message($message, $replyToId, $replyPreview, $replyHasMedia);
    $msgStmt = $pdo->prepare('INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu, created_at, media) VALUES (?, ?, ?, ?, 0, 0, NOW(), ?)');
    $msgStmt->execute([$convId, $senderId, $targetReceiverId, $storedMessage, $msgMediaJson]);
    $msgId = (int)$pdo->lastInsertId();

    if (!$isVendorOwner) {
        $autoReplyItem = _send_insert_vendor_auto_reply($pdo, $convId, $boutiqueId, $customerId, $ownerId);
    }

    $pdo->commit();

    if ($pushTargetUserId > 0 && $pushTargetUserId !== $me) {
        $pushTitle = $isVendorOwner ? 'Nouveau message de votre boutique' : 'Nouveau message reçu';
        $pushBody = $message !== '' ? $message : _send_media_summary_label($mediaPaths);
        send_expo_push_to_user($pdo, $pushTargetUserId, $pushTitle, $pushBody, [
            'type' => 'message',
            'conv_id' => $convId,
            'boutique_id' => $boutiqueId,
            'sender_id' => $senderId,
        ]);
    }

    $mediaUrls = array_values(array_filter(array_map(static function ($p) use ($baseUrl) {
        return _send_to_media_url((string)$p, $baseUrl);
    }, _send_parse_media_json($msgMediaJson))));
    $decodedMessage = _send_decode_reply_message($storedMessage);

    echo json_encode([
        'success' => true,
        'conversation' => [
            'conv_id' => $convId,
            'cust_id' => $customerId,
            'boutique_id' => $boutiqueId,
            'is_vendor_owner' => $isVendorOwner,
        ],
        'message_item' => [
            'id' => $msgId,
            'sender_id' => $senderId,
            'receiver_id' => $targetReceiverId,
            'message' => (string)$decodedMessage['message'],
            'created_at' => date('Y-m-d H:i:s'),
            'is_mine' => true,
            'vus' => 0,
            'lu' => 0,
            'is_read' => false,
            'media_urls' => $mediaUrls,
            'reply_to_id' => $decodedMessage['reply_to_id'],
            'reply_preview' => $decodedMessage['reply_preview'],
            'reply_has_media' => $decodedMessage['reply_has_media'],
        ],
        'auto_reply_item' => $autoReplyItem,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
