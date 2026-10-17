<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
if (!function_exists('nouru_boutique_categories')) {
/** Toutes les catégories d'une boutique (« Mode · Beauté · Luxe »), sinon la catégorie principale. */
function nouru_boutique_categories(PDO $pdo, int $boutiqueId, string $fallback = ''): array {
    try {
        $st = $pdo->prepare('SELECT tb.id, tb.type_boutique_nom FROM nouru_boutique_types nbt JOIN type_boutique tb ON tb.id = nbt.type_boutique_id WHERE nbt.boutique_id = ? ORDER BY tb.type_boutique_nom ASC');
        $st->execute([$boutiqueId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows) {
            return ['label' => implode(' · ', array_map(static fn($r) => (string)$r['type_boutique_nom'], $rows)), 'ids' => array_map(static fn($r) => (int)$r['id'], $rows), 'names' => array_map(static fn($r) => (string)$r['type_boutique_nom'], $rows)];
        }
    } catch (Throwable $e) {}
    return ['label' => $fallback, 'ids' => [], 'names' => $fallback !== '' ? [$fallback] : []];
}
}
/**
 * Boutique Detail API — Mobile
 * GET ?id=<boutique_id>
 * GET ?id=<boutique_id>&tab=products&page=1&limit=20&cat=&sort=&offre=&reco=&q=
 */
// Bind mobile session via X-Session-Id header
$_apiHeaders = function_exists('getallheaders') ? getallheaders() : [];
$_apiSid = $_apiHeaders['X-Session-Id'] ?? $_apiHeaders['x-session-id'] ?? null;
if (is_string($_apiSid)) {
    $_apiSid = trim($_apiSid);
    if ($_apiSid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $_apiSid)) {
        session_id($_apiSid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function _str($v): string { return $v === null ? '' : trim((string)$v); }
function _int($v): int    { return (int)$v; }

function web_base(): string {
    $s = str_replace('\\', '/', _str($_SERVER['SCRIPT_NAME'] ?? ''));
    $projectPath = '';
    foreach (['/nouru_/app/api_php/', '/api_php/', '/api/endpoints/php/'] as $marker) {
        $p = strpos($s, $marker);
        if ($p !== false) { $projectPath = rtrim(substr($s, 0, $p), '/'); break; }
    }

    $host = _str($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') {
        return $projectPath;
    }

    $https = _str($_SERVER['HTTPS'] ?? '');
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function slides_for(string $name): array {
    if ($name === '') return [];
    $root    = dirname(__FILE__, 4);
    $baseWeb = web_base();
    if ($baseWeb === '') return [];

    $candidates = [$name, '@' . $name];
    $bases      = [
        $root . '/nouru_/app/src/uploads/product_photos',
        $root . '/nouru_/app/src/uploads',
    ];
    $allowed = ['jpg','jpeg','png','webp'];
    $urls    = [];

    foreach ($bases as $base) {
        foreach ($candidates as $folder) {
            $dir = $base . '/' . $folder;
            if (!is_dir($dir)) continue;
            $items = @scandir($dir);
            if (!is_array($items)) continue;
            foreach ($items as $item) {
                if ($item === '.' || $item === '..' || $item[0] === '.') continue;
                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) continue;
                $rel = str_replace([$root . '/', '\\'], ['', '/'], $base);
                $urls[] = $baseWeb . '/' . $rel . '/' . rawurlencode($folder) . '/' . rawurlencode($item);
                if (count($urls) >= 10) return $urls;
            }
        }
    }
    return $urls;
}

function media_bases(string $root): array {
    return [
        $root . '/nouru_/app/src/uploads/product_photos',
        $root . '/nouru_/app/src/uploads',
        $root . '/boutique/admin_fin/assets/uploads',
    ];
}

function shop_folders(string $shopName): array {
    return array_values(array_unique(array_filter([$shopName, '@' . ltrim($shopName, '@')], static function ($v) {
        return trim((string)$v) !== '';
    })));
}

function first_matching_shop_media(string $shopName, string $preferredFile, string $root, string $baseWeb): ?string {
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $preferredNames = array_values(array_unique(array_filter([
        basename(_str($preferredFile)),
        _str($preferredFile),
    ], static function ($v) {
        $vv = trim((string)$v);
        if ($vv === '') return false;
        if (strpos($vv, '.') === 0) return false;
        return true;
    })));

    foreach (media_bases($root) as $baseDir) {
        foreach (shop_folders($shopName) as $folder) {
            $dirPath = $baseDir . '/' . $folder;
            if (!is_dir($dirPath)) {
                continue;
            }

            if (!empty($preferredNames)) {
                foreach ($preferredNames as $candidateName) {
                    $filePath = $dirPath . '/' . $candidateName;
                    if (!is_file($filePath)) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed, true)) {
                        continue;
                    }
                    $relativeBase = str_replace([$root . '/', '\\'], ['', '/'], $baseDir);
                    return $baseWeb . '/' . $relativeBase . '/' . rawurlencode($folder) . '/' . rawurlencode(basename($filePath));
                }
            }

            $items = @scandir($dirPath);
            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                if ($item === '.' || $item === '..' || strpos($item, '.') === 0) {
                    continue;
                }
                $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    continue;
                }
                $relativeBase = str_replace([$root . '/', '\\'], ['', '/'], $baseDir);
                return $baseWeb . '/' . $relativeBase . '/' . rawurlencode($folder) . '/' . rawurlencode($item);
            }
        }
    }

    return null;
}

