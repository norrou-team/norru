<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__FILE__, 4) . '/function/function.php';

$input = [];
// support JSON body or form-encoded
$raw = file_get_contents('php://input');
if($raw){
    $decoded = json_decode($raw, true);
    if(is_array($decoded)) $input = $decoded;
}
// fallback to POST
if(empty($input)) $input = $_POST;

$live_id = isset($input['live_id']) ? intval($input['live_id']) : 0;
$action = isset($input['action']) ? strtolower(trim($input['action'])) : 'like';

$cust_id = null;
if(isset($_SESSION['customer']) && isset($_SESSION['customer']['cust_id'])){
    $cust_id = intval($_SESSION['customer']['cust_id']);
}
$sess = session_id();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if(!$live_id){ echo json_encode(['success'=>false,'error'=>'live_id manquant']); exit; }

$bdd = bdd_connect();

try{
    if($action === 'like'){
        // check existence
        if($cust_id){
            $q = $bdd->prepare('SELECT id FROM tbl_live_likes WHERE live_id = :live_id AND cust_id = :cust_id LIMIT 1');
            $q->execute(['live_id'=>$live_id,'cust_id'=>$cust_id]);
        } else {
            $q = $bdd->prepare('SELECT id FROM tbl_live_likes WHERE live_id = :live_id AND session_id = :sess LIMIT 1');
            $q->execute(['live_id'=>$live_id,'sess'=>$sess]);
        }
        if($q->rowCount() == 0){
            $ins = $bdd->prepare('INSERT INTO tbl_live_likes (live_id, cust_id, session_id, ip_address, created_at) VALUES(:live_id, :cust_id, :session_id, :ip_address, NOW())');
            $ins->execute(['live_id'=>$live_id, 'cust_id'=>$cust_id, 'session_id'=>$sess, 'ip_address'=>$ip]);
            // record event in tbl_live_events
            try{
                $payload = json_encode(['session_id'=>$sess,'ip'=>$ip]);
                $ev = $bdd->prepare('INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, payload, created_at) VALUES(:live_id, :cust_id, :type, :action, :payload, NOW())');
                $ev->execute(['live_id'=>$live_id, 'cust_id'=>$cust_id, 'type'=>'reaction', 'action'=>'like', 'payload'=>$payload]);
            }catch(Exception $e){ /* non-blocking */ }
            // also insert a readable chat message so it shows in live chat
            try{
                $who = $cust_id ? 'Un utilisateur' : 'Quelqu\'un';
                $msg = $who . ' a aimé ce live';
                $insChat = $bdd->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES(:live_id, :cust_id, :message, NOW())');
                $insChat->execute(['live_id'=>$live_id, 'cust_id'=>$cust_id, 'message'=>$msg]);
            }catch(Exception $e){ }
        }
    } else {
        // unlike
        if($cust_id){
            $del = $bdd->prepare('DELETE FROM tbl_live_likes WHERE live_id = :live_id AND cust_id = :cust_id');
            $del->execute(['live_id'=>$live_id,'cust_id'=>$cust_id]);
        } else {
            $del = $bdd->prepare('DELETE FROM tbl_live_likes WHERE live_id = :live_id AND session_id = :sess');
            $del->execute(['live_id'=>$live_id,'sess'=>$sess]);
        }
    }

    // return current counts
    $c = $bdd->prepare('SELECT COUNT(*) as c FROM tbl_live_likes WHERE live_id = :live_id');
    $c->execute(['live_id'=>$live_id]);
    $count = $c->fetch(PDO::FETCH_ASSOC);
    $likes = intval($count['c'] ?? 0);
    echo json_encode(['success'=>true,'likes_count'=>$likes]);
}catch(Exception $e){
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=> $e->getMessage()]);
}

exit;
