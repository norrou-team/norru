<?php
/**
 * Tests : notifications (flux + « marquer comme lue »), exécutés sur les VRAIS fichiers
 * fetch_notifications.php et mark_notification_read.php, mais branchés sur une BASE DE TEST (kimrah_notif_test).
 *
 *  - ouvrir une notification sans id (id = 0, cas de presque toutes les lignes) ne marque qu'elle ;
 *  - la date d'une notification ne change pas quand elle passe en « lue » ;
 *  - le vendeur ne voit pas, et ne marque pas, les notifications adressées à ses abonnés.
 *
 *   php nouru_/app/api_php/tests/notification_read_test.php
 */
$root = dirname(__FILE__, 5);
require_once $root . '/style/admin/inc/config.php';   // $pdo (vraie base : structure seulement), $dbhost, $dbuser, $dbpass

$testDb = 'kimrah_notif_test';
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [OK]   $name\n"; } else { $fail++; echo "  [FAIL] $name" . ($detail !== '' ? " -> $detail" : '') . "\n"; }
}

$pdo->exec("DROP DATABASE IF EXISTS `$testDb`");
$pdo->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach (['notification', 'follow', 'tbl_boutiques', 'tbl_customer', 'tbl_messages', 'tbl_settings', 'tbl_conversations'] as $table) {
    try { $pdo->exec("CREATE TABLE `$testDb`.`$table` LIKE `kimrah`.`$table`"); } catch (Throwable $e) { /* table absente : ignorée */ }
}
$t = new PDO("mysql:host=$dbhost;dbname=$testDb;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// Dossier « harnais » : un config.php qui pointe vers la base de test, résolu en premier par include("style/admin/inc/config.php").
$harness = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nouru_notif_harness_' . getmypid();
@mkdir($harness . '/style/admin/inc', 0777, true);
file_put_contents($harness . '/style/admin/inc/config.php', '<?php $pdo = new PDO(' . var_export("mysql:host=$dbhost;dbname=$testDb;charset=utf8mb4", true) . ', ' . var_export($dbuser, true) . ', ' . var_export($dbpass, true) . ', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);');

/** Exécute un endpoint dans un processus séparé, connecté en tant que $custId. */
function run_endpoint(string $file, int $custId, array $post): array {
    global $harness;
    $runner = $harness . '/run.php';
    // Garde-fou : la configuration résolue DOIT être celle du harnais (sinon arrêt avant toute écriture).
    file_put_contents($runner, '<?php $cfg = (string)stream_resolve_include_path("style/admin/inc/config.php"); if (stripos(str_replace("\\\\", "/", $cfg), ' . var_export(str_replace("\\", "/", $harness), true) . ') !== 0) { echo json_encode(["harness_error" => $cfg]); exit(3); } session_start(); $_SESSION["customer"] = ["cust_id" => ' . $custId . ']; $_POST = ' . var_export($post, true) . '; $_SERVER["REQUEST_METHOD"] = "POST"; include ' . var_export($file, true) . ';');
    // include_path pointe d'abord vers le harnais : le PHP de XAMPP ne cherche pas dans le dossier courant et
    // prendrait sinon le config.php réel situé à côté de l'endpoint.
    $out = shell_exec(escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -d include_path=' . escapeshellarg($harness) . ' ' . escapeshellarg($runner));
    if (strpos((string)$out, 'harness_error') !== false) { fwrite(STDERR, "Harnais non pris en compte : arrêt. $out\n"); exit(2); }
    $json = json_decode((string)substr((string)$out, (int)strpos((string)$out, '{')), true);
    return is_array($json) ? $json : ['raw' => $out];
}

try {
    // Vendeur 9012 (boutique 5), abonné 9011 : identifiants hors de la plage des vrais comptes.
    $t->exec("INSERT INTO tbl_customer (cust_id, cust_name, cust_email) VALUES (9011,'Abonné','a@test'),(9012,'Vendeur','v@test')");
    $t->exec("INSERT INTO tbl_boutiques (id, id_proprietaire, nom_boutique, actif) VALUES (5, 9012, 'Boutique Test', 1)");
    // Lignes SANS id (id = 0) comme en production.
    $t->exec("INSERT INTO notification (id, id_follower, id_boutique, id_product, notification, vues, date_du_suiveur) VALUES
        (0, 9012, 5, NULL, '[FOLLOW_EVENT] Abonné a commence a suivre votre boutique.', 0, '2026-10-01 10:00:00'),
        (0, 9012, 5, NULL, '[FOLLOW_EVENT] Abonné s''est desabonne de votre boutique.', 0, '2026-10-02 11:00:00'),
        (0, 9011, 5, 9,    'vient de publier un nouveau produit', 0, '2026-10-03 12:00:00'),
        (0, 9011, 5, NULL, 'Commande #123456 · Votre colis a été expédié par Boutique Test.', 0, '2026-10-04 13:00:00')");

    $feed = run_endpoint($root . '/fetch_notifications.php', 9012, []);
    $items = array_values(array_filter($feed['feed'] ?? [], static fn($i) => ($i['type'] ?? '') !== 'message'));
    check('flux du vendeur : ses 2 événements d\'abonnement seulement', count($items) === 2, json_encode(array_column($items, 'subtitle'), JSON_UNESCAPED_UNICODE));
    $ids = array_column($items, 'id');
    // Base d'origine : lignes à id = 0 → empreinte « x… » ; depuis le passage de notification.id en AUTO_INCREMENT : id numérique.
    check('chaque notification a un identifiant propre (empreinte « x » ou id numérique)', count(array_unique($ids)) === 2 && count(array_filter($ids, static fn($id) => (bool)preg_match('/^follow-event-(x[0-9a-f]{12}|[1-9]\d*)$/', (string)$id))) === 2, json_encode($ids));

    // Ouvrir UNE notification
    $target = null;
    foreach ($items as $i) if (strpos((string)$i['subtitle'], 'desabonne') !== false) $target = $i;
    $res = run_endpoint($root . '/mark_notification_read.php', 9012, ['scope' => 'notifications', 'id' => (string)($target['id'] ?? '')]);
    check('ouvrir une notification : une seule ligne mise à jour', (int)($res['updated'] ?? -1) === 1, json_encode($res));
    $rows = $t->query("SELECT notification, vues, date_du_suiveur FROM notification ORDER BY date_du_suiveur")->fetchAll();
    check('… c\'est bien celle ouverte', (int)$rows[1]['vues'] === 1 && (int)$rows[0]['vues'] === 0, json_encode($rows, JSON_UNESCAPED_UNICODE));
    check('… et sa date n\'a pas changé', (string)$rows[1]['date_du_suiveur'] === '2026-10-02 11:00:00', (string)$rows[1]['date_du_suiveur']);

    $res = run_endpoint($root . '/mark_notification_read.php', 9011, ['scope' => 'notifications', 'id' => (string)($items[0]['id'] ?? '')]);
    check('un autre client ne peut pas marquer la notification du vendeur', (int)($res['updated'] ?? -1) === 0, json_encode($res));

    // Tout marquer comme lu (vendeur)
    run_endpoint($root . '/mark_notification_read.php', 9012, ['scope' => 'notifications']);
    $rows = $t->query("SELECT id_follower, vues, date_du_suiveur FROM notification ORDER BY date_du_suiveur")->fetchAll();
    check('« Tout lu » du vendeur : ses notifications passent en lues', (int)$rows[0]['vues'] === 1 && (int)$rows[1]['vues'] === 1);
    check('… celles de ses abonnés restent non lues', (int)$rows[2]['vues'] === 0 && (int)$rows[3]['vues'] === 0, json_encode($rows));
    check('… et aucune date n\'a changé', $rows[0]['date_du_suiveur'] === '2026-10-01 10:00:00' && $rows[1]['date_du_suiveur'] === '2026-10-02 11:00:00', json_encode(array_column($rows, 'date_du_suiveur')));

    $feed = run_endpoint($root . '/fetch_notifications.php', 9011, []);
    $mine = array_values(array_filter($feed['feed'] ?? [], static fn($i) => ($i['type'] ?? '') !== 'message'));
    check('l\'abonné voit toujours ses 2 notifications non lues', count(array_filter($mine, static fn($i) => !empty($i['unread']))) === 2, json_encode($mine, JSON_UNESCAPED_UNICODE));
} catch (Throwable $e) {
    $fail++;
    echo "  [FAIL] exception : " . $e->getMessage() . "\n";
} finally {
    $pdo->exec("DROP DATABASE IF EXISTS `$testDb`");
    @unlink($harness . '/run.php');
    @unlink($harness . '/style/admin/inc/config.php');
    @rmdir($harness . '/style/admin/inc'); @rmdir($harness . '/style/admin'); @rmdir($harness . '/style'); @rmdir($harness);
}
echo "\n$pass réussis, $fail échecs\n";
exit($fail > 0 ? 1 : 0);
