<?php
declare(strict_types=1);

/**
 * (Ré)indexation des produits pour la recherche.
 *
 *   php search-index-rebuild.php --dry-run     construit les documents sans rien écrire (comptage, erreurs)
 *   php search-index-rebuild.php               indexe tous les produits (idempotent)
 *   php search-index-rebuild.php --product=83  un seul produit
 *   php search-index-rebuild.php --verify      compare produits ↔ index (lecture seule)
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_product_search.php';

if (!nouru_search_ready($pdo)) { fwrite(STDERR, "Migration absente : php nouru_/app/scripts/apply-search-migration.php\n"); exit(2); }
$dry = in_array('--dry-run', $argv, true);
$verify = in_array('--verify', $argv, true);
$only = 0;
foreach ($argv as $a) if (preg_match('/^--product=(\d+)$/', $a, $m)) $only = (int)$m[1];

if ($verify) {
    $q = static fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
    $products = $q('SELECT COUNT(*) FROM tbl_product');
    $indexed = $q('SELECT COUNT(*) FROM nouru_product_search_index');
    $missing = $q('SELECT COUNT(*) FROM tbl_product p LEFT JOIN nouru_product_search_index i ON i.product_id = p.p_id WHERE i.product_id IS NULL');
    $orphans = $q('SELECT COUNT(*) FROM nouru_product_search_index i LEFT JOIN tbl_product p ON p.p_id = i.product_id WHERE p.p_id IS NULL');
    $visMismatch = $q('SELECT COUNT(*) FROM tbl_product p JOIN nouru_product_search_index i ON i.product_id = p.p_id WHERE i.is_public <> IF((p.p_is_active = 1 OR p.actif = 1) AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0), 1, 0)');
    $failed = $q("SELECT COUNT(*) FROM nouru_product_search_index WHERE status IN ('failed','stale')");
    $queued = $q("SELECT COUNT(*) FROM tbl_ai_jobs WHERE job_type = 'search_index' AND status IN ('queued','retry','processing')");
    echo "Produits : $products | indexés : $indexed | non indexés : $missing | index orphelins : $orphans\n";
    echo "Visibilité différente : $visMismatch | en échec/périmés : $failed | jobs en attente : $queued\n";
    exit(($missing + $orphans + $visMismatch) === 0 ? 0 : 1);
}

$ids = $only > 0 ? [$only] : array_map('intval', $pdo->query('SELECT p_id FROM tbl_product ORDER BY p_id')->fetchAll(PDO::FETCH_COLUMN));
$ok = 0; $errors = 0; $public = 0;
foreach ($ids as $id) {
    try {
        if ($dry) {
            $doc = nouru_search_build_document($pdo, $id);
            if ($doc === null) throw new RuntimeException('produit introuvable');
            $public += $doc['is_public'];
        } else {
            nouru_search_index_product($pdo, $id, false);
        }
        $ok++;
    } catch (Throwable $e) {
        $errors++;
        echo "  ! produit $id : " . $e->getMessage() . "\n";
    }
}
echo ($dry ? '[simulation] ' : '') . count($ids) . " produit(s) : $ok traité(s), $errors erreur(s)" . ($dry ? ", $public public(s)" : '') . "\n";
exit($errors === 0 ? 0 : 1);
