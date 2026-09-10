<?php
/**
 * Endpoint pour diffuser le stream d'intervention aux spectateurs
 * Affiche la vidéo du client en PiP chez le fournisseur et les spectateurs
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ob_start();

try {
    require_once('../style/admin/inc/config.php');
    
    if(!isset($pdo)){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'PDO non disponible']);
        exit;
    }
    
    $session_id = $_POST['session_id'] ?? null;
    $live_id = $_POST['live_id'] ?? null;
    $action = $_POST['action'] ?? null; // 'start', 'update', 'stop'
    
    if(!$session_id || !$live_id){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Paramètres manquants']);
        exit;
    }
    
    $session_id = intval($session_id);
    $live_id = intval($live_id);
    
    // Récupérer la session d'intervention
    $stmt = $pdo->prepare("
        SELECT s.*, c.cust_name as client_name, c.photo_profil as client_photo
        FROM tbl_live_sessions s
        LEFT JOIN tbl_customer c ON c.cust_id = s.client_id
        WHERE s.session_id = :session_id AND s.live_id = :live_id
    ");
    
    $stmt->execute([':session_id' => $session_id, ':live_id' => $live_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$session){
        ob_end_clean();
        echo json_encode(['success'=>false,'error'=>'Session introuvable']);
        exit;
    }
    
    if($action === 'start' || $action === 'update'){
        // Enregistrer que l'intervention est active
        $updateStmt = $pdo->prepare("
            UPDATE tbl_live_sessions 
            SET status = 'active'
            WHERE session_id = :session_id
        ");
        $updateStmt->execute([':session_id' => $session_id]);
    }
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'session' => $session,
        'action' => $action,
        'pip_config' => [
            'position' => 'bottom-right',
            'size' => ['width' => 280, 'height' => 380],
            'style' => 'tiktok', // tiktok, instagram, telegram
            'show_badge' => true,
            'client_name' => $session['client_name'],
            'client_photo' => $session['client_photo']
        ]
    ]);
    
} catch(Exception $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
