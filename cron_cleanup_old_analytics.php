<?php
/**
 * Script de nettoyage des événements analytics de plus de 30 jours
 * À exécuter via CRON : 0 2 * * * /usr/bin/php /path/to/cron_cleanup_old_analytics.php
 * (Tous les jours à 2h du matin)
 */

require_once __DIR__ . '/style/admin/inc/config.php';

try {
    // Supprimer les événements de plus de 30 jours
    $stmt = $pdo->prepare("
        DELETE FROM tbl_analytics_events 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    
    $stmt->execute();
    $deleted_count = $stmt->rowCount();
    
    // Logger le résultat
    $log_message = date('Y-m-d H:i:s') . " - Nettoyage analytics: $deleted_count événements supprimés\n";
    file_put_contents(__DIR__ . '/logs/analytics_cleanup.log', $log_message, FILE_APPEND);
    
    echo "✓ Nettoyage terminé: $deleted_count événements supprimés\n";
    
    // Optimiser la table après le nettoyage
    $pdo->exec("OPTIMIZE TABLE tbl_analytics_events");
    echo "✓ Table optimisée\n";
    
} catch (Exception $e) {
    $error_message = date('Y-m-d H:i:s') . " - ERREUR: " . $e->getMessage() . "\n";
    file_put_contents(__DIR__ . '/logs/analytics_cleanup.log', $error_message, FILE_APPEND);
    echo "✗ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
