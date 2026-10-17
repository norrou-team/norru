<?php
/**
 * Journal des changements de visibilité des produits.
 * Chaque mise en ligne / mise hors ligne / suppression est notée ici ; l'application interroge
 * api_catalog_changes.php et met à jour tous les écrans sans que l'utilisateur recharge quoi que ce soit.
 */

function catalog_sync_ensure(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_catalog_changes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            boutique_id INT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_cc_created (created_at),
            KEY idx_cc_product (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        error_log('catalog_sync_ensure: ' . $e->getMessage());
    }
}

function catalog_log_change(PDO $pdo, int $productId, ?int $boutiqueId, bool $active): void {
    if ($productId <= 0) return;
    try {
        catalog_sync_ensure($pdo);
        $pdo->prepare('INSERT INTO nouru_catalog_changes (product_id, boutique_id, active) VALUES (?,?,?)')->execute([$productId, $boutiqueId, $active ? 1 : 0]);
        // Journal court : on ne garde que les 3 derniers jours.
        if (random_int(1, 40) === 1) $pdo->exec('DELETE FROM nouru_catalog_changes WHERE created_at < (NOW() - INTERVAL 3 DAY)');
    } catch (Throwable $e) {
        error_log('catalog_log_change: ' . $e->getMessage());
    }
}
