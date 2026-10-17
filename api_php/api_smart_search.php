<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_smart_search');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';
require_once __DIR__ . '/_product_search.php';

function ss_normalize(string $value): string {
    // Sans l'extension intl, l'ancienne version supprimait les lettres accentuées (« téléphone » → « t l phone »).
    return nouru_search_fold(strip_tags($value));
}

function ss_intent(string $query): array {
    $normalized = ss_normalize($query);
    $maxPrice = null;
    if (preg_match('/(?:moins de|maximum|max|budget)\s*([0-9][0-9 .]*)/i', $query, $m)) {
        $maxPrice = (float)str_replace([' ', ','], ['', '.'], $m[1]);
    }
    $synonyms = [
        'telephone' => ['smartphone', 'mobile', 'android', 'iphone'],
        'smartphone' => ['telephone', 'mobile', 'android', 'iphone'],
        'ordinateur' => ['laptop', 'pc', 'portable', 'informatique'],
        'laptop' => ['ordinateur', 'pc', 'portable', 'informatique'],
        'batterie' => ['autonomie', 'charge', 'powerbank'],
        'vetement' => ['mode', 'habit', 'habillement'],
        'chemise' => ['shirt', 'tshirt', 't-shirt', 'blouse', 'haut'],
        'shirt' => ['chemise', 'tshirt', 't-shirt', 'blouse', 'haut'],
        'chaussure' => ['chaussures', 'basket', 'baskets', 'sneaker', 'soulier'],
        'chaussures' => ['chaussure', 'basket', 'baskets', 'sneaker', 'soulier'],
        'beaute' => ['cosmetique', 'soin', 'maquillage'],
        'blanc' => ['blanche', 'white', 'ivoire', 'creme', 'cream'],
        'blanche' => ['blanc', 'white', 'ivoire', 'creme', 'cream'],
        'noir' => ['noire', 'black'],
        'noire' => ['noir', 'black'],
        'rouge' => ['red', 'bordeaux'],
        'bleu' => ['bleue', 'blue', 'marine'],
        'bleue' => ['bleu', 'blue', 'marine'],
        'vert' => ['verte', 'green'],
        'verte' => ['vert', 'green'],
        'jaune' => ['yellow', 'or', 'dore'],
        'homme' => ['masculin', 'men', 'male'],
        'femme' => ['feminin', 'women', 'female'],
        'enfant' => ['kids', 'bebe', 'baby'],
    ];
    $stop = array_flip(['je','cherche','veux','un','une','des','avec','pour','qui','de','du','la','le','les','a','moins','maximum','budget','bonne','bon']);
    $tokens = [];
    $groups = [];
    foreach (explode(' ', $normalized) as $token) {
        if ($token === '' || isset($stop[$token]) || ctype_digit($token)) continue;
        $group = array_values(array_unique(array_merge([$token], $synonyms[$token] ?? [])));
        $groups[] = $group;
        foreach ($group as $synonym) $tokens[] = $synonym;
    }
    return [
        'normalized' => $normalized,
        'tokens' => array_values(array_unique($tokens)),
        'groups' => $groups,
        'max_price' => $maxPrice,
    ];
}

