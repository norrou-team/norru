<?php
/**
 * api_conversations_list.php
 * GET — returns conversations for the current user, from BOTH the customer
 * perspective (cust_id = me) and the vendor perspective (boutique_id IN
 * boutiques I own). Each row includes peer name/avatar, last message preview,
 * unread count, archived flag and a relative "when" string.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_conversations_list');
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

function _conv_me_type(): string {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? strtolower(trim((string)($c['type_user'] ?? 'client'))) : 'client';
}

function _conv_relative_time(string $datetime): string {
    $ts = strtotime($datetime);
    if ($ts <= 0) return '';
    $diff = time() - $ts;
    if ($diff < -60) return date('H:i', $ts);
    if ($diff < 60) return "À l'instant";
    if ($diff < 3600) return 'Il y a ' . floor($diff / 60) . ' min';
    if ($diff < 86400) return date('H:i', $ts);
    if ($diff < 172800) return 'Hier';
    if ($diff < 604800) return floor($diff / 86400) . ' jours';
    return date('d/m/Y', $ts);
}

function _conv_decode_message_preview(string $message): string {
    if (strpos($message, '[[auto_reply]]') === 0) {
        $message = preg_replace('/^\[\[auto_reply\]\]\n?/s', '', $message) ?? $message;
    }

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
    $script = str_replace('\\', '/', trim((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $pos = strpos($script, $marker);
        if ($pos !== false) {
            $projectPath = rtrim(substr($script, 0, $pos), '/');
            break;
        }
    }
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return $projectPath;
    }
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

/**
 * Photo de profil : adresse réelle si le fichier existe (anciennes IP réparées), sinon null :
 * l'app affiche alors la photo par défaut au lieu d'une image cassée.
 */
function _conv_photo_url(?string $photo, string $base): ?string {
    $value = trim((string)($photo ?? ''));
    if ($value === '') return null;
    if (preg_match('#^data:#i', $value)) return $value;
    $root = dirname(__FILE__, 4);
    if (preg_match('#^https?://#i', $value)) {
        $host = (string)(parse_url($value, PHP_URL_HOST) ?: '');
        $path = (string)(parse_url($value, PHP_URL_PATH) ?: '');
        $private = $host === 'localhost' || preg_match('/^(10\.|127\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host);
        $marker = stripos($path, 'assets/uploads/');
        if ($private && $marker !== false) {
            $rel = substr($path, $marker);
            return is_file($root . '/' . rawurldecode($rel)) ? rtrim($base, '/') . '/' . $rel : null;
        }
        return $value;
    }
    $rel = (preg_match('#^assets/#i', $value) || $value[0] === '/') ? ltrim($value, '/') : 'assets/uploads/profil/' . $value;
    if (!is_file($root . '/' . $rel)) return null;
    return rtrim($base, '/') . '/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
}

function _conv_logo_url(?string $boutiqueName, ?string $logo, string $base): ?string {
    $name = trim((string)($boutiqueName ?? ''));
    $value = trim((string)($logo ?? ''));
    if ($name === '') {
        return null;
    }
    if ($value === '') {
        $directory = dirname(__FILE__, 4) . '/boutique/admin_fin/assets/uploads/logo/' . $name;
        if (is_dir($directory)) {
            foreach (scandir($directory) ?: [] as $candidate) {
                if ($candidate === '.' || $candidate === '..') continue;
                if (preg_match('/\.(jpe?g|png|webp|gif)$/i', $candidate)) {
                    $value = $candidate;
                    break;
                }
            }
        }
        if ($value === '') return null;
    }
    if (preg_match('#^(https?:|data:)#i', $value)) {
        return $value;
    }
    if (preg_match('#^assets/#i', $value) || $value[0] === '/') {
        return rtrim($base, '/') . '/' . ltrim($value, '/');
    }
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($name) . '/' . rawurlencode($value);
}

function _conv_is_online($lastActivity): bool {
    $ts = strtotime(trim((string)($lastActivity ?? '')));
    return $ts > 0 && $ts >= (time() - 180);
}

function _conv_ensure_conversation_integrity(PDO $pdo): void {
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
        // Legacy-safe best effort.
    }
}

