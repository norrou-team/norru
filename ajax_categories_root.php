<?php
/**
 * ajax_categories_root.php
 * Renvoie les racines de catégories autorisées pour un type_boutique donné.
 *
 * Entrée (GET) :
 *   - type_boutique_id (int)  OU  boutique_id (int)
 * Sortie JSON :
 *   { success: true, rows: [ { id, nom, slug, has_children } ] }
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$type_boutique_id = isset($_GET['type_boutique_id']) ? (int)$_GET['type_boutique_id'] : 0;
$boutique_id      = isset($_GET['boutique_id'])      ? (int)$_GET['boutique_id']      : 0;

try {
    // Si on n'a que boutique_id, on tente de résoudre le type via la table boutique.
    if (!$type_boutique_id && $boutique_id) {
        // tbl_boutiques.type_boutique est un VARCHAR mais contient l'id (string).
        $stmt = $pdo->prepare("SELECT type_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
        $stmt->execute([$boutique_id]);
        $type_boutique_id = (int)($stmt->fetchColumn() ?: 0);
    }

    if (!$type_boutique_id) {
        echo json_encode(['success' => false, 'error' => 'missing_type_boutique_id']);
        exit;
    }

    // Racines autorisées + flag has_children (pour savoir si on doit afficher la flèche)
    $sql = "
        SELECT
            c.id,
            c.nom,
            c.slug,
            c.is_leaf,
            (SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id AND ch.actif = 1) AS children_count
        FROM categories c
        INNER JOIN type_boutique_categories tbc ON tbc.category_id = c.id
        WHERE tbc.type_boutique_id = :tid
          AND c.actif = 1
        ORDER BY c.ordre ASC, c.nom ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':tid' => $type_boutique_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']            = (int)$r['id'];
        $r['is_leaf']       = (int)$r['is_leaf'] === 1;
        $r['has_children']  = (int)$r['children_count'] > 0;
        unset($r['children_count']);
    }

    echo json_encode(['success' => true, 'type_boutique_id' => $type_boutique_id, 'rows' => $rows]);
} catch (Exception $e) {
    error_log('ajax_categories_root error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
