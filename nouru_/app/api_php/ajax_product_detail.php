<?php
/**
 * Product Detail API — Mobile
 * GET ?product_id=<p_id>
 * Returns JSON with product info, photos, sizes/colors, reviews and flags.
 */

// Bind mobile session via X-Session-Id header
$_apiHeaders = function_exists('getallheaders') ? getallheaders() : [];
$_apiSid = $_apiHeaders['X-Session-Id'] ?? $_apiHeaders['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($_apiSid)) {
    $_apiSid = trim($_apiSid);
    if ($_apiSid !== '' && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $_apiSid)) {
        session_id($_apiSid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_commerce_finance.php';

function _str($v): string { return $v === null ? '' : trim((string)$v); }
function _int($v): int { return (int)$v; }

function web_base(): string {
    $scriptName = _str($_SERVER['SCRIPT_NAME'] ?? '');
    $scriptName = str_replace('\\', '/', $scriptName);
    $needles = ['/nouru_/app/api_php/', '/api/endpoints/php/'];
    $projectPath = '';
    foreach ($needles as $needle) {
        $pos = strpos($scriptName, $needle);
        if ($pos !== false) {
            $projectPath = rtrim(substr($scriptName, 0, $pos), '/');
            break;
        }
    }
    if ($projectPath === '') return '';

    $host = _str($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return $projectPath;

    $https = _str($_SERVER['HTTPS'] ?? '');
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function app_web_base(string $rootBase): string {
    return $rootBase === '' ? '' : rtrim($rootBase, '/') . '/nouru_/app';
}

function safe_rel_path(string $path): string {
    $p = str_replace('\\', '/', $path);
    if (preg_match('#^https?://#i', $p)) return $p;
    $p = ltrim($p, '/');
    $p = str_replace(['../', '..\\'], '', $p);
    return $p;
}

function table_exists(PDO $pdo, string $table): bool {
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function column_exists(PDO $pdo, string $table, string $column): bool {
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

function product_media_url(string $value, string $shop, string $rootBase, string $appBase, string $kind = 'photo'): string {
    $value = _str($value);
    if ($value === '') return '';
    if (preg_match('#^https?://#i', $value)) return $value;

    $rel = safe_rel_path($value);
    if ($rel === '') return '';
    if (strpos($rel, 'src/uploads/') === 0) return rtrim($appBase, '/') . '/' . str_replace(' ', '%20', $rel);
    if (strpos($rel, 'nouru_/app/src/uploads/') === 0) return rtrim($rootBase, '/') . '/' . str_replace(' ', '%20', $rel);
    if (strpos($rel, 'boutique/admin_fin/assets/uploads/') === 0) return rtrim($rootBase, '/') . '/' . str_replace(' ', '%20', $rel);

    if ($kind === 'gallery' && strpos($rel, '/') === false && $shop !== '') {
        return rtrim($rootBase, '/') . '/boutique/admin_fin/assets/uploads/product_photos/' . rawurlencode($shop) . '/' . rawurlencode($rel);
    }

    if (strpos($rel, '/') !== false) {
        return rtrim($rootBase, '/') . '/' . str_replace(' ', '%20', ltrim($rel, '/'));
    }

    return rtrim($rootBase, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($rel);
}

function first_value(array $row, array $keys, $default = null) {
    foreach ($keys as $key) {
        if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') return $row[$key];
    }
    return $default;
}

function user_follows_boutique(PDO $pdo, int $custId, int $boutiqueId): bool {
    if ($custId <= 0 || $boutiqueId <= 0 || !table_exists($pdo, 'follow')) return false;
    try {
        $st = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
        $st->execute([$custId, $boutiqueId]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function customer_birth_is_today(PDO $pdo, int $custId): bool {
    if ($custId <= 0 || !table_exists($pdo, 'tbl_customer')) return false;
    $birthCols = ['date_of_birth', 'cust_dob', 'birth_date', 'birthday', 'date_naissance'];
    $available = array_values(array_filter($birthCols, static fn($c) => column_exists($pdo, 'tbl_customer', $c)));
    if (!$available) return false;
    try {
        $sql = 'SELECT `' . implode('`,`', $available) . '` FROM tbl_customer WHERE cust_id = ? LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        foreach ($available as $col) {
            $raw = _str($row[$col] ?? '');
            if ($raw === '') continue;
            $ts = strtotime($raw);
            if ($ts && date('m-d', $ts) === date('m-d')) return true;
        }
    } catch (Throwable $e) {}
    return false;
}

function customer_order_count_for_boutique(PDO $pdo, int $custId, int $boutiqueId, string $shop): int {
    if ($custId <= 0 || $boutiqueId <= 0 || !table_exists($pdo, 'tbl_order')) return 0;
    try {
        if (column_exists($pdo, 'tbl_order', 'customer_id') && column_exists($pdo, 'tbl_order', 'boutique_id')) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM tbl_order WHERE customer_id = ? AND boutique_id = ?');
            $st->execute([$custId, $boutiqueId]);
            return (int)$st->fetchColumn();
        }
        if (column_exists($pdo, 'tbl_order', 'cust_id') && column_exists($pdo, 'tbl_order', 'product_id')) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM tbl_order o INNER JOIN tbl_product p ON p.p_id = o.product_id WHERE o.cust_id = ? AND p.nom_boutique = ?');
            $st->execute([$custId, $shop]);
            return (int)$st->fetchColumn();
        }
    } catch (Throwable $e) {}
    return 0;
}

function coupon_targets_product(PDO $pdo, array $coupon, int $productId, array $productCats): bool {
    $appliesTo = strtolower(_str(first_value($coupon, ['applies_to'], 'all')));
    if ($appliesTo === '' || in_array($appliesTo, ['all', 'specific_boutique', 'boutique'], true)) return true;

    if (table_exists($pdo, 'tbl_coupon_products')) {
        try {
            $st = $pdo->prepare('SELECT 1 FROM tbl_coupon_products WHERE coupon_id = ? AND product_id = ? LIMIT 1');
            $st->execute([(int)($coupon['id'] ?? 0), $productId]);
            if ($st->fetchColumn()) return true;
        } catch (Throwable $e) {}
    }

    $targetsRaw = first_value($coupon, ['target_ids'], null);
    $targets = [];
    if (is_string($targetsRaw) && trim($targetsRaw) !== '') {
        $decoded = json_decode($targetsRaw, true);
        if (is_array($decoded)) $targets = array_map('intval', $decoded);
        else $targets = array_filter(array_map('intval', preg_split('/[,\|;]/', $targetsRaw)));
    }

    if (in_array($appliesTo, ['products', 'specific_products'], true)) return in_array($productId, $targets, true);
    if (in_array($appliesTo, ['categories', 'specific_categories'], true)) {
        foreach ($productCats as $catId) {
            if ($catId > 0 && in_array($catId, $targets, true)) return true;
        }
        return false;
    }
    return true;
}

function coupon_discount_label(array $coupon, string $currency = 'CDF'): string {
    $type = strtolower(_str(first_value($coupon, ['discount_type', 'coupon_type'], 'fixed')));
    $value = (float)first_value($coupon, ['discount_value'], 0);
    if (in_array($type, ['percentage', 'percent'], true)) return '-' . rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%';
    if ($type === 'free_shipping') return 'Livraison offerte';
    return '-' . rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . ' ' . ($currency ?: 'CDF');
}

function product_benefits(PDO $pdo, int $custId, int $productId, int $boutiqueId, string $shop, array $productCats, float $productPrice, string $productCurrency): array {
    $benefits = ['coupons' => [], 'loyalty' => null, 'order' => []];
    if ($boutiqueId <= 0) return $benefits;

    $isFollower = user_follows_boutique($pdo, $custId, $boutiqueId);
    $isBirthday = customer_birth_is_today($pdo, $custId);
    $ordersCount = customer_order_count_for_boutique($pdo, $custId, $boutiqueId, $shop);
    $isNewCustomer = $custId > 0 && $ordersCount === 0;
    $groupPriority = ['birthday' => 1, 'followers' => 2, 'new_customers' => 3, 'new_subscribers' => 3, 'all' => 4, '' => 4];

    if (table_exists($pdo, 'tbl_coupons')) {
        try {
            $st = $pdo->prepare('SELECT * FROM tbl_coupons WHERE boutique_id = ? ORDER BY id DESC LIMIT 80');
            $st->execute([$boutiqueId]);
            $now = time();
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $c) {
                $active = (int)first_value($c, ['is_active', 'status'], 1) === 1;
                if (!$active) continue;
                $from = _str(first_value($c, ['valid_from', 'start_date'], ''));
                $until = _str(first_value($c, ['valid_until', 'end_date'], ''));
                if ($from !== '' && strtotime($from) > $now) continue;
                if ($until !== '' && strtotime($until) < $now) continue;
                if (!coupon_targets_product($pdo, $c, $productId, $productCats)) continue;

                $maxUses = (int)first_value($c, ['max_uses', 'usage_limit'], 0);
                $usesCount = (int)first_value($c, ['uses_count'], 0);
                if ($maxUses > 0 && $usesCount >= $maxUses) continue;

                $code = _str(first_value($c, ['code', 'coupon_code'], ''));
                $group = strtolower(_str(first_value($c, ['target_group'], 'all')));
                if ($group === '') $group = 'all';
                $eligible = $group === 'all'
                    || ($group === 'followers' && $isFollower)
                    || (in_array($group, ['new_customers', 'new_subscribers'], true) && $isNewCustomer)
                    || ($group === 'birthday' && $isBirthday);
                if (!$eligible) continue;

                if ($custId > 0 && table_exists($pdo, 'tbl_coupon_usage')) {
                    $perLimit = (int)first_value($c, ['max_uses_per_customer', 'per_user_limit'], 0);
                    if ($perLimit > 0) {
                        $usageCol = column_exists($pdo, 'tbl_coupon_usage', 'customer_id') ? 'customer_id' : (column_exists($pdo, 'tbl_coupon_usage', 'cust_id') ? 'cust_id' : '');
                        if ($usageCol !== '') {
                            $u = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ? AND `$usageCol` = ?");
                            $u->execute([(int)$c['id'], $custId]);
                            if ((int)$u->fetchColumn() >= $perLimit) continue;
                        }
                    }
                }

                $benefits['coupons'][] = [
                    'id' => (int)($c['id'] ?? 0),
                    'code' => $code,
                    'label' => coupon_discount_label($c, $productCurrency),
                    'description' => _str(first_value($c, ['description', 'terms_conditions'], '')),
                    'target_group' => $group,
                    'eligibility_label' => $group === 'birthday' ? 'Avantage anniversaire' : ($group === 'followers' ? 'Reserve aux abonnes' : ($group === 'new_customers' || $group === 'new_subscribers' ? 'Nouveau client' : 'Avantage boutique')),
                    'auto_apply' => (int)first_value($c, ['auto_apply', 'is_automatic'], 0) === 1,
                    'min_purchase' => (float)first_value($c, ['min_purchase', 'min_order_amount'], 0),
                    'discount_type' => strtolower(_str(first_value($c, ['discount_type', 'coupon_type'], 'fixed'))),
                    'discount_value' => (float)first_value($c, ['discount_value'], 0),
                    'max_discount' => (float)first_value($c, ['max_discount'], 0),
                    'applicable_now' => $productPrice >= (float)first_value($c, ['min_purchase', 'min_order_amount'], 0),
                    'valid_until' => $until,
                    'priority' => $groupPriority[$group] ?? 4,
                ];
            }
            usort($benefits['coupons'], static function ($a, $b) {
                return [
                    (int)$a['priority'],
                    !empty($a['auto_apply']) ? 0 : 1,
                    (float)$a['min_purchase'],
                    (string)$a['valid_until'],
                ] <=> [
                    (int)$b['priority'],
                    !empty($b['auto_apply']) ? 0 : 1,
                    (float)$b['min_purchase'],
                    (string)$b['valid_until'],
                ];
            });
            $benefits['coupons'] = array_slice($benefits['coupons'], 0, 5);
        } catch (Throwable $e) {
            $benefits['coupons'] = [];
        }
    }

    if (table_exists($pdo, 'tbl_loyalty_programs')) {
        try {
            $activeWhere = column_exists($pdo, 'tbl_loyalty_programs', 'is_active') ? ' AND is_active = 1' : '';
            $st = $pdo->prepare('SELECT * FROM tbl_loyalty_programs WHERE boutique_id = ?' . $activeWhere . ' LIMIT 1');
            $st->execute([$boutiqueId]);
            $program = $st->fetch(PDO::FETCH_ASSOC);
            if ($program) {
                $points = null;
                if ($custId > 0 && table_exists($pdo, 'tbl_loyalty_points')) {
                    $lp = $pdo->prepare('SELECT points_balance, tier_level FROM tbl_loyalty_points WHERE customer_id = ? AND boutique_id = ? LIMIT 1');
                    $lp->execute([$custId, $boutiqueId]);
                    $points = $lp->fetch(PDO::FETCH_ASSOC) ?: null;
                }
                $benefits['loyalty'] = [
                    'program_id' => (int)($program['id'] ?? 0),
                    'points_per_currency' => (float)first_value($program, ['points_per_currency', 'points_per_dollar'], 0),
                    'welcome_bonus' => (int)first_value($program, ['welcome_bonus'], 0),
                    'birthday_bonus' => $isBirthday ? (int)first_value($program, ['birthday_bonus'], 0) : 0,
                    'min_order_for_points' => (float)first_value($program, ['min_order_for_points'], 0),
                    'points_balance' => $points ? (int)($points['points_balance'] ?? 0) : 0,
                    'tier_level' => $points ? _str($points['tier_level'] ?? 'bronze') : 'bronze',
                    'eligible_welcome_bonus' => $isNewCustomer,
                ];
            }
        } catch (Throwable $e) {}
    }

    foreach ($benefits['coupons'] as $coupon) $benefits['order'][] = 'coupon:' . (int)$coupon['id'];
    if ($benefits['loyalty']) $benefits['order'][] = 'loyalty:' . (int)$benefits['loyalty']['program_id'];
    return $benefits;
}

function product_normalize_location(string $value): string {
    $value = strtolower(trim($value));
    if ($value === '') return '';
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if (is_string($ascii) && $ascii !== '') $value = $ascii;
    $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? $value;
    $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    $aliases = [
        'republique democratique du congo' => 'rdc',
        'democratic republic of the congo' => 'rdc',
        'congo kinshasa' => 'rdc',
        'dr congo' => 'rdc',
    ];
    return $aliases[$value] ?? $value;
}

function product_customer_delivery_location(PDO $pdo, int $custId): array {
    $location = ['country' => '', 'city' => '', 'commune' => ''];
    if ($custId <= 0 || !table_exists($pdo, 'tbl_customer')) return $location;
    try {
        $st = $pdo->prepare('SELECT cust_country, cust_city, delivery_country, delivery_city, delivery_commune FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$custId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $countryRaw = _str($row['delivery_country'] ?? '') ?: _str($row['cust_country'] ?? '');
        if ($countryRaw !== '' && ctype_digit($countryRaw) && table_exists($pdo, 'tbl_country')) {
            $countryStmt = $pdo->prepare('SELECT country_name FROM tbl_country WHERE country_id = ? LIMIT 1');
            $countryStmt->execute([(int)$countryRaw]);
            $location['country'] = _str($countryStmt->fetchColumn() ?: '');
        } else {
            $location['country'] = $countryRaw;
        }
        $location['city'] = _str($row['delivery_city'] ?? '') ?: _str($row['cust_city'] ?? '');
        $location['commune'] = _str($row['delivery_commune'] ?? '');
    } catch (Throwable $e) {
        return ['country' => '', 'city' => '', 'commune' => ''];
    }
    return $location;
}

function product_delivery_amount(array $rule): float {
    $type = strtolower(_str($rule['rule_type'] ?? 'fixed'));
    if ($type === 'zone') return max(0, (float)($rule['zone_amount'] ?? $rule['fixed_amount'] ?? 0));
    if ($type === 'weight') return max(0, (float)($rule['weight_amount'] ?? $rule['price_per_kg'] ?? 0));
    return max(0, (float)($rule['fixed_amount'] ?? $rule['zone_amount'] ?? 0));
}

function product_delivery_quote(PDO $pdo, int $custId, int $boutiqueId, float $productPrice): array {
    $empty = [
        'available' => false,
        'matched' => false,
        'is_estimate' => true,
        'amount' => null,
        'currency' => 'FC',
        'label' => 'Tarif calcule a la commande',
        'destination_label' => '',
        'free_shipping' => false,
        'free_shipping_min' => null,
        'rule_type' => null,
        'estimated_days' => null,
        'message' => 'Ajoutez une adresse de livraison pour obtenir le tarif exact.',
    ];
    if ($boutiqueId <= 0 || !table_exists($pdo, 'tbl_shipping_rules')) return $empty;

    try {
        $st = $pdo->prepare("SELECT r.*, co.country_name, ci.city_name, cm.commune_name
            FROM tbl_shipping_rules r
            LEFT JOIN tbl_boutique_country co ON co.id = r.country_id
            LEFT JOIN tbl_boutique_city ci ON ci.id = r.city_id
            LEFT JOIN tbl_boutique_commune cm ON cm.id = r.commune_id
            WHERE r.boutique_id = ? AND r.is_active = 1
            ORDER BY r.id DESC");
        $st->execute([$boutiqueId]);
        $rules = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (!$rules) return $empty;

        $location = product_customer_delivery_location($pdo, $custId);
        $country = product_normalize_location($location['country']);
        $city = product_normalize_location($location['city']);
        $commune = product_normalize_location($location['commune']);
        $matched = [];
        $estimates = [];

        foreach ($rules as $rule) {
            $ruleCountry = product_normalize_location(_str($rule['country_name'] ?? ''));
            $ruleCity = product_normalize_location(_str($rule['city_name'] ?? ''));
            $ruleCommune = product_normalize_location(_str($rule['commune_name'] ?? ''));
            $amount = product_delivery_amount($rule);
            $rule['_amount'] = $amount;
            $rule['_score'] = 0;
            $estimates[] = $rule;

            if ($country !== '' && $ruleCountry !== '' && $country !== $ruleCountry) continue;
            if ($ruleCity !== '' && ($city === '' || $city !== $ruleCity)) continue;
            if ($ruleCommune !== '' && ($commune === '' || $commune !== $ruleCommune)) continue;
            if ($ruleCountry !== '') $rule['_score'] += 20;
            if ($ruleCity !== '') $rule['_score'] += 40;
            if ($ruleCommune !== '') $rule['_score'] += 80;
            if (strtolower(_str($rule['rule_type'] ?? '')) === 'zone') $rule['_score'] += 5;
            $matched[] = $rule;
        }

        if ($matched) {
            usort($matched, static function ($a, $b) {
                $score = (int)$b['_score'] <=> (int)$a['_score'];
                return $score !== 0 ? $score : (int)$b['id'] <=> (int)$a['id'];
            });
            $selected = $matched[0];
            $isEstimate = strtolower(_str($selected['rule_type'] ?? '')) === 'weight';
        } else {
            usort($estimates, static function ($a, $b) {
                return (float)$a['_amount'] <=> (float)$b['_amount'];
            });
            $selected = $estimates[0];
            $isEstimate = true;
        }

        $amount = (float)$selected['_amount'];
        $freeMin = isset($selected['free_shipping_min']) && $selected['free_shipping_min'] !== null
            ? (float)$selected['free_shipping_min']
            : null;
        $freeShipping = $freeMin !== null && $freeMin > 0 && $productPrice >= $freeMin;
        if ($freeShipping) $amount = 0;
        $currency = strtoupper(_str($selected['currency'] ?? 'FC')) ?: 'FC';
        $destination = trim(implode(', ', array_filter([
            _str($selected['commune_name'] ?? ''),
            _str($selected['city_name'] ?? ''),
            _str($selected['country_name'] ?? ''),
        ])));
        $type = strtolower(_str($selected['rule_type'] ?? 'fixed'));
        $days = $type === 'zone' ? '1-3 jours' : ($type === 'weight' ? '3-7 jours' : '2-5 jours');

        return [
            'available' => true,
            'matched' => !$isEstimate,
            'is_estimate' => $isEstimate,
            'amount' => round($amount, 2),
            'currency' => $currency,
            'label' => $freeShipping ? 'Livraison offerte' : (($isEstimate ? 'A partir de ' : '') . number_format($amount, 2, '.', '') . ' ' . $currency),
            'destination_label' => $destination,
            'free_shipping' => $freeShipping,
            'free_shipping_min' => $freeMin,
            'rule_type' => $type,
            'estimated_days' => $days,
            'message' => $isEstimate
                ? 'Tarif indicatif. Le montant exact sera confirme avec votre adresse et les caracteristiques du produit.'
                : 'Tarif applique par la boutique pour votre zone de livraison.',
        ];
    } catch (Throwable $e) {
        error_log('product_delivery_quote: ' . $e->getMessage());
        return $empty;
    }
}

function product_payment_methods(): array {
    $maxicash = trim((string)getenv('MAXICASH_MERCHANT_ID')) !== ''
        && trim((string)getenv('MAXICASH_MERCHANT_PASSWORD')) !== '';
    $flutterwave = trim((string)getenv('FLW_SECRET_KEY')) !== '';
    return [
        [
            'provider' => 'maxicash',
            'label' => 'Mobile Money RDC',
            'description' => 'Paiement securise via MaxiCash',
            'available' => $maxicash,
            'methods' => ['M-Pesa', 'Airtel Money', 'Orange Money'],
        ],
        [
            'provider' => 'flutterwave',
            'label' => 'Carte bancaire',
            'description' => 'Paiement securise via Flutterwave',
            'available' => $flutterwave,
            'methods' => ['Visa', 'Mastercard'],
        ],
    ];
}

$product_id = _int($_GET['product_id'] ?? ($_GET['id'] ?? 0));
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'missing_product_id']);
    exit;
}

try {
    $currencySelect = column_exists($pdo, 'tbl_product', 'product_currency') ? ', product_currency' : '';
    $stmt = $pdo->prepare('SELECT p_id, p_name, p_short_description, p_description, p_feature, p_condition, p_current_price, p_old_price, p_qty, p_featured_photo, p_video, nom_boutique, sku, start_date, end_date, offre_speciale, pourcentage_promo, ecat_id, tcat_id, mcat_id' . $currencySelect . '
                           FROM tbl_product WHERE p_id = ? AND p_is_active = 1 LIMIT 1');
    $stmt->execute([$product_id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$p) {
        echo json_encode(['success' => false, 'error' => 'product_not_found']);
        exit;
    }

    $p['mcat_name'] = '';
    if (table_exists($pdo, 'tbl_mid_category') && (int)($p['mcat_id'] ?? 0) > 0) {
        try {
            $categoryStmt = $pdo->prepare('SELECT mcat_name FROM tbl_mid_category WHERE mcat_id = ? LIMIT 1');
            $categoryStmt->execute([(int)$p['mcat_id']]);
            $p['mcat_name'] = _str($categoryStmt->fetchColumn());
        } catch (Throwable $e) {
            $p['mcat_name'] = '';
        }
    }

    $baseWeb = web_base();
    $appBaseWeb = app_web_base($baseWeb);

    // Boutique id (optional)
    $boutique_id = null;
    $boutique_owner_id = 0;
    if (!empty($p['nom_boutique'])) {
        $bstmt = $pdo->prepare('SELECT id, id_proprietaire FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
        $bstmt->execute([$p['nom_boutique']]);
        $brow = $bstmt->fetch(PDO::FETCH_ASSOC);
        if ($brow) {
            $boutique_id = (int)($brow['id'] ?? 0);
            $boutique_owner_id = (int)($brow['id_proprietaire'] ?? 0);
        }
    }

    // Featured photo URL
    $featured = _str($p['p_featured_photo'] ?? '');
    $featured_rel = safe_rel_path($featured);
    $featured_url = product_media_url($featured_rel, _str($p['nom_boutique'] ?? ''), $baseWeb, $appBaseWeb, 'photo');

    // Video URL (optional)
    $video = _str($p['p_video'] ?? '');
    $video_rel = safe_rel_path($video);
    $video_url = '';
    if ($video_rel !== '' && $baseWeb !== '') {
        $video_url = product_media_url($video_rel, _str($p['nom_boutique'] ?? ''), $baseWeb, $appBaseWeb, 'video');
    }

    // Other photos
    $photo_urls = [];
    $shop = _str($p['nom_boutique'] ?? '');
    $photo_sources = [];
    if (table_exists($pdo, 'tbl_product_photo')) {
        $photoCol = column_exists($pdo, 'tbl_product_photo', 'photo')
            ? 'photo'
            : (column_exists($pdo, 'tbl_product_photo', 'photo_name')
                ? 'photo_name'
                : (column_exists($pdo, 'tbl_product_photo', 'photo_url') ? 'photo_url' : ''));
        $orderCol = column_exists($pdo, 'tbl_product_photo', 'pp_id')
            ? 'pp_id'
            : (column_exists($pdo, 'tbl_product_photo', 'photo_id') ? 'photo_id' : 'p_id');
        if ($photoCol !== '' && column_exists($pdo, 'tbl_product_photo', 'p_id')) {
            $ps = $pdo->prepare("SELECT `$photoCol` AS photo_file FROM tbl_product_photo WHERE p_id = ? ORDER BY `$orderCol` ASC");
            $ps->execute([$product_id]);
            foreach ($ps->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $fn = _str($row['photo_file'] ?? '');
                if ($fn !== '') $photo_sources[$fn] = $fn;
            }
        }
    }

    $condition = json_decode(_str($p['p_condition'] ?? ''), true);
    if (!is_array($condition)) $condition = [];
    foreach ((array)($condition['gallery'] ?? []) as $img) {
        $img = _str($img);
        if ($img !== '') $photo_sources[$img] = $img;
    }
    $thumb = _str($condition['thumb'] ?? '');
    if ($thumb !== '') {
        $photo_sources[$thumb] = $thumb;
    }

    foreach ($photo_sources as $fn) {
        $url = product_media_url(_str($fn), $shop, $baseWeb, $appBaseWeb, 'gallery');
        if ($url !== '') $photo_urls[$url] = $url;
        if (count($photo_urls) >= 12) break;
    }
    $photo_urls = array_values($photo_urls);

    // Sizes
    $sizes = [];
    if (table_exists($pdo, 'tbl_product_size') && table_exists($pdo, 'tbl_size')) {
        $ss = $pdo->prepare('SELECT ps.size_id AS id, s.size_name AS name
                             FROM tbl_product_size ps
                             JOIN tbl_size s ON s.size_id = ps.size_id
                             WHERE ps.p_id = ?
                             ORDER BY s.size_name ASC');
        $ss->execute([$product_id]);
        foreach ($ss->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $sizes[] = ['id' => (int)$r['id'], 'name' => _str($r['name'])];
        }
    }
    if (!$sizes) {
        foreach ((array)($condition['sizes'] ?? []) as $size) {
            $label = _str($size);
            if ($label !== '') $sizes[] = ['id' => 0, 'name' => $label];
        }
    }

    // Colors
    $colors = [];
    if (table_exists($pdo, 'tbl_product_color') && table_exists($pdo, 'tbl_color')) {
        $cs = $pdo->prepare('SELECT pc.color_id AS id, c.color_name AS name, c.color_code AS code
                             FROM tbl_product_color pc
                             JOIN tbl_color c ON c.color_id = pc.color_id
                             WHERE pc.p_id = ?
                             ORDER BY c.color_name ASC');
        $cs->execute([$product_id]);
        foreach ($cs->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $colors[] = ['id' => (int)$r['id'], 'name' => _str($r['name']), 'code' => _str($r['code'] ?? '')];
        }
    }
    if (!$colors) {
        foreach ((array)($condition['colors'] ?? []) as $color) {
            $label = _str($color);
            if ($label !== '') $colors[] = ['id' => 0, 'name' => $label, 'code' => ''];
        }
    }

    // Rating summary
    $ratingRow = ['avg_rating' => 0, 'total_reviews' => 0];
    if (table_exists($pdo, 'tbl_rating')) {
        $rs = $pdo->prepare('SELECT IFNULL(ROUND(AVG(rating), 1), 0) AS avg_rating, COUNT(*) AS total_reviews FROM tbl_rating WHERE p_id = ?');
        $rs->execute([$product_id]);
        $ratingRow = $rs->fetch(PDO::FETCH_ASSOC) ?: $ratingRow;
    }

    $cust_id = isset($_SESSION['customer']['cust_id']) ? (int)$_SESSION['customer']['cust_id'] : 0;

    // Flags
    $is_favorite = false;
    if ($cust_id > 0 && table_exists($pdo, 'favories')) {
        $fs = $pdo->prepare('SELECT COUNT(*) FROM favories WHERE id_produit = ? AND id_client = ?');
        $fs->execute([$product_id, $cust_id]);
        $is_favorite = ((int)$fs->fetchColumn()) > 0;
    }

    $in_compare = false;
    if (isset($_SESSION['compare']) && is_array($_SESSION['compare'])) {
        $in_compare = in_array($product_id, $_SESSION['compare'], true);
    }

    $cart_count = 0;
    if (isset($_SESSION['cart_p_id']) && is_array($_SESSION['cart_p_id'])) {
        $cart_count = count($_SESSION['cart_p_id']);
    }

    // Sold count (best-effort: tbl_order has product_id+quantity)
    $sold_count = 0;
    try {
        $sd = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM tbl_order WHERE product_id = ?');
        $sd->execute([$product_id]);
        $sold_count = (int)$sd->fetchColumn();
    } catch (Exception $e) { $sold_count = 0; }

    $productCurrency = strtoupper(_str($p['product_currency'] ?? 'CDF')) ?: 'CDF';
    $benefits = product_benefits(
        $pdo,
        $cust_id,
        $product_id,
        (int)($boutique_id ?? 0),
        _str($p['nom_boutique'] ?? ''),
        [(int)($p['ecat_id'] ?? 0), (int)($p['tcat_id'] ?? 0), (int)($p['mcat_id'] ?? 0)],
        (float)($p['p_current_price'] ?? 0),
        $productCurrency
    );
    $currentPrice = (float)($p['p_current_price'] ?? 0);
    $oldPrice = (float)($p['p_old_price'] ?? 0);
    $storedDiscount = max(0, min(100, (int)($p['pourcentage_promo'] ?? 0)));
    $computedDiscount = $oldPrice > $currentPrice && $oldPrice > 0
        ? (int)round((1 - ($currentPrice / $oldPrice)) * 100)
        : 0;
    $now = time();
    $offerStartsAt = _str($p['start_date'] ?? '');
    $offerEndsAt = _str($p['end_date'] ?? '');
    $offerActive = (int)($p['offre_speciale'] ?? 0) === 1
        && ($offerStartsAt === '' || strtotime($offerStartsAt) <= $now)
        && ($offerEndsAt === '' || strtotime($offerEndsAt) >= $now);
    $discountPercent = $offerActive ? max($storedDiscount, $computedDiscount) : 0;
    $deliveryQuote = product_delivery_quote($pdo, $cust_id, (int)($boutique_id ?? 0), $currentPrice);
    $paymentMethods = product_payment_methods();

    // Reviews list
    $reviews = [];
    $limit = 6;
    $offset = 0;

    if (table_exists($pdo, 'tbl_rating')) {
    $voteSelect = table_exists($pdo, 'tbl_rating_votes')
        ? ",
              (SELECT COUNT(*) FROM tbl_rating_votes v1 WHERE v1.rt_id = r.rt_id AND v1.vote_type = 'like') AS likes,
              (SELECT COUNT(*) FROM tbl_rating_votes v2 WHERE v2.rt_id = r.rt_id AND v2.vote_type = 'dislike') AS dislikes,
              (SELECT vote_type FROM tbl_rating_votes v3 WHERE v3.rt_id = r.rt_id AND v3.cust_id = :me LIMIT 1) AS user_vote"
        : ", 0 AS likes, 0 AS dislikes, '' AS user_vote";
    $sql = "SELECT
              r.rt_id,
              r.cust_id,
              r.rating,
              r.comment,
              r.images,
              r.date_post,
              c.cust_name,
              c.photo_profil AS avatar" . $voteSelect . "
            FROM tbl_rating r
            LEFT JOIN tbl_customer c ON c.cust_id = r.cust_id
            WHERE r.p_id = :pid
            ORDER BY r.date_post DESC
            LIMIT :lim OFFSET :off";

    $rv = $pdo->prepare($sql);
    if (table_exists($pdo, 'tbl_rating_votes')) $rv->bindValue(':me', $cust_id, PDO::PARAM_INT);
    $rv->bindValue(':pid', $product_id, PDO::PARAM_INT);
    $rv->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $rv->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $rv->execute();

    foreach ($rv->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $avatarFile = _str($r['avatar'] ?? '');
        $avatar_url = '';
        if ($avatarFile !== '' && $baseWeb !== '') {
            $avatar_url = $baseWeb . '/assets/uploads/profil/' . rawurlencode($avatarFile);
        }

        $images = [];
        $imgRaw = _str($r['images'] ?? '');
        if ($imgRaw !== '') {
            $decoded = json_decode($imgRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $imgPath) {
                    $imgPath = _str($imgPath);
                    if ($imgPath === '') continue;
                    if ($baseWeb !== '' && strpos($imgPath, 'http') !== 0) {
                        $images[] = $baseWeb . '/' . ltrim($imgPath, '/');
                    } else {
                        $images[] = $imgPath;
                    }
                    if (count($images) >= 2) break;
                }
            }
        }

        $reviews[] = [
            'id' => (int)$r['rt_id'],
            'author' => _str($r['cust_name'] ?? ('Client #' . (int)$r['cust_id'])),
            'cust_id' => (int)$r['cust_id'],
            'date' => _str($r['date_post'] ?? ''),
            'rating' => (int)$r['rating'],
            'comment' => _str($r['comment'] ?? ''),
            'avatar_url' => $avatar_url,
            'images' => $images,
            'likes' => (int)($r['likes'] ?? 0),
            'dislikes' => (int)($r['dislikes'] ?? 0),
            'user_vote' => _str($r['user_vote'] ?? ''),
        ];
    }
    }

    $affiliate_program = [
        'enabled' => false,
        'commission_type' => 'percent',
        'standard_commission' => 0,
        'ambassador_commission' => 0,
    ];
    if ($boutique_id > 0 && table_exists($pdo, 'nouru_affiliate_product_rates')) {
        try {
            $affiliateStmt = $pdo->prepare('SELECT active, commission_type, standard_commission, ambassador_commission FROM nouru_affiliate_product_rates WHERE boutique_id = ? AND product_id = ? LIMIT 1');
            $affiliateStmt->execute([$boutique_id, (int)$p['p_id']]);
            $affiliateRow = $affiliateStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($affiliateRow) {
                $affiliate_program = [
                    'enabled' => (int)($affiliateRow['active'] ?? 0) === 1,
                    'commission_type' => _str($affiliateRow['commission_type'] ?? 'percent'),
                    'standard_commission' => (float)($affiliateRow['standard_commission'] ?? 0),
                    'ambassador_commission' => (float)($affiliateRow['ambassador_commission'] ?? 0),
                ];
            }
        } catch (Throwable $e) {
            // The product remains purchasable when the optional affiliate module is unavailable.
        }
    }

    echo json_encode([
        'success' => true,
        'product' => [
            'id' => (int)$p['p_id'],
            'web_url' => ($baseWeb !== '' ? ($baseWeb . '/product.php?id=' . (int)$p['p_id']) : ''),
            'name' => _str($p['p_name'] ?? ''),
            'sku' => _str($p['sku'] ?? ''),
            'boutique_name' => _str($p['nom_boutique'] ?? ''),
            'boutique_id' => $boutique_id,
            'category_id' => (int)($p['mcat_id'] ?? 0),
            'category_nom' => _str($p['mcat_name'] ?? ''),
            'price' => (float)($p['p_current_price'] ?? 0),
            'old_price' => $offerActive ? $oldPrice : 0,
            'currency' => $productCurrency,
            'is_special_offer' => $offerActive,
            'discount_percent' => $discountPercent,
            'savings' => $offerActive && $oldPrice > $currentPrice ? round($oldPrice - $currentPrice, 2) : 0,
            'qty' => (int)($p['p_qty'] ?? 0),
            'sold' => $sold_count,
            'start_date' => _str($p['start_date'] ?? ''),
            'end_date' => _str($p['end_date'] ?? ''),
            'short_description' => _str($p['p_short_description'] ?? ''),
            'description' => _str($p['p_description'] ?? ''),
            'features' => _str($p['p_feature'] ?? ''),
            'featured_photo' => $featured_rel,
            'featured_photo_url' => $featured_url,
            'video' => $video_rel,
            'video_url' => $video_url,
        ],
        'photos' => $photo_urls,
        'sizes' => $sizes,
        'colors' => $colors,
        'rating' => [
            'avg' => (float)($ratingRow['avg_rating'] ?? 0),
            'count' => (int)($ratingRow['total_reviews'] ?? 0),
        ],
        'reviews' => $reviews,
        'benefits' => $benefits,
        'commerce' => [
            'delivery' => $deliveryQuote,
            'payment_methods' => $paymentMethods,
        ],
        'affiliate' => $affiliate_program,
        'flags' => [
            'is_favorite' => $is_favorite,
            'in_compare' => $in_compare,
        ],
        'cart' => [
            'count' => $cart_count,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('ajax_product_detail error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
