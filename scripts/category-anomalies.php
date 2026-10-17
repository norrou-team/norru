<?php
declare(strict_types=1);

/**
 * Produits probablement mal classés — rapport, puis correction UNIQUEMENT de ce qu'un administrateur a validé.
 *
 *   php category-anomalies.php                              SIMULATION (lecture seule) : rapport CSV + résumé
 *   php category-anomalies.php --apply=rapport.csv --backup-verified
 *        applique seulement les lignes dont la colonne « valide » vaut oui / 1 ; journal des anciennes valeurs écrit
 *   php category-anomalies.php --rollback=journal.json --backup-verified   remet les anciennes catégories
 *
 * Les suggestions viennent de règles explicites sur le NOM du produit (pas de reclassement automatique) ; les cas
 * ambigus sont marqués « à décider ». Les commandes et historiques ne sont pas touchés (ils ne référencent pas la catégorie).
 */
require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_product_search.php';

$opts = [];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) $opts[$m[1]] = $m[2] ?? true; }
$reportDir = dirname(__DIR__) . '/storage/reports';
if (!is_dir($reportDir)) @mkdir($reportDir, 0775, true);

/** Règles : motif sur le nom normalisé → catégories finales attendues (ecat_id) et confiance si une seule cible. */
$rules = [
    // Ordre important : la première règle qui correspond l'emporte (« Smart Watch for iPhone » est une montre).
    ['/\b(smart ?watch|montre connectee|amazfit)\b/', [28], 'montre connectée dans le nom'],
    ['/\b(tote|bag|backpack|sacoche|housse)\b/', [8, 70], 'sac / housse dans le nom (prioritaire sur « laptop »)'],
    ['/\b(iphone|smartphone|telephone|samsung|galaxy|tecno|infinix|redmi|xiaomi)\b/', [22], 'type téléphone dans le nom'],
    ['/\b(thinkpad|laptop|macbook|ordinateur|pc portable)\b/', [31, 32], 'ordinateur dans le nom'],
    ['/\b(chaussures?|sneakers?|baskets?|souliers?)\b/', [6, 7, 72], 'chaussure dans le nom'],
    ['/\brobes?\b/', [4], 'robe dans le nom'],
    ['/\bjupes?\b/', [5], 'jupe dans le nom'],
    ['/\b(t ?shirts?|tee ?shirts?|polo)\b/', [1], 't-shirt / polo dans le nom'],
    ['/\b(chemises?)\b/', [2], 'chemise dans le nom'],
    ['/\b(pantalons?|jeans?|jogger)\b/', [3], 'pantalon dans le nom'],
    ['/\bsacs?\b/', [8, 70], 'sac dans le nom'],
    ['/\bmontres?\b/', [10, 28], 'montre dans le nom'],
    ['/\b(voitures?|suv)\b/', [81, 82], 'voiture dans le nom'],
    ['/\bcanapes?\b/', [41], 'canapé dans le nom'],
    ['/\btables?\b/', [42], 'table dans le nom'],
    ['/\brideaux?\b/', [43], 'rideaux dans le nom'],
    ['/\blampes?\b/', [49], 'lampe dans le nom'],
    ['/\bthermometres?\b/', [], 'thermomètre : aucune catégorie adaptée dans l’arbre actuel'],
    ['/\b(soutiens? gorge)\b/', [], 'lingerie : aucune catégorie adaptée dans l’arbre actuel'],
    ['/\btablettes?\b/', [], 'tablette : aucune catégorie « Tablettes » dans l’arbre actuel'],
];

$cats = [];
foreach ($pdo->query('SELECT e.ecat_id, e.ecat_name, m.mcat_id, m.mcat_name, t.tcat_id, t.tcat_name FROM tbl_end_category e JOIN tbl_mid_category m ON m.mcat_id = e.mcat_id JOIN tbl_top_category t ON t.tcat_id = m.tcat_id')->fetchAll(PDO::FETCH_ASSOC) as $c) {
    $cats[(int)$c['ecat_id']] = $c;
}
$label = static fn(?array $c) => $c ? "{$c['tcat_name']} > {$c['mcat_name']} > {$c['ecat_name']}" : '(aucune)';

// ── Retour arrière ────────────────────────────────────────────────────────────────────────────────────────────
if (isset($opts['rollback'])) {
    if (empty($opts['backup-verified'])) { fwrite(STDERR, "Ajoutez --backup-verified après avoir vérifié votre sauvegarde.\n"); exit(2); }
    $log = json_decode((string)@file_get_contents((string)$opts['rollback']), true);
    if (!is_array($log)) { fwrite(STDERR, "Journal illisible.\n"); exit(2); }
    $st = $pdo->prepare('UPDATE tbl_product SET tcat_id = ?, mcat_id = ?, ecat_id = ? WHERE p_id = ?');
    foreach ($log as $row) { $st->execute([$row['old']['tcat_id'], $row['old']['mcat_id'], $row['old']['ecat_id'], $row['product_id']]); echo "Rétabli : produit {$row['product_id']}\n"; }
    exit(0);
}

