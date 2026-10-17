<?php
// Navigation par catégories (onglet « Catégories » de l'app).
//  GET                       → catégories principales avec image et nombre de produits
//  GET ?tcat_id=N            → sous-catégories de N + produits de la catégorie
//  GET ?tcat_id=N&mcat_id=M  → idem, produits filtrés sur la sous-catégorie M
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_categories_browse');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: private, max-age=120');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';

function ncb_mid_image(string $file): string {
    $file = shr_s($file);
    if ($file === '') return '';
    if (preg_match('#^https?://#i', $file) || strpos($file, '/') !== false) return shr_media_url($file);
    return rtrim(shr_project_base(), '/') . '/boutique/admin_fin/assets/uploads/image_mid_cat/' . rawurlencode($file);
}

try {
    $tcatId = max(0, (int)($_GET['tcat_id'] ?? 0));
    $mcatId = max(0, (int)($_GET['mcat_id'] ?? 0));
    $hasMidImage = shr_column_exists($pdo, 'tbl_mid_category', 'image_mid_cat');

    if ($tcatId === 0) {
        $categories = shr_categories($pdo, 40);
        if ($hasMidImage) {
            $st = $pdo->query("SELECT tcat_id, image_mid_cat FROM tbl_mid_category
                               WHERE image_mid_cat IS NOT NULL AND image_mid_cat <> '' ORDER BY mcat_id ASC");
            $midImages = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $tid = (int)$row['tcat_id'];
                if (!isset($midImages[$tid])) $midImages[$tid] = ncb_mid_image((string)$row['image_mid_cat']);
            }
            foreach ($categories as &$category) {
                if (($category['imageUrl'] ?? '') === '' && isset($midImages[$category['id']])) {
                    $category['imageUrl'] = $midImages[$category['id']];
                }
            }
            unset($category);
        }
        echo json_encode(['success' => true, 'categories' => $categories], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $imageSelect = $hasMidImage ? 'mc.image_mid_cat' : "''";
    $st = $pdo->prepare("SELECT mc.mcat_id id, mc.mcat_name name, $imageSelect image,
                                COUNT(p.p_id) products,
                                (SELECT CONCAT(p2.p_featured_photo, '|', p2.nom_boutique) FROM tbl_product p2
                                  WHERE p2.mcat_id = mc.mcat_id AND p2.p_is_active = 1 AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p2.nom_boutique AND bv.actif = 0)
                                    AND p2.p_featured_photo IS NOT NULL AND p2.p_featured_photo <> ''
                                  ORDER BY p2.p_id DESC LIMIT 1) cover
                         FROM tbl_mid_category mc
                         LEFT JOIN tbl_product p ON p.mcat_id = mc.mcat_id AND p.p_is_active = 1 AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)
                         WHERE mc.tcat_id = ?
                         GROUP BY mc.mcat_id, mc.mcat_name, image
                         ORDER BY products DESC, mc.mcat_name ASC
                         LIMIT 60");
    $st->execute([$tcatId]);
    $subcategories = array_map(static function (array $row): array {
        $image = ncb_mid_image((string)$row['image']);
        if ($image === '' && !empty($row['cover'])) {
            [$photo, $shop] = array_pad(explode('|', (string)$row['cover'], 2), 2, '');
            $image = shr_media_url(shr_s($photo), shr_s($shop));
        }
        return ['id' => (int)$row['id'], 'name' => (string)$row['name'], 'products' => (int)$row['products'], 'imageUrl' => $image];
    }, $st->fetchAll(PDO::FETCH_ASSOC) ?: []);

    $nameSt = $pdo->prepare('SELECT tcat_name FROM tbl_top_category WHERE tcat_id = ? LIMIT 1');
    $nameSt->execute([$tcatId]);
    $categoryName = (string)($nameSt->fetchColumn() ?: '');

    $dataset = shr_products($pdo, shr_customer_id(), '', 500);
    $products = array_values(array_filter($dataset['products'], static function (array $product) use ($tcatId, $mcatId): bool {
        if ((int)($product['_tcat'] ?? 0) !== $tcatId) return false;
        return $mcatId === 0 || (int)($product['_mcat'] ?? 0) === $mcatId;
    }));
    $products = shr_public_items(shr_sort($products, '_score', 40));

    echo json_encode([
        'success' => true,
        'category' => ['id' => $tcatId, 'name' => $categoryName],
        'subcategories' => $subcategories,
        'products' => $products,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('api_categories_browse error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'server_error', 'categories' => [], 'subcategories' => [], 'products' => []]);
}
