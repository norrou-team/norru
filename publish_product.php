<?php
/**
 * publish_product.php
 * Publication d'un produit avec validation stricte de la catégorie :
 *   1) La catégorie choisie DOIT être une feuille (is_leaf = 1).
 *   2) Elle DOIT descendre d'une racine autorisée pour le type_boutique
 *      de la boutique propriétaire (table type_boutique_categories).
 *
 * Entrée (POST, JSON ou form-data) :
 *   - boutique_id   (int, requis)
 *   - category_id   (int, requis)  -> doit être une feuille
 *   - p_name        (string, requis)
 *   - p_description (string, optionnel)
 *   - p_price       (float, requis)
 *   - p_qty         (int, optionnel, défaut 1)
 *   - image_url     (string, optionnel)
 *
 * Sortie JSON :
 *   { success: true, product_id: 123 }
 *   { success: false, error: 'leaf_required' | 'category_not_authorized' | ... }
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';
require_once __DIR__ . '/nouru_/app/api_php/_ai_pipeline_hook.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'method_not_allowed']);
    exit;
}

// --- Lecture entrée (supporte JSON ou form-encoded) ----------------------
$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    if ($raw) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $input = $decoded;
    }
}

$boutique_id   = isset($input['boutique_id'])   ? (int)$input['boutique_id']   : 0;
$category_id   = isset($input['category_id'])   ? (int)$input['category_id']   : 0;
$edit_id       = isset($input['product_id'])    ? (int)$input['product_id']    : 0;
$p_name        = trim((string)($input['p_name']        ?? ''));
$p_description = trim((string)($input['p_description'] ?? ''));
$p_short_desc  = trim((string)($input['p_short_description'] ?? ''));
$p_features    = trim((string)($input['p_features']    ?? ''));
$p_return      = trim((string)($input['p_return_policy'] ?? ''));
$p_price       = isset($input['p_price'])     ? (float)$input['p_price']     : 0.0;
$p_price_old   = isset($input['p_price_old']) ? (float)$input['p_price_old'] : 0.0;
$product_currency_raw = strtoupper(trim((string)($input['product_currency'] ?? $input['p_currency'] ?? '')));
$product_currency = in_array($product_currency_raw, ['CDF', 'USD', 'EUR'], true) ? $product_currency_raw : 'CDF';
$p_qty         = isset($input['p_qty'])       ? (int)$input['p_qty']         : 1;
$p_sku         = trim((string)($input['p_sku']     ?? ''));
$image_url     = trim((string)($input['image_url'] ?? ''));
$thumb_url     = trim((string)($input['thumb_url'] ?? ''));
$video_url     = trim((string)($input['video_url'] ?? ''));
$gallery       = isset($input['gallery']) && is_array($input['gallery']) ? $input['gallery'] : [];
$sizes         = isset($input['p_sizes'])  && is_array($input['p_sizes'])  ? $input['p_sizes']  : [];
$colors        = isset($input['p_colors']) && is_array($input['p_colors']) ? $input['p_colors'] : [];
$ai_studio     = isset($input['ai_studio']) && is_array($input['ai_studio']) ? $input['ai_studio'] : [];
$quality_score = isset($input['quality_score']) ? max(0, min(100, (int)$input['quality_score'])) : 0;
$offer_active  = !empty($input['offre_speciale']) ? 1 : 0;
$offer_pct_in  = isset($input['pourcentage_promo']) ? (int)$input['pourcentage_promo'] : 0;
$offer_start   = trim((string)($input['start_date'] ?? ''));
$offer_end     = trim((string)($input['end_date']   ?? ''));
$wholesale_active = !empty($input['wholesale_active']) || !empty($input['offre_gros']) ? 1 : 0;
$wholesale_min_qty = max(0, (int)($input['wholesale_min_qty'] ?? $input['quantite_min_gros'] ?? 0));
$wholesale_price = isset($input['wholesale_price']) ? (float)$input['wholesale_price'] : (isset($input['prix_gros']) ? (float)$input['prix_gros'] : 0.0);
$wholesale_discount = max(0, min(99, (int)($input['wholesale_discount'] ?? $input['pourcentage_gros'] ?? 0)));
$affiliate_active = !empty($input['affiliate_active']) ? 1 : 0;
$affiliate_commission_type = strtolower(trim((string)($input['affiliate_commission_type'] ?? 'percent'))) === 'fixed' ? 'fixed' : 'percent';
$affiliate_commission = max(0, (float)($input['affiliate_commission'] ?? 5));
$ambassador_commission = max(0, (float)($input['ambassador_commission'] ?? 10));
if ($affiliate_commission_type === 'percent') {
    $affiliate_commission = min(80, $affiliate_commission);
    $ambassador_commission = min(80, $ambassador_commission);
}
$allow_affiliate_coupons = !empty($input['allow_affiliate_coupons']) ? 1 : 0;
$allow_ambassador_coupons = !empty($input['allow_ambassador_coupons']) ? 1 : 0;

// --- Validations basiques -------------------------------------------------
if (!$boutique_id)               { echo json_encode(['success'=>false,'error'=>'missing_boutique_id']); exit; }
if (!$category_id)               { echo json_encode(['success'=>false,'error'=>'missing_category_id']); exit; }
if ($p_name === '')              { echo json_encode(['success'=>false,'error'=>'missing_name']); exit; }
if ($p_price <= 0)               { echo json_encode(['success'=>false,'error'=>'invalid_price']); exit; }
if (mb_strlen($p_name) > 255)    { echo json_encode(['success'=>false,'error'=>'name_too_long']); exit; }

function pp_table_exists(PDO $pdo, string $table): bool {
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function pp_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function pp_ensure_product_wholesale_columns(PDO $pdo): void {
    $columns = [
        'product_currency' => "VARCHAR(12) NOT NULL DEFAULT 'CDF'",
        'offre_gros' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'quantite_min_gros' => 'INT NOT NULL DEFAULT 0',
        'prix_gros' => 'DECIMAL(15,2) NOT NULL DEFAULT 0.00',
        'pourcentage_gros' => 'INT NOT NULL DEFAULT 0',
    ];
    foreach ($columns as $column => $definition) {
        if (!pp_column_exists($pdo, 'tbl_product', $column)) {
            try { $pdo->exec("ALTER TABLE tbl_product ADD COLUMN `$column` $definition"); } catch (Throwable $e) {}
        }
    }
}

function pp_sync_affiliate_product(PDO $pdo, int $boutiqueId, int $productId, int $active, string $type, float $affiliateValue, float $ambassadorValue, int $affiliateCoupons, int $ambassadorCoupons): void {
    if ($boutiqueId <= 0 || $productId <= 0) return;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_affiliate_product_rates (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            boutique_id INT NOT NULL,
            product_id INT NOT NULL,
            commission_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
            standard_commission DECIMAL(18,2) NOT NULL DEFAULT 5.00,
            ambassador_commission DECIMAL(18,2) NOT NULL DEFAULT 10.00,
            allow_affiliate_coupons TINYINT(1) NOT NULL DEFAULT 1,
            allow_ambassador_coupons TINYINT(1) NOT NULL DEFAULT 1,
            commission_rate DECIMAL(7,4) NOT NULL DEFAULT 5.0000,
            active TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_product_rate (boutique_id, product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $columns = [
            'commission_type' => "ENUM('percent','fixed') NOT NULL DEFAULT 'percent'",
            'standard_commission' => 'DECIMAL(18,2) NOT NULL DEFAULT 5.00',
            'ambassador_commission' => 'DECIMAL(18,2) NOT NULL DEFAULT 10.00',
            'allow_affiliate_coupons' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'allow_ambassador_coupons' => 'TINYINT(1) NOT NULL DEFAULT 1',
        ];
        foreach ($columns as $column => $definition) {
            if (!pp_column_exists($pdo, 'nouru_affiliate_product_rates', $column)) {
                $pdo->exec("ALTER TABLE nouru_affiliate_product_rates ADD COLUMN `$column` $definition");
            }
        }
        $st = $pdo->prepare('INSERT INTO nouru_affiliate_product_rates (boutique_id, product_id, commission_type, standard_commission, ambassador_commission, allow_affiliate_coupons, allow_ambassador_coupons, commission_rate, active) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE commission_type=VALUES(commission_type), standard_commission=VALUES(standard_commission), ambassador_commission=VALUES(ambassador_commission), allow_affiliate_coupons=VALUES(allow_affiliate_coupons), allow_ambassador_coupons=VALUES(allow_ambassador_coupons), commission_rate=VALUES(commission_rate), active=VALUES(active)');
        $st->execute([$boutiqueId, $productId, $type, $affiliateValue, $ambassadorValue, $affiliateCoupons, $ambassadorCoupons, $affiliateValue, $active]);
    } catch (Throwable $e) {
        error_log('pp_sync_affiliate_product: ' . $e->getMessage());
    }
}

function pp_ensure_product_photo_table(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_product_photo (
        pp_id INT NOT NULL AUTO_INCREMENT,
        photo VARCHAR(255) NOT NULL,
        p_id INT NOT NULL,
        PRIMARY KEY (pp_id),
        KEY idx_product_photo_pid (p_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!pp_column_exists($pdo, 'tbl_product_photo', 'photo')) {
        try { $pdo->exec("ALTER TABLE tbl_product_photo ADD COLUMN photo VARCHAR(255) NULL"); } catch (Throwable $e) {}
    }
    if (!pp_column_exists($pdo, 'tbl_product_photo', 'p_id')) {
        try { $pdo->exec("ALTER TABLE tbl_product_photo ADD COLUMN p_id INT NOT NULL DEFAULT 0"); } catch (Throwable $e) {}
    }
}

function pp_local_path_from_media(string $source): string {
    $source = trim($source);
    if ($source === '') return '';
    $path = parse_url($source, PHP_URL_PATH);
    if (!is_string($path) || $path === '') $path = $source;
    $path = rawurldecode(str_replace('\\', '/', $path));
    $root = str_replace('\\', '/', __DIR__);

    $needle = '/nouru_/app/';
    $pos = strpos($path, $needle);
    if ($pos !== false) {
        $rel = substr($path, $pos + strlen('/nouru_/app/'));
        $candidate = __DIR__ . '/nouru_/app/' . ltrim($rel, '/');
        return is_file($candidate) ? $candidate : '';
    }

    $legacyNeedle = '/boutique/admin_fin/';
    $legacyPos = strpos($path, $legacyNeedle);
    if ($legacyPos !== false) {
        $rel = substr($path, $legacyPos + 1);
        $candidate = __DIR__ . '/' . ltrim($rel, '/');
        return is_file($candidate) ? $candidate : '';
    }

    if (preg_match('#^[a-zA-Z]:/#', $path) && is_file($path)) return $path;
    $candidate = $root . '/' . ltrim($path, '/');
    return is_file($candidate) ? $candidate : '';
}

function pp_materialize_product_photo(string $source, string $boutiqueName, int $productId, int $index): string {
    $source = trim($source);
    if ($source === '') return '';

    $legacyDir = __DIR__ . '/boutique/admin_fin/assets/uploads/product_photos/' . $boutiqueName;
    if (!is_dir($legacyDir)) @mkdir($legacyDir, 0775, true);

    $local = pp_local_path_from_media($source);
    $baseName = basename(parse_url($source, PHP_URL_PATH) ?: $source);
    $baseName = preg_replace('/[^a-zA-Z0-9._-]/', '-', rawurldecode($baseName ?: 'photo.jpg'));
    $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';

    if ($local !== '' && is_file($local)) {
        $hash = substr(sha1($source . '|' . filesize($local)), 0, 10);
        $finalName = 'nouru-thumb-' . $productId . '-' . $index . '-' . $hash . '.' . $ext;
        $dest = $legacyDir . '/' . $finalName;
        if (!is_file($dest)) @copy($local, $dest);
        return $finalName;
    }

    if (!preg_match('#^https?://#i', $source) && strpos($source, '/') === false) {
        return $baseName;
    }

    return $source;
}

function pp_sync_product_photos(PDO $pdo, int $productId, string $boutiqueName, array $gallery, string $thumbUrl = ''): void {
    if ($productId <= 0) return;
    $sources = [];
    foreach ($gallery as $item) {
        $item = trim((string)$item);
        if ($item !== '') $sources[$item] = $item;
    }
    $thumbUrl = trim($thumbUrl);
    if ($thumbUrl !== '') $sources[$thumbUrl] = $thumbUrl;
    if (!$sources) return;

    try {
        pp_ensure_product_photo_table($pdo);
        $cols = [];
        foreach (['photo', 'photo_name', 'photo_url', 'p_id', 'sort_order', 'is_thumbnail', 'created_at'] as $col) {
            if (pp_column_exists($pdo, 'tbl_product_photo', $col)) $cols[$col] = true;
        }
        if (empty($cols['p_id']) || (empty($cols['photo']) && empty($cols['photo_name']) && empty($cols['photo_url']))) return;

        $pdo->prepare('DELETE FROM tbl_product_photo WHERE p_id = ?')->execute([$productId]);
        $index = 1;
        foreach ($sources as $src) {
            $stored = pp_materialize_product_photo($src, $boutiqueName, $productId, $index);
            if ($stored === '') continue;
            $data = ['p_id' => $productId];
            if (!empty($cols['photo'])) $data['photo'] = $stored;
            if (!empty($cols['photo_name'])) $data['photo_name'] = $stored;
            if (!empty($cols['photo_url'])) $data['photo_url'] = preg_match('#^https?://#i', $src) ? $src : null;
            if (!empty($cols['sort_order'])) $data['sort_order'] = $index;
            if (!empty($cols['is_thumbnail'])) $data['is_thumbnail'] = $index === 1 ? 1 : 0;
            if (!empty($cols['created_at'])) $data['created_at'] = date('Y-m-d H:i:s');

            $names = array_keys($data);
            $placeholders = array_map(static fn($c) => ':' . $c, $names);
            $sql = 'INSERT INTO tbl_product_photo (`' . implode('`,`', $names) . '`) VALUES (' . implode(',', $placeholders) . ')';
            $st = $pdo->prepare($sql);
            foreach ($data as $key => $value) $st->bindValue(':' . $key, $value);
            $st->execute();
            $index++;
            if ($index > 16) break;
        }
    } catch (Throwable $e) {
        error_log('pp_sync_product_photos: ' . $e->getMessage());
    }
}

function pp_sync_product_variants(PDO $pdo, int $productId, array $sizes, array $colors): void {
    if ($productId <= 0) return;

    try {
        if (pp_table_exists($pdo, 'tbl_product_size') && pp_table_exists($pdo, 'tbl_size')) {
            $pdo->prepare('DELETE FROM tbl_product_size WHERE p_id = ?')->execute([$productId]);
            $find = $pdo->prepare('SELECT size_id FROM tbl_size WHERE LOWER(size_name) = LOWER(?) LIMIT 1');
            $insert = $pdo->prepare('INSERT IGNORE INTO tbl_product_size (size_id, p_id) VALUES (?, ?)');
            foreach ($sizes as $size) {
                $label = trim((string)$size);
                if ($label === '') continue;
                $find->execute([$label]);
                $sizeId = (int)$find->fetchColumn();
                if ($sizeId > 0) $insert->execute([$sizeId, $productId]);
            }
        }

        if (pp_table_exists($pdo, 'tbl_product_color') && pp_table_exists($pdo, 'tbl_color')) {
            $pdo->prepare('DELETE FROM tbl_product_color WHERE p_id = ?')->execute([$productId]);
            $find = $pdo->prepare('SELECT color_id FROM tbl_color WHERE LOWER(color_name) = LOWER(?) LIMIT 1');
            $insert = $pdo->prepare('INSERT IGNORE INTO tbl_product_color (color_id, p_id) VALUES (?, ?)');
            foreach ($colors as $color) {
                $label = trim((string)$color);
                if ($label === '') continue;
                $find->execute([$label]);
                $colorId = (int)$find->fetchColumn();
                if ($colorId > 0) $insert->execute([$colorId, $productId]);
            }
        }
    } catch (Throwable $e) {
        error_log('pp_sync_product_variants: ' . $e->getMessage());
    }
}

try {
    pp_ensure_product_wholesale_columns($pdo);
    // --- 1) Récupérer le type_boutique de la boutique --------------------
    $stmt = $pdo->prepare("SELECT id, nom_boutique, type_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
    $stmt->execute([$boutique_id]);
    $boutique = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$boutique) {
        echo json_encode(['success' => false, 'error' => 'boutique_not_found']);
        exit;
    }
    // tbl_boutiques.type_boutique est un VARCHAR mais contient l'id (chaîne).
    $type_boutique_id = (int)$boutique['type_boutique'];
    if (!$type_boutique_id) {
        echo json_encode(['success' => false, 'error' => 'boutique_has_no_type']);
        exit;
    }

    // --- 2) Vérifier que la catégorie existe ET est une feuille -----------
    $stmt = $pdo->prepare("SELECT id, parent_id, nom, niveau, is_leaf, actif FROM categories WHERE id = ? LIMIT 1");
    $stmt->execute([$category_id]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cat) {
        echo json_encode(['success' => false, 'error' => 'category_not_found']);
        exit;
    }
    if ((int)$cat['actif'] !== 1) {
        echo json_encode(['success' => false, 'error' => 'category_inactive']);
        exit;
    }
    if ((int)$cat['is_leaf'] !== 1) {
        echo json_encode(['success' => false, 'error' => 'leaf_required',
                          'message' => 'Choisissez une catégorie finale (sous-catégorie terminale).']);
        exit;
    }

    // --- 3) Vérifier que la catégorie descend bien d'une racine autorisée
    //        pour ce type_boutique (anti-triche côté serveur).
    $check = $pdo->prepare("
        WITH RECURSIVE chain AS (
            SELECT id, parent_id FROM categories WHERE id = :cid
            UNION ALL
            SELECT c.id, c.parent_id
            FROM categories c
            INNER JOIN chain ch ON c.id = ch.parent_id
        )
        SELECT 1
        FROM chain ch
        INNER JOIN type_boutique_categories tbc ON tbc.category_id = ch.id
        WHERE tbc.type_boutique_id = :tid
        LIMIT 1
    ");
    $check->execute([':cid' => $category_id, ':tid' => $type_boutique_id]);
    if (!$check->fetchColumn()) {
        echo json_encode(['success' => false, 'error' => 'category_not_authorized',
                          'message' => "Cette catégorie n'est pas autorisée pour le type de votre boutique."]);
        exit;
    }

    // --- 4) Résoudre la chaîne d'ancêtres (root → middle → leaf) ----------
    $chain = [];
    $cur = $cat;
    while ($cur) {
        array_unshift($chain, $cur);
        if (!$cur['parent_id']) break;
        $q = $pdo->prepare("SELECT id, parent_id, nom, niveau, is_leaf FROM categories WHERE id = ? LIMIT 1");
        $q->execute([(int)$cur['parent_id']]);
        $cur = $q->fetch(PDO::FETCH_ASSOC);
    }
    $rootCat   = $chain[0] ?? null;                 // ecat
    $middleCat = $chain[1] ?? null;                 // tcat
    $leafCat   = end($chain) ?: null;               // mcat (la plus spécifique)

    $ecat_id = $rootCat   ? (int)$rootCat['id']   : 0;
    $tcat_id = $middleCat ? (int)$middleCat['id'] : 0;
    $mcat_id = $leafCat   ? (int)$leafCat['id']   : 0;

    // --- 5) Calcul promo --------------------------------------------------
    $pct_promo = 0;
    if ($p_price_old > 0 && $p_price > 0 && $p_price < $p_price_old) {
        $pct_promo = (int)round((($p_price_old - $p_price) / $p_price_old) * 100);
    }
    // Si une promo explicite est demandée, on l'utilise (prend le max entre calcul et saisie).
    $promo_flag = $offer_active ? 1 : ($pct_promo > 0 ? 1 : 0);
    if ($offer_pct_in > 0 && $offer_pct_in > $pct_promo) $pct_promo = min(99, $offer_pct_in);
    $start_sql = $offer_start !== '' ? $offer_start : null;
    $end_sql   = $offer_end   !== '' ? $offer_end   : null;

    // --- 6) Sérialisation médias / variantes ------------------------------
    // gallery + sizes/colors stockés dans p_short_description et p_condition
    // (champs longtext libres en attendant tables dédiées).
    $sizesStr  = implode('|', array_map('trim', $sizes));
    $colorsStr = implode('|', array_map('trim', $colors));
    $galleryStr = implode('|', array_map('strval', $gallery));
    $shortDesc  = $p_short_desc !== '' ? $p_short_desc : mb_substr($p_description, 0, 250);
    $conditionJson = json_encode([
        'sizes'   => $sizes,
        'colors'  => $colors,
        'gallery' => $gallery,
        'thumb'   => $thumb_url,
        'ai_studio' => $ai_studio,
        'quality_score' => $quality_score,
        'currency' => $product_currency,
        'wholesale' => [
            'enabled' => (bool)$wholesale_active,
            'min_qty' => $wholesale_min_qty,
            'price' => $wholesale_price,
            'discount' => $wholesale_discount,
        ],
    ], JSON_UNESCAPED_UNICODE);

    // --- 7) Insertion / mise à jour du produit ---------------------------
    if ($edit_id > 0) {
        // Vérifier que le produit appartient bien à cette boutique
        $own = $pdo->prepare("SELECT p_id, p_featured_photo, p_video FROM tbl_product WHERE p_id = ? AND nom_boutique = ? LIMIT 1");
        $own->execute([$edit_id, $boutique['nom_boutique']]);
        $existing = $own->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(['success'=>false, 'error'=>'product_not_owned']);
            exit;
        }
        // Si aucune nouvelle image/video fournie on conserve l'ancienne
        $newPhoto = $image_url !== '' ? $image_url : $existing['p_featured_photo'];
        $newVideo = $video_url !== '' ? $video_url : $existing['p_video'];

        $upd = $pdo->prepare("
            UPDATE tbl_product SET
                p_name = :name,
                sku = :sku,
                p_old_price = :old_price,
                p_current_price = :cur_price,
                product_currency = :product_currency,
                p_qty = :qty,
                p_featured_photo = :photo,
                p_video = :video,
                p_description = :descr,
                p_short_description = :short,
                p_feature = :feature,
                p_condition = :cond,
                p_return_policy = :return,
                ecat_id = :ecat,
                tcat_id = :tcat,
                mcat_id = :mcat,
                offre_speciale = :promo_flag,
                pourcentage_promo = :promo_pct,
                offre_gros = :wholesale_flag,
                quantite_min_gros = :wholesale_min_qty,
                prix_gros = :wholesale_price,
                pourcentage_gros = :wholesale_discount,
                start_date = :start_d,
                end_date = :end_d
            WHERE p_id = :pid
        ");
        $upd->execute([
            ':name'       => $p_name,
            ':sku'        => $p_sku,
            ':old_price'  => (string)$p_price_old,
            ':cur_price'  => (string)$p_price,
            ':product_currency' => $product_currency,
            ':qty'        => $p_qty,
            ':photo'      => $newPhoto,
            ':video'      => $newVideo,
            ':descr'      => $p_description,
            ':short'      => $shortDesc,
            ':feature'    => $p_features,
            ':cond'       => $conditionJson,
            ':return'     => $p_return,
            ':ecat'       => $ecat_id,
            ':tcat'       => $tcat_id,
            ':mcat'       => $mcat_id,
            ':promo_flag' => $promo_flag,
            ':promo_pct'  => $pct_promo,
            ':wholesale_flag' => $wholesale_active,
            ':wholesale_min_qty' => $wholesale_min_qty,
            ':wholesale_price' => (string)$wholesale_price,
            ':wholesale_discount' => $wholesale_discount,
            ':start_d'    => $start_sql,
            ':end_d'      => $end_sql,
            ':pid'        => $edit_id,
        ]);

        pp_sync_product_photos($pdo, (int)$edit_id, (string)$boutique['nom_boutique'], $gallery, $thumb_url);
        pp_sync_product_variants($pdo, (int)$edit_id, $sizes, $colors);
        pp_sync_affiliate_product($pdo, (int)$boutique_id, (int)$edit_id, $affiliate_active, $affiliate_commission_type, $affiliate_commission, $ambassador_commission, $allow_affiliate_coupons, $allow_ambassador_coupons);
        nouru_ai_after_publish($pdo, (int)$edit_id, (int)$boutique_id, 'update');

        echo json_encode([
            'success'      => true,
            'product_id'   => $edit_id,
            'category_id'  => $category_id,
            'category_nom' => $cat['nom'],
            'mode'         => 'update',
            'pourcentage_promo' => $pct_promo,
            'ai_indexing'  => 'queued',
        ]);
        exit;
    }

    $insert = $pdo->prepare("
        INSERT INTO tbl_product
            (nom_boutique, p_name, sku,
             p_old_price, p_current_price, p_qty,
             product_currency,
             p_featured_photo, p_video,
             p_description, p_short_description, p_feature,
             p_condition, p_return_policy,
             p_total_view, p_is_featured, p_is_active,
             ecat_id, tcat_id, mcat_id,
             actif, offre_speciale, pourcentage_promo, p_is_new,
             offre_gros, quantite_min_gros, prix_gros, pourcentage_gros,
             start_date, end_date,
             date_publication)
        VALUES
            (:nom_b, :name, :sku,
             :old_price, :cur_price, :qty,
             :product_currency,
             :photo, :video,
             :descr, :short, :feature,
             :cond, :return,
             0, 0, 1,
             :ecat, :tcat, :mcat,
             1, :promo_flag, :promo_pct, 1,
             :wholesale_flag, :wholesale_min_qty, :wholesale_price, :wholesale_discount,
             :start_d, :end_d,
             NOW())
    ");
    $insert->execute([
        ':nom_b'      => $boutique['nom_boutique'],
        ':name'       => $p_name,
        ':sku'        => $p_sku,
        ':old_price'  => (string)$p_price_old,
        ':cur_price'  => (string)$p_price,
        ':product_currency' => $product_currency,
        ':qty'        => $p_qty,
        ':photo'      => $image_url,
        ':video'      => $video_url,
        ':descr'      => $p_description,
        ':short'      => $shortDesc,
        ':feature'    => $p_features,
        ':cond'       => $conditionJson,
        ':return'     => $p_return,
        ':ecat'       => $ecat_id,
        ':tcat'       => $tcat_id,
        ':mcat'       => $mcat_id,
        ':promo_flag' => $promo_flag,
        ':promo_pct'  => $pct_promo,
        ':wholesale_flag' => $wholesale_active,
        ':wholesale_min_qty' => $wholesale_min_qty,
        ':wholesale_price' => (string)$wholesale_price,
        ':wholesale_discount' => $wholesale_discount,
        ':start_d'    => $start_sql,
        ':end_d'      => $end_sql,
    ]);

    $product_id = (int)$pdo->lastInsertId();

    pp_sync_product_photos($pdo, $product_id, (string)$boutique['nom_boutique'], $gallery, $thumb_url);
    pp_sync_product_variants($pdo, $product_id, $sizes, $colors);
    pp_sync_affiliate_product($pdo, (int)$boutique_id, $product_id, $affiliate_active, $affiliate_commission_type, $affiliate_commission, $ambassador_commission, $allow_affiliate_coupons, $allow_ambassador_coupons);
    nouru_ai_after_publish($pdo, $product_id, (int)$boutique_id, 'insert');

    echo json_encode([
        'success'      => true,
        'product_id'   => $product_id,
        'category_id'  => $category_id,
        'category_nom' => $cat['nom'],
        'ecat_id'      => $ecat_id,
        'tcat_id'      => $tcat_id,
        'mcat_id'      => $mcat_id,
        'sku'          => $p_sku,
        'pourcentage_promo' => $pct_promo,
        'mode'         => 'insert',
        'ai_indexing'  => 'queued',
    ]);
} catch (Exception $e) {
    error_log('publish_product error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error', 'detail' => $e->getMessage()]);
}
