<?php
/**
 * Moteur de livraison NOURU (zones, tarifs, délais, livraison offerte, adresses, expéditions).
 *
 * Utilisé par api_mobile_orders.php (devis + création de commande), api_vendor_admin_mobile.php (zones
 * du fournisseur) et api_delivery.php (adresses, expéditions, QR de remise).
 * Aucune dépendance aux fonctions mo_* : ce fichier ne requiert que nf_table_exists / nf_table_column_exists.
 */

if (defined('NOURU_DELIVERY_PRO')) return;
define('NOURU_DELIVERY_PRO', true);

const DP_SCOPES = ['quartier', 'commune', 'city', 'province', 'country', 'international'];
const DP_SCOPE_RANK = ['international' => 0, 'country' => 1, 'province' => 2, 'city' => 3, 'commune' => 4, 'quartier' => 5];
const DP_SCOPE_DEFAULT_DAYS = [
    'quartier' => [1, 1], 'commune' => [1, 2], 'city' => [1, 3], 'province' => [2, 5], 'country' => [3, 7], 'international' => [7, 21],
];
const DP_STATUSES = ['PENDING_PAYMENT', 'PAID', 'PROCESSING', 'READY', 'PICKED_UP_BY_COURIER', 'IN_TRANSIT', 'ARRIVING', 'DELIVERED', 'CANCELLED', 'RETURNED'];


