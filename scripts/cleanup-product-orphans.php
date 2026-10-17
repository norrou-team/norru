<?php
declare(strict_types=1);

/**
 * Lignes rattachées à un produit qui n'existe plus dans tbl_product (aucune clé étrangère ne les retire).
 *
 *   php cleanup-product-orphans.php
 *        SIMULATION (par défaut, lecture seule) : nombre de lignes par table et critère utilisé
 *   php cleanup-product-orphans.php --apply --backup=<fichier.sql>
 *        suppression, UNIQUEMENT si la sauvegarde indiquée existe, date de moins de 24 h et contient tbl_product
 *
 * Jamais concernées : commandes (tbl_order), paiements, transactions, retours, avis, activité des lives,
 * favoris et historiques — ils gardent la trace d'un produit même supprimé.
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

$apply = in_array('--apply', $argv, true);
$backup = '';
foreach ($argv as $a) if (strncmp($a, '--backup=', 9) === 0) $backup = substr($a, 9);

// Tables purement « descriptives » d'un produit : sans produit, ces lignes n'ont plus d'usage (aucune réassociation
// possible : l'identifiant du produit supprimé n'est jamais réutilisé, la clé est AUTO_INCREMENT).
$targets = [
    ['tbl_product_photo', 'p_id', 'photo de galerie'],
    ['tbl_product_size', 'p_id', 'taille proposée'],
    ['tbl_product_color', 'p_id', 'couleur proposée'],
    ['tbl_product_attributes', 'p_id', 'attribut (IA)'],
    ['tbl_product_vectors', 'p_id', 'vecteur MiniLM (ancienne recherche web)'],
    ['tbl_product_embeddings', 'product_id', 'vecteur CLIP (service IA)'],
    ['tbl_product_ai_metadata', 'product_id', 'métadonnées IA'],
    ['nouru_product_similarity', 'product_id', 'similarité calculée'],
    ['nouru_product_search_index', 'product_id', 'index de recherche'],
];
$neverTouched = ['tbl_order', 'tbl_payment', 'tbl_payment_boutique', 'nouru_order_reservations', 'nouru_return_requests', 'tbl_rating', 'nouru_live_activity', 'nouru_live_products', 'tbl_wishlist'];

if ($apply) {
    $ok = $backup !== '' && is_file($backup) && filesize($backup) > 100000 && (time() - filemtime($backup)) < 86400;
    if ($ok) {
        $fh = fopen($backup, 'r');
        $head = (string)fread($fh, 4 * 1024 * 1024);
        fclose($fh);
        $ok = stripos($head, 'CREATE TABLE `tbl_product`') !== false || stripos((string)@file_get_contents($backup, false, null, 0, 40 * 1024 * 1024), 'CREATE TABLE `tbl_product`') !== false;
    }
    if (!$ok) {
        fwrite(STDERR, "Sauvegarde non vérifiée. Faites d'abord : mysqldump -uroot --single-transaction --routines --triggers kimrah > sauvegarde.sql\n"
            . "puis relancez avec --apply --backup=sauvegarde.sql (fichier de moins de 24 h contenant tbl_product).\n");
        exit(2);
    }
}

echo $apply ? "MODE SUPPRESSION (sauvegarde vérifiée : $backup)\n" : "SIMULATION — aucune écriture\n";
echo "Critère : ligne dont l'identifiant de produit n'existe plus dans tbl_product (LEFT JOIN … WHERE p.p_id IS NULL).\n\n";
$total = 0;
foreach ($targets as [$table, $col, $role]) {
    if (!$pdo->query("SHOW TABLES LIKE '$table'")->fetchColumn()) continue;
    $n = (int)$pdo->query("SELECT COUNT(*) FROM `$table` t LEFT JOIN tbl_product p ON p.p_id = t.`$col` WHERE p.p_id IS NULL")->fetchColumn();
    $ids = $n > 0 ? $pdo->query("SELECT GROUP_CONCAT(DISTINCT t.`$col` ORDER BY t.`$col`) FROM `$table` t LEFT JOIN tbl_product p ON p.p_id = t.`$col` WHERE p.p_id IS NULL")->fetchColumn() : '';
    echo str_pad($table, 30) . str_pad((string)$n, 6) . " ligne(s) — $role" . ($n ? ' — produits absents : ' . mb_substr((string)$ids, 0, 80) : '') . "\n";
    $total += $n;
    if ($apply && $n > 0) $pdo->exec("DELETE t FROM `$table` t LEFT JOIN tbl_product p ON p.p_id = t.`$col` WHERE p.p_id IS NULL");
}
echo "\nTotal : $total ligne(s)" . ($apply ? ' supprimée(s)' : ' concernée(s)') . "\n";
echo 'Jamais touchées (historiques) : ' . implode(', ', $neverTouched) . "\n";
