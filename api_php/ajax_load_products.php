<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
session_start();
require_once dirname(__FILE__, 4) . "/style/admin/inc/config.php";
header('Content-Type: application/json');


// helper for IN clause placeholders
function placeholders($arr){
    return implode(',', array_fill(0, count($arr), '?'));
}

// read POST (JSON arrays come as strings)
$top_ids = !empty($_POST['top_ids']) ? json_decode($_POST['top_ids'], true) : [];
$mid_ids = !empty($_POST['mid_ids']) ? json_decode($_POST['mid_ids'], true) : [];
$end_ids = !empty($_POST['end_ids']) ? json_decode($_POST['end_ids'], true) : [];

$sizes = !empty($_POST['sizes']) ? json_decode($_POST['sizes'], true) : [];
$brands = !empty($_POST['brands']) ? json_decode($_POST['brands'], true) : [];
$colors = !empty($_POST['colors']) ? json_decode($_POST['colors'], true) : [];

$min_price = isset($_POST['min_price']) && $_POST['min_price'] !== '' ? floatval($_POST['min_price']) : null;
$max_price = isset($_POST['max_price']) && $_POST['max_price'] !== '' ? floatval($_POST['max_price']) : null;

$orderby = $_POST['orderby'] ?? 'default';
$count = intval($_POST['count'] ?? 12);
$page = intval($_POST['page'] ?? 1);
$offset = max(0, ($page - 1) * $count);

// build where + params
$where = ["p.p_is_active = 1", "NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)"]; // base (boutique en attente de validation = masquée)
$params = [];

// categories (supports multiple selections)
if(!empty($top_ids)){
    $place = placeholders($top_ids);
    $where[] = "p.tcat_id IN ($place)";
    foreach($top_ids as $v) $params[] = $v;
}
if(!empty($mid_ids)){
    $place = placeholders($mid_ids);
    $where[] = "p.mcat_id IN ($place)";
    foreach($mid_ids as $v) $params[] = $v;
}
if(!empty($end_ids)){
    $place = placeholders($end_ids);
    $where[] = "p.ecat_id IN ($place)";
    foreach($end_ids as $v) $params[] = $v;
}

// price
if($min_price !== null){
    $where[] = "p.p_current_price >= ?";
    $params[] = $min_price;
}
if($max_price !== null){
    $where[] = "p.p_current_price <= ?";
    $params[] = $max_price;
}

// sizes
if(!empty($sizes)){
    $place = placeholders($sizes);
    $where[] = "p.p_size IN ($place)";
    foreach($sizes as $v) $params[] = $v;
}

// brands
if(!empty($brands)){
    $place = placeholders($brands);
    $where[] = "p.p_brand IN ($place)";
    foreach($brands as $v) $params[] = $v;
}

// colors
if(!empty($colors)){
    $place = placeholders($colors);
    $where[] = "p.p_color IN ($place)";
    foreach($colors as $v) $params[] = $v;
}

// finalize where
$whereSQL = '';
if(count($where)) $whereSQL = 'WHERE '.implode(' AND ', $where);

$useAnalytics = false;
// order
switch($orderby){
    case 'popularity': $useAnalytics = true; break;
    case 'rating':     $orderSQL = "ORDER BY p.p_rating_avg DESC"; break;
    case 'date':       $orderSQL = "ORDER BY p.date_publication DESC"; break;
    case 'price-low':  $orderSQL = "ORDER BY p.p_current_price ASC"; break;
    case 'price-high': $orderSQL = "ORDER BY p.p_current_price DESC"; break;
    default:           $orderSQL = "ORDER BY p.p_id DESC"; break;
}

