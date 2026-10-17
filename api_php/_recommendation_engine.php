<?php
require_once __DIR__ . '/_product_search.php';

function shr_s($value): string { return trim((string)($value ?? '')); }

// Vérifications de schéma : requête directe « LIMIT 0 » (SHOW TABLES / SHOW COLUMNS coûtent 10 à 50 ms sur MariaDB).
function shr_table_exists(PDO $pdo, string $table): bool {
    require_once __DIR__ . '/_product_search.php';
    return nouru_search_table_exists($pdo, $table);
}

function shr_column_exists(PDO $pdo, string $table, string $column): bool {
    require_once __DIR__ . '/_product_search.php';
    return nouru_search_column_exists($pdo, $table, $column);
}

function shr_customer_id(): int {
    $customer = $_SESSION['customer'] ?? [];
    return is_array($customer) ? (int)($customer['cust_id'] ?? $customer['id'] ?? 0) : 0;
}

function shr_project_base(): string {
    $host = shr_s($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return '';
    $https = strtolower(shr_s($_SERVER['HTTPS'] ?? ''));
    $scheme = ($https !== '' && $https !== 'off') ? 'https' : 'http';
    $script = str_replace('\\', '/', shr_s($_SERVER['SCRIPT_NAME'] ?? ''));
    $marker = '/nouru_/app/api_php/';
    $pos = strpos($script, $marker);
    $root = $pos === false ? '' : rtrim(substr($script, 0, $pos), '/');
    return $scheme . '://' . $host . $root;
}

function shr_media_url(string $value, string $shop = '', string $kind = 'product'): string {
    $value = shr_s($value);
    if ($value === '') return '';
    $httpPosition = stripos($value, 'http://');
    $httpsPosition = stripos($value, 'https://');
    $positions = array_values(array_filter([$httpPosition, $httpsPosition], static fn($position): bool => $position !== false));
    if ($positions) $value = substr($value, min($positions));
    if (preg_match('#^https?://#i', $value)) {
        $path = rawurldecode((string)(parse_url($value, PHP_URL_PATH) ?: ''));
        $marker = '/00/htdocs/EVANTO/KIMRAH/';
        $markerPosition = stripos($path, $marker);
        if ($markerPosition !== false) {
            $relative = ltrim(substr($path, $markerPosition + strlen($marker)), '/');
            $uploadProxy = 'nouru_/app/api_php/upload_media.php/uploads/';
            if (strpos($relative, $uploadProxy) === 0) {
                $relative = 'uploads/' . substr($relative, strlen($uploadProxy));
            }
            return rtrim(shr_project_base(), '/') . '/' . str_replace(' ', '%20', $relative);
        }
        return $value;
    }
    $value = ltrim(str_replace(['..\\', '../', '\\'], ['', '', '/'], $value), '/');
    $base = shr_project_base();
    if (strpos($value, 'nouru_/app/') === 0 || strpos($value, 'boutique/') === 0 || strpos($value, 'assets/') === 0) {
        return rtrim($base, '/') . '/' . str_replace(' ', '%20', $value);
    }
    if ($kind === 'slider') {
        return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($shop) . '/' . rawurlencode($value);
    }
    return rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($value);
}

function shr_money(float $amount, string $currency): string {
    $currency = strtoupper(shr_s($currency)) ?: 'CDF';
    return number_format($amount, 0, ',', ' ') . ' ' . $currency;
}

function shr_event_weight(string $event): float {
    return [
        'purchase' => 14.0,
        'checkout_start' => 8.0,
        'add_to_cart' => 6.0,
        'wishlist_add' => 5.0,
        'favorite_toggle' => 4.0,
        'product_share' => 4.0,
        'live_join' => 3.5,
        'recommendation_click' => 2.5,
        'product_dwell' => 2.0,
        'product_view' => 1.0,
        'page_view' => 0.25,
    ][$event] ?? 0.2;
}

function shr_analytics(PDO $pdo, int $customerId, string $sessionKey): array {
    $global = [];
    $personal = [];
    $recent = [];
    $windows = ['24h' => [], '7d' => [], '30d' => []];
    $session = [];   // produits touchés dans les 2 dernières heures (intention du moment)
    $collab = [];    // filtrage collaboratif : produits vus par ceux qui ont vu les mêmes articles
    if (!shr_table_exists($pdo, 'tbl_analytics_events')) return compact('global', 'personal', 'recent', 'windows', 'session', 'collab');
    try {
        $st = $pdo->query("SELECT product_id, event_type, COUNT(*) total30,
                                  SUM(created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) total24,
                                  SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) total7
                           FROM tbl_analytics_events
                           WHERE product_id IS NOT NULL AND product_id > 0
                             AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                           GROUP BY product_id, event_type");
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $pid = (int)$row['product_id'];
            $event = (string)$row['event_type'];
            $count = (int)$row['total30'];
            if (!isset($global[$pid])) $global[$pid] = ['score' => 0.0, 'events' => []];
            $global[$pid]['events'][$event] = $count;
            $global[$pid]['score'] += shr_event_weight($event) * $count;
            foreach (['24h' => 'total24', '7d' => 'total7', '30d' => 'total30'] as $window => $column) {
                $windowCount = (int)$row[$column];
                if (!isset($windows[$window][$pid])) $windows[$window][$pid] = ['score' => 0.0, 'events' => []];
                $windows[$window][$pid]['events'][$event] = $windowCount;
                $windows[$window][$pid]['score'] += shr_event_weight($event) * $windowCount;
            }
        }
        if ($customerId > 0 || $sessionKey !== '') {
            $idColumn = shr_column_exists($pdo, 'tbl_analytics_events', 'customer_id') ? 'customer_id' : 'cust_id';
            $identitySql = $customerId > 0 ? "`$idColumn` = ?" : 'session_id = ?';
            $identityValue = $customerId > 0 ? $customerId : $sessionKey;
            // Récence : chaque interaction compte exp(-âge / 30 jours) — hier pèse presque 1, il y a 3 mois ≈ 0,05.
            // « live » : interactions des 2 dernières heures = intention du moment.
            $st = $pdo->prepare("SELECT product_id, event_type, COUNT(*) total, MAX(created_at) last_at,
                                        SUM(EXP(-TIMESTAMPDIFF(HOUR, created_at, NOW()) / 720)) decayed,
                                        SUM(created_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)) live
                                 FROM tbl_analytics_events
                                 WHERE $identitySql AND product_id IS NOT NULL AND product_id > 0
                                   AND created_at >= DATE_SUB(NOW(), INTERVAL 180 DAY)
                                 GROUP BY product_id, event_type ORDER BY last_at DESC");
            $st->execute([$identityValue]);
            $recentAt = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $pid = (int)$row['product_id'];
                $event = (string)$row['event_type'];
                $count = (int)$row['total'];
                if (!isset($personal[$pid])) $personal[$pid] = ['score' => 0.0, 'events' => []];
                $personal[$pid]['events'][$event] = $count;
                $personal[$pid]['score'] += shr_event_weight($event) * (0.25 * $count + 0.75 * (float)$row['decayed']);
                if ((int)$row['live'] > 0) $session[$pid] = ($session[$pid] ?? 0) + shr_event_weight($event) * (int)$row['live'];
                if ($event === 'product_view') $recentAt[$pid] = max((int)($recentAt[$pid] ?? 0), strtotime((string)$row['last_at']) ?: 0);
            }
            arsort($recentAt);
            $recent = array_map('intval', array_keys($recentAt));
        }

        // Favoris : un produit mis en favori est un signal fort, même quand l'événement n'a pas été tracé
        // (ajout depuis le web, ancienne version de l'app). Compté une fois, sans doubler un « wishlist_add » tracé.
        if ($customerId > 0 && shr_table_exists($pdo, 'favories')) {
            $st = $pdo->prepare('SELECT DISTINCT id_produit FROM favories WHERE id_client = ? AND id_produit > 0');
            $st->execute([$customerId]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $favoriteId) {
                $pid = (int)$favoriteId;
                if (!isset($personal[$pid])) $personal[$pid] = ['score' => 0.0, 'events' => []];
                if (empty($personal[$pid]['events']['wishlist_add'])) {
                    $personal[$pid]['events']['wishlist_add'] = 1;
                    $personal[$pid]['score'] += shr_event_weight('wishlist_add');
                }
            }
        }

        if (shr_table_exists($pdo, 'tbl_order') && shr_table_exists($pdo, 'tbl_payment')) {
            $paidStatuses = "('Completed','Payé','Terminé','Success','Paid')";
            $orders = $pdo->query("SELECT o.product_id, COUNT(*) total30,
                                          SUM(o.order_date >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) total24,
                                          SUM(o.order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)) total7
                                   FROM tbl_order o
                                   INNER JOIN tbl_payment pay ON pay.payment_id = o.payment_id
                                   WHERE pay.payment_status IN $paidStatuses
                                     AND o.product_id > 0
                                     AND o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                                   GROUP BY o.product_id");
            foreach ($orders->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $pid = (int)$row['product_id'];
                $counts = ['24h' => (int)$row['total24'], '7d' => (int)$row['total7'], '30d' => (int)$row['total30']];
                if (!isset($global[$pid])) $global[$pid] = ['score' => 0.0, 'events' => []];
                $existingPurchases = (int)($global[$pid]['events']['purchase'] ?? 0);
                $global[$pid]['events']['purchase'] = max($existingPurchases, $counts['30d']);
                $global[$pid]['score'] += shr_event_weight('purchase') * max(0, $counts['30d'] - $existingPurchases);
                foreach ($counts as $window => $count) {
                    if (!isset($windows[$window][$pid])) $windows[$window][$pid] = ['score' => 0.0, 'events' => []];
                    $existingWindowPurchases = (int)($windows[$window][$pid]['events']['purchase'] ?? 0);
                    $windows[$window][$pid]['events']['purchase'] = max($existingWindowPurchases, $count);
                    $windows[$window][$pid]['score'] += shr_event_weight('purchase') * max(0, $count - $existingWindowPurchases);
                }
            }

            if ($customerId > 0) {
                $orders = $pdo->prepare("SELECT o.product_id, COUNT(*) total
                                         FROM tbl_order o
                                         INNER JOIN tbl_payment pay ON pay.payment_id = o.payment_id
                                         WHERE pay.customer_id = ? AND pay.payment_status IN $paidStatuses
                                           AND o.product_id > 0
                                         GROUP BY o.product_id");
                $orders->execute([$customerId]);
                foreach ($orders->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                    $pid = (int)$row['product_id'];
                    $count = (int)$row['total'];
                    if (!isset($personal[$pid])) $personal[$pid] = ['score' => 0.0, 'events' => []];
                    $existingPurchases = (int)($personal[$pid]['events']['purchase'] ?? 0);
                    $personal[$pid]['events']['purchase'] = max($existingPurchases, $count);
                    $personal[$pid]['score'] += shr_event_weight('purchase') * max(0, $count - $existingPurchases);
                }
            }
        }

        // Filtrage collaboratif (article-article) : dans les sessions où d'AUTRES visiteurs ont regardé les mêmes
        // produits que ce client, qu'ont-ils regardé d'autre ? Poids = nombre de sessions distinctes en commun.
        $seeds = array_slice(array_keys(array_filter($personal, static fn($p) => $p['score'] > 0)), 0, 12);
        if ($seeds) {
            $marks = implode(',', array_fill(0, count($seeds), '?'));
            $idColumn = shr_column_exists($pdo, 'tbl_analytics_events', 'customer_id') ? 'customer_id' : 'cust_id';
            $notMe = $customerId > 0 ? "AND COALESCE(e1.`$idColumn`, 0) <> " . (int)$customerId : 'AND e1.session_id <> ' . $pdo->quote($sessionKey);
            // Couples (session, produit) DÉDOUBLONNÉS avant la jointure : une session très active ne multiplie plus
            // les lignes (305 ms → quelques ms). Résultat gardé 10 min par client : ce signal évolue lentement.
            $dbName = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
            $cacheFile = __DIR__ . '/cache/collab_' . md5($dbName . '|' . $customerId . '|' . ($customerId > 0 ? '' : $sessionKey) . '|' . implode(',', $seeds)) . '.json';
            $rows = null;
            if (is_file($cacheFile) && time() - (int)@filemtime($cacheFile) < 600) {
                $rows = json_decode((string)@file_get_contents($cacheFile), true);
            }
            if (!is_array($rows)) {
                $st = $pdo->prepare("SELECT b.product_id, a.product_id AS seed, COUNT(*) n
                                     FROM (SELECT DISTINCT e1.session_id, e1.product_id FROM tbl_analytics_events e1
                                           WHERE e1.product_id IN ($marks) $notMe AND e1.session_id IS NOT NULL AND e1.session_id <> ''
                                             AND e1.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)) a
                                     JOIN (SELECT DISTINCT e2.session_id, e2.product_id FROM tbl_analytics_events e2
                                           WHERE e2.product_id > 0 AND e2.session_id IS NOT NULL AND e2.session_id <> ''
                                             AND e2.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
                                             AND e2.event_type IN ('product_view','add_to_cart','wishlist_add','purchase','recommendation_click')) b
                                       ON b.session_id = a.session_id AND b.product_id <> a.product_id
                                     GROUP BY b.product_id, a.product_id ORDER BY n DESC LIMIT 300");
                $st->execute($seeds);
                $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
                if (!is_dir(dirname($cacheFile))) @mkdir(dirname($cacheFile), 0775, true);
                @file_put_contents($cacheFile, json_encode($rows), LOCK_EX);
            }
            foreach ($rows as $r) {
                $pid = (int)$r['product_id'];
                if (isset($personal[$pid])) continue; // déjà connu du client : pas une découverte
                if (!isset($collab[$pid])) $collab[$pid] = ['score' => 0.0, 'seed' => (int)$r['seed']];
                $collab[$pid]['score'] += (float)$r['n'];
            }
        }
    } catch (Throwable $e) {
        error_log('shr_analytics: ' . $e->getMessage());
    }
    return compact('global', 'personal', 'recent', 'windows', 'session', 'collab');
}

