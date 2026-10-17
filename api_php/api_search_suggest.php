<?php
/**
 * NOURU — Autocomplétion de la recherche (appelée à chaque lettre tapée).
 *
 * GET ?q=<texte en cours de frappe>[&city=<ville>]
 *   suggestions : complétions de requête tirées des VRAIS titres de produits publics, des recherches populaires
 *                 (nettoyées des frappes partielles) et des synonymes ; jamais une suggestion sans produit.
 *                 Contexte « dans <catégorie> » quand une catégorie domine les produits de la suggestion.
 *   boutiques   : boutiques validées dont le nom correspond, ou qui vendent beaucoup de produits correspondants.
 *   products    : 6 produits (photo, prix) trouvés par l'index, le dernier mot étant traité comme un préfixe.
 *   trends      : recherches populaires des 30 derniers jours (dans la ville du client si on en a les données).
 *
 * Lecture seule : cette API n'écrit RIEN (la recherche validée est journalisée par api_smart_search.php).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_search_suggest');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid) && preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', trim($sid))) session_id(trim($sid));
if (session_status() === PHP_SESSION_NONE) session_start();
// La session ne sert qu'à lire : on la libère tout de suite pour ne pas bloquer les requêtes parallèles du même client.
$sessionKey = session_id();
session_write_close();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_recommendation_engine.php';
require_once __DIR__ . '/_product_search.php';
require_once __DIR__ . '/_search_suggest.php';

try {
    $t0 = microtime(true);
    $q = shr_s($_GET['q'] ?? '');
    if ($q !== '' && !mb_check_encoding($q, 'UTF-8')) $q = mb_convert_encoding($q, 'UTF-8', 'Windows-1252');
    $q = mb_substr($q, 0, 80);
    $customerId = shr_customer_id();
    $city = shr_s($_GET['city'] ?? '');
    if ($city === '') $city = shr_s(shr_user_location($pdo, $customerId, $sessionKey)['city'] ?? '');

    $result = nouru_suggest($pdo, $q, [
        'customer_id' => $customerId,
        'session_key' => $sessionKey,
        'city' => $city,
        'products' => max(0, min(12, (int)($_GET['products'] ?? 6))),
    ]);
    // Champ vide : page de recherche personnalisée (vus récemment, ses catégories, sélection pour lui).
    // Ouverture de la recherche : le contenu « Pour vous » relance tout le moteur de recommandation (≈ 1 s).
    // Gardé 60 s par client (et recalculé dès que le catalogue change) : l'ouverture devient instantanée.
    if (trim($q) === '') {
        $who = $customerId > 0 ? 'c' . $customerId : 's' . substr(md5($sessionKey), 0, 12);
        $result['forYou'] = nouru_suggest_cache('foryou_' . nouru_suggest_db_tag($pdo) . '_' . $who . '_' . substr(md5($city), 0, 6), 60,
            static fn() => nouru_suggest_for_you($pdo, $customerId, $sessionKey, $city), ['index']);
    }
    $result['took_ms'] = (int)round((microtime(true) - $t0) * 1000);
    echo json_encode(['success' => true] + $result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('api_search_suggest: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'server_error', 'suggestions' => [], 'boutiques' => [], 'products' => [], 'trends' => []]);
}