try {
    $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
    $query = shr_s($_GET['q'] ?? $input['q'] ?? '');
    // Requête mal encodée (navigateur ou terminal en Windows-1252) : sans cela json_encode échouait et la réponse était vide.
    if ($query !== '' && !mb_check_encoding($query, 'UTF-8')) $query = mb_convert_encoding($query, 'UTF-8', 'Windows-1252');
    if (mb_strlen($query) < 2) {
        echo json_encode(['success' => true, 'query' => $query, 'suggestions' => [], 'products' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $intent = ss_intent($query);
    $requestedCategory = shr_s($_GET['category'] ?? $input['category'] ?? '');
    $requestedSort = strtolower(shr_s($_GET['sort'] ?? $input['sort'] ?? 'relevance'));
    $allowedSorts = ['relevance', 'price_asc', 'price_desc', 'rating'];
    if (!in_array($requestedSort, $allowedSorts, true)) $requestedSort = 'relevance';
    $normalizedCategory = ss_normalize($requestedCategory);
    // Filtres de prix (dans la devise choisie) et de taille.
    $fx = ['USD' => 1.0, 'EUR' => 0.92, 'CDF' => 2850.0];
    $priceCurrency = strtoupper(shr_s($_GET['price_currency'] ?? $input['price_currency'] ?? 'USD'));
    if (!isset($fx[$priceCurrency])) $priceCurrency = 'USD';
    $minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
    $maxPriceFilter = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
    $sizeFilter = ss_normalize(shr_s($_GET['size'] ?? $input['size'] ?? ''));
    // Index de recherche : jobs en attente traités au passage (budget court), puis candidats FULLTEXT + synonymes.
    $indexScores = [];
    $semanticScores = [];
    $cheapIntent = false;
    $semCfg = nouru_semantic_config();
    // Évaluation locale uniquement : ?semantic=off|fallback|hybrid accepté depuis cette machine (jamais depuis l'extérieur).
    if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && in_array($_GET['semantic'] ?? '', ['off', 'fallback', 'hybrid'], true)) {
        $semCfg['mode'] = (string)$_GET['semantic'];
    }
    $searchMeta = ['engine' => 'legacy', 'strategy' => 'none', 'semantic' => 'not_used'];
    if (nouru_search_ready($pdo)) {
        nouru_search_run_jobs($pdo, 5, 0.5);
        $found = nouru_search_candidates($pdo, $query, [], 500);
        $cheapIntent = !empty($found['cheap']);
        if ($found['hits']) {
            $indexScores = $found['hits'];
            $searchMeta = ['engine' => 'index', 'strategy' => $found['strategy'], 'corrected' => $found['corrected'], 'semantic' => 'not_used'];
        }
        // Recherche sémantique : jamais pour une correspondance exacte (titre ou SKU) ; en mode « fallback »
        // seulement quand le texte trouve peu de choses ; en mode « hybrid » en complément pondéré.
        $exactHit = $indexScores && max($indexScores) >= 50;
        $wantSemantic = !$exactHit && (($semCfg['mode'] === 'hybrid') || ($semCfg['mode'] === 'fallback' && count($indexScores) < 3));
        if ($wantSemantic) {
            $sem = nouru_semantic_search($query, 30, null, $semCfg['mode']);
            $searchMeta['semantic'] = $sem['status'];
            if ($sem['status'] === 'ok' && $sem['hits']) {
                $semanticScores = nouru_semantic_relative($sem['hits']);
                if ($searchMeta['engine'] === 'legacy') $searchMeta['engine'] = 'semantic';
            }
        } elseif ($semCfg['mode'] === 'off') {
            $searchMeta['semantic'] = 'disabled';
        }
    }
    $candidateIds = array_values(array_unique(array_merge(array_keys($indexScores), array_keys($semanticScores))));
    // La visibilité, le prix et le stock viennent TOUJOURS des tables principales (shr_products), jamais du service IA.
    $dataset = $candidateIds
        ? shr_products($pdo, shr_customer_id(), '', 600, [], [], $candidateIds)
        : shr_products($pdo, shr_customer_id(), '', 400);
    // « moins de 500 » : la devise est celle écrite dans la requête, sinon celle choisie par l'application,
    // sinon une valeur de 5 000 et plus est lue en francs congolais (CDF), en dessous en dollars.
    $intentCurrency = $priceCurrency;
    if (preg_match('/\$|\b(usd|dollars?)\b/i', $query)) $intentCurrency = 'USD';
    elseif (preg_match('/\b(fc|cdf|francs?)\b/i', $query)) $intentCurrency = 'CDF';
    elseif (preg_match('/\b(eur|euros?)\b|€/i', $query)) $intentCurrency = 'EUR';
    elseif (empty($_GET['price_currency']) && $intent['max_price'] !== null) $intentCurrency = $intent['max_price'] >= 5000 ? 'CDF' : 'USD';
    $toUsd = static function (array $product) use ($fx): float {
        $cur = strtoupper(shr_s($product['currency'] ?? 'CDF'));
        return (float)($product['priceValue'] ?? 0) / ($fx[$cur] ?? $fx['CDF']);
    };
    $inStockOnly = !empty($_GET['in_stock']);
    $ranked = [];
    $availableCategories = [];
    foreach ($dataset['products'] as $product) {
        // Budget exprimé dans la requête : comparé dans la même devise (avant : 500 USD comparé à 500 CDF).
        if ($intent['max_price'] !== null && $toUsd($product) > (float)$intent['max_price'] / $fx[$intentCurrency]) continue;
        $primaryHaystack = ss_normalize(implode(' ', [
            $product['title'],
            $product['category'] ?? '',
            $product['brandName'] ?? '',
            $product['boutiqueName'] ?? '',
            $product['sku'] ?? '',
        ]));
        $detailHaystack = ss_normalize(implode(' ', [
            $product['description'] ?? '',
            $product['searchMetadata'] ?? '',
        ]));
        $lexical = 0.0;
        $matchedGroups = 0;
        foreach ($intent['groups'] as $group) {
            $groupScore = 0.0;
            foreach ($group as $token) {
                if ($token === '') continue;
                if (strpos($primaryHaystack, $token) !== false) $groupScore = max($groupScore, 18.0);
                elseif (strpos($detailHaystack, $token) !== false) $groupScore = max($groupScore, 5.0);
            }
            if ($groupScore > 0) {
                $matchedGroups++;
                $lexical += $groupScore;
            }
        }
        $pid = (int)($product['product_id'] ?? $product['id'] ?? 0);
        $inIndex = isset($indexScores[$pid]) || isset($semanticScores[$pid]);
        $groupCount = count($intent['groups']);
        $requiredGroups = $groupCount <= 2 ? $groupCount : (int)ceil($groupCount * 0.6);
        if ($matchedGroups < max(1, $requiredGroups) && !$inIndex) continue;
        if (strpos($primaryHaystack, $intent['normalized']) !== false) $lexical += 35.0;
        elseif (strpos($detailHaystack, $intent['normalized']) !== false) $lexical += 12.0;
        if (isset($indexScores[$pid])) $lexical += min(60.0, (float)$indexScores[$pid]);
        if (isset($semanticScores[$pid])) $lexical += $semCfg['weight'] * $semanticScores[$pid];
        if ($lexical <= 0) continue;
        // Le stock est relu dans la table principale : un produit épuisé n'est exclu que si le client le demande.
        if ($inStockOnly && (int)($product['stock'] ?? 1) <= 0) continue;
        $productCategory = shr_s($product['category'] ?? '');
        if ($productCategory !== '' && !in_array($productCategory, $availableCategories, true)) {
            $availableCategories[] = $productCategory;
        }
        if ($normalizedCategory !== '' && ss_normalize($productCategory) !== $normalizedCategory) continue;
        // Pertinence du texte d'abord ; la popularité / personnalisation ne départage que des produits aussi pertinents.
        $product['_textScore'] = round($lexical, 2);
        $product['_usd'] = $toUsd($product);
        // Départage des produits aussi pertinents : goûts du client d'abord (catégories, boutiques, budget), puis contexte.
        $product['_searchScore'] = $lexical + max(-4.0, min(8.0, (float)($product['_personal'] ?? 0) / 5.0)) + min(3.0, max(0.0, (float)($product['_context'] ?? 0)) / 20.0)
            + (float)($product['_quality'] ?? 50) / 20.0; // fiche complète : jusqu'à +5 à pertinence égale
        if ($minPrice !== null || $maxPriceFilter !== null) {
            $cur = strtoupper(shr_s($product['currency'] ?? 'CDF'));
            if (!isset($fx[$cur])) $cur = 'CDF';
            $inChosen = ((float)($product['priceValue'] ?? 0) / $fx[$cur]) * $fx[$priceCurrency];
            if ($minPrice !== null && $inChosen < $minPrice) continue;
            if ($maxPriceFilter !== null && $inChosen > $maxPriceFilter) continue;
        }
        $ranked[] = $product;
    }

    // Tailles réellement disponibles parmi les résultats (une seule requête), puis filtre éventuel.
    $availableSizes = [];
    if ($ranked) {
        try {
            $ids = array_values(array_unique(array_map(static fn($p) => (int)($p['product_id'] ?? $p['id'] ?? 0), $ranked)));
            $ids = array_values(array_filter($ids));
            if ($ids) {
                $marks = implode(',', array_fill(0, count($ids), '?'));
                $st = $pdo->prepare("SELECT ps.p_id, s.size_name FROM tbl_product_size ps INNER JOIN tbl_size s ON s.size_id = ps.size_id WHERE ps.p_id IN ($marks)");
                $st->execute($ids);
                $sizesByProduct = [];
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                    $label = shr_s($row['size_name']);
                    if ($label === '') continue;
                    $sizesByProduct[(int)$row['p_id']][ss_normalize($label)] = true;
                    $availableSizes[ss_normalize($label)] = $label;
                }
                if ($sizeFilter !== '') {
                    $ranked = array_values(array_filter($ranked, static fn($p) => isset($sizesByProduct[(int)($p['product_id'] ?? $p['id'] ?? 0)][$sizeFilter])));
                }
            }
        } catch (Throwable $e) { /* tailles facultatives */ }
    }
    $availableSizes = array_values($availableSizes);
    sort($availableSizes, SORT_NATURAL | SORT_FLAG_CASE);
    usort($ranked, static function (array $a, array $b) use ($requestedSort, $cheapIntent): int {
        if ($requestedSort === 'price_asc') {
            $comparison = ((float)($a['_usd'] ?? 0)) <=> ((float)($b['_usd'] ?? 0));
        } elseif ($requestedSort === 'price_desc') {
            $comparison = ((float)($b['_usd'] ?? 0)) <=> ((float)($a['_usd'] ?? 0));
        } elseif ($requestedSort === 'rating') {
            $comparison = ((float)($b['rating'] ?? 0)) <=> ((float)($a['rating'] ?? 0));
        } else {
            // Pertinence : par paliers de texte ; « pas cher » classe ensuite le moins cher en premier.
            $comparison = ((int)floor(((float)($b['_textScore'] ?? 0)) / 10)) <=> ((int)floor(((float)($a['_textScore'] ?? 0)) / 10));
            if ($comparison === 0 && $cheapIntent) $comparison = ((float)($a['_usd'] ?? 0)) <=> ((float)($b['_usd'] ?? 0));
        }
        return $comparison !== 0
            ? $comparison
            : ((float)($b['_searchScore'] ?? 0)) <=> ((float)($a['_searchScore'] ?? 0));
    });
    $totalResults = count($ranked);
    $page = max(1, (int)($_GET['page'] ?? $input['page'] ?? 1));
    $limit = min(50, max(8, (int)($_GET['limit'] ?? $input['limit'] ?? 24)));
    $categories = array_slice($availableCategories, 0, 40);
    $suggestionProducts = array_slice($ranked, 0, 8);
    $ranked = array_slice($ranked, ($page - 1) * $limit, $limit);
    // Champs internes de classement ajoutés par cette version : retirés pour garder le contrat JSON inchangé.
    $ranked = array_map(static function (array $p): array { unset($p['_textScore'], $p['_usd']); return $p; }, $ranked);
    $suggestions = [];
    if (shr_table_exists($pdo, 'nouru_search_queries')) {
        try {
            $identitySql = shr_customer_id() > 0 ? 'cust_id = ?' : 'session_key = ?';
            $identityValue = shr_customer_id() > 0 ? shr_customer_id() : session_id();
            $st = $pdo->prepare("SELECT query_text, COUNT(*) frequency, MAX(created_at) last_at
                                 FROM nouru_search_queries
                                 WHERE $identitySql AND normalized_query LIKE ?
                                 GROUP BY query_text ORDER BY frequency DESC, last_at DESC LIMIT 5");
            $st->execute([$identityValue, '%' . $intent['normalized'] . '%']);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $candidate) {
                $candidate = shr_s($candidate);
                if ($candidate !== '' && !in_array($candidate, $suggestions, true)) $suggestions[] = $candidate;
            }
        } catch (Throwable $e) {}
    }
    foreach ($suggestionProducts as $product) {
        foreach ([$product['title'], $product['category'] ?? '', $product['brandName'] ?? '', $product['boutiqueName'] ?? ''] as $candidate) {
            $candidate = shr_s($candidate);
            if ($candidate !== '' && !in_array($candidate, $suggestions, true)) $suggestions[] = $candidate;
            if (count($suggestions) >= 8) break 2;
        }
    }
    // Journal des recherches (tendances, suggestions populaires, centres d'intérêt). Les tests et évaluations lancés
    // depuis ce poste envoient X-Nouru-No-Log pour ne pas fausser les tendances (accepté seulement en local).
    $noLog = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && !empty($_SERVER['HTTP_X_NOURU_NO_LOG']);
    if (!$noLog && $page === 1 && shr_table_exists($pdo, 'nouru_search_queries')) {
        try {
            $logCity = shr_s($dataset['location']['city'] ?? '');
            $st = $pdo->prepare('INSERT INTO nouru_search_queries (cust_id,session_key,query_text,normalized_query,max_price,results_count,city) VALUES (?,?,?,?,?,?,?)');
            $st->execute([shr_customer_id() ?: null, session_id(), $query, $intent['normalized'], $intent['max_price'], $totalResults, $logCity !== '' ? mb_substr($logCity, 0, 120) : null]);
            nouru_search_touch_stamp('queries'); // tendances et suggestions populaires à jour immédiatement
        } catch (Throwable $e) {}
    }
    echo json_encode([
        'success' => true,
        'query' => $query,
        'intent' => ['tokens' => $intent['tokens'], 'groups' => $intent['groups'], 'maxPrice' => $intent['max_price']],
        'suggestions' => $suggestions,
        'categories' => $categories,
        'sizes' => array_slice($availableSizes, 0, 24),
        'search' => $searchMeta,
        'products' => $ranked,
        'total_results' => $totalResults,
        'page' => $page,
        'limit' => $limit,
        'sort' => $requestedSort,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('api_smart_search: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'server_error', 'suggestions' => [], 'products' => []]);
}
