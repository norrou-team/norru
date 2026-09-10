<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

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
    $scriptName = as_string($_SERVER['SCRIPT_NAME'] ?? '');
    $needle = '/api/endpoints/php/';
    $pos = strpos($scriptName, $needle);
    if ($pos === false) {
        return '';
    }
    return rtrim(substr($scriptName, 0, $pos), '/');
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

try {
    $search = as_string($_GET['search'] ?? '');
    $type = as_int($_GET['type_boutique'] ?? 0);
    $pays = as_int($_GET['pays'] ?? 0);
    $ville = as_string($_GET['ville'] ?? '');
    $orderby = as_string($_GET['orderby'] ?? 'new-old');
    $limit = as_int($_GET['limit'] ?? 100);

    if ($limit <= 0) {
        $limit = 100;
    }
    if ($limit > 300) {
        $limit = 300;
    }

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
            (SELECT COUNT(*) FROM tbl_product p WHERE p.nom_boutique = b.nom_boutique AND p.p_is_active = 1) AS product_count,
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
        case 'z-a':
            $sql .= ' ORDER BY b.nom_boutique DESC';
            break;
        case 'new-old':
        default:
            $sql .= ' ORDER BY b.date_creation DESC';
            break;
    }

    $sql .= ' LIMIT ' . $limit;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $typesStmt = $pdo->query('SELECT id, type_boutique_nom FROM type_boutique ORDER BY type_boutique_nom ASC');
    $types = $typesStmt->fetchAll(PDO::FETCH_ASSOC);

    $countriesStmt = $pdo->query('SELECT country_id, country_name FROM tbl_country ORDER BY country_name ASC');
    $countries = $countriesStmt->fetchAll(PDO::FETCH_ASSOC);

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
        'boutiques' => array_map(static function ($row) {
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
                'rating' => (float)($row['avg_rating'] ?? 0),
                'reviews' => (int)($row['review_count'] ?? 0),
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
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
