<?php
/**
 * Tests : index v3, autocomplétion (api_search_suggest), recommandations personnalisées.
 *
 * Toutes les écritures se font dans une BASE DE TEST (kimrah_suggest_test) : structure copiée de la vraie base,
 * catalogue de démonstration créé ici, base supprimée à la fin. La vraie base n'est lue qu'en lecture seule
 * (structure, synonymes) et l'API HTTP n'est appelée qu'avec des requêtes de lecture (journal désactivé).
 *
 *   php nouru_/app/api_php/tests/search_suggest_personalization_test.php [url_base]
 */
$root = dirname(__FILE__, 5);
// Base isolée : le service Python lit la vraie base (identifiants différents), il est donc coupé ici.
define('NOURU_NO_AI_SERVICE', true);
require_once $root . '/style/admin/inc/config.php';        // $pdo (vraie base), $dbhost, $dbuser, $dbpass
require_once dirname(__FILE__, 2) . '/_product_search.php';
require_once dirname(__FILE__, 2) . '/_recommendation_engine.php';
require_once dirname(__FILE__, 2) . '/_search_suggest.php';
require_once dirname(__FILE__, 2) . '/_assistant_brain.php';

$base = $argv[1] ?? 'http://localhost/00/htdocs/EVANTO/KIMRAH';
$testDb = 'kimrah_suggest_test';
$real = $pdo;
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [OK]   $name\n"; } else { $fail++; echo "  [FAIL] $name" . ($detail !== '' ? " -> $detail" : '') . "\n"; }
}
function section(string $t): void { echo "\n== $t ==\n"; }
function texts(array $r): array { return array_map(static fn($s) => nouru_search_fold($s['text']), $r['suggestions']); }
function clearSuggestCache(string $db): void {
    foreach (glob(dirname(__FILE__, 2) . '/cache/suggest_*' . $db . '*') ?: [] as $f) @unlink($f);
    nouru_suggest_reset();
}
function p95(array $ms): float { sort($ms); return $ms[(int)floor(0.95 * (count($ms) - 1))]; }

// ── Base de test ──────────────────────────────────────────────────────────────────────────────────────────────────
$admin = new PDO("mysql:host=$dbhost;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$admin->exec("DROP DATABASE IF EXISTS `$testDb`");
$admin->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$t = new PDO("mysql:host=$dbhost;dbname=$testDb;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$tables = ['tbl_product', 'tbl_top_category', 'tbl_mid_category', 'tbl_end_category', 'tbl_boutiques', 'tbl_product_attributes', 'tbl_product_size', 'tbl_size',
    'tbl_product_color', 'tbl_color', 'tbl_product_ai_metadata', 'tbl_product_embeddings', 'tbl_product_vectors', 'tbl_ai_jobs', 'tbl_product_photo',
    'nouru_product_search_index', 'nouru_search_synonyms', 'nouru_attribute_definitions', 'tbl_search_dictionary', 'nouru_search_queries',
    'tbl_customer', 'tbl_country', 'tbl_analytics_events', 'favories', 'tbl_order', 'tbl_payment', 'follow', 'tbl_rating', 'nouru_user_interest_profiles', 'type_boutique'];
foreach ($tables as $table) {
    if (!nouru_search_table_exists($real, $table)) continue;
    $t->exec($real->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1]);
}
foreach (['nouru_search_synonyms', 'nouru_attribute_definitions'] as $table) $t->exec("INSERT INTO `$testDb`.`$table` SELECT * FROM `kimrah`.`$table`");
foreach ($real->query("SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema = 'kimrah' AND event_object_table IN ('tbl_product','tbl_ai_jobs','tbl_product_size','tbl_product_color','tbl_product_attributes','tbl_product_ai_metadata','tbl_top_category','tbl_mid_category','tbl_end_category','tbl_boutiques')")->fetchAll(PDO::FETCH_COLUMN) as $trg) {
    $t->exec($real->query("SHOW CREATE TRIGGER `$trg`")->fetch(PDO::FETCH_NUM)[2]);
}
clearSuggestCache($testDb);

