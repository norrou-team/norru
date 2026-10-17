<?php
declare(strict_types=1);

/**
 * NOURU AI Assistant - OpenAI backed PHP proxy.
 *
 * The mobile app never talks to OpenAI directly. This endpoint owns:
 * - OpenAI API key loading from server environment only.
 * - Conversation memory persisted in MySQL when possible.
 * - Internal NOURU tools backed by MySQL.
 * - A response shape compatible with src/api/aiAssistant.ts.
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ai_assistant', 45, 60);
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_assistant_brain.php';

const NOURU_AI_VERSION = 'nouru-ia-2026-10';

function ai_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ai_input(): array
{
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return is_array($json) ? $json : [];
}

function ai_s($value): string
{
    return trim((string)($value ?? ''));
}

function ai_i($value): int
{
    return (int)($value ?? 0);
}

function ai_f($value): float
{
    return (float)str_replace(',', '.', (string)($value ?? 0));
}

function ai_table_exists(PDO $pdo, string $table): bool
{
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    try {
        $st = $pdo->prepare("SHOW TABLES LIKE ?");
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function ai_column_exists(PDO $pdo, string $table, string $column): bool
{
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function ai_schema_ready(PDO $pdo): bool
{
    return ai_table_exists($pdo, 'nouru_ai_conversations')
        && ai_table_exists($pdo, 'nouru_ai_messages');
}

function ai_require_schema(PDO $pdo): void
{
    if (ai_schema_ready($pdo)) return;
    ai_json([
        'status' => 'error',
        'error' => 'missing_ai_schema',
        'answer' => 'Migration IA requise avant utilisation de l assistant.',
        'migration' => 'php scripts/migrate-runtime-schema-remediation.php',
    ], 503);
}

function ai_session_key(): string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? '');
    $sid = is_string($sid) ? trim($sid) : '';
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid)) return $sid;
    if (session_status() === PHP_SESSION_NONE) session_start();
    return session_id() ?: hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'local') . '|' . (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
}

function ai_customer_id(): int
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0) : 0;
}

function ai_conversation_id(PDO $pdo, string $sessionKey, int $custId, string $title): int
{
    if (!ai_table_exists($pdo, 'nouru_ai_conversations')) return 0;
    $st = $pdo->prepare('SELECT id FROM nouru_ai_conversations WHERE session_key = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$sessionKey]);
    $id = (int)($st->fetchColumn() ?: 0);
    if ($id > 0) return $id;
    $ins = $pdo->prepare('INSERT INTO nouru_ai_conversations (session_key, cust_id, title) VALUES (?, ?, ?)');
    $ins->execute([$sessionKey, $custId > 0 ? $custId : null, mb_substr($title, 0, 180)]);
    return (int)$pdo->lastInsertId();
}

function ai_save_message(PDO $pdo, int $conversationId, string $role, string $content, ?string $tool = null, array $metadata = []): void
{
    if ($conversationId <= 0 || !ai_table_exists($pdo, 'nouru_ai_messages')) return;
    $st = $pdo->prepare('INSERT INTO nouru_ai_messages (conversation_id, role, content, tool_name, metadata) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$conversationId, $role, $content, $tool, $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]);
}

function ai_web_base(): string
{
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/nouru_/app/api_php/');
    $path = $pos !== false ? rtrim(substr($script, 0, $pos), '/') : '';
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $path;
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    return ($https !== '' && $https !== 'off' ? 'https' : 'http') . '://' . $host . $path;
}

function ai_product_image(string $photo, string $shop = ''): string
{
    $photo = trim(str_replace('\\', '/', $photo));
    if ($photo === '') return '';
    if (preg_match('#^https?://#i', $photo)) return $photo;
    $base = ai_web_base();
    $clean = ltrim(str_replace(['../', '..\\'], '', $photo), '/');
    if (str_starts_with($clean, 'nouru_/app/src/uploads/') || str_starts_with($clean, 'boutique/admin_fin/assets/uploads/')) {
        return $base . '/' . str_replace(' ', '%20', $clean);
    }
    if ($shop !== '' && strpos($clean, '/') === false) {
        return $base . '/boutique/admin_fin/assets/uploads/product_photos/' . rawurlencode($shop) . '/' . rawurlencode($clean);
    }
    return $base . '/boutique/admin_fin/assets/uploads/' . str_replace(' ', '%20', $clean);
}

function ai_products(PDO $pdo, string $query = '', int $limit = 8, array $filters = []): array
{
    $limit = max(1, min(24, $limit));
    $where = ['p.p_is_active = 1', 'NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)'];
    $params = [];
    if (!empty($filters['product_id'])) {
        $where[] = 'p.p_id = ?';
        $params[] = ai_i($filters['product_id']);
    }
    if ($query !== '') {
        $where[] = '(p.p_name LIKE ? OR p.p_short_description LIKE ? OR p.p_description LIKE ? OR p.nom_boutique LIKE ? OR p.sku LIKE ?)';
        $like = '%' . $query . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (array_key_exists('max_price', $filters) && $filters['max_price'] !== null && $filters['max_price'] !== '') {
        $where[] = 'p.p_current_price <= ?';
        $params[] = ai_f($filters['max_price']);
    }
    if (array_key_exists('min_price', $filters) && $filters['min_price'] !== null && $filters['min_price'] !== '') {
        $where[] = 'p.p_current_price >= ?';
        $params[] = ai_f($filters['min_price']);
    }
    if (!empty($filters['boutique_id']) && ai_table_exists($pdo, 'tbl_boutiques')) {
        $where[] = 'b.id = ?';
        $params[] = ai_i($filters['boutique_id']);
    }

    $currency = ai_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'";
    $rating = ai_column_exists($pdo, 'tbl_product', 'p_rating_avg') ? 'COALESCE(p.p_rating_avg,0)' : '0';
    $reviews = ai_column_exists($pdo, 'tbl_product', 'p_rating_count') ? 'COALESCE(p.p_rating_count,0)' : '0';
    $sold = ai_column_exists($pdo, 'tbl_product', 'p_qty_sold') ? 'COALESCE(p.p_qty_sold,0)' : '0';
    $views = ai_column_exists($pdo, 'tbl_product', 'p_total_view') ? 'COALESCE(p.p_total_view,0)' : '0';

    $sql = "SELECT p.p_id, p.p_name, p.p_current_price, p.p_old_price, p.p_qty, p.p_featured_photo,
                   p.nom_boutique, p.sku, p.p_short_description, p.tcat_id, p.mcat_id, p.ecat_id,
                   $currency AS product_currency, $rating AS rating, $reviews AS reviews,
                   $sold AS sold, $views AS views,
                   b.id AS boutique_id, b.nom_boutique AS boutique_name
            FROM tbl_product p
            LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
            WHERE " . implode(' AND ', $where) . "
            ORDER BY " . ($query !== '' ? '(CASE WHEN p.p_name LIKE ? THEN 0 ELSE 1 END),' : '') . " views DESC, p.p_id DESC
            LIMIT " . $limit;
    if ($query !== '') $params[] = '%' . $query . '%';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    return array_map(static function (array $r): array {
        $shop = ai_s($r['nom_boutique'] ?? $r['boutique_name'] ?? '');
        return [
            'product_id' => (int)$r['p_id'],
            'name' => ai_s($r['p_name']),
            'price' => (float)($r['p_current_price'] ?? 0),
            'old_price' => isset($r['p_old_price']) ? (float)$r['p_old_price'] : null,
            'stock' => (int)($r['p_qty'] ?? 0),
            'featured_photo' => ai_s($r['p_featured_photo'] ?? ''),
            'image_url' => ai_product_image(ai_s($r['p_featured_photo'] ?? ''), $shop),
            'boutique_id' => (int)($r['boutique_id'] ?? 0),
            'boutique' => $shop,
            'sku' => ai_s($r['sku'] ?? ''),
            'category' => '',
            'product_type' => '',
            'style' => '',
            'brand' => '',
            'gender' => '',
            'quality_score' => 0,
            'rating' => (float)($r['rating'] ?? 0),
            'reviews' => (int)($r['reviews'] ?? 0),
            'sold' => (int)($r['sold'] ?? 0),
            'relevance' => (int)($r['views'] ?? 0),
            'short_desc' => ai_s($r['p_short_description'] ?? ''),
            'currency' => ai_s($r['product_currency'] ?? 'CDF') ?: 'CDF',
        ];
    }, $rows);
}

function ai_product_details(PDO $pdo, int $productId): array
{
    $items = ai_products($pdo, '', 1, ['product_id' => $productId]);
    return $items ? ['found' => true, 'product' => $items[0]] : ['found' => false];
}

function ai_stores(PDO $pdo, string $query = '', int $limit = 8): array
{
    if (!ai_table_exists($pdo, 'tbl_boutiques')) return [];
    $where = ['1=1'];
    $params = [];
    if ($query !== '') {
        $where[] = '(b.nom_boutique LIKE ? OR b.description LIKE ? OR c.cust_name LIKE ?)';
        $like = '%' . $query . '%';
        array_push($params, $like, $like, $like);
    }
    $active = ai_column_exists($pdo, 'tbl_boutiques', 'actif') ? 'b.actif' : '1';
    $sql = "SELECT b.id, b.nom_boutique, b.description, b.id_proprietaire, $active AS active,
                   c.cust_name, c.photo_profil,
                   (SELECT COUNT(*) FROM tbl_product p WHERE p.nom_boutique = b.nom_boutique AND p.p_is_active = 1) AS product_count
            FROM tbl_boutiques b
            LEFT JOIN tbl_customer c ON c.cust_id = b.id_proprietaire
            WHERE " . implode(' AND ', $where) . "
            ORDER BY active DESC, product_count DESC, b.id DESC
            LIMIT " . max(1, min(20, $limit));
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function ai_order_status(PDO $pdo, string $orderRef, int $custId): array
{
    foreach (['tbl_orders', 'tbl_order'] as $table) {
        if (!ai_table_exists($pdo, $table)) continue;
        $cols = [];
        foreach (['id','order_id','order_ref','payment_id','cust_id','customer_id','status','order_status','payment_status','created_at','total_amount','amount'] as $col) {
            if (ai_column_exists($pdo, $table, $col)) $cols[] = "`$col`";
        }
        if (!$cols) continue;
        $where = [];
        $params = [];
        foreach (['order_ref','payment_id','order_id','id'] as $col) {
            if (ai_column_exists($pdo, $table, $col)) {
                $where[] = "`$col` = ?";
                $params[] = $orderRef;
            }
        }
        if (!$where) continue;
        $sql = 'SELECT ' . implode(',', $cols) . " FROM `$table` WHERE (" . implode(' OR ', $where) . ')';
        if ($custId > 0) {
            if (ai_column_exists($pdo, $table, 'cust_id')) {
                $sql .= ' AND cust_id = ?';
                $params[] = $custId;
            } elseif (ai_column_exists($pdo, $table, 'customer_id')) {
                $sql .= ' AND customer_id = ?';
                $params[] = $custId;
            }
        }
        $sql .= ' ORDER BY 1 DESC LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) return ['found' => true, 'order' => $row];
    }
    return ['found' => false, 'message' => 'Commande introuvable ou non associee a votre session.'];
}

function ai_apply_coupon(PDO $pdo, string $code, float $subtotal, int $custId): array
{
    $code = strtoupper(trim($code));
    if ($code === '') return ['valid' => false, 'message' => 'Code coupon manquant.'];
    foreach (['tbl_coupon', 'tbl_coupons', 'nouru_coupons'] as $table) {
        if (!ai_table_exists($pdo, $table)) continue;
        $codeCol = ai_column_exists($pdo, $table, 'coupon_code') ? 'coupon_code' : (ai_column_exists($pdo, $table, 'code') ? 'code' : '');
        if ($codeCol === '') continue;
        $st = $pdo->prepare("SELECT * FROM `$table` WHERE UPPER(`$codeCol`) = ? LIMIT 1");
        $st->execute([$code]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) continue;
        $type = strtolower(ai_s($row['discount_type'] ?? $row['type_reduction'] ?? $row['type'] ?? 'percent'));
        $value = ai_f($row['discount_value'] ?? $row['valeur'] ?? $row['amount'] ?? 0);
        $discount = str_contains($type, 'percent') || str_contains($type, 'pourcentage') ? ($subtotal * $value / 100) : $value;
        return ['valid' => true, 'code' => $code, 'discount' => round(max(0, min($subtotal, $discount)), 2), 'coupon' => $row];
    }
    return ['valid' => false, 'message' => 'Coupon introuvable ou non applicable.'];
}

function ai_tool(PDO $pdo, string $name, array $args, int $custId): array
{
    switch ($name) {
        // Vrai moteur de recherche (index, synonymes, fautes, budget converti en USD, couleur, genre, visibilité).
        case 'searchProducts':
            $slots = nab_slots(ai_s($args['query'] ?? '') . ' ' . ai_s($args['color'] ?? '') . ' ' . ai_s($args['gender'] ?? ''));
            if (isset($args['max_price']) && $args['max_price'] !== '' && $args['max_price'] !== null) $slots['budget'] = ['min' => isset($args['min_price']) ? ai_f($args['min_price']) : null, 'max' => ai_f($args['max_price']), 'currency' => strtoupper(ai_s($args['currency'] ?? 'USD')) ?: 'USD'];
            $slots['cheap'] = !empty($args['cheapest_first']);
            $found = nab_search($pdo, ai_s($args['query'] ?? ''), max(1, min(10, ai_i($args['limit'] ?? 6) ?: 6)), $slots, $custId);
            return ['count' => count($found), 'products' => $found, 'note' => $found ? 'Prix dans la devise de la boutique ; usd = équivalent en dollars.' : 'Aucun produit visible ne correspond.'];
        case 'getPlatformInfo':
            $facts = nab_platform_facts(ai_s($args['topic'] ?? ''));
            return $facts !== '' ? ['topic' => ai_s($args['topic'] ?? ''), 'facts' => $facts] : ['error' => 'unknown_topic', 'topics' => ['payment', 'delivery', 'return', 'sell', 'coupon', 'points', 'account', 'trust']];
        case 'getMyOrders':
            if ($custId <= 0) return ['logged_in' => false, 'message' => 'Le client doit se connecter pour voir ses commandes.'];
            return ['logged_in' => true, 'orders' => nab_orders($pdo, $custId, ai_s($args['order_ref'] ?? ''))];
        case 'compareProducts':
            $ids = array_values(array_filter(array_map('intval', $args['product_ids'] ?? [])));
            return ['items' => array_map(static fn($id) => ai_product_details($pdo, $id), $ids)];
        case 'getProductDetails': return ai_product_details($pdo, ai_i($args['product_id'] ?? 0));
        case 'searchStores': return ['stores' => ai_stores($pdo, ai_s($args['query'] ?? ''), ai_i($args['limit'] ?? 8) ?: 8)];
        case 'getStoreDetails':
            $id = ai_i($args['store_id'] ?? $args['boutique_id'] ?? 0);
            foreach (ai_stores($pdo, '', 50) as $r) if ((int)$r['id'] === $id) return ['found' => true, 'store' => $r];
            return ['found' => false];
        case 'trackOrder':
        case 'getOrderStatus': return ai_order_status($pdo, ai_s($args['order_ref'] ?? $args['order_id'] ?? ''), $custId);
        case 'applyCoupon': return ai_apply_coupon($pdo, ai_s($args['code'] ?? ''), ai_f($args['subtotal'] ?? 0), $custId);
        case 'getRecommendations':
            $q = ai_s($args['query'] ?? '');
            if ($q !== '') return ['products' => nab_search($pdo, $q, max(1, min(10, ai_i($args['limit'] ?? 6) ?: 6)), nab_slots($q), $custId)];
            $pool = shr_products($pdo, $custId, '', 150)['products'];
            return ['products' => array_map('nab_card', shr_diversify($pool, $custId > 0 ? '_score' : '_context', max(1, min(10, ai_i($args['limit'] ?? 6) ?: 6)), shr_personal_seed($custId, session_id()), 0.15))];
        case 'createProductDescription': return ['instruction' => 'Generate SEO product content from these product facts.', 'facts' => $args];
        case 'translateText': return ['instruction' => 'Translate faithfully using the requested target language.', 'text' => ai_s($args['text'] ?? ''), 'target_language' => ai_s($args['target_language'] ?? 'fr')];
        default: return ['error' => 'unknown_tool'];
    }
}

function ai_tools_schema(): array
{
    return [
        ['type' => 'function', 'function' => ['name' => 'searchProducts', 'description' => 'Recherche les produits réellement en vente sur NOURU (moteur de recherche du site : synonymes, fautes, visibilité). Utilise des mots-clés produit simples (« robe », « téléphone samsung »), pas une phrase entière. Une demande d\'occasion (« tenue de mariage ») = plusieurs appels avec des produits concrets (robe, costume, chaussures).', 'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string', 'description' => 'Mots-clés du produit'], 'limit' => ['type' => 'integer'], 'max_price' => ['type' => 'number', 'description' => 'Budget maximum dans la devise indiquée'], 'min_price' => ['type' => 'number'], 'currency' => ['type' => 'string', 'enum' => ['USD', 'CDF', 'EUR']], 'color' => ['type' => 'string'], 'gender' => ['type' => 'string', 'enum' => ['homme', 'femme', 'enfant']], 'cheapest_first' => ['type' => 'boolean']], 'required' => ['query']]]],
        ['type' => 'function', 'function' => ['name' => 'getPlatformInfo', 'description' => 'Faits officiels de la plateforme NOURU (à utiliser avant de répondre sur ces sujets) : payment, delivery, return, sell, coupon, points, account, trust.', 'parameters' => ['type' => 'object', 'properties' => ['topic' => ['type' => 'string', 'enum' => ['payment', 'delivery', 'return', 'sell', 'coupon', 'points', 'account', 'trust']]], 'required' => ['topic']]]],
        ['type' => 'function', 'function' => ['name' => 'getMyOrders', 'description' => 'Dernières commandes du client connecté (statut de paiement et de livraison), ou une commande précise par sa référence.', 'parameters' => ['type' => 'object', 'properties' => ['order_ref' => ['type' => 'string']]]]],
        ['type' => 'function', 'function' => ['name' => 'compareProducts', 'description' => 'Compare real NOURU products by IDs.', 'parameters' => ['type' => 'object', 'properties' => ['product_ids' => ['type' => 'array', 'items' => ['type' => 'integer']]], 'required' => ['product_ids']]]],
        ['type' => 'function', 'function' => ['name' => 'getProductDetails', 'description' => 'Get one product details.', 'parameters' => ['type' => 'object', 'properties' => ['product_id' => ['type' => 'integer']], 'required' => ['product_id']]]],
        ['type' => 'function', 'function' => ['name' => 'searchStores', 'description' => 'Search NOURU boutiques.', 'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string'], 'limit' => ['type' => 'integer']], 'required' => ['query']]]],
        ['type' => 'function', 'function' => ['name' => 'getStoreDetails', 'description' => 'Get boutique details.', 'parameters' => ['type' => 'object', 'properties' => ['store_id' => ['type' => 'integer'], 'boutique_id' => ['type' => 'integer']]]]],
        ['type' => 'function', 'function' => ['name' => 'trackOrder', 'description' => 'Track a customer order by reference.', 'parameters' => ['type' => 'object', 'properties' => ['order_ref' => ['type' => 'string']], 'required' => ['order_ref']]]],
        ['type' => 'function', 'function' => ['name' => 'getOrderStatus', 'description' => 'Get order payment and delivery status.', 'parameters' => ['type' => 'object', 'properties' => ['order_ref' => ['type' => 'string']], 'required' => ['order_ref']]]],
        ['type' => 'function', 'function' => ['name' => 'applyCoupon', 'description' => 'Check and estimate a NOURU coupon.', 'parameters' => ['type' => 'object', 'properties' => ['code' => ['type' => 'string'], 'subtotal' => ['type' => 'number']], 'required' => ['code', 'subtotal']]]],
        ['type' => 'function', 'function' => ['name' => 'getRecommendations', 'description' => 'Get product recommendations from real catalog.', 'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string'], 'limit' => ['type' => 'integer']]]]],
        ['type' => 'function', 'function' => ['name' => 'createProductDescription', 'description' => 'Generate SEO product content for vendors.', 'parameters' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'category' => ['type' => 'string'], 'features' => ['type' => 'array', 'items' => ['type' => 'string']], 'tone' => ['type' => 'string']], 'required' => ['name']]]],
        ['type' => 'function', 'function' => ['name' => 'translateText', 'description' => 'Translate text for NOURU screens or products.', 'parameters' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string'], 'target_language' => ['type' => 'string']], 'required' => ['text', 'target_language']]]],
    ];
}

function ai_system_prompt(): string
{
    return "Tu es Nourú IA, l'assistante d'achat de Nourú, une marketplace de la RD Congo (Kinshasa et partout en RDC).\n"
        . "Ta personnalité : chaleureuse, vive, naturelle, comme une vendeuse experte et bienveillante qui connaît tout le catalogue. Tu converses vraiment : tu réponds à ce que la personne dit, tu rebondis sur le contexte de la conversation, tu poses UNE question utile quand la demande est vague (budget, occasion, taille, pour qui), et tu proposes une suite.\n"
        . "Langue : réponds dans la langue du client (français par défaut ; anglais ou lingala si on t'écrit ainsi).\n"
        . "Style : phrases courtes et naturelles ; pas de formules robotiques ; mets en **gras** les noms de produits ; listes à puces pour 2 à 4 produits maximum (les cartes produits s'affichent sous ta réponse, inutile de tout recopier).\n"
        . "Vérité : produits, prix, stocks, boutiques et commandes viennent UNIQUEMENT des outils (searchProducts, getMyOrders…). Les questions sur le paiement, la livraison, les retours, la vente, les coupons et la fidélité se répondent avec getPlatformInfo. Si un outil ne trouve rien, dis-le simplement et propose une alternative ; n'invente jamais un produit, un prix, un délai ou un statut.\n"
        . "Recherche : passe des mots-clés produit concrets à searchProducts ; pour une occasion ou un cadeau, cherche 2 ou 3 produits adaptés ; transmets le budget avec sa devise (un nombre ≥ 5000 sans devise est en francs congolais).\n"
        . "Hors sujet (politique, devoirs…) : réponds poliment en une phrase et ramène vers ce que tu sais faire.";
}

/** Disjoncteur OpenAI : crédit épuisé, clé refusée ou panne → on ne réessaie pas à chaque message (réponse immédiate en local). */
function ai_openai_breaker_file(): string { return __DIR__ . '/cache/openai_unavailable.json'; }

