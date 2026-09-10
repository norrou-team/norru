<?php
/**
 * Diagnostic des erreurs de connexion spectateur
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

try {
    // 1. Vérifier config.php
    if(!file_exists('../../admin/inc/config.php')) {
        throw new Exception('config.php introuvable');
    }
    
    ob_start(); // Capturer toute sortie non désirée
    require_once '../../admin/inc/config.php';
    $configOutput = ob_get_clean();
    
    if($configOutput) {
        echo json_encode([
            'success' => false,
            'error' => 'config.php génère une sortie',
            'output' => $configOutput
        ]);
        exit;
    }
    
    // 2. Vérifier connexion DB
    if(!isset($pdo)) {
        throw new Exception('$pdo non défini dans config.php');
    }
    
    // 3. Vérifier si tables existent
    $tables = ['tbl_spectator_requests', 'tbl_spectator_offers', 'tbl_spectator_answers'];
    $missing = [];
    
    foreach($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if($stmt->rowCount() == 0) {
            $missing[] = $table;
        }
    }
    
    // 4. Test simple JSON
    $testData = [
        'success' => true,
        'message' => 'Diagnostic OK',
        'database_connected' => isset($pdo),
        'missing_tables' => $missing,
        'config_output' => $configOutput ?: 'rien',
        'php_version' => PHP_VERSION,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($testData);
    
} catch(Exception $e) {
    // Même en cas d'erreur, renvoyer du JSON valide
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>