// Catalogue de démonstration.
$t->exec("INSERT INTO tbl_top_category (tcat_id, tcat_name, image_categorie, icon_class, show_on_menu) VALUES (1,'Mode','','',1),(2,'Électronique','','',1)");
$t->exec("INSERT INTO tbl_mid_category (mcat_id, mcat_name, image_mid_cat, tcat_id) VALUES (10,'Robes Femmes','',1),(11,'Chaussures','',1),(12,'Chemises Hommes','',1),(20,'Téléphones','',2),(21,'Ordinateurs','',2)");
$t->exec("INSERT INTO tbl_end_category (ecat_id, ecat_name, slug, mcat_id, image) VALUES (100,'Robes','robes',10,''),(110,'Baskets','baskets',11,''),(120,'Chemises','chemises',12,''),(200,'Smartphones','smartphones',20,''),(210,'PC portables','pc',21,'')");
$t->exec("INSERT INTO tbl_customer (cust_id, cust_name, cust_city, cust_email) VALUES (1,'Client A','Kinshasa','a@test'),(2,'Client B','Kinshasa','b@test'),(3,'Client C','Kinshasa','c@test'),(4,'Client D','Kinshasa','d@test'),(7,'Client H','Kinshasa','h@test'),(90,'Vendeur 1','Kinshasa','v1@test'),(91,'Vendeur 2','Kinshasa','v2@test'),(92,'Vendeur 3','Lubumbashi','v3@test')");
$t->exec("INSERT INTO tbl_boutiques (id, id_proprietaire, nom_boutique, type_boutique, description_boutique, ville, actif) VALUES
    (1, 90, 'Maison Ndaku', '0', 'Spécialiste robes et pagnes', 'Kinshasa', 1),
    (2, 91, 'Tech Gombe', '0', 'Téléphones et informatique', 'Kinshasa', 1),
    (3, 92, 'Boutique Attente', '0', 'Boutique pas encore validée', 'Lubumbashi', 0)");

// Photo de démonstration : un fichier qui existe réellement (l'index vérifie maintenant la présence du fichier).
function newProduct(PDO $t, string $shop, string $name, int $tcat, int $mcat, int $ecat, string $price, string $currency = 'CDF', string $photo = 'banner.jpg', int $qty = 5): int {
    $st = $t->prepare("INSERT INTO tbl_product (nom_boutique, p_name, sku, p_old_price, p_current_price, product_currency, p_qty, p_featured_photo, p_video,
        p_description, p_short_description, p_feature, p_condition, p_return_policy, p_total_view, p_is_featured, p_is_active, ecat_id, tcat_id, mcat_id, actif, offre_speciale, p_is_new)
        VALUES (?, ?, NULL, '0', ?, ?, ?, ?, '', 'Produit de démonstration', '', '', '', '', 0, 0, 1, ?, ?, ?, 1, 0, 1)");
    $st->execute([$shop, $name, $price, $currency, $qty, $photo, $ecat, $tcat, $mcat]);
    return (int)$t->lastInsertId();
}
$P = [];
$P['robe_rouge'] = newProduct($t, 'Maison Ndaku', 'Robe en wax rouge', 1, 10, 100, '45000');
$P['robe_bleue'] = newProduct($t, 'Maison Ndaku', 'Robe en wax bleue', 1, 10, 100, '50000');
$P['robe_soiree'] = newProduct($t, 'Maison Ndaku', 'Robe de soirée longue', 1, 10, 100, '120000');
$P['robe_lin'] = newProduct($t, 'Maison Ndaku', 'Robe longue en lin', 1, 10, 100, '25', 'USD');
$P['robe_enfant'] = newProduct($t, 'Maison Ndaku', 'Robe enfant fleurie', 1, 10, 100, '20000', 'CDF', '');
$P['chemise_wax'] = newProduct($t, 'Maison Ndaku', 'Chemise en wax homme', 1, 12, 120, '30000');
$P['chemise_blanche'] = newProduct($t, 'Maison Ndaku', 'Chemise blanche coton', 1, 12, 120, '15', 'USD');
$P['samsung_a15'] = newProduct($t, 'Tech Gombe', 'Samsung Galaxy A15 128 Go', 2, 20, 200, '150', 'USD');
$P['samsung_s23'] = newProduct($t, 'Tech Gombe', 'Samsung Galaxy S23', 2, 20, 200, '700', 'USD');
$P['iphone'] = newProduct($t, 'Tech Gombe', 'iPhone 13 reconditionné', 2, 20, 200, '400', 'USD');
$P['hp'] = newProduct($t, 'Tech Gombe', 'Ordinateur portable HP 16 Go', 2, 21, 210, '450', 'USD');
$P['nike'] = newProduct($t, 'Tech Gombe', 'Chaussures de sport Nike', 1, 11, 110, '60', 'USD');
$P['cuir'] = newProduct($t, 'Tech Gombe', 'Chaussures en cuir homme', 1, 11, 110, '90000');
$P['adidas'] = newProduct($t, 'Tech Gombe', 'Baskets running Adidas', 1, 11, 110, '55', 'USD');
$P['pending'] = newProduct($t, 'Boutique Attente', 'Robe en wax premium', 1, 10, 100, '80000');
nouru_search_run_jobs($t, 200, 30.0);

$failure = null;
try {
    section('1. Index v3 : données utiles à l\'autocomplétion');
    $row = static function (int $id) use ($t): array { $st = $t->prepare('SELECT * FROM nouru_product_search_index WHERE product_id = ?'); $st->execute([$id]); return $st->fetch() ?: []; };
    check('titre d\'affichage avec accents conservés', ($row($P['robe_soiree'])['display_title'] ?? '') === 'Robe de soirée longue', (string)($row($P['robe_soiree'])['display_title'] ?? ''));
    check('ville de la boutique indexée', ($row($P['robe_rouge'])['city'] ?? '') === 'Kinshasa', (string)($row($P['robe_rouge'])['city'] ?? ''));
    check('produit sans photo : has_image = 0 ; avec photo : 1', (int)$row($P['robe_enfant'])['has_image'] === 0 && (int)$row($P['robe_rouge'])['has_image'] === 1);
    check('boutique en attente : produit non public', (int)$row($P['pending'])['is_public'] === 0);
    check('la ville fait partie du texte cherchable', strpos((string)$row($P['robe_rouge'])['search_text'], 'kinshasa') !== false);
    $t->exec("UPDATE tbl_boutiques SET ville = 'Bandalungwa' WHERE id = 1");
    $open = (int)$t->query("SELECT COUNT(*) FROM tbl_ai_jobs WHERE job_type = 'search_index' AND status IN ('queued','retry') AND product_id = {$P['robe_rouge']}")->fetchColumn();
    check('changement de ville d\'une boutique : ses produits repassent dans la file', $open === 1, (string)$open);
    nouru_search_run_jobs($t, 50, 5.0);
    check('… et l\'index suit la nouvelle ville', ($row($P['robe_rouge'])['city'] ?? '') === 'Bandalungwa');
    $t->exec("UPDATE tbl_product SET p_name = 'Robe en wax rouge vif' WHERE p_id = {$P['robe_rouge']}");
    nouru_search_run_jobs($t, 50, 5.0);
    check('modification du titre : index mis à jour automatiquement', ($row($P['robe_rouge'])['display_title'] ?? '') === 'Robe en wax rouge vif');

    section('2. Autocomplétion : suggestions');
    clearSuggestCache($testDb);
    $r = nouru_suggest($t, 'rob', ['products' => 6]);
    $tx = texts($r);
    check('« rob » : la première suggestion complète le mot (« robe »)', ($tx[0] ?? '') === 'robe', implode(' | ', $tx));
    check('« rob » : complétions tirées des vrais titres (« robe en wax »)', in_array('robe en wax', $tx, true), implode(' | ', $tx));
    $robe = array_values(array_filter($r['suggestions'], static fn($s) => nouru_search_fold($s['text']) === 'robe'))[0] ?? null;
    check('« robe » : contexte « dans Robes Femmes » (catégorie dominante)', ($robe['category']['name'] ?? '') === 'Robes Femmes', json_encode($robe['category'] ?? null, JSON_UNESCAPED_UNICODE));
    check('« robe » : partie complétée renvoyée séparément (affichage en gras)', ($r['suggestions'][0]['completion'] ?? '') === 'e', json_encode($r['suggestions'][0] ?? null, JSON_UNESCAPED_UNICODE));
    $allHaveProducts = true;
    foreach ($r['suggestions'] as $s) if (!nouru_search_candidates($t, $s['text'], ['strict_only' => true])['hits']) { $allHaveProducts = false; break; }
    check('chaque suggestion correspond à au moins un produit public', $allHaveProducts);
    check('aucune suggestion issue d\'une boutique en attente (« robe en wax premium »)', !in_array('robe en wax premium', $tx, true));
    $r2 = nouru_suggest($t, 'robe en w');
    check('« robe en w » → « robe en wax » en premier', nouru_search_fold($r2['suggestions'][0]['text'] ?? '') === 'robe en wax', implode(' | ', texts($r2)));
    $r3 = nouru_suggest($t, 'sam');
    check('« sam » → suggestions Samsung', ($r3['suggestions'] && strpos(texts($r3)[0], 'samsung') === 0), implode(' | ', texts($r3)));
    $r4 = nouru_suggest($t, 'chausur');
    check('faute de frappe en cours de saisie (« chausur ») corrigée en « chaussures »', ($r4['corrected'] ?? '') === 'chaussures' && $r4['suggestions'], json_encode([$r4['corrected'], texts($r4)], JSON_UNESCAPED_UNICODE));
    $r5 = nouru_suggest($t, 'ordi');
    check('« ordi » → « ordinateur » (pas l\'abréviation)', in_array('ordinateur', texts($r5), true) && !in_array('ordi', texts($r5), true), implode(' | ', texts($r5)));
    $r6 = nouru_suggest($t, 'xqzwv');
    check('saisie sans rapport : aucune suggestion ni produit (pas de hors sujet)', !$r6['suggestions'] && !$r6['products'] && !$r6['boutiques']);
    $r7 = nouru_suggest($t, '');
    check('saisie vide : pas de suggestion, tendances renvoyées', !$r7['suggestions'] && isset($r7['trends']['items']));

    section('3. Autocomplétion : produits et boutiques');
    $titles = array_map(static fn($p) => nouru_search_fold($p['title']), $r['products']);
    check('« rob » : aperçu limité aux produits dont le TITRE contient « robe »', $titles && !array_filter($titles, static fn($x) => strpos($x, 'rob') === false), implode(' | ', $titles));
    check('aperçu : produit d\'une boutique en attente jamais montré', !in_array((string)$P['pending'], array_column($r['products'], 'id'), true));
    check('aperçu : prix, devise et photo renvoyés', isset($r['products'][0]['priceValue'], $r['products'][0]['currency'], $r['products'][0]['image']));
    $wp = array_column($r['products'], 'id');
    check('aperçu : produit avec photo avant produit sans photo', array_search((string)$P['robe_enfant'], $wp, true) === false || array_search((string)$P['robe_enfant'], $wp, true) > 0);
    $b = nouru_suggest($t, 'maison nd');
    check('« maison nd » → boutique « Maison Ndaku » (vérifiée, initiales MN)', ($b['boutiques'][0]['name'] ?? '') === 'Maison Ndaku' && $b['boutiques'][0]['verified'] && $b['boutiques'][0]['initials'] === 'MN', json_encode($b['boutiques'], JSON_UNESCAPED_UNICODE));
    check('boutique : spécialité (produits réellement vendus) et ville en sous-titre', strpos($b['boutiques'][0]['subtitle'] ?? '', 'Robes Femmes') !== false && strpos($b['boutiques'][0]['subtitle'] ?? '', 'Bandalungwa') !== false, $b['boutiques'][0]['subtitle'] ?? '');
    $b2 = nouru_suggest($t, 'boutique att');
    check('boutique en attente de validation jamais proposée', !in_array('Boutique Attente', array_column($b2['boutiques'], 'name'), true));
    $b3 = nouru_suggest($t, 'robe');
    check('« robe » : la boutique qui vend des robes est proposée', in_array('Maison Ndaku', array_column($b3['boutiques'], 'name'), true));

    section('4. Recherches populaires, tendances, historique');
    $q = $t->prepare('INSERT INTO nouru_search_queries (cust_id, session_key, query_text, normalized_query, results_count, city, created_at) VALUES (?,?,?,?,?,?,NOW())');
    foreach ([['s1', 'chemise'], ['s2', 'chemise'], ['s3', 'Chemise'], ['s1', 'che'], ['s1', 'chem'], ['s4', 'tondeuse'], ['s5', '@Maison Ndaku'], ['s6', 'Maison Ndaku']] as [$s, $text]) {
        $q->execute([null, $s, $text, $text, 3, 'Kinshasa']);
    }
    $q->execute([null, 's7', 'chaussures de sport', 'chaussures de sport', 2, 'Lubumbashi']);
    $q->execute([7, 'h1', 'chaussures en cuir', 'chaussures en cuir', 1, 'Kinshasa']);
    clearSuggestCache($testDb);
    $c = nouru_suggest($t, 'che');
    $ct = texts($c);
    check('« che » : « chemise » suggérée et marquée populaire', in_array('chemise', $ct, true) && !empty(array_values(array_filter($c['suggestions'], static fn($s) => nouru_search_fold($s['text']) === 'chemise'))[0]['popular']), json_encode($c['suggestions'], JSON_UNESCAPED_UNICODE));
    check('frappes partielles du journal (« che », « chem ») jamais suggérées', !in_array('che', $ct, true) && !in_array('chem', $ct, true), implode(' | ', $ct));
    $tr = nouru_suggest_trends($t, 'Kinshasa', 8, 0);
    $trTexts = array_map(static fn($x) => nouru_search_fold($x['text']), $tr['items']);
    check('tendances locales : titre « Tendances à Kinshasa », « Chemise » en tête', $tr['title'] === 'Tendances à Kinshasa' && ($trTexts[0] ?? '') === 'chemise', json_encode($tr, JSON_UNESCAPED_UNICODE));
    check('tendances : ni frappe partielle, ni recherche sans produit (« tondeuse »), ni nom de boutique', !array_intersect($trTexts, ['che', 'chem', 'tondeuse', 'maison ndaku']), implode(' | ', $trTexts));
    $h = nouru_suggest($t, 'chau', ['customer_id' => 7]);
    $hist = array_values(array_filter($h['suggestions'], static fn($s) => nouru_search_fold($s['text']) === 'chaussures en cuir'))[0] ?? null;
    check('historique du client : sa recherche passée est proposée (« chaussures en cuir »)', $hist !== null && $hist['recent'], implode(' | ', texts($h)));
    $other = nouru_suggest($t, 'chau', ['customer_id' => 2]);
    $histOther = array_values(array_filter($other['suggestions'], static fn($s) => nouru_search_fold($s['text']) === 'chaussures en cuir'))[0] ?? null;
    check('… mais pas marquée « récente » pour un autre client', $histOther === null || !$histOther['recent']);

    section('5. Performances de l\'autocomplétion (base de test)');
    $ms = [];
    foreach (['r', 'ro', 'rob', 'robe', 'robe e', 'robe en', 'robe en w', 's', 'sa', 'sam', 'sams', 'samsung g', 'c', 'ch', 'cha', 'chau', 'chaus', 'chausur', 'o', 'or', 'ordi', 'maison', 'xqzwv', 'ip', 'iph', 'ipho', 'b', 'ba', 'bas', 'bask'] as $prefix) {
        $a = microtime(true);
        nouru_suggest($t, $prefix, ['products' => 6]);
        $ms[] = (microtime(true) - $a) * 1000;
    }
    check(sprintf('30 frappes successives : 95 %% des réponses en moins de 120 ms (mesuré : p95 %.1f ms, max %.1f ms)', p95($ms), max($ms)), p95($ms) < 120, sprintf('p95 = %.1f ms, max = %.1f ms', p95($ms), max($ms)));

    section('6. Recommandations personnalisées');
    $ev = $t->prepare('INSERT INTO tbl_analytics_events (customer_id, cust_id, session_id, product_id, p_id, boutique_id, event_type, created_at) VALUES (?,?,?,?,?,?,?,NOW())');
    $view = static function (int $cust, int $pid, string $type = 'product_view', int $n = 1) use ($ev, $t): void {
        $shop = (int)$t->query("SELECT b.id FROM tbl_boutiques b JOIN tbl_product p ON p.nom_boutique = b.nom_boutique WHERE p.p_id = $pid")->fetchColumn();
        for ($i = 0; $i < $n; $i++) $ev->execute([$cust, $cust, 'sess-' . $cust, $pid, $pid, $shop, $type]);
    };
    // Client A : téléphones ; client B : robes.
    $view(1, $P['samsung_a15'], 'product_view', 3); $view(1, $P['samsung_a15'], 'add_to_cart'); $view(1, $P['iphone'], 'product_view', 2);
    $view(2, $P['robe_bleue'], 'product_view', 3); $view(2, $P['robe_soiree'], 'add_to_cart'); $view(2, $P['robe_lin'], 'product_view', 2);
    $rank = static function (int $cust) use ($t): array {
        $d = shr_products($t, $cust, '', 300);
        return ['list' => shr_diversify($d['products'], '_score', 8, shr_personal_seed($cust, ''), 0.08), 'data' => $d];
    };
    $A = $rank(1); $B = $rank(2);
    $catsA = array_map(static fn($p) => (int)$p['_mcat'], $A['list']);
    $catsB = array_map(static fn($p) => (int)$p['_mcat'], $B['list']);
    check('client A (téléphones) : un téléphone en tête', ($catsA[0] ?? 0) === 20, implode(',', $catsA));
    check('client B (robes) : une robe en tête', ($catsB[0] ?? 0) === 10, implode(',', $catsB));
    check('deux clients aux goûts différents n\'ont pas le même classement', array_column($A['list'], 'id') !== array_column($B['list'], 'id'));
    check('diversité : au moins 3 catégories dans les 8 premiers', count(array_unique($catsA)) >= 3 && count(array_unique($catsB)) >= 3, count(array_unique($catsA)) . ' / ' . count(array_unique($catsB)));
    $maxSameShop = max(array_count_values(array_map(static fn($p) => (int)$p['boutiqueId'], $A['list'])));
    check('diversité : la tête de liste n\'est pas monopolisée par une boutique (≤ 6 sur 8)', $maxSameShop <= 6, (string)$maxSameShop);
    $usdMax = (float)$A['data']['preferredPriceMax'];
    check('budget calculé en USD (150–400 USD), pas en francs', $usdMax >= 100 && $usdMax <= 500, sprintf('%.2f – %.2f', (float)$A['data']['preferredPriceMin'], $usdMax));
    $mcatA = $A['data']['mcatAffinity'] ?? [];
    check('affinité hiérarchique : la famille « Téléphones » est retenue pour A', array_key_first($mcatA) === 20, json_encode($mcatA));
    $s23 = array_values(array_filter($A['data']['products'], static fn($p) => (int)$p['id'] === $P['samsung_s23']))[0];
    $nike = array_values(array_filter($A['data']['products'], static fn($p) => (int)$p['id'] === $P['nike']))[0];
    check('un téléphone jamais vu (S23) passe devant des baskets pour A', (float)$s23['_personal'] > (float)$nike['_personal'], $s23['_personal'] . ' / ' . $nike['_personal']);

    // Nouveaux visiteurs : classement « contexte », exploration propre à chacun mais stable.
    $cold = shr_products($t, 0, '', 300)['products'];
    $v1 = array_column(shr_diversify($cold, '_context', 8, 'sA|2026-10-13', 0.25), 'id');
    $v1bis = array_column(shr_diversify($cold, '_context', 8, 'sA|2026-10-13', 0.25), 'id');
    $diff = 0;
    foreach (['sB', 'sC', 'sD', 'sE', 'sF'] as $seed) if (array_column(shr_diversify($cold, '_context', 8, $seed . '|2026-10-13', 0.25), 'id') !== $v1) $diff++;
    check('nouveaux visiteurs : listes différentes d\'un visiteur à l\'autre', $diff >= 3, "$diff / 5 différentes");
    check('… mais stables pour un même visiteur dans la journée', $v1 === $v1bis);
    check('… sans produit d\'une boutique en attente', !in_array((string)$P['pending'], $v1, true));

    // Favoris (table favories, sans événement tracé).
    $t->exec("INSERT INTO favories (id_client, id_produit) VALUES (3, {$P['chemise_wax']})");
    $C = shr_products($t, 3, '', 300);
    $chemises = array_values(array_filter($C['products'], static fn($p) => (int)$p['_mcat'] === 12));
    $others = array_values(array_filter($C['products'], static fn($p) => (int)$p['_mcat'] === 20));
    check('favori : la famille du produit aimé remonte (autre chemise > téléphone)',
        (float)(array_values(array_filter($chemises, static fn($p) => (int)$p['id'] === $P['chemise_blanche']))[0]['_personal'] ?? 0) > (float)($others[0]['_personal'] ?? 0));

    // Achat : le produit acheté n'est plus recommandé en tête, les produits proches oui.
    $t->exec("INSERT INTO tbl_payment (customer_id, payment_id, payment_status, payment_date) VALUES (4, 'PAY-T-1', 'Completed', NOW())");
    $t->exec("INSERT INTO tbl_order (user_id, product_id, payment_id, quantity, unit_price, nom_boutique, product_name, order_date) VALUES (4, {$P['samsung_a15']}, 'PAY-T-1', 1, 150, 'Tech Gombe', 'Samsung Galaxy A15', NOW())");
    $view(4, $P['samsung_a15'], 'product_view', 3);
    $D = shr_products($t, 4, '', 300);
    $dTop = array_column(shr_diversify($D['products'], '_score', 3, shr_personal_seed(4, ''), 0.08), 'id');
    $a15 = array_values(array_filter($D['products'], static fn($p) => (int)$p['id'] === $P['samsung_a15']))[0];
    check('produit déjà acheté absent du top 3 de ses recommandations', !in_array((string)$P['samsung_a15'], $dTop, true), implode(',', $dTop) . ' — A15 : ' . json_encode(['score' => $a15['_score'], 'perso' => $a15['_personal'], 'achat' => $a15['_bought'], 'trend' => $a15['_trend'], 'ev' => $D['analytics']['personal'][$P['samsung_a15']] ?? null]));
    check('… mais un téléphone proche y figure', (bool)array_intersect([(string)$P['samsung_s23'], (string)$P['iphone']], $dTop), implode(',', $dTop));

    section('6b. Accueil personnalisé (carte Nourú IA, raisons)');
    $asA = shr_home_assistant($t, 1, ['city' => 'Kinshasa'], $A['data'], $A['data']['products'], [], $A['data']['analytics'], ['searchTerms' => []]);
    $asB = shr_home_assistant($t, 2, ['city' => 'Kinshasa'], $B['data'], $B['data']['products'], [], $B['data']['analytics'], ['searchTerms' => []]);
    $asNew = shr_home_assistant($t, 0, ['city' => 'Kinshasa'], ['mcatAffinity' => []], $cold, [], ['recent' => []], ['searchTerms' => []]);
    check('carte Nourú IA du client « téléphones » : suggestions sur les téléphones', (bool)preg_grep('/t[ée]l[ée]phone/iu', $asA['prompts']) && $asA['personalized'], json_encode($asA, JSON_UNESCAPED_UNICODE));
    check('carte Nourú IA : contenu différent pour deux clients aux goûts différents', $asA['prompts'] !== $asB['prompts'] && $asA['insight'] !== $asB['insight'], json_encode([$asA['insight'], $asB['insight']], JSON_UNESCAPED_UNICODE));
    check('carte Nourú IA : nouveau visiteur → contenu générique utile, 3 suggestions', !$asNew['personalized'] && count($asNew['prompts']) === 3 && $asNew['greeting'] !== '');
    $phoneReasons = array_values(array_filter(array_map(static fn($p) => (int)$p['_mcat'] === 20 ? $p['recommendationReason'] : null, $A['data']['products'])));
    check('raison affichée pour le client A : « Vu récemment » ou « Car vous aimez Téléphones… »', (bool)preg_grep('/^(Vu récemment|Car vous aimez)/u', $phoneReasons), json_encode(array_slice($phoneReasons, 0, 3), JSON_UNESCAPED_UNICODE));
    $promoFor = static function (array $products, string $seed): array {
        $flash = array_values(array_filter($products, static fn($p) => (int)$p['stock'] > 0));
        usort($flash, static fn($a, $b) => (max(0, (float)$b['_personal']) * 2 + (crc32($seed . '|' . $b['id']) % 100) / 50) <=> (max(0, (float)$a['_personal']) * 2 + (crc32($seed . '|' . $a['id']) % 100) / 50));
        return array_slice(array_column($flash, 'id'), 0, 4);
    };
    check('ordre des produits mis en avant : propre à chaque client', $promoFor($A['data']['products'], 'c1') !== $promoFor($B['data']['products'], 'c2'));

    section('6c. Récence, intention du moment, « les clients comme vous »');
    $evAt = $t->prepare('INSERT INTO tbl_analytics_events (customer_id, cust_id, session_id, product_id, p_id, boutique_id, event_type, created_at) VALUES (?,?,?,?,?,?,?,?)');
    // Client H (7) : PC regardé 3 fois il y a 4 mois, baskets Nike regardées une fois maintenant.
    $old = date('Y-m-d H:i:s', strtotime('-120 days'));
    for ($i = 0; $i < 3; $i++) $evAt->execute([7, 7, 'sess-7-old', $P['hp'], $P['hp'], 0, 'product_view', $old]);
    $evAt->execute([7, 7, 'sess-7', $P['nike'], $P['nike'], 0, 'product_view', date('Y-m-d H:i:s')]);
    // D'autres visiteurs (anonymes) qui ont regardé ces Nike ont aussi regardé la robe en lin.
    foreach (['anon-1', 'anon-2', 'anon-3'] as $sid) {
        $evAt->execute([0, 0, $sid, $P['nike'], $P['nike'], 0, 'product_view', date('Y-m-d H:i:s', strtotime('-2 days'))]);
        $evAt->execute([0, 0, $sid, $P['robe_lin'], $P['robe_lin'], 0, 'product_view', date('Y-m-d H:i:s', strtotime('-2 days'))]);
    }
    $H = shr_products($t, 7, '', 300);
    $pers = $H['analytics']['personal'];
    check('récence : 1 vue aujourd\'hui pèse plus que 3 vues il y a 4 mois', (float)$pers[$P['nike']]['score'] > (float)$pers[$P['hp']]['score'],
        sprintf('Nike %.2f / HP %.2f', $pers[$P['nike']]['score'], $pers[$P['hp']]['score']));
    check('intention du moment : la vue de moins de 2 h est repérée', isset($H['analytics']['session'][$P['nike']]) && !isset($H['analytics']['session'][$P['hp']]));
    $byIdH = [];
    foreach ($H['products'] as $p) $byIdH[(int)$p['id']] = $p;
    check('intention du moment : d\'autres baskets (Adidas) sont proposées « Suite à votre visite »', ($byIdH[$P['adidas']]['recommendationReason'] ?? '') === 'Suite à votre visite', (string)($byIdH[$P['adidas']]['recommendationReason'] ?? ''));
    check('collaboratif : la robe en lin vue par les mêmes visiteurs est détectée', isset($H['analytics']['collab'][$P['robe_lin']]), json_encode(array_keys($H['analytics']['collab'])));
    check('collaboratif : raison « Les clients comme vous aiment aussi »', in_array('Les clients comme vous aiment aussi', $byIdH[$P['robe_lin']]['recommendationReasons'] ?? [], true), json_encode($byIdH[$P['robe_lin']]['recommendationReasons'] ?? [], JSON_UNESCAPED_UNICODE));
    $robeLinCold = array_values(array_filter($cold, static fn($p) => (int)$p['id'] === $P['robe_lin']))[0] ?? null;
    check('collaboratif : la robe en lin gagne des points chez H par rapport à un nouveau visiteur', (float)$byIdH[$P['robe_lin']]['_personal'] > (float)($robeLinCold['_personal'] ?? 0), $byIdH[$P['robe_lin']]['_personal'] . ' / ' . ($robeLinCold['_personal'] ?? 'n/a'));

    // Page de recherche ouverte (champ vide) : contenu propre à chaque client.
    nouru_suggest_reset();
    $fyA = nouru_suggest_for_you($t, 1, '', 'Kinshasa');
    $fyB = nouru_suggest_for_you($t, 2, '', 'Kinshasa');
    $fyNew = nouru_suggest_for_you($t, 0, 'visiteur-neuf', 'Kinshasa');
    check('recherche « Pour vous » : client A personnalisé, avec ses produits vus', $fyA['personalized'] && count($fyA['recentlyViewed']) > 0, json_encode(['vus' => array_column($fyA['recentlyViewed'], 'title')], JSON_UNESCAPED_UNICODE));
    check('recherche « Pour vous » : la catégorie préférée de A (Téléphones) en premier', ($fyA['categories'][0]['name'] ?? '') === 'Téléphones', json_encode($fyA['categories'], JSON_UNESCAPED_UNICODE));
    check('recherche « Pour vous » : sélections différentes pour A et B', array_column($fyA['products'], 'id') !== array_column($fyB['products'], 'id'));
    check('recherche « Pour vous » : chaque produit proposé a une raison', $fyA['products'] && !in_array('', array_column($fyA['products'], 'reason'), true));
    check('recherche « Pour vous » : nouveau visiteur → « À découvrir », catégories du moment', !$fyNew['personalized'] && $fyNew['title'] === 'À découvrir' && count($fyNew['categories']) > 0, json_encode(['titre' => $fyNew['title'], 'cats' => count($fyNew['categories'])], JSON_UNESCAPED_UNICODE));

    section('7. Produits liés (fiche produit)');
    $src = $t->query("SELECT *, product_currency AS currency FROM tbl_product WHERE p_id = {$P['samsung_a15']}")->fetch();
    $cands = $t->query("SELECT p_id, p_name, p_current_price, product_currency AS currency, tcat_id, mcat_id, ecat_id, nom_boutique FROM tbl_product WHERE p_id <> {$P['samsung_a15']}")->fetchAll();
    $rel = shr_rank_related($t, $src, $cands, 1, '', 6);
    check('produits liés d\'un Samsung : un téléphone en premier', (int)($rel[0]['mcat_id'] ?? 0) === 20, implode(',', array_column($rel, 'p_name')));
    check('produits liés : au plus 3 produits d\'une même boutique', max(array_count_values(array_column($rel, 'nom_boutique'))) <= 3);
    // Ressemblance (service Python) : un produit très ressemblant d'une autre famille remonte devant un produit sans lien.
    $relBase = shr_rank_related($t, $src, $cands, 0, 'sess-visual', 40);
    $relVis = shr_rank_related($t, $src, $cands, 0, 'sess-visual', 40, [$P['hp'] => ['score' => 0.3]]);
    $posOf = static fn(array $list, int $id) => array_search($id, array_map('intval', array_column($list, 'p_id')), true);
    check('ressemblance (service Python) : un produit très ressemblant gagne des places', $posOf($relVis, $P['hp']) < $posOf($relBase, $P['hp']), $posOf($relBase, $P['hp']) . ' → ' . $posOf($relVis, $P['hp']));
    check('ressemblance : bonus plafonné (30, autant qu\'une même catégorie finale)', (float)(array_values(array_filter($relVis, static fn($r) => (int)$r['p_id'] === $P['hp']))[0]['_visual'] ?? 0) === 30.0);
    check('ressemblance négative (produit « aimant ») : aucun bonus', (float)(array_values(array_filter(shr_rank_related($t, $src, $cands, 0, 's', 40, [(int)$relBase[0]['p_id'] => ['score' => -0.2]]), static fn($r) => (int)$r['p_id'] === (int)$relBase[0]['p_id']))[0]['_visual'] ?? -1) === 0.0);

    section('8. Normalisation');
    check('« Téléphone écran » → « telephone ecran » (et non « t el ephone »)', shr_normalize_text('Téléphone écran') === 'telephone ecran', shr_normalize_text('Téléphone écran'));

    section('9. Qualité des fiches et boutiques');
    $q1 = $row($P['robe_bleue']);
    check('fiche complète : score 100, aucun problème', (int)$q1['quality_score'] === 100 && $q1['quality_flags'] === '', $q1['quality_score'] . ' ' . $q1['quality_flags']);
    $q2 = $row($P['robe_enfant']);
    check('fiche sans photo : signalée « photo_absente » et non mise en avant', strpos($q2['quality_flags'], 'photo_absente') !== false && (int)$q2['has_image'] === 0);
    $junk = newProduct($t, 'Tech Gombe', 'Hgh', 2, 20, 200, '11', 'CDF', 'introuvable-123.jpg');
    nouru_search_run_jobs($t, 20, 5.0);
    $q3 = $row($junk);
    check('photo enregistrée mais fichier absent du serveur : « photo_introuvable »', strpos($q3['quality_flags'], 'photo_introuvable') !== false && (int)$q3['has_image'] === 0, $q3['quality_flags']);
    check('prix de test (11 CDF) : « prix_suspect » ; nom « Hgh » : « nom_non_descriptif »', strpos($q3['quality_flags'], 'prix_suspect') !== false && strpos($q3['quality_flags'], 'nom_non_descriptif') !== false);
    nouru_suggest_reset();
    clearSuggestCache($testDb);
    $tel = nouru_suggest($t, 'samsung', ['products' => 6]);
    $junkPos = array_search((string)$junk, array_column($tel['products'], 'id'), true);
    check('autocomplétion : une fiche de mauvaise qualité ne passe pas devant une fiche complète', $junkPos === false || $junkPos > 0);
    $shop = nouru_suggest($t, 'tech gom');
    check('spécialité d\'une boutique déduite de ce qu\'elle vend réellement', strpos($shop['boutiques'][0]['subtitle'] ?? '', 'Téléphones') !== false || strpos($shop['boutiques'][0]['subtitle'] ?? '', 'Chaussures') !== false, $shop['boutiques'][0]['subtitle'] ?? '');

    section('10. Tendances mises à jour immédiatement');
    nouru_suggest_reset();
    $before = nouru_suggest_trends($t, 'Kinshasa');
    $q->execute([null, 'live1', 'baskets', 'baskets', 3, 'Kinshasa']);
    $q->execute([null, 'live2', 'baskets', 'baskets', 3, 'Kinshasa']);
    $q->execute([null, 'live3', 'baskets', 'baskets', 3, 'Kinshasa']);
    $q->execute([null, 'live4', 'baskets', 'baskets', 3, 'Kinshasa']);
    sleep(1); // l'horodatage d'invalidation doit être plus récent que le cache
    nouru_search_touch_stamp('queries');
    nouru_suggest_reset(); // nouvelle requête HTTP = nouvelle mémoire ; le cache FICHIER, lui, doit être périmé par l'horodatage
    $after = nouru_suggest_trends($t, 'Kinshasa');
    $afterTexts = array_map(static fn($x) => nouru_search_fold($x['text']), $after['items']);
    check('une recherche journalisée apparaît dans les tendances sans attendre l\'expiration du cache', ($afterTexts[0] ?? '') === 'baskets', implode(' | ', $afterTexts));

    section('11. Nourú IA (moteur conversationnel local)');
    $say = static function (string $msg, array &$state, int $cust = 0) use ($t): array {
        $r = nab_reply($t, $msg, $state, ['customer_id' => $cust]);
        $state = $r['state'];
        return $r;
    };
    $s = [];
    $r = $say('Bonjour', $s);
    check('salutation : réponse d\'accueil, sans produit', $r['intent_type'] === 'greeting' && !$r['products'] && $r['answer'] !== '');
    $r = $say('je cherche une robe en wax', $s);
    $names = array_map(static fn($p) => nouru_search_fold($p['name']), $r['products']);
    check('recherche : uniquement des robes en wax (pas de chemise en wax)', $names && !array_filter($names, static fn($n) => strpos($n, 'robe') === false), implode(' | ', $names));
    check('recherche : aucun produit de boutique en attente de validation', !in_array($P['pending'], array_column($r['products'], 'product_id'), true));
    check('réponse naturelle : nombre de résultats + question de suivi', (bool)preg_match('/\?\s*$/u', trim($r['answer'])) && strpos($r['answer'], '**') !== false, $r['answer']);
    $prevIds = array_column($r['products'], 'product_id');
    $r = $say('moins cher', $s);
    check('suite du fil : « moins cher » garde la recherche (robes) et baisse les prix', $r['intent_type'] === 'refine' && $r['products'] && !array_filter($r['products'], static fn($p) => strpos(nouru_search_fold($p['name']), 'robe') === false), json_encode(array_column($r['products'], 'name'), JSON_UNESCAPED_UNICODE));
    $r = $say('le premier', $s);
    check('« le premier » : détaille le premier produit montré', $r['intent_type'] === 'pick' && count($r['products']) === 1 && $r['products'][0]['product_id'] === ($s['products'][0] ?? -1));
    $s2 = [];
    $r = $say('un téléphone à moins de 300 dollars', $s2);
    $usd = array_column($r['products'], 'usd');
    check('budget en dollars respecté (téléphones ≤ 300 USD)', $r['products'] && max($usd) <= 300 && !in_array($P['samsung_s23'], array_column($r['products'], 'product_id'), true), json_encode($usd));
    $r = $say('Samsung Galaxy A15', $s2);
    check('« Galaxy A15 » n\'est pas lu comme un budget de 15', $r['products'] && $r['products'][0]['product_id'] === $P['samsung_a15'], json_encode(array_column($r['products'], 'name')));
    $s3 = [];
    $r = $say('Tenue pour un mariage coutumier', $s3);
    check('occasion : propose des produits adaptés (robe, chemise, chaussures)', $r['products'] && !array_filter($r['products'], static fn($p) => !preg_match('/robe|chemise|chaussure|pagne|costume/', nouru_search_fold($p['name']))), json_encode(array_column($r['products'], 'name'), JSON_UNESCAPED_UNICODE));
    $r = $say('Cadeau pour ma mère', $s3);
    check('nouvelle demande après une autre : pas confondue avec un affinage', $r['intent_type'] === 'shopping' && strpos($r['answer'], 'votre mère') !== false, $r['intent_type'] . ' / ' . mb_substr($r['answer'], 0, 80));
    $r = $say('Montre-moi les tendances', $s3);
    check('« Montre-moi… » : une demande, pas une montre (bracelet)', $r['intent_type'] === 'trends' && $r['products'], $r['intent_type']);
    $r = $say('une tondeuse à gazon', $s3);
    check('rien en vente : le dit honnêtement, sans produit inventé', $r['status'] === 'no_match' && !$r['products']);
    $r = $say('comment payer ?', $s3);
    check('question plateforme : faits réels (Mobile Money, Visa)', $r['intent_type'] === 'faq' && strpos($r['answer'], 'Mobile Money') !== false && strpos($r['answer'], 'Visa') !== false);
    $r = $say('où est ma commande ?', $s3, 4);
    check('suivi de commande d\'un client connecté : sa commande réelle', $r['intent_type'] === 'track' && strpos($r['answer'], 'PAY-T-1') !== false, mb_substr($r['answer'], 0, 120));
    $r = $say('qui es-tu ?', $s3);
    check('identité : se présente sans prétendre être humaine', $r['intent_type'] === 'identity' && strpos($r['answer'], 'pas une personne') !== false);
    $r = $say('tu penses quoi de la politique ?', $s3);
    check('hors sujet : réponse polie et recentrage', $r['intent_type'] === 'offtopic');
    $variants = [];
    for ($turn = 0; $turn < 6; $turn++) $variants[nab_reply($t, 'bonjour', ['turns' => $turn], [])['answer']] = true;
    check('réponses variées au fil de la conversation (pas une phrase figée)', count($variants) >= 2, count($variants) . ' formulations');
    $ms = [];
    foreach (['je cherche des baskets', 'moins cher', 'en noir', 'pour homme', 'le premier', 'comment se passe la livraison ?'] as $msg) { $a = microtime(true); $say($msg, $s3); $ms[] = (microtime(true) - $a) * 1000; }
    check(sprintf('rapidité : 95 %% des réponses locales en moins de 400 ms (mesuré : p95 %.0f ms)', p95($ms)), p95($ms) < 400);
} catch (Throwable $e) {
    $failure = $e;
    check('exécution sans exception', false, $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
} finally {
    clearSuggestCache($testDb);
    $admin->exec("DROP DATABASE IF EXISTS `$testDb`");
}

// ── API réelle : lecture seule ────────────────────────────────────────────────────────────────────────────────────
section('12. API réelle (lecture seule)');
$api = rtrim($base, '/') . '/nouru_/app/api_php/';
$get = static function (string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['X-Nouru-No-Log: 1']]);
    $a = microtime(true);
    $o = curl_exec($ch);
    $ms = (microtime(true) - $a) * 1000;
    curl_close($ch);
    $j = json_decode((string)$o, true);
    return [is_array($j) ? $j : [], $ms];
};
[$j] = $get($api . 'api_search_suggest.php?q=rob');
check('api_search_suggest : contrat JSON (suggestions, boutiques, products, trends, took_ms)', !empty($j['success']) && isset($j['suggestions'], $j['boutiques'], $j['products'], $j['trends']['items'], $j['took_ms']), substr(json_encode($j), 0, 200));
$hidden = array_map('intval', $real->query("SELECT p.p_id FROM tbl_product p JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique WHERE b.actif = 0")->fetchAll(PDO::FETCH_COLUMN));
$leak = false;
foreach (['rob', 'mon', 'sne', 'ama', 'gil', 'ess'] as $prefix) {
    [$jj] = $get($api . 'api_search_suggest.php?q=' . $prefix);
    foreach ($jj['products'] ?? [] as $p) if (in_array((int)$p['id'], $hidden, true)) $leak = true;
}
check('aucun produit de boutique en attente dans l\'autocomplétion réelle', !$leak);
$ms = [];
foreach (['c', 'ch', 'cha', 'chau', 'r', 'ro', 'rob', 'robe', 'm', 'mo', 'mon', 'ip', 'iph', 'ipho', 't', 'te', 'tel', 'sac', 'sac a', 'ordi'] as $prefix) { [, $m] = $get($api . 'api_search_suggest.php?q=' . rawurlencode($prefix)); $ms[] = $m; }
check('HTTP : 95 % des réponses d\'autocomplétion en moins de 300 ms (réseau local, amorçage PHP compris)', p95($ms) < 300, sprintf('p95 = %.0f ms, médiane = %.0f ms', p95($ms), $ms[(int)(count($ms) / 2)]));
$before = (int)$real->query('SELECT COUNT(*) FROM nouru_search_queries')->fetchColumn();
$get($api . 'api_smart_search.php?q=chaussures');
$after = (int)$real->query('SELECT COUNT(*) FROM nouru_search_queries')->fetchColumn();
check('recherche lancée par un test (en-tête X-Nouru-No-Log) : rien ajouté au journal', $before === $after, "$before → $after");

