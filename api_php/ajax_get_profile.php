<?php
// ajax_get_profile.php - profil client dynamique pour l'app mobile.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ajax_get_profile');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function gp_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

$sid = gp_session_id_from_request();
if ($sid) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_order_fulfillment.php';

function gp_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function gp_s($value): string { return trim((string)($value ?? '')); }

/**
 * Structure de la base (tables et colonnes) lue en UNE requête et gardée 10 min dans un fichier.
 * Avant : plus de 100 « SHOW TABLES / SHOW COLUMNS » (≈ 7 ms chacun) à chaque ouverture du profil.
 * Une table ou colonne créée entre-temps est prise en compte au plus tard 10 min après.
 */
function gp_schema(PDO $pdo): array {
    static $schema = null;
    if ($schema !== null) return $schema;
    $file = __DIR__ . '/cache/schema_profile.json';
    if (is_file($file) && time() - (int)@filemtime($file) < 600) {
        $data = json_decode((string)@file_get_contents($file), true);
        if (is_array($data) && isset($data['t'], $data['c'])) return $schema = $data;
    }
    $schema = ['t' => [], 'c' => []];
    try {
        foreach ($pdo->query('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
            $schema['t'][strtolower($t)] = 1;
            $schema['c'][strtolower($t . '.' . $c)] = 1;
        }
        if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
        @file_put_contents($file, json_encode($schema), LOCK_EX);
    } catch (Throwable $e) { /* vérifications au cas par cas */ }
    return $schema;
}

function gp_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    $schema = gp_schema($pdo);
    if ($schema['t']) return $cache[$table] = isset($schema['t'][strtolower($table)]);
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function gp_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    $schema = gp_schema($pdo);
    if ($schema['c']) return $cache[$key] = isset($schema['c'][strtolower($key)]);
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function gp_fallback_profile_payload(int $custId, string $reason = ''): array {
    $customer = is_array($_SESSION['customer'] ?? null) ? $_SESSION['customer'] : [];
    $name = gp_s($customer['display_name'] ?? $customer['name'] ?? $customer['cust_name'] ?? 'Client NOURU');
    $email = gp_s($customer['email'] ?? $customer['cust_email'] ?? '');
    return [
        'success' => true,
        'degraded' => true,
        'sync_status' => 'partial',
        'message' => 'Profil chargÃƒÂ© en mode rapide. Certaines donnÃƒÂ©es seront resynchronisÃƒÂ©es automatiquement.',
        'debug_reason' => $reason,
        'user' => [
            'id' => $custId,
            'firstname' => '',
            'lastname' => '',
            'display_name' => $name,
            'full_name' => $name,
            'email' => $email,
            'phone' => gp_s($customer['phone'] ?? $customer['cust_phone'] ?? ''),
            'date_of_birth' => gp_s($customer['date_of_birth'] ?? ''),
            'photo' => gp_s($customer['photo'] ?? $customer['photo_profil'] ?? ''),
            'type_user' => gp_s($customer['type_user'] ?? 'client') ?: 'client',
            'email_verified' => !empty($customer['email_verified']),
            'phone_verified' => !empty($customer['phone_verified']),
            'account_status' => 'active',
            'verification_level' => 'standard',
            'kyc_status' => 'pending',
            'buyer_mode' => false,
        ],
        'stats' => [
            'orders' => 0,
            'in_progress_orders' => 0,
            'favorites' => 0,
            'followed_boutiques' => 0,
            'coupons_available' => 0,
            'vip_points' => 0,
            'vip_target' => 1500,
            'loyalty_level' => 'Bronze',
        ],
        'addresses' => [],
        'security' => [
            'session_id' => session_id(),
            'email_verified' => !empty($customer['email_verified']),
            'phone_verified' => !empty($customer['phone_verified']),
            'biometric_enabled' => false,
            'recent_logins' => [],
            'devices' => [],
        ],
        'preferences' => [
            'push_enabled' => true,
            'low_data_mode' => true,
            'biometric_preference' => false,
            'language' => 'fr',
            'currency' => 'FC',
        ],
        'trust' => [
            'badge' => 'Bronze',
            'score' => 30,
            'label' => 'Badge de confiance Bronze',
            'color' => '#D97706',
        ],
        'identity' => [
            'email_verified' => !empty($customer['email_verified']),
            'phone_verified' => !empty($customer['phone_verified']),
            'kyc_status' => 'pending',
            'identity_document_status' => 'missing',
            'biometric_enabled' => false,
            'trust_badge' => 'Bronze',
            'trust_score' => 30,
        ],
        'reminders' => [[
            'id' => 'sync',
            'icon' => 'cloud-download-outline',
            'title' => 'Synchronisation du profil en cours. RÃƒÂ©essayez lÃ¢â‚¬â„¢actualisation dans quelques secondes.',
            'action' => 'Actualiser',
        ]],
        'collections' => [
            'orders' => [],
            'in_progress' => [],
            'favorites' => [],
            'followed_boutiques' => [],
            'coupons' => [],
        ],
        'location_options' => [
            'countries' => [],
            'cities' => [],
            'communes' => [],
        ],
        'generated_at' => date('c'),
    ];
}

function gp_count(PDO $pdo, string $sql, array $params = []): int {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return (int)($st->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function gp_money(PDO $pdo, string $sql, array $params = []): float {
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return round((float)($st->fetchColumn() ?: 0), 2);
    } catch (Throwable $e) {
        return 0.0;
    }
}

function gp_web_base(): string {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return '';
    $https = strtolower(trim((string)($_SERVER['HTTPS'] ?? '')));
    $scheme = ($https !== '' && $https !== 'off') ? 'https' : 'http';
    $script = str_replace('\\', '/', trim((string)($_SERVER['SCRIPT_NAME'] ?? '')));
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

function gp_pct_delta(float $today, float $yesterday): float {
    if ($yesterday > 0) return round((($today - $yesterday) / max(1, $yesterday)) * 100, 1);
    return $today > 0 ? 100.0 : 0.0;
}

function gp_absolute_media_url(?string $value, string $base, string $folder = '', string $shop = ''): ?string {
    $value = gp_s($value);
    if ($value === '') return null;
    if (preg_match('#^(https?:|data:)#i', $value)) return $value;
    $base = rtrim($base, '/');
    if ($base === '') return $value;
    if (preg_match('#^/#', $value)) return $base . $value;
    if ($folder === '') return $base . '/' . ltrim($value, '/');
    $path = rtrim($folder, '/') . '/';
    if ($shop !== '') $path .= rawurlencode($shop) . '/';
    return $base . $path . rawurlencode($value);
}

function gp_shop_logo_url(PDO $pdo, string $shop, string $base): ?string {
    if ($shop === '' || !gp_table_exists($pdo, 'tbl_settings') || !gp_column_exists($pdo, 'tbl_settings', 'logo') || !gp_column_exists($pdo, 'tbl_settings', 'nom_boutique')) return null;
    try {
        $st = $pdo->prepare('SELECT logo FROM tbl_settings WHERE nom_boutique = ? LIMIT 1');
        $st->execute([$shop]);
        $logo = gp_s($st->fetchColumn());
        return gp_absolute_media_url($logo, $base, '/boutique/admin_fin/assets/uploads/logo', $shop);
    } catch (Throwable $e) {
        return null;
    }
}

function gp_shop_banner_url(PDO $pdo, string $shop, string $base): ?string {
    if ($shop === '' || !gp_table_exists($pdo, 'tbl_slider') || !gp_column_exists($pdo, 'tbl_slider', 'photo') || !gp_column_exists($pdo, 'tbl_slider', 'nom_boutique')) return null;
    try {
        $order = gp_column_exists($pdo, 'tbl_slider', 'position') ? 'position ASC' : 'id DESC';
        $st = $pdo->prepare("SELECT photo FROM tbl_slider WHERE nom_boutique = ? ORDER BY $order LIMIT 1");
        $st->execute([$shop]);
        $photo = gp_s($st->fetchColumn());
        return gp_absolute_media_url($photo, $base, '/boutique/admin_fin/assets/uploads', $shop);
    } catch (Throwable $e) {
        return null;
    }
}

/** Toutes les catégories d'une boutique (« Mode · Beauté · Luxe »), sinon la catégorie principale. */
function nouru_boutique_categories(PDO $pdo, int $boutiqueId, string $fallback = ''): array {
    try {
        $st = $pdo->prepare('SELECT tb.id, tb.type_boutique_nom FROM nouru_boutique_types nbt JOIN type_boutique tb ON tb.id = nbt.type_boutique_id WHERE nbt.boutique_id = ? ORDER BY tb.type_boutique_nom ASC');
        $st->execute([$boutiqueId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows) {
            return ['label' => implode(' · ', array_map(static fn($r) => (string)$r['type_boutique_nom'], $rows)), 'ids' => array_map(static fn($r) => (int)$r['id'], $rows), 'names' => array_map(static fn($r) => (string)$r['type_boutique_nom'], $rows)];
        }
    } catch (Throwable $e) {}
    return ['label' => $fallback, 'ids' => [], 'names' => $fallback !== '' ? [$fallback] : []];
}

function gp_vendor_payload(PDO $pdo, int $custId): ?array {
    $table = gp_table_exists($pdo, 'tbl_boutiques') ? 'tbl_boutiques' : (gp_table_exists($pdo, 'tbl_boutique') ? 'tbl_boutique' : '');
    if ($table === '' || !gp_column_exists($pdo, $table, 'id_proprietaire')) return null;

    try {
        $typeJoin = gp_table_exists($pdo, 'type_boutique') && gp_column_exists($pdo, $table, 'type_boutique') ? ' LEFT JOIN type_boutique tb ON tb.id = b.type_boutique' : '';
        $typeSelect = $typeJoin !== '' ? ', tb.type_boutique_nom AS category_name' : '';
        $activeOrder = gp_column_exists($pdo, $table, 'actif') ? 'b.actif DESC,' : '';
        $st = $pdo->prepare("SELECT b.* $typeSelect FROM `$table` b $typeJoin WHERE b.id_proprietaire = ? ORDER BY $activeOrder b.id DESC LIMIT 1");
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
    } catch (Throwable $e) {
        return null;
    }

    $base = gp_web_base();
    $id = (int)($row['id'] ?? 0);
    $name = gp_s($row['nom_boutique'] ?? '');
    $category = gp_s($row['category_name'] ?? '');
    $description = gp_s($row['description_boutique'] ?? $row['description'] ?? '');
    $email = gp_s($row['email'] ?? '');
    $phone = gp_s($row['numero_telephone'] ?? $row['telephone'] ?? $row['phone'] ?? '');
    $address = gp_s($row['adress_physique'] ?? $row['adresse'] ?? $row['address'] ?? '');
    $city = gp_s($row['ville'] ?? $row['city'] ?? '');
    $country = gp_s($row['pays'] ?? $row['country'] ?? '');

    $productsCount = gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'nom_boutique')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ?', [$name])
        : 0;
    $activeProducts = gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'p_is_active')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1', [$name])
        : $productsCount;
    $inactiveProducts = gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'p_is_active')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 0', [$name])
        : 0;
    $featuredProducts = 0;
    if (gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'nom_boutique')) {
        if (gp_column_exists($pdo, 'tbl_product', 'p_is_featured')) {
            $featuredProducts += gp_count($pdo, 'SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_is_featured = 1', [$name]);
        }
        if (gp_column_exists($pdo, 'tbl_product', 'recommande')) {
            $featuredProducts = max($featuredProducts, gp_count($pdo, 'SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND recommande = 1', [$name]));
        }
    }
    $lowStockProducts = gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'p_qty')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ? AND p_qty <= 5', [$name])
        : 0;

    $ordersTotal = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'nom_boutique')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_payment_boutique WHERE nom_boutique = ?', [$name])
        : 0;
    $ordersPending = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_status')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_payment_boutique WHERE nom_boutique = ? AND LOWER(COALESCE(payment_status, '')) IN ('pending','en attente','unpaid','a payer','ÃƒÂ  payer')", [$name])
        : 0;
    $ordersCompletedToday = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_date') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_status')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_payment_boutique WHERE nom_boutique = ? AND LOWER(COALESCE(payment_status, '')) IN ('completed','complete','paid','paye','payÃƒÂ©') AND DATE(payment_date) = CURDATE()", [$name])
        : 0;
    $ordersCompletedYesterday = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_date') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_status')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_payment_boutique WHERE nom_boutique = ? AND LOWER(COALESCE(payment_status, '')) IN ('completed','complete','paid','paye','payÃƒÂ©') AND DATE(payment_date) = (CURDATE() - INTERVAL 1 DAY)", [$name])
        : 0;
    $shippingCompletedToday = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'shipping_status') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_date')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_payment_boutique WHERE nom_boutique = ? AND LOWER(COALESCE(shipping_status, '')) IN ('completed','complete','livre','livrÃƒÂ©','delivered') AND DATE(payment_date) = CURDATE()", [$name])
        : 0;
    $revenueTotal = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'paid_amount')
        ? gp_money($pdo, 'SELECT COALESCE(SUM(paid_amount), 0) FROM tbl_payment_boutique WHERE nom_boutique = ?', [$name])
        : 0.0;
    $customersCount = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'customer_id')
        ? gp_count($pdo, 'SELECT COUNT(DISTINCT customer_id) FROM tbl_payment_boutique WHERE nom_boutique = ? AND customer_id IS NOT NULL', [$name])
        : 0;

    $followers = gp_table_exists($pdo, 'follow') ? gp_count($pdo, 'SELECT COUNT(*) FROM follow WHERE id_following = ?', [$id]) : 0;
    $reviewsCount = gp_table_exists($pdo, 'tbl_boutique_reviews') ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_boutique_reviews WHERE boutique_id = ?', [$id]) : 0;
    $avgRating = gp_table_exists($pdo, 'tbl_boutique_reviews') ? gp_money($pdo, 'SELECT COALESCE(ROUND(AVG(average_rating), 1), 0) FROM tbl_boutique_reviews WHERE boutique_id = ?', [$id]) : 0.0;
    $unreadMessages = gp_table_exists($pdo, 'tbl_customer_message_privee') ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_customer_message_privee WHERE cust_id = ? AND COALESCE(vues, 0) = 0', [$id]) : 0;

    $couponsActive = 0;
    if (gp_table_exists($pdo, 'tbl_coupons') && gp_column_exists($pdo, 'tbl_coupons', 'boutique_id')) {
        if (gp_column_exists($pdo, 'tbl_coupons', 'is_active')) {
            $couponsActive = gp_count($pdo, 'SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND is_active = 1', [$id]);
        } elseif (gp_column_exists($pdo, 'tbl_coupons', 'status')) {
            $couponsActive = gp_count($pdo, "SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND LOWER(COALESCE(status, 'active')) NOT IN ('inactive','expired','disabled')", [$id]);
        } else {
            $couponsActive = gp_count($pdo, 'SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ?', [$id]);
        }
    }

    $pageviewsToday = gp_table_exists($pdo, 'tbl_analytics_events') ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type IN ('page_view','visit') AND DATE(created_at) = CURDATE()", [$id]) : 0;
    $pageviewsYesterday = gp_table_exists($pdo, 'tbl_analytics_events') ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type IN ('page_view','visit') AND DATE(created_at) = (CURDATE() - INTERVAL 1 DAY)", [$id]) : 0;
    $conversionRate = $pageviewsToday > 0 ? round(($ordersCompletedToday / max(1, $pageviewsToday)) * 100, 1) : 0.0;
    $productViews24h = 0;
    $addToCart24h = 0;
    $wishlist24h = 0;
    $shares24h = 0;
    $couponEvents24h = 0;
    $uniqueVisitors24h = 0;
    $topCountry24h = '';
    $topProduct24h = '';
    if (gp_table_exists($pdo, 'tbl_analytics_events')) {
        $productViews24h = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type IN ('product_view','view_product') AND created_at >= (NOW() - INTERVAL 24 HOUR)", [$id]);
        $addToCart24h = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'add_to_cart' AND created_at >= (NOW() - INTERVAL 24 HOUR)", [$id]);
        $wishlist24h = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type IN ('wishlist_add','wishlist_remove','favorite_toggle') AND created_at >= (NOW() - INTERVAL 24 HOUR)", [$id]);
        $shares24h = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'product_share' AND created_at >= (NOW() - INTERVAL 24 HOUR)", [$id]);
        $couponEvents24h = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type IN ('coupon_apply','coupon_view','campaign_click') AND created_at >= (NOW() - INTERVAL 24 HOUR)", [$id]);
        $uniqueVisitors24h = gp_count($pdo, "SELECT COUNT(DISTINCT COALESCE(NULLIF(session_id, ''), CONCAT('cust-', COALESCE(customer_id, cust_id, 0)))) FROM tbl_analytics_events WHERE boutique_id = ? AND created_at >= (NOW() - INTERVAL 24 HOUR)", [$id]);
        try {
            $stCountry = $pdo->prepare("SELECT country FROM tbl_analytics_events WHERE boutique_id = ? AND country IS NOT NULL AND country <> '' AND created_at >= (NOW() - INTERVAL 24 HOUR) GROUP BY country ORDER BY COUNT(*) DESC LIMIT 1");
            $stCountry->execute([$id]);
            $topCountry24h = gp_s($stCountry->fetchColumn());
        } catch (Throwable $e) {}
        try {
            $stTop = $pdo->prepare("SELECT COALESCE(p.p_name, CONCAT('Produit #', e.product_id)) AS product_name FROM tbl_analytics_events e LEFT JOIN tbl_product p ON p.p_id = e.product_id WHERE e.boutique_id = ? AND e.product_id IS NOT NULL AND e.event_type IN ('product_view','add_to_cart','wishlist_add') AND e.created_at >= (NOW() - INTERVAL 24 HOUR) GROUP BY e.product_id, p.p_name ORDER BY COUNT(*) DESC LIMIT 1");
            $stTop->execute([$id]);
            $topProduct24h = gp_s($stTop->fetchColumn());
        } catch (Throwable $e) {}
    }
    $cartConversionRate = $productViews24h > 0 ? round(($addToCart24h / max(1, $productViews24h)) * 100, 1) : 0.0;
    $retentionRate = $uniqueVisitors24h > 0 ? round((min($uniqueVisitors24h, $followers) / max(1, $uniqueVisitors24h)) * 100, 1) : 0.0;

    $logoUrl = gp_shop_logo_url($pdo, $name, $base);
    $bannerUrl = gp_shop_banner_url($pdo, $name, $base);
    $isVerified = (int)($row['verified'] ?? $row['is_verified'] ?? 0) === 1;
    $isActive = !array_key_exists('actif', $row) || (int)$row['actif'] === 1;

    return [
        'boutique' => [
            'id' => $id,
            'boutique_id' => $id,
            'owner_id' => (int)($row['id_proprietaire'] ?? 0),
            'nom_boutique' => $name,
            'name' => $name,
            'type_boutique_id' => (int)($row['type_boutique'] ?? 0),
            'category' => nouru_boutique_categories($pdo, (int)$id, (string)$category)['label'],
            'categories' => nouru_boutique_categories($pdo, (int)$id, (string)$category)['names'],
            'description' => $description,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'city' => $city,
            'country' => $country,
            'actif' => $isActive ? 1 : 0,
            'is_active' => $isActive,
            'verified' => $isVerified,
            'kyc_status' => gp_s($row['kyc_status'] ?? ''),
            'date_creation' => gp_s($row['date_creation'] ?? $row['created_at'] ?? ''),
            'last_activity' => gp_s($row['last_activity'] ?? ''),
            'logo_url' => $logoUrl,
            'banner_url' => $bannerUrl,
            'followers' => $followers,
            'review_count' => $reviewsCount,
            'avg_rating' => $avgRating,
            'products_count' => $productsCount,
        ],
        'vendor_stats' => [
            'products_count' => $productsCount,
            'active_products' => $activeProducts,
            'inactive_products' => $inactiveProducts,
            'featured_products' => $featuredProducts,
            'low_stock_products' => $lowStockProducts,
            'orders_total' => $ordersTotal,
            'orders_pending' => $ordersPending,
            'orders_completed_today' => $ordersCompletedToday,
            'orders_completed_yesterday' => $ordersCompletedYesterday,
            'shipping_completed_today' => $shippingCompletedToday,
            'revenue_total' => $revenueTotal,
            'customers_count' => $customersCount,
            'subscribers_active' => $followers,
            'reviews_count' => $reviewsCount,
            'avg_rating' => $avgRating,
            'unread_messages' => $unreadMessages,
            'coupons_active' => $couponsActive,
            'pageviews_today' => $pageviewsToday,
            'pageviews_yesterday' => $pageviewsYesterday,
            'delta_pageviews' => gp_pct_delta($pageviewsToday, $pageviewsYesterday),
            'delta_orders_completed' => gp_pct_delta($ordersCompletedToday, $ordersCompletedYesterday),
            'conversion_rate' => $conversionRate,
            'product_views_24h' => $productViews24h,
            'add_to_cart_24h' => $addToCart24h,
            'wishlist_24h' => $wishlist24h,
            'shares_24h' => $shares24h,
            'coupon_events_24h' => $couponEvents24h,
            'unique_visitors_24h' => $uniqueVisitors24h,
            'cart_conversion_rate' => $cartConversionRate,
            'retention_rate' => $retentionRate,
            'top_country_24h' => $topCountry24h,
            'top_product_24h' => $topProduct24h,
        ],
    ];
}

