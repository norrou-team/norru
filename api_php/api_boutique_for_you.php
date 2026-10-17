<?php
/**
 * Page boutique : sélection « Pour vous » PROPRE À CHAQUE CLIENT, parmi les produits en ligne de la boutique.
 *
 *   GET ?boutique_id=65[&limit=12]
 *
 * Même moteur que l'accueil (_recommendation_engine.php › shr_products) restreint à la boutique :
 * produits vus et ajoutés au panier, recherches, catégories et marques préférées, budget habituel,
 * ressemblance visuelle (service CLIP) avec les articles vus, tendances et notes. Une petite variation
 * propre au client et au jour évite que tout le monde voie le même ordre.
 * Sans historique : les produits qui se vendent et plaisent le plus dans la boutique.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_boutique_for_you');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Cache-Control: private, max-age=60');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';
require_once __DIR__ . '/_ai_service.php';

function bfy_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $boutiqueId = (int)($_GET['boutique_id'] ?? 0);
    $limit = min(24, max(4, (int)($_GET['limit'] ?? 12)));
    if ($boutiqueId <= 0) bfy_json(['success' => false, 'error' => 'boutique_id requis'], 422);

    $st = $pdo->prepare('SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
    $st->execute([$boutiqueId]);
    $shopName = (string)($st->fetchColumn() ?: '');
    if ($shopName === '') bfy_json(['success' => false, 'error' => 'Boutique introuvable'], 404);

    $online = [];
    if (shr_column_exists($pdo, 'tbl_product', 'p_is_active')) $online[] = 'p_is_active = 1';
    if (shr_column_exists($pdo, 'tbl_product', 'actif')) $online[] = 'actif = 1';
    $ids = $pdo->prepare('SELECT p_id FROM tbl_product WHERE nom_boutique = ?' . ($online ? ' AND (' . implode(' OR ', $online) . ')' : '') . ' ORDER BY p_id DESC LIMIT 400');
    $ids->execute([$shopName]);
    $productIds = array_map('intval', $ids->fetchAll(PDO::FETCH_COLUMN) ?: []);
    if (!$productIds) bfy_json(['success' => true, 'personalized' => false, 'title' => 'Sélection de la boutique', 'items' => []]);

    $customerId = shr_customer_id();
    $sessionKey = session_id();
    $location = shr_user_location($pdo, $customerId, $sessionKey, []);
    $behavior = shr_user_behavior($pdo, $customerId, $sessionKey);
    $dataset = shr_products($pdo, $customerId, '', count($productIds), $location, $behavior, $productIds);
    $products = array_values(array_filter($dataset['products'], static fn($p) => (int)($p['stock'] ?? 0) > 0));

    $hasHistory = ($behavior['signalCount'] ?? 0) > 0 || !empty($dataset['analytics']['recent']);
    $personalized = $hasHistory && count(array_filter($products, static fn($p) => (float)($p['_personal'] ?? 0) > 0)) > 0;
    $seed = shr_personal_seed($customerId, $sessionKey);
    usort($products, static function (array $a, array $b) use ($seed, $personalized): int {
        $key = static function (array $p) use ($seed, $personalized): float {
            $bought = !empty($p['_bought']) ? -40.0 : 0.0; // déjà acheté : moins prioritaire
            return ($personalized ? max(0.0, (float)($p['_personal'] ?? 0)) * 2.2 : 0.0)
                + (float)($p['_score'] ?? 0)
                + (float)($p['_conversion'] ?? 0) * 0.5
                + (float)($p['_quality'] ?? 50) / 25
                + $bought
                + (crc32($seed . '|' . $p['id']) % 100) / 40; // variation propre au client et au jour
        };
        return $key($b) <=> $key($a);
    });
    $items = array_slice($products, 0, $limit);
    foreach ($items as &$item) {
        if (!$personalized) {
            $item['recommendationReason'] = (int)($item['soldCount30d'] ?? 0) > 0 ? 'Parmi les plus vendus' : ((float)($item['rating'] ?? 0) >= 4 ? 'Très bien noté' : 'Sélection de la boutique');
        }
    }
    unset($item);

    bfy_json([
        'success' => true,
        'personalized' => $personalized,
        'title' => $personalized ? 'Pour vous dans cette boutique' : 'Les plus appréciés',
        'items' => shr_public_items($items),
    ]);
} catch (Throwable $e) {
    error_log('api_boutique_for_you: ' . $e->getMessage());
    bfy_json(['success' => false, 'error' => 'server_error'], 500);
}
