<?php
/**
 * Mobile Orders API
 * GET  action=list
 * POST action=create_order|update_status
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
function mo_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $allowed = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)getenv('NOURU_ALLOWED_ORIGINS')) ?: ''));
    $fallback = ['http://localhost', 'http://127.0.0.1', 'http://192.168.', 'http://10.', 'http://172.'];
    foreach (array_merge($allowed, $fallback) as $candidate) {
        if ($origin !== '' && stripos($origin, $candidate) === 0) {
            return $origin;
        }
    }
    return $fallback[0];
}

header('Access-Control-Allow-Origin: ' . mo_allowed_origin());
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function mo_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

$sid = mo_session_id_from_request();
if ($sid) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_commerce_finance.php';
require_once __DIR__ . '/_order_fulfillment.php';
require_once __DIR__ . '/_delivery_pro.php';
require_once __DIR__ . '/_coupon_rules.php';
require_once __DIR__ . '/_cart_offers.php';

function mo_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function mo_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}

function mo_s($value): string { return trim((string)($value ?? '')); }
function mo_money($value): float { return round((float)str_replace(',', '.', (string)($value ?? 0)), 2); }


function mo_order_tracking_label(array $values): string {
    $shipping = mo_s($values['shipping_status'] ?? '');
    $payment = mo_s($values['payment_status'] ?? '');
    $tracking = mo_s($values['tracking_number'] ?? '');
    if ($shipping !== '') return 'Votre commande est maintenant: ' . $shipping . ($tracking !== '' ? ' (suivi ' . $tracking . ')' : '');
    if ($payment !== '') return 'Le paiement de votre commande est maintenant: ' . $payment;
    return 'Le statut de votre commande NOURU a ete mis a jour.';
}

function mo_send_order_status_email(string $to, string $orderId, string $message): bool {
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = mo_s(getenv('NOURU_MAIL_FROM')) ?: mo_s(getenv('NOURU_SMTP_USERNAME')) ?: 'noreply@nouru.local';
    $subject = 'Suivi de votre commande NOURU #' . $orderId;
    $body = "Bonjour,\n\n" . $message . "\n\nVous pouvez suivre votre commande depuis votre profil NOURU.\n\nNOURU";
    $headers = "From: NOURU <" . $from . ">\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    try { return @mail($to, $subject, $body, $headers); } catch (Throwable $e) { return false; }
}

function mo_notify_order_tracking_update(PDO $pdo, string $paymentId, array $values): void {
    if ($paymentId === '') return;
    try {
        $st = $pdo->prepare('SELECT payment_id, customer_id, customer_email, customer_name FROM tbl_payment WHERE payment_id = ? LIMIT 1');
        $st->execute([$paymentId]);
        $order = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $customerId = (int)($order['customer_id'] ?? 0);
        $message = mo_order_tracking_label($values);
        if ($customerId > 0 && nf_table_exists($pdo, 'notification')) {
            $cols = [];
            try { $cols = array_fill_keys(array_map(static fn($r) => (string)$r['Field'], $pdo->query('SHOW COLUMNS FROM notification')->fetchAll(PDO::FETCH_ASSOC) ?: []), true); } catch (Throwable $ignore) { $cols = []; }
            $insertCols = [];
            $insertVals = [];
            $params = [];
            foreach ([['id_follower', $customerId], ['id_boutique', 0], ['id_product', null], ['notification', $message], ['vues', 0], ['date_du_suiveur', 'NOW()']] as $entry) {
                [$col, $value] = $entry;
                if (!isset($cols[$col])) continue;
                $insertCols[] = $col;
                if ($value === 'NOW()') { $insertVals[] = 'NOW()'; } else { $insertVals[] = '?'; $params[] = $value; }
            }
            if ($insertCols) {
                $pdo->prepare('INSERT INTO notification (' . implode(',', $insertCols) . ') VALUES (' . implode(',', $insertVals) . ')')->execute($params);
            }
        }
        mo_send_order_status_email(mo_s($order['customer_email'] ?? ''), $paymentId, $message);
    } catch (Throwable $e) {
        error_log('order tracking notification: ' . $e->getMessage());
    }
}
function mo_currency($value = null): string {
    $currency = strtoupper(mo_s($value));
    return in_array($currency, ['USD', 'EUR', 'CDF'], true) ? $currency : 'CDF';
}

function mo_currency_rate(string $currency): float {
    $rates = ['USD' => 1.0, 'EUR' => 0.92, 'CDF' => 2850.0];
    $currency = mo_currency($currency);
    return $rates[$currency] ?? 1.0;
}

function mo_convert_money(float $amount, string $fromCurrency, string $toCurrency): float {
    $fromCurrency = mo_currency($fromCurrency);
    $toCurrency = mo_currency($toCurrency);
    if ($fromCurrency === $toCurrency) return mo_money($amount);
    $usdAmount = $amount / mo_currency_rate($fromCurrency);
    return mo_money($usdAmount * mo_currency_rate($toCurrency));
}

function mo_quote_currency(array $items): string {
    $currencies = [];
    foreach ($items as $item) {
        $currency = mo_currency($item['currency'] ?? 'CDF');
        $currencies[$currency] = true;
    }
    if (count($currencies) === 1) return (string)array_key_first($currencies);
    // Panier multi-devises: CDF devient la devise serveur commune pour Ã©viter les additions fausses.
    return 'CDF';
}

function mo_items_in_currency(array $items, string $targetCurrency): array {
    $targetCurrency = mo_currency($targetCurrency);
    return array_map(static function (array $item) use ($targetCurrency): array {
        $sourceCurrency = mo_currency($item['currency'] ?? 'CDF');
        $sourcePrice = mo_money($item['unit_price'] ?? 0);
        $item['original_unit_price'] = $sourcePrice;
        $item['original_currency'] = $sourceCurrency;
        $item['unit_price'] = mo_convert_money($sourcePrice, $sourceCurrency, $targetCurrency);
        $item['currency'] = $targetCurrency;
        return $item;
    }, $items);
}

function mo_app_base_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = $scriptName !== '' ? dirname(dirname($scriptName)) : '/nouru_/app';
    return $scheme . '://' . $host . rtrim($basePath, '/');
}

function mo_customer(): array {
    $c = $_SESSION['customer'] ?? null;
    return is_array($c) ? $c : [];
}

function mo_customer_id(): int {
    $c = mo_customer();
    return (int)($c['cust_id'] ?? $c['id'] ?? $c['customer_id'] ?? 0);
}

function mo_customer_type(): string {
    $c = mo_customer();
    return strtolower((string)($c['type_user'] ?? ''));
}

function mo_vendor_can_buy(PDO $pdo, int $customerId): bool {
    if (mo_customer_type() !== 'fournisseur') return true;
    if ($customerId <= 0 || !mo_column_exists($pdo, 'tbl_customer', 'buyer_mode')) return false;
    try {
        $st = $pdo->prepare('SELECT buyer_mode FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$customerId]);
        return (int)($st->fetchColumn() ?: 0) === 1;
    } catch (Throwable $e) {
        return false;
    }
}

function mo_column_exists(PDO $pdo, string $table, string $column): bool {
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

function mo_insert(PDO $pdo, string $table, array $values): int {
    $cols = [];
    $params = [];
    foreach ($values as $col => $value) {
        if (mo_column_exists($pdo, $table, $col)) {
            $cols[] = "`$col`";
            $params[] = $value;
        }
    }
    if (!$cols) throw new Exception("no_columns_for_$table");
    $st = $pdo->prepare("INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")");
    $st->execute($params);
    return (int)$pdo->lastInsertId();
}

function mo_update(PDO $pdo, string $table, array $values, string $where, array $whereParams): void {
    $sets = [];
    $params = [];
    foreach ($values as $col => $value) {
        if (mo_column_exists($pdo, $table, $col)) {
            $sets[] = "`$col` = ?";
            $params[] = $value;
        }
    }
    if (!$sets) return;
    $st = $pdo->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE $where");
    $st->execute(array_merge($params, $whereParams));
}

function mo_find_boutique(PDO $pdo, int $boutiqueId, int $ownerId = 0): ?array {
    if ($boutiqueId > 0) {
        $sql = 'SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ?';
        $params = [$boutiqueId];
        if ($ownerId > 0) {
            $sql .= ' AND id_proprietaire = ?';
            $params[] = $ownerId;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
    } else {
        $st = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
        $st->execute([$ownerId]);
    }
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ? ['id' => (int)$row['id'], 'nom_boutique' => (string)$row['nom_boutique']] : null;
}

function mo_cart_keys(): array {
    return ['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_currency','cart_p_name','cart_p_featured_photo','cart_p_boutiques'];
}

function mo_clear_cart(): void {
    foreach (mo_cart_keys() as $k) $_SESSION[$k] = [];
}

/**
 * Prix du live pour un produit du panier : uniquement si le live est toujours en direct, que le produit
 * y est bien présenté et que le vendeur a fixé un prix. Le prix venant du téléphone n'est jamais utilisé.
 */
