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

function ss_normalize(string $value): string {
    $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = mb_strtolower(trim($value), 'UTF-8');
    if (class_exists('Transliterator')) {
        $tr = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
        if ($tr) $value = (string)$tr->transliterate($value);
    }
    return trim((string)preg_replace('/[^a-z0-9]+/', ' ', $value));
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
    $dataset = shr_products($pdo, shr_customer_id(), '', 400);
    $ranked = [];
    $availableCategories = [];
    foreach ($dataset['products'] as $product) {
        if ($intent['max_price'] !== null && (float)($product['priceValue'] ?? 0) > (float)$intent['max_price']) continue;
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
        $groupCount = count($intent['groups']);
        $requiredGroups = $groupCount <= 2 ? $groupCount : (int)ceil($groupCount * 0.6);
        if ($matchedGroups < max(1, $requiredGroups)) continue;
        if (strpos($primaryHaystack, $intent['normalized']) !== false) $lexical += 35.0;
        elseif (strpos($detailHaystack, $intent['normalized']) !== false) $lexical += 12.0;
        if ($lexical <= 0) continue;
        $productCategory = shr_s($product['category'] ?? '');
        if ($productCategory !== '' && !in_array($productCategory, $availableCategories, true)) {
            $availableCategories[] = $productCategory;
        }
        if ($normalizedCategory !== '' && ss_normalize($productCategory) !== $normalizedCategory) continue;
        $product['_searchScore'] = $lexical + (float)($product['_score'] ?? 0);
        $ranked[] = $product;
    }
    usort($ranked, static function (array $a, array $b) use ($requestedSort): int {
        if ($requestedSort === 'price_asc') {
            $comparison = ((float)($a['priceValue'] ?? 0)) <=> ((float)($b['priceValue'] ?? 0));
        } elseif ($requestedSort === 'price_desc') {
            $comparison = ((float)($b['priceValue'] ?? 0)) <=> ((float)($a['priceValue'] ?? 0));
        } elseif ($requestedSort === 'rating') {
            $comparison = ((float)($b['rating'] ?? 0)) <=> ((float)($a['rating'] ?? 0));
        } else {
            $comparison = 0;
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
    if (shr_table_exists($pdo, 'nouru_search_queries')) {
        try {
            $st = $pdo->prepare('INSERT INTO nouru_search_queries (cust_id,session_key,query_text,normalized_query,max_price,results_count) VALUES (?,?,?,?,?,?)');
            $st->execute([shr_customer_id() ?: null, session_id(), $query, $intent['normalized'], $intent['max_price'], $totalResults]);
        } catch (Throwable $e) {}
    }
    echo json_encode([
        'success' => true,
        'query' => $query,
        'intent' => ['tokens' => $intent['tokens'], 'groups' => $intent['groups'], 'maxPrice' => $intent['max_price']],
        'suggestions' => $suggestions,
        'categories' => $categories,
        'products' => $ranked,
        'total_results' => $totalResults,
        'page' => $page,
        'limit' => $limit,
        'sort' => $requestedSort,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('api_smart_search: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'server_error', 'suggestions' => [], 'products' => []]);
}
