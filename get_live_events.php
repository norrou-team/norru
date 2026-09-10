<?php
session_start();
header('Content-Type: application/json');
 $live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : null;
 $since = isset($_GET['since']) ? intval($_GET['since']) : 0; // unix timestamp
 $filter_cust = isset($_GET['cust_id']) ? trim($_GET['cust_id']) : null;
if(!$live_id){ echo json_encode(['success'=>false,'error'=>'missing_live_id']); exit; }
try{
    require_once __DIR__ . '/function/function.php';
    $db = bdd_connect();
    if($filter_cust){
        // If filtering by customer, include events authored by that customer or related to them (payload contains target_cust_id)
        $cid = intval($filter_cust);
        $likePattern = '%"target_cust_id":"' . $cid . '"%';
        if($since > 0){
            $stmt = $db->prepare("SELECT * FROM tbl_live_events WHERE live_id = :live_id AND (cust_id = :cid OR payload LIKE :likecid OR event_action = 'intervention_accepted') AND UNIX_TIMESTAMP(created_at) > :since ORDER BY created_at ASC LIMIT 200");
            $stmt->execute([':live_id'=>$live_id, ':cid'=>$cid, ':likecid'=>$likePattern, ':since'=>$since]);
        } else {
            $stmt = $db->prepare("SELECT * FROM tbl_live_events WHERE live_id = :live_id AND (cust_id = :cid OR payload LIKE :likecid OR event_action = 'intervention_accepted') ORDER BY created_at ASC LIMIT 200");
            $stmt->execute([':live_id'=>$live_id, ':cid'=>$cid, ':likecid'=>$likePattern]);
        }
    } else {
        if($since > 0){
            $stmt = $db->prepare("SELECT * FROM tbl_live_events WHERE live_id = :live_id AND UNIX_TIMESTAMP(created_at) > :since ORDER BY created_at ASC LIMIT 200");
            $stmt->execute([':live_id'=>$live_id, ':since'=>$since]);
        } else {
            $stmt = $db->prepare("SELECT * FROM tbl_live_events WHERE live_id = :live_id ORDER BY created_at ASC LIMIT 200");
            $stmt->execute([':live_id'=>$live_id]);
        }
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'events'=>$rows]);
    exit;
}catch(Exception $e){
    // fallback: if we have a log file, try to parse it
    $out = [];
    $log = __DIR__.'/live_events.log';
    if(file_exists($log)){
        $lines = file($log, FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
        foreach($lines as $ln){
            $j = json_decode($ln, true);
            if(!$j) continue;
            if(isset($j['live_id']) && intval($j['live_id']) === intval($live_id)){
                if($since>0 && isset($j['ts']) && intval($j['ts']) <= $since) continue;
                $out[] = ['live_id'=>$j['live_id'],'cust_id'=>$j['cust_id']??null,'event_type'=>'fallback','event_action'=>$j['reaction']??$j['action']??null,'product_id'=>$j['product_id']??null,'payload'=>json_encode($j),'created_at'=>date('Y-m-d H:i:s', intval($j['ts'] ?? time()))];
            }
        }
    }
    echo json_encode(['success'=>true,'events'=>$out,'fallback'=>true]);
}