function gp_auth_methods(PDO $pdo, int $custId, array $row): array {
    $methods = [];
    $raw = gp_s($row['auth_methods'] ?? '');
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $m) if (is_string($m) && trim($m) !== '') $methods[] = trim($m);
        }
    }
    if (gp_table_exists($pdo, 'nouru_auth_identities')) {
        try {
            $st = $pdo->prepare('SELECT DISTINCT provider FROM nouru_auth_identities WHERE cust_id = ? ORDER BY provider');
            $st->execute([$custId]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $provider) {
                $provider = gp_s($provider);
                if ($provider !== '') $methods[] = $provider;
            }
        } catch (Throwable $e) {}
    }
    if (!in_array('email', $methods, true)) $methods[] = 'email';
    return array_values(array_unique($methods));
}

function gp_recent_logins(PDO $pdo, int $custId): array {
    if (!gp_table_exists($pdo, 'nouru_login_history')) return [];
    try {
        $st = $pdo->prepare('SELECT method, device_label, ip_address, created_at, last_seen_at FROM nouru_login_history WHERE cust_id = ? ORDER BY created_at DESC LIMIT 5');
        $st->execute([$custId]);
        return array_map(function ($r) {
            return [
                'method' => gp_s($r['method'] ?? ''),
                'device_label' => gp_s($r['device_label'] ?? ''),
                'ip_address' => gp_s($r['ip_address'] ?? ''),
                'created_at' => gp_s($r['created_at'] ?? ''),
                'last_seen_at' => gp_s($r['last_seen_at'] ?? ''),
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

function gp_connected_devices(PDO $pdo, int $custId): array {
    if (!gp_table_exists($pdo, 'tbl_user_sessions')) return [];
    try {
        $st = $pdo->prepare('SELECT session_id, device_id, device_name, os, ip_address, created_at, last_activity, revoked_at, is_active FROM tbl_user_sessions WHERE cust_id = ? ORDER BY is_active DESC, last_activity DESC LIMIT 12');
        $st->execute([$custId]);
        return array_map(function ($r) {
            $sid = gp_s($r['session_id'] ?? '');
            return [
                'session_id' => $sid,
                'short_id' => $sid !== '' ? substr($sid, 0, 8) : '',
                'device_id' => gp_s($r['device_id'] ?? ''),
                'device_name' => gp_s($r['device_name'] ?? '') ?: 'Appareil NOURU',
                'os' => gp_s($r['os'] ?? ''),
                'ip_address' => gp_s($r['ip_address'] ?? ''),
                'created_at' => gp_s($r['created_at'] ?? ''),
                'last_activity' => gp_s($r['last_activity'] ?? ''),
                'revoked_at' => gp_s($r['revoked_at'] ?? ''),
                'is_active' => (int)($r['is_active'] ?? 0) === 1,
                'is_current' => $sid !== '' && $sid === session_id(),
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

function gp_profile_orders_collection(PDO $pdo, int $custId, bool $onlyActive = false): array {
    if (!gp_table_exists($pdo, 'tbl_payment') || !gp_column_exists($pdo, 'tbl_payment', 'customer_id')) return [];
    try {
        $where = ['customer_id = ?'];
        $params = [$custId];
        if ($onlyActive) {
            $active = [];
            if (gp_column_exists($pdo, 'tbl_payment', 'payment_status')) {
                $active[] = "LOWER(COALESCE(payment_status, '')) IN ('pending','en attente','unpaid','a payer','ÃƒÂ  payer')";
            }
            if (gp_column_exists($pdo, 'tbl_payment', 'shipping_status')) {
                $active[] = "LOWER(COALESCE(shipping_status, '')) NOT IN ('completed','complete','livre','livrÃƒÂ©','delivered','cancelled','annule','annulÃƒÂ©')";
            }
            if ($active) $where[] = '(' . implode(' OR ', $active) . ')';
        }
        $order = gp_column_exists($pdo, 'tbl_payment', 'payment_id') ? 'payment_id DESC' : '1 DESC';
        $st = $pdo->prepare('SELECT * FROM tbl_payment WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT 20");
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(function ($r) {
            $id = gp_s($r['payment_id'] ?? $r['id'] ?? $r['order_id'] ?? '');
            $status = gp_s($r['payment_status'] ?? $r['shipping_status'] ?? '');
            $paymentStatus = gp_s($r['payment_status'] ?? '');
            $shippingStatus = gp_s($r['shipping_status'] ?? '');
            return [
                'id' => $id !== '' ? $id : md5(json_encode($r)),
                'order_id' => $id,
                'kind' => 'order',
                'title' => 'Commande #' . ($id !== '' ? $id : 'NOURU'),
                'subtitle' => trim(implode(' - ', array_filter([gp_s($r['shipping_status'] ?? ''), gp_s($r['payment_date'] ?? $r['created_at'] ?? '')]))),
                'amount' => (float)($r['paid_amount'] ?? $r['amount'] ?? $r['total_amount'] ?? 0),
                'status' => $status ?: 'En traitement',
                'payment_status' => $paymentStatus,
                'shipping_status' => $shippingStatus,
                'tracking_number' => gp_s($r['tracking_number'] ?? ''),
                'delivery_type' => gp_s($r['delivery_type'] ?? ''),
                'next_action' => gp_order_next_action($paymentStatus, $shippingStatus),
                'eta_label' => gp_order_eta_label($paymentStatus, $shippingStatus, gp_s($r['payment_date'] ?? $r['created_at'] ?? '')),
                'notification_channels' => ['app', 'mail'],
                'date' => gp_s($r['payment_date'] ?? $r['created_at'] ?? ''),
                'icon' => 'receipt-outline',
                'tracking' => gp_order_tracking_steps($paymentStatus, $shippingStatus),
            ];
        }, $rows);
    } catch (Throwable $e) {
        return [];
    }
}

function gp_order_tracking_steps(string $paymentStatus, string $shippingStatus): array {
    $payment = strtolower($paymentStatus);
    $shipping = strtolower($shippingStatus);
    $paid = in_array($payment, ['completed','complete','paid','paye','payÃƒÂ©','success','valide','validÃƒÂ©'], true);
    $cancelled = in_array($payment, ['cancelled','annule','annulÃƒÂ©','failed','echec','ÃƒÂ©chec'], true) || in_array($shipping, ['cancelled','annule','annulÃƒÂ©'], true);
    $prepared = $paid || in_array($shipping, ['ready','prepared','prepare','prÃƒÂ©parÃƒÂ©','processing','en preparation','en prÃƒÂ©paration'], true);
    $shipped = in_array($shipping, ['shipped','expedie','expÃƒÂ©diÃƒÂ©','dispatch','en route','in_transit'], true);
    $delivered = in_array($shipping, ['completed','complete','livre','livrÃƒÂ©','delivered'], true);
    return [
        ['label' => 'Creee', 'done' => true, 'active' => !$paid && !$cancelled],
        ['label' => $paid ? 'Payee' : 'Paiement', 'done' => $paid, 'active' => !$paid && !$cancelled],
        ['label' => 'Preparation', 'done' => $prepared, 'active' => $paid && !$prepared && !$cancelled],
        ['label' => 'Expediee', 'done' => $shipped || $delivered, 'active' => $prepared && !$shipped && !$delivered && !$cancelled],
        ['label' => $cancelled ? 'Annulee' : 'Livree', 'done' => $delivered || $cancelled, 'active' => $shipped && !$delivered && !$cancelled],
    ];
}


function gp_order_next_action(string $paymentStatus, string $shippingStatus): string {
    $payment = strtolower($paymentStatus);
    $shipping = strtolower($shippingStatus);
    if (in_array($payment, ['cancelled','annule','annulee','failed','echec','expired','expiree'], true) || in_array($shipping, ['cancelled','annule','annulee'], true)) return 'Commande interrompue. Consultez le support si necessaire.';
    if (!in_array($payment, ['completed','complete','paid','paye','payee','success','valide','validee'], true)) return 'Finalisez le paiement pour declencher la preparation.';
    if (in_array($shipping, ['completed','complete','livre','livree','delivered'], true)) return 'Commande livree. Vous pouvez laisser un avis.';
    if (in_array($shipping, ['shipped','expedie','expediee','dispatch','en route','in_transit'], true)) return 'Votre colis est en route. Gardez votre telephone disponible.';
    if (in_array($shipping, ['ready','prepared','prepare','preparee','processing','en preparation'], true)) return 'La boutique prepare votre commande pour expedition ou retrait.';
    return 'Votre commande est confirmee et sera traitee par la boutique.';
}

function gp_order_eta_label(string $paymentStatus, string $shippingStatus, string $date): string {
    $shipping = strtolower($shippingStatus);
    if (in_array($shipping, ['completed','complete','livre','livree','delivered'], true)) return 'Livraison terminee';
    if (in_array($shipping, ['shipped','expedie','expediee','dispatch','en route','in_transit'], true)) return 'Arrivee estimee prochainement';
    if (in_array($shipping, ['ready','prepared','prepare','preparee','processing','en preparation'], true)) return 'Preparation en cours';
    return $date !== '' ? 'Mise a jour: ' . $date : 'Suivi en temps reel';
}

// ─── Suivi de commande client (étapes réelles par boutique) ─────────────────

function gp_norm_status(string $value): string {
    $v = strtolower(trim($value));
    $v = str_replace(['é', 'è', 'ê', 'É', 'Ã©', 'ã©', 'Ã¨'], 'e', $v);
    return preg_replace('/[^a-z_ ]/', '', $v) ?? $v;
}

function gp_payment_is_paid(string $status): bool {
    $p = gp_norm_status($status);
    return (bool)preg_match('/^(pay|paid|complet|success|valid|confirm)/', $p);
}

function gp_payment_is_cancelled(string $status): bool {
    $p = gp_norm_status($status);
    return (bool)preg_match('/(annul|cancel|fail|echou|chou|expir|refund|rembours)/', $p);
}

/** 0 = en attente, 1 = préparation, 2 = expédiée / prête, 3 = livrée / retirée, -1 = annulée */
function gp_shipping_stage(string $status): int {
    $s = gp_norm_status($status);
    if ($s === '') return 0;
    if (preg_match('/(annul|cancel|retourn|refund)/', $s)) return -1;
    if (preg_match('/^(livr|deliver|complet|termin|recup|retir|collected|picked)|retrait confirm/', $s)) return 3;
    if (preg_match('/(exped|ship|route|transit|dispatch|cours de livraison|ready_for_pickup|pret au retrait|disponible)/', $s)) return 2;
    if (preg_match('/(prep|process|ready|pret|en cours|accept)/', $s)) return 1;
    return 0;
}

function gp_boutique_contact(PDO $pdo, int $boutiqueId, string $name): array {
    static $cache = [];
    $key = $boutiqueId . '|' . $name;
    if (isset($cache[$key])) return $cache[$key];
    $out = ['id' => $boutiqueId, 'phone' => '', 'city' => ''];
    if (!gp_table_exists($pdo, 'tbl_boutiques')) return $cache[$key] = $out;
    try {
        if ($boutiqueId > 0) {
            $st = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id = ? LIMIT 1');
            $st->execute([$boutiqueId]);
        } else {
            $st = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
            $st->execute([$name]);
        }
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        if ($r) {
            $out['id'] = (int)($r['id'] ?? $boutiqueId);
            $out['phone'] = gp_s($r['numero_telephone'] ?? '') ?: gp_s($r['telephone'] ?? $r['phone'] ?? $r['boutique_phone'] ?? $r['tel'] ?? $r['whatsapp'] ?? '');
            $out['city'] = gp_s($r['ville'] ?? $r['city'] ?? '');
        }
    } catch (Throwable $e) {}
    return $cache[$key] = $out;
}

function gp_profile_tracking_orders(PDO $pdo, int $custId, string $base): array {
    if (!gp_table_exists($pdo, 'tbl_payment') || !gp_column_exists($pdo, 'tbl_payment', 'customer_id')) return [];
    try {
        $order = gp_column_exists($pdo, 'tbl_payment', 'payment_date') ? 'payment_date DESC' : 'payment_id DESC';
        $st = $pdo->prepare("SELECT * FROM tbl_payment WHERE customer_id = ? ORDER BY $order LIMIT 15");
        $st->execute([$custId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    $hasLines = gp_table_exists($pdo, 'tbl_order') && gp_column_exists($pdo, 'tbl_order', 'payment_id');
    $hasShops = gp_table_exists($pdo, 'tbl_payment_boutique') && gp_column_exists($pdo, 'tbl_payment_boutique', 'payment_id');
    $photoJoin = gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'p_featured_photo');
    $out = [];

    foreach ($rows as $r) {
        $paymentId = gp_s($r['payment_id'] ?? '');
        if ($paymentId === '') continue;
        $paymentStatus = gp_s($r['payment_status'] ?? '');
        $deliveryType = strtoupper(gp_s($r['delivery_type'] ?? ''));
        $isPickup = in_array($deliveryType, ['STORE_PICKUP', 'VENDOR_PICKUP', 'RETRAIT_VENDEUR'], true);
        $currency = gp_s($r['currency'] ?? '') ?: 'CDF';

        // Articles
        $items = [];
        if ($hasLines) {
            try {
                $sql = $photoJoin
                    ? 'SELECT o.product_id, o.product_name, o.nom_boutique, o.size, o.color, o.quantity, o.unit_price, p.p_featured_photo FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? ORDER BY o.id ASC'
                    : 'SELECT product_id, product_name, nom_boutique, size, color, quantity, unit_price FROM tbl_order WHERE payment_id = ? ORDER BY id ASC';
                $li = $pdo->prepare($sql);
                $li->execute([$paymentId]);
                foreach ($li->fetchAll(PDO::FETCH_ASSOC) ?: [] as $line) {
                    $photo = gp_s($line['p_featured_photo'] ?? '');
                    $items[] = [
                        'product_id' => (int)($line['product_id'] ?? 0),
                        'name' => gp_s($line['product_name'] ?? ''),
                        'boutique' => gp_s($line['nom_boutique'] ?? ''),
                        'size' => gp_s($line['size'] ?? ''),
                        'color' => gp_s($line['color'] ?? ''),
                        'qty' => max(1, (int)($line['quantity'] ?? 1)),
                        'unit_price' => (float)($line['unit_price'] ?? 0),
                        'photo' => $photo !== '' ? (gp_absolute_media_url($photo, $base, '/boutique/admin_fin/assets/uploads') ?? '') : '',
                    ];
                }
            } catch (Throwable $e) {}
        }

        // Expéditions par boutique (statut mis à jour par le vendeur)
        $shops = [];
        if ($hasShops) {
            try {
                $sh = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE payment_id = ?');
                $sh->execute([$paymentId]);
                foreach ($sh->fetchAll(PDO::FETCH_ASSOC) ?: [] as $s) {
                    $name = gp_s($s['nom_boutique'] ?? '');
                    $contact = gp_boutique_contact($pdo, (int)($s['boutique_id'] ?? 0), $name);
                    $shops[] = [
                        'boutique_id' => $contact['id'],
                        'name' => $name,
                        'phone' => $contact['phone'],
                        'city' => $contact['city'],
                        'shipping_status' => gp_s($s['shipping_status'] ?? ''),
                        // Retrait confirmé par le scan : terminé, même si un statut d'expédition plus ancien a été réécrit ensuite.
                        'stage' => strtolower(gp_s($s['pickup_status'] ?? '')) === 'confirmed' ? 3 : gp_shipping_stage(gp_s($s['shipping_status'] ?? '')),
                        'tracking_number' => gp_s($s['tracking_number'] ?? ''),
                        'shipping_amount' => (float)($s['shipping_amount'] ?? 0),
                        'amount' => (float)($s['paid_amount'] ?? 0),
                        'updated_at' => gp_s($s['updated_at'] ?? $s['date_update'] ?? ''),
                    ];
                }
            } catch (Throwable $e) {}
        }
        if (!$shops) {
            $names = array_values(array_unique(array_filter(array_map(static fn($i) => $i['boutique'], $items))));
            foreach ($names ?: [''] as $name) {
                $contact = $name !== '' ? gp_boutique_contact($pdo, 0, $name) : ['id' => 0, 'phone' => '', 'city' => ''];
                $shops[] = [
                    'boutique_id' => $contact['id'], 'name' => $name, 'phone' => $contact['phone'], 'city' => $contact['city'],
                    'shipping_status' => gp_s($r['shipping_status'] ?? ''), 'stage' => gp_shipping_stage(gp_s($r['shipping_status'] ?? '')),
                    'tracking_number' => gp_s($r['tracking_number'] ?? ''), 'shipping_amount' => 0.0, 'amount' => 0.0, 'updated_at' => '',
                ];
            }
        }

        // Étape globale = l'expédition la moins avancée
        $cancelled = gp_payment_is_cancelled($paymentStatus);
        $paid = gp_payment_is_paid($paymentStatus);
        $stages = array_map(static fn($s) => (int)$s['stage'], $shops);
        $active = array_values(array_filter($stages, static fn($v) => $v >= 0));
        if (!$active && $stages) $cancelled = true;
        $shipStage = $active ? min($active) : max(0, gp_shipping_stage(gp_s($r['shipping_status'] ?? '')));
        if (!$paid && $shipStage > 0) $paid = true; // paiement à la livraison confirmé par la boutique

        if ($cancelled) {
            $state = 'cancelled';
        } elseif (!$paid) {
            $state = 'pending_payment';
        } else {
            $state = ['confirmed', 'preparing', 'shipped', 'delivered'][$shipStage] ?? 'confirmed';
        }

        $labels = $isPickup
            ? ['confirmed' => 'Commande confirmée', 'preparing' => 'En préparation', 'shipped' => 'Prête au retrait', 'delivered' => 'Retirée en boutique']
            : ['confirmed' => 'Commande confirmée', 'preparing' => 'En préparation', 'shipped' => 'En cours de livraison', 'delivered' => 'Livrée'];
        $labels['pending_payment'] = 'Paiement en attente';
        $labels['cancelled'] = 'Commande annulée';

        $headlines = [
            'pending_payment' => 'Finalisez le paiement pour lancer la préparation.',
            'confirmed' => 'La boutique a bien reçu votre commande.',
            'preparing' => 'La boutique prépare vos articles.',
            'shipped' => $isPickup ? 'Vos articles vous attendent en boutique. Présentez votre QR Code.' : 'Votre colis est en route.',
            'delivered' => $isPickup ? 'Articles récupérés. Merci pour votre achat.' : 'Colis livré. Vous pouvez laisser un avis.',
            'cancelled' => 'Cette commande a été annulée. Aucun montant ne reste bloqué.',
        ];

        $stepNames = $isPickup ? ['Confirmée', 'Préparation', 'Prête', 'Retirée'] : ['Confirmée', 'Préparation', 'Expédiée', 'Livrée'];
        $reached = $state === 'cancelled' || $state === 'pending_payment' ? -1 : $shipStage;
        $history = of_history($pdo, $paymentId);
        $receivedShops = of_received_shops($history);
        $canConfirm = false;
        foreach ($shops as $sh) if ((int)$sh['stage'] >= 2 && !array_key_exists((string)$sh['name'], $receivedShops)) $canConfirm = true;
        $invoices = of_invoices_for_order($pdo, $paymentId);
        $stepDate = static function (string $code) use ($history): string {
            foreach ($history as $h) if ($h['code'] === $code) return $h['date'];
            return '';
        };
        $timeline = [];
        foreach ($stepNames as $i => $label) {
            $timeline[] = [
                'label' => $label,
                'done' => $i <= $reached,
                'current' => $i === $reached,
                'date' => $i > $reached ? '' : ($i === 0 ? gp_s($r['payment_date'] ?? '') : $stepDate(['', 'preparing', 'shipped', 'delivered'][$i])),
            ];
        }

        $date = gp_s($r['payment_date'] ?? $r['date'] ?? '');
        $eta = '';
        if (in_array($state, ['confirmed', 'preparing'], true) && $date !== '') {
            $ts = strtotime($date);
            if ($ts) $eta = $isPickup ? 'Retrait possible dès que la boutique valide la préparation' : 'Livraison estimée entre le ' . date('d/m', $ts + 86400) . ' et le ' . date('d/m', $ts + 3 * 86400);
        } elseif ($state === 'shipped') {
            $eta = $isPickup ? 'Disponible en boutique' : 'Arrivée prévue sous 24 h';
        }

        $qty = array_sum(array_map(static fn($i) => (int)$i['qty'], $items));
        $subtotal = array_sum(array_map(static fn($i) => (float)$i['unit_price'] * (int)$i['qty'], $items));
        $shipping = (float)($r['shipping_amount'] ?? 0);
        $total = (float)($r['paid_amount'] ?? 0);
        $address = trim(implode(', ', array_filter([
            gp_s($r['shipping_address'] ?? ''),
            gp_s($r['shipping_quartier'] ?? ''),
            gp_s($r['shipping_commune'] ?? ''),
            gp_s($r['shipping_city'] ?? ''),
        ])), ' ,');

        $out[] = [
            'id' => $paymentId,
            'reference' => $paymentId,
            'state' => $state,
            'status' => $state === 'delivered' ? 'delivered' : $state,
            'status_label' => $labels[$state] ?? 'Commande',
            'headline' => $headlines[$state] ?? '',
            'next_action' => $headlines[$state] ?? '',
            'estimated_delivery' => $eta,
            'is_pickup' => $isPickup,
            'pickup_point' => gp_s($r['pickup_point'] ?? ''),
            'delivery_address' => $isPickup ? '' : $address,
            'payment_method' => gp_s($r['payment_method'] ?? ''),
            'payment_status' => $paymentStatus,
            'paid' => $paid && !$cancelled,
            'date' => $date,
            'currency' => $currency,
            'items_count' => $qty,
            'subtotal' => round($subtotal, 2),
            'shipping_amount' => $shipping,
            'discount_amount' => round(max(0, $subtotal + $shipping - $total), 2),
            'total' => $total,
            'product_name' => $items[0]['name'] ?? '',
            'product_photo' => $items[0]['photo'] ?? '',
            'boutique_name' => $shops[0]['name'] ?? '',
            'items' => $items,
            'shops' => $shops,
            'timeline' => $timeline,
            'history' => $history,
            'invoices' => array_map(static fn($i) => $i + ['pdf_url' => of_invoice_pdf_url((string)$i['number'])], $invoices),
            'received' => (bool)$receivedShops,
            'can_cancel' => !$cancelled && of_can_cancel($pdo, $paymentId),
            'can_confirm_receipt' => !$isPickup && !$cancelled && $canConfirm,
            'reviewable_items' => $receivedShops ? of_reviewable_items($pdo, $paymentId, $custId, $base) : [],
            'progress' => $reached < 0 ? 0 : (int)round((($reached + 1) / 4) * 100),
        ];
    }
    return $out;
}

function gp_profile_loyalty_shops(PDO $pdo, int $custId, string $base): array {
    $table = gp_table_exists($pdo, 'tbl_loyalty_points') ? 'tbl_loyalty_points' : (gp_table_exists($pdo, 'tbl_customer_points') ? 'tbl_customer_points' : '');
    if ($table === '') return [];
    $custCol = gp_column_exists($pdo, $table, 'customer_id') ? 'customer_id' : (gp_column_exists($pdo, $table, 'cust_id') ? 'cust_id' : '');
    $shopCol = gp_column_exists($pdo, $table, 'boutique_id') ? 'boutique_id' : (gp_column_exists($pdo, $table, 'shop_id') ? 'shop_id' : '');
    $balCol = gp_column_exists($pdo, $table, 'points_balance') ? 'points_balance' : (gp_column_exists($pdo, $table, 'total_points') ? 'total_points' : (gp_column_exists($pdo, $table, 'points') ? 'points' : ''));
    if ($custCol === '' || $shopCol === '' || $balCol === '') return [];
    try {
        $join = gp_table_exists($pdo, 'tbl_boutiques') ? "LEFT JOIN tbl_boutiques b ON b.id = l.`$shopCol`" : '';
        $nameSel = $join !== '' ? ', b.nom_boutique' : '';
        $st = $pdo->prepare("SELECT l.`$shopCol` AS boutique_id, l.`$balCol` AS points$nameSel FROM `$table` l $join WHERE l.`$custCol` = ? AND l.`$balCol` > 0 ORDER BY l.`$balCol` DESC LIMIT 12");
        $st->execute([$custId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
    $hasPrograms = gp_table_exists($pdo, 'tbl_loyalty_programs');
    return array_map(function ($r) use ($pdo, $base, $hasPrograms) {
        $boutiqueId = (int)($r['boutique_id'] ?? 0);
        $name = gp_s($r['nom_boutique'] ?? '');
        $ppc = 1.0;
        if ($hasPrograms && $boutiqueId > 0) {
            try {
                $p = $pdo->prepare('SELECT * FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
                $p->execute([$boutiqueId]);
                $prog = $p->fetch(PDO::FETCH_ASSOC) ?: [];
                $v = (float)($prog['points_per_currency'] ?? $prog['points_per_dollar'] ?? 1);
                if ($v > 0) $ppc = $v;
            } catch (Throwable $e) {}
        }
        $points = (int)($r['points'] ?? 0);
        return [
            'boutique_id' => $boutiqueId,
            'name' => $name ?: 'Boutique',
            'logo' => $name !== '' ? (gp_shop_logo_url($pdo, $name, $base) ?? '') : '',
            'points' => $points,
            'value' => round($points / $ppc, 2),
        ];
    }, $rows);
}

function gp_profile_activity_feed(PDO $pdo, int $custId): array {
    if (!gp_table_exists($pdo, 'notification') || !gp_column_exists($pdo, 'notification', 'id_follower') || !gp_column_exists($pdo, 'notification', 'notification')) return [];
    try {
        $dateCol = gp_column_exists($pdo, 'notification', 'date_du_suiveur') ? 'date_du_suiveur' : '';
        $idCol = gp_column_exists($pdo, 'notification', 'id') ? 'id' : ($dateCol ?: 'notification');
        $sel = 'notification' . ($dateCol !== '' ? ", `$dateCol` AS created_at" : '') . (gp_column_exists($pdo, 'notification', 'vues') ? ', vues' : '') . ($idCol === 'id' ? ', id' : '');
        $st = $pdo->prepare("SELECT $sel FROM notification WHERE id_follower = ? ORDER BY `$idCol` DESC LIMIT 15");
        $st->execute([$custId]);
        return array_values(array_map(static function ($r) {
            $text = trim(strip_tags(gp_s($r['notification'] ?? '')));
            $lower = strtolower($text);
            $kind = preg_match('/(paiement|pay|rembours)/', $lower) ? 'payment'
                : (preg_match('/(commande|colis|livr|exped|retrait)/', $lower) ? 'order'
                    : (preg_match('/(point|fidel)/', $lower) ? 'loyalty'
                        : (preg_match('/(parrain|affili|commission)/', $lower) ? 'referral' : 'info')));
            return [
                'id' => gp_s($r['id'] ?? md5($text . ($r['created_at'] ?? ''))),
                'text' => $text,
                'kind' => $kind,
                'date' => gp_s($r['created_at'] ?? ''),
                'unread' => array_key_exists('vues', $r) ? (int)$r['vues'] === 0 : false,
            ];
        }, array_filter($st->fetchAll(PDO::FETCH_ASSOC) ?: [], static fn($r) => trim(gp_s($r['notification'] ?? '')) !== '')));
    } catch (Throwable $e) {
        return [];
    }
}
function gp_profile_favorites_collection(PDO $pdo, int $custId, string $base): array {
    if (!gp_table_exists($pdo, 'favories') || !gp_column_exists($pdo, 'favories', 'id_client')) return [];
    $productCol = gp_column_exists($pdo, 'favories', 'id_produit') ? 'id_produit' : (gp_column_exists($pdo, 'favories', 'product_id') ? 'product_id' : '');
    try {
        if ($productCol !== '' && gp_table_exists($pdo, 'tbl_product') && gp_column_exists($pdo, 'tbl_product', 'p_id')) {
            $order = gp_column_exists($pdo, 'favories', 'id') ? 'f.id DESC' : 'f.' . $productCol . ' DESC';
            $st = $pdo->prepare("SELECT f.*, p.* FROM favories f LEFT JOIN tbl_product p ON p.p_id = f.`$productCol` WHERE f.id_client = ? ORDER BY $order LIMIT 20");
            $st->execute([$custId]);
        } else {
            $order = gp_column_exists($pdo, 'favories', 'id') ? 'id DESC' : 'id_client DESC';
            $st = $pdo->prepare("SELECT * FROM favories WHERE id_client = ? ORDER BY $order LIMIT 20");
            $st->execute([$custId]);
        }
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(function ($r) use ($base, $productCol) {
            $id = gp_s($r['p_id'] ?? ($productCol !== '' ? ($r[$productCol] ?? '') : '') ?? $r['id'] ?? '');
            $name = gp_s($r['p_name'] ?? $r['title'] ?? $r['nom'] ?? '');
            $price = (float)($r['p_current_price'] ?? $r['prix'] ?? $r['price'] ?? 0);
            return [
                'id' => $id !== '' ? $id : md5(json_encode($r)),
                'product_id' => $id,
                'kind' => 'favorite',
                'title' => $name ?: 'Produit favori',
                'subtitle' => gp_s($r['nom_boutique'] ?? $r['boutique'] ?? ''),
                'amount' => $price,
                'status' => gp_s($r['p_is_active'] ?? '') === '0' ? 'Indisponible' : 'Favori',
                'image' => gp_absolute_media_url($r['p_featured_photo'] ?? $r['photo'] ?? null, $base, '/boutique/admin_fin/assets/uploads'),
                'icon' => 'heart-outline',
            ];
        }, $rows);
    } catch (Throwable $e) {
        return [];
    }
}

function gp_profile_followed_boutiques_collection(PDO $pdo, int $custId, string $base): array {
    if (!gp_table_exists($pdo, 'follow') || !gp_column_exists($pdo, 'follow', 'id_follower') || !gp_column_exists($pdo, 'follow', 'id_following')) return [];
    $table = gp_table_exists($pdo, 'tbl_boutiques') ? 'tbl_boutiques' : (gp_table_exists($pdo, 'tbl_boutique') ? 'tbl_boutique' : '');
    try {
        if ($table !== '' && gp_column_exists($pdo, $table, 'id')) {
            $order = gp_column_exists($pdo, 'follow', 'id') ? 'f.id DESC' : 'f.id_following DESC';
            $st = $pdo->prepare("SELECT f.*, b.* FROM follow f LEFT JOIN `$table` b ON b.id = f.id_following WHERE f.id_follower = ? ORDER BY $order LIMIT 20");
            $st->execute([$custId]);
        } else {
            $order = gp_column_exists($pdo, 'follow', 'id') ? 'id DESC' : 'id_following DESC';
            $st = $pdo->prepare("SELECT * FROM follow WHERE id_follower = ? ORDER BY $order LIMIT 20");
            $st->execute([$custId]);
        }
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(function ($r) use ($base, $pdo) {
            $id = gp_s($r['id_following'] ?? $r['id'] ?? '');
            $name = gp_s($r['nom_boutique'] ?? $r['name'] ?? '');
            return [
                'id' => $id !== '' ? $id : md5(json_encode($r)),
                'boutique_id' => $id,
                'title' => $name ?: 'Boutique suivie',
                'subtitle' => trim(implode(' Ã‚Â· ', array_filter([gp_s($r['ville'] ?? $r['city'] ?? ''), gp_s($r['pays'] ?? $r['country'] ?? '')]))),
                'status' => !array_key_exists('actif', $r) || (int)$r['actif'] === 1 ? 'Active' : 'Inactive',
                'image' => gp_shop_logo_url($pdo, $name, $base),
                'rating' => (float)($r['avg_rating'] ?? $r['rating'] ?? $r['note'] ?? 0),
                'category' => gp_s($r['type_boutique'] ?? $r['categorie'] ?? $r['category'] ?? 'Boutique'),
                'city' => gp_s($r['ville'] ?? $r['city'] ?? ''),
                'products' => (int)($r['products_count'] ?? $r['nombre_produits'] ?? 0),
                'icon' => 'storefront-outline',
            ];
        }, $rows);
    } catch (Throwable $e) {
        return [];
    }
}

function gp_profile_coupons_collection(PDO $pdo): array {
    if (!gp_table_exists($pdo, 'tbl_coupons')) return [];
    try {
        $where = [];
        if (gp_column_exists($pdo, 'tbl_coupons', 'is_active')) $where[] = 'is_active = 1';
        if (gp_column_exists($pdo, 'tbl_coupons', 'status')) $where[] = "LOWER(COALESCE(status, 'active')) IN ('active','enabled','actif')";
        $date = gp_column_exists($pdo, 'tbl_coupons', 'end_date') ? ' AND (end_date IS NULL OR end_date >= CURDATE())' : '';
        $sql = 'SELECT * FROM tbl_coupons';
        if ($where) $sql .= ' WHERE (' . implode(' OR ', $where) . ')' . $date;
        $sql .= gp_column_exists($pdo, 'tbl_coupons', 'id') ? ' ORDER BY id DESC LIMIT 20' : ' LIMIT 20';
        $st = $pdo->query($sql);
        $rows = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        return array_map(function ($r) {
            $code = gp_s($r['code'] ?? $r['coupon_code'] ?? $r['coupon'] ?? '');
            return [
                'id' => gp_s($r['id'] ?? $code) ?: md5(json_encode($r)),
                'title' => $code !== '' ? $code : 'Coupon NOURU',
                'subtitle' => gp_s($r['description'] ?? $r['public_description'] ?? ''),
                'amount' => (float)($r['value'] ?? $r['discount_value'] ?? $r['amount'] ?? 0),
                'status' => gp_s($r['status'] ?? (!empty($r['is_active']) ? 'Actif' : 'Disponible')) ?: 'Disponible',
                'date' => gp_s($r['end_date'] ?? $r['date_fin'] ?? ''),
                'icon' => 'ticket-outline',
            ];
        }, $rows);
    } catch (Throwable $e) {
        return [];
    }
}

function gp_trust_payload(int $orders, int $reviews, bool $emailVerified, bool $phoneVerified, bool $biometricEnabled, string $kycStatus, bool $isVendor = false, array $vendorStats = []): array {
    $score = min(100, 15 + ($emailVerified ? 20 : 0) + ($phoneVerified ? 18 : 0) + ($biometricEnabled ? 10 : 0));
    $score += min(20, $orders * 2);
    $score += min(10, $reviews * 2);
    if (in_array(strtolower($kycStatus), ['verified', 'verifie', 'vÃƒÂ©rifiÃƒÂ©', 'approved', 'valid'], true)) $score += 17;
    if ($isVendor) {
        $rating = (float)($vendorStats['avg_rating'] ?? 0);
        $completed = (int)($vendorStats['orders_completed_today'] ?? 0);
        $score += min(10, (int)round($rating * 2));
        $score += min(10, $completed);
    }
    $score = max(0, min(100, $score));
    $badge = $score >= 85 ? 'Or' : ($score >= 65 ? 'Argent' : ($score >= 40 ? 'Bronze' : 'Nouveau'));
    if (in_array(strtolower($kycStatus), ['verified', 'verifie', 'vÃƒÂ©rifiÃƒÂ©', 'approved', 'valid'], true) && $emailVerified && $phoneVerified) $badge = 'Verifie';
    return [
        'badge' => $badge,
        'score' => $score,
        'label' => $badge === 'Verifie' ? 'Compte vÃƒÂ©rifiÃƒÂ© NOURU' : 'Badge de confiance ' . $badge,
        'color' => $badge === 'Verifie' ? '#22C55E' : ($badge === 'Or' ? '#FACC15' : ($badge === 'Argent' ? '#CBD5E1' : '#D97706')),
    ];
}

function gp_profile_reminders(array $user, array $stats, array $prefs): array {
    $items = [];
    if (gp_s($user['photo'] ?? '') === '') {
        $items[] = ['id' => 'photo', 'icon' => 'camera-outline', 'title' => 'Ajoutez une photo de profil pour renforcer votre crÃƒÂ©dibilitÃƒÂ©.', 'action' => 'Ajouter une photo'];
    }
    if (empty($user['phone_verified'])) {
        $items[] = ['id' => 'phone', 'icon' => 'call-outline', 'title' => 'VÃƒÂ©rifiez votre numÃƒÂ©ro de tÃƒÂ©lÃƒÂ©phone pour sÃƒÂ©curiser votre compte.', 'action' => 'VÃƒÂ©rifier maintenant'];
    }
    if (gp_s($user['address'] ?? '') === '' || gp_s($user['city'] ?? '') === '') {
        $items[] = ['id' => 'delivery', 'icon' => 'location-outline', 'title' => 'ComplÃƒÂ©tez votre adresse de livraison pour faciliter vos commandes.', 'action' => 'ComplÃƒÂ©ter'];
    }
    if (gp_s($user['billing_city'] ?? '') === '' && gp_s($user['billing_country'] ?? '') === '') {
        $items[] = ['id' => 'billing', 'icon' => 'receipt-outline', 'title' => 'Ajoutez vos informations de facturation pour accÃƒÂ©lÃƒÂ©rer vos achats.', 'action' => 'Ajouter'];
    }
    if (empty($prefs['biometric_preference'])) {
        $items[] = ['id' => 'biometric', 'icon' => 'finger-print-outline', 'title' => 'Activez la biomÃƒÂ©trie pour une connexion plus rapide.', 'action' => 'Activer'];
    }
    return $items;
}

function gp_location_options(PDO $pdo): array {
    $countries = [];
    $countryMap = [];
    if (gp_table_exists($pdo, 'tbl_country')) {
        try {
            $rows = $pdo->query('SELECT country_id, country_name FROM tbl_country ORDER BY country_name ASC');
            foreach (($rows ? $rows->fetchAll(PDO::FETCH_ASSOC) : []) as $row) {
                $id = (int)($row['country_id'] ?? 0);
                $name = gp_s($row['country_name'] ?? '');
                if ($name === '') continue;
                $countries[$name] = ['value' => $name, 'label' => $name];
                if ($id > 0) $countryMap[(string)$id] = $name;
            }
        } catch (Throwable $e) {
        }
    }

    $cities = [];
    $communes = [];
    if (gp_table_exists($pdo, 'tbl_customer')) {
        try {
            $cityRows = $pdo->query(
                "SELECT DISTINCT
                    COALESCE(NULLIF(delivery_country, ''), NULLIF(cust_country, ''), '') AS country_ref,
                    COALESCE(NULLIF(delivery_city, ''), NULLIF(cust_city, ''), '') AS city_name
                 FROM tbl_customer
                 HAVING city_name <> ''
                 ORDER BY city_name ASC
                 LIMIT 1000"
            );
            foreach (($cityRows ? $cityRows->fetchAll(PDO::FETCH_ASSOC) : []) as $row) {
                $city = gp_s($row['city_name'] ?? '');
                if ($city === '') continue;
                $countryRef = gp_s($row['country_ref'] ?? '');
                $country = ctype_digit($countryRef) ? ($countryMap[$countryRef] ?? '') : $countryRef;
                if ($country !== '') $countries[$country] = ['value' => $country, 'label' => $country];
                $cities[strtolower($country . '|' . $city)] = [
                    'value' => $city,
                    'label' => $city,
                    'country' => $country,
                ];
            }

            $communeRows = $pdo->query(
                "SELECT DISTINCT
                    COALESCE(NULLIF(delivery_city, ''), NULLIF(cust_city, ''), '') AS city_name,
                    NULLIF(delivery_commune, '') AS commune_name
                 FROM tbl_customer
                 HAVING city_name <> '' AND commune_name IS NOT NULL
                 ORDER BY commune_name ASC
                 LIMIT 1500"
            );
            foreach (($communeRows ? $communeRows->fetchAll(PDO::FETCH_ASSOC) : []) as $row) {
                $city = gp_s($row['city_name'] ?? '');
                $commune = gp_s($row['commune_name'] ?? '');
                if ($city === '' || $commune === '') continue;
                $communes[strtolower($city . '|' . $commune)] = [
                    'value' => $commune,
                    'label' => $commune,
                    'city' => $city,
                ];
            }
        } catch (Throwable $e) {
        }
    }

    ksort($countries);
    ksort($cities);
    ksort($communes);

    return [
        'countries' => array_values($countries),
        'cities' => array_values($cities),
        'communes' => array_values($communes),
    ];
}

$custId = (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0);
if ($custId <= 0) gp_json(['success' => false, 'error' => 'Utilisateur non connecte'], 401);

try {
    $optional = [
        'cust_firstname' => gp_column_exists($pdo, 'tbl_customer', 'cust_firstname'),
        'cust_lastname' => gp_column_exists($pdo, 'tbl_customer', 'cust_lastname'),
        'cust_b_name' => gp_column_exists($pdo, 'tbl_customer', 'cust_b_name'),
        'photo_profil' => gp_column_exists($pdo, 'tbl_customer', 'photo_profil'),
        'email_verified' => gp_column_exists($pdo, 'tbl_customer', 'email_verified'),
        'phone_verified' => gp_column_exists($pdo, 'tbl_customer', 'phone_verified'),
        'auth_methods' => gp_column_exists($pdo, 'tbl_customer', 'auth_methods'),
        'last_login_at' => gp_column_exists($pdo, 'tbl_customer', 'last_login_at'),
        'push_enabled' => gp_column_exists($pdo, 'tbl_customer', 'push_enabled'),
        'low_data_mode' => gp_column_exists($pdo, 'tbl_customer', 'low_data_mode'),
        'biometric_preference' => gp_column_exists($pdo, 'tbl_customer', 'biometric_preference'),
        'buyer_mode' => gp_column_exists($pdo, 'tbl_customer', 'buyer_mode'),
        'preferred_currency' => gp_column_exists($pdo, 'tbl_customer', 'preferred_currency'),
        'preferred_language' => gp_column_exists($pdo, 'tbl_customer', 'preferred_language'),
        'privacy_mode' => gp_column_exists($pdo, 'tbl_customer', 'privacy_mode'),
        'account_status' => gp_column_exists($pdo, 'tbl_customer', 'account_status'),
        'kyc_status' => gp_column_exists($pdo, 'tbl_customer', 'kyc_status'),
        'identity_document_status' => gp_column_exists($pdo, 'tbl_customer', 'identity_document_status'),
        'date_of_birth' => gp_column_exists($pdo, 'tbl_customer', 'date_of_birth'),
        'delivery_country' => gp_column_exists($pdo, 'tbl_customer', 'delivery_country'),
        'delivery_city' => gp_column_exists($pdo, 'tbl_customer', 'delivery_city'),
        'delivery_commune' => gp_column_exists($pdo, 'tbl_customer', 'delivery_commune'),
        'delivery_quartier' => gp_column_exists($pdo, 'tbl_customer', 'delivery_quartier'),
        'delivery_avenue' => gp_column_exists($pdo, 'tbl_customer', 'delivery_avenue'),
        'delivery_number' => gp_column_exists($pdo, 'tbl_customer', 'delivery_number'),
        'billing_country' => gp_column_exists($pdo, 'tbl_customer', 'billing_country'),
        'billing_city' => gp_column_exists($pdo, 'tbl_customer', 'billing_city'),
        'billing_commune' => gp_column_exists($pdo, 'tbl_customer', 'billing_commune'),
        'billing_quartier' => gp_column_exists($pdo, 'tbl_customer', 'billing_quartier'),
        'billing_avenue' => gp_column_exists($pdo, 'tbl_customer', 'billing_avenue'),
        'billing_number' => gp_column_exists($pdo, 'tbl_customer', 'billing_number'),
    ];
    $select = [
        'cust_id', 'cust_name', 'cust_email',
        'cust_phone', 'cust_address', 'cust_city',
        'cust_country', 'cust_status', 'type_user', 'cust_datetime'
    ];
    foreach ($optional as $col => $exists) if ($exists) $select[] = $col;

    $stmt = $pdo->prepare('SELECT ' . implode(', ', array_map(fn($c) => "`$c`", $select)) . ' FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $stmt->execute([$custId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) gp_json(['success' => false, 'error' => 'Profil introuvable'], 404);

    $firstname = gp_s($row['cust_firstname'] ?? '');
    $lastname = gp_s($row['cust_lastname'] ?? '');
    $baseName = gp_s($row['cust_name'] ?? '');
    $displayName = gp_s($row['cust_b_name'] ?? '') ?: $baseName;
    $fullName = trim($firstname . ' ' . $lastname);
    if ($fullName === '') $fullName = $displayName ?: $baseName;
    $base = gp_web_base();

    $orders = gp_table_exists($pdo, 'tbl_payment')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_payment WHERE customer_id = ?', [$custId])
        : 0;
    $totalSpent = gp_table_exists($pdo, 'tbl_payment')
        ? gp_money($pdo, 'SELECT COALESCE(SUM(paid_amount), 0) FROM tbl_payment WHERE customer_id = ?', [$custId])
        : 0.0;
    $pendingPayment = gp_table_exists($pdo, 'tbl_payment')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_payment WHERE customer_id = ? AND LOWER(COALESCE(payment_status, '')) IN ('pending','en attente','unpaid','a payer','ÃƒÂ  payer')", [$custId])
        : 0;
    $pendingDelivery = gp_table_exists($pdo, 'tbl_payment')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_payment WHERE customer_id = ? AND LOWER(COALESCE(shipping_status, '')) NOT IN ('completed','complete','livre','livrÃƒÂ©','delivered')", [$custId])
        : 0;
    $favorites = gp_table_exists($pdo, 'favories')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM favories WHERE id_client = ?', [$custId])
        : 0;
    $recentViews = 0;
    if (gp_table_exists($pdo, 'tbl_analytics_events')) {
        if (gp_column_exists($pdo, 'tbl_analytics_events', 'customer_id')) {
            $recentViews = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE customer_id = ? AND event_type IN ('product_view','view_product')", [$custId]);
        } elseif (gp_column_exists($pdo, 'tbl_analytics_events', 'cust_id')) {
            $recentViews = gp_count($pdo, "SELECT COUNT(*) FROM tbl_analytics_events WHERE cust_id = ? AND event_type IN ('product_view','view_product')", [$custId]);
        }
    }
    $refunds = gp_table_exists($pdo, 'tbl_refunds') && gp_column_exists($pdo, 'tbl_refunds', 'cust_id')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_refunds WHERE cust_id = ?', [$custId])
        : 0;
    $couponsAvailable = gp_table_exists($pdo, 'tbl_coupons')
        ? gp_count($pdo, "SELECT COUNT(*) FROM tbl_coupons WHERE (is_active = 1 OR status IN ('active','enabled','actif')) AND (end_date IS NULL OR end_date >= CURDATE())")
        : 0;
    $paymentMethods = gp_table_exists($pdo, 'tbl_user_payment_methods') && gp_column_exists($pdo, 'tbl_user_payment_methods', 'cust_id')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_user_payment_methods WHERE cust_id = ?', [$custId])
        : 0;
    $followedBoutiques = gp_table_exists($pdo, 'follow')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM follow WHERE id_follower = ?', [$custId])
        : 0;
    $reviews = gp_table_exists($pdo, 'tbl_rating')
        ? gp_count($pdo, 'SELECT COUNT(*) FROM tbl_rating WHERE cust_id = ?', [$custId])
        : 0;

    $profileCompletion = 0;
    foreach ([$fullName, gp_s($row['cust_email'] ?? ''), gp_s($row['cust_phone'] ?? ''), gp_s($row['cust_address'] ?? ''), gp_s($row['cust_city'] ?? '')] as $v) {
        if ($v !== '') $profileCompletion += 20;
    }
    $vipPoints = min(1500, (int)round($totalSpent / 1000) * 10 + ($orders * 20) + ($reviews * 15));

    $methods = gp_auth_methods($pdo, $custId, $row);
    $emailVerified = (int)($row['email_verified'] ?? (int)($row['cust_status'] ?? 0)) === 1;
    $phoneVerified = (int)($row['phone_verified'] ?? 0) === 1;
    $biometricEnabled = (int)($row['biometric_preference'] ?? 0) === 1;
    $kycStatus = gp_s($row['kyc_status'] ?? '');
    $user = [
        'id' => $custId,
        'firstname' => $firstname,
        'lastname' => $lastname,
        'email' => gp_s($row['cust_email'] ?? ''),
        'display_name' => $displayName,
        'full_name' => $fullName,
        'photo' => gp_absolute_media_url($row['photo_profil'] ?? null, $base, '/assets/uploads/profil'),
        'phone' => gp_s($row['cust_phone'] ?? '') ?: gp_s($_SESSION['customer']['phone'] ?? $_SESSION['customer']['cust_phone'] ?? ''),
        'date_of_birth' => gp_s($row['date_of_birth'] ?? ''),
        'address' => gp_s($row['cust_address'] ?? ''),
        'city' => gp_s($row['cust_city'] ?? ''),
        'country' => gp_s($row['cust_country'] ?? ''),
        'delivery_country' => gp_s($row['delivery_country'] ?? $row['cust_country'] ?? ''),
        'delivery_city' => gp_s($row['delivery_city'] ?? $row['cust_city'] ?? ''),
        'delivery_commune' => gp_s($row['delivery_commune'] ?? ''),
        'delivery_quartier' => gp_s($row['delivery_quartier'] ?? ''),
        'delivery_avenue' => gp_s($row['delivery_avenue'] ?? ''),
        'delivery_number' => gp_s($row['delivery_number'] ?? ''),
        'billing_country' => gp_s($row['billing_country'] ?? ''),
        'billing_city' => gp_s($row['billing_city'] ?? ''),
        'billing_commune' => gp_s($row['billing_commune'] ?? ''),
        'billing_quartier' => gp_s($row['billing_quartier'] ?? ''),
        'billing_avenue' => gp_s($row['billing_avenue'] ?? ''),
        'billing_number' => gp_s($row['billing_number'] ?? ''),
        'type_user' => strtolower(gp_s($row['type_user'] ?? 'client')) ?: 'client',
        'email_verified' => $emailVerified,
        'phone_verified' => $phoneVerified,
        'auth_methods' => $methods,
        'last_login_at' => gp_s($row['last_login_at'] ?? ''),
        'created_at' => gp_s($row['cust_datetime'] ?? ''),
        'account_status' => gp_s($row['account_status'] ?? ((int)($row['cust_status'] ?? 0) === 1 ? 'active' : 'pending')),
        'verification_level' => ($emailVerified && $phoneVerified && $kycStatus !== '') ? 'avance' : ($emailVerified ? 'standard' : 'basique'),
        'kyc_status' => $kycStatus ?: 'pending',
        'identity_document_status' => gp_s($row['identity_document_status'] ?? 'missing') ?: 'missing',
        'profile_completion' => $profileCompletion,
        'buyer_mode' => (int)($row['buyer_mode'] ?? 0) === 1,
    ];

    $vendorPayload = strtolower($user['type_user']) === 'fournisseur' ? gp_vendor_payload($pdo, $custId) : null;
    if ($vendorPayload && isset($vendorPayload['boutique'])) {
        $user['boutique_id'] = (int)($vendorPayload['boutique']['id'] ?? 0);
        $user['nom_boutique'] = gp_s($vendorPayload['boutique']['nom_boutique'] ?? '');
        $user['type_boutique_id'] = (int)($vendorPayload['boutique']['type_boutique_id'] ?? 0);
    }

    $preferences = [
        'push_enabled' => (int)($row['push_enabled'] ?? 1) === 1,
        'low_data_mode' => (int)($row['low_data_mode'] ?? 1) === 1,
        'biometric_preference' => $biometricEnabled,
        'language' => gp_s($row['preferred_language'] ?? 'fr') ?: 'fr',
        'currency' => gp_s($row['preferred_currency'] ?? 'FC') ?: 'FC',
        'privacy_mode' => gp_s($row['privacy_mode'] ?? 'standard') ?: 'standard',
    ];
    $locationOptions = gp_location_options($pdo);
    $trust = gp_trust_payload($orders, $reviews, $emailVerified, $phoneVerified, $biometricEnabled, $kycStatus);
    $payload = [
        'success' => true,
        'user' => $user,
        'stats' => [
            'orders' => $orders,
            'in_progress_orders' => $pendingPayment + $pendingDelivery,
            'pending_payment' => $pendingPayment,
            'pending_delivery' => $pendingDelivery,
            'favorites' => $favorites,
            'followed_boutiques' => $followedBoutiques,
            'reviews' => $reviews,
            'recent_views' => $recentViews,
            'refunds' => $refunds,
            'coupons_available' => $couponsAvailable,
            'payment_methods' => $paymentMethods,
            'total_spent' => $totalSpent,
            'vip_points' => $vipPoints,
            'vip_target' => 1500,
            'loyalty_level' => $vipPoints >= 1200 ? 'Or' : ($vipPoints >= 600 ? 'Argent' : 'Bronze'),
            'profile_completion' => $profileCompletion,
        ],
        'addresses' => [[
            'id' => 'delivery',
            'label' => 'Adresse de livraison',
            'name' => $fullName,
            'phone' => $user['phone'],
            'address' => $user['address'],
            'city' => $user['delivery_city'] ?: $user['city'],
            'country' => $user['delivery_country'] ?: $user['country'],
            'commune' => $user['delivery_commune'],
            'quartier' => $user['delivery_quartier'],
            'avenue' => $user['delivery_avenue'],
            'number' => $user['delivery_number'],
            'is_default' => true,
        ], [
            'id' => 'billing',
            'label' => 'Adresse de facturation',
            'name' => $fullName,
            'phone' => $user['phone'],
            'address' => trim(implode(' ', array_filter([$user['billing_avenue'], $user['billing_number']]))),
            'city' => $user['billing_city'],
            'country' => $user['billing_country'],
            'commune' => $user['billing_commune'],
            'quartier' => $user['billing_quartier'],
            'avenue' => $user['billing_avenue'],
            'number' => $user['billing_number'],
            'is_default' => false,
        ]],
        'security' => [
            'session_id' => session_id(),
            'auth_methods' => $methods,
            'email_verified' => $user['email_verified'],
            'phone_verified' => $user['phone_verified'],
            'biometric_enabled' => $biometricEnabled,
            'two_factor_enabled' => $phoneVerified || $emailVerified,
            'security_alerts' => [],
            'last_login_at' => $user['last_login_at'],
            'recent_logins' => gp_recent_logins($pdo, $custId),
            'devices' => gp_connected_devices($pdo, $custId),
        ],
        'preferences' => $preferences,
        'trust' => $trust,
        'identity' => [
            'email_verified' => $emailVerified,
            'phone_verified' => $phoneVerified,
            'kyc_status' => $user['kyc_status'],
            'identity_document_status' => $user['identity_document_status'],
            'biometric_enabled' => $biometricEnabled,
            'trust_badge' => $trust['badge'],
            'trust_score' => $trust['score'],
        ],
        'reminders' => gp_profile_reminders($user, ['orders' => $orders], $preferences),
        'activity' => [
            'recently_viewed' => $recentViews,
            'purchase_history' => $orders,
            'refund_history' => $refunds,
            'saved_addresses' => 2,
            'payment_methods' => $paymentMethods,
        ],
        'collections' => [
            'orders' => gp_profile_orders_collection($pdo, $custId, false),
            'in_progress' => gp_profile_orders_collection($pdo, $custId, true),
            'favorites' => gp_profile_favorites_collection($pdo, $custId, $base),
            'followed_boutiques' => gp_profile_followed_boutiques_collection($pdo, $custId, $base),
            'coupons' => gp_profile_coupons_collection($pdo),
        ],
        'location_options' => $locationOptions,
        'tracking_orders' => gp_profile_tracking_orders($pdo, $custId, $base),
        'loyalty_shops' => gp_profile_loyalty_shops($pdo, $custId, $base),
        'activity_feed' => gp_profile_activity_feed($pdo, $custId),
        'generated_at' => date('c'),
    ];
    // Alias lus par l'écran profil mobile
    $payload['user']['name'] = $fullName !== '' ? $fullName : $displayName;
    $payload['user']['avatar'] = $user['photo'] ?? '';
    $payload['user']['birthday'] = $user['date_of_birth'] ?? '';
    $payload['stats']['loyalty_points_total'] = array_sum(array_map(static fn($s) => (int)$s['points'], $payload['loyalty_shops']));

    if ($vendorPayload) {
        $payload['boutique'] = $vendorPayload['boutique'];
        $payload['vendor_stats'] = $vendorPayload['vendor_stats'];
        $payload['vendor_trust'] = gp_trust_payload($orders, $reviews, $emailVerified, $phoneVerified, $biometricEnabled, (string)($vendorPayload['boutique']['kyc_status'] ?? $kycStatus), true, $vendorPayload['vendor_stats']);
    }

    gp_json($payload);
} catch (Throwable $e) {
    error_log('ajax_get_profile error: ' . $e->getMessage());
    gp_json(gp_fallback_profile_payload($custId, 'profile_sync_recoverable'));
}
