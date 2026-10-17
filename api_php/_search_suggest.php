<?php
/**
 * NOURU — Autocomplétion : suggestions de requêtes, boutiques, produits, tendances.
 * Utilisé par api_search_suggest.php ; testable avec n'importe quelle connexion PDO (base de test).
 *
 * Règles :
 *  - une suggestion n'est proposée que si au moins un produit PUBLIC lui correspond (pas de suggestion hors sujet) ;
 *  - les recherches populaires sont nettoyées : un mot incomplet (« che », « chem ») n'est jamais une suggestion,
 *    seuls les mots réellement présents dans le catalogue comptent ;
 *  - lecture seule : rien n'est écrit en base.
 */
if (defined('NOURU_SEARCH_SUGGEST')) return;
define('NOURU_SEARCH_SUGGEST', true);
require_once __DIR__ . '/_product_search.php';

const NOURU_SUGGEST_LINK_WORDS = ['de', 'du', 'des', 'en', 'pour', 'a', 'au', 'aux', 'et', 'avec', 'sans', 'la', 'le', 'les', 'd', 'l'];

/**
 * Cache fichier des données coûteuses à recalculer à chaque lettre. Il est recalculé dès qu'un horodatage dont il
 * dépend est plus récent ($deps : « index » = catalogue modifié, « queries » = nouvelle recherche journalisée) ;
 * $ttl n'est qu'une sécurité. Résultat : une nouvelle tendance ou un nouveau produit apparaît immédiatement.
 */
