<?php
session_start();
header('Content-Type: application/json');
$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : null;
$event_action = isset($_GET['event_action']) ? trim($_GET['event_action']) : 'request_intervene';
$exclude_cust = isset($_GET['exclude_cust']) ? trim($_GET['exclude_cust']) : null;
if(!$live_id){ echo json_encode(['success'=>false,'error'=>'missing_live_id']); exit; }
try{
    require_once __DIR__ . '/function/function.php';
    $db = bdd_connect();
    // If counting 'request_intervene', consider only clients whose last event for this live is a request_intervene
    if(strtolower(trim($event_action)) === 'request_intervene'){
        // Count request_intervene rows that have NOT been followed by an intervene_response targeting the same customer
        // Include requests even when cust_id is NULL (guests), but when exclude_cust is provided, exclude only matching cust_id values
        if($exclude_cust !== null && $exclude_cust !== ''){
            $sql = "SELECT COUNT(*) AS c FROM tbl_live_events e WHERE e.live_id = :live_id AND (TRIM(LOWER(e.event_action)) = 'request_intervene' OR LOWER(e.payload) LIKE :like) AND (e.cust_id IS NULL OR e.cust_id <> :exclude) AND NOT EXISTS (SELECT 1 FROM tbl_live_events r WHERE r.live_id = e.live_id AND (TRIM(LOWER(r.event_action)) = 'intervene_response' OR LOWER(r.payload) LIKE :resp_like) AND r.created_at >= e.created_at AND (r.payload LIKE CONCAT('%', COALESCE(e.cust_id, ''), '%') OR r.payload LIKE CONCAT('%', e.id, '%')) )";
            $stmt = $db->prepare($sql);
            $stmt->execute([':live_id'=>$live_id, ':exclude'=>intval($exclude_cust), ':like'=>'%request_intervene%', ':resp_like'=>'%intervene_response%']);
        } else {
            $sql = "SELECT COUNT(*) AS c FROM tbl_live_events e WHERE e.live_id = :live_id AND (TRIM(LOWER(e.event_action)) = 'request_intervene' OR LOWER(e.payload) LIKE :like) AND NOT EXISTS (SELECT 1 FROM tbl_live_events r WHERE r.live_id = e.live_id AND (TRIM(LOWER(r.event_action)) = 'intervene_response' OR LOWER(r.payload) LIKE :resp_like) AND r.created_at >= e.created_at AND (r.payload LIKE CONCAT('%', COALESCE(e.cust_id, ''), '%') OR r.payload LIKE CONCAT('%', e.id, '%')) )";
            $stmt = $db->prepare($sql);
            $stmt->execute([':live_id'=>$live_id, ':like'=>'%request_intervene%', ':resp_like'=>'%intervene_response%']);
        }
    } else {
        // Be tolerant: trim event_action and also check payload for mentions of the action
        $likeAction = '%' . $event_action . '%';
        if($exclude_cust !== null && $exclude_cust !== ''){
            $stmt = $db->prepare("SELECT COUNT(*) AS c FROM tbl_live_events WHERE live_id = :live_id AND (TRIM(event_action) = :action OR LOWER(payload) LIKE LOWER(:like)) AND (cust_id IS NULL OR cust_id != :exclude)");
            $stmt->execute([':live_id'=>$live_id, ':action'=>$event_action, ':like'=>$likeAction, ':exclude'=>intval($exclude_cust)]);
        } else {
            $stmt = $db->prepare("SELECT COUNT(*) AS c FROM tbl_live_events WHERE live_id = :live_id AND (TRIM(event_action) = :action OR LOWER(payload) LIKE LOWER(:like))");
            $stmt->execute([':live_id'=>$live_id, ':action'=>$event_action, ':like'=>$likeAction]);
        }
    }
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = intval($row['c'] ?? 0);
    echo json_encode(['success'=>true,'count'=>$count]);
    exit;
}catch(Exception $e){
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
