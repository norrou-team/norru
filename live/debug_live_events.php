<?php
session_start();
header('Content-Type: application/json');
$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : null;
if(!$live_id){ echo json_encode(['success'=>false,'error'=>'missing_live_id']); exit; }
try{
    require_once __DIR__ . '/../function/function.php';
    $db = bdd_connect();
    // counts by action for this live
    $stmt = $db->prepare("SELECT event_action, COUNT(*) AS c FROM tbl_live_events WHERE live_id = :live_id GROUP BY event_action");
    $stmt->execute([':live_id'=>$live_id]);
    $counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // last 50 rows for inspection
    $stmt2 = $db->prepare("SELECT id, live_id, cust_id, event_type, event_action, product_id, payload, created_at FROM tbl_live_events WHERE live_id = :live_id ORDER BY id DESC LIMIT 50");
    $stmt2->execute([':live_id'=>$live_id]);
    $rows = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'live_id'=>$live_id,'counts'=>$counts,'rows'=>$rows]);
    exit;
}catch(Exception $e){
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
