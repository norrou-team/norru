<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
/**
 * GET ?since_id=N  → changements de visibilité des produits depuis N (public, léger).
 * since_id=0 renvoie seulement le dernier identifiant (point de départ du client).
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_catalog_sync.php';

try {
    catalog_sync_ensure($pdo);
    $since = max(0, (int)($_GET['since_id'] ?? 0));
    $last = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM nouru_catalog_changes')->fetchColumn();
    if ($since <= 0) {
        echo json_encode(['success' => true, 'last_id' => $last, 'changes' => []]);
        exit;
    }
    $st = $pdo->prepare('SELECT id, product_id, boutique_id, active FROM nouru_catalog_changes WHERE id > ? ORDER BY id ASC LIMIT 300');
    $st->execute([$since]);
    $rows = array_map(static fn($r) => ['id' => (int)$r['id'], 'product_id' => (int)$r['product_id'], 'boutique_id' => $r['boutique_id'] !== null ? (int)$r['boutique_id'] : null, 'active' => (int)$r['active'] === 1], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    echo json_encode(['success' => true, 'last_id' => $rows ? end($rows)['id'] : max($last, $since), 'changes' => $rows]);
} catch (Throwable $e) {
    error_log('api_catalog_changes: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
