<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

function find_product_photo_column(PDO $pdo): array {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM tbl_product_photo");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $cols = [];
        foreach ($rows as $row) {
            $field = (string)($row['Field'] ?? '');
            if ($field !== '') {
                $cols[$field] = true;
            }
        }

        $fileCol = isset($cols['photo_name'])
            ? 'photo_name'
            : (isset($cols['photo']) ? 'photo' : (isset($cols['image_path']) ? 'image_path' : null));
        $orderCol = isset($cols['photo_id'])
            ? 'photo_id'
            : (isset($cols['pp_id']) ? 'pp_id' : (isset($cols['image_id']) ? 'image_id' : 'p_id'));

        return [$fileCol, $orderCol];
    } catch (Throwable $e) {
        return [null, null];
    }
}

function shop_folders(string $shopName): array {
    $shopName = trim($shopName);
    $norm = ltrim($shopName, '@');
    $out = [];
    if ($shopName !== '') $out[] = $shopName;
    if ($norm !== '') $out[] = '@' . $norm;
    return array_values(array_unique($out));
}

function resolve_product_image(string $rootDir, string $shopName, string $fileName): ?string {
    $fileName = trim($fileName);
    if ($fileName === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $fileName)) {
        return $fileName;
    }
    if (strpos($fileName, '/') !== false || strpos($fileName, '\\') !== false) {
        return ltrim(str_replace('\\', '/', $fileName), '/');
    }

    $bases = [
        'nouru_/app/src/uploads/product_photos',
        'nouru_/app/src/uploads',
        'boutique/admin_fin/assets/uploads',
    ];

    foreach ($bases as $base) {
        foreach (shop_folders($shopName) as $folder) {
            $abs = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $base)
                . DIRECTORY_SEPARATOR . $folder
                . DIRECTORY_SEPARATOR . $fileName;
            if (is_file($abs)) {
                return $base . '/' . rawurlencode($folder) . '/' . rawurlencode($fileName);
            }
        }
    }

    $fallback = $rootDir . DIRECTORY_SEPARATOR . 'boutique' . DIRECTORY_SEPARATOR . 'admin_fin'
        . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($fallback)) {
        return 'boutique/admin_fin/assets/uploads/' . rawurlencode($fileName);
    }

    return null;
}

// Récupérer les variables
$id_boutique = intval($_POST['id_boutique'] ?? ($_POST['id'] ?? 0));

try {
    if ($id_boutique > 0) {
        $stmtShop = $pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
        $stmtShop->execute([$id_boutique]);
        $shopName = (string)($stmtShop->fetchColumn() ?: '');

        if ($shopName !== '') {
            $stmt = $pdo->prepare("\n                SELECT p.p_id, p.p_name, p.p_featured_photo, p.p_current_price, p.p_old_price, p.nom_boutique,\n                       COALESCE(SUM(o.quantity), 0) AS total_vendu,\n                       COALESCE(AVG(r.rating), 0) AS avg_rating\n                FROM tbl_product p\n                LEFT JOIN tbl_order o ON p.p_id = o.product_id\n                LEFT JOIN tbl_rating r ON p.p_id = r.p_id\n                WHERE p.nom_boutique = ? AND p.p_is_active = 1\n                GROUP BY p.p_id\n                ORDER BY total_vendu DESC, p.p_id DESC\n                LIMIT 5\n            ");
            $stmt->execute([$shopName]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $data = [];
        }
    } else {
        $data = [];
    }

    if (empty($data)) {
        $stmtGlobal = $pdo->query("\n            SELECT p.p_id, p.p_name, p.p_featured_photo, p.p_current_price, p.p_old_price, p.nom_boutique,\n                   COALESCE(SUM(o.quantity), 0) AS total_vendu,\n                   COALESCE(AVG(r.rating), 0) AS avg_rating\n            FROM tbl_product p\n            LEFT JOIN tbl_order o ON p.p_id = o.product_id\n            LEFT JOIN tbl_rating r ON p.p_id = r.p_id\n            WHERE p.p_is_active = 1\n            GROUP BY p.p_id\n            ORDER BY total_vendu DESC, p.p_id DESC\n            LIMIT 5\n        ");
        $data = $stmtGlobal ? $stmtGlobal->fetchAll(PDO::FETCH_ASSOC) : [];
    }
} catch (Throwable $e) {
    echo json_encode(["error" => "Erreur best_sellers: " . $e->getMessage()]);
    exit;
}

if (is_array($data) && !isset($data['error'])) {
    $rootDir = __DIR__;
    [$photoCol, $photoOrderCol] = find_product_photo_column($pdo);
    $photoStmt = null;
    if ($photoCol !== null && $photoOrderCol !== null) {
        $sql = "SELECT {$photoCol} AS file_name FROM tbl_product_photo WHERE p_id = ? ORDER BY {$photoOrderCol} ASC LIMIT 1";
        $photoStmt = $pdo->prepare($sql);
    }

    foreach ($data as &$product) {
        if (!is_array($product)) {
            continue;
        }

        $pid = (int)($product['p_id'] ?? 0);
        $shopName = (string)($product['nom_boutique'] ?? '');
        $preferred = (string)($product['p_featured_photo'] ?? '');

        if ($photoStmt && $pid > 0) {
            try {
                $photoStmt->execute([$pid]);
                $firstPhoto = $photoStmt->fetch(PDO::FETCH_ASSOC);
                if (!empty($firstPhoto['file_name'])) {
                    $preferred = (string)$firstPhoto['file_name'];
                }
            } catch (Throwable $e) {
                // keep current preferred value
            }
        }

        $imgUrl = resolve_product_image($rootDir, $shopName, $preferred);
        if ($imgUrl === null && $pid > 0) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $byId = resolve_product_image($rootDir, $shopName, $pid . '.' . $ext);
                if ($byId !== null) {
                    $imgUrl = $byId;
                    break;
                }
            }
        }

        $product['image_url'] = $imgUrl;
        $product['avg_rating'] = round((float)($product['avg_rating'] ?? 0), 1);
    }
    unset($product);
}

echo json_encode($data);
?>
