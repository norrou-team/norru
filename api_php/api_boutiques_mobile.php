<?php
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_boutiques_mobile', 120, 60);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=120');

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function as_int($value): int {
    if ($value === null || $value === '') {
        return 0;
    }
    return (int)$value;
}

function as_string($value): string {
    if ($value === null) {
        return '';
    }
    return trim((string)$value);
}

function project_web_base(): string {
    $scriptName = str_replace('\\', '/', as_string($_SERVER['SCRIPT_NAME'] ?? ''));
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $pos = strpos($scriptName, $marker);
        if ($pos !== false) return rtrim(substr($scriptName, 0, $pos), '/');
    }
    return '';
}

function build_slide_paths(string $shopName): array {
    $root = dirname(__FILE__, 4);
    $baseWeb = project_web_base();
    if ($shopName === '' || $baseWeb === '') {
        return [];
    }

    $candidateFolders = [
        $shopName,
        '@' . $shopName,
    ];

    $candidateBases = [
        $root . '/nouru_/app/src/uploads/product_photos',
        $root . '/nouru_/app/src/uploads',
    ];

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $urls = [];

    foreach ($candidateBases as $baseDir) {
        foreach ($candidateFolders as $folder) {
            $dirPath = $baseDir . '/' . $folder;
            if (!is_dir($dirPath)) {
                continue;
            }

            $items = @scandir($dirPath);
            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                if (strpos($item, '.') === 0) {
                    continue;
                }

                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    continue;
                }

                $relativeBase = str_replace($root . '/', '', $baseDir);
                $relativeBase = str_replace('\\', '/', $relativeBase);
                $urls[] = $baseWeb
                    . '/'
                    . $relativeBase
                    . '/'
                    . rawurlencode($folder)
                    . '/'
                    . rawurlencode($item);

                if (count($urls) >= 6) {
                    return $urls;
                }
            }
        }
    }

    return $urls;
}

function build_logo_path(string $shopName): ?string {
    $root = dirname(__FILE__, 4);
    $baseWeb = project_web_base();
    if ($shopName === '' || $baseWeb === '') {
        return null;
    }

    $candidateFolders = [$shopName, '@' . $shopName];
    $candidateNames = ['logo.png', 'logo.jpg', 'logo.jpeg', 'logo.webp', 'avatar.png', 'avatar.jpg', 'boutique.png'];
    $candidateBases = [
        $root . '/nouru_/app/src/uploads/boutiques',
        $root . '/nouru_/app/src/uploads',
    ];

    foreach ($candidateBases as $baseDir) {
        foreach ($candidateFolders as $folder) {
            foreach ($candidateNames as $name) {
                $path = $baseDir . '/' . $folder . '/' . $name;
                if (!is_file($path)) {
                    continue;
                }
                $relativeBase = str_replace($root . '/', '', $baseDir);
                $relativeBase = str_replace('\\', '/', $relativeBase);
                return $baseWeb . '/' . $relativeBase . '/' . rawurlencode($folder) . '/' . rawurlencode($name);
            }
        }
    }

    return null;
}