function shr_normalize_text(string $value): string {
    // Même repli des accents que l'index de recherche (iconv/TRANSLIT sous Windows donnait « t el ephone »).
    require_once __DIR__ . '/_product_search.php';
    return nouru_search_fold(strip_tags($value));
}

function shr_text_tokens(string $value): array {
    $stop = ['avec','dans','pour','plus','moins','une','des','les','aux','sur','chez','the','and','from','this','that'];
    $tokens = array_filter(explode(' ', shr_normalize_text($value)), static fn(string $token): bool => strlen($token) >= 3 && !in_array($token, $stop, true));
    return array_values(array_unique($tokens));
}

function shr_user_location(PDO $pdo, int $customerId, string $sessionKey, array $override = []): array {
    $location = [
        'country' => shr_s($override['country'] ?? ''),
        'province' => shr_s($override['province'] ?? ''),
        'city' => shr_s($override['city'] ?? ''),
    ];
    if ($customerId > 0 && ($location['country'] === '' || $location['province'] === '' || $location['city'] === '')) {
        try {
            $st = $pdo->prepare("SELECT COALESCE(NULLIF(c.delivery_country,''), NULLIF(co.country_name,''), '') country,
                                        COALESCE(NULLIF(c.cust_state,''), '') province,
                                        COALESCE(NULLIF(c.delivery_city,''), NULLIF(c.cust_city,''), '') city
                                 FROM tbl_customer c
                                 LEFT JOIN tbl_country co ON co.country_id = c.cust_country
                                 WHERE c.cust_id = ? LIMIT 1");
            $st->execute([$customerId]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach (['country','province','city'] as $key) {
                if ($location[$key] === '') $location[$key] = shr_s($row[$key] ?? '');
            }
        } catch (Throwable $e) {}
    }
    if (($location['country'] === '' || $location['city'] === '') && $sessionKey !== '' && shr_table_exists($pdo, 'tbl_analytics_events')) {
        try {
            $st = $pdo->prepare("SELECT country, city FROM tbl_analytics_events
                                 WHERE session_id = ? AND (country IS NOT NULL OR city IS NOT NULL)
                                 ORDER BY created_at DESC LIMIT 1");
            $st->execute([$sessionKey]);
            $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            if ($location['country'] === '') $location['country'] = shr_s($row['country'] ?? '');
            if ($location['city'] === '') $location['city'] = shr_s($row['city'] ?? '');
        } catch (Throwable $e) {}
    }
    return $location;
}

function shr_user_behavior(PDO $pdo, int $customerId, string $sessionKey): array {
    $eventCounts = [];
    $shopScores = [];
    $followedShops = [];
    $searchTerms = [];
    if (shr_table_exists($pdo, 'tbl_analytics_events') && ($customerId > 0 || $sessionKey !== '')) {
        try {
            $idColumn = shr_column_exists($pdo, 'tbl_analytics_events', 'customer_id') ? 'customer_id' : 'cust_id';
            $identitySql = $customerId > 0 ? "`$idColumn` = ?" : 'session_id = ?';
            $identityValue = $customerId > 0 ? $customerId : $sessionKey;
            $st = $pdo->prepare("SELECT event_type, boutique_id, COUNT(*) total
                                 FROM tbl_analytics_events
                                 WHERE $identitySql AND created_at >= DATE_SUB(NOW(), INTERVAL 180 DAY)
                                 GROUP BY event_type, boutique_id");
            $st->execute([$identityValue]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $event = shr_s($row['event_type']);
                $count = (int)$row['total'];
                if ($event !== '') $eventCounts[$event] = ($eventCounts[$event] ?? 0) + $count;
                $shopId = (int)($row['boutique_id'] ?? 0);
                if ($shopId > 0) $shopScores[$shopId] = ($shopScores[$shopId] ?? 0) + shr_event_weight($event) * $count;
            }
        } catch (Throwable $e) {}
    }
    if (shr_table_exists($pdo, 'nouru_search_queries')) {
        try {
            $identitySql = $customerId > 0 ? 'cust_id = ?' : 'session_key = ?';
            $identityValue = $customerId > 0 ? $customerId : $sessionKey;
            $st = $pdo->prepare("SELECT normalized_query FROM nouru_search_queries WHERE $identitySql ORDER BY created_at DESC LIMIT 30");
            $st->execute([$identityValue]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $query) {
                foreach (shr_text_tokens((string)$query) as $token) $searchTerms[$token] = ($searchTerms[$token] ?? 0) + 1;
            }
            arsort($searchTerms);
        } catch (Throwable $e) {}
    }
    if ($customerId > 0 && shr_table_exists($pdo, 'follow')) {
        try {
            $st = $pdo->prepare('SELECT DISTINCT id_following FROM follow WHERE id_follower = ?');
            $st->execute([$customerId]);
            $followedShops = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
            foreach ($followedShops as $shopId) $shopScores[$shopId] = ($shopScores[$shopId] ?? 0) + 25.0;
        } catch (Throwable $e) {}
    }
    arsort($shopScores);
    $signalCount = array_sum($eventCounts) + array_sum($searchTerms) + count($followedShops);
    $orderCount = (int)($eventCounts['purchase'] ?? 0);
    $level = $customerId <= 0 ? 'anonymous' : (($signalCount >= 12 || $orderCount > 0) ? 'active' : 'new');
    return compact('eventCounts', 'shopScores', 'followedShops', 'searchTerms', 'signalCount', 'orderCount', 'level');
}

function shr_delivery_boutiques(PDO $pdo, array $location): array {
    if (!shr_table_exists($pdo, 'tbl_shipping_rules') || !shr_table_exists($pdo, 'tbl_boutique_country')) return [];
    $country = shr_normalize_text(shr_s($location['country'] ?? ''));
    $city = shr_normalize_text(shr_s($location['city'] ?? ''));
    if ($country === '' && $city === '') return [];
    try {
        $sql = "SELECT DISTINCT r.boutique_id, co.country_name, co.country_code, ci.city_name
                FROM tbl_shipping_rules r
                INNER JOIN tbl_boutique_country co ON co.id = r.country_id
                LEFT JOIN tbl_boutique_city ci ON ci.id = r.city_id
                WHERE r.is_active = 1";
        $out = [];
        foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $countryMatch = $country === ''
                || strpos(shr_normalize_text((string)$row['country_name']), $country) !== false
                || shr_normalize_text((string)$row['country_code']) === $country;
            $ruleCity = shr_normalize_text((string)($row['city_name'] ?? ''));
            $cityMatch = $city === '' || $ruleCity === '' || $ruleCity === $city;
            if ($countryMatch && $cityMatch) $out[(int)$row['boutique_id']] = true;
        }
        return array_map('intval', array_keys($out));
    } catch (Throwable $e) {
        return [];
    }
}

function shr_products(PDO $pdo, int $customerId, string $search = '', int $limit = 300, array $location = [], array $behavior = [], array $onlyIds = []): array {
    $currency = shr_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'";
    $active = [];
    if (shr_column_exists($pdo, 'tbl_product', 'p_is_active')) $active[] = 'p.p_is_active = 1';
    if (shr_column_exists($pdo, 'tbl_product', 'actif')) $active[] = 'p.actif = 1';
    $where = $active ? ['(' . implode(' OR ', $active) . ')'] : ['1=1'];
    // Boutique en attente de validation (tbl_boutiques.actif = 0) : ses produits ne sont pas publics.
    // Un produit sans boutique correspondante reste visible (aucune boutique ne le déclare en attente).
    $where[] = 'NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)';
    $params = [];
    if ($onlyIds) {
        // Candidats fournis par l'index de recherche (entiers uniquement) ; la visibilité ci-dessus reste appliquée.
        $where[] = 'p.p_id IN (' . implode(',', array_values(array_unique(array_map('intval', $onlyIds)))) . ')';
    }
    if ($search !== '') {
        $where[] = '(LOWER(p.p_name) LIKE ? OR LOWER(p.nom_boutique) LIKE ? OR LOWER(COALESCE(e.ecat_name,m.mcat_name,t.tcat_name,"")) LIKE ?)';
        $needle = '%' . strtolower($search) . '%';
        $params = [$needle, $needle, $needle];
    }
    $affiliateSelect = shr_column_exists($pdo, 'tbl_product', 'affiliate_enabled') ? 'p.affiliate_enabled' : '0';
    $affiliateRateSelect = shr_column_exists($pdo, 'tbl_product', 'affiliate_commission') ? 'p.affiliate_commission' : '0';
    $shortDescriptionSelect = shr_column_exists($pdo, 'tbl_product', 'p_short_description') ? 'p.p_short_description' : "''";
    $descriptionSelect = shr_column_exists($pdo, 'tbl_product', 'p_description') ? 'p.p_description' : "''";
    $featureSelect = shr_column_exists($pdo, 'tbl_product', 'p_feature') ? 'p.p_feature' : "''";
    $metadataJoin = shr_table_exists($pdo, 'tbl_product_ai_metadata')
        ? 'LEFT JOIN tbl_product_ai_metadata ai_meta ON ai_meta.product_id = p.p_id'
        : '';
    $metadataSelect = $metadataJoin !== ''
        ? "CONCAT_WS(' ', ai_meta.product_type, ai_meta.style, ai_meta.brand_detected, ai_meta.dominant_color, ai_meta.auto_tags)"
        : "''";
    $brandSelect = $metadataJoin !== '' ? 'COALESCE(ai_meta.brand_detected, \'\')' : "''";
    $ratingJoin = shr_table_exists($pdo, 'tbl_rating')
        ? 'LEFT JOIN (SELECT p_id, AVG(rating) AS rating_avg, COUNT(*) AS rating_count FROM tbl_rating GROUP BY p_id) ratings ON ratings.p_id = p.p_id'
        : '';
    $ratingAverage = $ratingJoin !== '' ? 'COALESCE(ratings.rating_avg, 0)' : '0';
    // Qualité de la fiche (photo réellement présente, prix plausible, nom descriptif, description) — index de recherche.
    $qualityJoin = shr_column_exists($pdo, 'nouru_product_search_index', 'quality_score')
        ? 'LEFT JOIN nouru_product_search_index qi ON qi.product_id = p.p_id' : '';
    $qualitySelect = $qualityJoin !== '' ? 'COALESCE(qi.quality_score, 50)' : '50';
    $ratingCount = $ratingJoin !== '' ? 'COALESCE(ratings.rating_count, 0)' : '0';
    $sql = "SELECT p.p_id, p.p_name, p.p_current_price, p.p_old_price, p.p_qty,
                   $ratingAverage AS rating_avg, $ratingCount AS rating_count, $qualitySelect AS listing_quality,
                   p.p_featured_photo, p.nom_boutique,
                   p.sku, p.tcat_id, p.mcat_id, p.ecat_id, $currency AS currency,
                   " . (shr_column_exists($pdo, 'tbl_product', 'offre_speciale') ? 'p.offre_speciale' : '0') . " AS special_offer,
                   " . (shr_column_exists($pdo, 'tbl_product', 'pourcentage_promo') ? 'p.pourcentage_promo' : '0') . " AS discount_percent,
                   " . (shr_column_exists($pdo, 'tbl_product', 'start_date') ? 'p.start_date' : 'NULL') . " AS offer_start,
                   " . (shr_column_exists($pdo, 'tbl_product', 'end_date') ? 'p.end_date' : 'NULL') . " AS offer_end,
                   $affiliateSelect AS affiliate_enabled, $affiliateRateSelect AS affiliate_rate,
                   $shortDescriptionSelect AS short_description,
                   $descriptionSelect AS full_description,
                   $featureSelect AS product_features,
                   $metadataSelect AS search_metadata,
                   $brandSelect AS detected_brand,
                   COALESCE(e.ecat_name, m.mcat_name, t.tcat_name, '') category,
                   b.id boutique_id, c.cust_city shop_city, c.cust_state shop_province,
                   COALESCE(co.country_name, CAST(c.cust_country AS CHAR), '') shop_country
            FROM tbl_product p
            LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
            LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
            LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
            LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
            LEFT JOIN tbl_customer c ON c.cust_id = b.id_proprietaire
            LEFT JOIN tbl_country co ON co.country_id = c.cust_country
            $ratingJoin
            $metadataJoin
            $qualityJoin
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.p_id DESC LIMIT " . max(20, min(500, $limit));
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $sessionKey = session_id();
    $analytics = shr_analytics($pdo, $customerId, $sessionKey);
    if (!$location) $location = shr_user_location($pdo, $customerId, $sessionKey);
    if (!$behavior) $behavior = shr_user_behavior($pdo, $customerId, $sessionKey);
    $customerCity = shr_normalize_text(shr_s($location['city'] ?? ''));
    $customerCountry = shr_normalize_text(shr_s($location['country'] ?? ''));
    $deliveryBoutiques = array_fill_keys(shr_delivery_boutiques($pdo, $location), true);
    $searchTerms = $behavior['searchTerms'] ?? [];
    $shopAffinity = $behavior['shopScores'] ?? [];

    $categoryAffinity = [];
    $brandAffinity = [];
    $mcatAffinity = [];
    $sessionMcat = []; // familles regardées dans les 2 dernières heures
    // Ressemblance (service Python, photo + texte) avec les 3 derniers articles vus : « ça ressemble à ce qu'il regarde ».
    // Cache 15 min par produit, délai court ; sans service, simplement aucun bonus.
    $lookalike = [];
    if (!empty($analytics['recent']) && is_file(__DIR__ . '/_ai_service.php') && !defined('NOURU_NO_AI_SERVICE')) {
        require_once __DIR__ . '/_ai_service.php';
        foreach (array_slice($analytics['recent'], 0, 3) as $seedId) {
            foreach (nouru_ai_related((int)$seedId, 20) as $pid => $r) {
                if ($r['score'] > 0) $lookalike[$pid] = max($lookalike[$pid] ?? 0.0, (float)$r['score']);
            }
        }
    }
    $tcatAffinity = [];
    $interactedPrices = [];
    foreach ($rows as $row) {
        $pid = (int)$row['p_id'];
        if (!isset($analytics['personal'][$pid])) continue;
        $interactionScore = (float)$analytics['personal'][$pid]['score'];
        $category = shr_normalize_text(shr_s($row['category']));
        $brand = shr_normalize_text(shr_s($row['detected_brand']));
        if ($category !== '') $categoryAffinity[$category] = ($categoryAffinity[$category] ?? 0) + $interactionScore;
        if ($brand !== '') $brandAffinity[$brand] = ($brandAffinity[$brand] ?? 0) + $interactionScore;
        if ((int)$row['mcat_id'] > 0) $mcatAffinity[(int)$row['mcat_id']] = ($mcatAffinity[(int)$row['mcat_id']] ?? 0) + $interactionScore;
        if ((int)$row['tcat_id'] > 0) $tcatAffinity[(int)$row['tcat_id']] = ($tcatAffinity[(int)$row['tcat_id']] ?? 0) + $interactionScore;
        if (!empty($analytics['session'][$pid]) && (int)$row['mcat_id'] > 0) $sessionMcat[(int)$row['mcat_id']] = ($sessionMcat[(int)$row['mcat_id']] ?? 0) + (float)$analytics['session'][$pid];
        // Budget en dollars : avant, 45 000 CDF et 45 USD étaient comparés comme le même prix.
        $usd = nouru_search_to_usd((float)$row['p_current_price'], strtoupper(shr_s($row['currency'])) ?: 'CDF');
        if ($usd > 0) $interactedPrices[] = $usd;
    }
    arsort($mcatAffinity);
    arsort($tcatAffinity);
    arsort($categoryAffinity);
    arsort($brandAffinity);
    sort($interactedPrices);
    $preferredPriceMin = 0.0;
    $preferredPriceMax = 0.0;
    if ($interactedPrices) {
        $count = count($interactedPrices);
        $preferredPriceMin = $interactedPrices[(int)floor(($count - 1) * 0.15)];
        $preferredPriceMax = $interactedPrices[(int)floor(($count - 1) * 0.85)];
        if ($preferredPriceMin === $preferredPriceMax) {
            $preferredPriceMin *= 0.7;
            $preferredPriceMax *= 1.3;
        }
    }

    $products = [];
    foreach ($rows as $row) {
        $pid = (int)$row['p_id'];
        $price = max(0, (float)$row['p_current_price']);
        $old = max(0, (float)$row['p_old_price']);
        $currencyCode = strtoupper(shr_s($row['currency'])) ?: 'CDF';
        $priceUsd = nouru_search_to_usd($price, $currencyCode);
        $global = $analytics['global'][$pid] ?? ['score' => 0.0, 'events' => []];
        $personal = $analytics['personal'][$pid] ?? ['score' => 0.0, 'events' => []];
        $category = shr_s($row['category']);
        $categoryKey = shr_normalize_text($category);
        $brandName = shr_s($row['detected_brand']);
        $brandKey = shr_normalize_text($brandName);
        $categoryScore = $categoryKey === '' ? 0.0 : (float)($categoryAffinity[$categoryKey] ?? 0.0);
        $brandScore = $brandKey === '' ? 0.0 : (float)($brandAffinity[$brandKey] ?? 0.0);
        $rating = max(0, min(5, (float)$row['rating_avg']));
        $stock = max(0, (int)$row['p_qty']);
        $boutiqueId = (int)$row['boutique_id'];
        $shopCity = shr_normalize_text(shr_s($row['shop_city']));
        $shopCountry = shr_normalize_text(shr_s($row['shop_country']));
        $deliveryAvailable = isset($deliveryBoutiques[$boutiqueId]);
        $countryMatches = $customerCountry !== '' && $shopCountry !== ''
            && ($shopCountry === $customerCountry || strpos($shopCountry, $customerCountry) !== false || strpos($customerCountry, $shopCountry) !== false);
        $geoBoost = $deliveryAvailable ? 10.0 : 0.0;
        if ($customerCity !== '' && $shopCity === $customerCity && ($countryMatches || $customerCountry === '' || $shopCountry === '')) $geoBoost += 8.0;
        elseif ($countryMatches) $geoBoost += 4.0;
        $shopBoost = log(1 + (float)($shopAffinity[$boutiqueId] ?? 0)) * 4.0;
        $productText = shr_normalize_text(implode(' ', [
            shr_s($row['p_name']), $category, $brandName, shr_s($row['short_description']),
            shr_s($row['full_description']), shr_s($row['product_features']), shr_s($row['search_metadata']),
        ]));
        $searchBoost = 0.0;
        $matchedTerm = '';
        foreach (array_slice($searchTerms, 0, 12, true) as $term => $termWeight) {
            if ($term !== '' && strpos($productText, (string)$term) !== false) {
                $searchBoost += min(4.0, (float)$termWeight);
                if ($matchedTerm === '') $matchedTerm = (string)$term;
            }
        }
        $budgetBoost = ($preferredPriceMax > 0 && $priceUsd >= $preferredPriceMin && $priceUsd <= $preferredPriceMax) ? 5.0 : 0.0;
        // Intérêt pour une catégorie profite aussi à sa famille (catégorie intermédiaire, puis principale).
        $mcatScore = (float)($mcatAffinity[(int)$row['mcat_id']] ?? 0.0);
        $tcatScore = (float)($tcatAffinity[(int)$row['tcat_id']] ?? 0.0);
        // Le produit déjà consulté compte, mais plafonné : sinon « Pour vous » ne montrerait que l'historique.
        // Un produit déjà acheté n'est plus recommandé en tête (il reste dans « Continuer vos achats » si besoin).
        $alreadyBought = !empty($personal['events']['purchase']);
        // Collaboratif : vu par les visiteurs qui ont regardé les mêmes articles que ce client.
        $collab = $analytics['collab'][$pid] ?? null;
        $collabBoost = $collab ? min(14.0, log(1 + (float)$collab['score']) * 6.0) : 0.0;
        // Intention du moment : même famille que ce qu'il regarde depuis moins de 2 heures.
        $sessionBoost = isset($sessionMcat[(int)$row['mcat_id']]) && empty($analytics['session'][$pid]) ? min(10.0, 4.0 + log(1 + $sessionMcat[(int)$row['mcat_id']]) * 2.0) : 0.0;
        $lookBoost = isset($lookalike[$pid]) && empty($personal['events']) ? min(12.0, $lookalike[$pid] * 80.0) : 0.0;
        $personalScore = min(18.0, (float)$personal['score'] * 2.2) - ($alreadyBought ? 25.0 : 0.0)
            + log(1 + $mcatScore) * 4.0
            + log(1 + $tcatScore) * 2.0
            + log(1 + $categoryScore) * 5.0
            + log(1 + $brandScore) * 3.0
            + $shopBoost + $searchBoost + $budgetBoost + $geoBoost
            + $collabBoost + $sessionBoost + $lookBoost;
        $trend24 = (float)($analytics['windows']['24h'][$pid]['score'] ?? 0.0);
        $trend7 = (float)($analytics['windows']['7d'][$pid]['score'] ?? 0.0);
        $trend30 = (float)($analytics['windows']['30d'][$pid]['score'] ?? (float)$global['score']);
        $trendScore = log(1 + $trend24) * 10.0 + log(1 + $trend7) * 5.0 + log(1 + $trend30) * 2.0
            + $rating * 2.0 + ($stock > 0 ? 2.0 : -30.0);
        $views = max(0, (int)($global['events']['product_view'] ?? 0));
        $cartAdds = max(0, (int)($global['events']['add_to_cart'] ?? 0));
        $checkoutStarts = max(0, (int)($global['events']['checkout_start'] ?? 0));
        $purchases = max(0, (int)($global['events']['purchase'] ?? 0));
        $viewBase = max(5, $views);
        $cartRate = min(1.0, $cartAdds / $viewBase);
        $checkoutRate = min(1.0, $checkoutStarts / max(3, $cartAdds));
        $purchaseRate = min(1.0, $purchases / $viewBase);
        $confidence = min(1.0, log(1 + $views) / log(51));
        $conversionScore = (
            ($purchaseRate * 60.0) + ($checkoutRate * 20.0) + ($cartRate * 20.0)
        ) * (0.35 + 0.65 * $confidence)
          + log(1 + $purchases) * 8.0
          + $rating * 1.5
          + ($stock > 0 ? 2.0 : -30.0);
        // Fiche incomplète (sans photo, prix de test…) : moins mise en avant (–10 à +10 selon la qualité).
        $listingQuality = (int)$row['listing_quality'];
        $qualityScore = $rating * 4 + min(8, (int)$row['rating_count'] / 5) + ($stock > 0 ? 4 : -20) + ($listingQuality - 50) / 5;
        $score = $personalScore + $trendScore + $qualityScore + min(8, $pid / 1000);
        // Classement « contexte » des nouveaux visiteurs : popularité amortie (pas de monopole des best-sellers),
        // qualité, proximité, recherches et boutiques de la session.
        $contextScore = $trendScore * 0.6 + $qualityScore + $geoBoost + $searchBoost + $shopBoost;
        // Raison affichée sous le produit : la plus personnelle d'abord, écrite pour CE client.
        $reasons = [];
        $offerEndTs = !empty($row['offer_end']) ? strtotime((string)$row['offer_end']) : false;
        $discountNow = max(0.0, (float)$row['discount_percent']) > 0 || $old > $price;
        if ($lookBoost >= 6) $reasons[] = 'Ressemble à un article vu';
        if ($sessionBoost > 0) $reasons[] = 'Suite à votre visite';
        if (!empty($personal['events']['product_view']) && empty($personal['events']['purchase'])) $reasons[] = 'Vu récemment';
        if ($collabBoost > 0) $reasons[] = 'Les clients comme vous aiment aussi';
        if ($mcatScore > 0 || $categoryScore > 0) $reasons[] = 'Car vous aimez ' . ($category !== '' ? $category : 'cette catégorie');
        if ($matchedTerm !== '') $reasons[] = 'Lié à votre recherche « ' . $matchedTerm . ' »';
        if (isset($shopAffinity[$boutiqueId]) && (float)$shopAffinity[$boutiqueId] >= 25) $reasons[] = 'Boutique que vous suivez';
        elseif (isset($shopAffinity[$boutiqueId]) && (float)$shopAffinity[$boutiqueId] > 0) $reasons[] = 'Boutique que vous avez visitée';
        if ($brandScore > 0) $reasons[] = 'Marque proche de vos préférences';
        if ($budgetBoost > 0) $reasons[] = 'Dans votre budget habituel';
        if ($discountNow && $offerEndTs && $offerEndTs > time() && $offerEndTs - time() <= 86400) $reasons[] = 'Promo qui se termine aujourd\'hui';
        elseif ($discountNow) $reasons[] = 'En promotion';
        if ($deliveryAvailable || $geoBoost >= 8) $reasons[] = 'Près de chez vous';
        if ($trend24 > 5) $reasons[] = 'Tendance maintenant sur NOURU';
        if ($rating >= 4) $reasons[] = 'Très bien noté';
        $products[] = [
            'id' => (string)$pid,
            'title' => shr_s($row['p_name']),
            'price' => shr_money($price, $currencyCode),
            'priceValue' => $price,
            'oldPrice' => $old > $price ? shr_money($old, $currencyCode) : null,
            'oldPriceValue' => $old,
            'currency' => $currencyCode,
            'rating' => $rating,
            'ratingCount' => (int)$row['rating_count'],
            'category' => $category,
            'description' => shr_s($row['short_description']) ?: shr_s($row['full_description']),
            'searchMetadata' => trim(implode(' ', array_filter([
                shr_s($row['product_features']),
                shr_s($row['search_metadata']),
            ]))),
            'sku' => shr_s($row['sku']),
            'boutiqueId' => $boutiqueId,
            'boutiqueName' => shr_s($row['nom_boutique']),
            'shopCity' => shr_s($row['shop_city']),
            'shopProvince' => shr_s($row['shop_province']),
            'shopCountry' => shr_s($row['shop_country']),
            'brandName' => $brandName,
            'deliveryAvailable' => $deliveryAvailable,
            'images' => array_values(array_filter([shr_media_url(shr_s($row['p_featured_photo']), shr_s($row['nom_boutique']))])),
            'stock' => $stock,
            'specialOffer' => (int)$row['special_offer'] === 1,
            'discountPercent' => max(0, (float)$row['discount_percent']),
            'offerStart' => $row['offer_start'] ?: null,
            'offerEnd' => $row['offer_end'] ?: null,
            'affiliateEnabled' => (int)$row['affiliate_enabled'] === 1 || (float)$row['affiliate_rate'] > 0,
            'affiliateRate' => max(0, (float)$row['affiliate_rate']),
            '_tcat' => (int)($row['tcat_id'] ?? 0),
            '_mcat' => (int)($row['mcat_id'] ?? 0),
            '_score' => round($score, 5),
            '_trend' => round($trendScore, 5),
            '_trend24' => round($trend24, 5),
            '_trend7' => round($trend7, 5),
            '_trend30' => round($trend30, 5),
            '_conversion' => round($conversionScore, 5),
            'conversionRate' => round($purchaseRate * 100, 2),
            'soldCount30d' => $purchases,
            'cartAdds30d' => $cartAdds,
            'views24h' => max(0, (int)($analytics['windows']['24h'][$pid]['events']['product_view'] ?? 0)),
            '_personal' => round($personalScore, 5),
            '_context' => round($contextScore, 5),
            '_quality' => $listingQuality,
            '_bought' => $alreadyBought,
            '_events' => $global['events'],
            '_content' => $productText,
            'recommendationReason' => $reasons[0] ?? ($trend7 > 0 ? 'Populaire cette semaine' : 'Nouveauté sur Nourú'),
            'recommendationReasons' => array_slice($reasons, 0, 3),
        ];
    }
    $products = shr_attach_gallery($pdo, $products);
    $products = shr_attach_shop_perks($pdo, $products);
    $products = shr_attach_wholesale($pdo, $products);
    return [
        'products' => $products,
        'analytics' => $analytics,
        'location' => $location,
        'behavior' => $behavior,
        'categoryAffinity' => $categoryAffinity,
        'brandAffinity' => $brandAffinity,
        'mcatAffinity' => $mcatAffinity,
        'tcatAffinity' => $tcatAffinity,
        'preferredPriceMin' => $preferredPriceMin,
        'preferredPriceMax' => $preferredPriceMax,
    ];
}

function shr_attach_wholesale(PDO $pdo, array $products): array {
    if (!$products) return $products;
    $pick = static function (array $candidates) use ($pdo): ?string {
        foreach ($candidates as $col) if (shr_column_exists($pdo, 'tbl_product', $col)) return $col;
        return null;
    };
    $flagCol = $pick(['offre_gros', 'wholesale_active']);
    $minCol = $pick(['quantite_min_gros', 'wholesale_min_qty']);
    $priceCol = $pick(['prix_gros', 'wholesale_price']);
    $discountCol = $pick(['pourcentage_gros', 'wholesale_discount']);
    $conditionCol = $pick(['p_condition']);
    $cols = array_filter([
        $flagCol ? "`$flagCol` AS w_flag" : null,
        $minCol ? "`$minCol` AS w_min" : null,
        $priceCol ? "`$priceCol` AS w_price" : null,
        $discountCol ? "`$discountCol` AS w_discount" : null,
        $conditionCol ? "`$conditionCol` AS w_condition" : null,
    ]);
    if (!$cols) return $products;
    $map = [];
    try {
        $ids = array_values(array_unique(array_map(static fn(array $p): int => (int)$p['id'], $products)));
        foreach (array_chunk($ids, 400) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $st = $pdo->prepare('SELECT p_id, ' . implode(', ', $cols) . " FROM tbl_product WHERE p_id IN ($marks)");
            $st->execute($chunk);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $min = max(0, (int)($row['w_min'] ?? 0));
                $price = max(0.0, (float)($row['w_price'] ?? 0));
                $enabled = ($flagCol ? (int)($row['w_flag'] ?? 0) === 1 : true) && $min > 0 && $price > 0;
                $discount = max(0, (int)($row['w_discount'] ?? 0));
                if (!$enabled && !empty($row['w_condition'])) {
                    $condition = json_decode((string)$row['w_condition'], true);
                    $w = is_array($condition) ? ($condition['wholesale'] ?? null) : null;
                    if (is_array($w) && !empty($w['enabled']) && (int)($w['min_qty'] ?? 0) > 0 && (float)($w['price'] ?? 0) > 0) {
                        $enabled = true;
                        $min = (int)$w['min_qty'];
                        $price = (float)$w['price'];
                        $discount = (int)($w['discount'] ?? 0);
                    }
                }
                if ($enabled) $map[(int)$row['p_id']] = ['min' => $min, 'price' => $price, 'discount' => $discount];
            }
        }
    } catch (Throwable $e) {
        error_log('shr_attach_wholesale: ' . $e->getMessage());
    }
    foreach ($products as &$product) {
        $w = $map[(int)$product['id']] ?? null;
        $product['hasWholesale'] = $w !== null;
        if ($w) {
            $product['wholesaleMinQty'] = $w['min'];
            $product['wholesalePrice'] = $w['price'];
            $product['wholesalePriceLabel'] = shr_money($w['price'], (string)($product['currency'] ?? 'CDF'));
            $product['wholesaleDiscount'] = $w['discount'];
        }
    }
    unset($product);
    return $products;
}

function shr_attach_shop_perks(PDO $pdo, array $products): array {
    $ids = array_values(array_unique(array_filter(array_map(static fn(array $p): int => (int)($p['boutiqueId'] ?? 0), $products))));
    if (!$ids) return $products;
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $coupons = [];
    $loyalty = [];
    try {
        if (shr_table_exists($pdo, 'tbl_coupons') && shr_column_exists($pdo, 'tbl_coupons', 'boutique_id')) {
            $where = ["boutique_id IN ($marks)"];
            if (shr_column_exists($pdo, 'tbl_coupons', 'is_active')) $where[] = 'is_active = 1';
            elseif (shr_column_exists($pdo, 'tbl_coupons', 'status')) $where[] = "LOWER(COALESCE(status,'active')) NOT IN ('inactive','expired','disabled')";
            if (shr_column_exists($pdo, 'tbl_coupons', 'end_date')) $where[] = '(end_date IS NULL OR end_date >= CURDATE())';
            $st = $pdo->prepare('SELECT boutique_id, COUNT(*) total FROM tbl_coupons WHERE ' . implode(' AND ', $where) . ' GROUP BY boutique_id');
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) $coupons[(int)$row['boutique_id']] = (int)$row['total'];
        }
        if (shr_table_exists($pdo, 'tbl_loyalty_programs') && shr_column_exists($pdo, 'tbl_loyalty_programs', 'boutique_id')) {
            $active = shr_column_exists($pdo, 'tbl_loyalty_programs', 'is_active') ? ' AND is_active = 1' : '';
            $st = $pdo->prepare("SELECT DISTINCT boutique_id FROM tbl_loyalty_programs WHERE boutique_id IN ($marks)$active");
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $bid) $loyalty[(int)$bid] = true;
        }
    } catch (Throwable $e) {
        error_log('shr_attach_shop_perks: ' . $e->getMessage());
    }
    foreach ($products as &$product) {
        $bid = (int)($product['boutiqueId'] ?? 0);
        $product['couponsAvailable'] = $coupons[$bid] ?? 0;
        $product['loyaltyProgram'] = isset($loyalty[$bid]);
    }
    unset($product);
    return $products;
}

