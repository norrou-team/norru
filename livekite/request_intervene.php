<?php
// Headers JSON obligatoires EN PREMIER
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Capturer tous les outputs
ob_start();

session_start();

// Vérifier que le fichier config existe
$configPath = __DIR__ . "/../style/admin/inc/config.php";
if(!file_exists($configPath)){
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Fichier config.php introuvable: ' . $configPath]);
    exit;
}

require_once $configPath;

// FORCER la désactivation des erreurs APRÈS l'inclusion du config
ini_set('display_errors', 0);
error_reporting(0);

// Capturer toutes les erreurs PHP
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>"Erreur PHP: $errstr à la ligne $errline"]);
    exit;
});

// Vérifier que PDO est disponible
if(!isset($pdo) || !($pdo instanceof PDO)){
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Base de données non disponible (PDO manquant)']);
    exit;
}

$live_id = $_POST['live_id'] ?? null;
$user_id = $_POST['user_id'] ?? null; // Accepter aussi user_id
$client_id = $user_id ?? ($_SESSION['customer']['cust_id'] ?? null);

if(!$live_id || !$client_id){
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Paramètres manquants','received'=>['live_id'=>$live_id,'client_id'=>$client_id]]);
    exit;
}

// CRITIQUE: Convertir en entiers AVANT toute utilisation
$live_id = intval($live_id);
$client_id = intval($client_id);

try {
    // Récupérer le provider_id (propriétaire de la boutique) depuis tbl_lives + tbl_boutiques
    $stmt = $pdo->prepare("SELECT b.id_proprietaire 
                          FROM tbl_lives l
                          JOIN tbl_boutiques b ON l.seller_id = b.id
                          WHERE l.live_id = :live_id 
                          LIMIT 1");
    $stmt->execute([':live_id' => $live_id]);
    
    if($stmt->rowCount() == 0) {
        file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'Live_NOT_FOUND','live_id'=>$live_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>'Live ou Boutique non trouvé']);
        exit;
    }
    
    $liveData = $stmt->fetch(PDO::FETCH_ASSOC);
    $id_proprietaire_from_db = $liveData['id_proprietaire'];
    $provider_id = intval($id_proprietaire_from_db);
    
    // DEBUG: Log avec tous les détails
    file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'SELECT_RESULT','id_proprietaire_raw'=>$id_proprietaire_from_db,'provider_id_int'=>$provider_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
    
    if($provider_id === 0 || $provider_id === null) {
        file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'INVALID_PROPRIETAIRE','live_id'=>$live_id,'id_proprietaire'=>$id_proprietaire_from_db]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>'id_proprietaire de la boutique est vide/0 pour live_id='.$live_id]);
        exit;
    }
    
    // Vérifier les sessions existantes (dernières 5 minutes seulement)
    $checkStmt = $pdo->prepare("SELECT session_id, status, created_at 
                                FROM tbl_live_sessions 
                                WHERE live_id = :live_id AND client_id = :client_id 
                                AND status IN ('pending','active')
                                AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                                ORDER BY created_at DESC LIMIT 1");
    $checkStmt->execute([':live_id' => $live_id, ':client_id' => $client_id]);
    
    $existingSession = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$existingSession){
        $roomName = 'live_' . $live_id;
        
        // DEBUG: Vérifier les variables avant insertion
        file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'PRE_INSERT','live_id'=>$live_id,'client_id'=>$client_id,'provider_id'=>$provider_id,'roomName'=>$roomName]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        
        // Insérer la session
        $insertStmt = $pdo->prepare("INSERT INTO tbl_live_sessions 
                                    (live_id, client_id, provider_id, room_name, status, created_at) 
                                    VALUES (:live_id, :client_id, :provider_id, :room_name, 'pending', NOW())");
        
        $insertStmt->execute([
            ':live_id' => $live_id,
            ':client_id' => $client_id,
            ':provider_id' => $provider_id,
            ':room_name' => $roomName
        ]);
        
        $session_id = $pdo->lastInsertId();
        
        file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'POST_INSERT','session_id'=>$session_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        
        // Enregistrer l'événement intervention_requested dans tbl_live_events
        $eventData = json_encode(['session_id'=>$session_id, 'provider_id'=>$provider_id, 'client_id'=>$client_id, 'room_name'=>$roomName]);
        
        $eventStmt = $pdo->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, event_data, created_at) 
                                    VALUES (:live_id, :cust_id, 'intervention', 'request_intervene', :event_data, NOW())");
        
        $eventStmt->execute([
            ':live_id' => $live_id,
            ':cust_id' => $client_id,
            ':event_data' => $eventData
        ]);
        
        ob_end_clean(); // Nettoyer le buffer avant d'envoyer JSON
        echo json_encode(['success'=>true,'message'=>'Demande envoyée','session_id'=>$session_id,'provider_id'=>$provider_id]);
    }else{
        // Session récente trouvée - log pour debug
        file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'SESSION_EXISTS','session'=>$existingSession]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        
        ob_end_clean();
        echo json_encode([
            'success'=>false,
            'message'=>'Demande déjà envoyée il y a '.date('i:s', strtotime($existingSession['created_at'])),
            'existing_session_id'=>$existingSession['session_id'],
            'status'=>$existingSession['status']
        ]);
    }
} catch(Exception $e) {
    file_put_contents(__DIR__.'/../live_events.log', json_encode(['ts'=>time(),'note'=>'EXCEPTION','error'=>$e->getMessage(),'trace'=>$e->getTraceAsString()]) . PHP_EOL, FILE_APPEND | LOCK_EX);
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Erreur serveur: '.$e->getMessage()]);
}