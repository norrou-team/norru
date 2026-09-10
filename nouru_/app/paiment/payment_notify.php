<?php
/**
 * URL de notification MaxiCash (callback serveur à serveur)
 * Cette URL est appelée par MaxiCash pour notifier le statut de la transaction
 */

// Recevoir les données POST de MaxiCash
$postData = file_get_contents('php://input');
$data = json_decode($postData, true);

// Log de la notification
$logFile = 'maxicash_notifications.txt';
$logEntry = date('Y-m-d H:i:s') . ' | ' . json_encode($data) . "\n";
file_put_contents($logFile, $logEntry, FILE_APPEND);

// Traiter la notification selon votre logique
// Exemple de données que MaxiCash peut envoyer :
// - Reference: ID de transaction
// - Status: SUCCESS, FAILED, PENDING
// - Amount: Montant payé
// - etc.

// Répondre à MaxiCash (important pour confirmer la réception)
http_response_code(200);
echo json_encode(['status' => 'received']);
?>