function ai_openai_blocked(): ?string
{
    $file = ai_openai_breaker_file();
    if (!is_file($file)) return null;
    $d = json_decode((string)@file_get_contents($file), true);
    if (!is_array($d) || time() >= (int)($d['until'] ?? 0)) { @unlink($file); return null; }
    return (string)($d['reason'] ?? 'indisponible');
}

function ai_openai_block(string $reason, int $seconds): void
{
    if (!is_dir(__DIR__ . '/cache')) @mkdir(__DIR__ . '/cache', 0775, true);
    @file_put_contents(ai_openai_breaker_file(), json_encode(['reason' => $reason, 'since' => time(), 'until' => time() + $seconds]));
}

function ai_openai_request(array $messages, array $tools): array
{
    $key = nouru_env('OPENAI_API_KEY', nouru_env('NOURU_OPENAI_API_KEY', ''));
    if ($key === '') throw new RuntimeException('openai_api_key_missing');
    $blocked = ai_openai_blocked();
    if ($blocked !== null) throw new RuntimeException('openai_paused:' . $blocked);

    $primaryModel = nouru_env('NOURU_OPENAI_MODEL', 'gpt-5.5');
    $fallbackModel = nouru_env('NOURU_OPENAI_FALLBACK_MODEL', '');
    $models = array_values(array_unique(array_filter([$primaryModel, $fallbackModel])));
    $url = rtrim(nouru_env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/') . '/chat/completions';
    $lastError = 'openai_unavailable';

    foreach ($models as $model) {
        // Les modèles gpt-5 et o* n'acceptent pas « temperature » (400) : envoyée seulement aux anciens modèles.
        $payload = ['model' => $model, 'messages' => $messages, 'tools' => $tools, 'tool_choice' => 'auto'];
        if (!preg_match('/^(gpt-5|o\d)/', $model)) $payload['temperature'] = 0.5;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
            CURLOPT_TIMEOUT => (int)nouru_env('NOURU_OPENAI_TIMEOUT', '25'),
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false || $raw === '') {
            $lastError = $err ?: 'openai_network_error';
            continue;
        }
        $data = json_decode($raw, true);
        if (is_array($data) && $code < 400) {
            return $data;
        }
        $errCode = is_array($data) ? ai_s($data['error']['code'] ?? $data['error']['type'] ?? '') : '';
        $lastError = is_array($data) ? ai_s($data['error']['message'] ?? $data['error'] ?? '') : '';
        if ($lastError === '') $lastError = 'openai_http_' . $code;
        // Crédit épuisé / quota / clé refusée : inutile de réessayer avant un moment (15 min).
        if (in_array($errCode, ['credit_balance_exhausted', 'insufficient_quota', 'invalid_api_key', 'account_deactivated'], true) || $code === 401) {
            ai_openai_block($errCode ?: 'http_' . $code, 900);
            throw new RuntimeException('openai_paused:' . ($errCode ?: 'http_' . $code));
        }
    }
    if (strpos($lastError, 'network') !== false || stripos($lastError, 'timed out') !== false) ai_openai_block('network', 60);

    throw new RuntimeException($lastError);
}
function ai_choice_message(array $data): array
{
    return $data['choices'][0]['message'] ?? [];
}