function shr_attach_gallery(PDO $pdo, array $products, int $maxImages = 5): array {
    if (!$products || !shr_table_exists($pdo, 'tbl_product_photo')) return $products;
    $fileCol = shr_column_exists($pdo, 'tbl_product_photo', 'photo') ? 'photo'
        : (shr_column_exists($pdo, 'tbl_product_photo', 'photo_name') ? 'photo_name' : '');
    $orderCol = shr_column_exists($pdo, 'tbl_product_photo', 'pp_id') ? 'pp_id'
        : (shr_column_exists($pdo, 'tbl_product_photo', 'photo_id') ? 'photo_id' : '');
    if ($fileCol === '' || $orderCol === '' || !shr_column_exists($pdo, 'tbl_product_photo', 'p_id')) return $products;
    try {
        $ids = array_values(array_unique(array_map(static fn(array $p): int => (int)$p['id'], $products)));
        $gallery = [];
        foreach (array_chunk($ids, 400) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $st = $pdo->prepare("SELECT p_id, `$fileCol` AS file FROM tbl_product_photo WHERE p_id IN ($marks) ORDER BY p_id ASC, `$orderCol` ASC");
            $st->execute($chunk);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $gallery[(int)$row['p_id']][] = shr_s($row['file']);
            }
        }
        foreach ($products as &$product) {
            $files = $gallery[(int)$product['id']] ?? [];
            if (!$files) continue;
            $shop = shr_s($product['boutiqueName'] ?? '');
            $images = $product['images'] ?? [];
            foreach ($files as $file) {
                if ($file === '' || count($images) >= $maxImages) continue;
                $url = (preg_match('#^https?://#i', $file) || strpos($file, '/') !== false)
                    ? shr_media_url($file)
                    : rtrim(shr_project_base(), '/') . '/boutique/admin_fin/assets/uploads/product_photos/' . rawurlencode($shop) . '/' . rawurlencode($file);
                if ($url !== '' && !in_array($url, $images, true)) $images[] = $url;
            }
            $product['images'] = array_values($images);
        }
        unset($product);
    } catch (Throwable $e) {
        error_log('shr_attach_gallery: ' . $e->getMessage());
    }
    return $products;
}

