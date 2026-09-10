<?php
/**
 * Product Detail API — Mobile
 * GET ?product_id=<p_id>
 * Returns JSON with product info, photos, sizes/colors, reviews and flags.
 */

// Bind mobile session via X-Session-Id header
$_apiHeaders = function_exists('getallheaders') ? getallheaders() : [];
$_apiSid = $_apiHeaders['X-Session-Id'] ?? $_apiHeaders['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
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
function _int($v): int { return (int)$v; }

function web_base(): string {
    $scriptName = _str($_SERVER['SCRIPT_NAME'] ?? '');
    $needle = '/api/endpoints/php/';
    $pos = strpos($scriptName, $needle);
    if ($pos === false) return '';
    $projectPath = rtrim(substr($scriptName, 0, $pos), '/');
    if ($projectPath === '') return '';

    $host = _str($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') return $projectPath;

    $https = _str($_SERVER['HTTPS'] ?? '');
    $scheme = ($https !== '' && strtolower($https) !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host . $projectPath;
}

function safe_rel_path(string $path): string {
    $p = str_replace('\\', '/', $path);
    $p = ltrim($p, '/');
    $p = str_replace(['../', '..\\'], '', $p);
    return $p;
}

$product_id = _int($_GET['product_id'] ?? ($_GET['id'] ?? 0));
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'missing_product_id']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT p_id, p_name, p_short_description, p_description, p_current_price, p_old_price, p_qty, p_featured_photo, p_video, nom_boutique, sku, start_date, end_date
                           FROM tbl_product WHERE p_id = ? AND p_is_active = 1 LIMIT 1');
    $stmt->execute([$product_id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$p) {
        echo json_encode(['success' => false, 'error' => 'product_not_found']);
        exit;
    }

    $baseWeb = web_base();

    // Boutique id (optional)
    $boutique_id = null;
    if (!empty($p['nom_boutique'])) {
        $bstmt = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
        $bstmt->execute([$p['nom_boutique']]);
        $bid = $bstmt->fetchColumn();
        if ($bid !== false && $bid !== null) $boutique_id = (int)$bid;
    }

    // Featured photo URL
    $featured = _str($p['p_featured_photo'] ?? '');
    $featured_rel = safe_rel_path($featured);
    $featured_url = $featured_rel !== '' && $baseWeb !== ''
        ? $baseWeb . '/boutique/admin_fin/assets/uploads/' . str_replace(' ', '%20', $featured_rel)
        : '';

    // Video URL (optional)
    $video = _str($p['p_video'] ?? '');
    $video_rel = safe_rel_path($video);
    $video_url = '';
    if ($video_rel !== '' && $baseWeb !== '') {
        if (preg_match('#^https?://#i', $video_rel)) {
            $video_url = $video_rel;
        } else {
            $video_url = $baseWeb . '/boutique/admin_fin/assets/uploads/' . str_replace(' ', '%20', $video_rel);
        }
    }

    // Other photos
    $photo_urls = [];
    $ps = $pdo->prepare('SELECT photo FROM tbl_product_photo WHERE p_id = ?');
    $ps->execute([$product_id]);
    $rows = $ps->fetchAll(PDO::FETCH_ASSOC);
    $shop = _str($p['nom_boutique'] ?? '');
    foreach ($rows as $row) {
        $fn = _str($row['photo'] ?? '');
        if ($fn === '' || $baseWeb === '' || $shop === '') continue;
        $photo_urls[] = $baseWeb
            . '/boutique/admin_fin/assets/uploads/product_photos/'
            . rawurlencode($shop)
            . '/'
            . rawurlencode($fn);
        if (count($photo_urls) >= 12) break;
    }

    // Sizes
    $sizes = [];
    $ss = $pdo->prepare('SELECT ps.size_id AS id, s.size_name AS name
                         FROM tbl_product_size ps
                         JOIN tbl_size s ON s.size_id = ps.size_id
                         WHERE ps.p_id = ?
                         ORDER BY s.size_name ASC');
    $ss->execute([$product_id]);
    foreach ($ss->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $sizes[] = ['id' => (int)$r['id'], 'name' => _str($r['name'])];
    }

    // Colors
    $colors = [];
    $cs = $pdo->prepare('SELECT pc.color_id AS id, c.color_name AS name, c.color_code AS code
                         FROM tbl_product_color pc
                         JOIN tbl_color c ON c.color_id = pc.color_id
                         WHERE pc.p_id = ?
                         ORDER BY c.color_name ASC');
    $cs->execute([$product_id]);
    foreach ($cs->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $colors[] = ['id' => (int)$r['id'], 'name' => _str($r['name']), 'code' => _str($r['code'] ?? '')];
    }

    // Rating summary
    $rs = $pdo->prepare('SELECT IFNULL(ROUND(AVG(rating), 1), 0) AS avg_rating, COUNT(*) AS total_reviews FROM tbl_rating WHERE p_id = ?');
    $rs->execute([$product_id]);
    $ratingRow = $rs->fetch(PDO::FETCH_ASSOC) ?: ['avg_rating' => 0, 'total_reviews' => 0];

    $cust_id = isset($_SESSION['customer']['cust_id']) ? (int)$_SESSION['customer']['cust_id'] : 0;

    // Flags
    $is_favorite = false;
    if ($cust_id > 0) {
        $fs = $pdo->prepare('SELECT COUNT(*) FROM favories WHERE id_produit = ? AND id_client = ?');
        $fs->execute([$product_id, $cust_id]);
        $is_favorite = ((int)$fs->fetchColumn()) > 0;
    }

    $in_compare = false;
    if (isset($_SESSION['compare']) && is_array($_SESSION['compare'])) {
        $in_compare = in_array($product_id, $_SESSION['compare'], true);
    }

    $cart_count = 0;
    if (isset($_SESSION['cart_p_id']) && is_array($_SESSION['cart_p_id'])) {
        $cart_count = count($_SESSION['cart_p_id']);
    }

    // Sold count (best-effort: tbl_order has product_id+quantity)
    $sold_count = 0;
    try {
        $sd = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM tbl_order WHERE product_id = ?');
        $sd->execute([$product_id]);
        $sold_count = (int)$sd->fetchColumn();
    } catch (Exception $e) { $sold_count = 0; }

    // Reviews list
    $reviews = [];
    $limit = 6;
    $offset = 0;

    $sql = "SELECT
              r.rt_id,
              r.cust_id,
              r.rating,
              r.comment,
              r.images,
              r.date_post,
              c.cust_name,
              c.photo_profil AS avatar,
              (SELECT COUNT(*) FROM tbl_rating_votes v1 WHERE v1.rt_id = r.rt_id AND v1.vote_type = 'like') AS likes,
              (SELECT COUNT(*) FROM tbl_rating_votes v2 WHERE v2.rt_id = r.rt_id AND v2.vote_type = 'dislike') AS dislikes,
              (SELECT vote_type FROM tbl_rating_votes v3 WHERE v3.rt_id = r.rt_id AND v3.cust_id = :me LIMIT 1) AS user_vote
            FROM tbl_rating r
            LEFT JOIN tbl_customer c ON c.cust_id = r.cust_id
            WHERE r.p_id = :pid
            ORDER BY r.date_post DESC
            LIMIT :lim OFFSET :off";

    $rv = $pdo->prepare($sql);
    $rv->bindValue(':me', $cust_id, PDO::PARAM_INT);
    $rv->bindValue(':pid', $product_id, PDO::PARAM_INT);
    $rv->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $rv->bindValue(':off', (int)$offset, PDO::PARAM_INT);
    $rv->execute();

    foreach ($rv->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $avatarFile = _str($r['avatar'] ?? '');
        $avatar_url = '';
        if ($avatarFile !== '' && $baseWeb !== '') {
            $avatar_url = $baseWeb . '/assets/uploads/profil/' . rawurlencode($avatarFile);
        }

        $images = [];
        $imgRaw = _str($r['images'] ?? '');
        if ($imgRaw !== '') {
            $decoded = json_decode($imgRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $imgPath) {
                    $imgPath = _str($imgPath);
                    if ($imgPath === '') continue;
                    if ($baseWeb !== '' && strpos($imgPath, 'http') !== 0) {
                        $images[] = $baseWeb . '/' . ltrim($imgPath, '/');
                    } else {
                        $images[] = $imgPath;
                    }
                    if (count($images) >= 2) break;
                }
            }
        }

        $reviews[] = [
            'id' => (int)$r['rt_id'],
            'author' => _str($r['cust_name'] ?? ('Client #' . (int)$r['cust_id'])),
            'cust_id' => (int)$r['cust_id'],
            'date' => _str($r['date_post'] ?? ''),
            'rating' => (int)$r['rating'],
            'comment' => _str($r['comment'] ?? ''),
            'avatar_url' => $avatar_url,
            'images' => $images,
            'likes' => (int)($r['likes'] ?? 0),
            'dislikes' => (int)($r['dislikes'] ?? 0),
            'user_vote' => _str($r['user_vote'] ?? ''),
        ];
    }

    echo json_encode([
        'success' => true,
        'product' => [
            'id' => (int)$p['p_id'],
            'web_url' => ($baseWeb !== '' ? ($baseWeb . '/product.php?id=' . (int)$p['p_id']) : ''),
            'name' => _str($p['p_name'] ?? ''),
            'sku' => _str($p['sku'] ?? ''),
            'boutique_name' => _str($p['nom_boutique'] ?? ''),
            'boutique_id' => $boutique_id,
            'price' => (float)($p['p_current_price'] ?? 0),
            'old_price' => (float)($p['p_old_price'] ?? 0),
            'qty' => (int)($p['p_qty'] ?? 0),
            'sold' => $sold_count,
            'start_date' => _str($p['start_date'] ?? ''),
            'end_date' => _str($p['end_date'] ?? ''),
            'short_description' => _str($p['p_short_description'] ?? ''),
            'description' => _str($p['p_description'] ?? ''),
            'featured_photo' => $featured_rel,
            'featured_photo_url' => $featured_url,
            'video' => $video_rel,
            'video_url' => $video_url,
        ],
        'photos' => $photo_urls,
        'sizes' => $sizes,
        'colors' => $colors,
        'rating' => [
            'avg' => (float)($ratingRow['avg_rating'] ?? 0),
            'count' => (int)($ratingRow['total_reviews'] ?? 0),
        ],
        'reviews' => $reviews,
        'flags' => [
            'is_favorite' => $is_favorite,
            'in_compare' => $in_compare,
        ],
        'cart' => [
            'count' => $cart_count,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('ajax_product_detail error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