if($useAnalytics){
    $sql = "SELECT p.*, t.tcat_name, m.mcat_name, e.ecat_name, IFNULL(ae.views,0) AS views
            FROM tbl_product p
            LEFT JOIN (
                SELECT product_id, COUNT(*) AS views
                FROM tbl_analytics_events
                WHERE product_id IS NOT NULL
                GROUP BY product_id
            ) ae ON ae.product_id = p.p_id
            LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
            LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
            LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
            $whereSQL
            ORDER BY ae.views DESC, p.p_total_view DESC
            LIMIT $offset, $count";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
} else {
    // main query (non-analytics ordering)
    $sql = "SELECT p.*, t.tcat_name, m.mcat_name, e.ecat_name
            FROM tbl_product p
            LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
            LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
            LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
            $whereSQL
            $orderSQL
            LIMIT $offset, $count";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// if no products, return empty (JS will stop)
if(!$products){
    echo '';
    exit;
}

$photoFileCol = 'photo';
$photoOrderCol = 'pp_id';
try {
    $colsStmt = $pdo->query('SHOW COLUMNS FROM tbl_product_photo');
    $cols = [];
    foreach (($colsStmt ? $colsStmt->fetchAll(PDO::FETCH_ASSOC) : []) as $colRow) {
        $field = (string)($colRow['Field'] ?? '');
        if ($field !== '') $cols[$field] = true;
    }
    $photoFileCol = isset($cols['photo']) ? 'photo' : (isset($cols['photo_name']) ? 'photo_name' : $photoFileCol);
    $photoOrderCol = isset($cols['pp_id']) ? 'pp_id' : (isset($cols['photo_id']) ? 'photo_id' : $photoOrderCol);
} catch (Throwable $e) {
    $photoFileCol = 'photo';
    $photoOrderCol = 'pp_id';
}

function product_list_image_src(string $img, string $shop, bool $isGalleryPhoto): string {
    $img = trim($img);
    if ($img === '') return 'assets/images/products/default-product.jpg';
    if (preg_match('#^https?://#i', $img)) return $img;
    $img = str_replace('\\', '/', ltrim($img, '/'));
    if (strpos($img, 'src/uploads/') === 0) return 'nouru_/app/' . $img;
    if (strpos($img, 'nouru_/app/src/uploads/') === 0 || strpos($img, 'boutique/admin_fin/assets/uploads/') === 0) return $img;
    if ($isGalleryPhoto && strpos($img, '/') === false && $shop !== '') {
        return 'boutique/admin_fin/assets/uploads/product_photos/' . rawurlencode($shop) . '/' . rawurlencode($img);
    }
    if (strpos($img, '/') !== false) return $img;
    return 'boutique/admin_fin/assets/uploads/' . rawurlencode($img);
}

// render each product (HTML block matching your template)
foreach($products as $p){
    // images (take first two if exist)
    $stmtImg = $pdo->prepare("SELECT `$photoFileCol` FROM tbl_product_photo WHERE p_id = ? ORDER BY `$photoOrderCol` ASC LIMIT 2");
    $stmtImg->execute([$p['p_id']]);
    $imgs = $stmtImg->fetchAll(PDO::FETCH_COLUMN);
    $fromGallery = !empty($imgs);
    if(empty($imgs)) $imgs = [ $p['p_featured_photo'] ?? 'default-product.jpg' ];
    $shopName = (string)($p['nom_boutique'] ?? '');
    $firstImgSrc = product_list_image_src((string)($imgs[0] ?? ''), $shopName, $fromGallery);
    $secondImgSrc = isset($imgs[1]) ? product_list_image_src((string)$imgs[1], $shopName, true) : '';

    // discount
    $discountHtml = '';
    if(!empty($p['p_old_price']) && $p['p_old_price'] > $p['p_current_price']){
        $percent = round((($p['p_old_price'] - $p['p_current_price']) / $p['p_old_price']) * 100);
        $discountHtml = '<label class="product-label label-discount">-'.$percent.'%</label>';
    }

    // rating values (protect/normalize)
    $ratingAvg = isset($p['p_rating_avg']) ? floatval($p['p_rating_avg']) : 0;
    $ratingCount = isset($p['p_rating_count']) ? intval($p['p_rating_count']) : 0;
    $ratingWidth = min(100, max(0, ($ratingAvg / 5) * 100));

    // category display (prefer end -> mid -> top)
    $catName = $p['ecat_name'] ?? $p['mcat_name'] ?? $p['tcat_name'] ?? 'Category';

    // output
    echo '<div class="product-wrap">
            <div class="product text-center">
                <figure class="product-media">
                    <a href="product-default.php?id='.htmlspecialchars($p['p_id']).'">';
    // first image
    echo '<img src="'.htmlspecialchars($firstImgSrc).'" alt="'.htmlspecialchars($p['p_name']).'" width="300" height="338" />';
    // hover image if exists
    if(isset($imgs[1])){
        echo '<img src="'.htmlspecialchars($secondImgSrc).'" alt="'.htmlspecialchars($p['p_name']).'" width="300" height="338" />';
    }
    echo   '</a>
                    <div class="product-action-horizontal">
                        <a href="#" class="btn-product-icon btn-cart w-icon-cart" title="Add to cart"></a>
                        <a href="#" class="btn-product-icon btn-wishlist w-icon-heart" title="Wishlist"></a>
                        <a href="#" class="btn-product-icon btn-compare w-icon-compare" title="Compare"></a>
                        <a href="#" class="btn-product-icon btn-quickview w-icon-search" title="Quick View"></a>
                    </div>
                    <div class="product-label-group">'.$discountHtml.'</div>
                </figure>

                <div class="product-details">
                    <div class="product-cat"><a href="#">'.htmlspecialchars($catName).'</a></div>
                    <h3 class="product-name"><a href="product-default.php?id='.htmlspecialchars($p['p_id']).'">'.htmlspecialchars($p['p_name']).'</a></h3>

                    <div class="ratings-container">
                        <div class="ratings-full">
                            <span class="ratings" style="width:'.$ratingWidth.'%;"></span>
                            <span class="tooltiptext tooltip-top"></span>
                        </div>
                        <a href="product-default.php?id='.htmlspecialchars($p['p_id']).'" class="rating-reviews">('.$ratingCount.' reviews)</a>
                    </div>

                    <div class="product-pa-wrapper">
                        <div class="product-price">';
    if(!empty($p['p_old_price']) && $p['p_old_price'] > $p['p_current_price']){
        echo '<ins class="new-price">$'.number_format($p['p_current_price'],2).'</ins><del class="old-price">$'.number_format($p['p_old_price'],2).'</del>';
    } else {
        echo '$'.number_format($p['p_current_price'],2);
    }
    echo        '</div>
                    </div>
                </div>
            </div>
        </div>';
} // end foreach
