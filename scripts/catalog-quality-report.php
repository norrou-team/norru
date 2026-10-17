<?php
declare(strict_types=1);

/**
 * Rapport de qualité du catalogue (LECTURE SEULE) : fiches à compléter par les vendeurs ou l'administrateur.
 *
 *   php nouru_/app/scripts/catalog-quality-report.php
 *
 * Source : colonnes quality_score / quality_flags de l'index (calculées à chaque indexation).
 * Sortie : storage/reports/catalog-quality-AAAAMMJJ.csv (séparateur « ; », ouvrable dans Excel) + résumé à l'écran.
 * Aucune donnée n'est modifiée : les prix, noms et photos appartiennent aux vendeurs.
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_product_search.php';

if (!nouru_search_column_exists($pdo, 'nouru_product_search_index', 'quality_flags')) {
    fwrite(STDERR, "Migration manquante : api_php/migrations/2026_10_13_search_index_quality.sql\n");
    exit(2);
}

$labels = [
    'photo_absente' => 'Aucune photo principale : en ajouter une',
    'photo_introuvable' => 'Photo enregistrée mais fichier introuvable sur le serveur : la publier à nouveau',
    'prix_suspect' => 'Prix inférieur à 0,50 USD : vérifier le prix et la devise (saisie de test ?)',
    'nom_non_descriptif' => 'Nom non descriptif (« Hgh », « Nouveau »…) : donner le vrai nom du produit',
    'sans_description' => 'Pas de description : ajouter au moins une phrase',
    'sans_categorie' => 'Aucune catégorie : la choisir',
];

$rows = $pdo->query("SELECT i.product_id, i.boutique_name, i.display_title, i.price_value, i.currency, i.price_usd, i.is_public,
                            i.quality_score, i.quality_flags, b.actif AS boutique_validee
                     FROM nouru_product_search_index i
                     LEFT JOIN tbl_boutiques b ON b.id = i.boutique_id
                     WHERE i.quality_flags <> ''
                     ORDER BY i.is_public DESC, i.quality_score ASC, i.product_id")->fetchAll(PDO::FETCH_ASSOC);

$dir = dirname(__DIR__) . '/storage/reports';
if (!is_dir($dir)) mkdir($dir, 0775, true);
$file = $dir . '/catalog-quality-' . date('Ymd') . '.csv';
$fh = fopen($file, 'w');
fwrite($fh, "\xEF\xBB\xBF");
fputcsv($fh, ['product_id', 'boutique', 'produit', 'prix', 'devise', 'prix_usd', 'visible', 'score_qualite', 'problemes', 'a_faire'], ';');
$byFlag = [];
$byShop = [];
foreach ($rows as $r) {
    $flags = array_values(array_filter(explode(',', (string)$r['quality_flags'])));
    foreach ($flags as $f) $byFlag[$f] = ($byFlag[$f] ?? 0) + 1;
    if ((int)$r['is_public'] === 1) $byShop[(string)$r['boutique_name']] = ($byShop[(string)$r['boutique_name']] ?? 0) + 1;
    fputcsv($fh, [
        $r['product_id'], $r['boutique_name'], $r['display_title'], $r['price_value'], $r['currency'], $r['price_usd'],
        (int)$r['is_public'] === 1 ? 'oui' : 'non', $r['quality_score'], implode(', ', $flags),
        implode(' | ', array_map(static fn($f) => $labels[$f] ?? $f, $flags)),
    ], ';');
}
fclose($fh);

$total = (int)$pdo->query('SELECT COUNT(*) FROM nouru_product_search_index')->fetchColumn();
$public = (int)$pdo->query('SELECT COUNT(*) FROM nouru_product_search_index WHERE is_public = 1')->fetchColumn();
$avg = (float)$pdo->query('SELECT AVG(quality_score) FROM nouru_product_search_index WHERE is_public = 1')->fetchColumn();
echo "Fiches : $total (dont $public visibles) — qualité moyenne des fiches visibles : " . round($avg) . " / 100\n";
echo count($rows) . " fiche(s) à corriger :\n";
arsort($byFlag);
foreach ($byFlag as $f => $n) echo '  ' . str_pad((string)$n, 4, ' ', STR_PAD_LEFT) . '  ' . ($labels[$f] ?? $f) . "\n";
arsort($byShop);
echo "Boutiques concernées (fiches visibles) : " . implode(', ', array_map(static fn($s, $n) => "$s ($n)", array_keys($byShop), $byShop)) . "\n";

// Boutiques dont le type déclaré ne correspond à aucune catégorie vendue.
$typeJoin = nouru_search_table_exists($pdo, 'type_boutique');
if ($typeJoin) {
    $mismatch = [];
    $st = $pdo->query("SELECT b.id, b.nom_boutique, tb.type_boutique_nom,
                              GROUP_CONCAT(DISTINCT t.tcat_name SEPARATOR ' | ') AS vendu
                       FROM tbl_boutiques b
                       JOIN type_boutique tb ON tb.id = b.type_boutique
                       JOIN nouru_product_search_index i ON i.boutique_id = b.id AND i.is_public = 1
                       JOIN tbl_top_category t ON t.tcat_id = i.tcat_id
                       WHERE b.actif = 1 GROUP BY b.id, b.nom_boutique, tb.type_boutique_nom");
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $typeWords = array_filter(explode(' ', nouru_search_fold((string)$r['type_boutique_nom'])), static fn($w) => strlen($w) >= 4);
        $sold = nouru_search_fold((string)$r['vendu']);
        $match = false;
        foreach ($typeWords as $w) if (strpos($sold, substr($w, 0, 4)) !== false) { $match = true; break; } // racine : « automobile » ≈ « auto »
        if (!$match) $mismatch[] = "{$r['nom_boutique']} : déclarée « {$r['type_boutique_nom']} », vend « {$r['vendu']} »";
    }
    if ($mismatch) {
        echo "Type de boutique incohérent avec les produits vendus (l'autocomplétion affiche déjà les catégories réelles) :\n";
        foreach ($mismatch as $m) echo "  - $m\n";
    }
}
echo "Rapport détaillé : $file\n";
