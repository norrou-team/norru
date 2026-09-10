<?php
// shipping_manager.php
// REQUIRE: $pdo (PDO instance) initialized by including script.

function getCountries(PDO $pdo) {
    $stmt = $pdo->query("SELECT country_id, country_name, country_code FROM tbl_country ORDER BY country_name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getShippingMethods(PDO $pdo) {
    $stmt = $pdo->query("SELECT method_id, method_name FROM tbl_shipping_method ORDER BY method_name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getZonesForCountry(PDO $pdo, int $country_id) {
    $stmt = $pdo->prepare("SELECT z.id, z.zone_name FROM tbl_shipping_zones z JOIN tbl_country c ON z.country_code = c.country_code WHERE c.country_id = ? AND z.is_active = 1");
    // Note: depends on how zones table is structured; if using zone_id field instead adapt.
    $stmt->execute([$country_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetch candidate shipping rates.
 * boutique_id may be null to get platform-level rates.
 */
function getShippingRates(PDO $pdo, ?int $boutique_id, int $country_id, ?int $zone_id = null, ?int $method_id = null) {
    $sql = "SELECT r.* FROM tbl_shipping_rate r WHERE r.country_id = :country_id AND r.is_active = 1";
    if ($boutique_id !== null) {
        $sql .= " AND (r.boutique_id = :boutique_id OR r.boutique_id IS NULL)";
    } else {
        $sql .= " AND r.boutique_id IS NULL";
    }
    if ($zone_id !== null) {
        $sql .= " AND (r.zone_id = :zone_id OR r.zone_id IS NULL)";
    }
    if ($method_id !== null) {
        $sql .= " AND r.method_id = :method_id";
    }
    $sql .= " ORDER BY (r.boutique_id IS NOT NULL) DESC, (r.zone_id IS NOT NULL) DESC, r.min_weight DESC";
    $stmt = $pdo->prepare($sql);
    $params = ['country_id' => $country_id];
    if ($boutique_id !== null) $params['boutique_id'] = $boutique_id;
    if ($zone_id !== null) $params['zone_id'] = $zone_id;
    if ($method_id !== null) $params['method_id'] = $method_id;
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * calculateShippingForCheckout
 * $cart: array of items with p_id, boutique_id, qty, price, weight_kg
 * $shippingChoices: [ boutique_id => ['country_id'=>..,'method_id'=>..,'zone_id'=>..], ... ]
 * returns array with per_boutique and total_shipping
 */
function calculateShippingForCheckout(PDO $pdo, array $cart, array $shippingChoices, float $conversionRate = 1.0) {
    $result = ['per_boutique' => [], 'total_shipping' => 0.0];

    // group cart by boutique
    $byShop = [];
    foreach ($cart as $item) {
        $bid = (int)$item['boutique_id'];
        if (!isset($byShop[$bid])) $byShop[$bid] = [];
        $byShop[$bid][] = $item;
    }

    foreach ($byShop as $boutique_id => $items) {
        $total_weight = 0.0;
        $total_price = 0.0;
        foreach ($items as $it) {
            $qty = max(1, (int)($it['qty'] ?? 1));
            $w = (float)($it['weight_kg'] ?? 0.0);
            $p = (float)($it['price'] ?? 0.0);
            $total_weight += $w * $qty;
            $total_price += $p * $qty;
        }

        $choice = $shippingChoices[$boutique_id] ?? null;
        $country_id = $choice['country_id'] ?? null;
        $zone_id = $choice['zone_id'] ?? null;
        $method_id = $choice['method_id'] ?? null;

        $applied_rule = null;
        $shipping_cost = 0.0;

        if ($country_id !== null) {
            $candidates = getShippingRates($pdo, $boutique_id, (int)$country_id, $zone_id, $method_id);

            $selected = null;
            foreach ($candidates as $r) {
                $minw = (float)$r['min_weight'];
                $maxw = (float)$r['max_weight'];
                if ($total_weight >= $minw && $total_weight <= $maxw) {
                    $selected = $r; break;
                }
            }
            if (!$selected && count($candidates) > 0) $selected = $candidates[0];

            if ($selected) {
                if (!is_null($selected['free_shipping_min']) && $selected['free_shipping_min'] > 0 && $total_price >= (float)$selected['free_shipping_min']) {
                    $shipping_cost = 0.0;
                } else {
                    if ($selected['price_type'] === 'fixed') {
                        $shipping_cost = (float)$selected['price'];
                    } else {
                        $base = (float)$selected['price'];
                        $perkg = (float)$selected['price_per_kg'];
                        $shipping_cost = $base + ($perkg * $total_weight);
                    }
                }
                $applied_rule = $selected;
            } else {
                $shipping_cost = 0.0;
            }
        } else {
            $shipping_cost = 0.0;
            $applied_rule = null;
        }

        $shipping_cost = round($shipping_cost * $conversionRate, 2);

        $result['per_boutique'][$boutique_id] = [
            'shipping' => $shipping_cost,
            'total_weight' => round($total_weight, 3),
            'total_price' => round($total_price, 2),
            'items_count' => count($items),
            'rule' => $applied_rule,
            'choice' => $choice
        ];
        $result['total_shipping'] += $shipping_cost;
    }

    $result['total_shipping'] = round($result['total_shipping'], 2);
    return $result;
}

/* ---------- CRUD helpers for admin ---------- */

function addCountry(PDO $pdo, string $country_name, string $country_code, ?int $zone_id = null) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO tbl_country (zone_id, country_name, country_code) VALUES (?, ?, ?)");
    return $stmt->execute([$zone_id, $country_name, strtoupper($country_code)]);
}

function addMethod(PDO $pdo, string $method_name, string $description = null) {
    $stmt = $pdo->prepare("INSERT INTO tbl_shipping_method (method_name, description) VALUES (?, ?)");
    return $stmt->execute([$method_name, $description]);
}

function addZone(PDO $pdo, string $zone_name) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO tbl_shipping_zone (zone_name) VALUES (?)");
    return $stmt->execute([$zone_name]);
}

function addRate(PDO $pdo, array $r) {
    $stmt = $pdo->prepare("INSERT INTO tbl_shipping_rate 
      (boutique_id, country_id, method_id, zone_id, min_weight, max_weight, price, price_type, price_per_kg, free_shipping_min, currency, carrier_name, estimated_days, is_active)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([
        $r['boutique_id'] ?? null,
        $r['country_id'],
        $r['method_id'],
        $r['zone_id'] ?? null,
        $r['min_weight'] ?? 0,
        $r['max_weight'] ?? 999999,
        $r['price'],
        $r['price_type'] ?? 'weight',
        $r['price_per_kg'] ?? 0,
        $r['free_shipping_min'] ?? null,
        $r['currency'] ?? 'XAF',
        $r['carrier_name'] ?? null,
        $r['estimated_days'] ?? null,
        $r['is_active'] ?? 1
    ]);
}
