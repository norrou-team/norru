<?php
/**
 * Tests : programme ambassadeur du live (commission du code personnel) et API live (lecture seule).
 *
 * Les écritures se font dans une BASE DE TEST (kimrah_live_test) : structure copiée de la vraie base, supprimée à la fin.
 * La vraie base n'est que lue (structure) ; l'API HTTP n'est appelée qu'en lecture (liste des lives).
 *
 *   php nouru_/app/api_php/tests/live_ambassador_test.php [url_base]
 */
$root = dirname(__FILE__, 5);
require_once $root . '/style/admin/inc/config.php';   // $pdo (vraie base), $dbhost, $dbuser, $dbpass
require_once dirname(__FILE__, 2) . '/_commerce_finance.php';

$base = $argv[1] ?? 'http://localhost/00/htdocs/EVANTO/KIMRAH';
$testDb = 'kimrah_live_test';
$real = $pdo;
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [OK]   $name\n"; } else { $fail++; echo "  [FAIL] $name" . ($detail !== '' ? " -> $detail" : '') . "\n"; }
}
function section(string $t): void { echo "\n== $t ==\n"; }

// ── Base de test : toutes les tables de la vraie base, sans données ───────────────────────────────
$real->exec("DROP DATABASE IF EXISTS `$testDb`");
$real->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach ($real->query("SHOW FULL TABLES FROM `kimrah` WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$table]) {
    $real->exec("CREATE TABLE `$testDb`.`$table` LIKE `kimrah`.`$table`");
}
$t = new PDO("mysql:host=$dbhost;dbname=$testDb;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

try {
    section('1. Commission du code ambassadeur d\'un live');
    $t->exec("INSERT INTO tbl_customer (cust_id, cust_name, cust_email) VALUES (10,'Ambassadrice','a@test'),(11,'Acheteur','b@test'),(12,'Vendeur','v@test')");
    $t->exec("INSERT INTO tbl_boutiques (id, id_proprietaire, nom_boutique, actif) VALUES (5, 12, 'Boutique Test', 1), (6, 12, 'Autre Boutique', 1)");
    $amb = nf_activate_affiliate($t, 10);
    check('profil ambassadeur créé automatiquement (code personnel)', !empty($amb['affiliate_code']), json_encode($amb));
    // Coupon tel que le crée l'action « ambassador_coupon » : boutique 5, -8 %, commission 7 % (live #99).
    $t->exec("INSERT INTO tbl_coupons (id, boutique_id, code, discount_type, discount_value, min_order_amount, start_date, end_date, per_user_limit, target_group, status, description)
              VALUES (500, 5, 'L2RATEST', 'percentage', 8, 0, NOW(), NOW() + INTERVAL 7 DAY, 1, 'all', 1, 'Code ambassadeur du live #99')");
    $t->exec("INSERT INTO nouru_coupon_extensions (coupon_id, coupon_category, affiliate_cust_id, live_id, affiliate_commission_rate) VALUES (500, 'influencer', 10, 99, 7)");

    $c = nf_create_pending_commission($t, 'PAY-AMB-1', 11, $amb['affiliate_code'], 5, 1, null, 100.0, 'USD', 'coupon', 500);
    check('achat avec le code : commission de 7 % pour l\'ambassadrice (7 USD sur 100)', $c !== null && abs((float)$c['amount'] - 7.0) < 0.001 && (int)$c['affiliate_cust_id'] === 10, json_encode($c));
    $w = $t->query("SELECT SUM(pending_balance) FROM nouru_wallets WHERE cust_id = 10 AND currency = 'USD'")->fetchColumn();
    check('commission « en attente » dans son portefeuille jusqu\'à la livraison', abs((float)$w - 7.0) < 0.001, (string)$w);

    check('l\'ambassadrice qui achète avec son propre code : aucune commission', nf_create_pending_commission($t, 'PAY-AMB-2', 10, $amb['affiliate_code'], 5, 1, null, 100.0, 'USD', 'coupon', 500) === null);
    check('le vendeur ne touche pas de commission sur sa propre boutique', nf_create_pending_commission($t, 'PAY-AMB-3', 11, nf_activate_affiliate($t, 12)['affiliate_code'], 5, 1, null, 100.0, 'USD', 'coupon', 500) === null);
    check('code utilisé sur une autre boutique : pas de taux du live (règles habituelles → aucune commission)', nf_create_pending_commission($t, 'PAY-AMB-4', 11, $amb['affiliate_code'], 6, 1, null, 100.0, 'USD', 'coupon', 500) === null);
    $t->exec("UPDATE nouru_coupon_extensions SET affiliate_commission_rate = 80 WHERE coupon_id = 500");
    $c2 = nf_create_pending_commission($t, 'PAY-AMB-5', 11, $amb['affiliate_code'], 5, 1, null, 100.0, 'USD', 'coupon', 500);
    check('taux plafonné à 30 %', $c2 !== null && abs((float)$c2['amount'] - 30.0) < 0.001, json_encode($c2));
    check('même paiement compté une seule fois', nf_create_pending_commission($t, 'PAY-AMB-1', 11, $amb['affiliate_code'], 5, 1, null, 100.0, 'USD', 'coupon', 500) === null);
    $settled = nf_settle_commissions($t, 'PAY-AMB-1');
    $av = $t->query("SELECT SUM(available_balance) FROM nouru_wallets WHERE cust_id = 10 AND currency = 'USD'")->fetchColumn();
    check('après livraison : la commission devient disponible', $settled === 1 && abs((float)$av - 7.0) < 0.001, "$settled / $av");
} catch (Throwable $e) {
    $fail++;
    echo "  [FAIL] exception : " . $e->getMessage() . "\n";
} finally {
    $t = null;
    $real->exec("DROP DATABASE IF EXISTS `$testDb`");
}

// ── API réelle : lecture seule ────────────────────────────────────────────────────────────────────
section('2. API live (lecture seule)');
$ch = curl_init(rtrim($base, '/') . '/nouru_/app/api_php/api_live_commerce.php?action=list');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
$a = microtime(true); $raw = curl_exec($ch); $ms = (microtime(true) - $a) * 1000; curl_close($ch);
$j = json_decode((string)$raw, true) ?: [];
$lives = $j['lives'] ?? [];
check('liste des lives : réponse valide', !empty($j['success']) && is_array($lives), substr((string)$raw, 0, 160));
$live = array_values(array_filter($lives, static fn($l) => $l['status'] === 'live'));
$scores = array_map(static fn($l) => (float)($l['activity_score'] ?? -1), $live);
$sorted = $scores; rsort($sorted);
check('lives en cours classés du plus actif au moins actif', $scores === $sorted, json_encode(array_slice($scores, 0, 6)));
check('chaque live expose la boutique et le programme ambassadeur', !$lives || (isset($lives[0]['boutique_name'], $lives[0]['ambassador']['enabled'], $lives[0]['ambassador']['discount_percent'])));
$badAvatar = 0; $checked = 0;
foreach ($lives as $l) foreach ($l['comments'] ?? [] as $c) {
    if (($c['avatar_url'] ?? '') === '' || $checked >= 6) continue;
    $checked++;
    $h = curl_init($c['avatar_url']);
    curl_setopt_array($h, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
    curl_exec($h);
    if ((int)curl_getinfo($h, CURLINFO_HTTP_CODE) !== 200) $badAvatar++;
    curl_close($h);
}
check("photos de profil du chat accessibles ($checked vérifiées)", $badAvatar === 0, "$badAvatar en erreur");
$logos = array_values(array_filter(array_column($lives, 'boutique_logo_url')));
if ($logos) {
    $h = curl_init($logos[0]);
    curl_setopt_array($h, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
    curl_exec($h);
    check('logo de boutique accessible', (int)curl_getinfo($h, CURLINFO_HTTP_CODE) === 200, $logos[0]);
    curl_close($h);
}
echo sprintf("  (liste des lives : %.0f ms)\n", $ms);

echo "\n----------------------------------------\nRésultat : $pass réussis, $fail échoués\n";
exit($fail > 0 ? 1 : 0);
