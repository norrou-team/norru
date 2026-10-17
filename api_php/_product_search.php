<?php
/**
 * NOURU — Index de recherche produits.
 *
 * Source de vérité : tbl_product et ses tables liées. L'index (nouru_product_search_index) ne sert qu'à CHERCHER vite :
 * texte normalisé + FULLTEXT + instantané de filtres. Le prix, le stock et la visibilité renvoyés au client sont
 * toujours relus dans les tables principales au moment de répondre.
 *
 * Mise à jour : des déclencheurs MySQL sur tbl_product placent un job 'search_index' dans tbl_ai_jobs (file existante,
 * dédoublonnée). Les jobs sont traités ici (nouru_search_run_jobs), au fil des requêtes ou par le script
 * scripts/search-index-worker.php. Un échec est réessayé avec attente croissante, puis marqué « failed » avec son message.
 */

if (defined('NOURU_PRODUCT_SEARCH')) return;
define('NOURU_PRODUCT_SEARCH', true);

const NOURU_SEARCH_INDEX_VERSION = 3; // v3 : titre d'affichage, ville de la boutique, photo, date de publication
const NOURU_SEARCH_JOB = 'search_index';
const NOURU_SEARCH_STOPWORDS = ['le','la','les','de','des','du','un','une','pour','a','au','aux','et','en','sur','avec','sans','d','l','que','qui','je','cherche','veux','voudrais','besoin','moi','pas','trop','tres','bon','bonne','marche','cher','chere','economique','petit'];
/** « pas cher », « bon marché »… : l'intention prix est signalée au classement, pas cherchée comme un mot. */
const NOURU_SEARCH_CHEAP_RE = '/\b(pas (trop )?chere?s?|bon marche|moins chere?s?|economiques?|petits? prix|abordables?)\b/';
const NOURU_SEARCH_PRICE_WORDS = ['moins','max','maximum','budget','prix','usd','dollar','dollars','fc','cdf','euro','euros','eur'];

// ── Normalisation ───────────────────────────────────────────────────────────────────────────────────────
/**
 * Minuscules sans accents, mots séparés par une espace. Ne dépend NI de l'extension intl NI de iconv : sous Windows,
 * iconv('ASCII//TRANSLIT') donne « t'el'ephone » et l'ancienne normalisation enregistrait « t l phone ».
 */
function nouru_search_fold(string $text): string {
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!mb_check_encoding($text, 'UTF-8')) $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    $text = mb_strtolower($text, 'UTF-8');
    $text = strtr($text, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', '’' => ' ', "'" => ' ',
    ]);
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9]+/', ' ', $text) ?? '') ?? '');
}

function nouru_search_normalize(string $text): string {
    $text = nouru_search_fold($text);
    // Unités écrites de mille façons : « 256 Go », « 256go », « 256 GB » deviennent toutes « 256gb ».
    $text = preg_replace(
        ['/\b(\d+)\s?(?:go|gb|giga|gigas|gigaoctets?)\b/', '/\b(\d+)\s?(?:to|tb|tera)\b/', '/\b(\d+)\s?(?:mo|mb)\b/', '/\b(\d+)\s?mah\b/', '/\b(\d+)\s?(?:pouces?|inch|inches)\b/'],
        ['$1gb', '$1tb', '$1mb', '$1mah', '$1pouces'],
        $text
    ) ?? $text;
    return trim(preg_replace('/\s+/', ' ', $text) ?? '');
}

function nouru_search_rates(): array { return ['USD' => 1.0, 'EUR' => 0.92, 'CDF' => 2850.0]; }

function nouru_search_to_usd(float $amount, string $currency): float {
    $rates = nouru_search_rates();
    $currency = strtoupper($currency);
    return round($amount / ($rates[$currency] ?? $rates['CDF']), 2);
}

function nouru_search_money($value): float {
    $raw = preg_replace('/[^\d.,]/', '', (string)$value) ?? '';
    $raw = str_replace(',', '.', $raw);
    return is_numeric($raw) ? (float)$raw : 0.0;
}

/**
 * Existence d'une table / colonne. Requête directe « LIMIT 0 » : SHOW TABLES et information_schema coûtent
 * 10 à 50 ms chacun sur MariaDB (mesuré), soit l'essentiel du temps d'une autocomplétion.
 * Mémorisé par connexion (les tests utilisent une base séparée).
 */
