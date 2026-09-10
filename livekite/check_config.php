<?php
/**
 * Vérifier si le fichier config.php fonctionne et retourne $pdo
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
    
    // Vérifier $pdo
    if (!isset($pdo)) {
        ob_end_clean();
        echo json_encode([
            'success' => false,
            'error' => 'Variable $pdo non définie dans config.php'
        ]);
        exit;
    }
    
    // Tester connexion
    $stmt = $pdo->query('SELECT 1');
    $result = $stmt->fetch();
    
    // Obtenir info BD
    $stmt = $pdo->query('SELECT DATABASE() as db_name');
    $db_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'PDO connexion OK',
        'database' => $db_info['db_name'],
        'pdo_type' => get_class($pdo)
    ]);
    
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Exception: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
