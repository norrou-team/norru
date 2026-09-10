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

const NOURU_AI_VERSION = 'openai-tools-2026-07';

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
    $where = ['p.p_is_active = 1'];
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
        case 'searchProducts': return ['products' => ai_products($pdo, ai_s($args['query'] ?? ''), ai_i($args['limit'] ?? 8) ?: 8, $args)];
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
        case 'getRecommendations': return ['products' => ai_products($pdo, ai_s($args['query'] ?? ''), ai_i($args['limit'] ?? 8) ?: 8, [])];
        case 'createProductDescription': return ['instruction' => 'Generate SEO product content from these product facts.', 'facts' => $args];
        case 'translateText': return ['instruction' => 'Translate faithfully using the requested target language.', 'text' => ai_s($args['text'] ?? ''), 'target_language' => ai_s($args['target_language'] ?? 'fr')];
        default: return ['error' => 'unknown_tool'];
    }
}

function ai_tools_schema(): array
{
    return [
        ['type' => 'function', 'function' => ['name' => 'searchProducts', 'description' => 'Search real NOURU products in MySQL.', 'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string'], 'limit' => ['type' => 'integer'], 'min_price' => ['type' => 'number'], 'max_price' => ['type' => 'number']], 'required' => ['query']]]],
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
    return "Tu es NOURU AI, l'assistant officiel de la marketplace NOURU.\n"
        . "Tu aides les utilisateurs a acheter, vendre et naviguer sur la plateforme.\n"
        . "Tu t'appuies en priorite sur les donnees renvoyees par les fonctions internes. Si une information n'est pas disponible, indique-le clairement au lieu d'inventer une reponse.\n"
        . "Tu es poli, precis, professionnel et conversationnel.\n"
        . "Pour une recherche, comparaison, commande, boutique, coupon ou livraison, utilise d'abord les tools internes.\n"
        . "Reponds en francais par defaut. Garde les prix, stocks et statuts uniquement s'ils viennent des tools.";
}

