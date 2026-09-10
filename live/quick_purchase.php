<?php
// quick_purchase.php — lightweight simulated mini-checkout for live demo
header('Content-Type: application/json');
$payload = json_decode(file_get_contents('php://input'), true);
if(!$payload){ echo json_encode(['success'=>false,'error'=>'invalid_payload']); exit; }
$liveProductId = intval($payload['live_product_id'] ?? 0);
$qty = max(1, intval($payload['qty'] ?? 1));
$custId = $payload['cust_id'] ?? null;
$liveId = intval($payload['live_id'] ?? 0);

// In real app: create order, process payment with gateway
// For demo: log and return success
$log = [
    'ts' => date('c'),
    'live_id' => $liveId,
    'live_product_id' => $liveProductId,
    'qty' => $qty,
    'cust_id' => $custId,
    'remote' => $_SERVER['REMOTE_ADDR'] ?? 'cli'
];
file_put_contents(__DIR__ . '/quick_purchase.log', json_encode($log) . PHP_EOL, FILE_APPEND | LOCK_EX);

// simulate success
// also insert into tbl_live_events so buys are recorded centrally
try{
    require_once __DIR__ . '/../function/function.php';
    $db = bdd_connect();
    $payload = json_encode($log);
    $ins = $db->prepare('INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, NOW())');
    $ins->execute([':live_id'=>$liveId, ':cust_id'=>$custId, ':type'=>'activity', ':action'=>'buy', ':product_id'=>$liveProductId, ':payload'=>$payload]);
}catch(Exception $e){ /* non-blocking */ }
// also insert a chat message so the purchase appears to viewers
try{
    if(isset($db)){
        $who = $custId ? 'Un utilisateur' : 'Quelqu\'un';
        $msg = $who . ' a acheté un produit';
        $insC = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, NOW())');
        $insC->execute([':live_id'=>$liveId, ':cust_id'=>$custId, ':message'=>$msg]);
    }
}catch(Exception $e){ }
// log any insertion failures into live_events.log for debugging
try{
    if(isset($e) && $e instanceof Exception){
        file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'file'=>'live/quick_purchase.php','live_id'=>$liveId,'cust_id'=>$custId,'action'=>'buy','error'=>$e->getMessage()]) . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}catch(Exception $ee){ }

echo json_encode(['success'=>true,'order_id'=>rand(1000,9999)]);
