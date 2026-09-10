<?php
// Server-Sent Events endpoint for real-time coupons & loyalty updates
// Usage: connect from client with EventSource('/ajax_dashboard_coupons_loyalty_sse.php?boutique_id=123')
set_time_limit(0);
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

$boutiqueId = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : null;
$dbhost = 'localhost'; $dbname = 'kimrah'; $dbuser = 'root'; $dbpass = '';
try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo "event: error\n";
    echo 'data: ' . json_encode(['success'=>false,'error'=>'DB connection failed']) . "\n\n";
    flush();
    exit;
}

// include helper if available
if (file_exists(__DIR__ . '/inc/analytics_loyalty_coupons.php')) include_once __DIR__ . '/inc/analytics_loyalty_coupons.php';

// loop and push updates every 4 seconds until client disconnects
while (!connection_aborted()) {
    try {
        if (function_exists('getCouponsLoyaltyStats')) {
            $data = getCouponsLoyaltyStats($pdo, $boutiqueId);
        } else {
            $data = ['success'=>true,'generated_at'=>date('c')];
        }
        // include small coupons snapshot
        $data['timestamp'] = time();
        echo "data: " . json_encode($data) . "\n\n";
        @ob_flush(); flush();
    } catch (Exception $e) {
        echo "event: error\n";
        echo 'data: ' . json_encode(['success'=>false,'error'=>$e->getMessage()]) . "\n\n";
        @ob_flush(); flush();
    }
    // sleep then continue
    sleep(4);
}

?>
