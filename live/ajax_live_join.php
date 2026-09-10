<?php
session_start();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$live_id = intval($input['live_id'] ?? $_POST['live_id'] ?? 0);
$cust_id = intval($input['cust_id'] ?? $_POST['cust_id'] ?? 0);
$name = trim($input['name'] ?? $_SESSION['customer']['display_name'] ?? $_SESSION['customer']['name'] ?? '');

$cfgPath = __DIR__ . '/../boutique/admin_fin/inc/config.php';
if(!file_exists($cfgPath)){
    echo json_encode(['success'=>false,'error'=>'config not found']);
    exit;
}
require_once($cfgPath); // provides $pdo

try{
    // Ensure table exists (safe to run many times)
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_live_viewers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        live_id INT NOT NULL,
        cust_id INT NOT NULL,
        name VARCHAR(255) DEFAULT '',
        ip VARCHAR(45) DEFAULT '',
        user_agent TEXT,
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY live_cust (live_id, cust_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}catch(Exception $e){ /* ignore creation error */ }

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

try{
    $stmt = $pdo->prepare("INSERT INTO tbl_live_viewers (live_id,cust_id,name,ip,user_agent) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE last_seen = CURRENT_TIMESTAMP, name = VALUES(name), ip = VALUES(ip), user_agent = VALUES(user_agent)");
    $stmt->execute([$live_id, $cust_id, $name, $ip, $ua]);

    // Broadcast to WebSocket server (best-effort)
    $payload = json_encode([ 'type' => 'viewer_join', 'live_id' => $live_id, 'cust_id' => $cust_id, 'name' => $name, 'ts' => round(microtime(true)*1000) ]);
    $wsEndpoint = 'http://127.0.0.1:8081/broadcast';
    try{
        $ctx = stream_context_create([ 'http' => [ 'method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $payload, 'timeout' => 1 ] ]);
        @file_get_contents($wsEndpoint, false, $ctx);
    }catch(Exception $e){ /* ignore */ }

    echo json_encode(['success' => true, 'live_id' => $live_id, 'cust_id' => $cust_id]);
    exit;
}catch(Exception $e){
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}