function nouru_search_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    $key = spl_object_id($pdo) . ':' . $table;
    if (array_key_exists($key, $cache)) return $cache[$key];
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) return $cache[$key] = false;
    try {
        $pdo->query("SELECT 1 FROM `$table` LIMIT 0");
        return $cache[$key] = true;
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

/** L'index et la file sont-ils disponibles (migration appliquée) ? */
/**
 * Invalidation des caches de l'autocomplétion : « index » quand le catalogue indexé change, « queries » quand une
 * recherche est journalisée. Les caches plus anciens que le dernier horodatage sont recalculés immédiatement.
 */
function nouru_search_touch_stamp(string $what): void {
    $dir = __DIR__ . '/cache';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @touch($dir . '/stamp_' . preg_replace('/[^a-z]/', '', $what));
}

function nouru_search_stamp_time(string $what): int {
    $file = __DIR__ . '/cache/stamp_' . preg_replace('/[^a-z]/', '', $what);
    clearstatcache(true, $file);
    return is_file($file) ? (int)filemtime($file) : 0;
}

/**
 * Chemin local d'une photo de produit (mêmes règles que l'affichage : shr_media_url / product_media_url).
 * null : photo hébergée ailleurs (impossible à vérifier ici) ; '' : aucune photo renseignée.
 */
function nouru_search_media_candidates(string $value, string $shop): ?array {
    $value = trim($value);
    if ($value === '') return [];
    $root = dirname(__DIR__, 3); // …/KIMRAH
    foreach (['http://', 'https://'] as $scheme) {
        $pos = stripos($value, $scheme);
        if ($pos !== false) { $value = substr($value, $pos); break; }
    }
    if (preg_match('#^https?://#i', $value)) {
        $path = rawurldecode((string)(parse_url($value, PHP_URL_PATH) ?: ''));
        $marker = '/' . basename($root) . '/';
        $at = stripos($path, $marker);
        if ($at === false) return null;
        $relative = ltrim(substr($path, $at + strlen($marker)), '/');
        $proxy = 'nouru_/app/api_php/upload_media.php/uploads/';
        if (strpos($relative, $proxy) === 0) $relative = 'uploads/' . substr($relative, strlen($proxy));
        return [$root . '/' . $relative, $root . '/' . str_replace(' 40', ' @', $relative), $root . '/' . str_replace(' 40', '@', $relative)];
    }
    $value = ltrim(str_replace(['..\\', '../', '\\'], ['', '', '/'], $value), '/');
    if (preg_match('#^(nouru_/app/|boutique/|assets/|uploads/)#', $value)) return [$root . '/' . $value];
    return [
        $root . '/boutique/admin_fin/assets/uploads/' . $value,
        $root . '/boutique/admin_fin/assets/uploads/product_photos/' . $shop . '/' . $value,
        $root . '/nouru_/app/src/uploads/product_photos/' . $shop . '/' . $value,
        $root . '/assets/uploads/' . $value,
        $root . '/uploads/' . $value,
    ];
}

/** Qualité d'une fiche (0–100) et problèmes détectés, sans jamais modifier les données du vendeur. */
function nouru_search_quality(array $p, float $priceUsd, string $plainDescription): array {
    $flags = [];
    $score = 0;
    $paths = nouru_search_media_candidates((string)($p['p_featured_photo'] ?? ''), (string)($p['nom_boutique'] ?? ''));
    if ($paths === []) $flags[] = 'photo_absente';
    elseif ($paths === null) $score += 40; // photo externe : supposée présente
    else {
        $found = false;
        foreach ($paths as $file) if (is_file($file) && filesize($file) > 0) { $found = true; break; }
        if ($found) $score += 40; else $flags[] = 'photo_introuvable';
    }
    // Prix plausible : au moins 0,50 USD (un « 11 CDF » ou « 0 » est une saisie de test ou une erreur).
    if ($priceUsd >= 0.5) $score += 25; else $flags[] = 'prix_suspect';
    $name = nouru_search_fold((string)($p['p_name'] ?? ''));
    $junk = ['nouveau', 'quick overview', 'l category name', 'product nagory name', 'extensive documentation', 'test', 'produit', 'hgh', 'ghgu', 'hdjbd'];
    $descriptive = preg_match('/[a-z]{4,}/', $name) && !in_array($name, $junk, true) && !preg_match('/^([a-z])\1+$/', $name);
    if ($descriptive) $score += 20; else $flags[] = 'nom_non_descriptif';
    if (mb_strlen(trim($plainDescription)) >= 20) $score += 15; else $flags[] = 'sans_description';
    if ((int)($p['ecat_id'] ?? 0) <= 0 && (int)($p['mcat_id'] ?? 0) <= 0) $flags[] = 'sans_categorie';
    return [$score, implode(',', $flags)];
}

function nouru_search_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = spl_object_id($pdo) . ':' . $table . '.' . $column;
    if (!isset($cache[$key])) {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table . $column)) return $cache[$key] = false;
        try {
            $pdo->query("SELECT `$column` FROM `$table` LIMIT 0");
            $cache[$key] = true;
        } catch (Throwable $e) { $cache[$key] = false; }
    }
    return $cache[$key];
}

function nouru_search_ready(PDO $pdo): bool {
    static $ready = null;
    if ($ready === null) {
        $ready = nouru_search_table_exists($pdo, 'nouru_product_search_index') && nouru_search_table_exists($pdo, 'tbl_ai_jobs');
        if ($ready) {
            $ready = nouru_search_column_exists($pdo, 'tbl_ai_jobs', 'dedupe_key');
        }
    }
    return $ready;
}

// ── Attributs : alias → code canonique (marque/brand, couleur/color…) ──────────────────────────────────────────
function nouru_search_attr_aliases(PDO $pdo): array {
    static $map = null;
    if ($map !== null) return $map;
    $map = [];
    try {
        if (nouru_search_table_exists($pdo, 'nouru_attribute_definitions')) {
            foreach ($pdo->query("SELECT code, aliases FROM nouru_attribute_definitions WHERE active = 1")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $map[nouru_search_normalize($row['code'])] = $row['code'];
                foreach (explode(',', (string)$row['aliases']) as $alias) {
                    $alias = nouru_search_normalize($alias);
                    if ($alias !== '') $map[$alias] = $row['code'];
                }
            }
        }
    } catch (Throwable $e) { /* alias facultatifs */ }
    return $map;
}