function media_for_product(string $shopName, string $preferredFile, int $productId, string $root, string $baseWeb): ?string {
    $preferred = first_matching_shop_media($shopName, $preferredFile, $root, $baseWeb);
    if ($preferred) {
        return $preferred;
    }

    if ($productId > 0) {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $candidate = $productId . '.' . $ext;
            $byId = first_matching_shop_media($shopName, $candidate, $root, $baseWeb);
            if ($byId) {
                return $byId;
            }
        }
    }

    // Do not fallback to an arbitrary shop image: this can return the wrong product.
    return null;
}

function app_upload_url(string $img, string $root, string $base): ?string {
    $img = trim((string)$img);
    if ($img === '') {
        return null;
    }

    $candidates = [];

    // Common absolute/relative forms received from p_featured_photo.
    if (preg_match('#^nouru_/app/src/uploads/#i', $img)) {
        $candidates[] = $img;
    }
    if (preg_match('#^src/uploads/#i', $img)) {
        $candidates[] = 'nouru_/app/' . $img;
    }
    if (preg_match('#^uploads/#i', $img)) {
        $candidates[] = 'nouru_/app/src/' . $img;
    }

    // Bare filename fallback in known folders.
    $baseName = basename(str_replace('\\', '/', $img));
    if ($baseName !== '') {
        $candidates[] = 'nouru_/app/src/uploads/' . $baseName;
        $candidates[] = 'nouru_/app/src/uploads/product_photos/' . $baseName;
    }

    $seen = [];
    foreach ($candidates as $relPath) {
        $rel = ltrim(str_replace('\\', '/', (string)$relPath), '/');
        if ($rel === '' || isset($seen[$rel])) {
            continue;
        }
        $seen[$rel] = true;

        $abs = $root . '/' . $rel;
        if (is_file($abs)) {
            return $base . '/' . str_replace(' ', '%20', $rel);
        }
    }

    return null;
}

function logo_url(string $name, string $root, string $base): ?string {
    $dir = $root . '/boutique/admin_fin/assets/uploads/logo/' . $name;
    if (!is_dir($dir)) return null;
    $items = @scandir($dir);
    if (!is_array($items)) return null;
    $allowed = ['jpg','jpeg','png','webp'];
    foreach ($items as $item) {
        if ($item[0] === '.' || $item === '..' || $item === '.') continue;
        $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed, true)) {
            return $base . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($name) . '/' . rawurlencode($item);
        }
    }
    return null;
}

