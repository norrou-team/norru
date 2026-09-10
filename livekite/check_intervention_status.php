<?php
/**
 * Client: Vérifier l'état de sa demande d'intervention
 * Utilisé pour savoir si le fournisseur a accepté/refusé
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ob_start();
error_reporting(0);

try {
    require_once('../style/admin/inc/config.php');
    
    if(!isset($pdo)){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'PDO non disponible']);
        exit;
    }
    
    $session_id = $_GET['session_id'] ?? null;
    $live_id = $_GET['live_id'] ?? null;
    
    if(!$session_id || !$live_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Paramètres manquants']);
        exit;
    }
    
    $live_id = intval($live_id);
    // NE PAS convertir session_id en int - c'est une VARCHAR!
    
    // Récupérer la session
    $stmt = $pdo->prepare("
        SELECT 
            session_id,
            status,
            created_at,
            ended_at,
            room_name,
            provider_id,
            TIMESTAMPDIFF(SECOND, created_at, NOW()) as waiting_seconds
        FROM tbl_live_sessions
        WHERE session_id = :session_id AND live_id = :live_id
    ");
    
    $stmt->execute([
        ':session_id' => $session_id,
        ':live_id' => $live_id
    ]);
    
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session){
        ob_end_clean();
        echo json_encode([
            'success' => true,
            'status' => 'not_found',
            'message' => 'Demande introuvable'
        ]);
        exit;
    }
    
    // Déterminer les messages selon le statut
    $message = '';
    $nextAction = null;
    
    switch($session['status']) {
        case 'pending':
            $message = '⏳ En attente du fournisseur... (' . $session['waiting_seconds'] . 's)';
            break;
        case 'active':
            $message = '✅ Intervention acceptée! Préparation caméra...';
            $nextAction = 'connect';
            break;
        case 'refused':
            $message = '❌ Votre demande a été refusée';
            $nextAction = 'cancel';
            break;
        case 'cancelled':
            $message = '❌ Demande annulée';
            $nextAction = 'end';
            break;
        case 'ended':
            $message = '✅ Intervention terminée';
            $nextAction = 'end';
            break;
        default:
            $message = 'Statut: ' . $session['status'];
    }
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'status' => $session['status'],
        'message' => $message,
        'session' => $session,
        'next_action' => $nextAction,
        'waiting_seconds' => $session['waiting_seconds']
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
