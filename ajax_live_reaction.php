<?php
session_start();
header('Content-Type: application/json');
 $raw = file_get_contents('php://input');
 $decoded = $raw ? json_decode($raw, true) : null;
 $input = is_array($decoded) ? $decoded : ($_POST && count($_POST) ? $_POST : ($_REQUEST && count($_REQUEST) ? $_REQUEST : []));
 $live_id = isset($input['live_id']) && $input['live_id'] !== '' ? intval($input['live_id']) : null;
 $cust_id = isset($input['cust_id']) ? $input['cust_id'] : ($_SESSION['customer']['cust_id'] ?? null);
 $reaction = $input['reaction'] ?? $input['action'] ?? null;
 $text = $input['text'] ?? null;
 $ts = time();
try{
    require_once __DIR__ . '/function/function.php';
    $db = bdd_connect();
    $payload = json_encode(['text'=>$text]);
    $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :payload, :created_at)");
    $stmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => $cust_id,
        ':type' => 'reaction',
        ':action' => $reaction,
        ':payload' => $payload,
        ':created_at' => date('Y-m-d H:i:s', $ts)
    ]);
    $insertId = $db->lastInsertId();
    // return the inserted row so clients have canonical timestamp/id
    $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
    $sel->execute([':id'=>$insertId]);
    $row = $sel->fetch(PDO::FETCH_ASSOC);
    // also insert into live chat so reactions show up in the viewers' chat
    try{
        $chatMsg = $text;
        if(!$chatMsg){
            if($reaction === 'like') $label = 'a aimé ce live';
            else $label = 'a réagi (' . ($reaction ?: 'reaction') . ')';
            if(!$cust_id) $chatMsg = 'Quelqu\'un ' . $label; else $chatMsg = $label;
        }
        $insChat = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, :created_at)');
        $insChat->execute([':live_id'=>$live_id, ':cust_id'=>$cust_id, ':message'=>$chatMsg, ':created_at'=>date('Y-m-d H:i:s', $ts)]);
    }catch(Exception $ee){ }
    echo json_encode(['success'=>true, 'event'=>$row]);
    exit;
}catch(Exception $e){
    // fallback: append to a log file and return error info
    try{
        $line = json_encode(['ts'=>$ts,'live_id'=>$live_id,'cust_id'=>$cust_id,'reaction'=>$reaction,'text'=>$text,'error'=>$e->getMessage()]);
        file_put_contents(__DIR__.'/live_events.log', $line.PHP_EOL, FILE_APPEND | LOCK_EX);
    }catch(Exception $ee){}
    echo json_encode(['success'=>false,'fallback'=>true,'error'=>$e->getMessage()]);
}
