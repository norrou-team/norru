<?php
/**
 * Mobile vendor marketing API.
 * Mirrors subscriber.php, social-media.php and slider.php for Expo.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_vendor_marketing_mobile');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function vmm_resolve_session_id(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return $sid === '' ? null : $sid;
}

$sid = vmm_resolve_session_id();
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function vmm_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vmm_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    if (!is_array($json)) $json = [];
    return array_merge($_POST ?: [], $json);
}

function vmm_user_id(): int {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0) : 0;
}

function vmm_user_type(): string {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? strtolower((string)($c['type_user'] ?? '')) : '';
}

function vmm_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function vmm_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (isset($cache[$key])) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function vmm_insert_row(PDO $pdo, string $table, array $values): int {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vmm_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) throw new RuntimeException('no_columns_for_insert');
    $cols = array_keys($filtered);
    $placeholders = array_map(static fn($c) => ':' . $c, $cols);
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', $placeholders) . ')';
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    $st->execute();
    return (int)$pdo->lastInsertId();
}

function vmm_update_row(PDO $pdo, string $table, array $values, string $where, array $whereParams): int {
    $filtered = [];
    foreach ($values as $column => $value) {
        if (vmm_column_exists($pdo, $table, (string)$column)) $filtered[$column] = $value;
    }
    if (!$filtered) return 0;
    $sets = array_map(static fn($c) => '`' . $c . '` = :' . $c, array_keys($filtered));
    $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE ' . $where;
    $st = $pdo->prepare($sql);
    foreach ($filtered as $column => $value) $st->bindValue(':' . $column, $value);
    foreach ($whereParams as $key => $value) $st->bindValue(':' . ltrim((string)$key, ':'), $value);
    $st->execute();
    return $st->rowCount();
}

function vmm_web_base(): string {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    if ($host === '') return '';
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/'] as $marker) {
        $position = strpos($script, $marker);
        if ($position !== false) {
            $projectPath = rtrim(substr($script, 0, $position), '/');
            break;
        }
    }
    return $scheme . '://' . $host . $projectPath;
}

function vmm_photo_url(?string $photo, string $base): ?string {
    $value = trim((string)($photo ?? ''));
    if ($value === '') return null;
    if (preg_match('#^(https?:|data:)#i', $value)) return $value;
    $value = str_replace('\\', '/', $value);
    if (preg_match('#^/#', $value)) return rtrim($base, '/') . $value;
    if (strpos($value, '/') !== false) return rtrim($base, '/') . '/' . ltrim($value, '/');
    return rtrim($base, '/') . '/assets/uploads/profil/' . rawurlencode($value);
}

function vmm_slider_photo_url(?string $shop, ?string $photo, string $base): ?string {
    $name = trim((string)($shop ?? ''));
    $value = trim((string)($photo ?? ''));
    if ($value === '') return null;
    if (preg_match('#^(https?:|data:)#i', $value)) return $value;
    if (preg_match('#^/#', $value)) return rtrim($base, '/') . $value;
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($name) . '/' . rawurlencode($value);
}

function vmm_social_defaults(): array {
    return [
        'Facebook' => 'fa fa-facebook',
        'Instagram' => 'fa fa-instagram',
        'WhatsApp' => 'fa fa-whatsapp',
        'YouTube' => 'fa fa-youtube-play',
    ];
}

function vmm_social_key(string $name): string {
    $key = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
    return $key === 'youtubeplay' ? 'youtube' : $key;
}

function vmm_normalize_social_url(string $name, string $url): ?string {
    $value = trim($url);
    if ($value === '') return null;
    $lower = strtolower($name);
    if (strpos($lower, 'whatsapp') !== false && preg_match('/^\+?[0-9\s\-()]+$/', $value)) {
        $digits = preg_replace('/\D+/', '', $value);
        return $digits !== '' ? 'https://wa.me/' . $digits : null;
    }
    if (!preg_match('#^https?://#i', $value) && preg_match('/\./', $value)) $value = 'https://' . $value;
    $san = filter_var($value, FILTER_SANITIZE_URL);
    return filter_var($san, FILTER_VALIDATE_URL) ? $san : null;
}

function vmm_resolve_boutique(PDO $pdo, int $requestedId, int $uid): array {
    if ($uid <= 0) vmm_json(['success' => false, 'error' => 'unauthorized'], 401);
    if ($requestedId > 0) {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requestedId]);
    } else {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire, actif FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $st->execute([$uid]);
    }
    $b = $st->fetch(PDO::FETCH_ASSOC);
    if (!$b) vmm_json(['success' => false, 'error' => 'no_boutique'], 404);
    $isOwner = (int)($b['id_proprietaire'] ?? 0) === $uid;
    $isAdmin = in_array(vmm_user_type(), ['admin', 'administrateur'], true);
    if (!$isOwner && !$isAdmin) vmm_json(['success' => false, 'error' => 'forbidden'], 403);
    return [
        'id' => (int)$b['id'],
        'name' => (string)($b['nom_boutique'] ?? 'Boutique'),
        'active' => (int)($b['actif'] ?? 0),
        'owner_id' => (int)($b['id_proprietaire'] ?? 0),
    ];
}

function vmm_payload(PDO $pdo, array $boutique): array {
    $bid = (int)$boutique['id'];
    $base = vmm_web_base();
    $followers = [];
    $socials = [];
    $sliders = [];

    if (vmm_table_exists($pdo, 'follow')) {
        $followedExpr = vmm_column_exists($pdo, 'follow', 'date_du_suiveur') ? 'f.date_du_suiveur' : (vmm_column_exists($pdo, 'follow', 'created_at') ? 'f.created_at' : 'NOW()');
        $customerJoin = vmm_table_exists($pdo, 'tbl_customer') ? 'LEFT JOIN tbl_customer c ON c.cust_id = f.id_follower' : '';
        $customerCols = "'' AS cust_name, '' AS cust_email, '' AS photo_profil";
        if (vmm_table_exists($pdo, 'tbl_customer')) {
            $nameParts = [];
            if (vmm_column_exists($pdo, 'tbl_customer', 'cust_name')) $nameParts[] = "NULLIF(TRIM(c.cust_name), '')";
            if (vmm_column_exists($pdo, 'tbl_customer', 'cust_firstname') || vmm_column_exists($pdo, 'tbl_customer', 'cust_lastname')) {
                $first = vmm_column_exists($pdo, 'tbl_customer', 'cust_firstname') ? "COALESCE(c.cust_firstname, '')" : "''";
                $last = vmm_column_exists($pdo, 'tbl_customer', 'cust_lastname') ? "COALESCE(c.cust_lastname, '')" : "''";
                $nameParts[] = "NULLIF(TRIM(CONCAT($first, ' ', $last)), '')";
            }
            $nameParts[] = vmm_column_exists($pdo, 'tbl_customer', 'cust_email') ? 'c.cust_email' : "'Client'";
            $photoCandidates = [];
            foreach (['photo_profil', 'photo', 'profile_photo', 'avatar'] as $photoColumn) {
                if (vmm_column_exists($pdo, 'tbl_customer', $photoColumn)) $photoCandidates[] = "NULLIF(TRIM(c.`$photoColumn`), '')";
            }
            $photoExpr = $photoCandidates ? 'COALESCE(' . implode(', ', $photoCandidates) . ')' : "''";
            $emailExpr = vmm_column_exists($pdo, 'tbl_customer', 'cust_email') ? 'c.cust_email' : "''";
            $customerCols = 'COALESCE(' . implode(', ', $nameParts) . ") AS cust_name, $emailExpr AS cust_email, $photoExpr AS photo_profil";
        }
        $st = $pdo->prepare("SELECT f.id_follower, $followedExpr AS followed_at, $customerCols FROM follow f $customerJoin WHERE f.id_following = ? ORDER BY followed_at DESC");
        $st->execute([$bid]);
        $seen = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $id = (int)($r['id_follower'] ?? 0);
            if ($id <= 0 || isset($seen[$id])) continue;
            $seen[$id] = true;
            $name = trim((string)($r['cust_name'] ?? ''));
            if ($name === '') $name = trim((string)($r['cust_email'] ?? 'Client'));
            $followers[] = [
                'id' => $id,
                'name' => $name,
                'email' => (string)($r['cust_email'] ?? ''),
                'avatar_url' => vmm_photo_url($r['photo_profil'] ?? null, $base),
                'since' => (string)($r['followed_at'] ?? ''),
                'segment' => 'Abonne',
                'active' => true,
            ];
        }
    }

    $socialRows = [];
    if (vmm_table_exists($pdo, 'tbl_social')) {
        $st = $pdo->prepare('SELECT social_name, social_icon, social_url FROM tbl_social WHERE boutique_id = ? ORDER BY social_name ASC');
        $st->execute([$bid]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $socialRows[vmm_social_key((string)($r['social_name'] ?? ''))] = [
                'url' => trim((string)($r['social_url'] ?? '')),
                'icon' => (string)($r['social_icon'] ?? ''),
            ];
        }
    }
    foreach (vmm_social_defaults() as $name => $icon) {
        $row = $socialRows[vmm_social_key($name)] ?? ['url' => '', 'icon' => $icon];
        $url = trim((string)($row['url'] ?? ''));
        $socials[] = ['name' => $name, 'icon' => (string)($row['icon'] ?: $icon), 'url' => $url, 'active' => $url !== '', 'clicks' => 0];
    }

    if (vmm_table_exists($pdo, 'tbl_slider')) {
        $st = $pdo->prepare('SELECT * FROM tbl_slider WHERE nom_boutique = ? ORDER BY id DESC LIMIT 100');
        $st->execute([(string)$boutique['name']]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $sliders[] = [
                'id' => (int)($r['id'] ?? 0),
                'photo' => (string)($r['photo'] ?? ''),
                'photo_url' => vmm_slider_photo_url((string)$boutique['name'], $r['photo'] ?? null, $base),
                'heading' => (string)($r['heading'] ?? ''),
                'content' => (string)($r['content'] ?? ''),
                'button_text' => (string)($r['button_text'] ?? ''),
                'button_url' => (string)($r['button_url'] ?? ''),
                'position' => (string)($r['position'] ?? 'Center'),
                'h1_color' => (string)($r['h1_color'] ?? '#FFFFFF'),
                'p_color' => (string)($r['p_color'] ?? '#FFFFFF'),
                'h3_color' => (string)($r['h3_color'] ?? '#FFFFFF'),
                'button_color' => (string)($r['button_color'] ?? '#7C3AED'),
            ];
        }
    }

    return [
        'followers' => $followers,
        'socials' => $socials,
        'sliders' => $sliders,
        'stats' => [
            'followers' => count($followers),
            'active_followers' => count($followers),
            'linked_socials' => count(array_filter($socials, static fn($s) => !empty($s['active']))),
            'sliders' => count($sliders),
        ],
    ];
}

function vmm_save_social(PDO $pdo, array $boutique, array $input): array {
    if (!vmm_table_exists($pdo, 'tbl_social')) return ['success' => false, 'error' => 'missing_tbl_social'];
    $bid = (int)$boutique['id'];
    $items = is_array($input['socials'] ?? null) ? $input['socials'] : [];
    $defaults = vmm_social_defaults();
    $existingByKey = [];
    $st = $pdo->prepare('SELECT social_name FROM tbl_social WHERE boutique_id = ?');
    $st->execute([$bid]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $name) $existingByKey[vmm_social_key((string)$name)] = (string)$name;
    foreach ($defaults as $name => $icon) {
        $key = vmm_social_key($name);
        if (!isset($existingByKey[$key])) {
            vmm_insert_row($pdo, 'tbl_social', ['boutique_id' => $bid, 'social_name' => $name, 'social_icon' => $icon, 'social_url' => null]);
            $existingByKey[$key] = $name;
        }
    }
    $allowed = [];
    foreach ($defaults as $name => $icon) $allowed[vmm_social_key($name)] = $name;
    foreach ($items as $item) {
        if (!is_array($item)) continue;
        $name = trim((string)($item['name'] ?? ''));
        $key = vmm_social_key($name);
        if (!isset($allowed[$key])) continue;
        $target = $existingByKey[$key] ?? $allowed[$key];
        $url = vmm_normalize_social_url($target, (string)($item['url'] ?? ''));
        vmm_update_row($pdo, 'tbl_social', ['social_url' => $url], 'boutique_id = :bid AND social_name = :name', ['bid' => $bid, 'name' => $target]);
    }
    return ['success' => true, 'message' => 'social_saved', 'marketing' => vmm_payload($pdo, $boutique)];
}

function vmm_delete_follower(PDO $pdo, array $boutique, array $input): array {
    if (!vmm_table_exists($pdo, 'follow')) return ['success' => false, 'error' => 'missing_follow_table'];
    $followerId = (int)($input['follower_id'] ?? $input['customer_id'] ?? 0);
    if ($followerId <= 0) return ['success' => false, 'error' => 'follower_id_required'];
    $st = $pdo->prepare('DELETE FROM follow WHERE id_following = ? AND id_follower = ?');
    $st->execute([(int)$boutique['id'], $followerId]);
    return ['success' => true, 'follower_id' => $followerId, 'marketing' => vmm_payload($pdo, $boutique)];
}

function vmm_send_message(PDO $pdo, array $boutique, array $input): array {
    if (!vmm_table_exists($pdo, 'tbl_conversations') || !vmm_table_exists($pdo, 'tbl_messages')) return ['success' => false, 'error' => 'missing_chat_tables'];
    $customerId = (int)($input['follower_id'] ?? $input['customer_id'] ?? 0);
    $message = trim((string)($input['message'] ?? ''));
    if ($customerId <= 0) return ['success' => false, 'error' => 'customer_id_required'];
    $mediaJson = isset($input['media_json']) && is_string($input['media_json']) && $input['media_json'] !== '' ? $input['media_json'] : null;
    if ($mediaJson !== null) {
        $paths = json_decode($mediaJson, true);
        // Uniquement des fichiers déposés par Nourú dans uploads/chat (jamais un lien arbitraire).
        if (!is_array($paths) || !$paths || array_filter($paths, static fn($p) => !is_string($p) || !preg_match('#^uploads/chat/chat_[A-Za-z0-9_]+\.[a-z0-9]{2,4}$#', $p))) $mediaJson = null;
        else $mediaJson = json_encode(array_values($paths), JSON_UNESCAPED_SLASHES); // même format que la messagerie
    }
    if ($message === '' && $mediaJson === null) return ['success' => false, 'error' => 'message_required'];
    // Aperçu de conversation comme la messagerie : le texte, sinon « Photo » / « Vidéo ».
    $preview = $message !== '' ? $message : vmm_media_label(json_decode((string)$mediaJson, true) ?: []);
    $bid = (int)$boutique['id'];
    $ownerId = (int)($boutique['owner_id'] ?? 0);
    if ($ownerId <= 0 || $ownerId === $customerId) return ['success' => false, 'error' => 'invalid_participants'];
    $convId = 0;
    $st = $pdo->prepare('SELECT conv_id FROM tbl_conversations WHERE cust_id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$customerId, $bid]);
    $convId = (int)$st->fetchColumn();
    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        if ($convId > 0) {
            vmm_update_row($pdo, 'tbl_conversations', [
                'last_message' => $preview,
                'last_update' => $now,
                'status' => 'active',
                'archived_by_vendor' => 0,
                'archived_by_cust' => 0,
            ], 'conv_id = :id', ['id' => $convId]);
        } else {
            $convId = vmm_insert_row($pdo, 'tbl_conversations', [
                'cust_id' => $customerId,
                'boutique_id' => $bid,
                'last_message' => $preview,
                'last_update' => $now,
                'status' => 'active',
                'archived_by_vendor' => 0,
                'archived_by_cust' => 0,
            ]);
        }
        $messageId = vmm_insert_row($pdo, 'tbl_messages', [
            'conv_id' => $convId,
            'sender_id' => $ownerId,
            'receiver_id' => $customerId,
            'message' => $message,
            'vus' => 0,
            'lu' => 0,
            'created_at' => $now,
            'media' => $mediaJson,
        ]);
        $pdo->commit();
        return ['success' => true, 'conv_id' => $convId, 'message_id' => $messageId, 'boutique_id' => $bid, 'customer_id' => $customerId];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function vmm_audience_customer_ids(PDO $pdo, int $boutiqueId, string $audience): array {
    if (!vmm_table_exists($pdo, 'follow') || !vmm_table_exists($pdo, 'tbl_customer')) return [];
    $where = ['f.id_following = ?'];
    $params = [$boutiqueId];

    if ($audience === 'birthdays') {
        $birthColumn = '';
        foreach (['cust_dob', 'date_of_birth', 'cust_birthdate', 'birthday'] as $candidate) {
            if (vmm_column_exists($pdo, 'tbl_customer', $candidate)) {
                $birthColumn = $candidate;
                break;
            }
        }
        if ($birthColumn === '') return [];
        $where[] = "DATE_FORMAT(c.`$birthColumn`, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')";
    } elseif ($audience === 'new_users') {
        $createdColumn = '';
        foreach (['cust_datetime', 'date_creation', 'created_at', 'cust_created_at'] as $candidate) {
            if (vmm_column_exists($pdo, 'tbl_customer', $candidate)) {
                $createdColumn = $candidate;
                break;
            }
        }
        if ($createdColumn === '') return [];
        $where[] = "c.`$createdColumn` >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    }

    $sql = 'SELECT DISTINCT c.cust_id FROM follow f INNER JOIN tbl_customer c ON c.cust_id = f.id_follower WHERE ' . implode(' AND ', $where) . ' ORDER BY c.cust_id DESC LIMIT 500';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return array_values(array_filter(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: [])));
}

function vmm_media_label(array $paths): string {
    if (!$paths) return '';
    $videos = count(array_filter($paths, static fn($p) => preg_match('/\.(mp4|mov|webm|m4v)$/i', (string)$p)));
    if ($videos === count($paths)) return $videos > 1 ? 'Vidéos' : 'Vidéo';
    return count($paths) > 1 ? 'Photos' : 'Photo';
}

/** Photos/vidéos jointes (champ multipart « media[] ») : même dossier et format que la messagerie. */
function vmm_store_audience_media(): array {
    $files = $_FILES['media'] ?? ($_FILES['media[]'] ?? null);
    if (!$files) return [];
    $names = (array)($files['name'] ?? []);
    $tmps = (array)($files['tmp_name'] ?? []);
    $errors = (array)($files['error'] ?? []);
    $sizes = (array)($files['size'] ?? []);
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'webm', 'm4v'];
    $dir = dirname(__FILE__, 4) . '/uploads/chat';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $out = [];
    foreach ($names as $i => $name) {
        if (count($out) >= 4) break;
        if ((int)($errors[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo((string)$name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) return ['error' => 'Format non accepté : photo (JPG, PNG, WebP) ou vidéo (MP4, MOV).'];
        if ((int)($sizes[$i] ?? 0) > 50 * 1024 * 1024) return ['error' => 'Fichier trop lourd (50 Mo au plus).'];
        $target = 'chat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@move_uploaded_file((string)($tmps[$i] ?? ''), $dir . '/' . $target)) $out[] = 'uploads/chat/' . $target;
    }
    return $out;
}

function vmm_send_audience_message(PDO $pdo, array $boutique, array $input): array {
    $audience = strtolower(trim((string)($input['audience'] ?? 'followers')));
    if (!in_array($audience, ['followers', 'birthdays', 'new_users'], true)) return ['success' => false, 'error' => 'invalid_audience'];
    $message = trim((string)($input['message'] ?? ''));
    $messageLength = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
    if ($messageLength > 2000) return ['success' => false, 'error' => 'message_too_long'];
    $customerIds = vmm_audience_customer_ids($pdo, (int)$boutique['id'], $audience);
    if (!$customerIds) return ['success' => true, 'audience' => $audience, 'sent' => 0, 'targeted' => 0];
    $media = vmm_store_audience_media();
    if (isset($media['error'])) return ['success' => false, 'error' => $media['error']];
    if ($message === '' && !$media) return ['success' => false, 'error' => 'message_required'];
    $mediaJson = $media ? json_encode($media, JSON_UNESCAPED_SLASHES) : '';

    $sent = 0;
    foreach ($customerIds as $customerId) {
        if ($customerId === (int)($boutique['owner_id'] ?? 0)) continue;
        try {
            $result = vmm_send_message($pdo, $boutique, ['customer_id' => $customerId, 'message' => $message, 'media_json' => $mediaJson]);
            if (!empty($result['success'])) $sent++;
        } catch (Throwable $e) {
            error_log('vmm audience message: ' . $e->getMessage());
        }
    }
    return ['success' => true, 'audience' => $audience, 'sent' => $sent, 'targeted' => count($customerIds)];
}

function vmm_save_slider(PDO $pdo, array $boutique, array $input): array {
    if (!vmm_table_exists($pdo, 'tbl_slider')) return ['success' => false, 'error' => 'missing_slider_table'];
    $id = (int)($input['slider_id'] ?? $input['id'] ?? 0);
    $heading = trim((string)($input['heading'] ?? ''));
    $content = trim((string)($input['content'] ?? ''));
    $photo = trim((string)($input['photo'] ?? $input['photo_url'] ?? ''));
    $position = trim((string)($input['position'] ?? 'Center'));
    if (!in_array($position, ['Left', 'Center', 'Right'], true)) $position = 'Center';
    if ($heading === '' && $content === '') return ['success' => false, 'error' => 'slider_content_required'];
    $values = [
        'nom_boutique' => (string)$boutique['name'],
        'photo' => $photo,
        'heading' => $heading,
        'content' => $content,
        'button_text' => trim((string)($input['button_text'] ?? '')),
        'button_url' => trim((string)($input['button_url'] ?? '')),
        'position' => $position,
        'h1_color' => trim((string)($input['h1_color'] ?? '#FFFFFF')),
        'p_color' => trim((string)($input['p_color'] ?? '#FFFFFF')),
        'h3_color' => trim((string)($input['h3_color'] ?? '#FFFFFF')),
        'button_color' => trim((string)($input['button_color'] ?? '#7C3AED')),
    ];
    if ($id > 0) {
        vmm_update_row($pdo, 'tbl_slider', $values, 'id = :id AND nom_boutique = :shop', ['id' => $id, 'shop' => (string)$boutique['name']]);
    } else {
        $id = vmm_insert_row($pdo, 'tbl_slider', $values);
    }
    return ['success' => true, 'slider_id' => $id, 'marketing' => vmm_payload($pdo, $boutique)];
}

function vmm_delete_slider(PDO $pdo, array $boutique, array $input): array {
    if (!vmm_table_exists($pdo, 'tbl_slider')) return ['success' => false, 'error' => 'missing_slider_table'];
    $id = (int)($input['slider_id'] ?? $input['id'] ?? 0);
    if ($id <= 0) return ['success' => false, 'error' => 'slider_id_required'];
    $st = $pdo->prepare('DELETE FROM tbl_slider WHERE id = ? AND nom_boutique = ?');
    $st->execute([$id, (string)$boutique['name']]);
    return ['success' => true, 'slider_id' => $id, 'marketing' => vmm_payload($pdo, $boutique)];
}

$input = vmm_input();
$uid = vmm_user_id();
$requestedBoutiqueId = (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? $_GET['id'] ?? 0);
$boutique = vmm_resolve_boutique($pdo, $requestedBoutiqueId, $uid);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $action = (string)($input['action'] ?? '');
        if ($action === 'save_social') vmm_json(vmm_save_social($pdo, $boutique, $input));
        if ($action === 'delete_follower') vmm_json(vmm_delete_follower($pdo, $boutique, $input));
        if ($action === 'send_message') vmm_json(vmm_send_message($pdo, $boutique, $input));
        if ($action === 'send_audience_message') vmm_json(vmm_send_audience_message($pdo, $boutique, $input));
        if ($action === 'save_slider') vmm_json(vmm_save_slider($pdo, $boutique, $input));
        if ($action === 'delete_slider') vmm_json(vmm_delete_slider($pdo, $boutique, $input));
        vmm_json(['success' => false, 'error' => 'unknown_action'], 400);
    }
    vmm_json(['success' => true, 'boutique' => $boutique, 'marketing' => vmm_payload($pdo, $boutique)]);
} catch (Throwable $e) {
    error_log('api_vendor_marketing_mobile: ' . $e->getMessage());
    vmm_json(['success' => false, 'error' => 'server_error'], 500);
}