function ai_agent_from_text(string $q): string
{
    $l = mb_strtolower($q);
    if (preg_match('/commande|livraison|suivi|retour|remboursement/', $l)) return 'support';
    if (preg_match('/boutique|vendeur|publier|description|seo|stock/', $l)) return 'business';
    if (preg_match('/coupon|paiement|wallet|maxicash|prix/', $l)) return 'paiement';
    if (preg_match('/cherche|trouve|compare|recommande|produit|acheter|telephone|robe|chaussure|laptop|ordinateur|montre|sac|prix/', $l)) return 'shopping';
    return 'conversation';
}

function ai_is_shopping_query(string $query): bool
{
    return (bool)preg_match('/cherche|trouve|recommande|compare|produit|acheter|telephone|robe|chaussure|laptop|ordinateur|montre|sac|prix|boutique|offre|promotion/i', $query);
}

function ai_local_catalog_search(PDO $pdo, string $query, int $limit, array $filters = []): array
{
    $products = ai_products($pdo, $query, $limit, $filters);
    if ($products) return $products;

    $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $query);
    $normalized = is_string($normalized) ? strtolower($normalized) : strtolower($query);
    $tokens = preg_split('/[^a-z0-9]+/i', $normalized) ?: [];
    $seen = [];
    $merged = [];
    foreach ($tokens as $token) {
        $token = trim($token);
        if (strlen($token) < 3) continue;
        foreach (ai_products($pdo, $token, $limit, $filters) as $item) {
            $id = (int)($item['product_id'] ?? 0);
            if ($id <= 0 || isset($seen[$id])) continue;
            $seen[$id] = true;
            $merged[] = $item;
            if (count($merged) >= $limit) return $merged;
        }
    }
    if ($merged) return $merged;

    // Dernier repli professionnel: montrer des produits reels recents au lieu d'un assistant vide.
    return ai_products($pdo, '', $limit, $filters);
}