function dp_table_exists(PDO $pdo, string $table): bool {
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

function dp_col_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache) && $cache[$key]) return true;
    try {
        $st = $pdo->prepare('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '` LIKE ?');
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function dp_s($v): string { return trim((string)($v ?? '')); }
function dp_money($v): float { return round((float)str_replace(',', '.', (string)($v ?? 0)), 2); }
function dp_currency($v): string {
    $c = strtoupper(dp_s($v));
    return in_array($c, ['USD', 'EUR', 'CDF'], true) ? $c : 'CDF';
}
function dp_convert(float $amount, string $from, string $to): float {
    $rates = ['USD' => 1.0, 'EUR' => 0.92, 'CDF' => 2850.0];
    $from = dp_currency($from); $to = dp_currency($to);
    if ($from === $to) return dp_money($amount);
    return dp_money(($amount / $rates[$from]) * $rates[$to]);
}

function dp_norm(string $value): string {
    $value = strtolower(trim($value));
    if ($value === '') return '';
    if (class_exists('Transliterator')) {
        $t = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
        if ($t) $value = (string)$t->transliterate($value);
    }
    // Sans l'extension intl : accents courants retirés à la main.
    $value = strtr($value, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n']);
    $value = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $value));
    $aliases = [
        'republique democratique du congo' => 'rdc', 'democratic republic of the congo' => 'rdc', 'congo kinshasa' => 'rdc',
        'dr congo' => 'rdc', 'drc' => 'rdc', 'cod' => 'rdc', 'rd congo' => 'rdc', 'congo rdc' => 'rdc', '243' => 'rdc',
        'etats unis' => 'usa', 'united states' => 'usa', 'us' => 'usa',
    ];
    return $aliases[$value] ?? $value;
}

/** Crée / complète le schéma si la migration n'a pas été jouée (idempotent). */
function dp_ensure_schema(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        if (dp_table_exists($pdo, 'tbl_shipping_rules')) {
            foreach ([
                'zone_scope' => 'VARCHAR(20) NULL',
                'zone_title' => 'VARCHAR(160) NULL',
                'delivery_mode' => "VARCHAR(20) NOT NULL DEFAULT 'shop'",
                'free_always' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'updated_at' => 'TIMESTAMP NULL DEFAULT NULL',
            ] as $col => $def) {
                if (!dp_col_exists($pdo, 'tbl_shipping_rules', $col)) $pdo->exec("ALTER TABLE tbl_shipping_rules ADD COLUMN `$col` $def");
            }
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_shop_delivery_settings (
            boutique_id INT NOT NULL PRIMARY KEY, delivery_enabled TINYINT(1) NOT NULL DEFAULT 1, pickup_enabled TINYINT(1) NOT NULL DEFAULT 1,
            prep_days_min INT NOT NULL DEFAULT 0, prep_days_max INT NOT NULL DEFAULT 0, free_shipping_min DECIMAL(12,2) NULL,
            free_shipping_currency VARCHAR(10) NOT NULL DEFAULT 'USD', updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_customer_addresses (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, customer_id INT NOT NULL, label VARCHAR(60) NOT NULL DEFAULT 'Maison',
            recipient_name VARCHAR(160) NOT NULL DEFAULT '', phone VARCHAR(40) NOT NULL DEFAULT '', country VARCHAR(120) NOT NULL DEFAULT '',
            province VARCHAR(120) NOT NULL DEFAULT '', city VARCHAR(120) NOT NULL DEFAULT '', commune VARCHAR(120) NOT NULL DEFAULT '',
            quartier VARCHAR(120) NOT NULL DEFAULT '', avenue VARCHAR(160) NOT NULL DEFAULT '', number VARCHAR(30) NOT NULL DEFAULT '',
            landmark VARCHAR(255) NOT NULL DEFAULT '', latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL,
            instructions VARCHAR(500) NOT NULL DEFAULT '', is_default TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_nca_customer (customer_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_shipments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, payment_id VARCHAR(64) NOT NULL, boutique_id INT NOT NULL, customer_id INT NOT NULL,
            delivery_type VARCHAR(32) NOT NULL DEFAULT 'HOME_DELIVERY', courier_type VARCHAR(20) NOT NULL DEFAULT 'shop', rule_id INT NULL,
            zone_label VARCHAR(255) NOT NULL DEFAULT '', zone_scope VARCHAR(20) NOT NULL DEFAULT '', amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            currency VARCHAR(10) NOT NULL DEFAULT 'CDF', is_free TINYINT(1) NOT NULL DEFAULT 0, eta_min_days INT NULL, eta_max_days INT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'PENDING_PAYMENT', recipient_name VARCHAR(160) NOT NULL DEFAULT '', recipient_phone VARCHAR(40) NOT NULL DEFAULT '',
            address_json LONGTEXT NULL, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL, handoff_token_hash CHAR(64) NULL,
            handoff_token_cipher TEXT NULL, handoff_expires_at DATETIME NULL, handed_at DATETIME NULL, handed_by INT NULL,
            courier_name VARCHAR(160) NULL, courier_phone VARCHAR(40) NULL, delivered_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_shipment_payment_boutique (payment_id, boutique_id), UNIQUE KEY uq_shipment_token (handoff_token_hash),
            KEY idx_shipment_boutique (boutique_id, status), KEY idx_shipment_customer (customer_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_shipment_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, shipment_id BIGINT UNSIGNED NOT NULL, status VARCHAR(32) NOT NULL,
            note VARCHAR(255) NOT NULL DEFAULT '', actor_type VARCHAR(20) NOT NULL DEFAULT 'system', actor_id INT NULL,
            latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_se_shipment (shipment_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        error_log('dp_ensure_schema: ' . $e->getMessage());
    }
}

// ─── Réglages et règles d'une boutique ───────────────────────────────────────

function dp_shop_settings(PDO $pdo, int $boutiqueId): array {
    $defaults = ['delivery_enabled' => true, 'pickup_enabled' => true, 'prep_days_min' => 0, 'prep_days_max' => 0, 'free_shipping_min' => null, 'free_shipping_currency' => 'USD'];
    if ($boutiqueId <= 0) return $defaults;
    dp_ensure_schema($pdo);
    try {
        $st = $pdo->prepare('SELECT * FROM nouru_shop_delivery_settings WHERE boutique_id = ? LIMIT 1');
        $st->execute([$boutiqueId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) return $defaults;
        return [
            'delivery_enabled' => (int)$r['delivery_enabled'] === 1,
            'pickup_enabled' => (int)$r['pickup_enabled'] === 1,
            'prep_days_min' => max(0, (int)$r['prep_days_min']),
            'prep_days_max' => max(0, (int)$r['prep_days_max']),
            'free_shipping_min' => $r['free_shipping_min'] !== null && (float)$r['free_shipping_min'] > 0 ? (float)$r['free_shipping_min'] : null,
            'free_shipping_currency' => dp_currency($r['free_shipping_currency'] ?? 'USD'),
        ];
    } catch (Throwable $e) {
        return $defaults;
    }
}

function dp_rule_scope(array $r): string {
    $scope = dp_s($r['zone_scope'] ?? '');
    if (in_array($scope, DP_SCOPES, true)) return $scope;
    if (dp_s($r['quartier_name'] ?? '') !== '') return 'quartier';
    if (dp_s($r['joined_commune_name'] ?? '') !== '' || (int)($r['commune_id'] ?? 0) > 0) return 'commune';
    if (dp_s($r['joined_city_name'] ?? '') !== '' || (int)($r['city_id'] ?? 0) > 0) return 'city';
    if (dp_s($r['province_name'] ?? '') !== '') return 'province';
    return 'country';
}

/** Règles actives de la boutique avec les noms de pays / ville / commune. */
function dp_shop_rules(PDO $pdo, int $boutiqueId, bool $onlyActive = true): array {
    if ($boutiqueId <= 0 || !dp_table_exists($pdo, 'tbl_shipping_rules')) return [];
    dp_ensure_schema($pdo);
    try {
        $sql = 'SELECT r.*, co.country_name AS joined_country_name, ci.city_name AS joined_city_name, cm.commune_name AS joined_commune_name
                FROM tbl_shipping_rules r
                LEFT JOIN tbl_boutique_country co ON co.id = r.country_id
                LEFT JOIN tbl_boutique_city ci ON ci.id = r.city_id
                LEFT JOIN tbl_boutique_commune cm ON cm.id = r.commune_id
                WHERE r.boutique_id = ?' . ($onlyActive ? ' AND r.is_active = 1 AND COALESCE(co.is_active,1) = 1' : '') . ' ORDER BY r.id ASC';
        $st = $pdo->prepare($sql);
        $st->execute([$boutiqueId]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('dp_shop_rules: ' . $e->getMessage());
        return [];
    }
}

function dp_rule_base_amount(array $r): float {
    $type = strtolower(dp_s($r['rule_type'] ?? 'fixed'));
    if ($type === 'zone') return max(0, (float)($r['zone_amount'] ?? $r['fixed_amount'] ?? 0));
    if ($type === 'weight') return max(0, (float)($r['weight_amount'] ?? $r['price_per_kg'] ?? 0));
    return max(0, (float)($r['fixed_amount'] ?? $r['zone_amount'] ?? 0));
}

// ─── Adresse structurée ──────────────────────────────────────────────────────

function dp_address(array $a): array {
    $lat = $a['latitude'] ?? $a['lat'] ?? null;
    $lng = $a['longitude'] ?? $a['lng'] ?? null;
    return [
        'id' => (int)($a['id'] ?? $a['address_id'] ?? 0),
        'label' => dp_s($a['label'] ?? ''),
        'recipient_name' => dp_s($a['recipient_name'] ?? $a['recipient'] ?? $a['name'] ?? ''),
        'phone' => dp_s($a['phone'] ?? ''),
        'country' => dp_s($a['country'] ?? ''),
        'province' => dp_s($a['province'] ?? ''),
        'city' => dp_s($a['city'] ?? ''),
        'commune' => dp_s($a['commune'] ?? ''),
        'quartier' => dp_s($a['quartier'] ?? ''),
        'avenue' => dp_s($a['avenue'] ?? ''),
        'number' => dp_s($a['number'] ?? ''),
        'landmark' => dp_s($a['landmark'] ?? ''),
        'latitude' => is_numeric($lat) && (float)$lat != 0 ? round((float)$lat, 7) : null,
        'longitude' => is_numeric($lng) && (float)$lng != 0 ? round((float)$lng, 7) : null,
        'instructions' => dp_s($a['instructions'] ?? ''),
    ];
}

function dp_address_line(array $a): string {
    $street = trim(dp_s($a['number'] ?? '') . ' ' . dp_s($a['avenue'] ?? ''));
    $parts = array_values(array_filter([$street, dp_s($a['quartier'] ?? ''), dp_s($a['commune'] ?? ''), dp_s($a['city'] ?? ''), dp_s($a['province'] ?? ''), dp_s($a['country'] ?? '')], static fn($p) => $p !== ''));
    $line = implode(', ', array_unique($parts));
    $landmark = dp_s($a['landmark'] ?? '');
    return $landmark !== '' ? $line . ' (près de ' . $landmark . ')' : $line;
}

function dp_customer_address(PDO $pdo, int $customerId, int $id): ?array {
    if ($id <= 0 || $customerId <= 0) return null;
    dp_ensure_schema($pdo);
    $st = $pdo->prepare('SELECT * FROM nouru_customer_addresses WHERE id = ? AND customer_id = ? LIMIT 1');
    $st->execute([$id, $customerId]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ? dp_address($r) + ['is_default' => (int)$r['is_default'] === 1] : null;
}

/** Adresse effective d'une boutique : adresse enregistrée > adresse saisie > adresse globale héritée. */
function dp_plan_address(PDO $pdo, int $customerId, array $plan, array $fallback): array {
    $addressId = (int)($plan['address_id'] ?? 0);
    if ($addressId > 0) {
        $saved = dp_customer_address($pdo, $customerId, $addressId);
        if ($saved) return $saved;
    }
    if (is_array($plan['address'] ?? null) && $plan['address']) {
        $typed = dp_address($plan['address']);
        if ($typed['country'] !== '' || $typed['city'] !== '' || $typed['commune'] !== '') return $typed;
    }
    return dp_address($fallback);
}

// ─── Correspondance zone / adresse ───────────────────────────────────────────

/** Score de spécificité si la règle couvre l'adresse, sinon null. */
function dp_rule_score(array $rule, array $addr, array $domesticCountries): ?int {
    $scope = dp_rule_scope($rule);
    $country = dp_norm($addr['country'] ?? '');
    $province = dp_norm($addr['province'] ?? '');
    $city = dp_norm($addr['city'] ?? '');
    $commune = dp_norm($addr['commune'] ?? '');
    $quartier = dp_norm($addr['quartier'] ?? '');
    $rCountry = dp_norm(dp_s($rule['joined_country_name'] ?? ''));
    $rProvince = dp_norm(dp_s($rule['province_name'] ?? ''));
    $rCity = dp_norm(dp_s($rule['joined_city_name'] ?? ''));
    $rCommune = dp_norm(dp_s($rule['joined_commune_name'] ?? ''));
    $rQuartier = dp_norm(dp_s($rule['quartier_name'] ?? ''));

    if ($scope === 'international') {
        if ($country === '') return null;
        return in_array($country, $domesticCountries, true) ? null : 0;
    }
    if ($rCountry !== '' && $country !== $rCountry) return null;
    if ($rProvince !== '' && $province !== $rProvince && $city !== $rProvince) return null;
    // La ville de la règle peut être saisie comme « province » côté client (ex. Kinshasa).
    if ($rCity !== '' && $city !== $rCity && $province !== $rCity) return null;
    if ($rCommune !== '' && $commune !== $rCommune) return null;
    if ($rQuartier !== '' && $quartier !== $rQuartier) return null;
    return DP_SCOPE_RANK[$scope] ?? 1;
}

function dp_days_label(?int $min, ?int $max): string {
    if ($max === null || $max <= 0) return $min !== null && $min <= 0 ? "Aujourd'hui" : '';
    if ($min === null) $min = $max;
    if ($max <= 1 && $min <= 1) return $min <= 0 ? "Aujourd'hui" : 'Demain';
    return $min === $max ? ($max . ' jours') : ($min . '–' . $max . ' jours');
}

function dp_french_date(int $ts): string {
    $days = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return $days[(int)date('w', $ts)] . ' ' . date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1];
}

/** Délai total = préparation boutique + trajet de la zone. */
function dp_eta(array $rule, string $scope, array $settings): array {
    $rMin = isset($rule['estimated_days_min']) && $rule['estimated_days_min'] !== null ? (int)$rule['estimated_days_min'] : null;
    $rMax = isset($rule['estimated_days_max']) && $rule['estimated_days_max'] !== null ? (int)$rule['estimated_days_max'] : null;
    $guess = false;
    if (($rMin === null || $rMin <= 0) && ($rMax === null || $rMax <= 0)) {
        [$rMin, $rMax] = DP_SCOPE_DEFAULT_DAYS[$scope] ?? [2, 5];
        $guess = true;
    }
    if ($rMax === null || $rMax < ($rMin ?? 0)) $rMax = $rMin;
    if ($rMin === null) $rMin = $rMax;
    $min = $rMin + (int)$settings['prep_days_min'];
    $max = $rMax + max((int)$settings['prep_days_max'], (int)$settings['prep_days_min']);
    $now = time();
    $from = strtotime('+' . $min . ' day', $now);
    $to = strtotime('+' . $max . ' day', $now);
    return [
        'min' => $min, 'max' => $max, 'estimated' => $guess,
        'label' => dp_days_label($min, $max),
        'from' => date('Y-m-d', $from), 'to' => date('Y-m-d', $to),
        'date_label' => $max <= 0 ? "Aujourd'hui" : ($min === $max ? 'Le ' . dp_french_date($to) : dp_french_date($from) . ' – ' . dp_french_date($to)),
    ];
}

/** Montant de la livraison + logique « offerte » (règle, seuil de la zone ou seuil de la boutique). */
function dp_price(array $rule, array $settings, float $shopSubtotal, string $displayCurrency): array {
    $ruleCurrency = dp_currency($rule['currency'] ?? $displayCurrency);
    $base = dp_convert(dp_rule_base_amount($rule), $ruleCurrency, $displayCurrency);
    $thresholds = [];
    if ((float)($rule['free_shipping_min'] ?? 0) > 0) $thresholds[] = dp_convert((float)$rule['free_shipping_min'], $ruleCurrency, $displayCurrency);
    if (($settings['free_shipping_min'] ?? null) !== null) $thresholds[] = dp_convert((float)$settings['free_shipping_min'], (string)$settings['free_shipping_currency'], $displayCurrency);
    $threshold = $thresholds ? min($thresholds) : null;
    $always = (int)($rule['free_always'] ?? 0) === 1 || $base <= 0;
    $free = $always || ($threshold !== null && $shopSubtotal >= $threshold);
    return [
        'amount' => $free ? 0.0 : $base,
        'base_amount' => $base,
        'is_free' => $free,
        'free_reason' => $always ? 'always' : ($free ? 'threshold' : null),
        'free_threshold' => $threshold !== null ? dp_money($threshold) : null,
        'free_remaining' => (!$free && $threshold !== null) ? dp_money($threshold - $shopSubtotal) : null,
    ];
}

/** Zones desservies, lisibles par le client (« Gombe », « Kinshasa », « Tout le pays », « International »). */
function dp_covered_labels(array $rules): array {
    $out = [];
    foreach ($rules as $r) {
        $scope = dp_rule_scope($r);
        $label = $scope === 'international' ? 'International' : ($scope === 'country' ? 'Tout ' . dp_s($r['joined_country_name'] ?? 'le pays') : (dp_s($r['quartier_name'] ?? '') ?: dp_s($r['joined_commune_name'] ?? '') ?: dp_s($r['province_name'] ?? '') ?: dp_s($r['joined_city_name'] ?? '')));
        if ($label !== '') $out[$label] = true;
    }
    return array_slice(array_keys($out), 0, 12);
}

/**
 * Devis de livraison d'UNE boutique.
 * $shop : boutique_id, name, subtotal, currency ; $plan : mode (delivery|pickup), rule_id, address_id/address.
 */
function dp_quote_shop(PDO $pdo, array $shop, array $plan, array $addr): array {
    $bid = (int)$shop['boutique_id'];
    $currency = dp_currency($shop['currency'] ?? 'CDF');
    $settings = dp_shop_settings($pdo, $bid);
    $mode = strtolower(dp_s($plan['mode'] ?? 'delivery')) === 'pickup' ? 'pickup' : 'delivery';
    $base = $shop + [
        'mode' => $mode, 'currency' => $currency, 'amount' => 0.0, 'rule_id' => 0, 'zone_label' => '', 'delivery_scope' => '',
        'selected_manually' => false, 'status' => 'ok', 'amount_pending' => false, 'is_free' => false, 'free_shipping_min' => null,
        'free_remaining' => null, 'estimated_label' => '', 'eta' => null, 'choices' => [], 'address' => $addr,
        'pickup_available' => $settings['pickup_enabled'], 'delivery_available' => $settings['delivery_enabled'], 'reason' => '',
    ];

    if ($mode === 'pickup') {
        if (!$settings['pickup_enabled']) {
            return ['status' => 'unavailable', 'delivery_scope' => 'unavailable', 'zone_label' => 'Retrait indisponible', 'reason' => 'Cette boutique ne propose pas le retrait en magasin.'] + $base;
        }
        $store = function_exists('nf_store_pickup_store') ? nf_store_pickup_store($pdo, $bid) : ['name' => (string)$shop['name'], 'address' => '', 'phone' => ''];
        return [
            'status' => 'pickup', 'is_free' => true, 'delivery_scope' => 'store_pickup', 'zone_label' => 'Retrait gratuit en boutique',
            'estimated_label' => 'Disponible dès que la boutique confirme', 'store' => $store, 'amount' => 0.0,
        ] + $base;
    }

    if (!$settings['delivery_enabled']) {
        return ['status' => 'unavailable', 'delivery_scope' => 'unavailable', 'zone_label' => 'Livraison désactivée', 'reason' => 'Cette boutique ne livre pas pour le moment.'] + $base;
    }

    $rules = dp_shop_rules($pdo, $bid);
    if (!$rules) {
        return ['status' => 'to_confirm', 'amount_pending' => true, 'delivery_scope' => 'manual', 'zone_label' => 'Tarif confirmé par la boutique', 'reason' => "La boutique n'a pas encore défini ses zones : elle confirme le tarif après la commande."] + $base;
    }

    $base['covered'] = dp_covered_labels($rules);
    $hasAddress = dp_norm($addr['country'] ?? '') !== '' && (dp_norm($addr['city'] ?? '') !== '' || dp_norm($addr['commune'] ?? '') !== '' || dp_norm($addr['province'] ?? '') !== '');
    if (!$hasAddress) {
        return ['status' => 'address_required', 'delivery_scope' => 'address_required', 'zone_label' => 'Adresse à choisir', 'reason' => 'Choisissez une adresse pour calculer la livraison.'] + $base;
    }

    $domestic = [];
    foreach ($rules as $r) {
        if (dp_rule_scope($r) !== 'international') $domestic[dp_norm(dp_s($r['joined_country_name'] ?? ''))] = true;
    }
    $domestic = array_keys(array_filter($domestic, static fn($k) => $k !== '' || true));

    $matches = [];
    foreach ($rules as $r) {
        $score = dp_rule_score($r, $addr, $domestic);
        if ($score === null) continue;
        $r['_score'] = $score;
        $matches[] = $r;
    }
    if (!$matches) {
        $where = trim(implode(', ', array_filter([dp_s($addr['commune'] ?? ''), dp_s($addr['city'] ?? ''), dp_s($addr['country'] ?? '')])));
        return [
            'status' => 'unavailable', 'delivery_scope' => 'unavailable', 'zone_label' => 'Ne livre pas à cette adresse',
            'reason' => $shop['name'] . ' ne livre pas' . ($where !== '' ? ' à ' . $where : ' à cette adresse') . '.',
        ] + $base;
    }

    // La zone la plus précise l'emporte ; les règles de même précision restent proposées (standard / express…).
    $top = max(array_map(static fn($r) => (int)$r['_score'], $matches));
    $best = array_values(array_filter($matches, static fn($r) => (int)$r['_score'] === $top));
    $subtotal = (float)$shop['subtotal'];
    $choices = [];
    foreach ($best as $r) {
        $scope = dp_rule_scope($r);
        $price = dp_price($r, $settings, $subtotal, $currency);
        $eta = dp_eta($r, $scope, $settings);
        $parts = array_values(array_filter([dp_s($r['joined_country_name'] ?? ''), dp_s($r['province_name'] ?? ''), dp_s($r['joined_city_name'] ?? ''), dp_s($r['joined_commune_name'] ?? ''), dp_s($r['quartier_name'] ?? '')]));
        $title = dp_s($r['zone_title'] ?? '');
        $label = $title !== '' ? $title : ($scope === 'international' ? 'International' : ($scope === 'country' ? 'National · ' . dp_s($r['joined_country_name'] ?? '') : implode(' / ', array_slice($parts, 1) ?: $parts)));
        $choices[] = [
            'rule_id' => (int)$r['id'], 'label' => $label, 'delivery_scope' => $scope, 'delivery_mode' => dp_s($r['delivery_mode'] ?? 'shop') ?: 'shop',
            'amount' => $price['amount'], 'base_amount' => $price['base_amount'], 'currency' => $currency, 'is_free' => $price['is_free'],
            'free_reason' => $price['free_reason'], 'free_threshold' => $price['free_threshold'], 'free_remaining' => $price['free_remaining'],
            'estimated_label' => $eta['label'], 'eta' => $eta, 'country' => dp_s($r['joined_country_name'] ?? ''), 'city' => dp_s($r['joined_city_name'] ?? ''),
            'commune' => dp_s($r['joined_commune_name'] ?? ''),
        ];
    }
    usort($choices, static fn($a, $b) => ($a['amount'] <=> $b['amount']) ?: ($a['rule_id'] <=> $b['rule_id']));
    $selected = $choices[0];
    $manual = false;
    $requested = (int)($plan['rule_id'] ?? 0);
    if ($requested > 0) {
        foreach ($choices as $c) {
            if ((int)$c['rule_id'] === $requested) { $selected = $c; $manual = true; break; }
        }
    }

    return [
        'status' => 'ok', 'amount' => $selected['amount'], 'rule_id' => $selected['rule_id'], 'zone_label' => $selected['label'],
        'delivery_scope' => $selected['delivery_scope'], 'delivery_mode' => $selected['delivery_mode'], 'selected_manually' => $manual,
        'is_free' => $selected['is_free'], 'free_reason' => $selected['free_reason'], 'free_shipping_min' => $selected['free_threshold'],
        'free_remaining' => $selected['free_remaining'], 'estimated_label' => $selected['estimated_label'], 'eta' => $selected['eta'], 'choices' => $choices,
    ] + $base;
}

/** Devis complet : un plan par boutique. Renvoie la structure `shipping` compatible avec l'ancien panier. */
function dp_quote_plans(PDO $pdo, array $items, array $plans, array $fallbackAddress, string $orderCurrency, int $customerId): array {
    $shops = [];
    foreach ($items as $item) {
        $bid = (int)($item['boutique_id'] ?? 0);
        if ($bid <= 0) continue;
        if (!isset($shops[$bid])) $shops[$bid] = ['boutique_id' => $bid, 'name' => (string)$item['nom_boutique'], 'subtotal' => 0.0, 'currency' => $orderCurrency];
        $shops[$bid]['subtotal'] += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    $details = [];
    $total = 0.0;
    $blocking = [];
    $pickupCount = 0;
    $deliveryCount = 0;
    foreach ($shops as $bid => $shop) {
        $plan = is_array($plans[$bid] ?? null) ? $plans[$bid] : (is_array($plans[(string)$bid] ?? null) ? $plans[(string)$bid] : []);
        $addr = dp_plan_address($pdo, $customerId, $plan, $fallbackAddress);
        $d = dp_quote_shop($pdo, $shop, $plan, $addr);
        $details[] = $d;
        if ($d['mode'] === 'pickup') $pickupCount++; else $deliveryCount++;
        if (in_array($d['status'], ['unavailable', 'address_required'], true)) {
            $blocking[] = ['boutique_id' => $bid, 'name' => $shop['name'], 'status' => $d['status'], 'reason' => $d['reason'] ?: $d['zone_label']];
        } else {
            $total += (float)$d['amount'];
        }
    }
    $type = $pickupCount > 0 && $deliveryCount > 0 ? 'MIXED' : ($pickupCount > 0 ? 'STORE_PICKUP' : 'HOME_DELIVERY');
    $first = $blocking[0] ?? null;
    return [
        'ready' => !$blocking,
        'code' => $blocking ? ($first['status'] === 'address_required' ? 'address_required' : 'zone_unavailable') : 'ok',
        'error' => $blocking ? implode(' ', array_map(static fn($b) => $b['reason'], $blocking)) : null,
        'amount' => dp_money($total),
        'shops' => $details,
        'blocking' => $blocking,
        'delivery_type' => $type,
        'location' => dp_address($fallbackAddress),
        'available_locations' => ['countries' => [], 'provinces' => [], 'cities' => [], 'communes' => [], 'quartiers' => [], 'pickup_points' => []],
        'per_shop' => true,
    ];
}

// ─── Expéditions ─────────────────────────────────────────────────────────────

function dp_token_hash(string $token): string {
    $secret = function_exists('nf_store_pickup_secret') ? nf_store_pickup_secret() : 'nouru-shipment';
    return hash_hmac('sha256', $token, $secret);
}

function dp_shipment_event(PDO $pdo, int $shipmentId, string $status, string $note = '', string $actorType = 'system', ?int $actorId = null, $lat = null, $lng = null): void {
    $pdo->prepare('INSERT INTO nouru_shipment_events (shipment_id, status, note, actor_type, actor_id, latitude, longitude) VALUES (?,?,?,?,?,?,?)')
        ->execute([$shipmentId, $status, mb_substr($note, 0, 250), $actorType, $actorId, is_numeric($lat) ? $lat : null, is_numeric($lng) ? $lng : null]);
}

/** Crée une expédition par boutique livrée (le retrait en boutique garde son propre ticket). */
function dp_create_shipments(PDO $pdo, string $paymentId, int $customerId, array $delivery): void {
    dp_ensure_schema($pdo);
    foreach (($delivery['shops'] ?? []) as $d) {
        if (($d['mode'] ?? 'delivery') !== 'delivery') continue;
        $bid = (int)($d['boutique_id'] ?? 0);
        if ($bid <= 0) continue;
        try {
            $addr = is_array($d['address'] ?? null) ? $d['address'] : [];
            $token = bin2hex(random_bytes(24));
            $eta = is_array($d['eta'] ?? null) ? $d['eta'] : [];
            $cipher = function_exists('nf_store_pickup_encrypt') ? nf_store_pickup_encrypt($token) : $token;
            $st = $pdo->prepare('INSERT INTO nouru_shipments (payment_id, boutique_id, customer_id, delivery_type, courier_type, rule_id, zone_label, zone_scope, amount, currency, is_free, eta_min_days, eta_max_days, status, recipient_name, recipient_phone, address_json, latitude, longitude, handoff_token_hash, handoff_token_cipher, handoff_expires_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE updated_at = NOW()');
            $st->execute([
                $paymentId, $bid, $customerId, 'HOME_DELIVERY', dp_s($d['delivery_mode'] ?? 'shop') ?: 'shop', (int)($d['rule_id'] ?? 0) ?: null,
                dp_s($d['zone_label'] ?? ''), dp_s($d['delivery_scope'] ?? ''), dp_money($d['amount'] ?? 0), dp_currency($d['currency'] ?? 'CDF'), !empty($d['is_free']) ? 1 : 0,
                isset($eta['min']) ? (int)$eta['min'] : null, isset($eta['max']) ? (int)$eta['max'] : null, 'PENDING_PAYMENT',
                dp_s($addr['recipient_name'] ?? ''), dp_s($addr['phone'] ?? ''), json_encode($addr, JSON_UNESCAPED_UNICODE),
                $addr['latitude'] ?? null, $addr['longitude'] ?? null, dp_token_hash($token), $cipher, date('Y-m-d H:i:s', strtotime('+45 days')),
            ]);
            $id = (int)$pdo->lastInsertId();
            if ($id > 0) dp_shipment_event($pdo, $id, 'PENDING_PAYMENT', 'Commande créée, en attente de paiement', 'system');
        } catch (Throwable $e) {
            error_log('dp_create_shipments: ' . $e->getMessage());
        }
    }
}

function dp_norm_text(string $s): string {
    $s = strtolower($s);
    return (string)preg_replace('/[^a-z0-9]+/', ' ', strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']));
}

/** Statut dérivé de la commande boutique (tbl_payment_boutique) + événements de l'expédition. */
function dp_derive_status(array $shopRow, array $shipment): string {
    $pay = dp_norm_text(dp_s($shopRow['payment_status'] ?? ''));
    $ship = dp_norm_text(dp_s($shopRow['shipping_status'] ?? ''));
    if (preg_match('/(annul|cancel|echou|fail|expir)/', $pay . ' ' . $ship)) return 'CANCELLED';
    if (preg_match('/(retourn|return|refund|rembours)/', $ship)) return 'RETURNED';
    $paid = (bool)preg_match('/(complet|pay|succe|paid|valid)/', $pay) && !preg_match('/(attente|pending|unpaid|non pay)/', $pay);
    if (!$paid) return 'PENDING_PAYMENT';
    if (preg_match('/^(livr|deliver|termin|complet)/', $ship)) return 'DELIVERED';
    if (preg_match('/(arriv)/', $ship)) return 'ARRIVING';
    if (!empty($shipment['handed_at']) && !preg_match('/(exped|ship|route|transit)/', $ship)) return 'PICKED_UP_BY_COURIER';
    if (preg_match('/(exped|ship|route|transit|cours de livraison|dispatch)/', $ship)) return 'IN_TRANSIT';
    if (!empty($shipment['handed_at'])) return 'PICKED_UP_BY_COURIER';
    if (!empty($shipment['ready_flag'])) return 'READY';
    if (preg_match('/(pret|ready)/', $ship)) return 'READY';
    if (preg_match('/(prep|process|en cours|accept|confirm)/', $ship)) return 'PROCESSING';
    return 'PAID';
}

function dp_status_label(string $status): string {
    return [
        'PENDING_PAYMENT' => 'En attente de paiement', 'PAID' => 'Payée', 'PROCESSING' => 'En préparation', 'READY' => 'Prête',
        'PICKED_UP_BY_COURIER' => 'Remise au livreur', 'IN_TRANSIT' => 'En route', 'ARRIVING' => 'Bientôt chez vous',
        'DELIVERED' => 'Livrée', 'CANCELLED' => 'Annulée', 'RETURNED' => 'Retournée',
    ][$status] ?? $status;
}

/** Recalcule le statut depuis la commande boutique et journalise tout changement. */
function dp_sync_shipment(PDO $pdo, array $shipment): array {
    $id = (int)$shipment['id'];
    $st = $pdo->prepare('SELECT payment_status, shipping_status FROM tbl_payment_boutique WHERE payment_id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$shipment['payment_id'], $shipment['boutique_id']]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $ev = $pdo->prepare("SELECT COUNT(*) FROM nouru_shipment_events WHERE shipment_id = ? AND status = 'READY'");
    $ev->execute([$id]);
    $shipment['ready_flag'] = (int)$ev->fetchColumn() > 0;
    $next = $row ? dp_derive_status($row, $shipment) : (string)$shipment['status'];
    if ($next !== (string)$shipment['status']) {
        $upd = $pdo->prepare('UPDATE nouru_shipments SET status = ?, delivered_at = IF(? = \'DELIVERED\', NOW(), delivered_at) WHERE id = ?');
        $upd->execute([$next, $next, $id]);
        if ($next !== 'READY' || !$shipment['ready_flag']) dp_shipment_event($pdo, $id, $next, dp_status_label($next), 'system');
        $shipment['status'] = $next;
    }
    return $shipment;
}

function dp_shipment_events(PDO $pdo, int $shipmentId): array {
    $st = $pdo->prepare('SELECT status, note, actor_type, created_at FROM nouru_shipment_events WHERE shipment_id = ? ORDER BY id ASC');
    $st->execute([$shipmentId]);
    return array_map(static fn($e) => ['status' => $e['status'], 'label' => dp_status_label((string)$e['status']), 'note' => $e['note'], 'actor' => $e['actor_type'], 'at' => $e['created_at']], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

/** Payload sûr pour le client (QR visible seulement une fois payée, tant que non remise). */
function dp_shipment_payload(PDO $pdo, array $s, bool $forCustomer = true): array {
    $addr = json_decode((string)($s['address_json'] ?? ''), true);
    $addr = is_array($addr) ? $addr : [];
    $out = [
        'id' => (int)$s['id'], 'payment_id' => (string)$s['payment_id'], 'boutique_id' => (int)$s['boutique_id'],
        'status' => (string)$s['status'], 'status_label' => dp_status_label((string)$s['status']),
        'courier_type' => (string)$s['courier_type'], 'zone_label' => (string)$s['zone_label'], 'zone_scope' => (string)$s['zone_scope'],
        'amount' => (float)$s['amount'], 'currency' => (string)$s['currency'], 'is_free' => (int)$s['is_free'] === 1,
        'eta_min_days' => $s['eta_min_days'] !== null ? (int)$s['eta_min_days'] : null, 'eta_max_days' => $s['eta_max_days'] !== null ? (int)$s['eta_max_days'] : null,
        'eta_label' => dp_days_label($s['eta_min_days'] !== null ? (int)$s['eta_min_days'] : null, $s['eta_max_days'] !== null ? (int)$s['eta_max_days'] : null),
        'address' => $addr, 'address_line' => dp_address_line($addr), 'courier_name' => (string)($s['courier_name'] ?? ''), 'courier_phone' => (string)($s['courier_phone'] ?? ''),
        'handed_at' => $s['handed_at'] ?? null, 'delivered_at' => $s['delivered_at'] ?? null, 'created_at' => $s['created_at'] ?? null,
        'events' => dp_shipment_events($pdo, (int)$s['id']),
    ];
    $active = !in_array($s['status'], ['PENDING_PAYMENT', 'CANCELLED', 'RETURNED', 'DELIVERED'], true) && empty($s['handed_at']);
    if ($forCustomer && $active && function_exists('nf_store_pickup_decrypt')) {
        $token = nf_store_pickup_decrypt((string)($s['handoff_token_cipher'] ?? ''));
        if ($token !== '') {
            $out['qr_payload'] = json_encode(['type' => 'NOURU_SHIPMENT', 'v' => 1, 'p' => (string)$s['payment_id'], 'b' => (int)$s['boutique_id'], 't' => $token], JSON_UNESCAPED_SLASHES);
            $out['qr_expires_at'] = $s['handoff_expires_at'];
        }
    }
    return $out;
}
