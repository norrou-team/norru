<?php
include("../style/admin/inc/config.php");

$live_id = $_GET['live_id'] ?? null;

if(!$live_id){
    echo json_encode(['success'=>false,'message'=>'live_id manquant']);
    exit;
}

try {
    $requests = $db->query("
        SELECT 
            s.session_id, 
            s.live_id,
            s.client_id, 
            s.provider_id,
            s.room_name,
            s.status,
            s.created_at,
            c.cust_name,
            c.display_name
        FROM tbl_live_sessions s
        LEFT JOIN tbl_customer c ON s.client_id=c.cust_id
        WHERE s.live_id=$live_id AND s.status='pending'
        ORDER BY s.created_at DESC
    ");

    $result = [];
    if($requests) {
        while($row = $requests->fetch_assoc()){
            $result[] = $row;
        }
    }

    echo json_encode([
        'success'=>true,
        'pending'=>$result,
        'count'=>count($result)
    ]);
} catch(Exception $e) {
    echo json_encode(['success'=>false,'message'=>'Erreur serveur: '.$e->getMessage()]);
}