function ai_local_answer(string $query, array $products, bool $openAiAvailable): string
{
    if ($products) {
        $names = array_slice(array_map(static fn($p) => (string)($p['name'] ?? ''), $products), 0, 3);
        $names = array_values(array_filter($names));
        $intro = $openAiAvailable
            ? "Voici ce que j'ai trouve dans NOURU."
            : 'Je reponds avec le catalogue NOURU local pendant que la connexion OpenAI serveur est indisponible.';
        return $intro . ($names ? ' Suggestions: ' . implode(', ', $names) . '.' : '') . ' Ouvrez une fiche produit pour verifier le prix, le stock et la livraison.';
    }
    if (ai_is_shopping_query($query)) {
        return "Je n'ai trouve aucun produit correspondant dans le catalogue NOURU pour cette demande. Essayez avec un mot plus simple comme telephone, robe, chaussure ou boutique.";
    }
    return 'Bonjour, je suis NOURU AI. Je peux rechercher des produits, comparer des articles, aider les vendeurs a publier, verifier une commande ou expliquer les coupons et livraisons.';
}

$action = strtolower(ai_s($_GET['mode'] ?? $_GET['action'] ?? ''));
// Accueil personnalisé de la conversation : salutation, information utile, 3 demandes tirées des goûts du client.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'intro') {
    try {
        $custId = ai_customer_id();
        $sessionKey = ai_session_key();
        $location = shr_user_location($pdo, $custId, $sessionKey);
        $data = shr_products($pdo, $custId, '', 150, $location);
        $flash = array_values(array_filter($data['products'], static fn($p) => (int)$p['stock'] > 0 && ($p['discountPercent'] > 0 || $p['oldPrice'])));
        $intro = shr_home_assistant($pdo, $custId, $location, $data, $data['products'], $flash, $data['analytics'], $data['behavior'] ?? []);
        ai_json(['status' => 'ok'] + $intro);
    } catch (Throwable $e) {
        error_log('api_ai_assistant intro: ' . $e->getMessage());
        ai_json(['status' => 'ok', 'greeting' => 'Bonjour', 'insight' => '', 'prompts' => [], 'personalized' => false]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'system') {
    ai_json([
        'status' => 'ok',
        'assistant_name' => 'NOURU AI',
        'system_prompt_version' => NOURU_AI_VERSION,
        'system_prompt' => ai_system_prompt(),
        'modes' => ['conversation' => 'Discussion naturelle avec contexte.', 'shopping' => 'Recherche, comparaison et recommandation produits.', 'business' => 'Aide vendeur, SEO et publication produit.', 'support' => 'Commandes, livraison, retours et remboursements.'],
        'core_rules' => ['Cle OpenAI uniquement serveur.', 'Donnees NOURU via tools internes avant reponse.', 'Ne jamais inventer prix, stock, livraison ou statut commande.'],
        'tools' => array_map(static fn($t) => $t['function']['name'], ai_tools_schema()),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ai_json(['status' => 'error', 'error' => 'method_not_allowed', 'answer' => 'Methode non autorisee.'], 405);
}

/** Conversation de l'app (clé envoyée par l'app ; « Nouvelle conversation » = nouvelle clé) et son état de dialogue. */
function ai_conversation_open(PDO $pdo, string $sessionKey, string $clientKey, int $custId, string $title): array
{
    if (!ai_table_exists($pdo, 'nouru_ai_conversations')) return [0, []];
    $hasClient = ai_column_exists($pdo, 'nouru_ai_conversations', 'client_key');
    if ($hasClient && $clientKey !== '') {
        // La clé (aléatoire, connue de la seule app) suffit : un visiteur non connecté n'a pas toujours de session
        // stable (web, cookies tiers). Une conversation rattachée à un client n'est jamais rouverte par un autre compte.
        $st = $pdo->prepare('SELECT id, state, cust_id FROM nouru_ai_conversations WHERE client_key = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$clientKey]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row && ((int)($row['cust_id'] ?? 0) === 0 || (int)$row['cust_id'] === $custId)) {
            if ($custId > 0 && (int)($row['cust_id'] ?? 0) === 0) $pdo->prepare('UPDATE nouru_ai_conversations SET cust_id = ? WHERE id = ?')->execute([$custId, (int)$row['id']]);
            $state = json_decode((string)($row['state'] ?? ''), true);
            return [(int)$row['id'], is_array($state) ? $state : []];
        }
        if ($row) $clientKey = $clientKey . '-' . substr(bin2hex(random_bytes(3)), 0, 6); // clé déjà prise par un autre compte
        $st = $pdo->prepare('SELECT id, state FROM nouru_ai_conversations WHERE 1 = 0');
        $st->execute();
    } else {
        $st = $pdo->prepare('SELECT id' . ($hasClient ? ', state' : ", NULL AS state") . ' FROM nouru_ai_conversations WHERE session_key = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$sessionKey]);
    }
    if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $state = json_decode((string)($row['state'] ?? ''), true);
        return [(int)$row['id'], is_array($state) ? $state : []];
    }
    if ($hasClient) {
        $ins = $pdo->prepare('INSERT INTO nouru_ai_conversations (session_key, client_key, cust_id, title) VALUES (?, ?, ?, ?)');
        $ins->execute([$sessionKey, $clientKey !== '' ? $clientKey : null, $custId > 0 ? $custId : null, mb_substr($title, 0, 180)]);
    } else {
        $ins = $pdo->prepare('INSERT INTO nouru_ai_conversations (session_key, cust_id, title) VALUES (?, ?, ?)');
        $ins->execute([$sessionKey, $custId > 0 ? $custId : null, mb_substr($title, 0, 180)]);
    }
    return [(int)$pdo->lastInsertId(), []];
}

function ai_conversation_save_state(PDO $pdo, int $conversationId, array $state): void
{
    if ($conversationId <= 0 || !ai_column_exists($pdo, 'nouru_ai_conversations', 'state')) return;
    unset($state['history']);
    $pdo->prepare('UPDATE nouru_ai_conversations SET state = ? WHERE id = ?')->execute([json_encode($state, JSON_UNESCAPED_UNICODE), $conversationId]);
}

/** Derniers échanges enregistrés (si l'app n'envoie pas l'historique). */
function ai_conversation_history(PDO $pdo, int $conversationId, int $limit = 12): array
{
    if ($conversationId <= 0) return [];
    $st = $pdo->prepare("SELECT role, content FROM nouru_ai_messages WHERE conversation_id = ? AND role IN ('user','assistant') ORDER BY id DESC LIMIT " . max(1, $limit));
    $st->execute([$conversationId]);
    return array_reverse(array_map(static fn($r) => ['role' => $r['role'], 'content' => mb_substr((string)$r['content'], 0, 3000)], $st->fetchAll(PDO::FETCH_ASSOC) ?: []));
}

function ai_first_name(): string
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $c = $_SESSION['customer'] ?? [];
    $name = is_array($c) ? trim((string)($c['cust_firstname'] ?? $c['cust_name'] ?? '')) : '';
    $first = $name !== '' ? (preg_split('/\s+/u', $name)[0] ?? '') : '';
    return mb_strlen($first) >= 2 && mb_strlen($first) <= 20 ? mb_convert_case($first, MB_CASE_TITLE, 'UTF-8') : '';
}

$input = ai_input();
$query = ai_s($input['q'] ?? $input['query'] ?? '');
if ($query === '') ai_json(['status' => 'error', 'error' => 'missing_query', 'answer' => 'Veuillez saisir une demande.'], 400);
$query = mb_substr($query, 0, 1000);
nab_display_currency(ai_s($input['display_currency'] ?? '')); // prix écrits dans la devise affichée par l'app

try {
    /** @var PDO $pdo */
    ai_require_schema($pdo);
    $sessionKey = ai_session_key();
    $custId = ai_customer_id();
    $clientKey = preg_match('/^[A-Za-z0-9_-]{8,64}$/', ai_s($input['conversation_key'] ?? '')) ? ai_s($input['conversation_key']) : '';
    [$conversationId, $state] = ai_conversation_open($pdo, $sessionKey, $clientKey, $custId, $query);
    ai_save_message($pdo, $conversationId, 'user', $query);

    $history = [];
    foreach (($input['history'] ?? []) as $turn) {
        if (!is_array($turn)) continue;
        $role = ai_s($turn['role'] ?? '');
        $text = ai_s($turn['text'] ?? '');
        if (!in_array($role, ['user', 'assistant'], true) || $text === '') continue;
        $history[] = ['role' => $role, 'content' => mb_substr($text, 0, 3000)];
    }
    if (!$history) {
        $history = ai_conversation_history($pdo, $conversationId, 13);
        array_pop($history); // le message courant vient d'être enregistré
    }

    $engine = 'local';
    $answer = '';
    $products = [];
    $toolOutputs = [];
    $suggestions = [];
    $agent = ai_agent_from_text($query);
    $status = 'ok';

    // 1) Grand modèle de langage (si configuré, avec crédit, et pas en pause) : vraie conversation + outils NOURU.
    try {
        $messages = array_merge([['role' => 'system', 'content' => ai_system_prompt()]], array_slice($history, -12), [['role' => 'user', 'content' => $query]]);
        $tools = ai_tools_schema();
        $assistantMessage = ai_choice_message(ai_openai_request($messages, $tools));
        for ($round = 0; $round < 3 && !empty($assistantMessage['tool_calls']) && is_array($assistantMessage['tool_calls']); $round++) {
            $messages[] = $assistantMessage;
            foreach ($assistantMessage['tool_calls'] as $call) {
                $toolName = ai_s($call['function']['name'] ?? '');
                $args = json_decode((string)($call['function']['arguments'] ?? '{}'), true);
                $result = ai_tool($pdo, $toolName, is_array($args) ? $args : [], $custId);
                $toolOutputs[] = ['name' => $toolName];
                if (!empty($result['products']) && is_array($result['products'])) $products = array_merge($products, $result['products']);
                if (!empty($result['product']) && is_array($result['product'])) $products[] = $result['product'];
                ai_save_message($pdo, $conversationId, 'tool', json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $toolName);
                $messages[] = ['role' => 'tool', 'tool_call_id' => ai_s($call['id'] ?? ''), 'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
            }
            $assistantMessage = ai_choice_message(ai_openai_request($messages, $tools));
        }
        $answer = ai_s($assistantMessage['content'] ?? '');
        if ($answer !== '') {
            $engine = 'openai';
            $state['products'] = array_values(array_unique(array_map(static fn($p) => (int)($p['product_id'] ?? 0), $products)));
            if (preg_match('/[?]\s*$/u', $answer) === 0) $suggestions = $products ? ['Moins cher', 'Compare-les', 'D\'autres modèles'] : [];
        }
    } catch (Throwable $llmError) {
        if (nouru_env('NOURU_AI_ALLOW_LOCAL_FALLBACK', 'true') !== 'true') throw $llmError;
    }

    // 2) Sinon : moteur conversationnel local (mêmes données, même ton), avec l'état de la conversation.
    if ($engine === 'local') {
        $products = [];
        $local = nab_reply($pdo, $query, $state, ['customer_id' => $custId, 'session_key' => $sessionKey, 'first_name' => ai_first_name()]);
        $answer = $local['answer'];
        $products = $local['products'];
        $suggestions = $local['suggestions'];
        $agent = $local['agent'];
        $status = $local['status'];
        $state = $local['state'];
        $relaxedBudget = !empty($local['relaxed_budget']);
    }
    ai_conversation_save_state($pdo, $conversationId, $state);

    $seen = [];
    $deduped = [];
    foreach ($products as $p) {
        $id = (int)($p['product_id'] ?? 0);
        if ($id <= 0 || isset($seen[$id])) continue;
        $seen[$id] = true;
        $deduped[] = $p;
    }
    $products = array_slice($deduped, 0, 12);
    $best = $products[0] ?? null;
    $payload = [
        'status' => $status,
        'assistant_name' => 'NOURU AI',
        'system_prompt_version' => NOURU_AI_VERSION,
        'engine' => $engine, // « openai » : grand modèle de langage ; « local » : moteur conversationnel Nourú
        'agent' => $agent,
        'type' => $products ? 'products' : 'message',
        'answer' => $answer,
        'suggestions' => $suggestions,
        'products' => $products,
        'shortlist' => $products,
        'best' => $best,
        'budget' => $products[1] ?? $best,
        'premium' => $products[2] ?? $best,
        'relaxed_budget' => $relaxedBudget ?? false,
        'conversation_id' => $conversationId,
        'conversation_key' => $clientKey,
        'tool_calls' => $toolOutputs,
    ];
    ai_save_message($pdo, $conversationId, 'assistant', $answer, null, ['products' => array_column($products, 'product_id'), 'engine' => $engine]);
    ai_json($payload);
} catch (Throwable $e) {
    error_log('api_ai_assistant: ' . $e->getMessage());
    $message = nouru_public_error($e, 'assistant_unavailable');
    ai_json(['status' => 'error', 'error' => $message, 'answer' => 'Nourú IA est momentanément indisponible. Réessayez dans un instant.'], 502);
}