// ── Construction du document indexable ──────────────────────────────────────────────────────────────────────────
function nouru_search_build_document(PDO $pdo, int $productId): ?array {
    $st = $pdo->prepare("SELECT p.*, t.tcat_name, m.mcat_name, e.ecat_name
        FROM tbl_product p
        LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
        LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
        LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
        WHERE p.p_id = ? LIMIT 1");
    $st->execute([$productId]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) return null;

    $shop = ['id' => null, 'actif' => null, 'city' => ''];
    // Ville : celle de la boutique, sinon celle du propriétaire (colonnes / table facultatives selon l'installation).
    $ownerCity = nouru_search_table_exists($pdo, 'tbl_customer') ? "NULLIF(TRIM(c.cust_city), '')" : 'NULL';
    $ownerJoin = $ownerCity !== 'NULL' ? 'LEFT JOIN tbl_customer c ON c.cust_id = b.id_proprietaire' : '';
    $shopCity = nouru_search_column_exists($pdo, 'tbl_boutiques', 'ville') ? "NULLIF(TRIM(b.ville), '')" : 'NULL';
    $sh = $pdo->prepare("SELECT b.id, b.actif, COALESCE($shopCity, $ownerCity, '') AS city
        FROM tbl_boutiques b $ownerJoin WHERE b.nom_boutique = ? LIMIT 1");
    $sh->execute([(string)$p['nom_boutique']]);
    if ($row = $sh->fetch(PDO::FETCH_ASSOC)) $shop = ['id' => (int)$row['id'], 'actif' => (int)$row['actif'], 'city' => trim((string)$row['city'])];

    // Attributs existants (tbl_product_attributes) ramenés à des codes canoniques.
    $aliases = nouru_search_attr_aliases($pdo);
    $attrs = [];
    $attrPairs = [];
    $as = $pdo->prepare('SELECT attr_name, attr_value FROM tbl_product_attributes WHERE p_id = ? ORDER BY id LIMIT 80');
    $as->execute([$productId]);
    foreach ($as->fetchAll(PDO::FETCH_ASSOC) as $a) {
        $name = nouru_search_normalize((string)$a['attr_name']);
        $value = trim((string)$a['attr_value']);
        if ($name === '' || $value === '') continue;
        $code = $aliases[$name] ?? $name;
        $attrs[$code][] = $value;
        $attrPairs[] = $name . ' ' . $value;
    }

    $sizes = [];
    $colors = [];
    try {
        $q = $pdo->prepare('SELECT s.size_name FROM tbl_product_size ps INNER JOIN tbl_size s ON s.size_id = ps.size_id WHERE ps.p_id = ?');
        $q->execute([$productId]);
        $sizes = array_values(array_unique(array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN))));
        $q = $pdo->prepare('SELECT c.color_name FROM tbl_product_color pc INNER JOIN tbl_color c ON c.color_id = pc.color_id WHERE pc.p_id = ?');
        $q->execute([$productId]);
        $colors = array_values(array_unique(array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN))));
    } catch (Throwable $e) { /* tables de variantes absentes */ }

    $ai = [];
    if (nouru_search_table_exists($pdo, 'tbl_product_ai_metadata')) {
        $q = $pdo->prepare('SELECT product_type, style, gender_target, auto_tags, brand_detected FROM tbl_product_ai_metadata WHERE product_id = ? LIMIT 1');
        $q->execute([$productId]);
        $ai = $q->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    $brand = trim((string)(($attrs['brand'][0] ?? '') ?: ($ai['brand_detected'] ?? '')));
    $title = trim((string)$p['p_name']);
    $short = trim(strip_tags((string)$p['p_short_description']));
    $desc = trim(strip_tags((string)$p['p_description']));
    $features = trim(strip_tags((string)$p['p_feature']));
    $categoryPath = trim(implode(' > ', array_filter([(string)($p['tcat_name'] ?? ''), (string)($p['mcat_name'] ?? ''), (string)($p['ecat_name'] ?? '')])));

    // État : attribut explicite, sinon indices dans le titre / la description courte, sinon inconnu.
    $condition = 'unknown';
    $conditionRaw = nouru_search_normalize((string)($attrs['condition'][0] ?? ''));
    $probe = nouru_search_normalize($conditionRaw . ' ' . $title . ' ' . $short);
    if (preg_match('/\b(reconditionne|refurbished|renewed)\b/', $probe)) $condition = 'refurbished';
    elseif (preg_match('/\b(occasion|seconde main|used)\b/', $probe)) $condition = 'used';
    elseif (preg_match('/\b(neuf|nouveau|new|sealed)\b/', $probe)) $condition = 'new';

    $keywords = array_filter(array_merge(
        [$brand, (string)($ai['product_type'] ?? ''), (string)($ai['style'] ?? ''), (string)($ai['gender_target'] ?? '')],
        $sizes, $colors,
        array_map('strval', array_merge(...array_values($attrs ?: [[]]))),
        array_filter(array_map('trim', explode(',', (string)($ai['auto_tags'] ?? ''))))
    ), static fn($v) => $v !== '' && $v !== 'inconnu');

    $text = nouru_search_normalize(implode(' ', array_filter([
        $title, $categoryPath, $brand, $short, mb_substr($desc, 0, 6000), $features, implode(' ', $attrPairs), (string)$p['nom_boutique'], $shop['city'],
    ])));
    if (trim((string)($p['sku'] ?? '')) !== '') $keywords[] = (string)$p['sku'];
    $keywordText = nouru_search_normalize(implode(' ', array_unique($keywords)));

    $currency = strtoupper(trim((string)$p['product_currency']));
    if (!isset(nouru_search_rates()[$currency])) $currency = 'CDF';
    $price = nouru_search_money($p['p_current_price']);
    // Boutique en attente de validation (actif = 0) : produit non public tant qu'elle n'est pas validée.
    $public = (((int)$p['p_is_active'] === 1 || (int)$p['actif'] === 1) && $shop['actif'] !== 0) ? 1 : 0;
    $quality = nouru_search_quality($p, nouru_search_to_usd($price, $currency), trim($short . ' ' . $desc));

    return [
        'product_id' => $productId,
        'boutique_id' => $shop['id'],
        'boutique_name' => (string)$p['nom_boutique'],
        'tcat_id' => (int)$p['tcat_id'], 'mcat_id' => (int)$p['mcat_id'], 'ecat_id' => (int)$p['ecat_id'],
        'category_path' => mb_substr($categoryPath, 0, 500),
        'brand' => mb_substr($brand, 0, 100),
        'condition_state' => $condition,
        'title' => mb_substr(nouru_search_normalize($title), 0, 255),
        'display_title' => mb_substr(preg_replace('/\s+/u', ' ', $title) ?? $title, 0, 255),
        'city' => mb_substr(mb_convert_case(nouru_search_fold($shop['city']), MB_CASE_TITLE, 'UTF-8'), 0, 120),
        'has_image' => strpos($quality[1], 'photo_') === false ? 1 : 0, // fichier réellement présent
        'quality_score' => $quality[0],
        'quality_flags' => mb_substr($quality[1], 0, 160),
        'published_at' => !empty($p['date_publication']) && strpos((string)$p['date_publication'], '0000') !== 0 ? (string)$p['date_publication'] : null,
        'search_text' => $text,
        'keywords' => $keywordText,
        'language' => 'fr',
        'price_value' => $price,
        'currency' => $currency,
        'price_usd' => nouru_search_to_usd($price, $currency),
        'in_stock' => (int)$p['p_qty'] > 0 ? 1 : 0,
        'is_public' => $public,
        'boutique_active' => $shop['actif'],
        // Empreinte des données BRUTES (indépendante des règles de normalisation) : sert à savoir si l'IA doit recalculer.
        'content_hash' => sha1(json_encode([$title, $short, $desc, $features, $attrPairs, $sizes, $colors, $p['tcat_id'], $p['mcat_id'], $p['ecat_id'], $brand, $p['sku'] ?? '', $p['p_featured_photo']], JSON_UNESCAPED_UNICODE)),
    ];
}

