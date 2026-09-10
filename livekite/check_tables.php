<?php
/**
 * Vérifier si les tables existent dans la base de données
 */

// Désactiver TOUTE sortie d'erreur
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(0);

// Démarrer buffer
ob_start();

// Headers JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    // Inclure config
    require_once('../style/admin/inc/config.php');
    
    if (!isset($pdo)) {
        ob_end_clean();
        echo json_encode(['success' => false, 'error' => 'PDO non disponible']);
        exit;
    }
    
    // Tables à vérifier
    $tables_to_check = [
        'tbl_live_sessions',
        'tbl_webrtc_signals',
        'tbl_lives',
        'tbl_boutiques'
    ];
    
    $tables_status = [];
    
    foreach ($tables_to_check as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $exists = $stmt->rowCount() > 0;
            
            if ($exists) {
                // Compter lignes
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                // Obtenir structure
                $stmt = $pdo->query("DESCRIBE $table");
                $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                $tables_status[$table] = [
                    'exists' => true,
                    'rows' => $count,
                    'columns' => $columns
                ];
            } else {
                $tables_status[$table] = [
                    'exists' => false
                ];
            }
        } catch (Exception $e) {
            $tables_status[$table] = [
                'exists' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'tables' => $tables_status
    ]);
    
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