function shr_sort(array $products, string $key, int $limit): array {
    usort($products, static function(array $a, array $b) use ($key): int {
        return ((float)($b[$key] ?? 0)) <=> ((float)($a[$key] ?? 0));
    });
    return array_slice($products, 0, $limit);
}

/**
 * Sélection diversifiée et personnalisée :
 *  - part du score demandé (_score personnalisé, ou _context pour un nouveau visiteur) ;
 *  - ajoute une petite exploration propre à chaque client et stable dans la journée (graine = client ou session + date) :
 *    deux nouveaux visiteurs ne voient pas exactement la même liste, mais un même client ne la voit pas changer à chaque ouverture ;
 *  - pénalise la répétition d'une même catégorie (12 %) et d'une même boutique (8 %) : la tête de liste reste variée.
 * Les produits en stock passent avant les produits épuisés ; les produits déjà achetés sont écartés.
 */
function shr_diversify(array $products, string $key, int $limit, string $seed, float $explore = 0.15): array {
    if ($limit <= 0 || !$products) return [];
    // Déjà acheté par ce client : écarté de la sélection (il reste dans « Continuer vos achats » / l'historique).
    $notBought = array_values(array_filter($products, static fn(array $p): bool => empty($p['_bought'])));
    if (count($notBought) >= $limit) $products = $notBought;
    $inStock = array_values(array_filter($products, static fn(array $p): bool => (int)($p['stock'] ?? 0) > 0));
    $pool = count($inStock) >= $limit ? $inStock : $products;
    usort($pool, static fn(array $a, array $b): int => ((float)($b[$key] ?? 0)) <=> ((float)($a[$key] ?? 0)));
    $pool = array_slice($pool, 0, max($limit * 4, 40));
    $scores = array_map(static fn(array $p): float => (float)($p[$key] ?? 0), $pool);
    $range = max(1e-6, max($scores) - min($scores));
    foreach ($pool as &$p) {
        $u = (crc32($seed . '|' . ($p['id'] ?? '')) % 10000) / 10000;
        $p['_div'] = (float)($p[$key] ?? 0) + $explore * $range * $u;
    }
    unset($p);
    $picked = [];
    $catCount = [];
    $shopCount = [];
    while (count($picked) < $limit && $pool) {
        $bestIndex = null;
        $best = -INF;
        foreach ($pool as $i => $p) {
            $cat = (int)($p['_mcat'] ?? 0);
            $shop = (int)($p['boutiqueId'] ?? 0);
            $adjusted = $p['_div'] - $range * (0.12 * ($cat > 0 ? ($catCount[$cat] ?? 0) : 0) + 0.08 * ($shop > 0 ? ($shopCount[$shop] ?? 0) : 0));
            if ($adjusted > $best) { $best = $adjusted; $bestIndex = $i; }
        }
        $p = $pool[$bestIndex];
        unset($pool[$bestIndex]);
        $picked[] = $p;
        if ((int)($p['_mcat'] ?? 0) > 0) $catCount[(int)$p['_mcat']] = ($catCount[(int)$p['_mcat']] ?? 0) + 1;
        if ((int)($p['boutiqueId'] ?? 0) > 0) $shopCount[(int)$p['boutiqueId']] = ($shopCount[(int)$p['boutiqueId']] ?? 0) + 1;
    }
    return $picked;
}