// ── Indexation d'un produit ──────────────────────────────────────────────────────────────────────────────────────
/** Indexe (ou retire) un produit. Idempotent : rejouer ne crée aucun doublon. */
function nouru_search_index_product(PDO $pdo, int $productId, bool $enqueueAi = true): array {
    $doc = nouru_search_build_document($pdo, $productId);
    if ($doc === null) {
        // Produit supprimé : on retire l'index et les données dérivées (rebuildables), jamais les données du produit.
        $pdo->prepare('DELETE FROM nouru_product_search_index WHERE product_id = ?')->execute([$productId]);
        foreach ([['tbl_product_embeddings', 'product_id'], ['tbl_product_vectors', 'p_id'], ['tbl_product_ai_metadata', 'product_id']] as [$table, $col]) {
            if (nouru_search_table_exists($pdo, $table)) {
                try { $pdo->prepare("DELETE FROM `$table` WHERE `$col` = ?")->execute([$productId]); } catch (Throwable $e) { /* nettoyage facultatif */ }
            }
        }
        nouru_search_touch_stamp('index');
        return ['action' => 'removed', 'content_changed' => false];
    }
    $prev = $pdo->prepare('SELECT content_hash, index_version FROM nouru_product_search_index WHERE product_id = ?');
    $prev->execute([$productId]);
    $old = $prev->fetch(PDO::FETCH_ASSOC);
    $changed = !$old || $old['content_hash'] !== $doc['content_hash'];

    $cols = ['product_id','boutique_id','boutique_name','tcat_id','mcat_id','ecat_id','category_path','brand','condition_state','title','search_text','keywords','language','price_value','currency','price_usd','in_stock','is_public','boutique_active','content_hash'];
    // Colonnes v3 (migration 2026_10_13_search_index_v3.sql) : ajoutées seulement si elles existent.
    foreach (['display_title', 'city', 'has_image', 'published_at', 'quality_score', 'quality_flags'] as $v3) {
        if (nouru_search_column_exists($pdo, 'nouru_product_search_index', $v3)) $cols[] = $v3;
    }
    // published_at : première date connue (date_publication de tbl_product est mise à jour à chaque modification).
    $set = implode(',', array_map(static fn($c) => $c === 'published_at' ? 'published_at = COALESCE(published_at, VALUES(published_at))' : "$c = VALUES($c)", array_slice($cols, 1)));
    $sql = 'INSERT INTO nouru_product_search_index (' . implode(',', $cols) . ', index_version, status, attempts, error_message, indexed_at) VALUES ('
        . implode(',', array_fill(0, count($cols), '?')) . ", ?, 'indexed', 0, NULL, NOW()) ON DUPLICATE KEY UPDATE $set, index_version = VALUES(index_version), status = 'indexed', attempts = 0, error_message = NULL, indexed_at = NOW()";
    $values = array_map(static fn($c) => $doc[$c], $cols);
    $values[] = NOURU_SEARCH_INDEX_VERSION;
    $pdo->prepare($sql)->execute($values);

    // Le texte ou la photo ont changé : les représentations IA (embeddings) doivent être recalculées.
    // Première indexation d'un produit déjà vectorisé : rien à refaire. Sinon (nouveau produit ou texte modifié) : job IA.
    if ($changed && $enqueueAi && $doc['is_public'] === 1) {
        $needsAi = (bool)$old;
        if (!$needsAi) {
            $needsAi = true;
            if (nouru_search_table_exists($pdo, 'tbl_product_embeddings')) {
                $has = $pdo->prepare("SELECT COUNT(*) FROM tbl_product_embeddings WHERE product_id = ? AND status = 'ready'");
                $has->execute([$productId]);
                $needsAi = (int)$has->fetchColumn() === 0;
            }
        }
        if ($needsAi) nouru_search_enqueue($pdo, $productId, 'content_changed', 'product_index');
    }
    nouru_search_touch_stamp('index');
    return ['action' => 'indexed', 'content_changed' => $changed];
}

