<?php
/**
 * Processus d'un acheteur : tente de réserver 1 exemplaire du produit (comme le fait la création de commande).
 * Lancé en parallèle par live_pro_test.php pour vérifier qu'un seul acheteur obtient le dernier exemplaire.
 * Usage : php stock_race_worker.php <product_id> <customer_id> <start_at_microtime>
 */
require_once dirname(__FILE__, 5) . '/style/admin/inc/config.php';
require_once dirname(__FILE__, 2) . '/_commerce_finance.php';

[$script, $productId, $customerId, $startAt] = array_pad($argv, 4, 0);
$productId = (int)$productId;
$customerId = (int)$customerId;
// Barrière de départ : tous les processus partent au même instant.
while (microtime(true) < (float)$startAt) usleep(200);

$paymentId = 'TEST' . $customerId . random_int(1000, 9999);
try {
    $pdo->beginTransaction();
    nf_reserve_product_stock($pdo, $paymentId, $customerId, ['product_id' => $productId, 'quantity' => 1, 'unit_price' => 1, 'currency' => 'CDF'], date('Y-m-d H:i:s', time() + 600), ['test' => true]);
    $pdo->commit();
    echo "RESERVED|$paymentId\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo 'REFUSED|' . $paymentId . '|' . $e->getMessage() . "\n";
}