/**
 * Produits liés d'une fiche produit, classés pour CE client.
 * $candidates : lignes avec p_id, p_name, p_current_price, currency, tcat_id, mcat_id, ecat_id, nom_boutique.
 * Score : proximité de catégorie (finale 30, intermédiaire 20, principale 10), prix proche (en USD, jusqu'à 15),
 * mots communs du titre (3 par mot), popularité amortie sur 30 jours, affinité du client (catégories, boutiques
 * consultées), petite exploration propre au client ; au plus 3 produits d'une même boutique.
 */
/**
 * Classement des produits connexes. $visual (facultatif) : ressemblance calculée par le service Python
 * [product_id => ['score' => CSLS combiné image+texte]] ; un score positif = plus proche que la moyenne
 * des voisins des deux produits, donc vraiment ressemblant (et pas un « produit aimant »).
 */
function shr_rank_related(PDO $pdo, array $source, array $candidates, int $customerId, string $sessionKey, int $limit = 12, array $visual = []): array {
    if (!$candidates) return [];
    $sourceUsd = max(0.01, nouru_search_to_usd((float)($source['p_current_price'] ?? 0), strtoupper(shr_s($source['currency'] ?? $source['product_currency'] ?? 'CDF')) ?: 'CDF'));
    $sourceWords = array_fill_keys(shr_text_tokens((string)($source['p_name'] ?? '')), true);
    $ids = array_map(static fn(array $c): int => (int)$c['p_id'], $candidates);
    $popularity = [];
    $mcatTaste = [];
    $shopTaste = [];
    if (shr_table_exists($pdo, 'tbl_analytics_events')) {
        try {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT product_id, COUNT(*) FROM tbl_analytics_events WHERE product_id IN ($marks)
                                 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY product_id");
            $st->execute($ids);
            foreach ($st->fetchAll(PDO::FETCH_NUM) as [$pid, $n]) $popularity[(int)$pid] = (int)$n;
            if ($customerId > 0 || $sessionKey !== '') {
                $idColumn = shr_column_exists($pdo, 'tbl_analytics_events', 'customer_id') ? 'customer_id' : 'cust_id';
                $who = $customerId > 0 ? "e.`$idColumn` = ?" : 'e.session_id = ?';
                $st = $pdo->prepare("SELECT p.mcat_id, p.nom_boutique, COUNT(*) n FROM tbl_analytics_events e
                                     JOIN tbl_product p ON p.p_id = e.product_id
                                     WHERE $who AND e.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
                                     GROUP BY p.mcat_id, p.nom_boutique");
                $st->execute([$customerId > 0 ? $customerId : $sessionKey]);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $mcatTaste[(int)$r['mcat_id']] = ($mcatTaste[(int)$r['mcat_id']] ?? 0) + (int)$r['n'];
                    $shopTaste[(string)$r['nom_boutique']] = ($shopTaste[(string)$r['nom_boutique']] ?? 0) + (int)$r['n'];
                }
            }
        } catch (Throwable $e) { /* signaux facultatifs */ }
    }
    $seed = shr_personal_seed($customerId, $sessionKey) . '|' . (int)($source['p_id'] ?? 0);
    foreach ($candidates as &$c) {
        $score = 0.0;
        if ((int)$c['ecat_id'] > 0 && (int)$c['ecat_id'] === (int)($source['ecat_id'] ?? 0)) $score += 30;
        elseif ((int)$c['mcat_id'] > 0 && (int)$c['mcat_id'] === (int)($source['mcat_id'] ?? 0)) $score += 20;
        elseif ((int)$c['tcat_id'] > 0 && (int)$c['tcat_id'] === (int)($source['tcat_id'] ?? 0)) $score += 10;
        $usd = nouru_search_to_usd((float)$c['p_current_price'], strtoupper(shr_s($c['currency'] ?? 'CDF')) ?: 'CDF');
        $ratio = $usd > 0 ? max($usd, $sourceUsd) / max(0.01, min($usd, $sourceUsd)) : 99;
        $score += max(0.0, 15.0 - 7.5 * log($ratio, 2)); // même prix : 15 ; deux fois plus cher : 7,5 ; quatre fois : 0
        foreach (shr_text_tokens((string)$c['p_name']) as $w) if (isset($sourceWords[$w])) $score += 3;
        $score += log(1 + (float)($popularity[(int)$c['p_id']] ?? 0)) * 2.5;
        $score += log(1 + (float)($mcatTaste[(int)$c['mcat_id']] ?? 0)) * 3.0;
        $score += log(1 + (float)($shopTaste[(string)$c['nom_boutique']] ?? 0)) * 1.5;
        $score += 4.0 * ((crc32($seed . '|' . $c['p_id']) % 1000) / 1000);
        // Ressemblance réelle (photo + texte) : jusqu'à +30, autant qu'une même catégorie finale.
        $sim = (float)($visual[(int)$c['p_id']]['score'] ?? 0.0);
        $visualBonus = min(30.0, max(0.0, $sim) * 150.0);
        $score += $visualBonus;
        $c['_visual'] = round($visualBonus, 2);
        $c['_related'] = $score;
    }
    unset($c);
    usort($candidates, static fn(array $a, array $b): int => $b['_related'] <=> $a['_related']);
    $out = [];
    $perShop = [];
    foreach ($candidates as $c) {
        $shop = (string)$c['nom_boutique'];
        if (($perShop[$shop] ?? 0) >= 3) continue;
        $perShop[$shop] = ($perShop[$shop] ?? 0) + 1;
        $out[] = $c;
        if (count($out) >= $limit) break;
    }
    return $out;
}