function ai_openai_request(array $messages, array $tools): array
{
    $key = nouru_env('OPENAI_API_KEY', nouru_env('NOURU_OPENAI_API_KEY', ''));
    if ($key === '') throw new RuntimeException('openai_api_key_missing');

    $primaryModel = nouru_env('NOURU_OPENAI_MODEL', 'gpt-5.5');
    $fallbackModel = nouru_env('NOURU_OPENAI_FALLBACK_MODEL', '');
    $models = array_values(array_unique(array_filter([$primaryModel, $fallbackModel])));
    $url = rtrim(nouru_env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/') . '/chat/completions';
    $lastError = 'openai_unavailable';

    foreach ($models as $model) {
        $payload = ['model' => $model, 'messages' => $messages, 'tools' => $tools, 'tool_choice' => 'auto', 'temperature' => 0.35];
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
        $lastError = is_array($data) ? ai_s($data['error']['message'] ?? $data['error'] ?? '') : '';
        if ($lastError === '') $lastError = 'openai_http_' . $code;
    }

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

$input = ai_input();
$query = ai_s($input['q'] ?? $input['query'] ?? '');
if ($query === '') ai_json(['status' => 'error', 'error' => 'missing_query', 'answer' => 'Veuillez saisir une demande.'], 400);

try {
    /** @var PDO $pdo */
    ai_require_schema($pdo);
    $sessionKey = ai_session_key();
    $custId = ai_customer_id();
    $conversationId = ai_conversation_id($pdo, $sessionKey, $custId, $query);
    ai_save_message($pdo, $conversationId, 'user', $query);

    $history = [];
    foreach (($input['history'] ?? []) as $turn) {
        if (!is_array($turn)) continue;
        $role = ai_s($turn['role'] ?? '');
        $text = ai_s($turn['text'] ?? '');
        if (!in_array($role, ['user', 'assistant'], true) || $text === '') continue;
        $history[] = ['role' => $role, 'content' => mb_substr($text, 0, 3000)];
    }
    $messages = array_merge([['role' => 'system', 'content' => ai_system_prompt()]], array_slice($history, -12), [['role' => 'user', 'content' => $query]]);
    $tools = ai_tools_schema();
    $assistantMessage = [];
    $toolOutputs = [];
    $products = [];

    try {
        $first = ai_openai_request($messages, $tools);
        $assistantMessage = ai_choice_message($first);
        if (!empty($assistantMessage['tool_calls']) && is_array($assistantMessage['tool_calls'])) {
            $messages[] = $assistantMessage;
            foreach ($assistantMessage['tool_calls'] as $call) {
                $toolName = ai_s($call['function']['name'] ?? '');
                $args = json_decode((string)($call['function']['arguments'] ?? '{}'), true);
                if (!is_array($args)) $args = [];
                $result = ai_tool($pdo, $toolName, $args, $custId);
                $toolOutputs[] = ['name' => $toolName, 'result' => $result];
                if (!empty($result['products']) && is_array($result['products'])) $products = array_merge($products, $result['products']);
                if (!empty($result['product']) && is_array($result['product'])) $products[] = $result['product'];
                ai_save_message($pdo, $conversationId, 'tool', json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $toolName);
                $messages[] = ['role' => 'tool', 'tool_call_id' => ai_s($call['id'] ?? ''), 'name' => $toolName, 'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
            }
            $messages[] = ['role' => 'system', 'content' => 'Redige maintenant la reponse finale. Si des produits sont disponibles, resume les meilleurs choix et invite a ouvrir une fiche produit.'];
            $second = ai_openai_request($messages, $tools);
            $assistantMessage = ai_choice_message($second);
        }
    } catch (Throwable $openAiError) {
        if (nouru_env('NOURU_AI_ALLOW_LOCAL_FALLBACK', 'true') !== 'true') throw $openAiError;
        $assistantMessage = ['content' => '', '__local_fallback' => true];
    }

    if (!$products && ai_is_shopping_query($query)) {
        $products = ai_local_catalog_search($pdo, $query, (int)($input['top_k'] ?? 8) ?: 8, ['max_price' => $input['budget_max'] ?? null, 'min_price' => $input['budget_min'] ?? null]);
    }

    $answer = ai_s($assistantMessage['content'] ?? '');
    $openAiAvailable = empty($assistantMessage['__local_fallback']);
    if ($answer === '' || ($products && str_contains($answer, 'connexion OpenAI'))) {
        $answer = ai_local_answer($query, $products, $openAiAvailable);
    }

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
        'status' => 'ok',
        'assistant_name' => 'NOURU AI',
        'system_prompt_version' => NOURU_AI_VERSION,
        'agent' => ai_agent_from_text($query),
        'type' => $products ? 'products' : 'message',
        'answer' => $answer,
        'suggestions' => ['Montre-moi les meilleures offres disponibles.', 'Compare ces produits pour moi.', 'Aide-moi a publier un produit vendeur.', 'Comment suivre ma commande ?'],
        'products' => $products,
        'shortlist' => $products,
        'best' => $best,
        'budget' => $products[1] ?? $best,
        'premium' => $products[2] ?? $best,
        'expert_tip' => $toolOutputs ? 'Reponse basee sur les donnees internes NOURU.' : 'Demandez un produit, une boutique, un coupon ou une commande pour activer les outils internes.',
        'conversation_id' => $conversationId,
        'tool_calls' => $toolOutputs,
    ];
    ai_save_message($pdo, $conversationId, 'assistant', $answer, null, ['products' => array_column($products, 'product_id')]);
    ai_json($payload);
} catch (Throwable $e) {
    $message = nouru_public_error($e, 'assistant_unavailable');
    ai_json(['status' => 'error', 'error' => $message, 'answer' => $message === 'openai_api_key_missing' ? "NOURU AI n'est pas encore configure cote serveur. Ajoutez OPENAI_API_KEY dans le fichier .env serveur." : 'NOURU AI est momentanement indisponible. Veuillez reessayer dans un instant.'], 502);
}