function nouru_suggest_cache(string $key, int $ttl, callable $build, array $deps = ['index']) {
    static $memo = [];
    if ($key === '__nouru_reset__') { $memo = []; return null; }
    if (array_key_exists($key, $memo)) return $memo[$key];
    $dir = __DIR__ . '/cache';
    $file = $dir . '/suggest_' . preg_replace('/[^a-z0-9_]/', '_', strtolower($key)) . '.json';
    $fresh = $ttl > 0 && is_file($file) && (time() - filemtime($file)) < $ttl;
    foreach ($deps as $dep) if ($fresh && nouru_search_stamp_time($dep) >= filemtime($file)) $fresh = false;
    if ($fresh) {
        $data = json_decode((string)@file_get_contents($file), true);
        if (is_array($data)) return $memo[$key] = $data;
    }
    $data = $build();
    if ($ttl > 0) {
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    return $memo[$key] = $data;
}

/** Identifiant de la base courante (le cache ne doit pas mélanger base de test et base réelle). */
function nouru_suggest_db_tag(PDO $pdo): string {
    static $memo = [];
    $id = spl_object_id($pdo);
    if (!isset($memo[$id])) {
        try { $memo[$id] = (string)$pdo->query('SELECT DATABASE()')->fetchColumn(); } catch (Throwable $e) { $memo[$id] = 'db'; }
    }
    return $memo[$id];
}

/** Mots réellement présents dans le catalogue public (titres, mots-clés, catégories) → nombre de produits. */
function nouru_suggest_vocabulary(PDO $pdo, int $ttl = 1800): array {
    return nouru_suggest_cache('vocab_' . nouru_suggest_db_tag($pdo), $ttl, static function () use ($pdo): array {
        $vocab = [];
        $st = $pdo->query('SELECT title, keywords, category_path FROM nouru_product_search_index WHERE is_public = 1 LIMIT 20000');
        foreach ($st->fetchAll(PDO::FETCH_NUM) as [$title, $keywords, $path]) {
            $words = array_unique(explode(' ', trim($title . ' ' . $keywords . ' ' . nouru_search_fold((string)$path))));
            foreach ($words as $w) if (strlen($w) >= 2 && !ctype_digit($w)) $vocab[$w] = ($vocab[$w] ?? 0) + 1;
        }
        return $vocab;
    });
}

function nouru_suggest_is_word(array $vocab, string $w): bool {
    // Pluriel accepté seulement s'il est fréquent : une coquille isolée (« chemis ») ne valide pas « chemi ».
    return isset($vocab[$w]) || (($vocab[$w . 's'] ?? 0) >= 2) || (strlen($w) > 3 && substr($w, -1) === 's' && isset($vocab[substr($w, 0, -1)]));
}

/**
 * Nombre de produits publics trouvés pour une requête complète (tous les mots présents, synonymes compris,
 * sans correction orthographique). Mis en cache quelques minutes : appelé à chaque lettre tapée.
 */
function nouru_suggest_count(PDO $pdo, string $query, int $ttl = 1800): int {
    static $map = null, $file = null, $dirty = false;
    if ($query === '__nouru_reset__') { $map = null; $dirty = false; return 0; } // relu au prochain appel
    if ($map === null) {
        $file = __DIR__ . '/cache/suggest_counts_' . preg_replace('/[^a-z0-9_]/', '_', strtolower(nouru_suggest_db_tag($pdo))) . '.json';
        $valid = $ttl > 0 && is_file($file) && (time() - filemtime($file)) < $ttl && nouru_search_stamp_time('index') < filemtime($file);
        $map = $valid ? (json_decode((string)@file_get_contents($file), true) ?: []) : [];
        register_shutdown_function(static function () use (&$map, &$file, &$dirty): void {
            if (!$dirty) return;
            if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
            // Une écriture ne prolonge pas la durée de vie : le fichier garde la date de sa création
            // (sauf s'il a été invalidé entre-temps : il repart alors de maintenant).
            $mtime = is_file($file) && nouru_search_stamp_time('index') < filemtime($file) ? filemtime($file) : time();
            @file_put_contents($file, json_encode($map, JSON_UNESCAPED_UNICODE), LOCK_EX);
            @touch($file, $mtime);
        });
    }
    if (!isset($map[$query])) {
        $map[$query] = count(nouru_search_candidates($pdo, $query, ['strict_only' => true, 'no_correct' => true], 500)['hits']);
        $dirty = $ttl > 0;
    }
    return (int)$map[$query];
}

/**
 * Recherches populaires, nettoyées. Clé = requête normalisée.
 * sessions : sessions distinctes ; local : sessions distinctes dans la ville demandée ; recent : 30 derniers jours.
 */
function nouru_suggest_popular(PDO $pdo, string $city = '', int $ttl = 1800): array {
    $cityKey = nouru_search_fold($city);
    return nouru_suggest_cache('popular_' . nouru_suggest_db_tag($pdo) . '_' . $cityKey, $ttl, static function () use ($pdo, $cityKey): array {
        if (!nouru_search_table_exists($pdo, 'nouru_search_queries')) return [];
        $vocab = nouru_suggest_vocabulary($pdo);
        $shopNames = [];
        try {
            foreach ($pdo->query('SELECT nom_boutique FROM tbl_boutiques')->fetchAll(PDO::FETCH_COLUMN) as $name) $shopNames[nouru_search_fold((string)$name)] = true;
        } catch (Throwable $e) {}
        $st = $pdo->query("SELECT query_text, COALESCE(NULLIF(session_key, ''), CONCAT('c', COALESCE(cust_id, 0))) who, city,
                                  created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) recent
                           FROM nouru_search_queries
                           WHERE created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY) AND results_count > 0
                           ORDER BY id DESC LIMIT 20000");
        $agg = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            // Re-normalisé ici : les anciennes lignes avaient perdu leurs accents (« t l phone »).
            $norm = nouru_search_normalize((string)$row['query_text']);
            if (strlen($norm) < 3 || strlen($norm) > 60 || !preg_match('/[a-z]{3}/', $norm)) continue;
            if (strpos(ltrim((string)$row['query_text']), '@') === 0 || isset($shopNames[nouru_search_fold((string)$row['query_text'])])) continue;
            $words = explode(' ', $norm);
            // Un mot incomplet (frappe en cours) ou inconnu du catalogue écarte la requête.
            $real = true;
            foreach ($words as $w) {
                if ($w === '' || in_array($w, NOURU_SEARCH_STOPWORDS, true) || in_array($w, NOURU_SEARCH_PRICE_WORDS, true) || ctype_digit($w) || preg_match('/^\d+[a-z]+$/', $w)) continue;
                if (!nouru_suggest_is_word($vocab, $w)) { $real = false; break; }
            }
            if (!$real) continue;
            if (!isset($agg[$norm])) $agg[$norm] = ['text' => mb_strtolower(trim((string)$row['query_text']), 'UTF-8'), 'who' => [], 'local' => [], 'recent' => []];
            $who = (string)$row['who'];
            $agg[$norm]['who'][$who] = true;
            if ((int)$row['recent'] === 1) $agg[$norm]['recent'][$who] = true;
            if ($cityKey !== '' && nouru_search_fold((string)$row['city']) === $cityKey) $agg[$norm]['local'][$who] = true;
        }
        $out = [];
        foreach ($agg as $norm => $a) {
            $products = nouru_suggest_count($pdo, (string)$norm);
            if ($products === 0) continue; // plus aucun produit : la recherche n'est plus suggérée
            $out[$norm] = ['text' => $a['text'], 'sessions' => count($a['who']), 'recent' => count($a['recent']), 'local' => count($a['local']), 'products' => $products];
        }
        return $out;
    }, ['index', 'queries']); // recalculé dès qu'une recherche est journalisée
}

/** Recherches récentes de ce client (ou de cette session), normalisées → texte. */
function nouru_suggest_history(PDO $pdo, int $customerId, string $sessionKey): array {
    if (!nouru_search_table_exists($pdo, 'nouru_search_queries') || ($customerId <= 0 && $sessionKey === '')) return [];
    try {
        $sql = $customerId > 0 ? 'cust_id = ?' : 'session_key = ?';
        $st = $pdo->prepare("SELECT query_text FROM nouru_search_queries WHERE $sql AND results_count > 0 ORDER BY id DESC LIMIT 40");
        $st->execute([$customerId > 0 ? $customerId : $sessionKey]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $text) {
            $norm = nouru_search_normalize((string)$text);
            if ($norm !== '' && !isset($out[$norm])) $out[$norm] = mb_strtolower(trim((string)$text), 'UTF-8');
        }
        return $out;
    } catch (Throwable $e) { return []; }
}

