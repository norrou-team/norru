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
    if ($sid === '') {
        return null;
    }
    return $sid;
}

$sid = _resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("style/admin/inc/config.php");

function _resolve_customer_id_from_session(): int {
    $customer = $_SESSION['customer'] ?? null;
    if (!is_array($customer)) {
        return 0;
    }
    return (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0);
}

function _notif_web_base(): string {
    $scriptName = trim((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($scriptName, '/fetch_notifications.php');
    $projectPath = $pos === false ? rtrim(dirname($scriptName), '/') : rtrim(substr($scriptName, 0, $pos), '/');
    if ($projectPath === '.') {
        $projectPath = '';
    }
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return $projectPath;
    }
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _notif_to_abs_url(string $value, string $base, string $prefix = ''): ?string {
    $trimmed = trim($value);
    if ($trimmed === '') {
        return null;
    }
    if (preg_match('#^(https?:|data:)#i', $trimmed)) {
        return $trimmed;
    }
    if ($prefix !== '' && !preg_match('#^assets/#i', $trimmed) && $trimmed[0] !== '/') {
        return rtrim($base, '/') . '/' . trim($prefix, '/') . '/' . rawurlencode($trimmed);
    }
    return rtrim($base, '/') . '/' . ltrim($trimmed, '/');
}

function _notif_logo_url(?string $boutiqueName, ?string $logo, string $base): ?string {
    $name = trim((string)($boutiqueName ?? ''));
    $logoValue = trim((string)($logo ?? ''));
    if ($name === '' || $logoValue === '') {
        return null;
    }
    if (preg_match('#^(https?:|data:)#i', $logoValue)) {
        return $logoValue;
    }
    if (preg_match('#^assets/#i', $logoValue) || $logoValue[0] === '/') {
        return rtrim($base, '/') . '/' . ltrim($logoValue, '/');
    }
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($name) . '/' . rawurlencode($logoValue);
}

function _decode_notification_message(string $message): array {
    if (preg_match('/^\[\[reply:(\d+):(\d):([A-Za-z0-9\-_]*)\]\]\n?(.*)$/s', $message, $matches)) {
        $encoded = (string)$matches[3];
        $padding = strlen($encoded) % 4;
        if ($padding > 0) {
            $encoded .= str_repeat('=', 4 - $padding);
        }
        $preview = base64_decode(strtr($encoded, '-_', '+/'), true);
        return [
            'message' => trim((string)$matches[4]),
            'reply_preview' => is_string($preview) ? trim($preview) : '',
        ];
    }

    return [
        'message' => trim($message),
        'reply_preview' => '',
    ];
}

function _message_feed_text(?string $message, ?string $media): string {
    $decoded = _decode_notification_message((string)($message ?? ''));
    $text = trim((string)($decoded['message'] ?? ''));
    if ($text !== '') {
        return $text;
    }

    $replyPreview = trim((string)($decoded['reply_preview'] ?? ''));
    if ($replyPreview !== '') {
        return $replyPreview;
    }

    $mediaValue = trim((string)($media ?? ''));
    if ($mediaValue !== '') {
        return 'Média';
    }

    return 'Nouveau message';
}

$id_session = _resolve_customer_id_from_session();
$baseUrl = _notif_web_base();
if ($id_session <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Utilisateur non connecté',
        'feed' => [],
        'messageFeed' => [],
        'totalUnread' => 0,
        'totalMessageUnread' => 0,
    ]);
    exit;
}

$feed = [];
$messageFeed = [];

// If this user is a boutique owner, also pull data for their boutique
$vendorBoutiqueId = 0;
try {
    $vbStmt = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE id_proprietaire = ? LIMIT 1');
    $vbStmt->execute([$id_session]);
    $vendorBoutiqueId = (int)($vbStmt->fetchColumn() ?: 0);
} catch (Throwable $e) {
    // ignore — not a vendor or table issue
}

// Build inclusive ID sets for queries
$followIds = [$id_session];
if ($vendorBoutiqueId > 0) {
    $followIds[] = $vendorBoutiqueId;
}
$followPlaceholders = implode(',', array_fill(0, count($followIds), '?'));

$senderIds = [$id_session];
$receiverIds = [$id_session];
$senderPlaceholders = implode(',', array_fill(0, count($senderIds), '?'));
$receiverPlaceholders = implode(',', array_fill(0, count($receiverIds), '?'));