/**
 * Carte « Nourú IA » de l'accueil, propre à chaque client : salutation (heure, prénom), une information utile
 * (promos qui se terminent, catégorie aimée, tendance locale) et 3 demandes prêtes à envoyer, tirées de SES signaux
 * (catégories aimées, produit vu, recherches) ou, pour un nouveau visiteur, des tendances de sa ville.
 */
function shr_home_assistant(PDO $pdo, int $customerId, array $location, array $dataset, array $products, array $flash, array $analytics, array $behavior): array {
    $hour = (int)date('G');
    $hello = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
    $firstName = '';
    if ($customerId > 0) {
        try {
            $st = $pdo->prepare('SELECT cust_firstname, cust_name FROM tbl_customer WHERE cust_id = ? LIMIT 1');
            $st->execute([$customerId]);
            $c = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            $name = trim((string)(($c['cust_firstname'] ?? '') ?: ($c['cust_name'] ?? '')));
            $first = $name !== '' ? (preg_split('/\s+/u', $name)[0] ?? '') : '';
            if (mb_strlen($first) >= 2 && mb_strlen($first) <= 20) $firstName = mb_convert_case($first, MB_CASE_TITLE, 'UTF-8');
        } catch (Throwable $e) {}
    }
    $byId = [];
    foreach ($products as $p) $byId[(int)$p['id']] = $p;
    // Catégorie préférée (affinité calculée sur ses interactions).
    $favCat = '';
    $mcatAff = $dataset['mcatAffinity'] ?? [];
    if ($mcatAff) {
        $topMcat = (int)array_key_first($mcatAff);
        foreach ($products as $p) if ((int)($p['_mcat'] ?? 0) === $topMcat && trim((string)$p['category']) !== '') { $favCat = trim((string)$p['category']); break; }
        try {
            $st = $pdo->prepare('SELECT mcat_name FROM tbl_mid_category WHERE mcat_id = ?');
            $st->execute([$topMcat]);
            $favCat = trim((string)($st->fetchColumn() ?: $favCat));
        } catch (Throwable $e) {}
    }
    $recent = null;
    foreach ($analytics['recent'] ?? [] as $pid) if (isset($byId[(int)$pid])) { $recent = $byId[(int)$pid]; break; }
    $term = (string)(array_key_first($behavior['searchTerms'] ?? []) ?? '');
    $endingToday = array_values(array_filter($flash, static function ($p) {
        $end = $p['offerEnd'] ? strtotime((string)$p['offerEnd']) : 0;
        return $end > time() && $end - time() <= 86400;
    }));
    $city = trim((string)($location['city'] ?? ''));
    $trend = '';
    try {
        require_once __DIR__ . '/_search_suggest.php';
        $items = nouru_suggest_trends($pdo, $city)['items'] ?? [];
        $trend = (string)($items[0]['query'] ?? '');
    } catch (Throwable $e) {}

    $short = static function (string $title): string {
        $t = trim(preg_replace('/\s+/u', ' ', $title) ?? $title);
        $words = preg_split('/\s+/u', $t) ?: [];
        return mb_strlen($t) > 26 ? implode(' ', array_slice($words, 0, 3)) : $t;
    };
    $prompts = [];
    $add = static function (string $text) use (&$prompts): void {
        $text = trim($text);
        if ($text !== '' && !in_array(mb_strtolower($text), array_map('mb_strtolower', $prompts), true) && count($prompts) < 3) $prompts[] = $text;
    };
    if ($favCat !== '') $add('Des ' . mb_strtolower($favCat) . ' pour moi');
    if ($recent) $add($short((string)$recent['title']) . ' moins cher');
    if ($term !== '' && mb_strlen($term) >= 3) $add(mb_convert_case($term, MB_CASE_TITLE, 'UTF-8') . ' pas cher');
    if ($endingToday) $add('Les promos qui finissent bientôt');
    if ($trend !== '') $add(mb_strtoupper(mb_substr($trend, 0, 1)) . mb_substr($trend, 1));
    foreach (['Une idée cadeau', 'Montre-moi les tendances', 'Comment se passe la livraison ?'] as $fallback) $add($fallback);

    if ($endingToday) {
        $n = count($endingToday);
        $insight = $n . ' promo' . ($n > 1 ? 's se terminent' : ' se termine') . ' aujourd\'hui' . ($favCat !== '' ? ' — je vous montre celles qui vous ressemblent.' : '.');
    } elseif ($favCat !== '') {
        $insight = 'J\'ai repéré de nouveaux articles en ' . $favCat . ' pour vous.';
    } elseif ($recent) {
        $insight = 'Je peux vous trouver des alternatives à « ' . $short((string)$recent['title']) . ' ».';
    } elseif ($trend !== '') {
        $insight = 'Tendance' . ($city !== '' ? ' à ' . $city : '') . ' : ' . $trend . '.';
    } else {
        $insight = 'Dites-moi ce que vous cherchez, je compare les boutiques pour vous.';
    }
    return [
        'greeting' => $hello . ($firstName !== '' ? ' ' . $firstName : ''),
        'insight' => $insight,
        'prompts' => $prompts,
        'personalized' => $favCat !== '' || $recent !== null || $term !== '',
    ];
}

/** Graine de personnalisation : client connecté, sinon session ; change chaque jour. */
function shr_personal_seed(int $customerId, string $sessionKey): string {
    return ($customerId > 0 ? 'c' . $customerId : 's' . $sessionKey) . '|' . date('Y-m-d');
}

function shr_by_ids(array $products, array $ids, int $limit): array {
    $map = [];
    foreach ($products as $product) $map[(int)$product['id']] = $product;
    $out = [];
    foreach ($ids as $id) {
        if (isset($map[(int)$id])) $out[] = $map[(int)$id];
        if (count($out) >= $limit) break;
    }
    return $out;
}

function shr_public_items(array $items): array {
    return array_map(static function(array $item): array {
        foreach (array_keys($item) as $key) {
            if (strpos((string)$key, '_') === 0) unset($item[$key]);
        }
        return $item;
    }, $items);
}

function shr_similar_products(PDO $pdo, array $products, array $recentIds, int $limit): array {
    if (!$recentIds) return [];
    $map = [];
    foreach ($products as $product) $map[(int)$product['id']] = $product;
    $source = null;
    foreach ($recentIds as $id) {
        if (isset($map[(int)$id])) {
            $source = $map[(int)$id];
            break;
        }
    }
    if (!$source) return [];
    $availableProducts = array_values(array_filter($products, static fn(array $product): bool => (int)($product['stock'] ?? 0) > 0));
    if (shr_table_exists($pdo, 'nouru_product_similarity')) {
        try {
            $st = $pdo->prepare('SELECT similar_product_id FROM nouru_product_similarity WHERE product_id = ? ORDER BY combined_score DESC LIMIT ' . max(1, $limit));
            $st->execute([(int)$source['id']]);
            $precomputed = shr_by_ids($availableProducts, array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []), $limit);
            if ($precomputed) {
                foreach ($precomputed as &$product) $product['recommendationReason'] = 'Similaire à votre dernière consultation';
                unset($product);
                return $precomputed;
            }
        } catch (Throwable $e) {}
    }
    $sourceTokens = array_fill_keys(shr_text_tokens((string)($source['_content'] ?? $source['title'] ?? '')), true);
    $sourcePrice = max(0.01, (float)($source['priceValue'] ?? 0));
    $excluded = array_fill_keys(array_map('intval', $recentIds), true);
    $scored = [];
    foreach ($availableProducts as $product) {
        $id = (int)$product['id'];
        if (isset($excluded[$id])) continue;
        $score = 0.0;
        if (shr_normalize_text((string)($product['category'] ?? '')) === shr_normalize_text((string)($source['category'] ?? ''))) $score += 45.0;
        if (shr_s($source['brandName'] ?? '') !== '' && shr_normalize_text((string)($product['brandName'] ?? '')) === shr_normalize_text((string)$source['brandName'])) $score += 20.0;
        $priceDistance = abs((float)($product['priceValue'] ?? 0) - $sourcePrice) / $sourcePrice;
        $score += max(0.0, 20.0 - min(20.0, $priceDistance * 20.0));
        $tokens = shr_text_tokens((string)($product['_content'] ?? $product['title'] ?? ''));
        foreach ($tokens as $token) if (isset($sourceTokens[$token])) $score += 2.5;
        $score += min(15.0, (float)($product['_trend'] ?? 0) / 5.0);
        if ($score > 8.0) {
            $product['_similarity'] = round($score, 5);
            $product['recommendationReason'] = 'Similaire à votre dernière consultation';
            $scored[] = $product;
        }
    }
    return shr_sort($scored, '_similarity', $limit);
}