/** Mot du catalogue le plus proche d'un début de mot mal tapé (« chausr » → « chaussures »). */
function nouru_suggest_fix_prefix(array $vocab, string $prefix): ?string {
    $len = strlen($prefix);
    if ($len < 4) return null;
    $maxDistance = $len >= 7 ? 2 : 1;
    $best = null;
    $bestKey = [PHP_INT_MAX, 0];
    foreach ($vocab as $word => $freq) {
        $word = (string)$word;
        if (strlen($word) < $len - 1 || strncmp($word, $prefix, 1) !== 0) continue;
        $d = min(levenshtein(substr($word, 0, $len), $prefix), levenshtein(substr($word, 0, $len + 1), $prefix), levenshtein(substr($word, 0, max(1, $len - 1)), $prefix));
        if ($d === 0 || $d > $maxDistance) continue;
        $key = [$d, -$freq];
        if ($key < $bestKey) { $bestKey = $key; $best = $word; }
    }
    return $best;
}

/** Oublie les données mémorisées pendant la requête (utile aux tests et aux traitements longs). */
function nouru_suggest_reset(): void {
    nouru_suggest_cache('__nouru_reset__', 0, static fn() => null);
    nouru_suggest_count(new PDO('sqlite::memory:'), '__nouru_reset__');
}

/** Initiales d'une boutique (« @Maison Ndaku » → « MN »). */
function nouru_suggest_initials(string $name): string {
    $clean = trim(preg_replace('/[^\p{L}\p{N} ]+/u', ' ', $name) ?? '');
    $parts = array_values(array_filter(preg_split('/\s+/u', $clean) ?: []));
    if (!$parts) return 'N';
    if (count($parts) === 1) return mb_strtoupper(mb_substr($parts[0], 0, 2, 'UTF-8'), 'UTF-8');
    return mb_strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8'), 'UTF-8');
}

/**
 * Complétions tirées des titres réels : pour « robe d », les titres « Robe de soirée … » donnent « robe de soirée ».
 * Retourne [phrase normalisée => ['display' => texte, 'ids' => [product_id => mcat_id]]].
 */
function nouru_suggest_phrases(PDO $pdo, array $head, string $last): array {
    $headPhrase = $head ? implode(' ', $head) . ' ' : '';
    $needle = $headPhrase . $last;
    // Titres d'affichage (accents conservés) : la complétion est montrée telle que le vendeur l'a écrite.
    $col = nouru_search_column_exists($pdo, 'nouru_product_search_index', 'display_title') ? "IF(display_title <> '', display_title, title)" : 'title';
    $st = $pdo->prepare("SELECT product_id, mcat_id, $col AS shown FROM nouru_product_search_index
        WHERE is_public = 1 AND (title LIKE ? OR title LIKE ?) ORDER BY in_stock DESC, product_id DESC LIMIT 600");
    $st->execute([$needle . '%', '% ' . $needle . '%']);
    $phrases = [];
    $add = static function (array $normWords, array $shownWords, int $pid, int $mcat) use (&$phrases): void {
        $key = implode(' ', $normWords);
        if (!isset($phrases[$key])) $phrases[$key] = ['display' => [], 'ids' => []];
        $label = implode(' ', $shownWords);
        $phrases[$key]['display'][$label] = ($phrases[$key]['display'][$label] ?? 0) + 1;
        $phrases[$key]['ids'][$pid] = $mcat;
    };
    $h = count($head);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $shown = [];
        $norm = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string)$row['shown'], 'UTF-8')) ?: [] as $word) {
            $f = nouru_search_fold($word);
            if ($f === '' || strpos($f, ' ') !== false) continue;
            $shown[] = $word;
            $norm[] = $f;
        }
        $n = count($norm);
        for ($i = 0; $i + $h < $n; $i++) {
            if ($h && array_slice($norm, $i, $h) !== $head) continue;
            $w = $norm[$i + $h];
            if (strncmp($w, $last, strlen($last)) !== 0 || ctype_digit($w)) continue;
            $end = $i + $h + 1;
            if (in_array($w, NOURU_SUGGEST_LINK_WORDS, true)) {
                // Un mot de liaison seul n'est pas une suggestion : on va jusqu'au mot suivant.
                if ($end >= $n || ctype_digit($norm[$end]) || strlen($norm[$end]) < 2) continue;
                $add(array_slice($norm, $i, $end + 1 - $i), array_slice($shown, $i, $end + 1 - $i), (int)$row['product_id'], (int)$row['mcat_id']);
                break;
            }
            if (strlen($w) < 3) continue;
            $add(array_slice($norm, $i, $end - $i), array_slice($shown, $i, $end - $i), (int)$row['product_id'], (int)$row['mcat_id']);
            // Variante plus précise : un mot de plus (deux si le suivant est un mot de liaison : « robe de soirée »).
            if ($end < $n) {
                $next = $norm[$end];
                $stop = $end + 1;
                if (in_array($next, NOURU_SUGGEST_LINK_WORDS, true)) $stop = $end + 2;
                if ($stop <= $n && !ctype_digit($norm[$stop - 1]) && strlen($norm[$stop - 1]) >= 2 && !in_array($norm[$stop - 1], NOURU_SUGGEST_LINK_WORDS, true)) {
                    $add(array_slice($norm, $i, $stop - $i), array_slice($shown, $i, $stop - $i), (int)$row['product_id'], (int)$row['mcat_id']);
                }
            }
            break;
        }
    }
    foreach ($phrases as $key => $p) {
        arsort($p['display']);
        $phrases[$key]['display'] = (string)array_key_first($p['display']);
    }
    return $phrases;
}