// Service Python : produits connexes (lecture seule, vraie base).
$aiCfg = ['port' => 8088, 'token' => ''];
foreach (@file(dirname(__DIR__, 2) . '/ai_services/.env', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
    if (preg_match('/^\s*NOURU_API_(PORT|TOKEN)\s*=\s*(.*)$/', $line, $m)) $aiCfg[strtolower($m[1])] = trim($m[2], " \"'");
}
$seedId = (int)$real->query("SELECT e.product_id FROM tbl_product_embeddings e JOIN tbl_product p ON p.p_id = e.product_id WHERE e.status = 'ready' AND e.image_embedding IS NOT NULL AND p.p_is_active = 1 ORDER BY e.product_id DESC LIMIT 1")->fetchColumn();
$ch = curl_init("http://127.0.0.1:{$aiCfg['port']}/related/$seedId?top_k=10");
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HTTPHEADER => $aiCfg['token'] !== '' ? ['X-Api-Token: ' . $aiCfg['token']] : []]);
$t0 = microtime(true); curl_exec($ch); $coldMs = (microtime(true) - $t0) * 1000; // 1er appel : index éventuellement rechargé (toutes les 60 s)
$t0 = microtime(true); $raw = curl_exec($ch); $relMs = (microtime(true) - $t0) * 1000; curl_close($ch);
$relRes = json_decode((string)$raw, true)['results'] ?? null;
if ($relRes === null) {
    echo "  [--]   service Python arrêté : test /related non exécuté\n";
} else {
    $scores = array_column($relRes, 'score');
    $sorted = $scores; rsort($sorted);
    check('service Python /related : 10 produits, sans le produit lui-même, du plus au moins ressemblant', count($relRes) === 10 && !in_array($seedId, array_column($relRes, 'product_id'), true) && $scores === $sorted, "#$seedId");
    check('service Python /related : réponse en moins de 100 ms (index en mémoire)', $relMs < 100, sprintf('%.0f ms (premier appel : %.0f ms)', $relMs, $coldMs));
}

echo "\n----------------------------------------\nRésultat : $pass réussis, $fail échoués\n";
exit($fail > 0 ? 1 : 0);
