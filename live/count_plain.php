<?php
session_start();
header('Content-Type: application/json');
$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : null;
if(!$live_id){ echo json_encode(['success'=>false,'error'=>'missing_live_id']); exit; }
try{
    require_once __DIR__ . '/../function/function.php';
    $db = bdd_connect();
    $stmt = $db->prepare("SELECT COUNT(*) AS c FROM tbl_live_events WHERE live_id = :live_id AND (LOWER(TRIM(event_action)) = 'request_intervene' OR LOWER(payload) LIKE :like)");
    $like = '%request_intervene%';
    $stmt->execute([':live_id'=>$live_id, ':like'=>$like]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = intval($row['c'] ?? 0);
    // also return one example row
    $stmt2 = $db->prepare("SELECT id, live_id, cust_id, event_action, payload, created_at FROM tbl_live_events WHERE live_id = :live_id AND (LOWER(TRIM(event_action)) = 'request_intervene' OR LOWER(payload) LIKE :like) ORDER BY id DESC LIMIT 1");
    $stmt2->execute([':live_id'=>$live_id, ':like'=>$like]);
    $example = $stmt2->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'count'=>$count,'example'=>$example]);
    exit;
}catch(Exception $e){
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