// ── File de tâches (tbl_ai_jobs) ──────────────────────────────────────────────────────────────────────────────────
function nouru_search_enqueue(PDO $pdo, int $productId, string $event = 'updated', string $jobType = NOURU_SEARCH_JOB): int {
    if ($productId <= 0 || !nouru_search_ready($pdo)) return 0;
    try {
        $pdo->prepare('INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES (?,?,?) ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL')
            ->execute([$jobType, $productId, json_encode(['event' => $event, 'ts' => date('c')], JSON_UNESCAPED_UNICODE)]);
        $id = $pdo->prepare("SELECT id FROM tbl_ai_jobs WHERE dedupe_key = ? LIMIT 1");
        $id->execute([$jobType . ':' . $productId]);
        return (int)$id->fetchColumn();
    } catch (Throwable $e) {
        error_log('[nouru_search_enqueue] ' . $e->getMessage());
        return 0;
    }
}

/** Jobs « processing » abandonnés depuis plus de 15 minutes (tous types) : remis en file (ou en échec définitif). */
function nouru_search_reap(PDO $pdo): int {
    try {
        $st = $pdo->prepare("UPDATE tbl_ai_jobs SET status = IF(attempts >= max_attempts, 'failed', 'retry'), last_error = 'worker_timeout', run_after = NULL
            WHERE status = 'processing' AND started_at < (NOW() - INTERVAL 15 MINUTE)");
        // Tous les types (y compris les jobs IA du worker Python, qui n'a pas de reprise propre).
        $st->execute();
        return $st->rowCount();
    } catch (Throwable $e) {
        return 0;
    }
}

function nouru_search_claim(PDO $pdo, string $workerId): ?array {
    $pdo->beginTransaction();
    try {
        $job = $pdo->query("SELECT id, product_id, attempts, max_attempts FROM tbl_ai_jobs
            WHERE job_type = '" . NOURU_SEARCH_JOB . "' AND status IN ('queued','retry') AND (run_after IS NULL OR run_after <= NOW())
            ORDER BY id ASC LIMIT 1 FOR UPDATE")->fetch(PDO::FETCH_ASSOC);
        if (!$job) { $pdo->commit(); return null; }
        $pdo->prepare("UPDATE tbl_ai_jobs SET status = 'processing', worker_id = ?, started_at = NOW(), attempts = attempts + 1 WHERE id = ?")->execute([$workerId, $job['id']]);
        $pdo->commit();
        $job['attempts'] = (int)$job['attempts'] + 1;
        return $job;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Traite des jobs d'indexation. Sûr à appeler depuis une requête (budget de temps) ou depuis un worker. */
function nouru_search_run_jobs(PDO $pdo, int $limit = 10, float $budgetSeconds = 2.0): array {
    $stats = ['done' => 0, 'retry' => 0, 'failed' => 0, 'requeued' => 0];
    if (!nouru_search_ready($pdo)) return $stats;
    nouru_search_reap($pdo);
    $workerId = 'php-' . getmypid();
    $t0 = microtime(true);
    for ($i = 0; $i < $limit && (microtime(true) - $t0) < $budgetSeconds; $i++) {
        try { $job = nouru_search_claim($pdo, $workerId); } catch (Throwable $e) { error_log('[nouru_search_claim] ' . $e->getMessage()); break; }
        if (!$job) break;
        try {
            nouru_search_index_product($pdo, (int)$job['product_id']);
            // Si le produit a encore changé pendant le traitement, la tâche repart en file au lieu d'être close.
            $pdo->prepare("UPDATE tbl_ai_jobs SET status = IF(updated_at > started_at, 'queued', 'done'), finished_at = NOW(), last_error = NULL WHERE id = ?")->execute([$job['id']]);
            $stats['done']++;
        } catch (Throwable $e) {
            $final = (int)$job['attempts'] >= (int)$job['max_attempts'];
            $msg = mb_substr($e->getMessage(), 0, 480);
            $pdo->prepare("UPDATE tbl_ai_jobs SET status = ?, last_error = ?, finished_at = NOW(), run_after = " . ($final ? 'NULL' : 'DATE_ADD(NOW(), INTERVAL ? SECOND)') . ' WHERE id = ?')
                ->execute($final ? [$final ? 'failed' : 'retry', $msg, $job['id']] : ['retry', $msg, 30 * (2 ** ((int)$job['attempts'] - 1)), $job['id']]);
            try {
                $pdo->prepare("INSERT INTO nouru_product_search_index (product_id, search_text, status, attempts, error_message) VALUES (?, '', 'failed', ?, ?)
                    ON DUPLICATE KEY UPDATE status = IF(content_hash <> '', 'stale', 'failed'), attempts = VALUES(attempts), error_message = VALUES(error_message)")
                    ->execute([$job['product_id'], $job['attempts'], $msg]);
            } catch (Throwable $e2) { /* le message reste dans tbl_ai_jobs.last_error */ }
            $stats[$final ? 'failed' : 'retry']++;
            error_log('[nouru_search] job ' . $job['id'] . ' produit ' . $job['product_id'] . ' : ' . $msg);
        }
    }
    return $stats;
}

// ── Recherche ───────────────────────────────────────────────────────────────────────────────────────────────────
function nouru_search_tokens(string $query): array {
    $words = explode(' ', nouru_search_normalize($query));
    $hasPriceWord = (bool)array_intersect($words, NOURU_SEARCH_PRICE_WORDS);
    $out = [];
    foreach ($words as $w) {
        if ($w === '' || in_array($w, NOURU_SEARCH_STOPWORDS, true) || in_array($w, NOURU_SEARCH_PRICE_WORDS, true)) continue;
        if ($hasPriceWord && ctype_digit($w)) continue;
        if (ctype_digit($w) && strlen($w) > 4) continue;
        $out[] = $w;
    }
    return array_values(array_unique($out));
}

/** Synonymes d'un mot (dans les deux sens). */
function nouru_search_synonyms(PDO $pdo, string $token): array {
    static $cache = [];
    if (isset($cache[$token])) return $cache[$token];
    $out = [];
    try {
        if (nouru_search_table_exists($pdo, 'nouru_search_synonyms')) {
            // term → synonyme toujours ; synonyme → term seulement si la paire est réciproque.
            $twoWay = nouru_search_column_exists($pdo, 'nouru_search_synonyms', 'bidirectional') ? ' AND bidirectional = 1' : '';
            $st = $pdo->prepare("SELECT synonym_norm AS s FROM nouru_search_synonyms WHERE term_norm = ? AND active = 1
                UNION SELECT term_norm FROM nouru_search_synonyms WHERE synonym_norm = ? AND active = 1$twoWay");
            $st->execute([$token, $token]);
            $out = array_values(array_unique(array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN))));
        }
    } catch (Throwable $e) { /* synonymes facultatifs */ }
    // Pluriel simple : « chaussures » ↔ « chaussure ».
    if (strlen($token) > 3 && substr($token, -1) === 's') $out[] = substr($token, 0, -1);
    return $cache[$token] = array_values(array_unique($out));
}

/** Correction d'une faute de frappe d'après le vocabulaire réel (dictionnaire + titres indexés). */
function nouru_search_correct(PDO $pdo, string $token): string {
    static $vocab = null;
    if (strlen($token) < 5) return $token;
    if ($vocab === null) {
        $vocab = [];
        try {
            if (nouru_search_table_exists($pdo, 'tbl_search_dictionary')) {
                foreach ($pdo->query('SELECT normalized_term FROM tbl_search_dictionary LIMIT 3000')->fetchAll(PDO::FETCH_COLUMN) as $term) {
                    foreach (explode(' ', nouru_search_normalize((string)$term)) as $w) if (strlen($w) >= 4) $vocab[$w] = true;
                }
            }
            foreach ($pdo->query("SELECT title FROM nouru_product_search_index WHERE is_public = 1 LIMIT 3000")->fetchAll(PDO::FETCH_COLUMN) as $title) {
                foreach (explode(' ', (string)$title) as $w) if (strlen($w) >= 4) $vocab[$w] = true;
            }
        } catch (Throwable $e) { /* vocabulaire facultatif */ }
    }
    if (isset($vocab[$token])) return $token;
    $best = $token;
    $bestDistance = strlen($token) >= 8 ? 3 : 2;
    foreach ($vocab as $word => $_) {
        if (abs(strlen($word) - strlen($token)) > 2) continue;
        $d = levenshtein($token, (string)$word);
        if ($d < $bestDistance) { $bestDistance = $d; $best = (string)$word; }
    }
    return $best;
}

/**
 * Candidats de recherche : identifiants + score, uniquement des produits publics.
 * Filtres : in_stock, min_usd, max_usd, brand, tcat_id/mcat_id/ecat_id, condition, boutique_id.
 */
function nouru_search_candidates(PDO $pdo, string $query, array $filters = [], int $limit = 400): array {
    $result = ['hits' => [], 'strategy' => 'none', 'tokens' => [], 'corrected' => []];
    if (!nouru_search_ready($pdo)) return $result;
    $result['cheap'] = (bool)preg_match(NOURU_SEARCH_CHEAP_RE, nouru_search_normalize($query));
    $tokens = nouru_search_tokens($query);
    if (!$tokens) return $result;
    $result['tokens'] = $tokens;
    $phrase = implode(' ', $tokens);
    // Autocomplétion : le DERNIER mot est en cours de frappe (« rob » → robe, robes…).
    $prefixLast = !empty($filters['prefix_last']);
    $lastToken = (string)end($tokens);

    $run = static function (array $tokens, bool $strict) use ($pdo, $filters, $limit, $phrase, $prefixLast, $lastToken): array {
        $groups = [];
        $like = [];
        $likeParams = [];
        foreach ($tokens as $token) {
            $isTyping = $prefixLast && $token === $lastToken;
            if (strlen($token) < 3) {
                $like[] = "CONCAT(' ', search_text, ' ') LIKE ?";
                $likeParams[] = $isTyping ? '% ' . $token . '%' : '% ' . $token . ' %';
                continue;
            }
            // Préfixe (« chauss* ») seulement pour les mots de 5 lettres et plus : sinon « robe » trouverait « robuste ».
            // Exception : le mot en cours de frappe, toujours en préfixe.
            $wild = static fn(string $w): string => (strlen($w) >= 5 || $isTyping) ? $w . '*' : $w;
            $terms = [$wild($token)];
            if (strlen($token) >= 3 && substr($token, -1) !== 's') $terms[] = $token . 's';
            foreach (nouru_search_synonyms($pdo, $token) as $syn) {
                if (strlen($syn) < 3) continue;
                $terms[] = strpos($syn, ' ') !== false ? '"' . $syn . '"' : $wild($syn);
            }
            $groups[] = ($strict ? '+' : '') . '(' . implode(' ', $terms) . ')';
        }
        // Mots tous très courts (« ch », « t sh » en cours de frappe) : pas de FULLTEXT possible, seulement les LIKE.
        if (!$groups && !$like) return [];
        $boolean = implode(' ', $groups);
        $matchScore = $groups ? 'MATCH(title, search_text, keywords) AGAINST (? IN BOOLEAN MODE)' : '0';
        $matchWhere = $groups ? ' AND MATCH(title, search_text, keywords) AGAINST (? IN BOOLEAN MODE)' : '';
        $first = $tokens[0];
        // Titre identique à la requête ou référence (SKU) exacte : priorité absolue.
        // Chaque mot présent dans le TITRE compte plus qu'un mot trouvé dans la catégorie ou la description.
        $titleTerms = array_slice(array_values(array_filter($tokens, static fn($t) => strlen($t) >= 2)), 0, 5);
        $titleSql = implode(' + ', array_map(static fn() => 'IF(CONCAT(\' \', title, \' \') LIKE ?, 8, 0)', $titleTerms)) ?: '0';
        $sql = "SELECT product_id, ($matchScore + ($titleSql) + IF(keywords LIKE ?, 2, 0)
                    + IF(title = ? OR CONCAT(' ', keywords, ' ') LIKE ?, 50, 0) + IF(title LIKE ?, 12, 0)) AS score
                FROM nouru_product_search_index WHERE status IN ('indexed','stale') AND is_public = 1$matchWhere";
        $params = array_merge($groups ? [$boolean] : [], array_map(static fn($t) => '% ' . $t . '%', $titleTerms), ['%' . $first . '%', $phrase, '% ' . $phrase . ' %', '%' . $phrase . '%'], $groups ? [$boolean] : []);
        foreach ($like as $i => $clause) { $sql .= " AND $clause"; $params[] = $likeParams[$i]; }
        if (!empty($filters['in_stock'])) $sql .= ' AND in_stock = 1';
        if (isset($filters['min_usd']) && $filters['min_usd'] !== null) { $sql .= ' AND price_usd >= ?'; $params[] = (float)$filters['min_usd']; }
        if (isset($filters['max_usd']) && $filters['max_usd'] !== null) { $sql .= ' AND price_usd <= ?'; $params[] = (float)$filters['max_usd']; }
        if (!empty($filters['brand'])) { $sql .= ' AND LOWER(brand) = ?'; $params[] = mb_strtolower((string)$filters['brand']); }
        foreach (['tcat_id', 'mcat_id', 'ecat_id', 'boutique_id'] as $key) {
            if (!empty($filters[$key])) { $sql .= " AND $key = ?"; $params[] = (int)$filters[$key]; }
        }
        if (!empty($filters['condition'])) { $sql .= ' AND condition_state = ?'; $params[] = (string)$filters['condition']; }
        $sql .= ' ORDER BY score DESC, product_id DESC LIMIT ' . max(1, min(1000, $limit));
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $hits = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) $hits[(int)$row['product_id']] = (float)$row['score'];
        return $hits;
    };

    $hits = $run($tokens, true);
    $strategy = 'strict';
    // Peu de résultats contenant TOUS les mots : on complète avec ceux qui en contiennent une partie, classés après.
    // strict_only : tous les mots doivent être présents (comptage des suggestions — pas de résultats « élargis »).
    if (empty($filters['strict_only']) && count($hits) < 10 && count($tokens) > 1) {
        $relaxed = $run($tokens, false);
        if (count($relaxed) > count($hits)) {
            foreach ($hits as $id => $score) $relaxed[$id] = $score + 25;
            arsort($relaxed);
            $hits = $relaxed;
            $strategy = $hits ? 'relaxed' : $strategy;
        }
    }
    if (!$hits && empty($filters['no_correct'])) {
        $corrected = array_map(static fn($t) => nouru_search_correct($pdo, $t), $tokens);
        if ($corrected !== $tokens) {
            $hits = $run($corrected, true) ?: (empty($filters['strict_only']) ? $run($corrected, false) : []);
            if ($hits) { $strategy = 'corrected'; $result['corrected'] = $corrected; }
        }
    }
    $result['hits'] = $hits;
    $result['strategy'] = $hits ? $strategy : 'none';
    return $result;
}

// ── Recherche sémantique (service Python, facultative) ──────────────────────────────────────────────────────────
/**
 * Configuration du service IA : variables d'environnement, sinon ai_services/.env (jamais affichée ni renvoyée).
 * NOURU_SEMANTIC_SEARCH : off | fallback | hybrid  (défaut : off — voir docs/RECHERCHE_PRODUITS.md, évaluation)
 * NOURU_SEMANTIC_WEIGHT : points maximum ajoutés au score texte (défaut 12)
 * NOURU_SEMANTIC_TIMEOUT_MS : délai maximum d'attente du service (défaut 1500)
 */
function nouru_semantic_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $env = [];
    $file = dirname(__DIR__) . '/ai_services/.env';
    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v, " \t\"'");
        }
    }
    $get = static fn(string $k, string $d) => (string)(getenv($k) ?: ($env[$k] ?? $d));
    // Défaut « off » : évaluation du 10/10/2026 (docs/RECHERCHE_PRODUITS.md, partie B) — CLIP ViT-B-32 dégrade la
    // pertinence des requêtes en français sur ce catalogue. Activer avec NOURU_SEMANTIC_SEARCH=hybrid ou fallback.
    $mode = strtolower($get('NOURU_SEMANTIC_SEARCH', 'off'));
    return $cfg = [
        'mode' => in_array($mode, ['off', 'fallback', 'hybrid'], true) ? $mode : 'fallback',
        'host' => $get('NOURU_API_HOST', '127.0.0.1'),
        'port' => (int)$get('NOURU_API_PORT', '8088'),
        'token' => $get('NOURU_API_TOKEN', ''),
        'weight' => max(0.0, (float)$get('NOURU_SEMANTIC_WEIGHT', '12')),
        'timeout_ms' => max(200, (int)$get('NOURU_SEMANTIC_TIMEOUT_MS', '1500')),
    ];
}

