<?php
session_start();
header('Content-Type: application/json');
$raw = file_get_contents('php://input');
$decoded = $raw ? json_decode($raw, true) : null;
$input = is_array($decoded) ? $decoded : ($_POST && count($_POST) ? $_POST : ($_REQUEST && count($_REQUEST) ? $_REQUEST : []));
// If the client sent live_id in the query string (GET), prefer that when body parsing yields empty input
if((!is_array($input) || count($input) === 0) && isset($_GET) && count($_GET)){
    $input = array_merge((array)$input, $_GET);
}
$live_id = isset($input['live_id']) && $input['live_id'] !== '' ? intval($input['live_id']) : null;
$cust_id = isset($input['cust_id']) ? $input['cust_id'] : ($_SESSION['customer']['cust_id'] ?? null);
$action = $input['action'] ?? $input['activity'] ?? null;
$product_id = isset($input['product_id']) ? $input['product_id'] : null;
$text = $input['text'] ?? null;
$ts = time();

// LOG DEBUG: action et input reçus
try {
    file_put_contents(__DIR__.'/live_events.log', json_encode([
        'ts'=>time(),
        'note'=>'action_input_received',
        'action'=>$action,
        'input'=>$input
    ]) . PHP_EOL, FILE_APPEND | LOCK_EX);
} catch(Exception $_){}

