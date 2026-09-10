<?php
/**
 * CRON: Mise à jour des statistiques utilisateur/catégorie
 * Version optimisée utilisant une procédure stockée
 * 
 * Fréquence recommandée: Toutes les 1-5 minutes
 * Commande: php cron_update_user_category_stats_optimized.php
 */

// ===============================
// CONFIGURATION
// ===============================
require_once('admin/inc/config.php');

// Logger les erreurs
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/cron_user_stats.log');

// Paramètres
define('BATCH_SIZE', 1000);
define('MAX_EXECUTION_TIME', 25);

$startTime = microtime(true);
$memoryStart = memory_get_usage(true);

// ===============================
// CONNEXION BASE DE DONNÉES
// ===============================

// ===============================
// EXÉCUTION DE LA PROCÉDURE STOCKÉE
// ===============================
try {
    // Appeler la procédure stockée optimisée
    $stmt = $pdo->prepare("CALL sp_update_user_category_stats(:batch_size)");
    $stmt->bindValue(':batch_size', BATCH_SIZE, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch();
    $eventsProcessed = $result['events_processed'] ?? 0;
    
    // Calculer les métriques
    $executionTime = round(microtime(true) - $startTime, 3);
    $memoryUsed = round((memory_get_usage(true) - $memoryStart) / 1024 / 1024, 2);
    
    // Logger l'exécution
    $logStmt = $pdo->prepare("
        INSERT INTO tbl_cron_execution_log
        (cron_name, events_processed, events_errors, execution_time_seconds, memory_usage_mb, status)
        VALUES (?, ?, 0, ?, ?, 'success')
    ");
    $logStmt->execute([
        'update_user_category_stats',
        $eventsProcessed,
        $executionTime,
        $memoryUsed
    ]);
    
    // Afficher le résultat
    echo "✓ Succès\n";
    echo "Events traités: $eventsProcessed\n";
    echo "Temps d'exécution: {$executionTime}s\n";
    echo "Mémoire utilisée: {$memoryUsed}MB\n";
    
} catch (PDOException $e) {
    $executionTime = round(microtime(true) - $startTime, 3);
    $memoryUsed = round((memory_get_usage(true) - $memoryStart) / 1024 / 1024, 2);
    
    // Logger l'erreur
    try {
        $logStmt = $pdo->prepare("
            INSERT INTO tbl_cron_execution_log
            (cron_name, events_processed, events_errors, execution_time_seconds, memory_usage_mb, status, error_message)
            VALUES (?, 0, 1, ?, ?, 'error', ?)
        ");
        $logStmt->execute([
            'update_user_category_stats',
            $executionTime,
            $memoryUsed,
            $e->getMessage()
        ]);
    } catch (Exception $logError) {
        // Ignorer les erreurs de log
    }
    
    error_log("Erreur cron user stats: " . $e->getMessage());
    echo "✗ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}

// ===============================
// NETTOYAGE PÉRIODIQUE (1 fois sur 10)
// ===============================
if (rand(1, 10) === 1) {
    try {
        // Supprimer les anciennes stats
        $deleted = $pdo->exec("
            DELETE FROM tbl_user_category_stats
            WHERE last_event_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
            LIMIT 5000
        ");
        
        if ($deleted > 0) {
            echo "Nettoyage: $deleted anciennes stats supprimées\n";
        }
        
        // Nettoyer les anciens logs
        $pdo->exec("
            DELETE FROM tbl_cron_execution_log
            WHERE executed_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
            LIMIT 1000
        ");
        
    } catch (Exception $e) {
        error_log("Erreur nettoyage: " . $e->getMessage());
    }
}

exit(0);
