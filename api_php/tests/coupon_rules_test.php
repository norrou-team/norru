<?php
/**
 * Tests : règles de calcul des coupons (_coupon_rules.php), dans une BASE DE TEST (kimrah_coupon_test).
 *
 *   php nouru_/app/api_php/tests/coupon_rules_test.php
 */
$root = dirname(__FILE__, 5);
require_once $root . '/style/admin/inc/config.php';   // $pdo (vraie base : structure seulement), $dbhost, $dbuser, $dbpass
require_once dirname(__FILE__, 2) . '/_commerce_finance.php';
require_once dirname(__FILE__, 2) . '/_coupon_rules.php';

$testDb = 'kimrah_coupon_test';
$pass = 0; $fail = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [OK]   $name\n"; } else { $fail++; echo "  [FAIL] $name" . ($detail !== '' ? " -> $detail" : '') . "\n"; }
}

$pdo->exec("DROP DATABASE IF EXISTS `$testDb`");
$pdo->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach (['tbl_coupons', 'tbl_coupon_products', 'tbl_product', 'tbl_boutiques'] as $table) {
    $pdo->exec("CREATE TABLE `$testDb`.`$table` LIKE `kimrah`.`$table`");
}
$t = new PDO("mysql:host=$dbhost;dbname=$testDb;charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

try {
    $t->exec("INSERT INTO tbl_boutiques (id, id_proprietaire, nom_boutique, actif) VALUES (5, 9001, 'Boutique A', 1), (6, 9002, 'Boutique B', 1)");
    $t->exec("INSERT INTO tbl_product (p_id, nom_boutique, p_name, p_current_price, p_qty) VALUES (101, 'Boutique A', 'Robe', 100, 5), (102, 'Boutique A', 'Sac', 50, 5), (201, 'Boutique B', 'Montre', 400, 5)");
    // Panier : 2 robes (A), 1 sac (A), 1 montre (B) → A = 250, B = 400, total 650.
    $items = [
        ['product_id' => 101, 'boutique_id' => 5, 'unit_price' => 100, 'quantity' => 2],
        ['product_id' => 102, 'boutique_id' => 5, 'unit_price' => 50, 'quantity' => 1],
        ['product_id' => 201, 'boutique_id' => 6, 'unit_price' => 400, 'quantity' => 1],
    ];

    echo "\n== Base du coupon ==\n";
    $shopCoupon = ['id' => 1, 'boutique_id' => 5, 'is_global' => 1, 'discount_type' => 'percentage', 'discount_value' => 10];
    $base = cr_coupon_base($t, $shopCoupon, $items);
    check('coupon de la boutique A : base = articles de A seulement (250, pas 650)', abs($base['base'] - 250) < 0.001, json_encode($base['base']));
    check('… 10 % = 25 (et non 65 sur tout le panier)', abs(cr_coupon_discount($shopCoupon, $base['base']) - 25) < 0.001);

    $t->exec("INSERT INTO tbl_coupon_products (coupon_id, product_id) VALUES (2, 102)");
    $productCoupon = ['id' => 2, 'boutique_id' => 5, 'is_global' => 0, 'discount_type' => 'percentage', 'discount_value' => 20];
    $base2 = cr_coupon_base($t, $productCoupon, $items);
    check('coupon limité au sac : base = 50', abs($base2['base'] - 50) < 0.001, json_encode($base2['base']));

    $base3 = cr_coupon_base($t, ['id' => 3, 'boutique_id' => 5, 'is_global' => 1], [['product_id' => 201, 'boutique_id' => 6, 'unit_price' => 400, 'quantity' => 1]]);
    check('panier sans article de la boutique : base nulle (coupon refusé)', $base3['base'] == 0.0);

    $noShop = cr_coupon_base($t, ['id' => 4, 'boutique_id' => 0, 'is_global' => 1], $items);
    check('coupon plateforme (sans boutique) : tout le panier', abs($noShop['base'] - 650) < 0.001);

    $lookup = cr_coupon_base($t, $shopCoupon, [['product_id' => 101, 'unit_price' => 100, 'quantity' => 1]]);
    check('boutique de l\'article retrouvée si absente de la ligne', abs($lookup['base'] - 100) < 0.001, json_encode($lookup));

    // Pas de double réduction : un article à prix barré n'entre pas dans la base (sauf coupon de live).
    $t->exec("INSERT INTO tbl_product (p_id, nom_boutique, p_name, p_current_price, p_old_price, p_qty) VALUES (103, 'Boutique A', 'Veste soldée', 80, 120, 5)");
    $withSale = array_merge($items, [['product_id' => 103, 'boutique_id' => 5, 'unit_price' => 80, 'quantity' => 1]]);
    check('article déjà soldé exclu de la base d\'un coupon (250, pas 330)', abs(cr_coupon_base($t, $shopCoupon, $withSale)['base'] - 250) < 0.001);
    check('… mais compté pour un coupon de live', abs(cr_coupon_base($t, $shopCoupon + ['coupon_category' => 'live'], $withSale)['base'] - 330) < 0.001);

    echo "\n== Montant de la réduction ==\n";
    check('montant fixe jamais supérieur à la base', abs(cr_coupon_discount(['discount_type' => 'fixed', 'discount_value' => 80], 50) - 50) < 0.001);
    check('pourcentage plafonné par « réduction maximale »', abs(cr_coupon_discount(['discount_type' => 'percentage', 'discount_value' => 50, 'max_discount' => 30], 250) - 30) < 0.001);
    check('base nulle : aucune réduction', cr_coupon_discount(['discount_type' => 'fixed', 'discount_value' => 10], 0) == 0.0);

    echo "\n== Coupons automatiques ==\n";
    $t->exec("INSERT INTO tbl_coupons (id, boutique_id, code, discount_type, discount_value, min_order_amount, is_automatic, is_global, per_user_limit, target_group, status, start_date, end_date) VALUES
        (10, 5, 'AUTO-A-1', 'percentage', 10, 0, 1, 1, 1, 'all', 1, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 5 DAY),
        (11, 5, 'AUTO-A-OLD', 'percentage', 30, 0, 1, 1, 1, 'all', 1, NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 1 DAY),
        (12, 5, 'AUTO-A-OFF', 'percentage', 30, 0, 1, 1, 1, 'all', 0, NULL, NULL),
        (13, 5, 'CODEA', 'percentage', 40, 0, 0, 1, 1, 'all', 1, NULL, NULL),
        (14, 6, 'AUTO-B-1', 'fixed', 5, 0, 1, 1, 1, 'all', 1, NULL, NULL)");
    // Ancien coupon « automatique » (avant que l'application automatique existe) : reste sans effet.
    $t->exec("INSERT INTO tbl_coupons (id, boutique_id, code, discount_type, discount_value, min_order_amount, is_automatic, is_global, per_user_limit, target_group, status, start_date, end_date, created_at) VALUES
        (15, 5, 'AUTO-A-2025', 'fixed', 10000, 1, 1, 1, 1, 'all', 1, '2025-11-11 00:00:00', '2090-11-11 00:00:00', '2025-11-19 23:51:40')");
    $codes = cr_auto_coupon_codes($t, [5]);
    check('boutique A : seul le coupon automatique actif, en cours et créé depuis l\'activation', $codes === ['AUTO-A-1'], json_encode($codes));
    $codesAB = cr_auto_coupon_codes($t, [5, 6, 0, 5]);
    sort($codesAB);
    check('panier A + B : un coupon automatique par boutique', $codesAB === ['AUTO-A-1', 'AUTO-B-1'], json_encode($codesAB));
    check('aucune boutique : aucun coupon', cr_auto_coupon_codes($t, []) === []);
} catch (Throwable $e) {
    $fail++;
    echo "  [FAIL] exception : " . $e->getMessage() . "\n";
} finally {
    $pdo->exec("DROP DATABASE IF EXISTS `$testDb`");
}
echo "\n$pass réussis, $fail échecs\n";
exit($fail > 0 ? 1 : 0);