function banner_url(string $name, string $root, string $base): ?string {
    // 1. Try tbl_slider table (returned via $pdo below)
    // 2. Try uploads folder
    $dir = $root . '/boutique/admin_fin/assets/uploads/' . $name;
    if (!is_dir($dir)) return null;
    $items = @scandir($dir);
    if (!is_array($items)) return null;
    $allowed = ['jpg','jpeg','png','webp'];
    foreach ($items as $item) {
        if ($item[0] === '.' || $item === '..' || $item === '.') continue;
        $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed, true)) {
            return $base . '/boutique/admin_fin/assets/uploads/' . rawurlencode($name) . '/' . rawurlencode($item);
        }
    }
    return null;
}

try {
    $id   = _int($_GET['id'] ?? 0);
    $tab  = _str($_GET['tab'] ?? 'info');   // info | products | reviews
    $root = dirname(__FILE__, 4);
    $base = web_base();

    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Boutique ID requis']);
        exit;
    }

    // ── Boutique core info ───────────────────────────────────────────────
    $stmt = $pdo->prepare("
        SELECT b.*, tb.type_boutique_nom,
               c.cust_city, c.cust_country, c.cust_email, c.cust_phone,
               t.country_name
        FROM tbl_boutiques b
        LEFT JOIN type_boutique tb ON tb.id = b.type_boutique
        LEFT JOIN tbl_customer c   ON c.cust_id = b.id_proprietaire
        LEFT JOIN tbl_country t    ON t.country_id = c.cust_country
        WHERE b.id = ? AND b.actif = 1
    ");
    $stmt->execute([$id]);
    $b = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$b) {
        echo json_encode(['success' => false, 'error' => 'Boutique introuvable']);
        exit;
    }

    $nom  = _str($b['nom_boutique']);
    $city = _str($b['cust_city'] ?: ($b['ville'] ?? ''));

    // Followers
    $fStmt = $pdo->prepare('SELECT COUNT(*) FROM follow WHERE id_following = ?');
    $fStmt->execute([$id]);
    $followers = _int($fStmt->fetchColumn());

    // Is current user following this boutique?
    $sessionCustId = (int)(($_SESSION['customer']['cust_id'] ?? 0));
    $isFollowing = false;
    if ($sessionCustId > 0) {
        $ifStmt = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
        $ifStmt->execute([$sessionCustId, $id]);
        $isFollowing = (bool)$ifStmt->fetchColumn();
    }

    // Avg rating + count
    $rStmt = $pdo->prepare('SELECT COUNT(*), ROUND(AVG(average_rating),1) FROM tbl_boutique_reviews WHERE boutique_id = ?');
    $rStmt->execute([$id]);
    [$reviewCount, $avgRating] = $rStmt->fetch(PDO::FETCH_NUM);

    // Social links
    $sStmt = $pdo->prepare('SELECT social_name, social_icon, social_url FROM tbl_social WHERE boutique_id = ?');
    $sStmt->execute([$id]);
    $socials = $sStmt->fetchAll(PDO::FETCH_ASSOC);

    // Banner from tbl_slider
    $slStmt = $pdo->prepare("SELECT photo FROM tbl_slider WHERE nom_boutique = ? ORDER BY position ASC LIMIT 1");
    $slStmt->execute([$nom]);
    $sliderRow = $slStmt->fetch(PDO::FETCH_ASSOC);
    $sliderPhoto = _str($sliderRow['photo'] ?? '');

    $bannerUrl = null;
    if ($sliderPhoto !== '') {
        if (preg_match('#^https?://#i', $sliderPhoto)) {
            $bannerUrl = $sliderPhoto;
        } elseif (preg_match('#^assets/#i', $sliderPhoto)) {
            $bannerUrl = $base . '/' . $sliderPhoto;
        } else {
            $bannerUrl = $base . '/boutique/admin_fin/assets/uploads/' . rawurlencode($nom) . '/' . rawurlencode($sliderPhoto);
        }
    }
    if (!$bannerUrl) {
        $bannerUrl = banner_url($nom, $root, $base);
    }

    // Logo
    $lgStmt = $pdo->prepare("SELECT logo FROM tbl_settings WHERE nom_boutique = ? LIMIT 1");
    $lgStmt->execute([$nom]);
    $lgRow = $lgStmt->fetch(PDO::FETCH_ASSOC);
    $lgPhoto = _str($lgRow['logo'] ?? '');

    $logoUrl = null;
    if ($lgPhoto !== '') {
        if (preg_match('#^https?://#i', $lgPhoto)) {
            $logoUrl = $lgPhoto;
        } elseif (preg_match('#^assets/#i', $lgPhoto)) {
            $logoUrl = $base . '/' . $lgPhoto;
        } else {
            $logoUrl = $base . '/boutique/admin_fin/assets/uploads/logo/' . rawurlencode($nom) . '/' . rawurlencode($lgPhoto);
        }
    }
    if (!$logoUrl) {
        $logoUrl = logo_url($nom, $root, $base);
    }

    // Slides (product images for gallery)
    $slides = slides_for($nom);

    // Product categories for this boutique
    $catStmt = $pdo->prepare("
        SELECT tc.tcat_id, tc.tcat_name, COUNT(p.p_id) as cnt
        FROM tbl_product p
        INNER JOIN tbl_top_category tc ON p.tcat_id = tc.tcat_id
        WHERE p.nom_boutique = ? AND p.p_is_active = 1 AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)
        GROUP BY tc.tcat_id, tc.tcat_name
        ORDER BY tc.tcat_name ASC
    ");
    $catStmt->execute([$nom]);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

    // About / policies from tbl_settings (schema can differ across installations)
    $aboutRow = [];
    try {
        $aboutStmt = $pdo->prepare("SELECT * FROM tbl_settings WHERE nom_boutique = ? LIMIT 1");
        $aboutStmt->execute([$nom]);
        $aboutRow = $aboutStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $aboutRow = [];
    }

    $info = [
        'id'           => $id,
        'owner_id'     => _int($b['id_proprietaire'] ?? 0),
        'id_proprietaire' => _int($b['id_proprietaire'] ?? 0),
        'nom_boutique' => $nom,
        'name'         => $nom,
        'category'     => nouru_boutique_categories($pdo, (int)$id, _str($b['type_boutique_nom']))['label'],
        'categories'   => nouru_boutique_categories($pdo, (int)$id, _str($b['type_boutique_nom']))['names'],
        'city'         => $city,
        'country'      => _str($b['country_name']),
        'phone'        => _str($b['numero_telephone'] ?? $b['phone'] ?? $b['telephone'] ?? $b['cust_phone'] ?? ''),
        'email'        => _str($b['email'] ?? $b['cust_email'] ?? ''),
        'address'      => _str($b['adress_physique'] ?? $b['adresse'] ?? $b['address'] ?? ''),
        'description'  => _str($b['description_boutique'] ?? $b['description'] ?? ''),
        'verified'     => (bool)($b['verified'] ?? $b['is_verified'] ?? 0),
        'followers'    => $followers,
        'is_following' => $isFollowing,
        'review_count' => _int($reviewCount),
        'avg_rating'   => (float)($avgRating ?? 0),
        'date_creation' => _str($b['date_creation'] ?? ''),
        'banner_url'   => $bannerUrl,
        'logo_url'     => $logoUrl,
        'slides'       => $slides,
        'socials'      => array_values(array_filter(array_map(function($s) {
            $url = _str($s['social_url']);
            if ($url === '') return null;
            return [
                'name' => _str($s['social_name']),
                'icon' => _str($s['social_icon']),
                'url'  => $url,
            ];
        }, $socials))),
        'categories'   => array_map(function($c) {
            return ['id' => _int($c['tcat_id']), 'name' => _str($c['tcat_name']), 'count' => _int($c['cnt'])];
        }, $categories),
        'about'           => _str($aboutRow['about'] ?? $aboutRow['description'] ?? ''),
        'shipping_policy' => _str($aboutRow['shipping_policy'] ?? $aboutRow['policy_shipping'] ?? ''),
        'refund_policy'   => _str($aboutRow['refund_policy'] ?? $aboutRow['policy_refund'] ?? ''),
        'cancel_policy'   => _str($aboutRow['cancel_policy'] ?? $aboutRow['policy_cancel'] ?? ''),
    ];

    // ── Products ──────────────────────────────────────────────────────────
    $page   = max(1, _int($_GET['page'] ?? 1));
    $limit  = min(500, max(10, _int($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $cat    = _int($_GET['cat'] ?? 0);
    $sort   = _str($_GET['sort'] ?? '');
    $offre  = _int($_GET['offre'] ?? 0);
    $reco   = _str($_GET['reco'] ?? '');
    $q      = _str($_GET['q'] ?? '');

    $colsStmt = $pdo->query('SHOW COLUMNS FROM tbl_product');
    $colRows = $colsStmt ? $colsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    $productCols = [];
    foreach ($colRows as $cRow) {
        $fieldName = _str($cRow['Field'] ?? '');
        if ($fieldName !== '') {
            $productCols[$fieldName] = true;
        }
    }

    $priceCol = isset($productCols['p_current_price']) ? 'p_current_price' : (isset($productCols['p_price']) ? 'p_price' : 'p_current_price');
    $imageCol = isset($productCols['p_featured_photo']) ? 'p_featured_photo' : (isset($productCols['p_image']) ? 'p_image' : 'p_featured_photo');
    $featuredCol = isset($productCols['is_featured']) ? 'is_featured' : (isset($productCols['recommande']) ? 'recommande' : null);
    $offerCol = isset($productCols['offre_speciale']) ? 'offre_speciale' : (isset($productCols['p_offre']) ? 'p_offre' : null);
    $wholesaleCol = isset($productCols['offre_gros']) ? 'offre_gros' : (isset($productCols['wholesale_active']) ? 'wholesale_active' : null);
    $wholesaleMinQtyCol = isset($productCols['quantite_min_gros']) ? 'quantite_min_gros' : (isset($productCols['wholesale_min_qty']) ? 'wholesale_min_qty' : null);
    $wholesalePriceCol = isset($productCols['prix_gros']) ? 'prix_gros' : (isset($productCols['wholesale_price']) ? 'wholesale_price' : null);
    $wholesaleDiscountCol = isset($productCols['pourcentage_gros']) ? 'pourcentage_gros' : (isset($productCols['wholesale_discount']) ? 'wholesale_discount' : null);
    $offerEndCol = null;
    foreach (['offre_date_fin', 'date_fin_offre', 'offer_end_at', 'offer_end_date', 'expires_at', 'expiry_date', 'p_offer_end_at'] as $candidateCol) {
        if (isset($productCols[$candidateCol])) {
            $offerEndCol = $candidateCol;
            break;
        }
    }
    $viewsCol = isset($productCols['p_total_view']) ? 'p_total_view' : (isset($productCols['vue_count']) ? 'vue_count' : null);
    $dateCol = isset($productCols['date_publication']) ? 'date_publication' : (isset($productCols['created_at']) ? 'created_at' : null);
    $hasTblRating = false;
    try {
        $tblRatingStmt = $pdo->query("SHOW TABLES LIKE 'tbl_rating'");
        $hasTblRating = (bool)($tblRatingStmt && $tblRatingStmt->fetchColumn());
    } catch (Throwable $e) {
        $hasTblRating = false;
    }

    if (isset($productCols['p_rating_avg'])) {
        $ratingExpr = 'IFNULL(p.p_rating_avg, 0)';
    } elseif ($hasTblRating) {
        $ratingExpr = '(SELECT IFNULL(ROUND(AVG(rt.rating), 1), 0) FROM tbl_rating rt WHERE rt.p_id = p.p_id)';
    } else {
        $ratingExpr = '0';
    }

    if (isset($productCols['p_rating_count'])) {
        $reviewsExpr = 'IFNULL(p.p_rating_count, 0)';
    } elseif ($hasTblRating) {
        $reviewsExpr = '(SELECT COUNT(*) FROM tbl_rating rt WHERE rt.p_id = p.p_id)';
    } else {
        $reviewsExpr = '0';
    }
    $currencyExpr = isset($productCols['product_currency']) ? 'p.product_currency' : "'CDF'";

    $pSql = "
        SELECT p.p_id, p.p_name,
               p." . $priceCol . " AS price,
               p.p_old_price,
               " . $currencyExpr . " AS product_currency,
               p." . $imageCol . " AS image_col,
               p.tcat_id,
               " . ($featuredCol ? ("p." . $featuredCol) : "0") . " AS featured_flag,
               " . ($dateCol ? ("p." . $dateCol) : "NULL") . " AS publication_date,
               " . ($viewsCol ? ("p." . $viewsCol) : "0") . " AS total_views,
               " . ($offerCol ? ("p." . $offerCol) : "0") . " AS offer_flag,
               " . ($wholesaleCol ? ("p." . $wholesaleCol) : "0") . " AS wholesale_flag,
               " . ($wholesaleMinQtyCol ? ("p." . $wholesaleMinQtyCol) : "0") . " AS wholesale_min_qty,
               " . ($wholesalePriceCol ? ("p." . $wholesalePriceCol) : "0") . " AS wholesale_price,
               " . ($wholesaleDiscountCol ? ("p." . $wholesaleDiscountCol) : "0") . " AS wholesale_discount,
               " . ($offerEndCol ? ("p." . $offerEndCol) : "NULL") . " AS offer_end_at_raw,
               " . $ratingExpr . " AS avg_r,
               " . $reviewsExpr . " AS rev_cnt
        FROM tbl_product p
        WHERE p.nom_boutique = :nom AND p.p_is_active = 1 AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)
    ";
    $pParams = [':nom' => $nom];

    if ($cat > 0) {
        $pSql .= ' AND p.tcat_id = :cat';
        $pParams[':cat'] = $cat;
    }
    if ($q !== '') {
        $pSql .= ' AND p.p_name LIKE :q';
        $pParams[':q'] = '%' . $q . '%';
    }
    if ($offre === 1 && $offerCol) {
        $pSql .= ' AND p.' . $offerCol . ' = 1';
    }
    if ($reco === 'recommande' && $featuredCol) {
        $pSql .= ' AND p.' . $featuredCol . ' = 1';
    } elseif ($reco === 'nouveaux' && $dateCol) {
        $pSql .= ' AND p.' . $dateCol . ' >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    }

    switch ($sort) {
        case 'prix_asc':  $pSql .= ' ORDER BY p.' . $priceCol . ' ASC'; break;
        case 'prix_desc': $pSql .= ' ORDER BY p.' . $priceCol . ' DESC'; break;
        case 'populaire': $pSql .= ($viewsCol ? (' ORDER BY p.' . $viewsCol . ' DESC, p.p_id DESC') : ' ORDER BY p.p_id DESC'); break;
        case 'recent':
        default:          $pSql .= ' ORDER BY p.p_id DESC'; break;
    }

    // Total count for pagination
    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_product p WHERE p.nom_boutique = :nom AND p.p_is_active = 1 AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0)" .
        ($cat > 0 ? ' AND p.tcat_id = :cat' : '') .
        ($q !== '' ? ' AND p.p_name LIKE :q' : '') .
        (($offre === 1 && $offerCol) ? (' AND p.' . $offerCol . ' = 1') : '') .
        (($reco === 'recommande' && $featuredCol) ? (' AND p.' . $featuredCol . ' = 1') : '') .
        (($reco === 'nouveaux' && $dateCol) ? (' AND p.' . $dateCol . ' >= DATE_SUB(NOW(), INTERVAL 30 DAY)') : ''));
    $cntStmt->execute($pParams);
    $totalProducts = _int($cntStmt->fetchColumn());

    $pSql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;
    $pStmt = $pdo->prepare($pSql);
    $pStmt->execute($pParams);
    $pRows = $pStmt->fetchAll(PDO::FETCH_ASSOC);

    // Per-product photo from tbl_product_photo (same logic family as web views)
    $photoByProductId = [];
    $photosByProductId = [];
    try {
        $tblPhotoStmt = $pdo->query("SHOW TABLES LIKE 'tbl_product_photo'");
        $hasTblProductPhoto = (bool)($tblPhotoStmt && $tblPhotoStmt->fetchColumn());
        if ($hasTblProductPhoto && !empty($pRows)) {
            $photoColsStmt = $pdo->query('SHOW COLUMNS FROM tbl_product_photo');
            $photoColsRows = $photoColsStmt ? $photoColsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
            $photoCols = [];
            foreach ($photoColsRows as $photoColRow) {
                $f = _str($photoColRow['Field'] ?? '');
                if ($f !== '') {
                    $photoCols[$f] = true;
                }
            }

            $photoFileCol = isset($photoCols['photo_name'])
                ? 'photo_name'
                : (isset($photoCols['photo'])
                    ? 'photo'
                    : (isset($photoCols['image_path']) ? 'image_path' : null));

            $photoOrderCol = isset($photoCols['photo_id'])
                ? 'photo_id'
                : (isset($photoCols['pp_id'])
                    ? 'pp_id'
                    : (isset($photoCols['image_id']) ? 'image_id' : 'p_id'));

            if ($photoFileCol) {
                $productIds = array_values(array_unique(array_map(static function ($r) {
                    return (int)($r['p_id'] ?? 0);
                }, $pRows)));
                $productIds = array_values(array_filter($productIds, static function ($v) {
                    return $v > 0;
                }));

                if (!empty($productIds)) {
                    $inPlaceholders = implode(',', array_fill(0, count($productIds), '?'));
                    $photoSql = 'SELECT p_id, ' . $photoFileCol . ' AS file_name FROM tbl_product_photo WHERE p_id IN (' . $inPlaceholders . ') ORDER BY p_id ASC, ' . $photoOrderCol . ' ASC';
                    $photoStmt = $pdo->prepare($photoSql);
                    $photoStmt->execute($productIds);
                    $photoRows = $photoStmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($photoRows as $photoRow) {
                        $pid = (int)($photoRow['p_id'] ?? 0);
                        if ($pid <= 0) {
                            continue;
                        }
                        $fn = _str($photoRow['file_name'] ?? '');
                        if ($fn === '') {
                            continue;
                        }
                        if (!isset($photoByProductId[$pid])) {
                            $photoByProductId[$pid] = $fn;
                        }
                        if (!isset($photosByProductId[$pid])) {
                            $photosByProductId[$pid] = [];
                        }
                        $photosByProductId[$pid][] = $fn;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        $photoByProductId = [];
        $photosByProductId = [];
    }

    function product_image_url(string $img, int $pid, string $nom, string $base, string $root): ?string {
        $img = _str($img);
        if ($img !== '' && preg_match('#^https?://#i', $img)) return $img;

        // p_featured_photo priority: resolve from nouru_/app/src/uploads first.
        if ($img !== '') {
            $appUpload = app_upload_url($img, $root, $base);
            if ($appUpload) {
                return $appUpload;
            }
        }

        if ($img !== '' && strpos($img, '/') !== false) {
            return $base . '/' . ltrim($img, '/');
        }

        $shopMedia = media_for_product($nom, $img, $pid, $root, $base);
        if ($shopMedia) {
            return $shopMedia;
        }

        if ($img !== '') {
            return $base . '/boutique/admin_fin/assets/uploads/' . rawurlencode($img);
        }

        return null;
    }

    $products = array_map(function($r) use ($nom, $base, $root, $photoByProductId, $photosByProductId) {
        $publicationDate = _str($r['publication_date'] ?? '');
        $isNew = false;
        if ($publicationDate !== '') {
            $isNew = (strtotime($publicationDate) >= strtotime('-30 days'));
        }
        $pid = _int($r['p_id'] ?? 0);
        // Main image must come from tbl_product (p_featured_photo / mapped image_col).
        // Associated photos (tbl_product_photo) are used for gallery miniatures.
        $featuredImage = _str($r['image_col'] ?? '');
        $fallbackPhoto = _str($photoByProductId[$pid] ?? '');
        $preferredImage = $featuredImage !== '' ? $featuredImage : $fallbackPhoto;
        $gallery = [];
        if (isset($photosByProductId[$pid]) && is_array($photosByProductId[$pid])) {
            foreach ($photosByProductId[$pid] as $galleryImage) {
                $url = product_image_url(_str($galleryImage), $pid, $nom, $base, $root);
                if ($url) {
                    $gallery[] = $url;
                }
            }
        }

        if (empty($gallery)) {
            $fallback = product_image_url($preferredImage, $pid, $nom, $base, $root);
            if ($fallback) {
                $gallery[] = $fallback;
            }
        }

        $gallery = array_values(array_unique(array_filter($gallery)));
        $offerEndRaw = _str($r['offer_end_at_raw'] ?? '');
        return [
            'id'         => _int($r['p_id']),
            'name'       => _str($r['p_name']),
            'price'      => _str($r['price']),
            'old_price'  => _str($r['p_old_price'] ?? ''),
            'currency'   => strtoupper(_str($r['product_currency'] ?? 'CDF')) ?: 'CDF',
            'image'      => product_image_url($preferredImage, $pid, $nom, $base, $root),
            'images'     => $gallery,
            'cat_id'     => _int($r['tcat_id']),
            'rating'     => (float)($r['avg_r'] ?? 0),
            'reviews'    => _int($r['rev_cnt']),
            'recommande' => (bool)($r['featured_flag'] ?? 0),
            'is_new'     => $isNew,
            'popular'    => _int($r['total_views'] ?? 0) > 100,
            'has_offer'  => (bool)($r['offer_flag'] ?? 0),
            'offer_end_at' => $offerEndRaw !== '' ? $offerEndRaw : null,
            'has_wholesale' => (bool)($r['wholesale_flag'] ?? 0),
            'wholesale_min_qty' => _int($r['wholesale_min_qty'] ?? 0),
            'wholesale_price' => _str($r['wholesale_price'] ?? ''),
            'wholesale_discount' => _int($r['wholesale_discount'] ?? 0),
        ];
    }, $pRows);

    // ── Reviews (first page) ─────────────────────────────────────────────
    $rvStmt = $pdo->prepare("
        SELECT r.*, c.cust_name, c.photo_profil, r.average_rating
        FROM tbl_boutique_reviews r
        JOIN tbl_customer c ON c.cust_id = r.cust_id
        WHERE r.boutique_id = ?
        ORDER BY r.created_at DESC
        LIMIT 20
    ");
    $rvStmt->execute([$id]);
    $reviews = $rvStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'  => true,
        'info'     => $info,
        'products' => $products,
        'total_products' => $totalProducts,
        'page'     => $page,
        'limit'    => $limit,
        'reviews'  => array_map(function($rv) use ($base) {
            $photo = _str($rv['photo_profil'] ?? '');
            $photoUrl = ($photo && !preg_match('#^https?://#i', $photo))
                ? $base . '/assets/img/customers/' . rawurlencode($photo)
                : ($photo !== '' ? $photo : null);
            return [
                'id'      => _int($rv['id'] ?? $rv['review_id'] ?? $rv['boutique_review_id'] ?? 0),
                'author'  => _str($rv['cust_name']),
                'photo'   => $photoUrl,
                'rating'  => (float)($rv['average_rating'] ?? 0),
                'comment' => _str($rv['comment'] ?? $rv['review_text'] ?? ''),
                'date'    => _str($rv['created_at'] ?? ''),
            ];
        }, $reviews),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