function shr_persist_interest_profile(PDO $pdo, int $customerId, array $dataset): void {
    if ($customerId <= 0 || !shr_table_exists($pdo, 'nouru_user_interest_profiles')) return;
    try {
        $behavior = $dataset['behavior'] ?? [];
        $location = $dataset['location'] ?? [];
        $events = $behavior['eventCounts'] ?? [];
        $priceMin = (float)($dataset['preferredPriceMin'] ?? 0);
        $priceMax = (float)($dataset['preferredPriceMax'] ?? 0);
        $priceBand = $priceMax > 0 ? number_format($priceMin, 0, '.', '') . '-' . number_format($priceMax, 0, '.', '') : null;
        $st = $pdo->prepare("INSERT INTO nouru_user_interest_profiles
            (cust_id, profile_level, signal_count, preferred_categories, preferred_shops, preferred_brands,
             preferred_search_terms, preferred_price_band, min_price, max_price, purchase_frequency,
             live_affinity, abandonment_risk, country, province, city, profile_version, last_computed_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,2,NOW())
            ON DUPLICATE KEY UPDATE profile_level=VALUES(profile_level), signal_count=VALUES(signal_count),
             preferred_categories=VALUES(preferred_categories), preferred_shops=VALUES(preferred_shops),
             preferred_brands=VALUES(preferred_brands), preferred_search_terms=VALUES(preferred_search_terms),
             preferred_price_band=VALUES(preferred_price_band), min_price=VALUES(min_price), max_price=VALUES(max_price),
             purchase_frequency=VALUES(purchase_frequency), live_affinity=VALUES(live_affinity),
             abandonment_risk=VALUES(abandonment_risk), country=VALUES(country), province=VALUES(province),
             city=VALUES(city), profile_version=2, last_computed_at=NOW()");
        $st->execute([
            $customerId,
            ($behavior['level'] ?? 'new') === 'active' ? 'active' : 'new',
            (int)($behavior['signalCount'] ?? 0),
            json_encode(array_slice($dataset['categoryAffinity'] ?? [], 0, 12, true), JSON_UNESCAPED_UNICODE),
            json_encode(array_slice($behavior['shopScores'] ?? [], 0, 12, true), JSON_UNESCAPED_UNICODE),
            json_encode(array_slice($dataset['brandAffinity'] ?? [], 0, 12, true), JSON_UNESCAPED_UNICODE),
            json_encode(array_slice($behavior['searchTerms'] ?? [], 0, 20, true), JSON_UNESCAPED_UNICODE),
            $priceBand,
            $priceMin ?: null,
            $priceMax ?: null,
            (float)($behavior['orderCount'] ?? 0),
            (float)($events['live_join'] ?? 0),
            (float)max(0, ($events['add_to_cart'] ?? 0) - ($behavior['orderCount'] ?? 0)),
            shr_s($location['country'] ?? ''),
            shr_s($location['province'] ?? ''),
            shr_s($location['city'] ?? ''),
        ]);
    } catch (Throwable $e) {
        error_log('shr_persist_interest_profile: ' . $e->getMessage());
    }
}

function shr_home_cache_key(int $customerId, string $sessionKey, string $search, int $limit, array $location): string {
    return hash('sha256', json_encode(['home-v10', $customerId, $sessionKey, $search, $limit, $location], JSON_UNESCAPED_UNICODE));
}

function shr_home_cache_get(PDO $pdo, string $cacheKey): ?array {
    if (!shr_table_exists($pdo, 'nouru_home_payload_cache')) return null;
    try {
        $st = $pdo->prepare('SELECT payload_json FROM nouru_home_payload_cache WHERE cache_key = ? AND expires_at > NOW() LIMIT 1');
        $st->execute([$cacheKey]);
        $payload = $st->fetchColumn();
        if (!is_string($payload) || $payload === '') return null;
        $decoded = json_decode($payload, true);
        return is_array($decoded) ? $decoded : null;
    } catch (Throwable $e) {
        return null;
    }
}

function shr_home_cache_put(PDO $pdo, string $cacheKey, int $customerId, string $sessionKey, array $payload): void {
    if (!shr_table_exists($pdo, 'nouru_home_payload_cache')) return;
    try {
        $st = $pdo->prepare("INSERT INTO nouru_home_payload_cache
            (cache_key, cust_id, session_key, payload_json, model_version, expires_at)
            VALUES (?,?,?,?, 'hybrid-v2', DATE_ADD(NOW(), INTERVAL 180 SECOND))
            ON DUPLICATE KEY UPDATE cust_id=VALUES(cust_id), session_key=VALUES(session_key),
             payload_json=VALUES(payload_json), model_version='hybrid-v2', expires_at=VALUES(expires_at)");
        $st->execute([$cacheKey, $customerId ?: null, $sessionKey, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    } catch (Throwable $e) {}
}

function shr_banners(PDO $pdo, int $limit = 8): array {
    if (!shr_table_exists($pdo, 'tbl_slider')) return [];
    try {
        $st = $pdo->query('SELECT * FROM tbl_slider ORDER BY id DESC LIMIT ' . max(1, min(20, $limit)));
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $shop = shr_s($row['nom_boutique'] ?? '');
            $out[] = [
                'id' => (string)($row['id'] ?? count($out) + 1),
                'title' => shr_s($row['heading'] ?? ''),
                'subtitle' => shr_s($row['content'] ?? ''),
                'buttonText' => shr_s($row['button_text'] ?? ''),
                'buttonUrl' => shr_s($row['button_url'] ?? ''),
                'imageUrl' => shr_media_url(shr_s($row['photo'] ?? ''), $shop, 'slider'),
                'boutiqueName' => $shop,
            ];
        }
        return array_values(array_filter($out, static fn(array $b): bool => $b['imageUrl'] !== '' || $b['title'] !== ''));
    } catch (Throwable $e) {
        return [];
    }
}

function shr_home_banners(PDO $pdo, int $limit = 8): array {
    if (!shr_table_exists($pdo, 'nouru_home_banners')) return [];
    try {
        $st = $pdo->query("SELECT id, title, tag, subtitle, image_path, link_type, link_value
                           FROM nouru_home_banners
                           WHERE is_active = 1
                             AND (starts_at IS NULL OR starts_at <= NOW())
                             AND (ends_at IS NULL OR ends_at >= NOW())
                           ORDER BY sort_order ASC, id DESC
                           LIMIT " . max(1, min(20, $limit)));
        return array_map(static fn(array $r): array => [
            'id' => (string)$r['id'],
            'title' => shr_s($r['title']),
            'tag' => shr_s($r['tag']),
            'subtitle' => shr_s($r['subtitle']),
            'imageUrl' => shr_media_url(shr_s($r['image_path'])),
            'linkType' => shr_s($r['link_type']) ?: 'none',
            'linkValue' => shr_s($r['link_value']),
        ], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        error_log('shr_home_banners: ' . $e->getMessage());
        return [];
    }
}

function shr_categories(PDO $pdo, int $limit = 16): array {
    try {
        $st = $pdo->query("SELECT t.tcat_id id, t.tcat_name name, COUNT(p.p_id) products,
                                  (SELECT CONCAT(p2.p_featured_photo, '|', p2.nom_boutique) FROM tbl_product p2
                                    WHERE p2.tcat_id = t.tcat_id AND p2.p_is_active = 1
                                      AND p2.p_featured_photo IS NOT NULL AND p2.p_featured_photo <> ''
                                    ORDER BY p2.p_id DESC LIMIT 1) cover
                           FROM tbl_top_category t LEFT JOIN tbl_product p ON p.tcat_id = t.tcat_id AND p.p_is_active = 1
                           GROUP BY t.tcat_id, t.tcat_name ORDER BY products DESC, t.tcat_name ASC LIMIT " . max(1, min(40, $limit)));
        return array_map(static function (array $r): array {
            $image = '';
            if (!empty($r['cover'])) {
                [$photo, $shop] = array_pad(explode('|', (string)$r['cover'], 2), 2, '');
                $image = (string)shr_media_url(shr_s($photo), shr_s($shop));
            }
            return ['id' => (int)$r['id'], 'name' => (string)$r['name'], 'products' => (int)$r['products'], 'imageUrl' => $image];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

function shr_shops(PDO $pdo, string $customerCity, string $customerCountry, int $limit = 12, array $shopScores = [], array $followedShops = []): array {
    try {
        $ratingJoin = shr_table_exists($pdo, 'tbl_boutique_reviews')
            ? 'LEFT JOIN tbl_boutique_reviews r ON r.boutique_id = b.id'
            : '';
        $ratingSelect = $ratingJoin ? 'COALESCE(AVG(r.average_rating),0)' : '0';
        $sql = "SELECT b.id, b.nom_boutique, c.cust_city, COALESCE(co.country_name, CAST(c.cust_country AS CHAR), '') shop_country,
                       COUNT(DISTINCT p.p_id) products, $ratingSelect rating
                FROM tbl_boutiques b
                JOIN tbl_customer c ON c.cust_id = b.id_proprietaire
                LEFT JOIN tbl_country co ON co.country_id = c.cust_country
                LEFT JOIN tbl_product p ON p.nom_boutique = b.nom_boutique AND p.p_is_active = 1
                $ratingJoin
                WHERE COALESCE(b.actif,1) = 1
                GROUP BY b.id,b.nom_boutique,c.cust_city,co.country_name,c.cust_country
                ORDER BY rating DESC, products DESC LIMIT " . max(12, min(80, $limit * 4));
        $st = $pdo->query($sql);
        $followedMap = array_fill_keys(array_map('intval', $followedShops), true);
        $shops = array_map(static function(array $r) use ($shopScores, $followedMap, $customerCity, $customerCountry): array {
            $id = (int)$r['id'];
            $following = isset($followedMap[$id]);
            $affinity = (float)($shopScores[$id] ?? 0);
            $shopCountry = shr_normalize_text((string)($r['shop_country'] ?? ''));
            $country = shr_normalize_text($customerCountry);
            $countryMatch = $country !== '' && $shopCountry !== '' && ($shopCountry === $country || strpos($shopCountry, $country) !== false || strpos($country, $shopCountry) !== false);
            $cityMatch = $customerCity !== '' && shr_normalize_text((string)($r['cust_city'] ?? '')) === shr_normalize_text($customerCity)
                && ($countryMatch || $country === '' || $shopCountry === '');
            return [
                'id' => (string)$r['id'],
                'name' => (string)$r['nom_boutique'],
                'city' => (string)($r['cust_city'] ?? ''),
                'country' => (string)($r['shop_country'] ?? ''),
                'rating' => (float)$r['rating'],
                'products' => (int)$r['products'],
                'logoUrl' => null,
                'following' => $following,
                '_score' => ($following ? 100 : 0) + log(1 + $affinity) * 20 + ($cityMatch ? 15 : 0) + (float)$r['rating'] * 3 + min(15, (int)$r['products']),
                'recommendationReason' => $following ? 'Boutique suivie' : ($cityMatch ? 'Proche de votre zone' : 'Selon vos intérêts'),
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        usort($shops, static fn(array $a, array $b): int => ((float)$b['_score']) <=> ((float)$a['_score']));
        return array_slice($shops, 0, $limit);
    } catch (Throwable $e) {
        return [];
    }
}

function shr_lives(PDO $pdo, int $limit = 10, array $shopScores = [], array $followedShops = []): array {
    if (!shr_table_exists($pdo, 'tbl_lives')) return [];
    try {
        $st = $pdo->query("SELECT l.live_id, l.seller_id, l.title, l.status, l.started_at, l.created_at,
                                  b.nom_boutique,
                                  (SELECT COUNT(*) FROM tbl_live_products lp WHERE lp.live_id=l.live_id) products,
                                  " . (shr_table_exists($pdo, 'tbl_live_viewers') ? '(SELECT COUNT(*) FROM tbl_live_viewers lv WHERE lv.live_id=l.live_id)' : '0') . " viewers
                           FROM tbl_lives l LEFT JOIN tbl_boutiques b ON b.id=l.seller_id
                           WHERE l.status IN ('live','scheduled')
                           ORDER BY FIELD(l.status,'live','scheduled'), COALESCE(l.started_at,l.created_at) DESC
                           LIMIT " . max(1, min(30, $limit)));
        $followedMap = array_fill_keys(array_map('intval', $followedShops), true);
        $lives = array_map(static function(array $r) use ($shopScores, $followedMap): array {
            $boutiqueId = (int)$r['seller_id'];
            return [
                'id' => (string)$r['live_id'],
                'boutiqueId' => $boutiqueId,
                'boutiqueName' => (string)($r['nom_boutique'] ?? 'Boutique'),
                'title' => (string)($r['title'] ?? 'Live shopping'),
                'status' => (string)$r['status'],
                'viewers' => (int)$r['viewers'],
                'products' => (int)$r['products'],
                'startsAt' => $r['started_at'] ?: $r['created_at'],
                '_score' => ($r['status'] === 'live' ? 100 : 25) + (isset($followedMap[$boutiqueId]) ? 80 : 0)
                    + log(1 + (float)($shopScores[$boutiqueId] ?? 0)) * 15 + min(50, (int)$r['viewers'] / 5),
            ];
        }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        usort($lives, static fn(array $a, array $b): int => ((float)$b['_score']) <=> ((float)$a['_score']));
        return array_slice($lives, 0, $limit);
    } catch (Throwable $e) {
        return [];
    }
}

function shr_home_payload(PDO $pdo, int $customerId, string $search, int $limit, array $locationOverride = [], bool $fresh = false): array {
    $sessionKey = session_id();
    $location = shr_user_location($pdo, $customerId, $sessionKey, $locationOverride);
    $behavior = shr_user_behavior($pdo, $customerId, $sessionKey);
    $cacheKey = shr_home_cache_key($customerId, $sessionKey, $search, $limit, $location);
    if (!$fresh) {
        $cached = shr_home_cache_get($pdo, $cacheKey);
        if ($cached) {
            $cached['cache'] = 'hit';
            return $cached;
        }
    }
    $dataset = shr_products($pdo, $customerId, $search, max(120, $limit * 8), $location, $behavior);
    $products = $dataset['products'];
    $analytics = $dataset['analytics'];
    shr_persist_interest_profile($pdo, $customerId, $dataset);
    $now = time();
    $flash = array_values(array_filter($products, static function(array $p) use ($now): bool {
        if ((int)($p['stock'] ?? 0) <= 0) return false;
        if (!$p['specialOffer'] && $p['discountPercent'] <= 0 && !$p['oldPrice']) return false;
        $start = $p['offerStart'] ? strtotime((string)$p['offerStart']) : null;
        $end = $p['offerEnd'] ? strtotime((string)$p['offerEnd']) : null;
        return (!$start || $start <= $now) && (!$end || $end >= $now);
    }));
    // Promotions classées POUR ce client : ses goûts d'abord, puis la fin la plus proche, puis la remise.
    $flashSeed = shr_personal_seed($customerId, $sessionKey);
    usort($flash, static function (array $a, array $b) use ($flashSeed): int {
        $key = static function (array $p) use ($flashSeed): float {
            $end = $p['offerEnd'] ? strtotime((string)$p['offerEnd']) : 0;
            $hoursLeft = $end ? max(0, ($end - time()) / 3600) : 999;
            return max(0.0, (float)($p['_personal'] ?? 0)) * 2.0
                + (float)$p['discountPercent'] / 4
                + ($hoursLeft <= 24 ? 12 : ($hoursLeft <= 72 ? 5 : 0))
                + (float)($p['_quality'] ?? 50) / 20
                + (crc32($flashSeed . '|' . $p['id']) % 100) / 50; // petite variation propre au client
        };
        return $key($b) <=> $key($a);
    });

    $continueIds = array_values(array_unique(array_map('intval', $_SESSION['cart_p_id'] ?? [])));
    foreach ($analytics['personal'] as $pid => $meta) {
        if ((!empty($meta['events']['add_to_cart']) || !empty($meta['events']['product_view'])) && empty($meta['events']['purchase'])) $continueIds[] = (int)$pid;
    }
    $continueIds = array_values(array_unique($continueIds));
    $recentIds = $analytics['recent'];
    $profileLevel = (string)($behavior['level'] ?? ($customerId > 0 ? 'new' : 'anonymous'));
    // Sans aucun signal personnel : classement « contexte » (et non plus la seule tendance, identique pour tous).
    $recommendedKey = $profileLevel === 'active' || count($analytics['personal']) > 0 ? '_score' : '_context';
    $recommended = shr_diversify($products, $recommendedKey, $limit, shr_personal_seed($customerId, $sessionKey), $recommendedKey === '_score' ? 0.08 : 0.25);
    $trending = shr_sort($products, '_trend', $limit);
    $popular = shr_sort($products, '_conversion', $limit);
    $new = $products;
    usort($new, static fn(array $a, array $b): int => ((int)$b['id']) <=> ((int)$a['id']));
    $locationCity = shr_normalize_text(shr_s($location['city'] ?? ''));
    $locationCountry = shr_normalize_text(shr_s($location['country'] ?? ''));
    $nearby = array_values(array_filter($products, static function(array $p) use ($locationCity, $locationCountry): bool {
        if ((int)($p['stock'] ?? 0) <= 0) return false;
        if (!empty($p['deliveryAvailable'])) return true;
        $shopCity = shr_normalize_text(shr_s($p['shopCity'] ?? ''));
        $shopCountry = shr_normalize_text(shr_s($p['shopCountry'] ?? ''));
        $countryMatches = $locationCountry !== '' && $shopCountry !== ''
            && ($shopCountry === $locationCountry || strpos($shopCountry, $locationCountry) !== false || strpos($locationCountry, $shopCountry) !== false);
        return ($locationCity !== '' && $shopCity === $locationCity && ($countryMatches || $locationCountry === '' || $shopCountry === '')) || $countryMatches;
    }));
    $localTrending = $nearby ? shr_sort($nearby, '_trend24', $limit) : [];
    $nationalPool = $locationCountry === '' ? $products : array_values(array_filter($products, static function(array $p) use ($locationCountry): bool {
        $country = shr_normalize_text(shr_s($p['shopCountry'] ?? ''));
        return $country !== '' && ($country === $locationCountry || strpos($country, $locationCountry) !== false);
    }));
    $nationalTrending = shr_sort($nationalPool ?: $products, '_trend7', $limit);
    $becauseViewed = shr_similar_products($pdo, $products, $recentIds, $limit);
    $ambassador = array_values(array_filter($products, static fn(array $p): bool => !empty($p['affiliateEnabled'])));
    $shopScores = $behavior['shopScores'] ?? [];
    $followedShops = $behavior['followedShops'] ?? [];

    $sections = [
        'continue_shopping' => shr_by_ids($products, $continueIds, $limit),
        'recommended' => $recommended,
        'because_viewed' => $becauseViewed,
        'flash_offers' => array_slice($flash, 0, $limit),
        'trending' => $trending,
        'local_trending' => $localTrending,
        'national_trending' => $nationalTrending,
        'live_commerce' => shr_lives($pdo, min(10, $limit), $shopScores, $followedShops),
        'recommended_shops' => shr_shops($pdo, shr_s($location['city'] ?? ''), shr_s($location['country'] ?? ''), min(12, $limit), $shopScores, $followedShops),
        'popular' => $popular,
        'ambassador' => array_slice($ambassador, 0, $limit),
        'new_arrivals' => array_slice($new, 0, $limit),
        'nearby' => array_slice($nearby, 0, $limit),
        'recently_viewed' => shr_by_ids($products, $recentIds, $limit),
    ];
    $sectionOrders = [
        // Visiteur anonyme : une sélection « pour vous » (contexte + diversité) avant les listes communes à tous.
        'anonymous' => ['flash_offers','recommended','local_trending','trending','popular','nearby','new_arrivals','ambassador'],
        'new' => ['recommended','nearby','new_arrivals','flash_offers','local_trending','national_trending','popular'],
        'active' => ['continue_shopping','recommended','because_viewed','nearby','local_trending','national_trending','ambassador','recently_viewed','new_arrivals'],
    ];
    $banners = shr_banners($pdo);
    if ($shopScores) {
        $preferredShopNames = [];
        foreach ($products as $product) {
            $shopId = (int)($product['boutiqueId'] ?? 0);
            if ($shopId > 0 && isset($shopScores[$shopId])) {
                $preferredShopNames[shr_normalize_text((string)($product['boutiqueName'] ?? ''))] = (float)$shopScores[$shopId];
            }
        }
        usort($banners, static function(array $a, array $b) use ($preferredShopNames): int {
            $aScore = 0.0;
            $bScore = 0.0;
            $aName = shr_normalize_text((string)($a['boutiqueName'] ?? ''));
            $bName = shr_normalize_text((string)($b['boutiqueName'] ?? ''));
            foreach ($preferredShopNames as $shopName => $score) {
                if ($shopName !== '' && strpos($aName, $shopName) !== false) $aScore += $score;
                if ($shopName !== '' && strpos($bName, $shopName) !== false) $bScore += $score;
            }
            return $bScore <=> $aScore;
        });
    }
    $publicSections = [];
    foreach ($sections as $sectionKey => $sectionItems) {
        $publicSections[$sectionKey] = is_array($sectionItems) ? shr_public_items($sectionItems) : $sectionItems;
    }
    $payload = [
        'success' => true,
        'assistant' => shr_home_assistant($pdo, $customerId, $location, $dataset, $products, $flash, $analytics, $behavior),
        'personalized' => count($analytics['personal']) > 0 || $customerId > 0,
        'model' => 'hybrid-v3',
        'cache' => 'miss',
        'banners' => $banners,
        'homeBanners' => shr_home_banners($pdo),
        'categories' => shr_categories($pdo),
        'sections' => $publicSections,
        'sectionOrder' => $sectionOrders[$profileLevel] ?? $sectionOrders['anonymous'],
        'trendWindows' => ['24h' => 'local_trending', '7d' => 'national_trending', '30d' => 'trending'],
        'products' => shr_public_items($recommended),
        'suppliers' => shr_public_items($sections['recommended_shops']),
        'profile' => [
            'customerId' => $customerId ?: null,
            'level' => $profileLevel,
            'country' => shr_s($location['country'] ?? ''),
            'province' => shr_s($location['province'] ?? ''),
            'city' => shr_s($location['city'] ?? ''),
            'signals' => (int)($behavior['signalCount'] ?? 0),
            'preferredCategories' => array_slice(array_keys($dataset['categoryAffinity'] ?? []), 0, 8),
            'preferredBrands' => array_slice(array_keys($dataset['brandAffinity'] ?? []), 0, 8),
            'preferredSearchTerms' => array_slice(array_keys($behavior['searchTerms'] ?? []), 0, 12),
            'preferredPriceMin' => (float)($dataset['preferredPriceMin'] ?? 0),
            'preferredPriceMax' => (float)($dataset['preferredPriceMax'] ?? 0),
        ],
        'generated_at' => date('c'),
    ];
    shr_home_cache_put($pdo, $cacheKey, $customerId, $sessionKey, $payload);
    return $payload;
}

/**
 * Accueil : version allégée des produits pour les listes (≈ 10 sections de 12 produits, souvent les mêmes).
 * Description réduite à un aperçu (l'écran produit recharge la fiche complète), 3 photos au plus,
 * métadonnées de recherche retirées (inutilisées par l'app). Les champs affichés ne changent pas.
 */
function shr_slim_list_payload(array $payload): array {
    $slim = static function (array $p): array {
        if (isset($p['description']) && is_string($p['description']) && mb_strlen($p['description']) > 160) {
            $p['description'] = rtrim(mb_substr($p['description'], 0, 157)) . '…';
        }
        if (isset($p['images']) && is_array($p['images']) && count($p['images']) > 3) $p['images'] = array_slice($p['images'], 0, 3);
        unset($p['searchMetadata']);
        return $p;
    };
    $walk = static function ($node) use (&$walk, $slim) {
        if (!is_array($node)) return $node;
        if (isset($node['id'], $node['title']) && (isset($node['price']) || isset($node['priceValue']))) return $slim($node);
        foreach ($node as $k => $v) $node[$k] = $walk($v);
        return $node;
    };
    foreach (['products', 'sections'] as $key) {
        if (isset($payload[$key])) $payload[$key] = $walk($payload[$key]);
    }
    return $payload;
}