try{
    require_once __DIR__ . '/function/function.php';
    $db = bdd_connect();
    // build a rich payload including input and user info
    $userInfo = [];
    if(!empty($_SESSION['customer'])){
        $userInfo['cust_id'] = $_SESSION['customer']['cust_id'] ?? null;
        $userInfo['name'] = $_SESSION['customer']['display_name'] ?? $_SESSION['customer']['name'] ?? $_SESSION['customer']['cust_name'] ?? null;
        $userInfo['email'] = $_SESSION['customer']['email'] ?? null;
    }
    $payloadArr = [
        'text' => $text,
        'product_id' => $product_id,
        'input' => $input,
        'user' => $userInfo
    ];
    // If this is a request_intervene and caller provided extra info, keep it top-level
    if($action === 'request_intervene'){
        if(isset($input['name'])) $payloadArr['user']['name'] = $input['name'];
    }
    $payload = json_encode($payloadArr);

    // Normalize and repair action when it arrives as generic response payload
    $action_normalized = strtolower(trim($action ?? ''));
    if($action_normalized === 'accepted') $action = 'intervention_accepted';
    if($action_normalized === 'waiting') $action = 'intervention_waiting';
    if($action_normalized === 'rejected' || $action_normalized === 'refused') $action = 'intervention_refused';

    // If action is missing or generic, inspect payload.response to infer correct action
    $payloadProbe = [];
    if(!empty($input['payload'])){
        $payloadProbe = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
    }
    $payloadResp = $payloadProbe['response'] ?? null;
    if(!$action || $action === 'intervene_response'){
        $respNorm = strtolower(trim(is_array($payloadResp) ? ($payloadResp['response'] ?? '') : (string)$payloadResp));
        if($respNorm === 'accepted') $action = 'intervention_accepted';
        if($respNorm === 'waiting') $action = 'intervention_waiting';
        if($respNorm === 'rejected' || $respNorm === 'refused') $action = 'intervention_refused';
    }

    // Special handling for supplier accepting request: start live immediately
    if($action === 'intervention_accepted'){
        $acceptPayload = [];
        if(!empty($input['payload'])){
            $acceptPayload = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
        }
        
        // normalize and provide defaults
        $acceptPayload = array_merge([
            'request_id' => ($acceptPayload['request_id'] ?? null),
            'target_cust_id' => ($acceptPayload['target_cust_id'] ?? null),
            'original_text' => ($acceptPayload['original_text'] ?? '')
        ], $acceptPayload);

        // Générer timestamp serveur pour synchronisation
        $serverTimeMs = round(microtime(true) * 1000);
        $acceptPayload['accepted_at'] = $serverTimeMs;

        // CRITIQUE: Récupérer le session_id AVANT de créer l'événement pour l'inclure
        try {
            // Récupérer le provider_id (propriétaire de la boutique) via JOIN
            $providerStmt = $db->prepare("SELECT b.id_proprietaire 
                                         FROM tbl_lives l
                                         JOIN tbl_boutiques b ON l.seller_id = b.id
                                         WHERE l.live_id = :live_id 
                                         LIMIT 1");
            $providerStmt->execute([':live_id' => $live_id]);
            $providerData = $providerStmt->fetch(PDO::FETCH_ASSOC);
            $provider_id = intval($providerData['id_proprietaire'] ?? 0);
            
            $target_cust_id = intval($acceptPayload['target_cust_id'] ?? 0);
            
            file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'accept_session_check','live_id'=>$live_id,'target_cust_id'=>$target_cust_id,'provider_id'=>$provider_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
            
            $session_id = null;
            
            if($target_cust_id && $live_id) {
                // Chercher une session existante NON TERMINÉE
                $findStmt = $db->prepare("SELECT session_id, status FROM tbl_live_sessions 
                                        WHERE live_id = :live_id AND client_id = :client_id 
                                        AND status IN ('pending', 'active')
                                        ORDER BY created_at DESC
                                        LIMIT 1");
                $findStmt->execute([':live_id' => $live_id, ':client_id' => $target_cust_id]);
                $foundSession = $findStmt->fetch(PDO::FETCH_ASSOC);
                $session_id = $foundSession['session_id'] ?? null;
                
                file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'found_session','session_id'=>$session_id,'current_status'=>($foundSession['status'] ?? 'none')]) . PHP_EOL, FILE_APPEND | LOCK_EX);
                
                if($session_id) {
                    // Mettre à jour la session existante
                    $updateStmt = $db->prepare("UPDATE tbl_live_sessions 
                                               SET status = :status, started_at = NOW(), provider_id = :provider_id, room_name = :room_name
                                               WHERE session_id = :session_id");
                    $updateStmt->execute([
                        ':status' => 'active',
                        ':session_id' => $session_id,
                        ':provider_id' => $provider_id,
                        ':room_name' => 'live_' . $live_id
                    ]);
                    file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'livekite_session_updated_on_accept','session_id'=>$session_id,'status'=>'active','provider_id'=>$provider_id,'affected_rows'=>$updateStmt->rowCount()]) . PHP_EOL, FILE_APPEND | LOCK_EX);
                } else {
                    // Créer une nouvelle session si aucune n'existe
                    $insertStmt = $db->prepare("INSERT INTO tbl_live_sessions 
                                               (live_id, client_id, provider_id, room_name, status, created_at, started_at)
                                               VALUES (:live_id, :client_id, :provider_id, :room_name, :status, NOW(), NOW())");
                    $insertStmt->execute([
                        ':live_id' => $live_id,
                        ':client_id' => $target_cust_id,
                        ':provider_id' => $provider_id,
                        ':room_name' => 'live_' . $live_id,
                        ':status' => 'active'
                    ]);
                    $session_id = $db->lastInsertId();
                    file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'livekite_session_created_on_accept','session_id'=>$session_id,'live_id'=>$live_id,'client_id'=>$target_cust_id,'provider_id'=>$provider_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
                }
                
                // CRITIQUE: Ajouter le session_id au payload pour qu'il soit accessible côté client
                if($session_id){
                    $acceptPayload['session_id'] = $session_id;
                    file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'session_id_added_to_payload','session_id'=>$session_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
                }
            }
        } catch(Exception $e) {
            file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'livekite_session_error','error'=>$e->getMessage(),'trace'=>$e->getTraceAsString()]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }

        // expose acceptance data at top-level so clients can read accepted_at AND session_id directly
        $payload = json_encode(array_merge($acceptPayload, ['by'=> $userInfo]));

        $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
        $stmt->execute([
            ':live_id' => $live_id,
            ':cust_id' => $cust_id,
            ':type' => 'activity',
            ':action' => 'intervention_accepted',
            ':product_id' => $product_id,
            ':payload' => $payload,
            ':created_at' => date('Y-m-d H:i:s', $ts)
        ]);
        $insertId = $db->lastInsertId();
        $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
        $sel->execute([':id'=>$insertId]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'insert_accept','id'=>$insertId,'live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>'intervention_accepted','provider_id'=>($acceptPayload['provider_id'] ?? null),'session_id'=>($acceptPayload['session_id'] ?? null),'payload'=>$acceptPayload]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $_){}

        echo json_encode(['success'=>true,'event'=>$row]); 
        exit;
    }

    // Intervention ended (client or provider)
    if($action === 'intervention_ended'){
        $endPayload = [];
        if(!empty($input['payload'])){
            $endPayload = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
        }
        $target_cust_id = $endPayload['target_cust_id'] ?? null;
        $session_id = $endPayload['session_id'] ?? null;
        // LOG DEBUG: intervention_ended reçu (after parsing payload)
        file_put_contents(__DIR__.'/live_events.log', json_encode([
            'ts'=>time(),
            'note'=>'intervention_ended_received',
            'live_id'=>$live_id,
            'cust_id'=>$cust_id,
            'session_id'=>$session_id,
            'target_cust_id'=>$target_cust_id,
            'input'=>$input,
            'payload'=>$endPayload
        ]) . PHP_EOL, FILE_APPEND | LOCK_EX);

        // update session status
        if($session_id){
            $upd = $db->prepare("UPDATE tbl_live_sessions SET status='ended', ended_at=NOW() WHERE session_id = :session_id");
            $upd->execute([':session_id' => $session_id]);
        } elseif($live_id && $target_cust_id){
            $upd = $db->prepare("UPDATE tbl_live_sessions SET status='ended', ended_at=NOW() WHERE live_id = :live_id AND client_id = :client_id AND status IN ('active','pending')");
            $upd->execute([':live_id' => $live_id, ':client_id' => $target_cust_id]);
        }

        $payload = json_encode(array_merge($endPayload, ['by'=> $userInfo]));
        $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
        $stmt->execute([
            ':live_id' => $live_id,
            ':cust_id' => $cust_id,
            ':type' => 'activity',
            ':action' => 'intervention_ended',
            ':product_id' => $product_id,
            ':payload' => $payload,
            ':created_at' => date('Y-m-d H:i:s', $ts)
        ]);
        $insertId = $db->lastInsertId();
        $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
        $sel->execute([':id'=>$insertId]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['success'=>true,'event'=>$row]);
        exit;
    }

    // Special handling for owner responses (intervene_response)
    if($action === 'intervene_response'){
        // payload expected in input['payload'] (JSON string) or in input
        $respPayload = [];
        if(!empty($input['payload'])){
            $respPayload = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
        }
        $respPayload = array_merge(['response'=>($respPayload['response'] ?? null),'request_id'=>($respPayload['request_id'] ?? null),'target_cust_id'=>($respPayload['target_cust_id'] ?? null)], $respPayload);
        // If the owner responded with 'waiting', normalize into a dedicated 'intervention_waiting' event
        if(isset($respPayload['response']) && strtolower(strval($respPayload['response'])) === 'waiting'){
            // Générer le timestamp serveur en millisecondes (compatible JavaScript)
            $serverTimeMs = round(microtime(true) * 1000);
            $waitingSeconds = intval($respPayload['waiting_seconds'] ?? 300);
            $expiresAtMs = $serverTimeMs + ($waitingSeconds * 1000);
            
            // prefer explicit waiting fields if provided
            $waitPayload = array_merge([
                'waiting_seconds' => $waitingSeconds,
                'waiting_message' => ($respPayload['waiting_message'] ?? null),
                'request_id' => ($respPayload['request_id'] ?? null),
                'target_cust_id' => ($respPayload['target_cust_id'] ?? null),
                'expires_at' => $expiresAtMs,
                'created_at_ms' => $serverTimeMs,
                'server_generated' => true
            ], $respPayload);
            $payload = json_encode(array_merge($waitPayload, ['by'=> $userInfo]));
            $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
            $stmt->execute([
                ':live_id' => $live_id,
                ':cust_id' => $cust_id,
                ':type' => 'activity',
                ':action' => 'intervention_waiting',
                ':product_id' => $product_id,
                ':payload' => $payload,
                ':created_at' => date('Y-m-d H:i:s', $ts)
            ]);
            $insertId = $db->lastInsertId();
            $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
            $sel->execute([':id'=>$insertId]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);
            try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'insert_waiting_from_resp','id'=>$insertId,'live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>'intervention_waiting','payload'=>$waitPayload]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $_){}
            // notify requester via chat
            try{
                $target = $waitPayload['target_cust_id'] ?? null;
                $wm = $waitPayload['waiting_message'] ?? '';
                $defaultMsg = "⏳ En attente du fournisseur\nLe fournisseur vous a demandé de patienter.\nIl reprendra l'échange dans quelques minutes.\n\nMerci pour votre patience.";
                $chatText = $wm ? ($wm . "\n\n" . $defaultMsg) : $defaultMsg;
                if($target){
                    $insChat = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, :created_at)');
                    $insChat->execute([':live_id'=>$live_id, ':cust_id'=>$target, ':message'=>$chatText, ':created_at'=>date('Y-m-d H:i:s', $ts)]);
                }
            }catch(Exception $_){}
            echo json_encode(['success'=>true,'event'=>$row]); exit;
        }

        $payload = json_encode(['response'=>$respPayload,'by'=> $userInfo]);
        $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
        $stmt->execute([
            ':live_id' => $live_id,
            ':cust_id' => $cust_id,
            ':type' => 'activity',
            ':action' => 'intervene_response',
            ':product_id' => $product_id,
            ':payload' => $payload,
            ':created_at' => date('Y-m-d H:i:s', $ts)
        ]);
        $insertId = $db->lastInsertId();
        $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
        $sel->execute([':id'=>$insertId]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        // Debug: log the created event for troubleshooting
        try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'insert','id'=>$insertId,'live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>$action,'payload'=> $respPayload ?? $payloadArr ?? $payload]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $_){}
        // also create a chat message notifying the requester (optional)
        try{
            $respText = 'Réponse propriétaire : ' . ($respPayload['response'] ?? '');
            $insChat = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, :created_at)');
            $insChat->execute([':live_id'=>$live_id, ':cust_id'=>$respPayload['target_cust_id'] ?? null, ':message'=>$respText, ':created_at'=>date('Y-m-d H:i:s', $ts)]);
        }catch(Exception $ee){}
        echo json_encode(['success'=>true,'event'=>$row]); exit;
    }

    // Special handling for owner refusal that should record a distinct event and notify requester
    // normalize older misspelling and accept the correctly spelled action
    if($action === 'intervantion_refused' || $action === 'intervention_refused'){
        $respPayload = [];
        if(!empty($input['payload'])){
            $respPayload = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
        }
        $respPayload = array_merge(['response'=>($respPayload['response'] ?? null),'request_id'=>($respPayload['request_id'] ?? null),'target_cust_id'=>($respPayload['target_cust_id'] ?? null),'original_text'=>($respPayload['original_text'] ?? null)], $respPayload);
        // suggest a client-side cooldown so viewers know they should wait before re-requesting
        $respPayload['cooldown_seconds'] = 60;
        $payload = json_encode(['response'=>$respPayload,'by'=> $userInfo]);
        $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
        // store the canonical event_action 'intervention_refused'
        $stmt->execute([
            ':live_id' => $live_id,
            ':cust_id' => $cust_id,
            ':type' => 'activity',
            ':action' => 'intervention_refused',
            ':product_id' => $product_id,
            ':payload' => $payload,
            ':created_at' => date('Y-m-d H:i:s', $ts)
        ]);
        $insertId = $db->lastInsertId();
        $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
        $sel->execute([':id'=>$insertId]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        // create a chat message notifying the requester
        try{
            $target = $respPayload['target_cust_id'] ?? null;
            $msgText = "⏳ Le vendeur est occupé.\nMerci de patienter et de réessayer.";
            if($target){
                $insChat = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, :created_at)');
                $insChat->execute([':live_id'=>$live_id, ':cust_id'=>$target, ':message'=>$msgText, ':created_at'=>date('Y-m-d H:i:s', $ts)]);
            }
        }catch(Exception $_){}
        echo json_encode(['success'=>true,'event'=>$row]); exit;
    }

    // Special handling for owner 'wait' action: record waiting event and notify the requester
    if($action === 'intervention_waiting' || $action === 'intervention_wait'){
        $waitPayload = [];
        if(!empty($input['payload'])){
            $waitPayload = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
        }
        // normalize and provide defaults
        $waitPayload = array_merge([
            'waiting_seconds' => ($waitPayload['waiting_seconds'] ?? 300),
            'waiting_message' => ($waitPayload['waiting_message'] ?? null),
            'request_id' => ($waitPayload['request_id'] ?? null),
            'target_cust_id' => ($waitPayload['target_cust_id'] ?? null)
        ], $waitPayload);

        // expose waiting data at top-level so clients can read waiting_seconds/waiting_message directly
        $payload = json_encode(array_merge($waitPayload, ['by'=> $userInfo]));

        $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
        $stmt->execute([
            ':live_id' => $live_id,
            ':cust_id' => $cust_id,
            ':type' => 'activity',
            ':action' => 'intervention_waiting',
            ':product_id' => $product_id,
            ':payload' => $payload,
            ':created_at' => date('Y-m-d H:i:s', $ts)
        ]);
        $insertId = $db->lastInsertId();
        $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
        $sel->execute([':id'=>$insertId]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'insert_waiting','id'=>$insertId,'live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>'intervention_waiting','payload'=>$waitPayload]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $_){}

        // create a chat message notifying the requester with a richer waiting text
        try{
            $target = $waitPayload['target_cust_id'] ?? null;
            $wm = $waitPayload['waiting_message'] ?? '';
            $defaultMsg = "⏳ En attente du fournisseur\nLe fournisseur vous a demandé de patienter.\nIl reprendra l'échange dans quelques minutes.\n\nMerci pour votre patience.";
            $chatText = $wm ? ($wm . "\n\n" . $defaultMsg) : $defaultMsg;
            if($target){
                $insChat = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, :created_at)');
                $insChat->execute([':live_id'=>$live_id, ':cust_id'=>$target, ':message'=>$chatText, ':created_at'=>date('Y-m-d H:i:s', $ts)]);
            }
        }catch(Exception $_){}

        echo json_encode(['success'=>true,'event'=>$row]); exit;
    }

    // Default: generic activity (including request_intervene)
    // If incoming payload carried waiting metadata but top-level action was missing,
    // prefer to record a canonical 'intervention_waiting' event_action so clients can react.
    try{
        if((empty($action) || $action === '') && !empty($input['payload'])){
            $maybe = is_string($input['payload']) ? json_decode($input['payload'], true) : $input['payload'];
            if(is_array($maybe)){
                $hasWaiting = (isset($maybe['waiting_seconds']) || isset($maybe['waiting_message']) || (isset($maybe['response']) && $maybe['response']==='waiting'));
                if($hasWaiting){
                    $action = 'intervention_waiting';
                    // expose waiting data at top-level in event payload
                    $payload = json_encode(array_merge($maybe, ['by'=> $userInfo]));
                }
            }
        }
    }catch(Exception $_){}

    $stmt = $db->prepare("INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (:live_id, :cust_id, :type, :action, :product_id, :payload, :created_at)");
    $stmt->execute([
        ':live_id' => $live_id,
        ':cust_id' => $cust_id,
        ':type' => 'activity',
        ':action' => $action,
        ':product_id' => $product_id,
        ':payload' => $payload,
        ':created_at' => date('Y-m-d H:i:s', $ts)
    ]);
    $insertId = $db->lastInsertId();
    $insertId = $db->lastInsertId();
    // return the inserted row so clients have canonical timestamp/id
    $sel = $db->prepare('SELECT * FROM tbl_live_events WHERE id = :id LIMIT 1');
    $sel->execute([':id'=>$insertId]);
    $row = $sel->fetch(PDO::FETCH_ASSOC);
        // Debug: log the created event for troubleshooting
        try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'insert','id'=>$insertId,'live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>$action,'payload'=> $payloadArr ?? $payload]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $_){}

    // LIVEKITE INTEGRATION: Si c'est une demande d'intervention, créer une session dans tbl_live_sessions
    if($action === 'request_intervene' && $live_id && $cust_id) {
        try {
            // Récupérer le provider_id (propriétaire de la boutique) via JOIN
            $providerStmt = $db->prepare("SELECT b.id_proprietaire 
                                         FROM tbl_lives l
                                         JOIN tbl_boutiques b ON l.seller_id = b.id
                                         WHERE l.live_id = :live_id 
                                         LIMIT 1");
            $providerStmt->execute([':live_id' => $live_id]);
            $providerData = $providerStmt->fetch(PDO::FETCH_ASSOC);
            $provider_id = intval($providerData['id_proprietaire'] ?? 0);
            
            if($provider_id === 0) {
                file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'request_intervene_no_provider','live_id'=>$live_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
                // Continue without provider_id, will be 0
            }
            
            // Vérifier qu'il n'y a pas déjà une session active pour ce client
            $checkStmt = $db->prepare("SELECT session_id FROM tbl_live_sessions 
                                      WHERE live_id = :live_id AND client_id = :client_id 
                                      AND status IN ('pending','active')
                                      LIMIT 1");
            $checkStmt->execute([':live_id' => $live_id, ':client_id' => $cust_id]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$existing) {
                // Créer une nouvelle session avec provider_id
                $roomName = "live_" . $live_id;
                $insertSessionStmt = $db->prepare("INSERT INTO tbl_live_sessions 
                                                   (live_id, client_id, provider_id, room_name, status, created_at)
                                                   VALUES (:live_id, :client_id, :provider_id, :room_name, :status, NOW())");
                $insertSessionStmt->execute([
                    ':live_id' => $live_id,
                    ':client_id' => $cust_id,
                    ':provider_id' => $provider_id,
                    ':room_name' => $roomName,
                    ':status' => 'pending'
                ]);
                $newSessionId = $db->lastInsertId();
                file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'livekite_session_created_from_request','event_id'=>$insertId,'session_id'=>$newSessionId,'live_id'=>$live_id,'client_id'=>$cust_id,'provider_id'=>$provider_id]) . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        } catch(Exception $e) {
            file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'note'=>'livekite_session_error','error'=>$e->getMessage()]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
    // Also insert a human-readable chat message so activities appear in the live chat
    try{
        $chatMsg = $text;
        if(!$chatMsg){
            $label = $action ?: 'a effectué une action';
            if($action === 'share'){
                $label = 'a partagé ce live' . (isset($input['platform']) ? ' (' . $input['platform'] . ')' : '');
            } elseif($action === 'add_to_cart'){
                $label = 'a ajouté un produit au panier';
            } elseif($action === 'buy'){
                $label = 'a acheté un produit';
            } elseif($action === 'request_intervene'){
                $label = 'demande à intervenir';
            }
            // If user is not identified, prefix with a generic actor
            if(!$cust_id){
                $chatMsg = 'Quelqu\'un ' . $label;
            } else {
                $chatMsg = ($userInfo['name'] ?? 'Quelqu\'un') . ' ' . $label;
            }
        }
        $insChat = $db->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (:live_id, :cust_id, :message, :created_at)');
        $insChat->execute([':live_id'=>$live_id, ':cust_id'=>$cust_id, ':message'=>$chatMsg, ':created_at'=>date('Y-m-d H:i:s', $ts)]);
    }catch(Exception $ee){ /* non-blocking */ }
    echo json_encode(['success'=>true, 'event'=>$row]);
    exit;
}catch(Exception $e){
    // Log fallback and return error details to help debugging
    try{
        $line = json_encode(['ts'=>$ts,'live_id'=>$live_id,'cust_id'=>$cust_id,'action'=>$action,'product_id'=>$product_id,'text'=>$text,'error'=>$e->getMessage()]);
        file_put_contents(__DIR__.'/live_events.log', $line.PHP_EOL, FILE_APPEND | LOCK_EX);
    }catch(Exception $ee){}
    // if live_id is missing, log input for debugging
    try{
        if(empty($live_id)){
            file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'file'=>'ajax_live_activity.php','note'=>'missing_live_id','input'=>$input]) . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }catch(Exception $ee){}
    echo json_encode(['success'=>false,'fallback'=>true,'error'=>$e->getMessage()]);
}
