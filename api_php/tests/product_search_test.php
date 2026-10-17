<?php
/**
 * Tests de l'index de recherche produits — exécutés sur une BASE DE TEST COPIÉE (kimrah_search_test), jamais sur
 * les vrais produits. La base de test reçoit la structure (tables, index, déclencheurs) et les données de référence
 * (synonymes, définitions d'attributs, dictionnaire) de la vraie base, lues en lecture seule ; elle est supprimée à la fin.
 * Quelques contrôles en LECTURE SEULE portent sur la vraie base et l'API HTTP.
 *
 *   php nouru_/app/api_php/tests/product_search_test.php [url_base]
 */
$root = dirname(__FILE__, 5);
// Base isolée : le service Python lit la vraie base (identifiants différents), il est donc coupé ici.
define('NOURU_NO_AI_SERVICE', true);
require_once $root . '/style/admin/inc/config.php';       // $pdo (vraie base), $dbhost, $dbuser, $dbpass
require_once dirname(__FILE__, 2) . '/_product_search.php';

$base = $argv[1] ?? 'http://localhost/00/htdocs/EVANTO/KIMRAH';
$testDb = 'kimrah_search_test';
$real = $pdo;
$pass = 0; $fail = 0; $skipped = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [OK]   $name\n"; } else { $fail++; echo "  [FAIL] $name" . ($detail !== '' ? " -> $detail" : '') . "\n"; }
}
function skip(string $name, string $why): void { global $skipped; $skipped++; echo "  [NON EXÉCUTÉ] $name — $why\n"; }
function section(string $t): void { echo "\n== $t ==\n"; }

