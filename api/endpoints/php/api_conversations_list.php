<?php
/**
 * api_conversations_list.php
 * GET — returns conversations for the current user, from BOTH the customer
 * perspective (cust_id = me) and the vendor perspective (boutique_id IN
 * boutiques I own). Each row includes peer name/avatar, last message preview,
 * unread count, archived flag and a relative "when" string.
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function _resolve_session_id_conv(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_SERVER['HTTP_X_SESSION_ID'] ?? null;
    }
    if (!is_string($sid) || trim($sid) === '') {
        $sid = $_GET['session_id'] ?? null;
    }
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = _resolve_session_id_conv();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) {
    session_id($sid);
}
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function _conv_me_id(): int {
    $c = $_SESSION['customer'] ?? null;
    if (!is_array($c)) return 0;
    $raw = $c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0;
    return (int)$raw;
}

function _conv_relative_time(string $datetime): string {
    $ts = strtotime($datetime);
    if ($ts <= 0) return '';
    $diff = time() - $ts;
    if ($diff < 60) return "À l'instant";
    if ($diff < 3600) return floor($diff / 60) . ' min';
    if ($diff < 86400) return date('H:i', $ts);
    if ($diff < 172800) return 'Hier';
    if ($diff < 604800) return floor($diff / 86400) . ' jours';
    return date('d/m/Y', $ts);
}

function _conv_decode_message_preview(string $message): string {
    if (preg_match('/^\[\[reply:(\d+):(\d):([A-Za-z0-9\-_]*)\]\]\n?(.*)$/s', $message, $matches)) {
        $message = (string)$matches[4];
    }

    return trim($message);
}

function _conv_preview_text(?string $message): string {
    $preview = _conv_decode_message_preview((string)($message ?? ''));
    if ($preview !== '') {
        return $preview;
    }

    return 'Média';
}

function _conv_web_base(): string {
    $script = trim((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/api/endpoints/php/');
    $projectPath = $pos === false ? '' : rtrim(substr($script, 0, $pos), '/');
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return $projectPath;
    }
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function _conv_photo_url(?string $photo, string $base): ?string {
    $value = trim((string)($photo ?? ''));
    if ($value === '') {
        return null;
    }
    if (preg_match('#^(https?:|data:)#i', $value)) {
        return $value;
    }
    if (preg_match('#^assets/#i', $value) || $value[0] === '/') {
        return rtrim($base, '/') . '/' . ltrim($value, '/');
    }
    return rtrim($base, '/') . '/assets/uploads/profil/' . rawurlencode($value);
}

function _conv_logo_url(?string $boutiqueName, ?string $logo, string $base): ?string {
    $name = trim((string)($boutiqueName ?? ''));
    $value = trim((string)($logo ?? ''));
    if ($name === '' || $value === '') {
        return null;
    }
    if (preg_match('#^(https?:|data:)#i', $value)) {
        return $value;
    }
    if (preg_match('#^assets/#i', $value) || $value[0] === '/') {
        return rtrim($base, '/') . '/' . ltrim($value, '/');
    }
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($name) . '/' . rawurlencode($value);
}

$me = _conv_me_id();
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'not_logged_in', 'items' => []]);
    exit;
}

try {
    $baseUrl = _conv_web_base();
    // 1) Boutiques owned by me (vendor perspective)
    $stmt = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE id_proprietaire = ?');
    $stmt->execute([$me]);
    $myBoutiqueIds = array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'id'));

    $items = [];

    // 2) Client perspective — conversations where I am the customer
    $sqlCust = "
        SELECT c.conv_id, c.cust_id, c.boutique_id, c.last_message, c.last_update,
               c.archived_by_cust AS archived,
             b.nom_boutique AS peer_name,
             b.nom_boutique AS boutique_name,
             s.logo AS boutique_logo
        FROM tbl_conversations c
        LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id
         LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
        WHERE c.cust_id = :me
        ORDER BY c.last_update DESC
    ";
    $st = $pdo->prepare($sqlCust);
    $st->execute(['me' => $me]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $convId = (int)$r['conv_id'];
        $boutiqueId = (int)$r['boutique_id'];
        // Unread = messages sent to me by the boutique side (sender_id != me) and not seen
        $u = $pdo->prepare(
            'SELECT COUNT(*) FROM tbl_messages WHERE conv_id = ? AND sender_id <> ? AND vus = 0'
        );
        $u->execute([$convId, $me]);
        $unread = (int)$u->fetchColumn();

        $items[] = [
            'id'           => 'c-' . $convId,
            'conv_id'      => $convId,
            'boutique_id'  => $boutiqueId,
            'perspective'  => 'client',
            'peer_id'      => $boutiqueId,
            'peer_name'    => (string)($r['peer_name'] ?? 'Boutique'),
            'avatar_url'   => _conv_logo_url((string)($r['boutique_name'] ?? ''), (string)($r['boutique_logo'] ?? ''), $baseUrl),
            'self_avatar_url' => null,
            'preview'      => _conv_preview_text($r['last_message'] ?? null),
            'last_update'  => (string)($r['last_update'] ?? ''),
            'when'         => _conv_relative_time((string)($r['last_update'] ?? '')),
            'unread'       => $unread,
            'archived'     => (int)($r['archived'] ?? 0) === 1,
        ];
    }

    // 3) Vendor perspective — conversations targeting one of my boutiques
    if (!empty($myBoutiqueIds)) {
        $placeholders = implode(',', array_fill(0, count($myBoutiqueIds), '?'));
        $sqlVend = "
            SELECT c.conv_id, c.cust_id, c.boutique_id, c.last_message, c.last_update,
                   c.archived_by_vendor AS archived,
                     COALESCE(NULLIF(TRIM(cu.cust_name), ''), cu.cust_email, 'Client') AS peer_name,
                     cu.photo_profil AS peer_avatar,
                     b.nom_boutique AS boutique_name,
                     s.logo AS boutique_logo
            FROM tbl_conversations c
                 LEFT JOIN tbl_customer cu ON cu.cust_id = c.cust_id
                 LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id
                 LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
            WHERE c.boutique_id IN ($placeholders)
              AND c.cust_id <> ?
            ORDER BY c.last_update DESC
        ";
        $params = $myBoutiqueIds;
        $params[] = $me; // exclude self-chats
        $sv = $pdo->prepare($sqlVend);
        $sv->execute($params);
        foreach ($sv->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $convId = (int)$r['conv_id'];
            $custId = (int)$r['cust_id'];
            // Unread for vendor = messages sent by the customer that are not seen
            $u = $pdo->prepare(
                'SELECT COUNT(*) FROM tbl_messages WHERE conv_id = ? AND sender_id = ? AND vus = 0'
            );
            $u->execute([$convId, $custId]);
            $unread = (int)$u->fetchColumn();

            $items[] = [
                'id'           => 'v-' . $convId,
                'conv_id'      => $convId,
                'boutique_id'  => (int)($r['boutique_id'] ?? 0),
                'perspective'  => 'vendor',
                'peer_id'      => $custId,
                'peer_name'    => (string)$r['peer_name'],
                'avatar_url'   => _conv_photo_url($r['peer_avatar'] ?? null, $baseUrl),
                'self_avatar_url' => _conv_logo_url((string)($r['boutique_name'] ?? ''), (string)($r['boutique_logo'] ?? ''), $baseUrl),
                'preview'      => _conv_preview_text($r['last_message'] ?? null),
                'last_update'  => (string)($r['last_update'] ?? ''),
                'when'         => _conv_relative_time((string)($r['last_update'] ?? '')),
                'unread'       => $unread,
                'archived'     => (int)($r['archived'] ?? 0) === 1,
            ];
        }
    }

    // Sort merged list by last_update DESC
    usort($items, static function ($a, $b) {
        return strcmp((string)$b['last_update'], (string)$a['last_update']);
    });

    $totalUnread = 0;
    foreach ($items as $it) {
        if (!$it['archived']) $totalUnread += (int)$it['unread'];
    }

    echo json_encode([
        'success'      => true,
        'items'        => $items,
        'count'        => count($items),
        'total_unread' => $totalUnread,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => 'server_error', 'items' => []]);
}