// ── Application des lignes validées ───────────────────────────────────────────────────────────────────────────
if (isset($opts['apply'])) {
    if (empty($opts['backup-verified'])) { fwrite(STDERR, "Ajoutez --backup-verified après avoir vérifié votre sauvegarde (php scripts/backup-mysql.php).\n"); exit(2); }
    $fh = @fopen((string)$opts['apply'], 'r');
    if (!$fh) { fwrite(STDERR, "Fichier introuvable.\n"); exit(2); }
    $head = fgetcsv($fh, 0, ';');
    if ($head) $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$head[0]);   // BOM ajouté pour Excel
    $journal = [];
    $sel = $pdo->prepare('SELECT p_id, tcat_id, mcat_id, ecat_id FROM tbl_product WHERE p_id = ?');
    $upd = $pdo->prepare('UPDATE tbl_product SET tcat_id = ?, mcat_id = ?, ecat_id = ? WHERE p_id = ?');
    while (($line = fgetcsv($fh, 0, ';')) !== false) {
        $row = array_combine($head, array_pad($line, count($head), ''));
        if (!in_array(mb_strtolower(trim((string)$row['valide'])), ['oui', '1', 'yes'], true)) continue;
        $pid = (int)$row['product_id'];
        $target = (int)$row['categorie_suggeree_id'];
        if ($pid <= 0 || !isset($cats[$target])) { echo "Ignoré (catégorie inconnue) : $pid\n"; continue; }
        $sel->execute([$pid]);
        $old = $sel->fetch(PDO::FETCH_ASSOC);
        if (!$old) { echo "Ignoré (produit absent) : $pid\n"; continue; }
        $c = $cats[$target];
        $upd->execute([(int)$c['tcat_id'], (int)$c['mcat_id'], $target, $pid]);    // le déclencheur réindexe le produit
        $journal[] = ['product_id' => $pid, 'old' => ['tcat_id' => (int)$old['tcat_id'], 'mcat_id' => (int)$old['mcat_id'], 'ecat_id' => (int)$old['ecat_id']], 'new' => $target];
        echo "Produit $pid → " . $label($c) . "\n";
    }
    $logFile = $reportDir . '/category-changes-' . date('Ymd-His') . '.json';
    file_put_contents($logFile, json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo count($journal) . " produit(s) reclassé(s). Journal de retour arrière : $logFile\n";
    exit(0);
}

// ── Simulation (lecture seule) ────────────────────────────────────────────────────────────────────────────────
$rows = [];
foreach ($pdo->query('SELECT p_id, p_name, ecat_id, p_is_active, actif FROM tbl_product ORDER BY p_id')->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $name = nouru_search_normalize((string)$p['p_name']);
    $current = $cats[(int)$p['ecat_id']] ?? null;
    $matched = null;
    foreach ($rules as [$re, $targets, $why]) { if (preg_match($re, $name)) { $matched = [$targets, $why]; break; } }
    if ($matched === null) {
        if (!preg_match('/[a-z]{4,}/', $name) || in_array($name, ['nouveau', 'quick overview', 'l category name', 'product nagory name', 'extensive documentation'], true)) {
            $rows[] = [$p['p_id'], $p['p_name'], $label($current), '', '', 'nom non descriptif (donnée de test ?)', 'faible', 'à décider : renommer, compléter ou retirer le produit'];
        } elseif ($current === null) {
            $rows[] = [$p['p_id'], $p['p_name'], '(aucune)', '', '', 'aucune catégorie finale', 'faible', 'à décider : choisir une catégorie'];
        }
        continue;
    }
    [$targets, $why] = $matched;
    if ($current && in_array((int)$p['ecat_id'], $targets, true)) continue;   // cohérent
    if (!$targets) { $rows[] = [$p['p_id'], $p['p_name'], $label($current), '', '', $why, 'faible', 'à décider : créer une catégorie adaptée ou choisir la plus proche']; continue; }
    $single = count($targets) === 1;
    $target = $targets[0];
    if (!$single && preg_match('/\b(femme|femmes|women|woman)\b/', $name) && in_array(7, $targets, true)) { $target = 7; $single = true; }
    elseif (!$single && preg_match('/\b(homme|hommes|men|man)\b/', $name) && in_array(6, $targets, true)) { $target = 6; $single = true; }
    $confidence = $single ? 'élevée' : 'moyenne';
    $rows[] = [$p['p_id'], $p['p_name'], $label($current), $target, $label($cats[$target] ?? null), $why . ($single ? '' : ' (plusieurs catégories possibles)'), $confidence,
        $single ? 'vérifier puis valider' : 'à décider : choisir parmi ' . implode(', ', array_map(static fn($t) => $cats[$t]['ecat_name'] ?? $t, $targets))];
}

$file = $reportDir . '/category-anomalies-' . date('Ymd') . '.csv';
$fh = fopen($file, 'w');
fwrite($fh, "\xEF\xBB\xBF");
fputcsv($fh, ['product_id', 'nom', 'categorie_actuelle', 'categorie_suggeree_id', 'categorie_suggeree', 'raison', 'confiance', 'recommandation', 'valide'], ';');
foreach ($rows as $r) fputcsv($fh, array_merge($r, ['']), ';');
fclose($fh);
$byConf = array_count_values(array_column($rows, 6));
echo "SIMULATION — aucune écriture en base.\n";
echo count($rows) . " anomalie(s) : " . json_encode($byConf, JSON_UNESCAPED_UNICODE) . "\nRapport : $file\n";
foreach (array_slice($rows, 0, 60) as $r) echo sprintf("  #%-4s %-34s | %-48s → %-40s [%s]\n", $r[0], mb_substr((string)$r[1], 0, 34), mb_substr($r[2], 0, 48), mb_substr((string)$r[4], 0, 40), $r[6]);
echo "\nPour appliquer : ouvrez le CSV, mettez « oui » dans la colonne « valide » des lignes contrôlées, puis\n  php nouru_/app/scripts/category-anomalies.php --apply=<fichier.csv> --backup-verified\n";
