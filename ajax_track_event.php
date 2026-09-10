<?php
// ajax_track_event.php - ingest analytics events into tbl_analytics_events
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
$_headers = function_exists('getallheaders') ? getallheaders() : [];
$_sid = $_headers['X-Session-Id'] ?? $_headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($_sid)) {
    $_sid = trim($_sid);
    if ($_sid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $_sid)) {
        session_id($_sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';
// optional server-side geo lookup helper
require_once __DIR__ . '/ip_geo_lookup.php';

$referrer = $_SERVER['HTTP_REFERER'] ?? null;

// Read input early (support application/json)
$raw = file_get_contents('php://input');
$data = $_POST;
if ($raw) {
    $json = json_decode($raw, true);
    if (is_array($json)) $data = array_merge($data, $json);
}

// Derive device_type from user agent if not provided; normalize and limit length
$ua_for_detect = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'],0,512) : '';
if (isset($data['user_agent']) && $data['user_agent']) $ua_for_detect = substr($data['user_agent'],0,512);
function detect_device_type_php($ua) {
    if (!$ua) return 'other';
    $u = strtolower($ua);
    if (stripos($u, 'ipad') !== false) return 'tablet';
    if (stripos($u, 'android') !== false && stripos($u, 'mobile') === false) return 'tablet';
    if (stripos($u, 'mobile') !== false) return 'mobile';
    if (stripos($u, 'iphone') !== false) return 'mobile';
    if (stripos($u, 'windows phone') !== false) return 'mobile';
    if (stripos($u, 'tablet') !== false) return 'tablet';
    if (stripos($u, 'mozilla') !== false || stripos($u, 'chrome') !== false || stripos($u, 'safari') !== false || stripos($u, 'firefox') !== false || stripos($u, 'edge') !== false) return 'desktop';
    return 'other';
}

$device_type = 'other';
if (!empty($data['device_type'])) {
    $device_type = strtolower(substr($data['device_type'],0,20));
} else {
    $device_type = detect_device_type_php($ua_for_detect);
}
// Allowed event types
$allowed = ['visit','page_view','product_view','produit_view','product_click','product_dwell','add_to_cart','remove_from_cart','checkout_start','purchase','coupon_apply','coupon_view','campaign_click','banner_click','product_share','search','search_result_click','wishlist_add','wishlist_remove','favorite_toggle','compare_add','recommendation_click','shop_view','shop_follow','live_join','live_leave','live_product_click'];

$event_type = $data['event_type'] ?? null;
if (!in_array($event_type, $allowed, true)) {
    echo json_encode(['success'=>false,'error'=>'invalid_event_type']);
    exit;
}
// Normalize 'produit_view' to 'product_view'
if ($event_type === 'produit_view') $event_type = 'product_view';

$boutique_id = isset($data['boutique_id']) && $data['boutique_id'] !== '' ? (int)$data['boutique_id'] : null;
$product_id = isset($data['product_id']) && $data['product_id'] !== '' ? (int)$data['product_id'] : null;
$cust_id = isset($data['cust_id']) && $data['cust_id'] !== '' ? (int)$data['cust_id'] : null;
$customer_id = isset($data['customer_id']) && $data['customer_id'] !== '' ? (int)$data['customer_id'] : null;
$session_id = isset($data['session_id']) ? substr((string)$data['session_id'],0,128) : ($_COOKIE[session_name()] ?? session_id());
$ua = isset($data['user_agent']) ? substr((string)$data['user_agent'],0,512) : (isset($_SERVER['HTTP_USER_AGENT'])?substr($_SERVER['HTTP_USER_AGENT'],0,512):null);
$page = isset($data['page']) ? substr((string)$data['page'],0,50) : null;

// Formater le champ page avec les IDs appropriés
if ($page === 'product' && $product_id) {
    $page = 'product/' . $product_id;
} elseif ($page === 'boutique' && $boutique_id) {
    $page = 'boutique/' . $boutique_id;
}

// Better client IP detection (behind proxies / Cloudflare)
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? null;
}

$ip = isset($data['ip_address']) && $data['ip_address'] !== '' ? substr((string)$data['ip_address'],0,45) : get_client_ip();
$country = isset($data['country']) && $data['country'] !== '' ? substr((string)$data['country'],0,100) : null;
$city = isset($data['city']) && $data['city'] !== '' ? substr((string)$data['city'],0,120) : null;

// If the client did not provide a country, attempt a server-side geo lookup from the IP
if (empty($country) && !empty($ip)) {
    try {
        $geo = geo_lookup($ip);
        if (is_array($geo)) {
            // prefer short code, then full name
            $country = $geo['country_code'] ?? $geo['country'] ?? $geo['country_name'] ?? null;
        }
    } catch (Exception $ge) {
        write_debug('GEO_LOOKUP_ERROR ' . $ge->getMessage());
    }
    if ($country) $country = substr((string)$country,0,100);
    write_debug('GEO_RESOLVED ip=' . $ip . ' country=' . ($country ?? 'NULL'));
}

// The authenticated session is the only trusted source for a customer identity.
if (isset($_SESSION['customer']['cust_id']) && (int)$_SESSION['customer']['cust_id'] > 0) {
    $cust_id = (int)$_SESSION['customer']['cust_id'];
    $customer_id = $cust_id;
} else {
    $cust_id = null;
    $customer_id = null;
}

$event_value = null;
if (!empty($data['event_value'])) {
    if (is_string($data['event_value'])) {
        $ev = json_decode($data['event_value'], true);
        if (json_last_error() === JSON_ERROR_NONE) $event_value = json_encode($ev, JSON_UNESCAPED_UNICODE);
        else $event_value = json_encode(['raw'=>$data['event_value']]);
    } elseif (is_array($data['event_value'])) {
        $event_value = json_encode($data['event_value'], JSON_UNESCAPED_UNICODE);
    }
}

// Debug logging helper: try several known-writable locations (style/admin/inc first)
$debug_paths = [
    __DIR__ . '/style/admin/inc/analytics_debug.log',
    __DIR__ . '/analytics_debug.log',
    sys_get_temp_dir() . '/analytics_debug.log'
];

function write_debug($msg) {
    global $debug_paths;
    $line = date('c') . ' ' . $msg . "\n";
    foreach ($debug_paths as $p) {
        // attempt to create parent dir if missing (best-effort, ignore failures)
        $dir = dirname($p);
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (@file_put_contents($p, $line, FILE_APPEND) !== false) return true;
    }
    // as a last resort, log via PHP error_log so we can at least see it in server logs
    error_log($line);
    return false;
}

function track_table_exists(PDO $pdo, string $table): bool {
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function track_column_exists(PDO $pdo, string $table, string $column): bool {
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function track_add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): void {
    if (track_column_exists($pdo, $table, $column)) return;
    try {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    } catch (Throwable $e) {
        write_debug("SCHEMA_ADD_ERROR $table.$column " . $e->getMessage());
    }
}

function track_ensure_schema(PDO $pdo): void {
    if (!track_table_exists($pdo, 'tbl_analytics_events')) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_analytics_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            boutique_id INT NULL,
            product_id INT NULL,
            cust_id INT NULL,
            customer_id INT NULL,
            session_id VARCHAR(128) NULL,
            event_type VARCHAR(64) NOT NULL,
            page VARCHAR(120) NULL,
            referrer TEXT NULL,
            device_type VARCHAR(30) NULL,
            event_value LONGTEXT NULL,
            user_agent VARCHAR(512) NULL,
            ip_address VARCHAR(45) NULL,
            country VARCHAR(100) NULL,
            city VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_boutique_event_created (boutique_id, event_type, created_at),
            INDEX idx_product_event_created (product_id, event_type, created_at),
            INDEX idx_customer_event_created (customer_id, event_type, created_at),
            INDEX idx_country_created (country, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return;
    }
    $columns = [
        'boutique_id' => 'INT NULL',
        'product_id' => 'INT NULL',
        'cust_id' => 'INT NULL',
        'customer_id' => 'INT NULL',
        'session_id' => 'VARCHAR(128) NULL',
        'event_type' => 'VARCHAR(64) NOT NULL DEFAULT "visit"',
        'page' => 'VARCHAR(120) NULL',
        'referrer' => 'TEXT NULL',
        'device_type' => 'VARCHAR(30) NULL',
        'event_value' => 'LONGTEXT NULL',
        'user_agent' => 'VARCHAR(512) NULL',
        'ip_address' => 'VARCHAR(45) NULL',
        'country' => 'VARCHAR(100) NULL',
        'city' => 'VARCHAR(120) NULL',
        'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
    ];
    foreach ($columns as $column => $definition) {
        track_add_column_if_missing($pdo, 'tbl_analytics_events', $column, $definition);
    }
}

try {
    track_ensure_schema($pdo);
    // Debug: write incoming payload to debug log for diagnosis (append-only)
    write_debug('INCOMING ' . json_encode([
        'method' => $_SERVER['REQUEST_METHOD'] ?? null,
        'remote' => $_SERVER['REMOTE_ADDR'] ?? null,
        'event_type' => $event_type,
        'boutique_id' => $boutique_id,
        'product_id' => $product_id,
        'page' => $page,
        'cust_id' => $cust_id,
        'customer_id' => $customer_id,
        'session_id' => $session_id,
        'referrer' => $referrer,
        'device_type' => $device_type,
        'event_value' => $event_value,
        'raw' => isset($raw) ? $raw : null
    ], JSON_UNESCAPED_UNICODE));

    // --- Déduplication (évite plusieurs enregistrements lors de rafraîchissements)
    // Règles simples :
    // - `page_view` et `product_view` : on n'insère qu'une seule fois par `session_id`+`boutique_id` dans la fenêtre de temps ($dedup_window_seconds)
    // - `add_to_cart` : on n'insère qu'une fois par `session_id`+`product_id` dans une courte fenêtre ($dedup_add_seconds)
    $dedup_window_seconds = 300; // 5 minutes
    $dedup_add_seconds = 60; // 1 minute

    $should_insert = true;
    
    // === DÉDUPLICATION (DOIT ÊTRE AVANT L'AGRÉGATION) ===
    
    // VISIT: une seule fois par session (vérifie dans tbl_analytics_events)
    if ($event_type === 'visit') {
        try {
            $sql = "SELECT COUNT(*) FROM tbl_analytics_events WHERE session_id = ? AND event_type = 'visit' AND boutique_id = ?";
            $s = $pdo->prepare($sql);
            $s->execute([$session_id, $boutique_id]);
            $count = $s->fetchColumn();
            if ($count > 0) {
                write_debug('DEDUP visit already recorded for session=' . $session_id . ' boutique=' . $boutique_id . ' - SKIPPING aggregation and insert');
                echo json_encode(['success'=>true,'skipped'=>true,'reason'=>'visit_already_recorded']);
                exit; // EXIT AVANT agrégation = pas d'incrémentation dans tbl_analytics_daily
            }
        } catch (Exception $ex) {
            write_debug('DEDUP_VISIT_ERROR ' . $ex->getMessage());
        }
    }
    
    // PAGE_VIEW: dédup 5 minutes (par boutique seulement)
    if ($event_type === 'page_view') {
        try {
            $sql = "SELECT created_at FROM tbl_analytics_events WHERE session_id = ? AND event_type = ? AND boutique_id = ? ORDER BY created_at DESC LIMIT 1";
            $s = $pdo->prepare($sql);
            $s->execute([$session_id, $event_type, $boutique_id]);
            $last = $s->fetchColumn();
            if ($last) {
                $last_ts = strtotime($last);
                if ((time() - $last_ts) < $dedup_window_seconds) {
                    write_debug('DEDUP skip last=' . $last . ' for ' . $event_type . ' session=' . $session_id . ' boutique=' . $boutique_id);
                    echo json_encode(['success'=>true,'skipped'=>true,'reason'=>'dedup_recent']);
                    exit;
                }
            }
        } catch (Exception $ex) {
            write_debug('DEDUP_ERROR ' . $ex->getMessage());
        }
    }
    
    // PRODUCT_VIEW: dédup 5 minutes (par produit spécifique)
    if ($event_type === 'product_view' && $product_id) {
        try {
            $sql = "SELECT created_at FROM tbl_analytics_events WHERE session_id = ? AND event_type = 'product_view' AND product_id = ? ORDER BY created_at DESC LIMIT 1";
            $s = $pdo->prepare($sql);
            $s->execute([$session_id, $product_id]);
            $last = $s->fetchColumn();
            if ($last) {
                $last_ts = strtotime($last);
                if ((time() - $last_ts) < $dedup_window_seconds) {
                    write_debug('DEDUP skip last=' . $last . ' for product_view session=' . $session_id . ' product=' . $product_id);
                    echo json_encode(['success'=>true,'skipped'=>true,'reason'=>'dedup_recent_product']);
                    exit;
                }
            }
        } catch (Exception $ex) {
            write_debug('DEDUP_PRODUCT_VIEW_ERROR ' . $ex->getMessage());
        }
    }

    if ($event_type === 'add_to_cart' && $product_id) {
        try {
            $sql = "SELECT created_at FROM tbl_analytics_events WHERE session_id = ? AND event_type = 'add_to_cart' AND product_id = ? ORDER BY created_at DESC LIMIT 1";
            $s = $pdo->prepare($sql);
            $s->execute([$session_id, $product_id]);
            $last = $s->fetchColumn();
            if ($last) {
                $last_ts = strtotime($last);
                if ((time() - $last_ts) < $dedup_add_seconds) {
                    write_debug('DEDUP add_to_cart skip last=' . $last . ' session=' . $session_id . ' product=' . $product_id);
                    echo json_encode(['success'=>true,'skipped'=>true,'reason'=>'dedup_add_recent']);
                    exit;
                }
            }
        } catch (Exception $ex) {
            write_debug('DEDUP_ADD_ERROR ' . $ex->getMessage());
        }
    }

    // --- Agrégation côté insertion (compteurs par boutique/jour)
    // Pour les événements fréquents (page_view, product_view, add_to_cart)
    // on incrémente un compteur dans `tbl_analytics_daily` au lieu d'un insert brut
    $aggregate_map = [
        'visit' => 'visits',
        'page_view' => 'page_views',
        'product_view' => 'product_views',
        'add_to_cart' => 'add_to_carts',
        'checkout_start' => 'checkout_starts',
        'purchase' => 'purchases',
        'search' => 'searches',
        'wishlist_add' => 'wishlist_adds',
        'compare_add' => 'compare_adds',
        'recommendation_click' => 'recommendation_clicks',
        'shop_view' => 'shop_views',
        'shop_follow' => 'shop_follows',
        'live_join' => 'live_joins',
        'live_product_click' => 'live_product_clicks'
    ];

    $metric = $aggregate_map[$event_type] ?? null;
    $aggregated = false;
    if ($metric && $boutique_id) {
        try {
            date_default_timezone_set('Africa/Kinshasa');


$hour = (int)date('H'); // 00-23
            $day = date('Y-m-d');
           // current hour 0-23 (leading zero preserved, cast to int)
            // Try a safe upsert: SELECT FOR UPDATE then INSERT or UPDATE
            $pdo->beginTransaction();
            $sel = $pdo->prepare("SELECT metric_value FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? AND hour = ? AND metric = ? FOR UPDATE");
            $sel->execute([$boutique_id, $day, $hour, $metric]);
            $existing = $sel->fetchColumn();
            if ($existing !== false) {
                $upd = $pdo->prepare("UPDATE tbl_analytics_daily SET metric_value = metric_value + 1 WHERE boutique_id = ? AND day = ? AND hour = ? AND metric = ?");
                $upd->execute([$boutique_id, $day, $hour, $metric]);
            } else {
                $ins = $pdo->prepare("INSERT INTO tbl_analytics_daily (boutique_id, day, hour, metric, metric_value) VALUES (?, ?, ?, ?, 1)");
                $ins->execute([$boutique_id, $day, $hour, $metric]);
            }
            $pdo->commit();
            write_debug('AGG_UPSERT boutique=' . $boutique_id . ' day=' . $day . ' hour=' . $hour . ' metric=' . $metric);
            $aggregated = true;
        } catch (Exception $ex) {
            write_debug('AGG_ERROR ' . $ex->getMessage());
            try { if ($pdo->inTransaction()) $pdo->rollBack(); } catch (Exception $__) {}
            // Fall through to raw insert if aggregation fails
        }
    }

    // ALWAYS insert raw event into tbl_analytics_events (for detailed tracking)
    $stmt = $pdo->prepare("INSERT INTO tbl_analytics_events (boutique_id, product_id, cust_id, customer_id, session_id, event_type, page, referrer, device_type, event_value, user_agent, ip_address, country, city, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        $boutique_id,
        $product_id,
        $cust_id,
        $customer_id,
        $session_id,
        $event_type,
        $page,
        $referrer,
        $device_type,
        $event_value,
        $ua,
        $ip,
        $country,
        $city
    ]);

    if (track_table_exists($pdo, 'nouru_home_payload_cache')) {
        $cacheDelete = $pdo->prepare('DELETE FROM nouru_home_payload_cache WHERE session_key = ? OR (cust_id IS NOT NULL AND cust_id = ?)');
        $cacheDelete->execute([$session_id, $customer_id > 0 ? $customer_id : -1]);
    }

    write_debug('INSERT_OK id=' . $pdo->lastInsertId() . ' aggregated=' . ($aggregated ? 'yes' : 'no'));
    echo json_encode(['success'=>true,'insert_id'=>$pdo->lastInsertId(),'aggregated'=>$aggregated]);
    exit;
} catch (Exception $e) {
    // Log exception details to debug locations for diagnosis
    write_debug('EXCEPTION ' . $e->getMessage() . ' TRACE ' . $e->getTraceAsString());
    error_log('ajax_track_event error: '.$e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error']);
    exit;
}