/** Disjoncteur : après un échec, on n'appelle plus le service pendant 60 s (la recherche reste rapide). */
function nouru_semantic_breaker_file(): string {
    // Dossier du projet : même chemin pour Apache et la ligne de commande (pas le dossier temporaire du système).
    return __DIR__ . '/cache/nouru_semantic_down.flag';
}

/**
 * Identifiants proches sémantiquement de la requête (similarité 0..1). Ne contrôle PAS la visibilité :
 * l'appelant relit toujours les produits dans les tables principales (shr_products) avec la règle publique.
 */
function nouru_semantic_search(string $query, int $topK = 30, ?array $override = null, ?string $mode = null): array {
    $cfg = $override ? array_merge(nouru_semantic_config(), $override) : nouru_semantic_config();
    if ($mode !== null) $cfg['mode'] = $mode;
    if ($cfg['mode'] === 'off') return ['status' => 'disabled', 'hits' => []];
    $flag = nouru_semantic_breaker_file();
    if (!$override && is_file($flag) && (time() - (int)@filemtime($flag)) < 60) return ['status' => 'unavailable', 'hits' => []];
    $ch = curl_init("http://{$cfg['host']}:{$cfg['port']}/search/text");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT_MS => $cfg['timeout_ms'],
        CURLOPT_CONNECTTIMEOUT_MS => min(400, $cfg['timeout_ms']),
        CURLOPT_HTTPHEADER => array_values(array_filter(['Content-Type: application/json', $cfg['token'] !== '' ? 'X-Api-Token: ' . $cfg['token'] : null])),
        CURLOPT_POSTFIELDS => json_encode(['q' => mb_substr($query, 0, 200), 'top_k' => max(1, min(100, $topK))]),
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errno = curl_errno($ch);
    curl_close($ch);
    if ($raw === false || $code !== 200) {
        if (!$override) @touch($flag);
        // Message exploitable, sans hôte, port ni jeton.
        return ['status' => $errno === CURLE_OPERATION_TIMEDOUT ? 'timeout' : ($code === 401 ? 'unauthorized' : 'unavailable'), 'hits' => []];
    }
    if (!$override && is_file($flag)) @unlink($flag);
    $data = json_decode((string)$raw, true);
    $hits = [];
    foreach ((array)($data['results'] ?? []) as $r) {
        $id = (int)($r['product_id'] ?? 0);
        if ($id > 0) $hits[$id] = (float)($r['score'] ?? 0);
    }
    return ['status' => 'ok', 'hits' => $hits];
}

/**
 * Score sémantique ramené à [0..1] par rang relatif : CLIP donne des similarités texte–texte très resserrées
 * (0,80 à 0,90 même pour des produits sans rapport), un seuil absolu n'aurait pas de sens.
 */
function nouru_semantic_relative(array $hits): array {
    if (!$hits) return [];
    arsort($hits);
    $max = max($hits);
    $min = min($hits);
    $span = max(1e-6, $max - $min);
    $out = [];
    foreach ($hits as $id => $score) $out[$id] = ($score - $min) / $span;
    return $out;
}