function mo_live_price(PDO $pdo, int $productId, int $sizeId = 0, int $colorId = 0): ?array {
    $entry = $_SESSION['cart_live_map'][$productId] ?? null;
    if (!is_array($entry) || (int)($entry['live_id'] ?? 0) <= 0) return null;
    try {
        $st = $pdo->prepare("SELECT lp.id AS live_product_id, lp.promo_price, lp.price_live FROM nouru_live_products lp
            INNER JOIN nouru_live_events l ON l.id = lp.live_id
            WHERE l.id = ? AND l.status = 'live' AND l.is_active = 1 AND lp.product_id = ? LIMIT 1");
        $st->execute([(int)$entry['live_id'], $productId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $price = $row['promo_price'] !== null ? (float)$row['promo_price'] : ($row['price_live'] !== null ? (float)$row['price_live'] : 0.0);
        // Prix du live propre à la variante choisie (taille / couleur), quand le vendeur l'a fixé.
        if ($sizeId > 0 || $colorId > 0) {
            $v = $pdo->prepare('SELECT price_live FROM nouru_live_product_variants WHERE live_product_id = ? AND color_id = ? AND size_id = ? AND active = 1 LIMIT 1');
            $v->execute([(int)$row['live_product_id'], $colorId, $sizeId]);
            $vp = $v->fetchColumn();
            if ($vp !== false && $vp !== null && (float)$vp > 0) $price = (float)$vp;
        }
        return $price > 0 ? ['live_id' => (int)$entry['live_id'], 'price' => $price] : ['live_id' => (int)$entry['live_id'], 'price' => 0.0];
    } catch (Throwable $e) {
        return null;
    }
}

function mo_cart_items(PDO $pdo): array {
    foreach (mo_cart_keys() as $k) if (!isset($_SESSION[$k]) || !is_array($_SESSION[$k])) $_SESSION[$k] = [];
    $items = [];
    $count = count($_SESSION['cart_p_id']);
    for ($i = 0; $i < $count; $i++) {
        $pid = (int)($_SESSION['cart_p_id'][$i] ?? 0);
        if ($pid <= 0) continue;
        $currencyExpr = mo_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'";
        $st = $pdo->prepare("SELECT p.p_id, p.p_name, p.p_current_price, p.p_qty, p.nom_boutique, $currencyExpr AS product_currency, b.id AS boutique_id, b.actif AS boutique_actif FROM tbl_product p LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique WHERE p.p_id = ? LIMIT 1");
        $st->execute([$pid]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) continue;
        $qty = max(1, (int)($_SESSION['cart_p_qty'][$i] ?? 1));
        $price = mo_money($p['p_current_price'] ?? 0);
        $liveId = null;
        $livePrice = mo_live_price($pdo, $pid, (int)($_SESSION['cart_size_id'][$i] ?? 0), (int)($_SESSION['cart_color_id'][$i] ?? 0));
        if ($livePrice) {
            $liveId = $livePrice['live_id'];
            if ($livePrice['price'] > 0) $price = mo_money($livePrice['price']);
        }
        // Réduction personnelle accordée par la boutique à ce client (appliquée par le serveur uniquement).
        $listPrice = $price;
        $offer = nco_active_offer($pdo, mo_customer_id(), $pid);
        if ($offer && (int)$offer['boutique_id'] !== (int)($p['boutique_id'] ?? 0)) $offer = null;
        if ($offer) $price = nco_apply($price, $offer);
        $items[] = [
            'list_price' => $listPrice,
            'offer_id' => $offer ? (int)$offer['id'] : 0,
            'offer_label' => $offer ? nco_label($offer) : '',
            'live_id' => $liveId,
            'product_id' => $pid,
            'product_name' => mo_s($p['p_name'] ?? ''),
            'nom_boutique' => mo_s($p['nom_boutique'] ?? ''),
            'shop_pending' => isset($p['boutique_actif']) && (int)$p['boutique_actif'] === 0,
            'boutique_id' => (int)($p['boutique_id'] ?? 0),
            'currency' => mo_currency($p['product_currency'] ?? 'CDF'),
            'size' => mo_s($_SESSION['cart_size_name'][$i] ?? ''),
            'color' => mo_s($_SESSION['cart_color_name'][$i] ?? ''),
            'quantity' => $qty,
            'unit_price' => $price,
            'stock' => (int)($p['p_qty'] ?? 0),
        ];
    }
    return $items;
}

function mo_normalize_location(string $value): string {
    $value = strtolower(trim($value));
    if ($value === '') return '';
    if (class_exists('Transliterator')) {
        $trans = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
        if ($trans) $value = (string)$trans->transliterate($value);
    }
    $value = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $value));
    $aliases = ['republique democratique du congo' => 'rdc', 'democratic republic of the congo' => 'rdc', 'congo kinshasa' => 'rdc', 'dr congo' => 'rdc'];
    return $aliases[$value] ?? $value;
}

function mo_delivery_override(array $source): array {
    $value = static function (array $keys) use ($source): string {
        foreach ($keys as $key) {
            $candidate = mo_s($source[$key] ?? '');
            if ($candidate !== '') return $candidate;
        }
        return '';
    };
    return [
        'country' => $value(['shipping_country', 'country']),
        'province' => $value(['shipping_province', 'province', 'state']),
        'city' => $value(['shipping_city', 'city']),
        'commune' => $value(['shipping_commune', 'commune']),
        'quartier' => $value(['shipping_quartier', 'quartier', 'zone']),
        'address' => $value(['shipping_address', 'address']),
        'pickup_point' => $value(['pickup_point', 'shipping_pickup_point']),
    ];
}

function mo_delivery_location(PDO $pdo, int $customerId, array $override = []): array {
    try {
        $columns = ['cust_address', 'cust_country', 'cust_city', 'cust_state', 'delivery_country', 'delivery_city', 'delivery_commune', 'delivery_quartier', 'delivery_avenue', 'delivery_number'];
        if (mo_column_exists($pdo, 'tbl_customer', 'delivery_province')) $columns[] = 'delivery_province';
        $st = $pdo->prepare('SELECT ' . implode(', ', $columns) . ' FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$customerId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $country = mo_s($override['country'] ?? '') ?: (mo_s($row['delivery_country'] ?? '') ?: mo_s($row['cust_country'] ?? ''));
        if ($country !== '' && ctype_digit($country) && nf_table_exists($pdo, 'tbl_country')) {
            $countrySt = $pdo->prepare('SELECT country_name FROM tbl_country WHERE country_id = ? LIMIT 1');
            $countrySt->execute([(int)$country]);
            $country = mo_s($countrySt->fetchColumn() ?: $country);
        }
        $province = mo_s($override['province'] ?? '') ?: (mo_s($row['delivery_province'] ?? '') ?: mo_s($row['cust_state'] ?? ''));
        $city = mo_s($override['city'] ?? '') ?: (mo_s($row['delivery_city'] ?? '') ?: mo_s($row['cust_city'] ?? ''));
        $commune = mo_s($override['commune'] ?? '') ?: mo_s($row['delivery_commune'] ?? '');
        $quartier = mo_s($override['quartier'] ?? '') ?: mo_s($row['delivery_quartier'] ?? '');
        $pickupPoint = mo_s($override['pickup_point'] ?? '');
        $explicitAddress = mo_s($override['address'] ?? '');
        $addressParts = array_values(array_filter([
            mo_s($row['delivery_number'] ?? ''),
            mo_s($row['delivery_avenue'] ?? ''),
            $quartier,
            $commune,
            $city,
            $province,
            $country,
        ], static fn(string $part): bool => $part !== ''));
        return [
            'address' => $explicitAddress ?: ($addressParts ? implode(', ', array_unique($addressParts)) : mo_s($row['cust_address'] ?? '')),
            'country' => $country,
            'province' => $province,
            'city' => $city,
            'commune' => $commune,
            'quartier' => $quartier,
            'pickup_point' => $pickupPoint,
        ];
    } catch (Throwable $e) {
        error_log('api_mobile_orders delivery location: ' . $e->getMessage());
        return [
            'address' => mo_s($override['address'] ?? ''),
            'country' => mo_s($override['country'] ?? ''),
            'province' => mo_s($override['province'] ?? ''),
            'city' => mo_s($override['city'] ?? ''),
            'commune' => mo_s($override['commune'] ?? ''),
            'quartier' => mo_s($override['quartier'] ?? ''),
            'pickup_point' => mo_s($override['pickup_point'] ?? ''),
        ];
    }
}

function mo_shipping_amount(array $rule): float {
    $type = strtolower(mo_s($rule['rule_type'] ?? 'fixed'));
    if ($type === 'zone') return max(0, (float)($rule['zone_amount'] ?? $rule['fixed_amount'] ?? $rule['shipping_cost'] ?? $rule['frais_livraison'] ?? 0));
    if ($type === 'weight') return max(0, (float)($rule['weight_amount'] ?? $rule['price_per_kg'] ?? $rule['shipping_cost'] ?? 0));
    return max(0, (float)($rule['fixed_amount'] ?? $rule['zone_amount'] ?? $rule['shipping_cost'] ?? $rule['delivery_fee'] ?? $rule['frais_livraison'] ?? $rule['price'] ?? 0));
}

function mo_shipping_rules(PDO $pdo, int $boutiqueId): array {
    if ($boutiqueId <= 0 || !nf_table_exists($pdo, 'tbl_shipping_rules')) return [];
    try {
        $select = ['r.*'];
        $joins = [];
        if (mo_column_exists($pdo, 'tbl_shipping_rules', 'country_id') && nf_table_exists($pdo, 'tbl_boutique_country')) {
            $joins[] = 'LEFT JOIN tbl_boutique_country co ON co.id = r.country_id';
            $select[] = 'co.country_name AS joined_country_name';
        }
        if (mo_column_exists($pdo, 'tbl_shipping_rules', 'city_id') && nf_table_exists($pdo, 'tbl_boutique_city')) {
            $joins[] = 'LEFT JOIN tbl_boutique_city ci ON ci.id = r.city_id';
            $select[] = 'ci.city_name AS joined_city_name';
        }
        if (mo_column_exists($pdo, 'tbl_shipping_rules', 'commune_id') && nf_table_exists($pdo, 'tbl_boutique_commune')) {
            $joins[] = 'LEFT JOIN tbl_boutique_commune cm ON cm.id = r.commune_id';
            $select[] = 'cm.commune_name AS joined_commune_name';
        }
        $active = mo_column_exists($pdo, 'tbl_shipping_rules', 'is_active') ? ' AND r.is_active = 1' : '';
        $order = mo_column_exists($pdo, 'tbl_shipping_rules', 'id') ? ' ORDER BY r.id DESC' : '';
        $sql = 'SELECT ' . implode(', ', $select) . ' FROM tbl_shipping_rules r ' . implode(' ', $joins) . ' WHERE r.boutique_id = ?' . $active . $order;
        $st = $pdo->prepare($sql);
        $st->execute([$boutiqueId]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('api_mobile_orders shipping rules fallback: ' . $e->getMessage());
        return [];
    }
}

function mo_shipping_selection_map($raw): array {
    if (is_array($raw)) {
        $map = [];
        foreach ($raw as $key => $value) {
            $bid = (int)$key;
            $rid = (int)$value;
            if ($bid > 0 && is_numeric($value) && $rid >= 0) $map[$bid] = $rid;
        }
        return $map;
    }
    $json = is_string($raw) ? trim($raw) : '';
    if ($json === '') return [];
    $decoded = json_decode($json, true);
    return is_array($decoded) ? mo_shipping_selection_map($decoded) : [];
}

function mo_shipping_rule_payload(array $shop, array $rule): array {
    $country = mo_s($rule['joined_country_name'] ?? $rule['country_name'] ?? $rule['country'] ?? '');
    $province = mo_s($rule['province_name'] ?? $rule['province'] ?? $rule['state'] ?? '');
    $city = mo_s($rule['joined_city_name'] ?? $rule['city_name'] ?? $rule['city'] ?? $rule['ville'] ?? '');
    $commune = mo_s($rule['joined_commune_name'] ?? $rule['commune_name'] ?? $rule['commune'] ?? '');
    $quartier = mo_s($rule['quartier_name'] ?? $rule['quartier'] ?? $rule['zone_name'] ?? '');
    $pickupPoint = mo_s($rule['pickup_point'] ?? $rule['point_retrait'] ?? '');
    $parts = array_values(array_filter([$country, $province, $city, $commune, $quartier, $pickupPoint], static fn($part) => $part !== ''));
    $amount = mo_shipping_amount($rule);
    $freeMin = isset($rule['free_shipping_min']) ? (float)$rule['free_shipping_min'] : 0;
    $ruleCurrency = mo_currency($rule['currency'] ?? $shop['currency'] ?? 'CDF');
    $shopCurrency = mo_currency($shop['currency'] ?? 'CDF');
    $freeMinInShopCurrency = $freeMin > 0 ? mo_convert_money($freeMin, $ruleCurrency, $shopCurrency) : 0;
    if ($freeMinInShopCurrency > 0 && (float)$shop['subtotal'] >= $freeMinInShopCurrency) $amount = 0;
    return [
        'rule_id' => (int)($rule['id'] ?? 0),
        'label' => $parts ? implode(' / ', $parts) : ($shop['name'] . ' - retrait ou livraison'),
        'country' => $country,
        'province' => $province,
        'city' => $city,
        'commune' => $commune,
        'quartier' => $quartier,
        'pickup_point' => $pickupPoint,
        'currency' => $ruleCurrency,
        'amount' => mo_money($amount),
        'rule_type' => mo_s($rule['rule_type'] ?? 'fixed'),
        'free_shipping_min' => $freeMin > 0 ? mo_money($freeMin) : null,
        'delivery_scope' => $quartier !== '' ? 'quartier' : ($commune !== '' ? 'commune' : ($city !== '' ? 'city' : ($country !== '' ? 'country' : 'pickup'))),
        'estimated_days_min' => isset($rule['estimated_days_min']) ? (int)$rule['estimated_days_min'] : null,
        'estimated_days_max' => isset($rule['estimated_days_max']) ? (int)$rule['estimated_days_max'] : null,
    ];
}

function mo_shipping_placeholder_payload(array $shop, string $label = ''): array {
    $resolvedLabel = trim($label) !== '' ? $label : ($shop['name'] . ' - livraison a confirmer');
    return [
        'rule_id' => 0,
        'label' => $resolvedLabel,
        'country' => '',
        'province' => '',
        'city' => '',
        'commune' => '',
        'quartier' => '',
        'pickup_point' => '',
        'currency' => mo_currency($shop['currency'] ?? 'CDF'),
        'amount' => 0.0,
        'rule_type' => 'manual',
        'free_shipping_min' => null,
        'delivery_scope' => 'manual',
        'estimated_days_min' => null,
        'estimated_days_max' => null,
    ];
}

/** Plans de livraison par boutique : {boutiqueId: {mode, rule_id, address_id | address}}. */
function mo_shop_plans($raw): array {
    if (is_string($raw)) {
        $raw = trim($raw);
        $raw = $raw === '' ? [] : json_decode($raw, true);
    }
    if (!is_array($raw)) return [];
    $plans = [];
    foreach ($raw as $key => $plan) {
        $bid = (int)$key;
        if ($bid > 0 && is_array($plan)) $plans[$bid] = $plan;
    }
    return $plans;
}

function mo_delivery_type($value): string {
    $type = strtoupper(preg_replace('/[^A-Z_]/', '_', mo_s($value)));
    if (in_array($type, ['HOME_DELIVERY', 'EXPRESS_DELIVERY', 'STORE_PICKUP', 'MIXED'], true)) return $type;
    if (in_array($type, ['PICKUP', 'RETRAIT', 'RETRAIT_BOUTIQUE', 'STORE', 'VENDOR_PICKUP', 'RETRAIT_VENDEUR'], true)) return 'STORE_PICKUP';
    if (in_array($type, ['EXPRESS', 'LIVRAISON_EXPRESS'], true)) return 'EXPRESS_DELIVERY';
    return 'HOME_DELIVERY';
}

function mo_store_pickup_quote(PDO $pdo, int $customerId, array $items, array $locationOverride = []): array {
    $location = mo_delivery_location($pdo, $customerId, $locationOverride);
    $shops = [];
    foreach ($items as $item) {
        $bid = (int)($item['boutique_id'] ?? 0);
        if ($bid <= 0) continue;
        if (!isset($shops[$bid])) {
            $store = function_exists('nf_store_pickup_store') ? nf_store_pickup_store($pdo, $bid) : ['name' => (string)$item['nom_boutique'], 'address' => '', 'phone' => ''];
            $shops[$bid] = [
                'boutique_id' => $bid,
                'name' => (string)($store['name'] ?: $item['nom_boutique']),
                'subtotal' => 0.0,
                'currency' => mo_currency($item['currency'] ?? 'CDF'),
                'store' => $store,
            ];
        }
        $shops[$bid]['subtotal'] += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    $details = [];
    foreach ($shops as $shop) {
        $label = 'Retrait gratuit chez ' . $shop['name'];
        $choice = [
            'rule_id' => 0,
            'label' => $label,
            'country' => '',
            'province' => '',
            'city' => '',
            'commune' => '',
            'quartier' => '',
            'pickup_point' => (string)($shop['store']['address'] ?? ''),
            'currency' => $shop['currency'],
            'amount' => 0.0,
            'rule_type' => 'store_pickup',
            'free_shipping_min' => 0,
            'delivery_scope' => 'store_pickup',
            'estimated_days_min' => 0,
            'estimated_days_max' => 0,
        ];
        $details[] = $shop + [
            'amount' => 0.0,
            'currency' => $shop['currency'],
            'rule_id' => 0,
            'zone_label' => $label,
            'delivery_scope' => 'store_pickup',
            'selected_manually' => true,
            'available_immediately' => true,
            'estimated_label' => 'Disponible immediatement',
            'choices' => [$choice],
        ];
    }
    return [
        'ready' => true,
        'code' => 'store_pickup_ready',
        'error' => null,
        'amount' => 0.0,
        'shops' => array_values($details),
        'location' => $location + ['pickup_point' => mo_s($location['pickup_point'] ?? '')],
        'available_locations' => ['countries' => [], 'provinces' => [], 'cities' => [], 'communes' => [], 'quartiers' => [], 'pickup_points' => []],
        'delivery_type' => 'STORE_PICKUP',
        'message' => 'Retrait en boutique gratuit. Presentez votre QR Code au vendeur apres paiement.',
    ];
}
function mo_delivery_quote(PDO $pdo, int $customerId, array $items, array $selectedRules = [], array $locationOverride = []): array {
    $location = mo_delivery_location($pdo, $customerId, $locationOverride);
    $shops = [];
    foreach ($items as $item) {
        $bid = (int)($item['boutique_id'] ?? 0);
        if ($bid <= 0) continue;
        if (!isset($shops[$bid])) {
            $shops[$bid] = [
                'boutique_id' => $bid,
                'name' => $item['nom_boutique'],
                'subtotal' => 0.0,
                'currency' => mo_currency($item['currency'] ?? 'CDF'),
            ];
        }
        $shops[$bid]['subtotal'] += (float)$item['unit_price'] * (int)$item['quantity'];
    }

    $total = 0.0;
    $details = [];
    $unavailableShops = [];
    $available = ['countries' => [], 'provinces' => [], 'cities' => [], 'communes' => [], 'quartiers' => [], 'pickup_points' => []];
    foreach ($shops as $shop) {
        $rules = mo_shipping_rules($pdo, (int)$shop['boutique_id']);
        if (!$rules) {
            $placeholder = mo_shipping_placeholder_payload($shop);
            $details[] = $shop + [
                'amount' => 0.0,
                'currency' => $placeholder['currency'],
                'rule_id' => 0,
                'zone_label' => 'Tarif confirmé par la boutique après la commande',
                'delivery_scope' => 'manual',
                'selected_manually' => false,
                'status' => 'to_confirm',
                'amount_pending' => true,
                'choices' => [],
            ];
            continue;
        }

        $country = mo_normalize_location((string)$location['country']);
        $province = mo_normalize_location((string)$location['province']);
        $city = mo_normalize_location((string)$location['city']);
        $commune = mo_normalize_location((string)$location['commune']);
        $quartier = mo_normalize_location((string)$location['quartier']);
        $compatibleRules = [];
        $allRules = [];
        foreach ($rules as $rule) {
            $ruleCountry = mo_normalize_location(mo_s($rule['joined_country_name'] ?? $rule['country_name'] ?? $rule['country'] ?? ''));
            $ruleProvince = mo_normalize_location(mo_s($rule['province_name'] ?? $rule['province'] ?? $rule['state'] ?? ''));
            $ruleCity = mo_normalize_location(mo_s($rule['joined_city_name'] ?? $rule['city_name'] ?? $rule['city'] ?? $rule['ville'] ?? ''));
            $ruleCommune = mo_normalize_location(mo_s($rule['joined_commune_name'] ?? $rule['commune_name'] ?? $rule['commune'] ?? ''));
            $ruleQuartier = mo_normalize_location(mo_s($rule['quartier_name'] ?? $rule['quartier'] ?? $rule['zone_name'] ?? ''));
            $compatible = true;
            $score = 0;
            foreach ([
                [$ruleCountry, $country, 100],
                [$ruleProvince, $province, 75],
                [$ruleCity, $city, 50],
                [$ruleCommune, $commune, 25],
                [$ruleQuartier, $quartier, 15],
            ] as [$ruleValue, $customerValue, $weight]) {
                if ($ruleValue === '') continue;
                if ($customerValue !== '' && $customerValue === $ruleValue) $score += $weight;
                elseif ($customerValue !== '') $compatible = false;
                else $score += 1;
            }
            $rule['_score'] = $score;
            $rule['_priority'] = array_sum(array_map(static fn($value) => $value !== '' ? 1 : 0, [$ruleCountry, $ruleProvince, $ruleCity, $ruleCommune, $ruleQuartier]));
            $allRules[] = $rule;
            if ($compatible) $compatibleRules[] = $rule;
        }

        $sortRules = static fn($a, $b) => ((int)$b['_score'] <=> (int)$a['_score'])
            ?: ((int)$b['_priority'] <=> (int)$a['_priority'])
            ?: ((int)$a['id'] <=> (int)$b['id']);
        usort($allRules, $sortRules);
        usort($compatibleRules, $sortRules);
        $recommended = $compatibleRules ?: $allRules;
        $selected = $recommended[0];
        $manual = false;
        $hasRequestedRule = array_key_exists((int)$shop['boutique_id'], $selectedRules);
        if ($hasRequestedRule) {
            $requestedRuleId = (int)$selectedRules[(int)$shop['boutique_id']];
            foreach ($allRules as $rule) {
                if ((int)($rule['id'] ?? 0) === $requestedRuleId) {
                    $selected = $rule;
                    $manual = true;
                    break;
                }
            }
        }

        $choices = array_values(array_map(static function ($rule) use ($shop) {
            $payload = mo_shipping_rule_payload($shop, $rule);
            $payload['original_amount'] = $payload['amount'];
            $payload['original_currency'] = $payload['currency'];
            $payload['amount'] = mo_convert_money((float)$payload['amount'], (string)$payload['currency'], (string)$shop['currency']);
            $payload['currency'] = mo_currency($shop['currency'] ?? 'CDF');
            return $payload;
        }, $allRules));
        foreach ($choices as $choice) {
            foreach ([
                'countries' => 'country',
                'provinces' => 'province',
                'cities' => 'city',
                'communes' => 'commune',
                'quartiers' => 'quartier',
                'pickup_points' => 'pickup_point',
            ] as $bucket => $field) {
                $value = mo_s($choice[$field] ?? '');
                if ($value !== '') $available[$bucket][$value] = $value;
            }
        }

        // Adresse connue mais hors des zones du fournisseur, sans choix explicite du client :
        // on ne facture pas le tarif d'une autre zone.
        $customerHasLocation = $country !== '' || $city !== '';
        if (!$compatibleRules && $customerHasLocation && !$manual) {
            $unavailableShops[] = (string)$shop['name'];
            $details[] = $shop + [
                'amount' => 0.0,
                'currency' => mo_currency($shop['currency'] ?? 'CDF'),
                'rule_id' => 0,
                'zone_label' => 'Ne livre pas encore à cette adresse',
                'delivery_scope' => 'unavailable',
                'selected_manually' => false,
                'status' => 'unavailable',
                'amount_pending' => false,
                'choices' => $choices,
            ];
            continue;
        }

        $selectedPayload = mo_shipping_rule_payload($shop, $selected);
        $selectedPayload['original_amount'] = $selectedPayload['amount'];
        $selectedPayload['original_currency'] = $selectedPayload['currency'];
        $selectedPayload['amount'] = mo_convert_money((float)$selectedPayload['amount'], (string)$selectedPayload['currency'], (string)$shop['currency']);
        $selectedPayload['currency'] = mo_currency($shop['currency'] ?? 'CDF');
        $amount = mo_money($selectedPayload['amount'] ?? 0);
        $total += $amount;
        $daysMin = $selectedPayload['estimated_days_min'];
        $daysMax = $selectedPayload['estimated_days_max'];
        $estimated = '';
        if ($daysMin !== null && $daysMax !== null && $daysMax > 0) {
            $estimated = $daysMin === $daysMax ? ($daysMin . ' jour' . ($daysMin > 1 ? 's' : '')) : ($daysMin . '–' . $daysMax . ' jours');
        } elseif ($daysMax !== null && $daysMax > 0) {
            $estimated = 'Sous ' . $daysMax . ' jour' . ($daysMax > 1 ? 's' : '');
        }
        $freeMin = $selectedPayload['free_shipping_min'] !== null
            ? mo_money(mo_convert_money((float)$selectedPayload['free_shipping_min'], (string)$selectedPayload['original_currency'], (string)$shop['currency']))
            : null;
        $details[] = $shop + [
            'amount' => $amount,
            'currency' => $selectedPayload['currency'],
            'rule_id' => (int)$selectedPayload['rule_id'],
            'zone_label' => $selectedPayload['label'],
            'delivery_scope' => $selectedPayload['delivery_scope'],
            'selected_manually' => $manual,
            'status' => 'ok',
            'amount_pending' => false,
            'is_free' => $amount <= 0.0,
            'free_shipping_min' => $freeMin,
            'estimated_label' => $estimated,
            'choices' => $choices,
        ];
    }

    foreach ($available as $key => $values) $available[$key] = array_values($values);
    $warningParts = [];
    if (mo_s($location['country'] ?? '') === '') {
        $warningParts[] = 'Choisissez votre pays et votre zone de livraison avant le paiement.';
    }
    foreach ($details as $shopDetail) {
        if (mo_s($shopDetail['delivery_scope'] ?? '') === 'manual') {
            $warningParts[] = 'Une boutique confirmera le tarif ou le point de retrait apres la commande.';
            break;
        }
    }
    if ($unavailableShops) {
        $where = trim(implode(', ', array_filter([mo_s($location['city'] ?? ''), mo_s($location['country'] ?? '')])));
        return [
            'ready' => false,
            'code' => 'zone_unavailable',
            'error' => implode(', ', array_unique($unavailableShops)) . ' ne livre pas encore ' . ($where !== '' ? 'à ' . $where : 'à cette adresse') . '. Choisissez une zone proposée ou le retrait en boutique.',
            'amount' => mo_money($total),
            'shops' => $details,
            'location' => $location,
            'available_locations' => $available,
        ];
    }
    return [
        'ready' => true,
        'code' => 'ok',
        'error' => $warningParts ? implode(' ', array_unique($warningParts)) : null,
        'amount' => mo_money($total),
        'shops' => $details,
        'location' => $location,
        'available_locations' => $available,
    ];
}

/** Adresse web du projet (http://hôte/…/KIMRAH) pour les photos. */
function mo_web_base(): string {
    $script = trim((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/nouru_/app/api_php/');
    $projectPath = $pos === false ? '' : rtrim(substr($script, 0, $pos), '/');
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') return $projectPath;
    $https = trim((string)($_SERVER['HTTPS'] ?? ''));
    return (($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http') . '://' . $host . $projectPath;
}

function mo_order_items(PDO $pdo, $paymentId): array {
    $st = $pdo->prepare('SELECT o.product_id, o.product_name, o.nom_boutique, o.size, o.color, o.quantity, o.unit_price, p.p_featured_photo FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? ORDER BY o.id ASC');
    $st->execute([$paymentId]);
    $items = [];
    require_once __DIR__ . '/_media_url.php';
    $base = mo_web_base();
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $items[] = [
            'image' => nouru_media_url((string)($r['p_featured_photo'] ?? ''), (string)($r['nom_boutique'] ?? ''), $base),
            'product_id' => (int)($r['product_id'] ?? 0),
            'name' => (string)($r['product_name'] ?? ''),
            'boutique_name' => (string)($r['nom_boutique'] ?? ''),
            'size' => (string)($r['size'] ?? ''),
            'color' => (string)($r['color'] ?? ''),
            'qty' => (int)($r['quantity'] ?? 0),
            'price' => mo_money($r['unit_price'] ?? 0),
        ];
    }
    return $items;
}

function mo_normalize_order(array $r, array $items): array {
    $amount = mo_money($r['paid_amount'] ?? 0);
    return [
        // Identifiant unique de la ligne : l'id vaut souvent 0, on prend alors commande + boutique.
        'id' => (int)($r['id'] ?? 0) > 0 ? (string)$r['id'] : (string)($r['payment_id'] ?? '') . '-' . preg_replace('/[^A-Za-z0-9]/', '', (string)($r['nom_boutique'] ?? '')),
        'payment_id' => (string)($r['payment_id'] ?? ''),
        'date' => (string)($r['payment_date'] ?? $r['date'] ?? ''),
        'client' => [
            'id' => (int)($r['customer_id'] ?? 0),
            'name' => (string)($r['customer_name'] ?? ''),
            'email' => (string)($r['customer_email'] ?? ''),
            'phone' => (string)($r['customer_phone'] ?? ''),
            'city' => (string)($r['customer_city'] ?? ''),
            'country' => (string)($r['customer_country'] ?? ''),
        ],
        'payment' => [
            'method' => (string)($r['payment_method'] ?? 'Mobile'),
            'status' => (string)($r['payment_status'] ?? 'Pending'),
            'ref' => (string)($r['txnid'] ?? ''),
            'total' => $amount,
            'currency' => 'FC',
            'fees' => 0,
            'net' => $amount,
        ],
        'shipping' => [
            'status' => (string)($r['shipping_status'] ?? 'Pending'),
            'tracking' => (string)($r['tracking_number'] ?? ''),
            'address' => (string)($r['shipping_address'] ?? ''),
        ],
        'status' => (string)($r['shipping_status'] ?? $r['payment_status'] ?? 'Pending'),
        'boutique' => (string)($r['nom_boutique'] ?? ''),
        'items' => $items,
    ];
}

function mo_coupon(PDO $pdo, string $code, int $customerId, float $subtotal, array $items): ?array {
    $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', $code));
    if ($code === '') return null;
    $codeColumn = nf_table_column_exists($pdo, 'tbl_coupons', 'code')
        ? 'code'
        : (nf_table_column_exists($pdo, 'tbl_coupons', 'coupon_code') ? 'coupon_code' : 'code');
    $where = ["UPPER(c.`$codeColumn`) = ?"];
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'status')) {
        $where[] = 'c.status = 1';
    } elseif (nf_table_column_exists($pdo, 'tbl_coupons', 'is_active')) {
        $where[] = 'c.is_active = 1';
    }
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'start_date')) {
        $where[] = '(c.start_date IS NULL OR c.start_date <= NOW())';
    }
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'end_date')) {
        $where[] = '(c.end_date IS NULL OR c.end_date >= NOW())';
    }
    $extensionSql = nf_table_exists($pdo, 'nouru_coupon_extensions')
        ? 'LEFT JOIN nouru_coupon_extensions e ON e.coupon_id = c.id'
        : 'LEFT JOIN (SELECT NULL AS coupon_id, NULL AS coupon_category, NULL AS affiliate_cust_id, NULL AS live_id, NULL AS target_customer_id, NULL AS target_segment, NULL AS affiliate_commission_rate) e ON 1 = 0';
    $st = $pdo->prepare("SELECT c.*, e.coupon_category, e.affiliate_cust_id, e.live_id, e.target_customer_id, e.target_segment, e.affiliate_commission_rate
        FROM tbl_coupons c
        $extensionSql
        WHERE " . implode(' AND ', $where) . "
        LIMIT 1");
    $st->execute([$code]);
    $coupon = $st->fetch(PDO::FETCH_ASSOC);
    if (!$coupon) throw new RuntimeException('Coupon invalide ou expire.');
    if ((int)($coupon['affiliate_cust_id'] ?? 0) > 0 && (int)$coupon['affiliate_cust_id'] === $customerId) {
        throw new RuntimeException('Ce code est le votre : partagez-le avec vos proches.');
    }
    $counterColumn = nf_coupon_counter_column($pdo);
    $usageCount = $counterColumn !== '' ? (int)($coupon[$counterColumn] ?? 0) : 0;
    if ((int)($coupon['usage_limit'] ?? 0) > 0 && $usageCount >= (int)$coupon['usage_limit']) {
        throw new RuntimeException('Ce coupon a atteint sa limite globale.');
    }
    $usageCustomerColumn = nf_coupon_usage_customer_column($pdo);
    $customerUsage = 0;
    if ($usageCustomerColumn !== '' && nf_table_exists($pdo, 'tbl_coupon_usage')) {
        $usageSt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ? AND `$usageCustomerColumn` = ?");
        $usageSt->execute([(int)$coupon['id'], $customerId]);
        $customerUsage = (int)$usageSt->fetchColumn();
    }
    if ((int)($coupon['per_user_limit'] ?? 0) > 0 && $customerUsage >= (int)$coupon['per_user_limit']) throw new RuntimeException('Vous avez deja utilise ce coupon au maximum autorise.');
    if ((int)($coupon['target_customer_id'] ?? 0) > 0 && (int)$coupon['target_customer_id'] !== $customerId) throw new RuntimeException('Ce coupon est reserve a un autre client.');
    // Base du coupon : seulement les articles de SA boutique (et de ses produits choisis, le cas échéant).
    $scope = cr_coupon_base($pdo, $coupon, $items);
    if ($scope['base'] <= 0) throw new RuntimeException('Ce coupon ne concerne pas les produits du panier.');
    if ($scope['base'] < (float)($coupon['min_order_amount'] ?? 0)) throw new RuntimeException('Montant minimum du coupon non atteint.');
    $boutiqueId = (int)($coupon['boutique_id'] ?? 0);
    $group = strtolower(nf_s($coupon['target_group'] ?? 'all'));
    if ($group === 'followers' && $boutiqueId > 0) {
        $follow = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
        $follow->execute([$customerId, $boutiqueId]);
        if (!$follow->fetchColumn()) throw new RuntimeException('Ce coupon est reserve aux abonnes de la boutique.');
    }
    if ($group === 'birthday') {
        $birthday = $pdo->prepare('SELECT COALESCE(date_of_birth, birthday) FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $birthday->execute([$customerId]);
        $date = nf_s($birthday->fetchColumn());
        if ($date === '' || date('m-d', strtotime($date)) !== date('m-d')) throw new RuntimeException('Ce coupon est réservé au jour de votre anniversaire.');
    }
    if ($group === 'new_customers') {
        // Nouveau client = aucune commande payée auparavant (statuts lus par of_is_paid : Payé, Paid, Completed…).
        $orders = $pdo->prepare('SELECT payment_status FROM tbl_payment WHERE customer_id = ? ORDER BY payment_date DESC LIMIT 200');
        $orders->execute([$customerId]);
        foreach ($orders->fetchAll(PDO::FETCH_COLUMN) ?: [] as $status) {
            if (of_is_paid((string)$status)) throw new RuntimeException('Ce coupon est réservé aux nouveaux clients (premier achat).');
        }
    }
    $coupon['discount_applied'] = min(round($subtotal, 2), cr_coupon_discount($coupon, (float)$scope['base']));
    $coupon['discount_base'] = (float)$scope['base'];
    return $coupon;
}

function mo_resolve_affiliate_code(PDO $pdo, int $customerId, string $providedCode, ?array $coupon): string {
    $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', $providedCode));
    if ($code !== '') return $code;
    if ((int)($coupon['affiliate_cust_id'] ?? 0) > 0) {
        $st = $pdo->prepare("SELECT affiliate_code FROM nouru_affiliate_profiles WHERE cust_id = ? AND status = 'active' LIMIT 1");
        $st->execute([(int)$coupon['affiliate_cust_id']]);
        $code = nf_s($st->fetchColumn());
        if ($code !== '') return $code;
    }
    $st = $pdo->prepare('SELECT affiliate_code FROM nouru_affiliate_attributions WHERE customer_id = ? AND expires_at > NOW() AND consumed_payment_id IS NULL ORDER BY id DESC LIMIT 1');
    $st->execute([$customerId]);
    return strtoupper(nf_s($st->fetchColumn()));
}

function mo_shop_subtotals(array $items): array {
    $shops = [];
    foreach ($items as $item) {
        $bid = (int)($item['boutique_id'] ?? 0);
        if ($bid <= 0) continue;
        if (!isset($shops[$bid])) {
            $shops[$bid] = [
                'boutique_id' => $bid,
                'name' => (string)($item['nom_boutique'] ?? ''),
                'currency' => mo_currency($item['currency'] ?? 'CDF'),
                'subtotal' => 0.0,
            ];
        }
        $shops[$bid]['subtotal'] += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    foreach ($shops as &$shop) {
        $shop['subtotal'] = mo_money($shop['subtotal']);
    }
    unset($shop);
    return array_values($shops);
}

function mo_quote_checkout(PDO $pdo, int $customerId, array $items, string $couponCode = '', int $loyaltyPoints = 0, int $loyaltyBoutiqueId = 0, array $selectedShippingRules = [], array $locationOverride = [], string $deliveryType = 'HOME_DELIVERY', array $shopPlans = []): array {
    $orderCurrency = mo_quote_currency($items);
    $items = mo_items_in_currency($items, $orderCurrency);
    $subtotal = 0.0;
    foreach ($items as $item) $subtotal += (float)$item['unit_price'] * (int)$item['quantity'];
    $subtotal = mo_money($subtotal);
    $deliveryType = mo_delivery_type($deliveryType);
    if ($shopPlans) {
        // Nouveau checkout : une décision (retrait / livraison + adresse + zone) par boutique.
        $delivery = dp_quote_plans($pdo, $items, $shopPlans, mo_delivery_location($pdo, $customerId, $locationOverride), $orderCurrency, $customerId);
        $deliveryType = (string)$delivery['delivery_type'];
    } else {
        $delivery = $deliveryType === 'STORE_PICKUP'
            ? mo_store_pickup_quote($pdo, $customerId, $items, $locationOverride)
            : mo_delivery_quote($pdo, $customerId, $items, $selectedShippingRules, $locationOverride);
    }

    $coupon = null;
    $couponDiscount = 0.0;
    if ($couponCode !== '') {
        $coupon = mo_coupon($pdo, $couponCode, $customerId, $subtotal, $items);
        $couponDiscount = mo_money($coupon['discount_applied'] ?? 0);
    } elseif ($customerId > 0) {
        // Sans code : la réduction automatique la plus avantageuse des boutiques du panier (mêmes contrôles qu'un code).
        foreach (cr_auto_coupon_codes($pdo, array_map(static fn($i) => (int)($i['boutique_id'] ?? 0), $items)) as $autoCode) {
            try {
                $candidate = mo_coupon($pdo, $autoCode, $customerId, $subtotal, $items);
            } catch (Throwable $ignore) {
                continue;
            }
            if ($candidate && (float)($candidate['discount_applied'] ?? 0) > $couponDiscount) {
                $coupon = $candidate;
                $coupon['automatic'] = true;
                $couponDiscount = mo_money($candidate['discount_applied'] ?? 0);
            }
        }
    }

    $shopSubtotals = mo_shop_subtotals($items);
    $loyaltyOptions = [];
    foreach ($shopSubtotals as $shop) {
        $preview = nf_loyalty_preview($pdo, $customerId, (int)$shop['boutique_id'], (float)$shop['subtotal'], 0);
        $loyaltyOptions[] = [
            'boutique_id' => (int)$shop['boutique_id'],
            'name' => (string)$shop['name'],
            'currency' => (string)$shop['currency'],
            'subtotal' => mo_money($shop['subtotal']),
            'available_points' => (int)($preview['available_points'] ?? 0),
            'points_per_currency' => (float)($preview['points_per_currency'] ?? 1),
            'max_discount' => mo_money($preview['discount_amount'] ?? 0),
        ];
    }

    $loyaltyPreview = ['boutique_id' => 0, 'points_to_use' => 0, 'available_points' => 0, 'discount_amount' => 0.0, 'points_per_currency' => 1.0];
    if ($loyaltyBoutiqueId > 0 && $loyaltyPoints > 0) {
        $targetShop = null;
        foreach ($shopSubtotals as $shop) {
            if ((int)$shop['boutique_id'] === $loyaltyBoutiqueId) {
                $targetShop = $shop;
                break;
            }
        }
        if ($targetShop) {
            $loyaltyPreview = nf_loyalty_preview($pdo, $customerId, $loyaltyBoutiqueId, (float)$targetShop['subtotal'], $loyaltyPoints);
            $loyaltyPreview['boutique_id'] = $loyaltyBoutiqueId;
        }
    }

    $shippingAmount = !empty($delivery['ready']) ? mo_money($delivery['amount'] ?? 0) : 0.0;
    $discountTotal = mo_money($couponDiscount + (float)($loyaltyPreview['discount_amount'] ?? 0));
    return [
        'subtotal' => $subtotal,
        'delivery_type' => $deliveryType,
        'shipping' => $delivery,
        'shipping_amount' => $shippingAmount,
        'coupon' => $coupon ? [
            'id' => (int)($coupon['id'] ?? 0),
            'code' => $coupon['code'] ?? $coupon['coupon_code'] ?? '',
            'discount_amount' => $couponDiscount,
            'target_group' => $coupon['target_group'] ?? 'all',
            'boutique_id' => (int)($coupon['boutique_id'] ?? 0),
            'affiliate_cust_id' => (int)($coupon['affiliate_cust_id'] ?? 0),
            'automatic' => !empty($coupon['automatic']),
            'description' => (string)($coupon['description'] ?? ''),
        ] : null,
        'loyalty' => $loyaltyPreview,
        'loyalty_options' => $loyaltyOptions,
        'shop_subtotals' => $shopSubtotals,
        'discount_total' => $discountTotal,
        'total' => mo_money(max(0, $subtotal - $discountTotal) + $shippingAmount),
        'currency' => $orderCurrency,
        'items' => $items,
    ];
}

$input = mo_input();
$action = strtolower(mo_s($input['action'] ?? $_GET['action'] ?? 'list'));

try {
    $customerId = mo_customer_id();
    if ($customerId <= 0) mo_json(['success' => false, 'error' => 'Session requise'], 401);

    if ($action === 'cart_quote') {
        $items = mo_cart_items($pdo);
        try {
            $shippingSelections = mo_shipping_selection_map($input['shipping_rule_ids'] ?? $_GET['shipping_rule_ids'] ?? []);
            $deliveryOverride = mo_delivery_override(array_merge($_GET, $input));
            $deliveryType = mo_delivery_type($input['delivery_type'] ?? $_GET['delivery_type'] ?? 'HOME_DELIVERY');
            $quote = mo_quote_checkout(
                $pdo,
                $customerId,
                $items,
                mo_s($input['coupon_code'] ?? $_GET['coupon_code'] ?? ''),
                max(0, (int)($input['loyalty_points'] ?? $_GET['loyalty_points'] ?? 0)),
                max(0, (int)($input['loyalty_boutique_id'] ?? $_GET['loyalty_boutique_id'] ?? 0)),
                $shippingSelections,
                $deliveryOverride,
                $deliveryType,
                mo_shop_plans($input['shop_plans'] ?? $_GET['shop_plans'] ?? [])
            );
            mo_json(['success' => true] + $quote);
        } catch (Throwable $e) {
            mo_json(['success' => false, 'error' => $e->getMessage() ?: 'quote_error'], 422);
        }
    }

    if ($action === 'invoice') {
        $paymentId = mo_s($input['payment_id'] ?? $_GET['payment_id'] ?? '');
        if ($paymentId === '') mo_json(['success' => false, 'error' => 'RÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©fÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©rence de commande requise.'], 422);
        $check = $pdo->prepare('SELECT payment_id FROM tbl_payment WHERE payment_id = ? AND customer_id = ? LIMIT 1');
        $check->execute([$paymentId, $customerId]);
        if (!$check->fetchColumn()) mo_json(['success' => false, 'error' => 'Commande introuvable.'], 404);
        $invoice = nf_generate_basic_invoice($pdo, $paymentId);
        if (!$invoice) mo_json(['success' => false, 'error' => 'Facture indisponible.'], 404);
        $path = mo_s($invoice['pdf_path'] ?? '');
        mo_json([
            'success' => true,
            'invoice' => $invoice,
            'pdf_url' => $path !== '' ? mo_app_base_url() . '/' . ltrim($path, '/') : null,
        ]);
    }

    if (in_array($action, ['request_return', 'request_refund'], true)) {
        if (!nf_table_exists($pdo, 'nouru_return_requests')) {
            mo_json(['success' => false, 'error' => 'Migration retours/remboursements requise.'], 503);
        }
        $paymentId = mo_s($input['payment_id'] ?? '');
        $orderLineId = max(0, (int)($input['order_line_id'] ?? 0));
        $productId = max(0, (int)($input['product_id'] ?? 0));
        $reason = substr(mo_s($input['reason'] ?? ''), 0, 1200);
        $requestType = $action === 'request_refund' ? 'refund' : 'return';
        if ($paymentId === '') mo_json(['success' => false, 'error' => 'RÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©fÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©rence de commande requise.'], 422);
        if ($reason === '') mo_json(['success' => false, 'error' => 'Expliquez briÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¨vement la demande.'], 422);

        $orderCheck = $pdo->prepare('SELECT payment_id, paid_amount, currency FROM tbl_payment WHERE payment_id = ? AND customer_id = ? LIMIT 1');
        $orderCheck->execute([$paymentId, $customerId]);
        $payment = $orderCheck->fetch(PDO::FETCH_ASSOC);
        if (!$payment) mo_json(['success' => false, 'error' => 'Commande introuvable.'], 404);

        $line = null;
        if ($orderLineId > 0 || $productId > 0) {
            $lineSql = 'SELECT o.*, b.id AS boutique_id FROM tbl_order o LEFT JOIN tbl_boutiques b ON b.nom_boutique = o.nom_boutique WHERE o.payment_id = ?';
            $params = [$paymentId];
            if ($orderLineId > 0) {
                $lineSql .= ' AND o.id = ?';
                $params[] = $orderLineId;
            } elseif ($productId > 0) {
                $lineSql .= ' AND o.product_id = ?';
                $params[] = $productId;
            }
            $lineSql .= ' LIMIT 1';
            $lineSt = $pdo->prepare($lineSql);
            $lineSt->execute($params);
            $line = $lineSt->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$line) mo_json(['success' => false, 'error' => 'Ligne de commande introuvable.'], 404);
        }

        $amount = $line ? mo_money((float)($line['unit_price'] ?? 0) * max(1, (int)($line['quantity'] ?? 1))) : mo_money($payment['paid_amount'] ?? 0);
        $pdo->beginTransaction();
        $insert = $pdo->prepare("INSERT INTO nouru_return_requests
            (payment_id, customer_id, boutique_id, order_line_id, product_id, request_type, status, amount, currency, reason)
            VALUES (?,?,?,?,?,?, 'requested', ?, ?, ?)
            ON DUPLICATE KEY UPDATE reason = VALUES(reason), amount = VALUES(amount), status = 'requested', requested_at = NOW()");
        $insert->execute([
            $paymentId,
            $customerId,
            $line ? ((int)($line['boutique_id'] ?? 0) ?: null) : null,
            $line ? (int)($line['id'] ?? 0) : null,
            $line ? (int)($line['product_id'] ?? 0) : ($productId ?: null),
            $requestType,
            $amount,
            strtoupper(mo_s($payment['currency'] ?? 'CDF')) ?: 'CDF',
            $reason,
        ]);
        $statusColumn = $requestType === 'refund' ? 'refund_status' : 'return_status';
        mo_update($pdo, 'tbl_payment', [$statusColumn => 'requested'], 'payment_id = ? AND customer_id = ?', [$paymentId, $customerId]);
        mo_update($pdo, 'tbl_payment_boutique', [$statusColumn => 'requested'], 'payment_id = ?', [$paymentId]);
        $pdo->commit();
        mo_json([
            'success' => true,
            'message' => $requestType === 'refund' ? 'Demande de remboursement envoyÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©e.' : 'Demande de retour envoyÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©e.',
            'status' => 'requested',
        ]);
    }

    if ($action === 'create_order') {
        if (!mo_vendor_can_buy($pdo, $customerId)) {
            mo_json([
                'success' => false,
                'error' => "Activez le mode achat dans votre profil fournisseur avant de passer une commande.",
                'code' => 'buyer_mode_required',
            ], 403);
        }
        $items = mo_cart_items($pdo);
        if (!$items) mo_json(['success' => false, 'error' => 'Votre panier est vide.'], 422);
        foreach ($items as $it) {
            if (!empty($it['shop_pending'])) {
                mo_json(['success' => false, 'error' => $it['product_name'] . " n'est plus disponible : la boutique est en attente de validation.", 'code' => 'shop_pending'], 409);
            }
            if ($it['quantity'] > $it['stock']) {
                mo_json(['success' => false, 'error' => 'Stock insuffisant pour ' . $it['product_name']], 409);
            }
        }

        $customer = mo_customer();
        $paymentId = time() . random_int(100, 999);
        $paymentDate = date('Y-m-d H:i:s');
        $method = mo_s($input['payment_method'] ?? 'Mobile Money');
        // Minuscules et accents retirés AVANT le nettoyage : « Wallet NOURU » → wallet_nouru, « Points fidélité » → points_fidelite.
        $methodKey = strtr(mb_strtolower($method, 'UTF-8'), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']);
        $methodKey = trim((string)preg_replace('/[^a-z0-9]+/', '_', $methodKey), '_');
        $isCod = in_array($methodKey, ['cod', 'cash_on_delivery', 'paiement_a_la_livraison', 'paiement_livraison'], true);
        $isWallet = in_array($methodKey, ['wallet', 'wallet_nouru', 'nouru_wallet'], true);
        $isPointsOnly = in_array($methodKey, ['points', 'points_fidelite', 'points_fidelite_nouru', 'fidelite'], true);
        $initialPaymentStatus = 'En attente';
        $transactionInfo = mo_s($input['transaction_info'] ?? $input['note'] ?? 'Commande mobile NOURU');
        $requestedLoyaltyPoints = max(0, (int)($input['loyalty_points'] ?? 0));
        $requestedLoyaltyBoutiqueId = max(0, (int)($input['loyalty_boutique_id'] ?? 0));
        $shippingSelections = mo_shipping_selection_map($input['shipping_rule_ids'] ?? []);
        $deliveryOverride = mo_delivery_override($input);
        $deliveryType = mo_delivery_type($input['delivery_type'] ?? 'HOME_DELIVERY');
        $shopPlans = mo_shop_plans($input['shop_plans'] ?? []);
        $quote = mo_quote_checkout($pdo, $customerId, $items, mo_s($input['coupon_code'] ?? ''), $requestedLoyaltyPoints, $requestedLoyaltyBoutiqueId, $shippingSelections, $deliveryOverride, $deliveryType, $shopPlans);
        if ($shopPlans) $deliveryType = (string)($quote['delivery_type'] ?? $deliveryType);
        $subtotal = mo_money($quote['subtotal'] ?? 0);
        $delivery = $quote['shipping'] ?? [];
        if (empty($delivery['ready'])) {
            mo_json(['success' => false, 'error' => $delivery['error'] ?? 'Livraison indisponible.', 'code' => $delivery['code'] ?? 'delivery_unavailable', 'shipping' => $delivery], 422);
        }
        $shippingLocation = is_array($delivery['location'] ?? null) ? $delivery['location'] : [];
        $shippingAddress = mo_s($input['shipping_address'] ?? $shippingLocation['address'] ?? $customer['cust_address'] ?? '');
        if ($shopPlans) {
            $lines = [];
            foreach (($delivery['shops'] ?? []) as $d) {
                if (($d['mode'] ?? '') === 'delivery' && is_array($d['address'] ?? null)) $lines[dp_address_line($d['address'])] = true;
            }
            $shippingAddress = count($lines) === 1 ? (string)array_key_first($lines) : (count($lines) > 1 ? 'Plusieurs adresses de livraison (une par boutique)' : 'Retrait en boutique');
        }
        $shippingAmount = mo_money($quote['shipping_amount'] ?? $delivery['amount'] ?? 0);
        $financeReady = nf_table_exists($pdo, 'nouru_affiliate_profiles') && nf_table_exists($pdo, 'nouru_wallets');
        $coupon = $quote['coupon'] ?? null;
        $loyalty = $quote['loyalty'] ?? null;
        if ((int)($loyalty['points_to_use'] ?? 0) > 0 && !$financeReady) {
            throw new RuntimeException('Migration affiliation/wallet requise avant utilisation des points de fidelite.');
        }
        $discount = mo_money($quote['discount_total'] ?? 0);
        $total = mo_money(max(0, $subtotal - $discount) + $shippingAmount);
        $orderCurrency = strtoupper((string)($quote['currency'] ?? 'CDF')) ?: 'CDF';
        $orderItems = is_array($quote['items'] ?? null) ? $quote['items'] : mo_items_in_currency($items, $orderCurrency);
        $isPointsOnly = $isPointsOnly && $total <= 0.001;
        $initialPaymentStatus = $isCod ? 'Paiement Ã  la livraison' : (($isWallet || $isPointsOnly) ? 'PayÃ©' : 'En attente');
        if ($isWallet && function_exists('nf_wallet_user_enabled') && !nf_wallet_user_enabled($pdo, $customerId)) {
            mo_json(['success' => false, 'error' => 'Votre Wallet Nourú est désactivé. Réactivez-le depuis votre profil ou choisissez un autre moyen de paiement.'], 409);
        }
        if ($isWallet && !$financeReady) {
            throw new RuntimeException('Migration wallet requise avant paiement avec Wallet NOURU.');
        }
        $affiliateCode = $financeReady ? mo_resolve_affiliate_code($pdo, $customerId, mo_s($input['affiliate_code'] ?? $input['ref'] ?? ''), $coupon) : '';
        $reservationExpiresAt = nf_order_reservation_expiry();
        $orderSnapshot = json_encode([
            'items' => array_map(static fn($item) => [
                'product_id' => (int)$item['product_id'],
                'name' => (string)$item['product_name'],
                'boutique_id' => (int)$item['boutique_id'],
                'boutique' => (string)$item['nom_boutique'],
                'quantity' => (int)$item['quantity'],
                'unit_price' => mo_money($item['unit_price']),
                'currency' => (string)($item['currency'] ?? 'CDF'),
                'original_unit_price' => mo_money($item['original_unit_price'] ?? $item['unit_price']),
                'original_currency' => (string)($item['original_currency'] ?? $item['currency'] ?? 'CDF'),
                'size' => (string)$item['size'],
                'color' => (string)$item['color'],
            ], $orderItems),
            'quote' => $quote,
            'location' => $shippingLocation,
            'delivery_type' => $deliveryType,
            'currency' => $orderCurrency,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        nf_ensure_commerce_runtime_schema($pdo);
        $pdo->beginTransaction();
        mo_insert($pdo, 'tbl_payment', [
            'customer_id' => $customerId,
            'customer_name' => $customer['cust_name'] ?? $customer['name'] ?? '',
            'customer_email' => $customer['cust_email'] ?? $customer['email'] ?? '',
            'payment_date' => $paymentDate,
            'date' => $paymentDate,
            'txnid' => '',
            'paid_amount' => $total,
            'card_number' => '',
            'card_cvv' => '',
            'card_month' => '',
            'card_year' => '',
            'bank_transaction_info' => $transactionInfo,
            'payment_method' => $method,
            'payment_status' => $initialPaymentStatus,
            'shipping_status' => 'En attente',
            'payment_id' => $paymentId,
            'currency' => $orderCurrency,
            'shipping_amount' => $shippingAmount,
            'shipping_address' => $shippingAddress,
            'shipping_country' => mo_s($shippingLocation['country'] ?? ''),
            'shipping_province' => mo_s($shippingLocation['province'] ?? ''),
            'shipping_city' => mo_s($shippingLocation['city'] ?? ''),
            'shipping_commune' => mo_s($shippingLocation['commune'] ?? ''),
            'shipping_quartier' => mo_s($shippingLocation['quartier'] ?? ''),
            'pickup_point' => mo_s($shippingLocation['pickup_point'] ?? ''),
            'delivery_type' => $deliveryType,
            'pickup_status' => $deliveryType === 'STORE_PICKUP' ? 'pending_payment' : null,
            'pickup_boutique_id' => $deliveryType === 'STORE_PICKUP' ? (int)(($quote['shop_subtotals'][0]['boutique_id'] ?? 0)) : null,
            'order_summary_json' => $orderSnapshot,
        ]);

        $byShop = [];
        foreach ($orderItems as $it) {
            $shop = $it['nom_boutique'] !== '' ? $it['nom_boutique'] : 'Boutique';
            if (!isset($byShop[$shop])) $byShop[$shop] = ['subtotal' => 0.0, 'boutique_id' => (int)($it['boutique_id'] ?? 0), 'product_id' => (int)$it['product_id'], 'order_id' => null, 'shipping' => 0.0];
            $byShop[$shop]['subtotal'] += $it['unit_price'] * $it['quantity'];

            $orderLineId = mo_insert($pdo, 'tbl_order', [
                'user_id' => $customerId,
                'product_id' => $it['product_id'],
                'nom_boutique' => $shop,
                'product_name' => $it['product_name'],
                'size' => $it['size'],
                'color' => $it['color'],
                'quantity' => $it['quantity'],
                'unit_price' => $it['unit_price'],
                'currency' => $orderCurrency,
                'payment_id' => $paymentId,
                'live_id' => !empty($it['live_id']) ? (int)$it['live_id'] : null,
            ]);
            if (!empty($it['live_id'])) $byShop[$shop]['live_id'] = (int)$it['live_id'];
            if (!$byShop[$shop]['order_id']) $byShop[$shop]['order_id'] = $orderLineId;
            nf_reserve_product_stock($pdo, (string)$paymentId, $customerId, $it + ['order_line_id' => $orderLineId], $reservationExpiresAt, [
                'product_name' => $it['product_name'],
                'boutique_name' => $shop,
            ]);
        }

        foreach ($byShop as $shop => &$shopData) {
            $boutiqueId = (int)($shopData['boutique_id'] ?? 0);
            $shopData['boutique_id'] = $boutiqueId;
            foreach (($delivery['shops'] ?? []) as $deliveryShop) {
                if ((int)($deliveryShop['boutique_id'] ?? 0) === $boutiqueId) {
                    $shopData['shipping'] = mo_money($deliveryShop['amount'] ?? 0);
                    break;
                }
            }
            $shopShare = $subtotal > 0 ? ((float)$shopData['subtotal'] / $subtotal) : 0;
            $shopDiscount = round($discount * $shopShare, 2);
            $shopTotal = max(0, (float)$shopData['subtotal'] - $shopDiscount) + (float)$shopData['shipping'];
            // Mode, adresse et zone propres à cette boutique (nouveau checkout), sinon valeurs globales héritées.
            $shopDelivery = null;
            foreach (($delivery['shops'] ?? []) as $deliveryShop) {
                if ((int)($deliveryShop['boutique_id'] ?? 0) === $boutiqueId) { $shopDelivery = $deliveryShop; break; }
            }
            $shopType = $deliveryType;
            $shopLocation = $shippingLocation;
            $shopAddressLine = $shippingAddress;
            if ($shopPlans && $shopDelivery) {
                $shopType = ($shopDelivery['mode'] ?? 'delivery') === 'pickup' ? 'STORE_PICKUP' : 'HOME_DELIVERY';
                $sa = is_array($shopDelivery['address'] ?? null) ? $shopDelivery['address'] : [];
                if ($shopType === 'HOME_DELIVERY') {
                    $shopLocation = ['country' => $sa['country'] ?? '', 'province' => $sa['province'] ?? '', 'city' => $sa['city'] ?? '', 'commune' => $sa['commune'] ?? '', 'quartier' => $sa['quartier'] ?? '', 'pickup_point' => ''];
                    $shopAddressLine = dp_address_line($sa);
                } else {
                    $shopLocation = ['country' => '', 'province' => '', 'city' => '', 'commune' => '', 'quartier' => '', 'pickup_point' => (string)($shopDelivery['store']['address'] ?? '')];
                    $shopAddressLine = 'Retrait en boutique';
                }
            }
            mo_insert($pdo, 'tbl_payment_boutique', [
                'boutique_id' => $boutiqueId ?: null,
                'nom_boutique' => $shop,
                'customer_id' => $customerId,
                'customer_name' => $customer['cust_name'] ?? $customer['name'] ?? '',
                'customer_email' => $customer['cust_email'] ?? $customer['email'] ?? '',
                'customer_phone' => $customer['cust_phone'] ?? '',
                'payment_date' => $paymentDate,
                'date' => $paymentDate,
                'txnid' => '',
                'paid_amount' => mo_money($shopTotal),
                'card_number' => '',
                'card_cvv' => '',
                'card_month' => '',
                'card_year' => '',
                'bank_transaction_info' => $transactionInfo,
                'payment_method' => $method,
                'payment_status' => $initialPaymentStatus,
                'shipping_status' => 'En attente',
                'payment_id' => $paymentId,
                'currency' => $orderCurrency,
                'shipping_amount' => (float)$shopData['shipping'],
                'delivery_type' => $shopType,
                'pickup_status' => $shopType === 'STORE_PICKUP' ? 'pending_payment' : null,
                'shipping_country' => mo_s($shopLocation['country'] ?? ''),
                'shipping_province' => mo_s($shopLocation['province'] ?? ''),
                'shipping_city' => mo_s($shopLocation['city'] ?? ''),
                'shipping_commune' => mo_s($shopLocation['commune'] ?? ''),
                'shipping_quartier' => mo_s($shopLocation['quartier'] ?? ''),
                'pickup_point' => mo_s($shopLocation['pickup_point'] ?? ''),
                'shipping_address' => $shopAddressLine,
                'order_id' => $paymentId,
                'source' => !empty($shopData['live_id']) ? 'live' : 'site',
                'live_id' => !empty($shopData['live_id']) ? (int)$shopData['live_id'] : null,
            ]);
        }
        unset($shopData);
        // Achat fait depuis un live : compté dans l'activité du live et annoncé aux spectateurs (preuve sociale).
        // Jamais bloquant pour la commande.
        foreach ($byShop as $liveShop) {
            $liveOrderId = (int)($liveShop['live_id'] ?? 0);
            if ($liveOrderId <= 0) continue;
            try {
                if (nf_table_exists($pdo, 'nouru_live_activity')) {
                    $pdo->prepare('INSERT INTO nouru_live_activity (live_id, user_id, event_type, product_id, value) VALUES (?,?,?,?,?)')
                        ->execute([$liveOrderId, $customerId ?: null, 'purchase', (int)($liveShop['product_id'] ?? 0) ?: null, (float)($liveShop['subtotal'] ?? 0)]);
                }
                if (nf_table_exists($pdo, 'nouru_live_comments')) {
                    $who = $pdo->prepare('SELECT cust_name FROM tbl_customer WHERE cust_id = ? LIMIT 1');
                    $who->execute([$customerId]);
                    $first = trim((string)(preg_split('/\s+/u', trim((string)$who->fetchColumn()))[0] ?? '')) ?: 'Un client';
                    $pname = $pdo->prepare('SELECT p_name FROM tbl_product WHERE p_id = ? LIMIT 1');
                    $pname->execute([(int)($liveShop['product_id'] ?? 0)]);
                    $productName = (string)($pname->fetchColumn() ?: 'un produit');
                    $pdo->prepare('INSERT INTO nouru_live_comments (live_id, user_id, message) VALUES (?,?,?)')
                        ->execute([$liveOrderId, $customerId ?: null, $first . ' vient de commander ' . $productName . ' en direct'
                            . (function_exists('nouru_live_stock_phrase') ? nouru_live_stock_phrase($pdo, $liveOrderId, (int)($liveShop['product_id'] ?? 0)) : '') . '.']);
                }
            } catch (Throwable $e) {
                error_log('live purchase activity: ' . $e->getMessage());
            }
        }
        if ($shopPlans) dp_create_shipments($pdo, (string)$paymentId, $customerId, $delivery);

        if ($coupon && (int)($coupon['id'] ?? 0) > 0) {
            nf_reserve_coupon($pdo, (string)$paymentId, $customerId, (int)$coupon['id'], (float)($coupon['discount_amount'] ?? 0), $reservationExpiresAt, [
                'code' => $coupon['code'] ?? '',
                'target_group' => $coupon['target_group'] ?? 'all',
            ]);
        }

        if ((int)($loyalty['points_to_use'] ?? 0) > 0 && (int)($loyalty['boutique_id'] ?? 0) > 0) {
            nf_reserve_loyalty_points(
                $pdo,
                (string)$paymentId,
                $customerId,
                (int)$loyalty['boutique_id'],
                (int)$loyalty['points_to_use'],
                (float)($loyalty['discount_amount'] ?? 0),
                $reservationExpiresAt,
                ['points_per_currency' => (float)($loyalty['points_per_currency'] ?? 1)]
            );
        }

        $commissions = [];
        if ($financeReady && $affiliateCode !== '') {
            foreach ($byShop as $shopData) {
                if ((int)$shopData['boutique_id'] <= 0) continue;
                $shopShare = $subtotal > 0 ? ((float)$shopData['subtotal'] / $subtotal) : 0;
                $commissionBase = round(max(0, $subtotal - $discount) * $shopShare, 2);
                $commission = nf_create_pending_commission(
                    $pdo,
                    (string)$paymentId,
                    $customerId,
                    $affiliateCode,
                    (int)$shopData['boutique_id'],
                    (int)$shopData['product_id'],
                    $shopData['order_id'] ? (int)$shopData['order_id'] : null,
                    $commissionBase,
                    $orderCurrency,
                    $coupon && (int)($coupon['affiliate_cust_id'] ?? 0) > 0 ? 'coupon' : 'link',
                    $coupon ? (int)$coupon['id'] : null
                );
                if ($commission) $commissions[] = $commission;
            }
            $pdo->prepare('UPDATE nouru_affiliate_attributions SET consumed_payment_id = ? WHERE customer_id = ? AND affiliate_code = ? AND consumed_payment_id IS NULL AND expires_at > NOW()')
                ->execute([(string)$paymentId, $customerId, $affiliateCode]);
        }

        $codResources = null;
        $walletResources = null;
        $pointsResources = null;
        $pickupTickets = [];
        if ($isCod) {
            $codResources = [
                'stock_reservations' => nf_consume_product_reservations($pdo, (string)$paymentId),
                'coupon_reservations' => nf_consume_coupon_reservations($pdo, (string)$paymentId),
                'loyalty_reservations' => nf_consume_loyalty_point_reservations($pdo, (string)$paymentId),
                'invoice' => nf_generate_basic_invoice($pdo, (string)$paymentId),
            ];
            mo_update($pdo, 'tbl_payment', ['cod_confirmed_at' => $paymentDate], 'payment_id = ? AND customer_id = ?', [$paymentId, $customerId]);
            mo_update($pdo, 'tbl_payment_boutique', ['cod_confirmed_at' => $paymentDate], 'payment_id = ?', [$paymentId]);
        }
        if ($isWallet) {
            nf_wallet_post($pdo, $customerId, $orderCurrency, 'order_payment', 'available', -$total, 0, 'payment', (string)$paymentId, 'order:wallet:' . $paymentId, 'Paiement commande ' . $paymentId, [
                'delivery_type' => $deliveryType,
                'subtotal' => $subtotal,
                'shipping' => $shippingAmount,
                'discount' => $discount,
            ]);
            $walletResources = nf_finalize_checkout_resources($pdo, (string)$paymentId);
            mo_update($pdo, 'tbl_payment', ['payment_status' => 'PayÃ©', 'txnid' => 'WALLET-' . $paymentId], 'payment_id = ? AND customer_id = ?', [$paymentId, $customerId]);
            mo_update($pdo, 'tbl_payment_boutique', ['payment_status' => 'PayÃ©', 'txnid' => 'WALLET-' . $paymentId], 'payment_id = ?', [$paymentId]);
        }
        if ($isPointsOnly) {
            $pointsResources = nf_finalize_checkout_resources($pdo, (string)$paymentId);
            mo_update($pdo, 'tbl_payment', ['payment_status' => 'PayÃ©', 'txnid' => 'POINTS-' . $paymentId], 'payment_id = ? AND customer_id = ?', [$paymentId, $customerId]);
            mo_update($pdo, 'tbl_payment_boutique', ['payment_status' => 'PayÃ©', 'txnid' => 'POINTS-' . $paymentId], 'payment_id = ?', [$paymentId]);
        }
        if (in_array($deliveryType, ['STORE_PICKUP', 'MIXED'], true) && ($isCod || $isWallet || $isPointsOnly) && function_exists('nf_create_store_pickups_for_payment')) {
            $pickupTickets = nf_create_store_pickups_for_payment($pdo, (string)$paymentId, 'ready', ['created_from' => $isWallet ? 'create_order_wallet' : ($isPointsOnly ? 'create_order_points' : 'create_order_cod')]);
        }
        nco_mark_used($pdo, $items, (string)$paymentId);
        $pdo->commit();
        mo_clear_cart();
        if (function_exists('nco_snapshot_sync')) nco_snapshot_sync($pdo, $customerId);
        mo_json([
            'success' => true,
            'order' => [
                'payment_id' => (string)$paymentId,
                'total' => $total,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping' => $shippingAmount,
                'delivery_type' => $deliveryType,
                'pickup_tickets' => $pickupTickets,
                'coupon_code' => $coupon['code'] ?? null,
                'loyalty_points_used' => (int)($loyalty['points_to_use'] ?? 0),
                'loyalty_boutique_id' => (int)($loyalty['boutique_id'] ?? 0),
                'items' => count($items),
                'line_items' => array_map(static fn($item) => [
                    'product_id' => (int)$item['product_id'],
                    'name' => (string)$item['product_name'],
                    'boutique' => (string)$item['nom_boutique'],
                    'quantity' => (int)$item['quantity'],
                    'unit_price' => mo_money($item['unit_price']),
                    'currency' => (string)($item['currency'] ?? 'CDF'),
                    'original_unit_price' => mo_money($item['original_unit_price'] ?? $item['unit_price']),
                    'original_currency' => (string)($item['original_currency'] ?? $item['currency'] ?? 'CDF'),
                    'size' => (string)$item['size'],
                    'color' => (string)$item['color'],
                ], $orderItems),
                'currency' => $orderCurrency,
                'shipping_address' => $shippingAddress,
                'payment_status' => $initialPaymentStatus,
                'shipping_status' => 'En attente',
                'reservation_expires_at' => $reservationExpiresAt,
                'affiliate_commissions' => $commissions,
                'requires_online_payment' => !($isCod || $isWallet || $isPointsOnly),
                'payment_provider' => $isCod ? 'cod' : ($isWallet ? 'wallet' : ($isPointsOnly ? 'points' : null)),
                'cod_resources' => $codResources,
                'wallet_resources' => $walletResources,
                'points_resources' => $pointsResources,
            ],
            'delivery' => $delivery,
        ]);
    }

    if ($action === 'restore_order') {
        $paymentId = mo_s($input['payment_id'] ?? '');
        if ($paymentId === '') mo_json(['success' => false, 'error' => 'RÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©fÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©rence de commande requise.'], 422);
        $paymentSt = $pdo->prepare('SELECT payment_status FROM tbl_payment WHERE payment_id = ? AND customer_id = ? LIMIT 1');
        $paymentSt->execute([$paymentId, $customerId]);
        $paymentStatus = strtolower(mo_s($paymentSt->fetchColumn() ?: ''));
        if ($paymentStatus === '') mo_json(['success' => false, 'error' => 'Commande introuvable.'], 404);
        if (in_array($paymentStatus, ['payÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©', 'payee', 'paid', 'completed'], true)) {
            mo_json(['success' => false, 'error' => 'Une commande payÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©e ne peut pas ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Âªtre replacÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©e dans le panier.'], 409);
        }
        $orderCurrencyExpr = mo_column_exists($pdo, 'tbl_order', 'currency')
            ? 'o.currency'
            : (mo_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'");
        $st = $pdo->prepare("SELECT o.product_id, o.product_name, o.size, o.color, o.quantity, o.unit_price, o.nom_boutique, $orderCurrencyExpr AS currency, p.p_featured_photo FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? ORDER BY o.id ASC");
        $st->execute([$paymentId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (!$rows) mo_json(['success' => false, 'error' => 'Aucun article ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â  restaurer.'], 404);
        mo_clear_cart();
        foreach ($rows as $row) {
            $_SESSION['cart_p_id'][] = (int)$row['product_id'];
            $_SESSION['cart_variant_id'][] = 0;
            $_SESSION['cart_size_id'][] = 0;
            $_SESSION['cart_size_name'][] = mo_s($row['size'] ?? '');
            $_SESSION['cart_color_id'][] = 0;
            $_SESSION['cart_color_name'][] = mo_s($row['color'] ?? '');
            $_SESSION['cart_p_qty'][] = max(1, (int)$row['quantity']);
            $_SESSION['cart_p_current_price'][] = mo_money($row['unit_price'] ?? 0);
            $_SESSION['cart_p_currency'][] = mo_currency($row['currency'] ?? 'CDF');
            $_SESSION['cart_p_name'][] = mo_s($row['product_name'] ?? '');
            $_SESSION['cart_p_featured_photo'][] = mo_s($row['p_featured_photo'] ?? '');
            $_SESSION['cart_p_boutiques'][] = mo_s($row['nom_boutique'] ?? '');
        }
        mo_json(['success' => true, 'count' => count($rows)]);
    }
    if ($action === 'cancel_order') {
        $paymentId = mo_s($input['payment_id'] ?? '');
        if ($paymentId === '') mo_json(['success' => false, 'error' => 'Référence de commande requise.'], 422);
        $result = of_cancel_order($pdo, $paymentId, $customerId, mo_s($input['reason'] ?? ''));
        mo_json($result, !empty($result['success']) ? 200 : 422);
    }
    if ($action === 'confirm_receipt') {
        $paymentId = mo_s($input['payment_id'] ?? '');
        if ($paymentId === '') mo_json(['success' => false, 'error' => 'Référence de commande requise.'], 422);
        $result = of_confirm_receipt($pdo, $paymentId, $customerId, mo_s($input['note'] ?? ''));
        mo_json($result, !empty($result['success']) ? 200 : 422);
    }

    if ($action === 'reviewable') {
        $paymentId = mo_s($input['payment_id'] ?? $_GET['payment_id'] ?? '');
        $order = $paymentId !== '' ? of_order_row($pdo, $paymentId) : null;
        if (!$order || (int)($order['customer_id'] ?? 0) !== $customerId) mo_json(['success' => false, 'error' => 'Commande introuvable.'], 404);
        $base = preg_replace('#/nouru_/app$#', '', mo_app_base_url());
        mo_json(['success' => true, 'items' => of_reviewable_items($pdo, $paymentId, $customerId, $base)]);
    }

    if ($action === 'submit_review') {
        $result = of_submit_review($pdo, $customerId, mo_s($input['payment_id'] ?? ''), (int)($input['product_id'] ?? 0), (int)($input['rating'] ?? 0), mo_s($input['comment'] ?? ''));
        mo_json($result, !empty($result['success']) ? 200 : 422);
    }
    if ($action === 'fulfill') {
        // Étapes vendeur normalisées : prepare | ship | deliver | invoice
        if (mo_customer_type() !== 'fournisseur' && mo_customer_type() !== 'admin') {
            mo_json(['success' => false, 'error' => 'Action réservée au vendeur.'], 403);
        }
        $boutique = mo_find_boutique($pdo, (int)($input['boutique_id'] ?? 0), mo_customer_type() === 'admin' ? 0 : $customerId);
        if (!$boutique) mo_json(['success' => false, 'error' => 'Boutique introuvable'], 404);
        $rowId = (int)($input['order_id'] ?? 0);
        $paymentId = mo_s($input['payment_id'] ?? '');
        // Numéro de commande d'abord : l'id de ligne vaut souvent 0 et désignait alors une autre commande.
        if ($paymentId !== '') {
            $st = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE payment_id = ? AND nom_boutique = ? LIMIT 1');
            $st->execute([$paymentId, $boutique['nom_boutique']]);
        } else {
            $st = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE id = ? AND id > 0 AND nom_boutique = ? LIMIT 1');
            $st->execute([$rowId, $boutique['nom_boutique']]);
        }
        $shopRow = $st->fetch(PDO::FETCH_ASSOC);
        if (!$shopRow) mo_json(['success' => false, 'error' => 'Commande introuvable pour cette boutique.'], 404);
        if (empty($shopRow['boutique_id'])) $shopRow['boutique_id'] = $boutique['id'];
        $step = strtolower(mo_s($input['step'] ?? ''));
        $result = of_apply_step($pdo, $shopRow, $step, $input, $customerId);
        if (empty($result['success'])) mo_json($result, 422);
        if ((int)($result['stage'] ?? 0) === 3 && nf_table_exists($pdo, 'nouru_affiliate_commissions')) {
            try { $result['commissions_settled'] = nf_settle_commissions($pdo, (string)$shopRow['payment_id']); } catch (Throwable $e) {}
        }
        if (isset($result['invoice']['html'])) unset($result['invoice']['html']);
        mo_json($result);
    }

    if ($action === 'shop_invoice') {
        $invoiceNumber = mo_s($input['number'] ?? $_GET['number'] ?? '');
        if ($invoiceNumber !== '') {
            // Ouverture directe depuis une notification « Facture FAC-… »
            $byNumber = of_find_invoice_by_number($pdo, $invoiceNumber);
            $ownerShop = $byNumber && in_array(mo_customer_type(), ['fournisseur', 'admin'], true)
                ? mo_find_boutique($pdo, 0, mo_customer_type() === 'admin' ? 0 : $customerId)
                : null;
            $allowed = $byNumber && ((int)($byNumber['customer_id'] ?? 0) === $customerId
                || ($ownerShop && (string)($byNumber['seller']['name'] ?? '') === $ownerShop['nom_boutique']));
            if (!$allowed) mo_json(['success' => false, 'error' => 'Facture introuvable.'], 404);
            mo_json(['success' => true, 'invoice' => $byNumber]);
        }
        $paymentId = mo_s($input['payment_id'] ?? $_GET['payment_id'] ?? '');
        $shopName = mo_s($input['boutique'] ?? $_GET['boutique'] ?? '');
        if ($paymentId === '') mo_json(['success' => false, 'error' => 'Référence de commande requise.'], 422);
        $order = of_order_row($pdo, $paymentId);
        if (!$order) mo_json(['success' => false, 'error' => 'Commande introuvable.'], 404);
        $isOwner = (int)($order['customer_id'] ?? 0) === $customerId;
        $vendorShop = null;
        if (!$isOwner && in_array(mo_customer_type(), ['fournisseur', 'admin'], true)) {
            $vendorShop = mo_find_boutique($pdo, (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? 0), mo_customer_type() === 'admin' ? 0 : $customerId);
            if ($vendorShop) $shopName = $vendorShop['nom_boutique'];
        }
        if (!$isOwner && !$vendorShop) mo_json(['success' => false, 'error' => 'Accès refusé.'], 403);
        if ($shopName === '') {
            $invoices = of_invoices_for_order($pdo, $paymentId);
            $shopName = (string)($invoices[0]['boutique'] ?? '');
        }
        $invoice = $shopName !== '' ? of_find_invoice($pdo, $paymentId, $shopName) : null;
        if (!$invoice) mo_json(['success' => false, 'error' => 'La facture sera disponible dès l\'expédition de votre commande.'], 404);
        mo_json(['success' => true, 'invoice' => $invoice]);
    }

    if ($action === 'update_status') {
        if (mo_customer_type() !== 'fournisseur' && mo_customer_type() !== 'admin') {
            mo_json(['success' => false, 'error' => 'Permission refusee'], 403);
        }
        $orderId = (int)($input['order_id'] ?? 0);
        $paymentId = mo_s($input['payment_id'] ?? '');
        $boutique = mo_find_boutique($pdo, (int)($input['boutique_id'] ?? 0), mo_customer_type() === 'admin' ? 0 : $customerId);
        if (!$boutique) mo_json(['success' => false, 'error' => 'Boutique introuvable'], 404);
        $values = [];
        if (isset($input['payment_status'])) $values['payment_status'] = mo_s($input['payment_status']);
        if (isset($input['shipping_status'])) $values['shipping_status'] = mo_s($input['shipping_status']);
        if (isset($input['tracking_number'])) $values['tracking_number'] = mo_s($input['tracking_number']);
        if (!$values) mo_json(['success' => false, 'error' => 'Aucun statut a modifier'], 422);
        $pdo->beginTransaction();
        // Numéro de commande d'abord (l'id de ligne vaut souvent 0 et toucherait toutes les commandes).
        if ($paymentId === '' && $orderId > 0) {
            $find = $pdo->prepare('SELECT payment_id FROM tbl_payment_boutique WHERE id = ? AND id > 0 AND nom_boutique = ? LIMIT 1');
            $find->execute([$orderId, $boutique['nom_boutique']]);
            $paymentId = mo_s($find->fetchColumn());
            if ($paymentId !== '') mo_update($pdo, 'tbl_payment_boutique', $values, 'payment_id = ? AND nom_boutique = ?', [$paymentId, $boutique['nom_boutique']]);
        } else {
            mo_update($pdo, 'tbl_payment_boutique', $values, 'payment_id = ? AND nom_boutique = ?', [$paymentId, $boutique['nom_boutique']]);
        }
        $shippingStatus = strtolower(mo_s($values['shipping_status'] ?? ''));
        $paymentStatus = strtolower(mo_s($values['payment_status'] ?? ''));
        $settled = 0;
        $reversed = 0;
        if ($paymentId !== '' && nf_table_exists($pdo, 'nouru_affiliate_commissions')) {
            if (in_array($shippingStatus, ['livrÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©', 'livree', 'livrÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©e', 'delivered', 'terminÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©', 'termine'], true)) {
                $settled = nf_settle_commissions($pdo, $paymentId);
            } elseif (in_array($shippingStatus, ['annulÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©', 'annule', 'cancelled', 'retournÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©', 'retourne', 'refunded'], true) || in_array($paymentStatus, ['ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©chouÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©', 'echoue', 'failed', 'refunded'], true)) {
                nf_release_checkout_resources($pdo, $paymentId, 'Commande annulee, echouee ou retournee.', true, false);
                $reversed = nf_reverse_commissions($pdo, $paymentId, 'Commande annulee, echouee ou retournee.');
            }
        }
        $pdo->commit();
        if (!empty($values['shipping_status']) || !empty($values['payment_status'])) {
            $legacyStage = of_stage((string)($values['shipping_status'] ?? ''));
            of_record_event($pdo, $paymentId, (int)$boutique['id'], (string)$boutique['nom_boutique'],
                $legacyStage === -1 ? 'cancelled' : 'status',
                (string)($values['shipping_status'] ?? $values['payment_status'] ?? 'Mise à jour'),
                ['tracking_number' => (string)($values['tracking_number'] ?? ''), 'actor_id' => $customerId, 'actor_role' => 'vendor']);
        }
        mo_notify_order_tracking_update($pdo, $paymentId, $values);
        nf_realtime_publish('order:status', ['payment_id' => $paymentId, 'payment_status' => $values['payment_status'] ?? null, 'shipping_status' => $values['shipping_status'] ?? null], ['order:' . $paymentId]);
        mo_json(['success' => true, 'commissions_settled' => $settled, 'commissions_reversed' => $reversed]);
    }

    if ($action === 'list') {
        $role = mo_customer_type();
        $limit = min(200, max(1, (int)($_GET['limit'] ?? $input['limit'] ?? 80)));
        $orders = [];

        if ($role === 'fournisseur' || $role === 'admin') {
            $boutique = mo_find_boutique($pdo, (int)($_GET['boutique_id'] ?? $input['boutique_id'] ?? 0), $role === 'admin' ? 0 : $customerId);
            if (!$boutique && $role !== 'admin') mo_json(['success' => true, 'orders' => [], 'count' => 0]);
            $sql = 'SELECT * FROM tbl_payment_boutique';
            $params = [];
            if ($boutique) {
                $sql .= ' WHERE nom_boutique = ?';
                $params[] = $boutique['nom_boutique'];
            }
            $sql .= ' ORDER BY payment_date DESC LIMIT ' . (int)$limit;
            $st = $pdo->prepare($sql);
            $st->execute($params);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $shopName = (string)($r['nom_boutique'] ?? '');
                $pid = (string)($r['payment_id'] ?? '');
                // Le vendeur ne voit que ses propres articles
                $items = array_values(array_filter(mo_order_items($pdo, $pid), static fn($i) => $shopName === '' || (string)$i['boutique_name'] === $shopName));
                $normalized = mo_normalize_order($r, $items);
                $parent = of_order_row($pdo, $pid) ?: [];
                $pickup = of_is_pickup((string)($r['delivery_type'] ?? $parent['delivery_type'] ?? ''));
                $stage = of_stage((string)($r['shipping_status'] ?? ''));
                $paymentStatus = (string)($r['payment_status'] ?? '');
                $normalized['stage'] = of_is_cancelled($paymentStatus) ? -1 : $stage;
                $normalized['paid'] = of_is_paid($paymentStatus);
                $normalized['is_pickup'] = $pickup;
                $normalized['stage_label'] = $normalized['stage'] === -1 ? 'Annulée' : (!$normalized['paid'] && $stage === 0 ? 'Paiement en attente' : of_status_label($stage, $pickup));
                $normalized['payment']['currency'] = (string)($r['currency'] ?? 'CDF');
                $normalized['shipping']['amount'] = (float)($r['shipping_amount'] ?? 0);
                $normalized['shipping']['address'] = $pickup ? 'Retrait en boutique' : trim(implode(', ', array_filter([(string)($r['shipping_address'] ?? ''), (string)($r['shipping_commune'] ?? ''), (string)($r['shipping_city'] ?? '')])), ' ,');
                // Téléphone à jour : profil client en priorité (le numéro peut avoir été ajouté après la commande)
                $livePhone = '';
                $cid = (int)($r['customer_id'] ?? $parent['customer_id'] ?? 0);
                if ($cid > 0) {
                    try {
                        $ph = $pdo->prepare('SELECT cust_phone FROM tbl_customer WHERE cust_id = ? LIMIT 1');
                        $ph->execute([$cid]);
                        $livePhone = trim((string)($ph->fetchColumn() ?: ''));
                    } catch (Throwable $e) {}
                }
                $normalized['client']['phone'] = $livePhone !== '' ? $livePhone : (string)($r['customer_phone'] ?? '');
                $normalized['received'] = array_key_exists($shopName, of_received_shops(of_history($pdo, $pid)));
                $normalized['history'] = array_values(array_filter(of_history($pdo, $pid), static fn($h) => $h['boutique'] === '' || $h['boutique'] === $shopName));
                $inv = of_table_exists($pdo, 'nouru_order_invoices') ? of_find_invoice($pdo, $pid, $shopName) : null;
                $normalized['invoice'] = $inv ? ['number' => $inv['number'], 'issued_at' => $inv['issued_at'], 'pdf_url' => $inv['pdf_url'] ?? ''] : null;
                $orders[] = $normalized;
            }
        } else {
            $st = $pdo->prepare('SELECT * FROM tbl_payment WHERE customer_id = ? ORDER BY payment_date DESC LIMIT ' . (int)$limit);
            $st->execute([$customerId]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $orders[] = mo_normalize_order($r, mo_order_items($pdo, $r['payment_id'] ?? ''));
            }
        }

        mo_json(['success' => true, 'orders' => $orders, 'count' => count($orders), 'generated_at' => date('c')]);
    }

    mo_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('api_mobile_orders error: ' . $e->getMessage());
    $knownError = $e->getMessage();
    if ($knownError === 'wallet_insufficient_balance') {
        mo_json(['success' => false, 'error' => 'Solde Wallet NOURU insuffisant pour cette commande.', 'code' => 'wallet_insufficient_balance'], 422);
    }
    if ($knownError === 'wallet_locked') {
        mo_json(['success' => false, 'error' => 'Votre Wallet NOURU est temporairement verrouille. Contactez le support.', 'code' => 'wallet_locked'], 423);
    }
    mo_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