// ── Base de test : copie de la structure ────────────────────────────────────────────────────────────────────────
$admin = new PDO("mysql:host=$dbhost;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$admin->exec("DROP DATABASE IF EXISTS `$testDb`");
$admin->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$tables = ['tbl_product', 'tbl_top_category', 'tbl_mid_category', 'tbl_end_category', 'tbl_boutiques', 'tbl_product_attributes', 'tbl_product_size', 'tbl_size',
    'tbl_product_color', 'tbl_color', 'tbl_product_ai_metadata', 'tbl_product_embeddings', 'tbl_product_vectors', 'tbl_ai_jobs',
    'nouru_product_search_index', 'nouru_search_synonyms', 'nouru_attribute_definitions', 'tbl_search_dictionary'];
$t = new PDO("mysql:host=$dbhost;dbname=$testDb;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
foreach ($tables as $table) {
    $ddl = $real->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
    $t->exec($ddl);
}
foreach (['nouru_search_synonyms', 'nouru_attribute_definitions', 'tbl_search_dictionary'] as $table) {
    $t->exec("INSERT INTO `$testDb`.`$table` SELECT * FROM `kimrah`.`$table`");
}
foreach ($real->query("SELECT trigger_name FROM information_schema.triggers WHERE trigger_schema = 'kimrah' AND event_object_table IN ('tbl_product','tbl_ai_jobs','tbl_product_size','tbl_product_color','tbl_product_attributes','tbl_product_ai_metadata','tbl_top_category','tbl_mid_category','tbl_end_category','tbl_boutiques')")->fetchAll(PDO::FETCH_COLUMN) as $trg) {
    $ddl = $real->query("SHOW CREATE TRIGGER `$trg`")->fetch(PDO::FETCH_NUM)[2];
    $t->exec($ddl);
}
// Données minimales : catégories et boutique.
$t->exec("INSERT INTO tbl_top_category (tcat_id, tcat_name, image_categorie, icon_class, show_on_menu) VALUES (1, 'Electronique', '', '', 1)");
$t->exec("INSERT INTO tbl_mid_category (mcat_id, mcat_name, image_mid_cat, tcat_id) VALUES (1, 'Telephones', '', 1)");
$t->exec("INSERT INTO tbl_end_category (ecat_id, ecat_name, slug, mcat_id, image) VALUES (1, 'Smartphones', 'smartphones', 1, '')");
$t->exec("INSERT INTO tbl_boutiques (id_proprietaire, nom_boutique, type_boutique, actif) VALUES (1, '@test_shop', 'Mode', 1)");

function newProduct(PDO $t, string $name, array $o = []): int {
    $st = $t->prepare("INSERT INTO tbl_product (nom_boutique, p_name, sku, p_old_price, p_current_price, product_currency, p_qty, p_featured_photo, p_video,
        p_description, p_short_description, p_feature, p_condition, p_return_policy, p_total_view, p_is_featured, p_is_active, ecat_id, tcat_id, mcat_id, actif, offre_speciale, p_is_new)
        VALUES ('@test_shop', ?, NULL, '0', ?, ?, ?, 'x.jpg', '', ?, ?, '', '', '', 0, 0, ?, 1, 1, 1, ?, 0, 1)");
    $st->execute([$name, $o['price'] ?? '28500', $o['currency'] ?? 'CDF', $o['qty'] ?? 5, $o['desc'] ?? 'Un produit de test', $o['short'] ?? '', $o['active'] ?? 1, $o['active'] ?? 1]);
    return (int)$t->lastInsertId();
}
function openJobs(PDO $t, string $type, int $pid): int {
    $st = $t->prepare("SELECT COUNT(*) FROM tbl_ai_jobs WHERE job_type = ? AND product_id = ? AND status IN ('queued','retry','processing')");
    $st->execute([$type, $pid]);
    return (int)$st->fetchColumn();
}
function indexRow(PDO $t, int $pid): ?array {
    $st = $t->prepare('SELECT * FROM nouru_product_search_index WHERE product_id = ?');
    $st->execute([$pid]);
    return $st->fetch() ?: null;
}

try {
    section('1. Schéma de la base de test');
    $trgCount = (int)$t->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = '$testDb'")->fetchColumn();
    check('les 18 déclencheurs sont copiés (produit, file, tailles, couleurs, attributs, IA, catégories, boutiques)', $trgCount === 18, (string)$trgCount);
    check('index FULLTEXT de recherche présent', (bool)$t->query("SHOW INDEX FROM nouru_product_search_index WHERE Index_type = 'FULLTEXT'")->fetchColumn());
    check('index unique de dédoublonnage présent', (bool)$t->query("SHOW INDEX FROM tbl_ai_jobs WHERE Key_name = 'uq_ai_jobs_dedupe' AND Non_unique = 0")->fetchColumn());
    check('synonymes de référence copiés', (int)$t->query('SELECT COUNT(*) FROM nouru_search_synonyms')->fetchColumn() >= 30);

    section('2. Création, file et dédoublonnage');
    $pid = newProduct($t, 'Téléphone Samsung Galaxy A15', ['desc' => 'Smartphone 128 Go, écran 6,5 pouces, batterie 5000 mAh', 'price' => '28500']);
    check('la création met UN job en file (déclencheur)', openJobs($t, 'search_index', $pid) === 1);
    $t->exec("UPDATE tbl_product SET p_current_price = '30000' WHERE p_id = $pid");
    $t->exec("UPDATE tbl_product SET p_qty = 4 WHERE p_id = $pid");
    $t->exec("UPDATE tbl_product SET p_description = 'Smartphone 128 Go, écran 6,5 pouces' WHERE p_id = $pid");
    check('3 modifications = toujours UN seul job ouvert (pas de doublon)', openJobs($t, 'search_index', $pid) === 1);
    nouru_search_enqueue($t, $pid, 'updated');
    nouru_search_enqueue($t, $pid, 'updated');
    check('enqueue répété = toujours UN seul job', openJobs($t, 'search_index', $pid) === 1);
    $stats = nouru_search_run_jobs($t, 20, 5.0);
    $row = indexRow($t, $pid);
    check('le job est traité et le produit indexé', $stats['done'] >= 1 && $row && $row['status'] === 'indexed', json_encode($stats));
    check('plus aucun job ouvert après traitement', openJobs($t, 'search_index', $pid) === 0);
    $t->exec("UPDATE tbl_product SET p_total_view = p_total_view + 1 WHERE p_id = $pid");
    check('un simple compteur de vues ne crée aucun job', openJobs($t, 'search_index', $pid) === 0);
    check('un job IA (embeddings) est créé pour un nouveau produit, une seule fois', openJobs($t, 'product_index', $pid) === 1);

    section('3. Contenu indexé et cohérence prix / devise / stock');
    check('texte normalisé (minuscules, sans accents)', $row && strpos($row['search_text'], 'telephone samsung galaxy') !== false);
    check('catégorie dans l\'index', $row && strpos($row['category_path'], 'Electronique') !== false);
    check('nom original conservé dans tbl_product', $t->query("SELECT p_name FROM tbl_product WHERE p_id = $pid")->fetchColumn() === 'Téléphone Samsung Galaxy A15');
    check('prix : valeur et devise copiées', $row && abs((float)$row['price_value'] - 30000) < 0.01 && $row['currency'] === 'CDF');
    check('prix converti en USD (30 000 CDF = 10,53 USD)', $row && abs((float)$row['price_usd'] - 10.53) < 0.02, (string)($row['price_usd'] ?? ''));
    check('stock et visibilité copiés', $row && (int)$row['in_stock'] === 1 && (int)$row['is_public'] === 1);

    section('4. Recherche : accents, synonymes, fautes, préfixes');
    $q = static fn(string $text, array $f = []) => nouru_search_candidates($t, $text, $f)['hits'];
    check('recherche exacte', isset($q('samsung')[$pid]));
    check('majuscules et accents ignorés (« TÉLÉPHONE »)', isset($q('TÉLÉPHONE')[$pid]));
    check('synonyme « portable » trouve « téléphone »', isset($q('portable')[$pid]));
    check('synonyme « gsm »', isset($q('gsm samsung')[$pid]));
    check('faute de frappe « samsng » corrigée', isset($q('samsng')[$pid]));
    check('préfixe long « smartph »', isset($q('smartph')[$pid]));
    check('mot absent : aucun résultat', !isset($q('ordinateur')[$pid]));

    section('5. Suspension, réactivation, stock nul');
    $t->exec("UPDATE tbl_product SET p_is_active = 0, actif = 0 WHERE p_id = $pid");
    check('la suspension crée un job', openJobs($t, 'search_index', $pid) === 1);
    nouru_search_run_jobs($t, 20, 5.0);
    check('produit suspendu : exclu de la recherche publique', !isset($q('samsung')[$pid]));
    check('produit suspendu : conservé dans l\'index (is_public = 0)', (int)indexRow($t, $pid)['is_public'] === 0);
    $t->exec("UPDATE tbl_product SET p_is_active = 1 WHERE p_id = $pid");
    nouru_search_run_jobs($t, 20, 5.0);
    check('produit réactivé : de nouveau trouvé (règle p_is_active OU actif)', isset($q('samsung')[$pid]));
    // Boutique en attente de validation (actif = 0) : produits masqués ; validation : de nouveau visibles.
    $t->exec("UPDATE tbl_boutiques SET actif = 0 WHERE nom_boutique = '@test_shop'");
    check('boutique mise en attente : ses produits repassent dans la file', openJobs($t, 'search_index', $pid) === 1);
    nouru_search_run_jobs($t, 20, 5.0);
    check('boutique en attente de validation : produit non public dans l\'index', (int)indexRow($t, $pid)['is_public'] === 0);
    check('boutique en attente de validation : produit exclu de la recherche', !isset($q('samsung')[$pid]));
    $t->exec("UPDATE tbl_boutiques SET actif = 1 WHERE nom_boutique = '@test_shop'");
    nouru_search_run_jobs($t, 20, 5.0);
    check('boutique validée : produit de nouveau trouvé', isset($q('samsung')[$pid]));
    $t->exec("UPDATE tbl_product SET p_qty = 0 WHERE p_id = $pid");
    nouru_search_run_jobs($t, 20, 5.0);
    check('stock nul : le produit reste trouvable (épuisé ≠ supprimé)', isset($q('samsung')[$pid]));
    check('stock nul : exclu seulement avec le filtre « en stock »', !isset($q('samsung', ['in_stock' => 1])[$pid]));
    $t->exec("UPDATE tbl_product SET p_qty = 3 WHERE p_id = $pid");
    nouru_search_run_jobs($t, 20, 5.0);

    section('6. Filtres de prix (devise convertie)');
    check('max 5 USD : exclu (10,53 USD)', !isset($q('samsung', ['max_usd' => 5])[$pid]));
    check('entre 5 et 20 USD : inclus', isset($q('samsung', ['min_usd' => 5, 'max_usd' => 20])[$pid]));
    $usd = newProduct($t, 'Casque audio Bluetooth', ['price' => '25', 'currency' => 'USD']);
    nouru_search_run_jobs($t, 20, 5.0);
    check('produit en USD : 25 USD = 25 USD', abs((float)indexRow($t, $usd)['price_usd'] - 25) < 0.01);
    check('synonyme « casque » ↔ « ecouteur »', isset($q('ecouteur')[$usd]));

    section('7. Suppression');
    $t->prepare("INSERT INTO tbl_product_embeddings (product_id, text_embedding, embedding_dim, model_name, status) VALUES (?, '[]', 512, 'test', 'ready')")->execute([$usd]);
    $t->exec("DELETE FROM tbl_product WHERE p_id = $usd");
    check('la suppression crée un job', openJobs($t, 'search_index', $usd) === 1);
    nouru_search_run_jobs($t, 20, 5.0);
    check('produit supprimé : retiré de l\'index', indexRow($t, $usd) === null);
    check('produit supprimé : embeddings dérivés retirés', (int)$t->query("SELECT COUNT(*) FROM tbl_product_embeddings WHERE product_id = $usd")->fetchColumn() === 0);
    check('produit supprimé : introuvable', !isset($q('casque')[$usd]));

    section('8. Échecs et nouvelles tentatives');
    $bad = newProduct($t, 'Produit qui échoue à l\'indexation', ['desc' => str_repeat('texte long ', 30)]);
    $t->exec("ALTER TABLE nouru_product_search_index MODIFY search_text VARCHAR(10) NOT NULL");
    $t->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
    $s1 = nouru_search_run_jobs($t, 20, 5.0);
    $job = $t->query("SELECT status, attempts, last_error, run_after FROM tbl_ai_jobs WHERE product_id = $bad AND job_type = 'search_index' ORDER BY id DESC LIMIT 1")->fetch();
    check('échec : la tâche passe en « retry » avec son message d\'erreur', $job && $job['status'] === 'retry' && strlen((string)$job['last_error']) > 5 && (int)$job['attempts'] === 1, json_encode($job));
    check('échec : nouvelle tentative différée (run_after dans le futur)', $job && strtotime((string)$job['run_after']) > time());
    $s2 = nouru_search_run_jobs($t, 20, 5.0);
    check('la tâche n\'est pas rejouée avant son heure', $s2['done'] + $s2['retry'] + $s2['failed'] === 0, json_encode($s2));
    check('échec : toujours UN seul job ouvert', openJobs($t, 'search_index', $bad) === 1);
    $t->exec("SET SESSION sql_mode = ''");
    $t->exec("ALTER TABLE nouru_product_search_index MODIFY search_text MEDIUMTEXT NOT NULL");
    $t->exec("UPDATE tbl_ai_jobs SET run_after = NULL WHERE product_id = $bad AND job_type = 'search_index'");
    $s3 = nouru_search_run_jobs($t, 20, 5.0);
    check('après correction : la nouvelle tentative réussit', $s3['done'] >= 1 && indexRow($t, $bad)['status'] === 'indexed', json_encode($s3));
    // Échec définitif
    $t->exec("ALTER TABLE nouru_product_search_index MODIFY search_text VARCHAR(10) NOT NULL");
    $t->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
    $t->exec("UPDATE tbl_product SET p_description = 'autre texte tres long pour echouer encore une fois' WHERE p_id = $bad");
    for ($i = 0; $i < 4; $i++) {
        $t->exec("UPDATE tbl_ai_jobs SET run_after = NULL WHERE product_id = $bad AND job_type = 'search_index'");
        nouru_search_run_jobs($t, 5, 5.0);
    }
    $final = $t->query("SELECT status, attempts FROM tbl_ai_jobs WHERE product_id = $bad AND job_type = 'search_index' ORDER BY id DESC LIMIT 1")->fetch();
    check('après 3 tentatives : échec définitif (« failed »)', $final && $final['status'] === 'failed', json_encode($final));
    check('échec définitif : le job n\'est plus « ouvert » (une nouvelle modification en crée un autre)', openJobs($t, 'search_index', $bad) === 0);
    $t->exec("SET SESSION sql_mode = ''");
    $t->exec("ALTER TABLE nouru_product_search_index MODIFY search_text MEDIUMTEXT NOT NULL");
    $t->exec("UPDATE tbl_product SET p_description = 'texte corrige' WHERE p_id = $bad");
    check('nouvelle modification après un échec définitif : nouveau job', openJobs($t, 'search_index', $bad) === 1);
    nouru_search_run_jobs($t, 5, 5.0);

    section('9. Tâches bloquées et modifications pendant le traitement');
    $t->exec("INSERT INTO tbl_ai_jobs (job_type, product_id, status, attempts, started_at) VALUES ('search_index', 999001, 'processing', 1, NOW() - INTERVAL 20 MINUTE)");
    check('une tâche « processing » abandonnée est récupérée', nouru_search_reap($t) === 1 && $t->query("SELECT status FROM tbl_ai_jobs WHERE product_id = 999001")->fetchColumn() === 'retry');
    $t->exec("DELETE FROM tbl_ai_jobs WHERE product_id = 999001");
    $p2 = newProduct($t, 'Chaussures de sport');
    $job = nouru_search_claim($t, 'test-worker');
    sleep(1);
    $t->exec("UPDATE tbl_product SET p_name = 'Chaussures de sport légères' WHERE p_id = $p2");   // modifié pendant le traitement
    $t->prepare("UPDATE tbl_ai_jobs SET status = IF(updated_at > started_at, 'queued', 'done'), finished_at = NOW() WHERE id = ?")->execute([$job['id']]);
    check('modifié pendant le traitement : le job est remis en file (la modification n\'est pas perdue)', $t->query("SELECT status FROM tbl_ai_jobs WHERE id = {$job['id']}")->fetchColumn() === 'queued');
    nouru_search_run_jobs($t, 5, 5.0);

    section('10. Réindexation complète idempotente');
    $before = (int)$t->query('SELECT COUNT(*) FROM nouru_product_search_index')->fetchColumn();
    foreach ($t->query('SELECT p_id FROM tbl_product')->fetchAll(PDO::FETCH_COLUMN) as $id) nouru_search_index_product($t, (int)$id, false);
    foreach ($t->query('SELECT p_id FROM tbl_product')->fetchAll(PDO::FETCH_COLUMN) as $id) nouru_search_index_product($t, (int)$id, false);
    $after = (int)$t->query('SELECT COUNT(*) FROM nouru_product_search_index')->fetchColumn();
    check('réindexer deux fois ne crée pas de doublons', $before === $after, "$before -> $after");
    check('autant de lignes d\'index que de produits', $after === (int)$t->query('SELECT COUNT(*) FROM tbl_product')->fetchColumn());

    section('10b. Données liées : tailles, couleurs, attributs, IA, catégories');
    $p3 = newProduct($t, 'Sandale été', ['desc' => 'Sandale légère']);
    nouru_search_run_jobs($t, 20, 5.0);
    $t->exec("INSERT INTO tbl_size (size_id, size_name) VALUES (901, 'XXL-TEST')");
    $t->exec("INSERT INTO tbl_product_size (size_id, p_id) VALUES (901, $p3)");
    check('ajout d\'une taille → job d\'indexation', openJobs($t, 'search_index', $p3) === 1);
    nouru_search_run_jobs($t, 20, 5.0);
    check('la taille est cherchable', strpos((string)indexRow($t, $p3)['keywords'], 'xxl test') !== false);
    $t->exec("INSERT INTO tbl_color (color_id, color_name, color_code) VALUES (901, 'Turquoise', '#30D5C8')");
    $t->exec("INSERT INTO tbl_product_color (color_id, p_id) VALUES (901, $p3)");
    nouru_search_run_jobs($t, 20, 5.0);
    check('ajout d\'une couleur → cherchable (« turquoise »)', isset(nouru_search_candidates($t, 'sandale turquoise')['hits'][$p3]));
    $t->exec("INSERT INTO tbl_product_attributes (p_id, attr_name, attr_value, confidence) VALUES ($p3, 'marque', 'Havaianas', 'test')");
    nouru_search_run_jobs($t, 20, 5.0);
    check('attribut « marque » (alias) → marque de l\'index', indexRow($t, $p3)['brand'] === 'Havaianas');
    $t->exec("UPDATE tbl_product_attributes SET attr_value = 'Ipanema' WHERE p_id = $p3 AND attr_name = 'marque'");
    nouru_search_run_jobs($t, 20, 5.0);
    check('modification d\'attribut → index mis à jour', indexRow($t, $p3)['brand'] === 'Ipanema');
    $t->exec("DELETE FROM tbl_product_size WHERE p_id = $p3");
    check('suppression de taille → job', openJobs($t, 'search_index', $p3) === 1);
    nouru_search_run_jobs($t, 20, 5.0);
    check('taille retirée de l\'index', strpos((string)indexRow($t, $p3)['keywords'], 'xxl test') === false);
    $t->exec("INSERT INTO tbl_product_ai_metadata (product_id, product_type, style, gender_target, auto_tags, nsfw_flag, created_at, updated_at) VALUES ($p3, 'tong', 'plage', 'unisexe', 'ete,plage', 0, NOW(), NOW())");
    nouru_search_run_jobs($t, 20, 5.0);
    check('métadonnées IA → cherchables (« tong »)', isset(nouru_search_candidates($t, 'tong')['hits'][$p3]));
    $t->exec("UPDATE tbl_end_category SET ecat_name = 'Smartphones et mobiles' WHERE ecat_id = 1");
    $catJobs = (int)$t->query("SELECT COUNT(*) FROM tbl_ai_jobs WHERE job_type = 'search_index' AND status IN ('queued','retry')")->fetchColumn();
    check('renommage de catégorie → tous ses produits en file', $catJobs >= 3, (string)$catJobs);
    nouru_search_run_jobs($t, 50, 5.0);
    check('nouveau nom de catégorie dans l\'index', strpos((string)indexRow($t, $p3)['category_path'], 'Smartphones et mobiles') !== false);

    section('10c. Unités, référence exacte, intention prix, produits anciens');
    $pu = newProduct($t, 'Téléphone Tecno Spark 256 Go', ['desc' => 'Mémoire 8 GB RAM']);
    $t->exec("UPDATE tbl_product SET sku = 'TEC-SPK-256' WHERE p_id = $pu");
    nouru_search_run_jobs($t, 20, 5.0);
    check('« 256 Go » = « 256gb » = « 256 GB »', isset(nouru_search_candidates($t, 'telephone 256gb')['hits'][$pu]) && isset(nouru_search_candidates($t, 'téléphone 256 GB')['hits'][$pu]));
    check('« 8 Go de RAM » trouve « 8 GB RAM »', isset(nouru_search_candidates($t, '8 Go de RAM')['hits'][$pu]));
    $sku = nouru_search_candidates($t, 'TEC-SPK-256')['hits'];
    check('référence SKU exacte : premier résultat', $sku && array_key_first($sku) === $pu);
    check('« pas trop cher » détecté comme intention prix (et non cherché comme mot)', !empty(nouru_search_candidates($t, 'téléphone pas trop cher')['cheap']) && isset(nouru_search_candidates($t, 'téléphone pas trop cher')['hits'][$pu]));
    $infinix = newProduct($t, 'Infinix Hot 40', ['desc' => 'Ecran 6,7 pouces']);
    nouru_search_run_jobs($t, 20, 5.0);
    check('« téléphone » trouve un Infinix sans le mot téléphone (synonyme à sens unique)', isset(nouru_search_candidates($t, 'telephone')['hits'][$infinix]));
    $iphone = newProduct($t, 'iPhone 13');
    nouru_search_run_jobs($t, 20, 5.0);
    check('… mais « iphone » ne renvoie pas les autres téléphones', !isset(nouru_search_candidates($t, 'iphone')['hits'][$pu]) && isset(nouru_search_candidates($t, 'iphone')['hits'][$iphone]));
    // Produits anciens : 450 produits plus récents ne doivent pas masquer le plus ancien (ancienne limite de 400).
    $oldest = newProduct($t, 'Radio vintage Grundig');
    $values = [];
    for ($i = 0; $i < 450; $i++) $values[] = "('@test_shop','Article de remplissage $i',NULL,'0','1000','CDF',1,'x.jpg','','','','','','',0,0,1,1,1,1,1,0,1)";
    $t->exec("INSERT INTO tbl_product (nom_boutique, p_name, sku, p_old_price, p_current_price, product_currency, p_qty, p_featured_photo, p_video, p_description, p_short_description, p_feature, p_condition, p_return_policy, p_total_view, p_is_featured, p_is_active, ecat_id, tcat_id, mcat_id, actif, offre_speciale, p_is_new) VALUES " . implode(',', $values));
    nouru_search_run_jobs($t, 1000, 60.0);
    check('produit ancien trouvé malgré 450 produits plus récents', isset(nouru_search_candidates($t, 'grundig')['hits'][$oldest]));
    $page = nouru_search_candidates($t, 'article remplissage', [], 1000)['hits'];
    check('pas de doublons dans les candidats', count($page) === count(array_unique(array_keys($page))) && count($page) >= 450, (string)count($page));

    section('10d. Recherche sémantique : dégradation contrôlée');
    $t0 = microtime(true);
    $down = nouru_semantic_search('chaussures', 10, ['mode' => 'hybrid', 'port' => 1, 'timeout_ms' => 800]);
    check('service IA injoignable : statut « unavailable », sans erreur fatale', in_array($down['status'], ['unavailable', 'timeout'], true) && $down['hits'] === [], json_encode($down));
    check('service IA injoignable : réponse en moins d\'une seconde', microtime(true) - $t0 < 1.0);
    $off = nouru_semantic_search('chaussures', 10, ['mode' => 'off']);
    check('mode « off » : aucun appel au service', $off['status'] === 'disabled');
} finally {
    $admin->exec("DROP DATABASE IF EXISTS `$testDb`");
}

// ── Contrôles en lecture seule sur la vraie base et l'API ────────────────────────────────────────────────────────
section('11. Vraie base (lecture seule)');
$products = (int)$real->query('SELECT COUNT(*) FROM tbl_product')->fetchColumn();
$indexed = (int)$real->query('SELECT COUNT(*) FROM nouru_product_search_index')->fetchColumn();
check('index complet : un enregistrement par produit', $products === $indexed, "$products produits / $indexed index");
$vis = (int)$real->query("SELECT COUNT(*) FROM tbl_product p JOIN nouru_product_search_index i ON i.product_id = p.p_id WHERE i.is_public <> IF((p.p_is_active = 1 OR p.actif = 1) AND NOT EXISTS (SELECT 1 FROM tbl_boutiques bv WHERE bv.nom_boutique = p.nom_boutique AND bv.actif = 0), 1, 0)")->fetchColumn();
check('visibilité de l\'index = règle du catalogue (p_is_active OU actif, boutique non en attente)', $vis === 0, "$vis écart(s)");
$rows = $real->query('SELECT p.p_current_price, p.product_currency, p.p_qty, i.price_usd, i.in_stock FROM tbl_product p JOIN nouru_product_search_index i ON i.product_id = p.p_id')->fetchAll(PDO::FETCH_ASSOC);
$badPrice = 0; $badStock = 0;
foreach ($rows as $r) {
    if (abs(nouru_search_to_usd(nouru_search_money($r['p_current_price']), (string)$r['product_currency']) - (float)$r['price_usd']) > 0.02) $badPrice++;
    if (((int)$r['p_qty'] > 0 ? 1 : 0) !== (int)$r['in_stock']) $badStock++;
}
check('prix et devises de l\'index cohérents avec tbl_product', $badPrice === 0, "$badPrice écart(s)");
check('stock de l\'index cohérent avec tbl_product', $badStock === 0, "$badStock écart(s)");
$openDup = (int)$real->query("SELECT COUNT(*) FROM (SELECT job_type, product_id FROM tbl_ai_jobs WHERE status IN ('queued','retry','processing') GROUP BY job_type, product_id HAVING COUNT(*) > 1) d")->fetchColumn();
check('aucun job ouvert en double dans la vraie file', $openDup === 0);

section('12. API publique existante (lecture seule)');
function get(string $url): array { $ch = curl_init($url); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ["X-Nouru-No-Log: 1"]]); $o = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); $j = json_decode((string)$o, true); return is_array($j) ? $j + ['_http' => $c] : ['_http' => $c, '_raw' => $o]; }
$api = $base . '/nouru_/app/api_php/';
$r = get($api . 'api_smart_search.php?q=chaussures&limit=12');
check('api_smart_search : forme de réponse inchangée', !empty($r['success']) && isset($r['products'], $r['suggestions'], $r['categories'], $r['total_results'], $r['page']), json_encode(array_keys($r)));
check('api_smart_search : utilise l\'index', ($r['search']['engine'] ?? '') === 'index');
$hidden = $real->query("SELECT p_id FROM tbl_product WHERE p_is_active = 0 AND actif = 0 LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);
$leak = 0;
foreach (['chaussures', 'robe', 'telephone', 'sac', 'montre'] as $word) {
    $res = get($api . 'api_smart_search.php?q=' . urlencode($word) . '&limit=50');
    foreach ($res['products'] ?? [] as $p) if (in_array((int)($p['product_id'] ?? $p['id']), array_map('intval', $hidden), true)) $leak++;
}
check('produits suspendus : jamais renvoyés par la recherche publique', $leak === 0, "$leak fuite(s)");
$r = get($api . 'api_smart_search.php?q=chaussurs&limit=12');
check('faute de frappe « chaussurs » : résultats', ($r['total_results'] ?? 0) > 0);
$r = get($api . 'api_smart_search.php?q=chaussures&min_price=1&max_price=100&price_currency=USD&limit=12');
check('filtre prix de l\'API toujours fonctionnel', !empty($r['success']));
$r = get($api . 'api_home_mobile.php?limit=10');
check('accueil mobile (catalogue) toujours fonctionnel', !empty($r['success']), (string)($r['_http'] ?? ''));
$r = get($api . 'api_catalog_changes.php?since_id=0');
check('synchronisation du catalogue toujours fonctionnelle', !empty($r['success']));

$r1 = get($api . 'api_smart_search.php?q=' . urlencode('t-shirt') . '&limit=8&page=1');
$r2 = get($api . 'api_smart_search.php?q=' . urlencode('t-shirt') . '&limit=8&page=2');
$ids1 = array_map(static fn($p) => (string)$p['id'], $r1['products'] ?? []);
$ids2 = array_map(static fn($p) => (string)$p['id'], $r2['products'] ?? []);
check('pagination : aucun produit en double entre les pages', !array_intersect($ids1, $ids2) && ($r1['total_results'] ?? -1) === ($r2['total_results'] ?? -2), json_encode([count($ids1), count($ids2), $r1['total_results'] ?? null]));
$r = get($api . 'api_smart_search.php?q=' . urlencode('Ultra Cotton'));
check('produit le plus ancien du catalogue (#83) trouvé', in_array('83', array_map(static fn($p) => (string)$p['id'], $r['products'] ?? []), true));
$r = get($api . 'api_smart_search.php?q=' . rawurlencode("t\xE9l\xE9phone"));   // requête en Windows-1252 (accents mal encodés)
check('requête mal encodée : réponse JSON valide (avant : réponse vide)', !empty($r['success']), (string)($r['_http'] ?? ''));
$r = get($api . 'api_smart_search.php?q=chaussures&limit=12');
check('contrat JSON : pas de champs internes ajoutés (_textScore, _usd)', !array_filter($r['products'] ?? [], static fn($p) => array_key_exists('_textScore', $p) || array_key_exists('_usd', $p)));

section('13. Service IA (Python)');
$health = get('http://127.0.0.1:8088/health');
$aiUp = !empty($health['ok']);
if ($aiUp) {
    check('service IA en ligne (port 8088, écoute locale)', true);
    $r = get($api . 'api_smart_search.php?q=' . urlencode('chaussures confortables') . '&semantic=hybrid');
    check('recherche hybride : réponse valide et appel IA réussi', !empty($r['success']) && ($r['search']['semantic'] ?? '') === 'ok', json_encode($r['search'] ?? null));
    $r = get($api . 'api_smart_search.php?q=Chaussures&semantic=hybrid');
    check('titre exact : le service IA n\'est pas appelé (correspondance exacte prioritaire)', ($r['search']['semantic'] ?? '') === 'not_used', json_encode($r['search'] ?? null));
    @touch(nouru_semantic_breaker_file());
    $r = get($api . 'api_smart_search.php?q=' . urlencode('chaussures confortables') . '&semantic=hybrid');
    check('IA marquée indisponible : la recherche texte répond quand même', !empty($r['success']) && ($r['search']['semantic'] ?? '') === 'unavailable' && ($r['total_results'] ?? 0) > 0, json_encode($r['search'] ?? null));
    @unlink(nouru_semantic_breaker_file());
    $photo = dirname(__DIR__, 2) . '/src/uploads/product_photos/@Michou/product-featured-1791159274-029224dca7438019.jpg';
    if (is_file($photo)) {
        $ch = curl_init($api . 'api_visual_search.php');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_POSTFIELDS => ['image' => new CURLFile($photo, 'image/jpeg', 'iphone.jpg')]]);
        $v = json_decode((string)curl_exec($ch), true) ?: [];
        curl_close($ch);
        $vids = array_map(static fn($p) => (int)$p['id'], $v['products'] ?? []);
        check('recherche par photo : la photo de l\'iPhone 15 (#274) le retrouve en premier', ($vids[0] ?? 0) === 274, json_encode($vids));
        check('recherche par photo : uniquement des produits proches (seuil), pas tout le catalogue', count($vids) > 0 && count($vids) <= 10, (string)count($vids));
    } else {
        skip('recherche par photo', 'photo de référence absente');
    }
} else {
    skip('recherche hybride et par photo', 'service IA arrêté : lancez ai_services\\start-ai.ps1');
}
$ch = curl_init($api . 'api_ai_search.php?mode=image');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['source' => 'http://169.254.169.254/latest/meta-data'])]);
$v = json_decode((string)curl_exec($ch), true) ?: [];
curl_close($ch);
check('sécurité : une adresse d\'image libre n\'est plus transmise au service IA', ($v['error'] ?? '') === 'use_api_visual_search');
$fake = sys_get_temp_dir() . '/nouru-fake.jpg';
file_put_contents($fake, 'ceci n\'est pas une image');
$ch = curl_init($api . 'api_visual_search.php');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => ['image' => new CURLFile($fake, 'image/jpeg', 'x.jpg')]]);
$v = json_decode((string)curl_exec($ch), true) ?: [];
curl_close($ch);
@unlink($fake);
check('sécurité : faux fichier image refusé (type vérifié sur le contenu)', ($v['error'] ?? '') === 'invalid_image_type');

section('14. Publication existante (sans écriture)');
$ch = curl_init($base . '/publish_product.php');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['p_name' => 'Test'])]);
$v = json_decode((string)curl_exec($ch), true) ?: [];
curl_close($ch);
check('publication : une demande incomplète est refusée sans rien écrire', empty($v['success']) && !empty($v['error']), json_encode($v));

section('Non exécuté');
skip('publication complète d\'un produit', 'écrirait un vrai produit ; le flux d\'indexation est couvert par la base de test');
skip('panier et commande', 'live_pro_test.php crée une commande dans la base de développement : non relancé (voir la procédure de base isolée dans docs/RECHERCHE_PRODUITS.md)');

echo "\n----------------------------------------\n";
echo "Résultat : $pass réussis, $fail échoués, $skipped non exécutés\n";
exit($fail > 0 ? 1 : 0);