/** Catégorie dominante d'un ensemble de produits [product_id => mcat_id] (≥ 60 % et au moins 2 produits). */
function nouru_suggest_dominant_category(array $ids, array $mcatNames): ?array {
    if (count($ids) < 2) return null;
    $counts = array_count_values(array_filter(array_values($ids)));
    if (!$counts) return null;
    arsort($counts);
    $mcat = (int)array_key_first($counts);
    if ($counts[$mcat] / count($ids) < 0.6 || !isset($mcatNames[$mcat])) return null;
    return ['id' => $mcat, 'name' => $mcatNames[$mcat]];
}

function nouru_suggest_mcat_names(PDO $pdo): array {
    return nouru_suggest_cache('mcat_' . nouru_suggest_db_tag($pdo), 600, static function () use ($pdo): array {
        $out = [];
        try {
            foreach ($pdo->query('SELECT mcat_id, mcat_name FROM tbl_mid_category')->fetchAll(PDO::FETCH_NUM) as [$id, $name]) $out[(int)$id] = trim((string)$name);
        } catch (Throwable $e) {}
        return $out;
    });
}

/** Tendances : recherches populaires des 30 derniers jours, locales d'abord, sans doublon singulier/pluriel. */
function nouru_suggest_trends(PDO $pdo, string $city, int $limit = 8, int $ttl = 1800): array {
    // Mis en cache : les tendances sont renvoyées à chaque lettre tapée ; recalculées dès qu'une recherche est journalisée.
    return nouru_suggest_cache('trends_' . nouru_suggest_db_tag($pdo) . '_' . nouru_search_fold($city) . '_' . $limit, $ttl, static fn(): array => nouru_suggest_trends_build($pdo, $city, $limit), ['index', 'queries']);
}

