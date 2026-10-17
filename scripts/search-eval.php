<?php
declare(strict_types=1);

/**
 * Évaluation de la pertinence de la recherche (lecture seule) sur des requêtes représentatives.
 * Les résultats attendus correspondent aux produits RÉELLEMENT présents dans la base locale au 10/10/2026
 * (aucun produit fabriqué). À mettre à jour si le catalogue change.
 *
 *   php nouru_/app/scripts/search-eval.php [url_base]
 * Compare : texte seul (semantic=off) et hybride (semantic=hybrid, nécessite le service Python).
 */
$base = $argv[1] ?? 'http://localhost/00/htdocs/EVANTO/KIMRAH';
$api = $base . '/nouru_/app/api_php/api_smart_search.php';

$cases = [
    // requête => [identifiants attendus parmi les 5 premiers, commentaire]
    'Samsung Galaxy A55' => [[], 'aucun Samsung au catalogue : idéalement 0 ou peu de résultats, jamais de produits sans rapport'],
    'portable' => [[143, 177, 178, 274, 275], 'téléphones et PC portable'],
    'iphne' => [[177, 178, 274, 275], 'faute de frappe'],
    'chaussures de sport' => [[85, 162, 268, 271], 'chaussures (sneaker = synonyme)'],
    'robe noire' => [[160], 'seule vraie robe ; aucune robe noire au catalogue'],
    'téléphone 256 Go' => [[177, 178, 274, 275], 'aucun 256 Go : les téléphones'],
    'ordinateur avec 16 Go de RAM' => [[127, 143], 'ordinateurs'],
    'téléphone pas trop cher' => [[177, 178, 274, 275], 'téléphones, les moins chers en premier'],
    'montre' => [[128, 163, 86], 'montres'],
    'sac' => [[161], 'sac à main'],
];

function fetch_ids(string $api, string $q, string $mode): array {
    $ch = curl_init($api . '?' . http_build_query(['q' => $q, 'limit' => 10, 'semantic' => $mode]));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => ["X-Nouru-No-Log: 1"]]); // évaluation : hors des tendances
    $raw = curl_exec($ch);
    curl_close($ch);
    $d = json_decode((string)$raw, true);
    if (!is_array($d) || empty($d['success'])) return ['ids' => null, 'total' => 0, 'meta' => null];
    return ['ids' => array_map(static fn($p) => (int)($p['product_id'] ?? $p['id']), $d['products'] ?? []), 'total' => (int)($d['total_results'] ?? 0), 'meta' => $d['search'] ?? null];
}

$summary = [];
foreach (['off', 'hybrid'] as $mode) {
    $hit = 0; $prec = 0.0; $n = 0; $semanticStatus = [];
    echo "\n== Mode $mode ==\n";
    foreach ($cases as $q => [$expected, $note]) {
        $r = fetch_ids($api, $q, $mode);
        if ($r['ids'] === null) { echo "  [ERREUR] $q : réponse invalide\n"; continue; }
        $top = array_slice($r['ids'], 0, 5);
        $semanticStatus[] = $r['meta']['semantic'] ?? '?';
        if (!$expected) {
            $ok = $r['total'] <= 5;
            echo sprintf("  %-32s total=%-3d top5=%s  %s\n", $q, $r['total'], json_encode($top), $ok ? 'OK (peu de bruit)' : 'BRUIT');
            $hit += $ok ? 1 : 0; $n++; continue;
        }
        $found = array_values(array_intersect($top, $expected));
        $p = $top ? count($found) / min(5, count($top)) : 0;
        $hit += $found ? 1 : 0; $prec += $p; $n++;
        echo sprintf("  %-32s total=%-3d top5=%s  attendus trouvés=%d  précision@5=%.2f\n", $q, $r['total'], json_encode($top), count($found), $p);
    }
    $summary[$mode] = sprintf('réussite@5 = %d/%d, précision@5 moyenne = %.2f, statut sémantique = %s', $hit, $n, $n ? $prec / max(1, $n - 1) : 0, implode(',', array_unique($semanticStatus)));
}
echo "\nRésumé\n";
foreach ($summary as $mode => $line) echo "  $mode : $line\n";
