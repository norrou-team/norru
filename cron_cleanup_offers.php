<?php
/**
 * Cron job pour nettoyer les offres expirées
 * À exécuter toutes les heures via un cron job
 * Exemple cron: 0 * * * * /usr/bin/php /path/to/cron_cleanup_offers.php
 */

// Empêcher l'exécution directe depuis le navigateur (optionnel)
if (php_sapi_name() !== 'cli' && !isset($_GET['force'])) {
    die('Ce script doit être exécuté en ligne de commande ou avec le paramètre ?force=1');
}

require_once(__DIR__ . '/style/admin/inc/config.php');

try {
    $stmt = $pdo->exec("
        UPDATE tbl_product 
        SET offre_speciale = 0, 
            pourcentage_promo = 0 
        WHERE end_date IS NOT NULL 
        AND end_date != '' 
        AND end_date < NOW() 
        AND offre_speciale = 1
    ");
    
    $affected = $stmt;
    
    // Log du résultat
    $logMessage = date('Y-m-d H:i:s') . " - Offres expirées nettoyées: $affected produit(s)\n";
    file_put_contents(__DIR__ . '/logs/cleanup_offers.log', $logMessage, FILE_APPEND);
    
    if (php_sapi_name() === 'cli') {
        echo $logMessage;
    } else {
        echo json_encode(['success' => true, 'affected' => $affected, 'message' => "Nettoyage effectué: $affected produit(s)"]);
    }
    
} catch (Exception $e) {
    $errorMessage = date('Y-m-d H:i:s') . " - Erreur: " . $e->getMessage() . "\n";
    file_put_contents(__DIR__ . '/logs/cleanup_offers.log', $errorMessage, FILE_APPEND);
    
    if (php_sapi_name() === 'cli') {
        echo $errorMessage;
        exit(1);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