function mobile_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = $pdo->prepare('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '` LIKE :column_name');
    $stmt->execute([':column_name' => $column]);
    $cache[$key] = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    return $cache[$key];
}

function mobile_first_column(PDO $pdo, string $table, array $columns): ?string {
    foreach ($columns as $column) {
        if (mobile_column_exists($pdo, $table, (string)$column)) {
            return (string)$column;
        }
    }
    return null;
}
try {
    $search = as_string($_GET['search'] ?? '');
    $type = as_int($_GET['type_boutique'] ?? 0);
    $pays = as_int($_GET['pays'] ?? 0);
    $ville = as_string($_GET['ville'] ?? '');
    $orderby = as_string($_GET['orderby'] ?? 'new-old');
    $boutiqueLatCol = mobile_first_column($pdo, 'tbl_boutiques', ['latitude', 'lat', 'boutique_latitude', 'gps_latitude']);
    $boutiqueLngCol = mobile_first_column($pdo, 'tbl_boutiques', ['longitude', 'lng', 'lon', 'boutique_longitude', 'gps_longitude']);
    $customerLatCol = mobile_first_column($pdo, 'tbl_customer', ['latitude', 'lat', 'cust_latitude']);
    $customerLngCol = mobile_first_column($pdo, 'tbl_customer', ['longitude', 'lng', 'lon', 'cust_longitude']);
    $latExpr = $boutiqueLatCol ? 'b.`' . $boutiqueLatCol . '`' : ($customerLatCol ? 'c.`' . $customerLatCol . '`' : 'NULL');
    $lngExpr = $boutiqueLngCol ? 'b.`' . $boutiqueLngCol . '`' : ($customerLngCol ? 'c.`' . $customerLngCol . '`' : 'NULL');
    $page = max(1, as_int($_GET['page'] ?? 1));
    $perPage = as_int($_GET['per_page'] ?? ($_GET['limit'] ?? 60));
    if ($perPage <= 0) {
        $perPage = 60;
    }
    if ($perPage > 120) {
        $perPage = 120;
    }
    $limit = $perPage;
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT
            b.id,
            b.nom_boutique,
            b.type_boutique,
            b.date_creation,
            c.cust_city,
            c.cust_country,
            t.country_name,
            tb.type_boutique_nom,
            " . $latExpr . " AS latitude,
            " . $lngExpr . " AS longitude,
            (SELECT COUNT(*) FROM tbl_product p WHERE p.nom_boutique = b.nom_boutique AND p.p_is_active = 1 AND COALESCE(b.actif, 1) <> 0) AS product_count,
            (SELECT COUNT(*) FROM tbl_product p2 WHERE p2.nom_boutique = b.nom_boutique AND p2.p_is_active = 1 AND COALESCE(b.actif, 1) <> 0 AND COALESCE(p2.offre_speciale,0) = 1) AS promo_count,
            (SELECT ROUND(AVG(r.average_rating), 1) FROM tbl_boutique_reviews r WHERE r.boutique_id = b.id) AS avg_rating,
            (SELECT COUNT(*) FROM tbl_boutique_reviews r2 WHERE r2.boutique_id = b.id) AS review_count
        FROM tbl_boutiques b
        INNER JOIN tbl_customer c ON c.cust_id = b.id_proprietaire
        LEFT JOIN tbl_country t ON t.country_id = c.cust_country
        LEFT JOIN type_boutique tb ON tb.id = b.type_boutique
        WHERE b.actif = 1
    ";

    $params = [];

    if ($search !== '') {
        $sql .= " AND b.nom_boutique LIKE :search";
        $params[':search'] = '%' . $search . '%';
    }

    if ($type > 0) {
        $sql .= " AND b.type_boutique = :type_boutique";
        $params[':type_boutique'] = $type;
    }

    if ($pays > 0) {
        $sql .= " AND c.cust_country = :pays";
        $params[':pays'] = $pays;
    }

    if ($ville !== '') {
        $sql .= " AND c.cust_city LIKE :ville";
        $params[':ville'] = '%' . $ville . '%';
    }

    switch ($orderby) {
        case 'old-new':
            $sql .= ' ORDER BY b.date_creation ASC';
            break;
        case 'a-z':
            $sql .= ' ORDER BY b.nom_boutique ASC';
            break;
        case 'promos':
            $sql .= ' ORDER BY promo_count DESC, b.date_creation DESC';
            break;
        case 'rating':
            $sql .= ' ORDER BY avg_rating DESC, review_count DESC, b.date_creation DESC';
            break;
        case 'z-a':
            $sql .= ' ORDER BY b.nom_boutique DESC';
            break;
        case 'new-old':
        default:
            $sql .= ' ORDER BY b.date_creation DESC';
            break;
    }

    $sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $typesStmt = $pdo->query('SELECT id, type_boutique_nom FROM type_boutique ORDER BY type_boutique_nom ASC');
    $types = $typesStmt->fetchAll(PDO::FETCH_ASSOC);

    $countriesStmt = $pdo->query('SELECT country_id, country_name FROM tbl_country ORDER BY country_name ASC');
    $countries = $countriesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Logo réel de la boutique (même source que api_boutique_detail.php)
    $logoMap = [];
    try {
        $names = array_values(array_unique(array_filter(array_map(
            static fn($r) => (string)($r['nom_boutique'] ?? ''),
            $rows
        ))));
        if ($names) {
            $marks = implode(',', array_fill(0, count($names), '?'));
            $logoStmt = $pdo->prepare("SELECT nom_boutique, logo FROM tbl_settings WHERE nom_boutique IN ($marks)");
            $logoStmt->execute($names);
            $webBase = project_web_base();
            foreach ($logoStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $logoRow) {
                $shop = (string)($logoRow['nom_boutique'] ?? '');
                $logo = as_string($logoRow['logo'] ?? '');
                if ($shop === '' || $logo === '' || isset($logoMap[$shop])) continue;
                if (preg_match('#^https?://#i', $logo)) {
                    $logoMap[$shop] = $logo;
                } elseif (preg_match('#^assets/#i', $logo)) {
                    $logoMap[$shop] = $webBase . '/' . $logo;
                } else {
                    $logoMap[$shop] = $webBase . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($shop) . '/' . rawurlencode($logo);
                }
            }
        }
    } catch (Throwable $logoError) {
        error_log('api_boutiques_mobile logos: ' . $logoError->getMessage());
    }

    $payload = [
        'success' => true,
        'filters' => [
            'types' => array_map(static function ($row) {
                return [
                    'id' => (int)($row['id'] ?? 0),
                    'name' => (string)($row['type_boutique_nom'] ?? ''),
                ];
            }, $types),
            'countries' => array_map(static function ($row) {
                return [
                    'id' => (int)($row['country_id'] ?? 0),
                    'name' => (string)($row['country_name'] ?? ''),
                ];
            }, $countries),
        ],
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'count' => count($rows),
            'has_more' => count($rows) >= $perPage,
        ],
        'boutiques' => array_map(static function ($row) use ($logoMap) {
            $shopName = (string)($row['nom_boutique'] ?? '');
            $slides = build_slide_paths($shopName);
            return [
                'id' => (int)($row['id'] ?? 0),
                'name' => $shopName,
                'type_id' => (int)($row['type_boutique'] ?? 0),
                'type_name' => (string)($row['type_boutique_nom'] ?? ''),
                'city' => (string)($row['cust_city'] ?? ''),
                'country_id' => (int)($row['cust_country'] ?? 0),
                'country_name' => (string)($row['country_name'] ?? ''),
                'products' => (int)($row['product_count'] ?? 0),
                'promo_count' => (int)($row['promo_count'] ?? 0),
                'is_promoted' => ((int)($row['promo_count'] ?? 0)) > 0,
                'rating' => (float)($row['avg_rating'] ?? 0),
                'reviews' => (int)($row['review_count'] ?? 0),
                'latitude' => $row['latitude'] !== null && $row['latitude'] !== '' ? (float)$row['latitude'] : null,
                'longitude' => $row['longitude'] !== null && $row['longitude'] !== '' ? (float)$row['longitude'] : null,
                'logo_url' => $logoMap[$shopName] ?? build_logo_path($shopName),
                'slides' => $slides,
                'cover_image' => $slides[0] ?? null,
            ];
        }, $rows),
    ];

    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'server_error',
        'message' => nouru_public_error($e, 'server_error'),
    ], JSON_UNESCAPED_UNICODE);
}
