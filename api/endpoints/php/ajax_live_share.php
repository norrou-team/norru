<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__FILE__, 4) . '/function/function.php';

$input = [];
$raw = file_get_contents('php://input');
if($raw){
    $decoded = json_decode($raw, true);
    if(is_array($decoded)) $input = $decoded;
}
if(empty($input)) $input = $_POST;

$live_id = isset($input['live_id']) ? intval($input['live_id']) : 0;
$platform = isset($input['platform']) ? trim($input['platform']) : 'unknown';

$cust_id = null;
if(isset($_SESSION['customer']) && isset($_SESSION['customer']['cust_id'])){
    $cust_id = intval($_SESSION['customer']['cust_id']);
}
$sess = session_id();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if(!$live_id){ echo json_encode(['success'=>false,'error'=>'live_id manquant']); exit; }

$bdd = bdd_connect();
try{
    // accept optional full text of the share
    $share_text = isset($input['text']) ? trim($input['text']) : null;

    // ensure share_text column exists; if not, add it (attempt safe check)
    try{
        $colCheck = $bdd->prepare('SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl AND COLUMN_NAME = :col');
        $colCheck->execute(['tbl'=>'tbl_live_shares','col'=>'share_text']);
        $hasShareText = $colCheck->fetch(PDO::FETCH_ASSOC);
        if(!$hasShareText){
            $bdd->exec('ALTER TABLE tbl_live_shares ADD COLUMN share_text TEXT NULL');
        }
    }catch(Exception $e){
        // ignore — table may not exist or insufficient privileges; we'll try insert without share_text
    }

    // prepare insert including share_text if available
    try{
        if($share_text !== null){
            $ins = $bdd->prepare('INSERT INTO tbl_live_shares (live_id, platform, cust_id, session_id, ip_address, share_text, created_at) VALUES(:live_id, :platform, :cust_id, :session_id, :ip_address, :share_text, NOW())');
            $ins->execute(['live_id'=>$live_id, 'platform'=>$platform, 'cust_id'=>$cust_id, 'session_id'=>$sess, 'ip_address'=>$ip, 'share_text'=>$share_text]);
        } else {
            $ins = $bdd->prepare('INSERT INTO tbl_live_shares (live_id, platform, cust_id, session_id, ip_address, created_at) VALUES(:live_id, :platform, :cust_id, :session_id, :ip_address, NOW())');
            $ins->execute(['live_id'=>$live_id, 'platform'=>$platform, 'cust_id'=>$cust_id, 'session_id'=>$sess, 'ip_address'=>$ip]);
        }
    }catch(Exception $e){
        // if insert failed due to missing column, try fallback insert without share_text
        try{ $ins = $bdd->prepare('INSERT INTO tbl_live_shares (live_id, platform, cust_id, session_id, ip_address, created_at) VALUES(:live_id, :platform, :cust_id, :session_id, :ip_address, NOW())'); $ins->execute(['live_id'=>$live_id, 'platform'=>$platform, 'cust_id'=>$cust_id, 'session_id'=>$sess, 'ip_address'=>$ip]); }catch(Exception $e){}
    }

    $c = $bdd->prepare('SELECT COUNT(*) as c FROM tbl_live_shares WHERE live_id = :live_id');
    $c->execute(['live_id'=>$live_id]);
    $count = $c->fetch(PDO::FETCH_ASSOC);
    $shares = intval($count['c'] ?? 0);
    // also record in tbl_live_events for centralised events
    try{
        $payloadEv = json_encode(['platform'=>$platform,'share_text'=>$share_text,'session_id'=>$sess,'ip'=>$ip]);
        $ev = $bdd->prepare('INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, payload, created_at) VALUES(:live_id, :cust_id, :type, :action, :payload, NOW())');
        $ev->execute(['live_id'=>$live_id, 'cust_id'=>$cust_id, 'type'=>'activity', 'action'=>'share', 'payload'=>$payloadEv]);
    }catch(Exception $e){
        // log failure for diagnosis
        try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'file'=>'ajax_live_share.php','live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>'share','error'=>$e->getMessage()]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $ee){}
    }
    // also add a chat message so shares are visible in chat
    try{
        $who = $cust_id ? 'Un utilisateur' : 'Quelqu\'un';
        $label = $platform ?: 'partagé';
        $msg = $who . ' a partagé ce live (' . $label . ')';
        $insChat = $bdd->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES(:live_id, :cust_id, :message, NOW())');
        $insChat->execute(['live_id'=>$live_id, 'cust_id'=>$cust_id, 'message'=>$msg]);
    }catch(Exception $e){ }
    echo json_encode(['success'=>true,'shares_count'=>$shares]);
}catch(Exception $e){
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=> $e->getMessage()]);
}

exit;