function nouru_suggest_trends_build(PDO $pdo, string $city, int $limit): array {
    $popular = nouru_suggest_popular($pdo, $city);
    $hasLocal = false;
    foreach ($popular as $p) if ($p['local'] > 0) { $hasLocal = true; break; }
    uasort($popular, static fn($a, $b) => [$b['local'], $b['recent'], $b['sessions']] <=> [$a['local'], $a['recent'], $a['sessions']]);
    $out = [];
    $seen = [];
    foreach ($popular as $norm => $p) {
        if ($p['recent'] < 1) continue;
        $stem = implode(' ', array_map(static fn($w) => strlen($w) > 3 ? rtrim($w, 's') : $w, explode(' ', (string)$norm)));
        if (isset($seen[$stem])) continue;
        $seen[$stem] = true;
        $out[] = ['text' => mb_strtoupper(mb_substr($p['text'], 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($p['text'], 1, null, 'UTF-8'), 'query' => $p['text'], 'searches' => $p['recent']];
        if (count($out) >= $limit) break;
    }
    return ['title' => $hasLocal && $city !== '' ? 'Tendances à ' . $city : 'Tendances sur Nourú', 'items' => $out];
}

function nouru_suggest_boutiques(PDO $pdo, array $words, array $productShopCounts, int $limit = 3): array {
    if (!$words) return [];
    $shops = nouru_suggest_cache('shops_' . nouru_suggest_db_tag($pdo), 300, static function () use ($pdo): array {
        $typeJoin = nouru_search_table_exists($pdo, 'type_boutique') ? 'LEFT JOIN type_boutique tb ON tb.id = b.type_boutique' : '';
        $typeSel = $typeJoin ? 'tb.type_boutique_nom' : "''";
        $rows = $pdo->query("SELECT b.id, b.nom_boutique, b.description_boutique, $typeSel AS type_name,
                                    COALESCE(NULLIF(TRIM(b.ville), ''), NULLIF(TRIM(c.cust_city), ''), '') AS city,
                                    (SELECT COUNT(*) FROM nouru_product_search_index i WHERE i.boutique_id = b.id AND i.is_public = 1) AS products
                             FROM tbl_boutiques b LEFT JOIN tbl_customer c ON c.cust_id = b.id_proprietaire $typeJoin
                             WHERE b.actif = 1")->fetchAll(PDO::FETCH_ASSOC);
        // Ce que la boutique vend réellement : ses 2 catégories principales parmi ses produits publics.
        // Le type déclaré à l'inscription est souvent faux (@toteka déclarée « Loisirs, Culture & Création » vend de la mode).
        $sold = [];
        $mcatNames = nouru_suggest_mcat_names($pdo);
        foreach ($pdo->query('SELECT boutique_id, mcat_id, COUNT(*) n FROM nouru_product_search_index WHERE is_public = 1 AND boutique_id IS NOT NULL AND mcat_id > 0 GROUP BY boutique_id, mcat_id ORDER BY n DESC')->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $name = $mcatNames[(int)$s['mcat_id']] ?? '';
            if ($name !== '' && count($sold[(int)$s['boutique_id']] ?? []) < 2) $sold[(int)$s['boutique_id']][] = $name;
        }
        $out = [];
        foreach ($rows as $r) {
            $desc = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode((string)$r['description_boutique'], ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
            // Description sans contenu réel (« ssss », « f ») : on affiche plutôt le type de boutique.
            if (mb_strlen($desc) < 8 || !preg_match('/\p{L}{3,}.*\s.*\p{L}{3,}/u', $desc) || preg_match('/(.)\1{4,}/u', $desc)) $desc = '';
            $out[] = [
                'id' => (string)$r['id'],
                'name' => (string)$r['nom_boutique'],
                'norm' => nouru_search_fold((string)$r['nom_boutique']),
                'specialty' => !empty($sold[(int)$r['id']]) && (int)$r['products'] >= 2
                    ? implode(', ', $sold[(int)$r['id']])
                    : (trim((string)$r['type_name']) !== '' ? trim((string)$r['type_name']) : mb_substr($desc, 0, 60, 'UTF-8')),
                'city' => mb_convert_case(trim((string)$r['city']), MB_CASE_TITLE, 'UTF-8'),
                'products' => (int)$r['products'],
            ];
        }
        return $out;
    });
    $last = (string)end($words);
    $scored = [];
    foreach ($shops as $s) {
        if ($s['products'] <= 0) continue;
        $nameWords = explode(' ', $s['norm']);
        $score = 0.0;
        // Nom : tous les mots tapés, le dernier en préfixe.
        $all = true;
        foreach ($words as $i => $w) {
            $hit = false;
            foreach ($nameWords as $nw) {
                if ($i === count($words) - 1 ? strncmp($nw, $w, strlen($w)) === 0 : $nw === $w) { $hit = true; break; }
            }
            if (!$hit) { $all = false; break; }
        }
        if ($all && strlen($last) >= 2) $score += 100;
        // Boutique qui vend plusieurs produits correspondants.
        $matching = (int)($productShopCounts[(int)$s['id']] ?? 0);
        if ($matching >= 2) $score += 10 * $matching;
        if ($score <= 0) continue;
        $scored[] = $s + ['_score' => $score + min(10, $s['products']), 'matching' => $matching];
    }
    usort($scored, static fn($a, $b) => $b['_score'] <=> $a['_score']);
    return array_map(static fn($s) => [
        'id' => $s['id'],
        'name' => $s['name'],
        'initials' => nouru_suggest_initials($s['name']),
        'verified' => true, // seules les boutiques validées (actif = 1) sont proposées
        'subtitle' => implode(' · ', array_filter([$s['specialty'], $s['city']])),
        'city' => $s['city'],
        'products' => $s['products'],
        'matchingProducts' => $s['matching'],
    ], array_slice($scored, 0, $limit));
}

/** Produits de l'aperçu : relus dans tbl_product (prix, photo, stock à jour), visibilité de l'index. */
function nouru_suggest_products(PDO $pdo, array $hits, int $limit, array $preferredMcats = [], array $words = []): array {
    if (!$hits || $limit <= 0) return [];
    $ids = array_slice(array_keys($hits), 0, 60);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT p.p_id, p.p_name, p.p_current_price, p.p_old_price, p.product_currency, p.p_featured_photo, p.nom_boutique, p.p_qty,
                                i.mcat_id, i.has_image, i.price_usd, m.mcat_name, " . (nouru_search_column_exists($pdo, 'nouru_product_search_index', 'quality_score') ? 'i.quality_score' : '50') . " AS quality_score
                         FROM nouru_product_search_index i
                         JOIN tbl_product p ON p.p_id = i.product_id
                         LEFT JOIN tbl_mid_category m ON m.mcat_id = i.mcat_id
                         WHERE i.is_public = 1 AND i.product_id IN ($marks)");
    $st->execute($ids);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $max = max(1.0, (float)max($hits));
    foreach ($rows as &$r) {
        $pid = (int)$r['p_id'];
        // La pertinence du texte décide ; photo, stock et affinité du client départagent les produits aussi pertinents.
        $r['_rank'] = ($hits[$pid] ?? 0) / $max * 100
            + ((int)$r['has_image'] === 1 ? 6 : 0)
            + (int)$r['quality_score'] / 8 // fiche complète (photo, prix plausible, nom, description) : jusqu'à +12
            + ((int)$r['p_qty'] > 0 ? 4 : -15)
            + (isset($preferredMcats[(int)$r['mcat_id']]) ? min(8, 3 * $preferredMcats[(int)$r['mcat_id']]) : 0);
    }
    unset($r);
    if ($words) {
        $lastWord = (string)end($words);
        foreach ($rows as &$r) {
            $title = ' ' . nouru_search_normalize((string)$r['p_name']) . ' ';
            $r['_title'] = true;
            foreach ($words as $i => $w) {
                $isLast = $i === count($words) - 1;
                if (strpos($title, ' ' . $w . ($isLast ? '' : ' ')) === false) { $r['_title'] = false; break; }
            }
            if ($r['_title']) $r['_rank'] += 40;
        }
        unset($r);
        $inTitle = array_values(array_filter($rows, static fn($r) => $r['_title']));
        if (count($inTitle) >= min(3, $limit)) $rows = $inTitle;
    }
    usort($rows, static fn($a, $b) => $b['_rank'] <=> $a['_rank']);
    $out = [];
    foreach (array_slice($rows, 0, $limit) as $r) {
        $currency = strtoupper(trim((string)$r['product_currency'])) ?: 'CDF';
        $price = (float)$r['p_current_price'];
        $old = (float)$r['p_old_price'];
        $out[] = [
            'id' => (string)$r['p_id'],
            'title' => trim((string)$r['p_name']),
            'price' => function_exists('shr_money') ? shr_money($price, $currency) : number_format($price, 0, ',', ' ') . ' ' . $currency,
            'priceValue' => $price,
            'oldPriceValue' => $old > $price ? $old : 0,
            'currency' => $currency,
            'image' => function_exists('shr_media_url') ? shr_media_url((string)$r['p_featured_photo'], (string)$r['nom_boutique']) : (string)$r['p_featured_photo'],
            'boutiqueName' => (string)$r['nom_boutique'],
            'category' => (string)($r['mcat_name'] ?? ''),
            'inStock' => (int)$r['p_qty'] > 0,
        ];
    }
    return $out;
}

/** Catégories (intermédiaires) préférées du client, d'après son profil d'intérêts déjà calculé. */
function nouru_suggest_preferred_mcats(PDO $pdo, int $customerId): array {
    if ($customerId <= 0 || !nouru_search_table_exists($pdo, 'nouru_user_interest_profiles')) return [];
    try {
        $st = $pdo->prepare('SELECT preferred_categories FROM nouru_user_interest_profiles WHERE cust_id = ? LIMIT 1');
        $st->execute([$customerId]);
        $names = json_decode((string)$st->fetchColumn(), true);
        if (!is_array($names) || !$names) return [];
        $byName = [];
        foreach (nouru_suggest_mcat_names($pdo) as $id => $name) $byName[nouru_search_fold($name)] = $id;
        $out = [];
        $rank = 3;
        foreach (array_keys($names) as $name) {
            $key = nouru_search_fold((string)$name);
            if (isset($byName[$key])) $out[$byName[$key]] = max(1, $rank--);
            if ($rank <= 0) break;
        }
        return $out;
    } catch (Throwable $e) { return []; }
}

/**
 * Point d'entrée. $ctx : customer_id, session_key, city, products (nombre de produits d'aperçu).
 */
function nouru_suggest(PDO $pdo, string $query, array $ctx = []): array {
    $city = trim((string)($ctx['city'] ?? ''));
    $out = ['query' => $query, 'suggestions' => [], 'boutiques' => [], 'products' => [], 'trends' => nouru_suggest_trends($pdo, $city), 'corrected' => null];
    if (!nouru_search_ready($pdo)) return $out;
    // Les jobs d'indexation en attente sont traités au passage (budget très court) : un produit publié apparaît vite.
    // Seulement s'il y a vraiment du travail (vérification indexée quasi gratuite) : traiter la file coûtait
    // ~150 ms à chaque lettre tapée, même vide.
    try {
        $pending = $pdo->query("SELECT 1 FROM tbl_ai_jobs WHERE job_type = 'search_index' AND status IN ('queued','retry') AND (run_after IS NULL OR run_after <= NOW()) LIMIT 1")->fetchColumn();
        if ($pending) nouru_search_run_jobs($pdo, 3, 0.15);
    } catch (Throwable $e) { /* file facultative */ }

    $norm = nouru_search_normalize($query);
    if ($norm === '') return $out;
    $endsWithSpace = (bool)preg_match('/\s$/u', $query);
    $words = explode(' ', $norm);
    $vocab = nouru_suggest_vocabulary($pdo);
    $last = $endsWithSpace ? '' : (string)array_pop($words);
    $head = $words;

    // 1) Complétions depuis les titres réels.
    $phrases = $last !== '' ? nouru_suggest_phrases($pdo, $head, $last) : [];
    // Faute de frappe sur le mot en cours : « chausr » → « chaussures ».
    if (!$phrases && $last !== '') {
        $fixed = nouru_suggest_fix_prefix($vocab, $last);
        if ($fixed !== null) {
            $phrases = nouru_suggest_phrases($pdo, $head, $fixed);
            if ($phrases) { $out['corrected'] = trim(implode(' ', $head) . ' ' . $fixed); $last = $fixed; }
        }
    }

    // 2) Recherches populaires et historique du client qui commencent par la saisie.
    $popular = nouru_suggest_popular($pdo, $city);
    $history = nouru_suggest_history($pdo, (int)($ctx['customer_id'] ?? 0), (string)($ctx['session_key'] ?? ''));
    $typed = trim(implode(' ', $head) . ' ' . $last);
    $startsWith = static fn(string $candidate): bool => $typed !== '' && strncmp($candidate, $typed, strlen($typed)) === 0;

    $candidates = [];
    $mcatNames = nouru_suggest_mcat_names($pdo);
    foreach ($phrases as $key => $p) {
        $wordCount = substr_count((string)$key, ' ') + 1;
        $productCount = max(count($p['ids']), $wordCount === 1 ? nouru_suggest_count($pdo, (string)$key) : 0);
        $candidates[$key] = [
            'text' => $p['display'],
            'products' => $productCount,
            'category' => nouru_suggest_dominant_category($p['ids'], $mcatNames),
            'score' => 10 * log(1 + $productCount) - 0.8 * max(0, $wordCount - count($head) - 1),
        ];
    }
    foreach ($popular as $key => $p) {
        if (!$startsWith((string)$key)) continue;
        if (!isset($candidates[$key])) {
            $count = (int)$p['products']; // compté lors de la mise en cache ; 0 = déjà écarté
            $candidates[$key] = ['text' => $p['text'], 'products' => $count, 'category' => null, 'score' => 10 * log(1 + $count) - 0.8 * max(0, substr_count((string)$key, ' ') - count($head))];
        }
        $candidates[$key]['score'] += 6 * log(1 + $p['sessions']) + 3 * log(1 + $p['local']);
        $candidates[$key]['popular'] = true;
    }
    foreach ($history as $key => $text) {
        if (!$startsWith((string)$key) || (string)$key === $typed) continue;
        if (!isset($candidates[$key])) {
            $count = nouru_suggest_count($pdo, (string)$key);
            if ($count === 0) continue;
            $candidates[$key] = ['text' => $text, 'products' => $count, 'category' => null, 'score' => 10 * log(1 + $count)];
        }
        $candidates[$key]['score'] += 5;
        $candidates[$key]['recent'] = true;
    }

    // 3) Synonymes : « smartph » → « smartphone » si le catalogue en vend (via ses synonymes).
    if ($last !== '' && strlen($last) >= 3 && !$head && nouru_search_table_exists($pdo, 'nouru_search_synonyms')) {
        try {
            $st = $pdo->prepare("SELECT DISTINCT term_norm FROM nouru_search_synonyms WHERE active = 1 AND (term_norm LIKE ? OR synonym_norm LIKE ?) LIMIT 6");
            $st->execute([$last . '%', $last . '%']);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $term) {
                $term = (string)$term;
                if (strlen($term) < 3) continue;
                // Terme canonique proposé s'il prolonge la saisie (« smartph » → pas « telephone »), ou faute d'autre suggestion.
                if (strncmp($term, $last, strlen($last)) !== 0 && $candidates) continue;
                $count = nouru_suggest_count($pdo, $term);
                if ($count === 0) continue;
                if (isset($candidates[$term])) { $candidates[$term]['score'] += 2; continue; }
                $candidates[$term] = ['text' => $term, 'products' => $count, 'category' => null, 'score' => 10 * log(1 + $count)];
                // L'abréviation tapée (« ordi ») s'efface devant le terme canonique.
                if (isset($candidates[$last]) && $last !== $term) $candidates[$last]['score'] -= 50;
            }
        } catch (Throwable $e) { /* synonymes facultatifs */ }
    }

    // Singulier / pluriel : « chaussure » et « chaussures » ne font qu'une suggestion (la plus fournie).
    uasort($candidates, static fn($a, $b) => $b['score'] <=> $a['score']);
    $final = [];
    $seen = [];
    foreach ($candidates as $key => $c) {
        $stem = implode(' ', array_map(static fn($w) => strlen($w) > 3 ? rtrim($w, 's') : $w, explode(' ', (string)$key)));
        if (isset($seen[$stem])) continue;
        $seen[$stem] = true;
        $final[] = [
            'text' => $c['text'],
            'completion' => $typed !== '' && $startsWith((string)$key) ? mb_substr($c['text'], mb_strlen($typed, 'UTF-8'), null, 'UTF-8') : '',
            'category' => $c['category'],
            'products' => $c['products'],
            'popular' => !empty($c['popular']),
            'recent' => !empty($c['recent']),
        ];
        if (count($final) >= 7) break;
    }
    // Le contexte « dans <catégorie> » n'apparaît que sur deux suggestions au plus (lisibilité).
    $withCategory = 0;
    foreach ($final as &$f) {
        if (!$f['category']) continue;
        // « chaussures dans Chaussures » n'apprend rien au client : contexte retiré s'il répète la suggestion.
        $cat = nouru_search_fold($f['category']['name']);
        $txt = nouru_search_fold($f['text']);
        $stem = static fn(string $s): string => implode(' ', array_map(static fn($w) => strlen($w) > 3 ? rtrim($w, 's') : $w, explode(' ', $s)));
        if ($stem($cat) === $stem($txt) || ++$withCategory > 2) $f['category'] = null;
    }
    unset($f);
    $out['suggestions'] = $final;

    // 4) Produits (le mot en cours est un préfixe), puis boutiques.
    $searchText = $out['corrected'] ?? $query;
    $found = nouru_search_candidates($pdo, $searchText, ['prefix_last' => !$endsWithSpace], 120);
    $hits = $found['hits'];
    if (!$hits && $out['corrected'] === null && !empty($found['corrected'])) $out['corrected'] = implode(' ', $found['corrected']);
    $shopCounts = [];
    if ($hits) {
        $ids = array_slice(array_keys($hits), 0, 120);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT boutique_id, COUNT(*) FROM nouru_product_search_index WHERE product_id IN ($marks) AND boutique_id IS NOT NULL GROUP BY boutique_id");
        $st->execute($ids);
        foreach ($st->fetchAll(PDO::FETCH_NUM) as [$shopId, $n]) $shopCounts[(int)$shopId] = (int)$n;
    }
    $typedWords = array_values(array_filter(array_merge($head, [$last]), static fn($w) => $w !== '' && !in_array($w, NOURU_SEARCH_STOPWORDS, true)));
    $out['products'] = nouru_suggest_products($pdo, $hits, (int)($ctx['products'] ?? 6), nouru_suggest_preferred_mcats($pdo, (int)($ctx['customer_id'] ?? 0)), $typedWords);
    $out['totalProducts'] = count($hits);
    $out['boutiques'] = nouru_suggest_boutiques($pdo, array_values(array_filter(array_merge($head, [$last]))), $shopCounts);
    return $out;
}

/**
 * Contenu « Pour vous » de la page de recherche (champ vide), propre à chaque client :
 * produits vus récemment, ses catégories (affinité) et une sélection recommandée diversifiée avec la raison.
 * Nouveau visiteur : catégories et produits en tendance, sélection propre à sa session.
 */
function nouru_suggest_for_you(PDO $pdo, int $customerId, string $sessionKey, string $city = ''): array {
    require_once __DIR__ . '/_recommendation_engine.php';
    $data = shr_products($pdo, $customerId, '', 150, $city !== '' ? ['city' => $city] : []);
    $products = $data['products'];
    $byId = [];
    foreach ($products as $p) $byId[(int)$p['id']] = $p;
    $card = static function (array $p): array {
        return [
            'id' => (string)$p['id'],
            'title' => (string)$p['title'],
            'price' => (string)$p['price'],
            'priceValue' => (float)$p['priceValue'],
            'oldPriceValue' => (float)($p['oldPriceValue'] ?? 0),
            'currency' => (string)$p['currency'],
            'image' => (string)($p['images'][0] ?? ''),
            'boutiqueName' => (string)($p['boutiqueName'] ?? ''),
            'category' => (string)($p['category'] ?? ''),
            'inStock' => (int)($p['stock'] ?? 0) > 0,
            'reason' => (string)($p['recommendationReason'] ?? ''),
        ];
    };
    $recent = [];
    foreach ($data['analytics']['recent'] ?? [] as $pid) {
        if (isset($byId[(int)$pid])) $recent[] = $card($byId[(int)$pid]);
        if (count($recent) >= 8) break;
    }
    $personalized = !empty($data['analytics']['personal']);
    $pick = shr_diversify($products, $personalized ? '_score' : '_context', 8, shr_personal_seed($customerId, $sessionKey), $personalized ? 0.1 : 0.3);
    $recentIds = array_column($recent, 'id');
    $picks = array_values(array_filter(array_map($card, $pick), static fn($c) => !in_array($c['id'], $recentIds, true)));
    // Catégories : celles du client (affinité), sinon celles des produits en tendance.
    $cats = [];
    $mcatNames = nouru_suggest_mcat_names($pdo);
    foreach (array_keys($data['mcatAffinity'] ?? []) as $mcat) {
        if (!empty($mcatNames[$mcat])) $cats[$mcat] = $mcatNames[$mcat];
        if (count($cats) >= 6) break;
    }
    if (count($cats) < 6) {
        foreach (shr_sort($products, $personalized ? '_score' : '_context', 40) as $p) {
            $m = (int)($p['_mcat'] ?? 0);
            if ($m > 0 && !isset($cats[$m]) && !empty($mcatNames[$m])) $cats[$m] = $mcatNames[$m];
            if (count($cats) >= 6) break;
        }
    }
    return [
        'personalized' => $personalized,
        'recentlyViewed' => $recent,
        'categories' => array_map(static fn($id, $name) => ['id' => (int)$id, 'name' => $name], array_keys($cats), $cats),
        'products' => array_slice($picks, 0, 6),
        'title' => $personalized ? 'Sélectionné pour vous' : 'À découvrir',
    ];
}
