<?php
/**
 * Zones de livraison du fournisseur (écran Livraison) : création par noms, sans passer par pays → ville → commune.
 * Requiert _delivery_pro.php.
 */
require_once __DIR__ . '/_delivery_pro.php';

function dp_find_or_create_country(PDO $pdo, int $bid, string $name, string $code = ''): int {
    $key = dp_norm($name);
    $st = $pdo->prepare('SELECT id, country_name FROM tbl_boutique_country WHERE boutique_id = ?');
    $st->execute([$bid]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        if (dp_norm((string)$r['country_name']) === $key) return (int)$r['id'];
    }
    if ($code === '') $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', dp_norm($name)) ?: 'XX', 0, 3));
    $ins = $pdo->prepare('INSERT INTO tbl_boutique_country (boutique_id, country_name, country_code, is_active) VALUES (?,?,?,1)');
    $ins->execute([$bid, $name, $code]);
    return (int)$pdo->lastInsertId();
}

function dp_find_or_create_city(PDO $pdo, int $bid, int $countryId, string $name): int {
    $key = dp_norm($name);
    $st = $pdo->prepare('SELECT id, city_name FROM tbl_boutique_city WHERE boutique_id = ? AND country_id = ?');
    $st->execute([$bid, $countryId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        if (dp_norm((string)$r['city_name']) === $key) return (int)$r['id'];
    }
    $pdo->prepare('INSERT INTO tbl_boutique_city (boutique_id, country_id, city_name) VALUES (?,?,?)')->execute([$bid, $countryId, $name]);
    return (int)$pdo->lastInsertId();
}

function dp_find_or_create_commune(PDO $pdo, int $bid, int $cityId, string $name): int {
    $key = dp_norm($name);
    $st = $pdo->prepare('SELECT id, commune_name FROM tbl_boutique_commune WHERE boutique_id = ? AND city_id = ?');
    $st->execute([$bid, $cityId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        if (dp_norm((string)$r['commune_name']) === $key) return (int)$r['id'];
    }
    $pdo->prepare('INSERT INTO tbl_boutique_commune (boutique_id, city_id, commune_name) VALUES (?,?,?)')->execute([$bid, $cityId, $name]);
    return (int)$pdo->lastInsertId();
}

function dp_zone_payload(array $r): array {
    $scope = dp_rule_scope($r);
    $free = (int)($r['free_always'] ?? 0) === 1;
    $amount = dp_rule_base_amount($r);
    return [
        'id' => (int)$r['id'], 'scope' => $scope, 'title' => dp_s($r['zone_title'] ?? ''),
        'country' => dp_s($r['joined_country_name'] ?? ''), 'province' => dp_s($r['province_name'] ?? ''),
        'city' => dp_s($r['joined_city_name'] ?? ''), 'commune' => dp_s($r['joined_commune_name'] ?? ''), 'quartier' => dp_s($r['quartier_name'] ?? ''),
        'price_type' => $free || $amount <= 0 ? 'free' : 'fixed', 'amount' => $amount, 'currency' => dp_currency($r['currency'] ?? 'USD'),
        'free_min' => (float)($r['free_shipping_min'] ?? 0) > 0 ? (float)$r['free_shipping_min'] : null,
        'days_min' => $r['estimated_days_min'] !== null ? (int)$r['estimated_days_min'] : null,
        'days_max' => $r['estimated_days_max'] !== null ? (int)$r['estimated_days_max'] : null,
        'mode' => dp_s($r['delivery_mode'] ?? 'shop') ?: 'shop', 'active' => (int)($r['is_active'] ?? 1) === 1,
    ];
}

function dp_vendor_zones(PDO $pdo, int $bid): array {
    return array_map('dp_zone_payload', dp_shop_rules($pdo, $bid, false));
}

function dp_save_zone(PDO $pdo, int $bid, array $in): array {
    dp_ensure_schema($pdo);
    $id = (int)($in['id'] ?? $in['zone_id'] ?? 0);
    $scope = strtolower(dp_s($in['scope'] ?? ''));
    if (!in_array($scope, DP_SCOPES, true)) return ['success' => false, 'error' => 'Choisissez le type de zone.'];
    $country = dp_s($in['country'] ?? '');
    $province = dp_s($in['province'] ?? '');
    $city = dp_s($in['city'] ?? '');
    $commune = dp_s($in['commune'] ?? '');
    $quartier = dp_s($in['quartier'] ?? '');
    if ($scope === 'international') { $country = 'International'; $province = $city = $commune = $quartier = ''; }
    if ($country === '') return ['success' => false, 'error' => 'Indiquez le pays.'];
    if (in_array($scope, ['city', 'commune', 'quartier'], true) && $city === '') return ['success' => false, 'error' => 'Indiquez la ville.'];
    if (in_array($scope, ['commune', 'quartier'], true) && $commune === '') return ['success' => false, 'error' => 'Indiquez la commune.'];
    if ($scope === 'quartier' && $quartier === '') return ['success' => false, 'error' => 'Indiquez le quartier.'];
    if ($scope === 'province' && $province === '') return ['success' => false, 'error' => 'Indiquez la province.'];
    if ($scope === 'country') { $province = $city = $commune = $quartier = ''; }
    if ($scope === 'province') { $city = $commune = $quartier = ''; }
    if ($scope === 'city') { $commune = $quartier = ''; }
    if ($scope === 'commune') { $quartier = ''; }

    $free = strtolower(dp_s($in['price_type'] ?? 'fixed')) === 'free';
    $amount = dp_money($in['amount'] ?? 0);
    if (!$free && $amount <= 0) return ['success' => false, 'error' => 'Indiquez le prix de la livraison, ou choisissez « Gratuite ».'];
    $currency = strtoupper(dp_s($in['currency'] ?? 'USD'));
    if (!in_array($currency, ['USD', 'CDF'], true)) $currency = 'USD';
    $freeMinRaw = $in['free_min'] ?? $in['free_shipping_min'] ?? '';
    $freeMin = ($freeMinRaw === '' || $freeMinRaw === null) ? null : dp_money($freeMinRaw);
    if ($freeMin !== null && $freeMin <= 0) $freeMin = null;
    $dMin = (($in['days_min'] ?? '') === '' || ($in['days_min'] ?? null) === null) ? null : max(0, (int)$in['days_min']);
    $dMax = (($in['days_max'] ?? '') === '' || ($in['days_max'] ?? null) === null) ? null : max(0, (int)$in['days_max']);
    if ($dMin !== null && $dMax !== null && $dMax < $dMin) return ['success' => false, 'error' => 'Le délai maximum doit être supérieur ou égal au minimum.'];
    if ($dMax === null && $dMin !== null) $dMax = $dMin;
    $mode = strtolower(dp_s($in['mode'] ?? 'shop'));
    if (!in_array($mode, ['shop', 'nouru', 'partner'], true)) $mode = 'shop';
    $title = mb_substr(dp_s($in['title'] ?? ''), 0, 160);
    $active = (array_key_exists('active', $in) || array_key_exists('is_active', $in)) ? (!empty($in['active'] ?? $in['is_active']) ? 1 : 0) : 1;

    $countryId = dp_find_or_create_country($pdo, $bid, $country, $scope === 'international' ? 'INT' : dp_s($in['country_code'] ?? ''));
    $cityId = $city !== '' ? dp_find_or_create_city($pdo, $bid, $countryId, $city) : null;
    $communeId = ($commune !== '' && $cityId) ? dp_find_or_create_commune($pdo, $bid, $cityId, $commune) : null;

    $dup = $pdo->prepare('SELECT id FROM tbl_shipping_rules WHERE boutique_id = ? AND country_id = ? AND COALESCE(zone_scope, "") = ? AND COALESCE(city_id,0) = ? AND COALESCE(commune_id,0) = ? AND COALESCE(quartier_name,"") = ? AND COALESCE(province_name,"") = ? AND COALESCE(zone_title,"") = ? AND id <> ? LIMIT 1');
    $dup->execute([$bid, $countryId, $scope, (int)$cityId, (int)$communeId, $quartier, $province, $title, $id]);
    if ($dup->fetchColumn()) return ['success' => false, 'error' => 'Cette zone existe déjà. Modifiez-la, ou donnez un intitulé différent (ex. Express).'];

    $vals = [
        'country_id' => $countryId, 'zone_scope' => $scope, 'zone_title' => $title !== '' ? $title : null,
        'province_name' => $province !== '' ? $province : null, 'city_id' => $cityId, 'commune_id' => $communeId, 'quartier_name' => $quartier !== '' ? $quartier : null,
        'estimated_days_min' => $dMin, 'estimated_days_max' => $dMax, 'rule_type' => 'fixed', 'delivery_mode' => $mode,
        'fixed_amount' => $free ? 0 : $amount, 'zone_amount' => null, 'weight_min' => null, 'weight_max' => null, 'weight_amount' => null, 'price_per_kg' => 0,
        'currency' => $currency, 'free_shipping_min' => $free ? null : $freeMin, 'free_always' => $free ? 1 : 0, 'is_active' => $active,
    ];
    if ($id > 0) {
        $own = $pdo->prepare('SELECT id FROM tbl_shipping_rules WHERE id = ? AND boutique_id = ?');
        $own->execute([$id, $bid]);
        if (!$own->fetchColumn()) return ['success' => false, 'error' => 'Zone introuvable.'];
        $sets = [];
        foreach ($vals as $c => $_) $sets[] = "`$c` = :$c";
        $st = $pdo->prepare('UPDATE tbl_shipping_rules SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :zid AND boutique_id = :zbid');
        foreach ($vals as $c => $v) $st->bindValue(':' . $c, $v);
        $st->bindValue(':zid', $id, PDO::PARAM_INT);
        $st->bindValue(':zbid', $bid, PDO::PARAM_INT);
        $st->execute();
    } else {
        $vals['boutique_id'] = $bid;
        $cols = array_keys($vals);
        $st = $pdo->prepare('INSERT INTO tbl_shipping_rules (`' . implode('`,`', $cols) . '`, updated_at) VALUES (' . implode(',', array_map(static fn($c) => ':' . $c, $cols)) . ', NOW())');
        foreach ($vals as $c => $v) $st->bindValue(':' . $c, $v);
        $st->execute();
        $id = (int)$pdo->lastInsertId();
    }
    return ['success' => true, 'zone_id' => $id];
}

function dp_set_zone_active(PDO $pdo, int $bid, int $id, bool $active): array {
    $pdo->prepare('UPDATE tbl_shipping_rules SET is_active = ? WHERE id = ? AND boutique_id = ?')->execute([$active ? 1 : 0, $id, $bid]);
    return ['success' => true];
}

function dp_save_settings(PDO $pdo, int $bid, array $in): array {
    dp_ensure_schema($pdo);
    $cur = strtoupper(dp_s($in['free_shipping_currency'] ?? 'USD'));
    if (!in_array($cur, ['USD', 'CDF'], true)) $cur = 'USD';
    $freeMin = (($in['free_shipping_min'] ?? '') === '' || ($in['free_shipping_min'] ?? null) === null) ? null : dp_money($in['free_shipping_min']);
    if ($freeMin !== null && $freeMin <= 0) $freeMin = null;
    $pMin = max(0, (int)($in['prep_days_min'] ?? 0));
    $pMax = max($pMin, (int)($in['prep_days_max'] ?? $pMin));
    $delivery = array_key_exists('delivery_enabled', $in) ? (!empty($in['delivery_enabled']) ? 1 : 0) : 1;
    $pickup = array_key_exists('pickup_enabled', $in) ? (!empty($in['pickup_enabled']) ? 1 : 0) : 1;
    $pdo->prepare('INSERT INTO nouru_shop_delivery_settings (boutique_id, delivery_enabled, pickup_enabled, prep_days_min, prep_days_max, free_shipping_min, free_shipping_currency) VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE delivery_enabled = VALUES(delivery_enabled), pickup_enabled = VALUES(pickup_enabled), prep_days_min = VALUES(prep_days_min), prep_days_max = VALUES(prep_days_max), free_shipping_min = VALUES(free_shipping_min), free_shipping_currency = VALUES(free_shipping_currency)')
        ->execute([$bid, $delivery, $pickup, $pMin, $pMax, $freeMin, $cur]);
    return ['success' => true];
}
