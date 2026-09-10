<?php
/**
 * Gestion des signaux WebRTC (signaling server via DB)
 * Permet l'échange d'offres/réponses/candidats ICE sans serveur externe
 */

// Désactiver l'affichage des erreurs pour retourner uniquement du JSON
ini_set('display_errors', 0);
error_reporting(0);

// Capturer toutes les erreurs PHP
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo json_encode(['success'=>false,'message'=>"Erreur PHP: $errstr"]);
    exit;
});

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$configPath = __DIR__ . '/../style/admin/inc/config.php';
if(!file_exists($configPath)){
    echo json_encode(['success' => false, 'message' => 'Config non trouvé']);
    exit;
}

require_once $configPath;

if(!isset($pdo) || !($pdo instanceof PDO)){
    echo json_encode(['success' => false, 'message' => 'PDO non disponible']);
    exit;
}

try {
    // Vérifier si c'est un GET (récupération) ou POST (envoi)
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'POST') {
        // ENVOI D'UN SIGNAL
        $rawData = file_get_contents('php://input');
        $signal = json_decode($rawData, true);
        
        if (!$signal) {
            echo json_encode(['success' => false, 'message' => 'Signal invalide']);
            exit;
        }
        
        // Support des deux formats: snake_case et camelCase
        $type = $signal['signal_type'] ?? $signal['type'] ?? '';
        $liveId = $signal['live_id'] ?? $signal['liveId'] ?? 0;
        $sessionId = $signal['session_id'] ?? $signal['sessionId'] ?? '';
        $role = $signal['sender_role'] ?? $signal['role'] ?? '';
        $signalData = $signal['signal_data'] ?? $signal['data'] ?? $signal;
        
        if(!$type || !$liveId || !$sessionId || !$role) {
            echo json_encode(['success' => false, 'message' => 'Paramètres manquants', 'received' => $signal]);
            exit;
        }
        
        // Stocker le signal dans la base de données
        $signalDataJson = is_string($signalData) ? $signalData : json_encode($signalData);
        
        $stmt = $pdo->prepare("INSERT INTO tbl_webrtc_signals 
            (live_id, session_id, signal_type, signal_data, sender_role, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([$liveId, $sessionId, $type, $signalDataJson, $role]);
        
        // SI c'est une OFFRE du CLIENT, la stocker aussi dans tbl_webrtc_signaling pour les SPECTATEURS
        if($type === 'offer' && $role === 'client') {
            try {
                // Extraire le SDP de l'offre
                $offerSdp = is_array($signalData) && isset($signalData['sdp']) ? $signalData['sdp'] : $signalDataJson;
                
                // Créer la table si elle n'existe pas
                $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_webrtc_signaling (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    session_id VARCHAR(50) NOT NULL,
                    cust_id INT NOT NULL DEFAULT 0,
                    role VARCHAR(20) NOT NULL,
                    sdp_offer TEXT NULL,
                    sdp_answer TEXT NULL,
                    sdp_type VARCHAR(20) NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    KEY idx_session (session_id),
                    KEY idx_role (role)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                
                // Insérer ou mettre à jour l'offre
                $stmt2 = $pdo->prepare("INSERT INTO tbl_webrtc_signaling 
                    (session_id, cust_id, role, sdp_offer, sdp_type, created_at) 
                    VALUES (?, 0, 'client', ?, 'offer', NOW())
                    ON DUPLICATE KEY UPDATE sdp_offer = VALUES(sdp_offer), updated_at = NOW()");
                
                $stmt2->execute([$sessionId, $offerSdp]);
                
                // Log pour debug
                error_log("✅ Offre WebRTC stockée pour session $sessionId pour les spectateurs");
                
            } catch(Exception $e) {
                // Ne pas bloquer si ça échoue
                error_log("⚠️ Erreur stockage offre pour spectateurs: " . $e->getMessage());
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Signal envoyé',
            'signal_id' => $pdo->lastInsertId()
        ]);
        
    } else {
        // RÉCUPÉRATION DES SIGNAUX
        $liveId = $_GET['live_id'] ?? 0;
        $sessionId = $_GET['session_id'] ?? '';
        $forRole = $_GET['for_role'] ?? '';
        
        if (!$liveId || !$sessionId) {
            echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
            exit;
        }
        
        // Récupérer les signaux pour l'autre rôle (client reçoit signals du provider et vice-versa)
        $otherRole = ($forRole === 'client') ? 'provider' : 'client';
        
        // Récupérer les signaux récents (dernières 60 secondes) de l'autre partie
        $stmt = $pdo->prepare("SELECT signal_id, signal_type, signal_data, sender_role, created_at 
            FROM tbl_webrtc_signals 
            WHERE live_id = ? AND session_id = ? AND sender_role = ?
            AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
            ORDER BY created_at ASC");
        
        $stmt->execute([$liveId, $sessionId, $otherRole]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $signals = [];
        foreach ($rows as $row) {
            // Décoder signal_data qui est du JSON
            $signalData = json_decode($row['signal_data'], true);
            
            $signals[] = [
                'signal_id' => $row['signal_id'],
                'signal_type' => $row['signal_type'],
                'signal_data' => $signalData,
                'sender_role' => $row['sender_role'],
                'created_at' => $row['created_at']
            ];
        }
        
        echo json_encode([
            'success' => true,
            'signals' => $signals,
            'count' => count($signals)
        ]);
        
        // Nettoyer les vieux signaux (plus de 5 minutes)
        $pdo->exec("DELETE FROM tbl_webrtc_signals 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>