// Notifications follow
try {
    $followStmt = $pdo->prepare("
        SELECT f.id, f.vues, f.date_du_suiveur, f.notification, c.cust_name
        FROM follow f
        JOIN tbl_customer c ON f.id_follower = c.cust_id
        WHERE f.id_following IN ($followPlaceholders)
          AND COALESCE(f.vues, 0) <> 2
        ORDER BY f.date_du_suiveur DESC
        LIMIT 30
    ");
    $followStmt->execute($followIds);
    $followNotifs = $followStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($followNotifs as $n) {
        $rawId = trim((string)($n['id'] ?? ''));
        if ($rawId === '' || $rawId === '0') {
            $rawId = 'x' . substr(sha1(
                'follow|' .
                (string)($n['date_du_suiveur'] ?? '') . '|' .
                (string)($n['cust_name'] ?? '') . '|' .
                (string)($n['notification'] ?? '')
            ), 0, 12);
        }
        $subtitle = trim((string)($n['notification'] ?? ''));
        if ($subtitle === '') {
            $subtitle = 'vous suit maintenant';
        }
        $feed[] = [
            'id' => 'follow-' . $rawId,
            'type' => 'follow',
            'title' => (string)($n['cust_name'] ?? 'Utilisateur'),
            'subtitle' => $subtitle,
            'created_at' => (string)($n['date_du_suiveur'] ?? ''),
            'unread' => ((int)($n['vues'] ?? 0) === 0),
        ];
    }
} catch (Throwable $e) {
    // ignore and continue
}

// Notifications produits
try {
    $productWhere = 'n.id_follower = ?';
    $productParams = [$id_session];
    if ($vendorBoutiqueId > 0) {
        $productWhere = '(n.id_follower = ? OR n.id_boutique = ?)';
        $productParams[] = $vendorBoutiqueId;
    }

    $productStmt = $pdo->prepare("
        SELECT n.id, n.vues, n.date_du_suiveur, n.notification, b.nom_boutique
        FROM notification n
        JOIN tbl_boutiques b ON n.id_boutique = b.id
        WHERE $productWhere
          AND COALESCE(n.vues, 0) <> 2
        ORDER BY n.date_du_suiveur DESC
        LIMIT 30
    ");
    $productStmt->execute($productParams);
    $productNotifs = $productStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($productNotifs as $n) {
        $rawId = trim((string)($n['id'] ?? ''));
        if ($rawId === '' || $rawId === '0') {
            $rawId = 'x' . substr(sha1(
                'notification|' .
                (string)($n['date_du_suiveur'] ?? '') . '|' .
                (string)($n['nom_boutique'] ?? '') . '|' .
                (string)($n['notification'] ?? '')
            ), 0, 12);
        }
        $rawMessage = trim((string)($n['notification'] ?? ''));
        $isFollowEvent = (strpos($rawMessage, '[FOLLOW_EVENT]') === 0);
        $subtitle = $rawMessage;
        if ($isFollowEvent) {
            $subtitle = trim(substr($rawMessage, strlen('[FOLLOW_EVENT]')));
        }
        if ($subtitle === '') {
            $subtitle = $isFollowEvent
                ? 'Mouvement de follower detecte sur votre boutique.'
                : 'vient de publier un nouveau produit';
        }

        $feed[] = [
            'id' => ($isFollowEvent ? 'follow-event-' : 'product-') . $rawId,
            'type' => $isFollowEvent ? 'follow' : 'product',
            'title' => $isFollowEvent ? 'Activite abonnements' : (string)($n['nom_boutique'] ?? 'Boutique'),
            'subtitle' => $subtitle,
            'created_at' => (string)($n['date_du_suiveur'] ?? ''),
            'unread' => ((int)($n['vues'] ?? 0) === 0),
        ];
    }
} catch (Throwable $e) {
    // ignore and continue
}

// Messages envoyés/reçus
try {
    $msgParams = array_merge($senderIds, $receiverIds);
    $msgStmt = $pdo->prepare("
     SELECT m.msg_id, m.sender_id, m.receiver_id, m.message, m.created_at, m.vus, m.media,
               c.cust_name AS sender_name,
         c.photo_profil AS sender_photo,
         cc.cust_name AS customer_name,
         cc.photo_profil AS customer_photo,
               conv.boutique_id AS conv_boutique_id,
         conv.cust_id AS conv_cust_id,
         conv.conv_id AS conv_id,
         b.nom_boutique AS conv_boutique_name,
         b.id_proprietaire AS owner_id,
         s.logo AS boutique_logo
        FROM tbl_messages m
        LEFT JOIN tbl_customer c ON m.sender_id = c.cust_id
        LEFT JOIN tbl_conversations conv ON conv.conv_id = m.conv_id
     LEFT JOIN tbl_customer cc ON cc.cust_id = conv.cust_id
        LEFT JOIN tbl_boutiques b ON b.id = conv.boutique_id
     LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        WHERE m.sender_id IN ($senderPlaceholders) OR m.receiver_id IN ($receiverPlaceholders)
        ORDER BY m.created_at DESC
        LIMIT 40
    ");
    $msgStmt->execute($msgParams);
    $rows = $msgStmt->fetchAll(PDO::FETCH_ASSOC);
    // Nouvelle logique : ne garder que le dernier message par vraie conversation client <-> boutique.
    $lastMessages = [];
    foreach ($rows as $m) {
        $receiverId = (int)($m['receiver_id'] ?? 0);
        $senderId = (int)($m['sender_id'] ?? 0);
        // Déterminer la boutique associée à ce message
        $boutiqueId = (int)($m['conv_boutique_id'] ?? 0);
        if ($boutiqueId <= 0) {
            if ((int)($m['sender_id']) === $id_session) {
                $boutiqueId = (int)($m['receiver_id'] ?? 0);
            } else {
                $boutiqueId = (int)($m['sender_id'] ?? 0);
            }
        }
        if ($boutiqueId <= 0) continue;

        $convId = (int)($m['conv_id'] ?? 0);
        $customerIdForConversation = (int)($m['conv_cust_id'] ?? 0);
        if ($vendorBoutiqueId > 0 && $boutiqueId === $vendorBoutiqueId) {
            $customerIdForConversation = (int)($m['conv_cust_id'] ?? 0);
        }
        if ($customerIdForConversation <= 0 && $convId > 0) {
            $customerIdForConversation = (int)($senderId === $id_session ? ($m['receiver_id'] ?? 0) : ($m['sender_id'] ?? 0));
        }
        // Clé unique: conv_id si disponible, sinon couple client-boutique.
        $key = $convId > 0 ? ('conv-' . $convId) : ('cb-' . $customerIdForConversation . '-' . $boutiqueId);
        // Si déjà un message plus récent pour cette boutique, ignorer
        if (isset($lastMessages[$key])) continue;

        $isReceived = $receiverId === $id_session;
        $rawMessage = _message_feed_text((string)($m['message'] ?? ''), (string)($m['media'] ?? ''));
        $unread = $isReceived && ((int)($m['vus'] ?? 0) === 0);
        $peerTitle = '';
        $peerAvatarUrl = null;
        $selfAvatarUrl = null;

        if ($vendorBoutiqueId > 0 && $boutiqueId === $vendorBoutiqueId) {
            $peerTitle = trim((string)($m['customer_name'] ?? ''));
            if ($peerTitle === '' && $isReceived) {
                $peerTitle = trim((string)($m['sender_name'] ?? ''));
            }
            if ($peerTitle === '') {
                $peerTitle = 'Client';
            }
            $peerAvatarUrl = _notif_to_abs_url((string)($m['customer_photo'] ?? ($m['sender_photo'] ?? '')), $baseUrl, 'assets/uploads/profil');
            $selfAvatarUrl = _notif_logo_url((string)($m['conv_boutique_name'] ?? ''), (string)($m['boutique_logo'] ?? ''), $baseUrl);
        } else {
            $peerTitle = trim((string)($m['conv_boutique_name'] ?? ''));
            if ($peerTitle === '' && $senderId !== $id_session) {
                $peerTitle = trim((string)($m['sender_name'] ?? ''));
            }
            if ($peerTitle === '') {
                $peerTitle = $isReceived ? 'Message reçu' : 'Message envoyé';
            }
            $peerAvatarUrl = _notif_logo_url((string)($m['conv_boutique_name'] ?? ''), (string)($m['boutique_logo'] ?? ''), $baseUrl);
            $selfAvatarUrl = _notif_to_abs_url((string)($m['customer_photo'] ?? ''), $baseUrl, 'assets/uploads/profil');
        }

        $lastMessages[$key] = [
            'id' => 'message-' . (string)($m['msg_id'] ?? ''),
            'conv_id' => $convId,
            'perspective' => ($vendorBoutiqueId > 0 && $boutiqueId === $vendorBoutiqueId) ? 'vendor' : 'client',
            'direction' => $isReceived ? 'received' : 'sent',
            'title' => $peerTitle,
            'subtitle' => $isReceived ? $rawMessage : ('Vous: ' . $rawMessage),
            'created_at' => (string)($m['created_at'] ?? ''),
            'unread' => $unread,
            'boutique_id' => $boutiqueId,
            'peer_id' => $vendorBoutiqueId > 0 && $boutiqueId === $vendorBoutiqueId
                ? (int)($senderId === $id_session ? ($m['receiver_id'] ?? 0) : ($m['sender_id'] ?? 0))
                : (int)($m['owner_id'] ?? 0),
            'avatar_url' => $peerAvatarUrl,
            'self_avatar_url' => $selfAvatarUrl,
        ];
    }
    // Remplir le feed avec les derniers messages par boutique (ordre décroissant)
    $messageFeed = array_values($lastMessages);
} catch (Throwable $e) {
    // ignore and continue
}

usort($feed, static function ($a, $b) {
    return strtotime((string)($b['created_at'] ?? '')) <=> strtotime((string)($a['created_at'] ?? ''));
});

$totalUnread = 0;
foreach ($feed as $n) {
    if (!empty($n['unread'])) {
        $totalUnread++;
    }
}

$totalMessageUnread = 0;
foreach ($messageFeed as $m) {
    if (!empty($m['unread'])) {
        $totalMessageUnread++;
    }
}

echo json_encode([
    'success' => true,
    'feed' => array_slice($feed, 0, 40),
    'messageFeed' => $messageFeed,
    'totalUnread' => $totalUnread,
    'totalMessageUnread' => $totalMessageUnread,
]);
?>
