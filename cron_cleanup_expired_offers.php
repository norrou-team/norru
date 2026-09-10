<?php
/**
 * CRON JOB: Clean expired offers
 * Exécuter toutes les heures: 0 * * * * php /path/to/cron_cleanup_expired_offers.php
 * Ou via URL: http://localhost/EVANTO/KIMRAH/cron_cleanup_expired_offers.php
 */

// Sécurité: vérifier qu'on est en CLI ou avec un token
$cli_mode = php_sapi_name() === 'cli';
$valid_token = isset($_GET['token']) && $_GET['token'] === 'VOTRE_TOKEN_SECRET_ICI';

if (!$cli_mode && !$valid_token) {
    http_response_code(403);
    die('Accès refusé');
}

require_once(__DIR__ . '/style/admin/inc/config.php');

try {
    // Mettre à jour tous les produits dont l'offre est expirée
    $stmt = $pdo->exec("
        UPDATE tbl_product 
        SET offre_speciale = 0, 
            pourcentage_promo = 0 
        WHERE end_date IS NOT NULL 
        AND end_date != '' 
        AND end_date < NOW() 
        AND offre_speciale = 1
    ");
    
    $count = $stmt;
    
    $message = date('Y-m-d H:i:s') . " - Nettoyage effectué: $count offre(s) expirée(s) mise(s) à jour\n";
    
    // Log dans un fichier
    file_put_contents(__DIR__ . '/logs/cron_cleanup.log', $message, FILE_APPEND);
    
    echo $message;
    
} catch (Exception $e) {
    $error = date('Y-m-d H:i:s') . " - ERREUR: " . $e->getMessage() . "\n";
    file_put_contents(__DIR__ . '/logs/cron_cleanup.log', $error, FILE_APPEND);
    echo $error;
}
?>
