<?php
/**
 * ajax_categories_children.php
 * Renvoie les enfants directs d'une catégorie (pour cascade UI).
 *
 * Entrée (GET) :
 *   - parent_id (int)         : id du nœud parent
 *   - type_boutique_id (int)  : OPTIONNEL — sécurise que le parent reste dans
 *                               un sous-arbre autorisé pour ce type de boutique.
 * Sortie JSON :
 *   { success: true, parent: {...}, rows: [ { id, nom, slug, is_leaf, has_children } ] }
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$parent_id        = isset($_GET['parent_id'])        ? (int)$_GET['parent_id']        : 0;
$type_boutique_id = isset($_GET['type_boutique_id']) ? (int)$_GET['type_boutique_id'] : 0;

if (!$parent_id) {
    echo json_encode(['success' => false, 'error' => 'missing_parent_id']);
    exit;
}

try {
    // 1) Vérification (optionnelle mais recommandée) que le parent appartient
    //    à un sous-arbre autorisé pour ce type_boutique. On remonte la chaîne
    //    parent_id et on cherche une racine présente dans type_boutique_categories.
    if ($type_boutique_id) {
        $check = $pdo->prepare("
            WITH RECURSIVE chain AS (
                SELECT id, parent_id FROM categories WHERE id = :pid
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
        $check->execute([':pid' => $parent_id, ':tid' => $type_boutique_id]);
        if (!$check->fetchColumn()) {
            echo json_encode(['success' => false, 'error' => 'parent_not_authorized']);
            exit;
        }
    }

    // 2) Métadonnées du parent (pour breadcrumb côté UI)
    $stmtParent = $pdo->prepare("SELECT id, parent_id, nom, slug, niveau, is_leaf FROM categories WHERE id = ? LIMIT 1");
    $stmtParent->execute([$parent_id]);
    $parent = $stmtParent->fetch(PDO::FETCH_ASSOC);
    if (!$parent) {
        echo json_encode(['success' => false, 'error' => 'parent_not_found']);
        exit;
    }
    $parent['id']        = (int)$parent['id'];
    $parent['parent_id'] = $parent['parent_id'] !== null ? (int)$parent['parent_id'] : null;
    $parent['niveau']    = (int)$parent['niveau'];
    $parent['is_leaf']   = (int)$parent['is_leaf'] === 1;

    // 3) Enfants directs
    $sql = "
        SELECT
            c.id,
            c.nom,
            c.slug,
            c.niveau,
            c.is_leaf,
            (SELECT COUNT(*) FROM categories ch WHERE ch.parent_id = c.id AND ch.actif = 1) AS children_count
        FROM categories c
        WHERE c.parent_id = :pid AND c.actif = 1
        ORDER BY c.ordre ASC, c.nom ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pid' => $parent_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']           = (int)$r['id'];
        $r['niveau']       = (int)$r['niveau'];
        $r['is_leaf']      = (int)$r['is_leaf'] === 1;
        $r['has_children'] = (int)$r['children_count'] > 0;
        unset($r['children_count']);
    }

    echo json_encode(['success' => true, 'parent' => $parent, 'rows' => $rows]);
} catch (Exception $e) {
    error_log('ajax_categories_children error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'server_error']);
}