$me = _conv_me_id();
$meType = _conv_me_type();
if ($me <= 0) {
    echo json_encode(['success' => false, 'error' => 'not_logged_in', 'items' => []]);
    exit;
}

try {
    $baseUrl = _conv_web_base();
    _conv_ensure_conversation_integrity($pdo);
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
             b.id_proprietaire AS owner_id,
             s.logo AS boutique_logo,
             owner.last_activity AS peer_last_activity
        FROM tbl_conversations c
        LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id
         LEFT JOIN tbl_customer owner ON owner.cust_id = b.id_proprietaire
         LEFT JOIN (SELECT nom_boutique, MAX(logo) AS logo FROM tbl_settings GROUP BY nom_boutique) s ON s.nom_boutique = b.nom_boutique
        WHERE c.cust_id = :me
        ORDER BY c.last_update DESC
    ";
    $st = $pdo->prepare($sqlCust);
    $st->execute(['me' => $me]);
    $clientRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $clientUnreadByConv = [];
    if (!empty($clientRows)) {
        $clientConvIds = [];
        foreach ($clientRows as $row) {
            $id = (int)($row['conv_id'] ?? 0);
            if ($id > 0) $clientConvIds[$id] = $id;
        }
        if (!empty($clientConvIds)) {
            $convPlaceholders = implode(',', array_fill(0, count($clientConvIds), '?'));
            $u = $pdo->prepare("SELECT conv_id, COUNT(*) AS unread FROM tbl_messages WHERE receiver_id = ? AND vus = 0 AND conv_id IN ($convPlaceholders) GROUP BY conv_id");
            $u->execute(array_merge([$me], array_values($clientConvIds)));
            foreach ($u->fetchAll(PDO::FETCH_ASSOC) ?: [] as $uRow) {
                $clientUnreadByConv[(int)($uRow['conv_id'] ?? 0)] = (int)($uRow['unread'] ?? 0);
            }
        }
    }
    foreach ($clientRows as $r) {
        $convId = (int)$r['conv_id'];
        $boutiqueId = (int)$r['boutique_id'];
        $ownerId = (int)($r['owner_id'] ?? 0);
        $unread = (int)($clientUnreadByConv[$convId] ?? 0);
        $itemId = $convId > 0
            ? 'c-' . $convId
            : 'c-b' . $boutiqueId . '-p' . $ownerId . '-' . substr(md5((string)($r['last_update'] ?? '') . '|' . (string)($r['last_message'] ?? '')), 0, 8);

        $items[] = [
            'id'           => $itemId,
            'conv_id'      => $convId,
            'boutique_id'  => $boutiqueId,
            'perspective'  => 'client',
            'peer_id'      => $ownerId,
            'peer_name'    => (string)($r['peer_name'] ?? 'Boutique'),
            'avatar_url'   => _conv_logo_url((string)($r['boutique_name'] ?? ''), (string)($r['boutique_logo'] ?? ''), $baseUrl),
            'self_avatar_url' => null,
            'online'       => _conv_is_online($r['peer_last_activity'] ?? null),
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
                     cu.last_activity AS peer_last_activity,
                     b.nom_boutique AS boutique_name,
                     s.logo AS boutique_logo
            FROM tbl_conversations c
                 LEFT JOIN tbl_customer cu ON cu.cust_id = c.cust_id
                 LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id
                 LEFT JOIN (SELECT nom_boutique, MAX(logo) AS logo FROM tbl_settings GROUP BY nom_boutique) s ON s.nom_boutique = b.nom_boutique
            WHERE c.boutique_id IN ($placeholders)
              AND c.cust_id <> ?
            ORDER BY c.last_update DESC
        ";
        $params = $myBoutiqueIds;
        $params[] = $me; // exclude self-chats
        $sv = $pdo->prepare($sqlVend);
        $sv->execute($params);
        $vendorRows = $sv->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $vendorUnreadByConv = [];
        if (!empty($vendorRows)) {
            $vendorConvIds = [];
            foreach ($vendorRows as $row) {
                $id = (int)($row['conv_id'] ?? 0);
                if ($id > 0) $vendorConvIds[$id] = $id;
            }
            if (!empty($vendorConvIds)) {
                $convPlaceholders = implode(',', array_fill(0, count($vendorConvIds), '?'));
                $boutiquePlaceholders = implode(',', array_fill(0, count($myBoutiqueIds), '?'));
                $uSql = "SELECT conv_id, COUNT(*) AS unread FROM tbl_messages WHERE conv_id IN ($convPlaceholders) AND vus = 0 AND (receiver_id = ? OR receiver_id IN ($boutiquePlaceholders)) GROUP BY conv_id";
                $u = $pdo->prepare($uSql);
                $u->execute(array_merge(array_values($vendorConvIds), [$me], $myBoutiqueIds));
                foreach ($u->fetchAll(PDO::FETCH_ASSOC) ?: [] as $uRow) {
                    $vendorUnreadByConv[(int)($uRow['conv_id'] ?? 0)] = (int)($uRow['unread'] ?? 0);
                }
            }
        }
        foreach ($vendorRows as $r) {
            $convId = (int)$r['conv_id'];
            $custId = (int)$r['cust_id'];
            $boutiqueId = (int)($r['boutique_id'] ?? 0);
            $unread = (int)($vendorUnreadByConv[$convId] ?? 0);
            $itemId = $convId > 0
                ? 'v-' . $convId
                : 'v-b' . $boutiqueId . '-c' . $custId . '-' . substr(md5((string)($r['last_update'] ?? '') . '|' . (string)($r['last_message'] ?? '')), 0, 8);

            $items[] = [
                'id'           => $itemId,
                'conv_id'      => $convId,
                'boutique_id'  => $boutiqueId,
                'perspective'  => 'vendor',
                'peer_id'      => $custId,
                'peer_name'    => (string)$r['peer_name'],
                'avatar_url'   => _conv_photo_url($r['peer_avatar'] ?? null, $baseUrl),
                'self_avatar_url' => _conv_logo_url((string)($r['boutique_name'] ?? ''), (string)($r['boutique_logo'] ?? ''), $baseUrl),
                'online'       => _conv_is_online($r['peer_last_activity'] ?? null),
                'preview'      => _conv_preview_text($r['last_message'] ?? null),
                'last_update'  => (string)($r['last_update'] ?? ''),
                'when'         => _conv_relative_time((string)($r['last_update'] ?? '')),
                'unread'       => $unread,
                'archived'     => (int)($r['archived'] ?? 0) === 1,
            ];
        }
    }

    if (in_array($meType, ['fournisseur', 'vendor', 'seller'], true) && !empty($myBoutiqueIds)) {
        $items = array_values(array_filter($items, static fn($item) => ($item['perspective'] ?? '') === 'vendor'));
    } elseif (!in_array($meType, ['admin', 'administrateur'], true)) {
        $items = array_values(array_filter($items, static fn($item) => ($item['perspective'] ?? '') === 'client'));
    }

    // Defensive API-level deduplication. The database unique index is the source
    // of truth, but this also protects mobile clients while old rows are merged.
    $uniqueItems = [];
    foreach ($items as $item) {
        $convId = (int)($item['conv_id'] ?? 0);
        $key = $convId > 0
            ? (string)($item['perspective'] ?? 'client') . ':conv:' . $convId
            : (string)($item['perspective'] ?? 'client') . ':boutique:' . (int)($item['boutique_id'] ?? 0) . ':peer:' . (int)($item['peer_id'] ?? 0);
        if (!isset($uniqueItems[$key]) || strcmp((string)($item['last_update'] ?? ''), (string)($uniqueItems[$key]['last_update'] ?? '')) > 0) {
            $uniqueItems[$key] = $item;
        }
    }
    $items = array_values($uniqueItems);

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
    error_log('api_conversations_list: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error', 'items' => []]);
}
