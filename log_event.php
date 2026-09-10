<?php
// log_event.php
// Receives JSON or form POST: { boutique_id, product_id, event_type, cust_id, session_id, event_value }
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php'; // must provide PDO $pdo

// allowed event types (mirror your schema)
$allowed = ['page_view','product_view','add_to_cart','remove_from_cart','purchase','coupon_apply','search','recommendation_click'];

// Read request body (JSON) and merge with $_POST
$raw = @file_get_contents('php://input');
$input = [];
if ($raw) {
    $tmp = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) $input = $tmp;
}
// merge form fields if any
if (!empty($_POST) && is_array($_POST)) {
    $input = array_merge($input, $_POST);
}

// Basic validation
if (empty($input['boutique_id']) || empty($input['event_type'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'bad_request', 'message' => 'boutique_id and event_type required']);
    exit;
}

$boutique_id = (int)$input['boutique_id'];
$product_id = isset($input['product_id']) && $input['product_id'] !== '' ? (int)$input['product_id'] : null;
$cust_id = isset($input['cust_id']) && $input['cust_id'] !== '' ? (int)$input['cust_id'] : null;
$session_id = isset($input['session_id']) && $input['session_id'] !== '' ? substr((string)$input['session_id'],0,128) : (session_id() ?: null);
$event_type = (string)$input['event_type'];

if (!in_array($event_type, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'invalid_event_type']);
    exit;
}

$event_value = null;
if (isset($input['event_value'])) {
    if (is_string($input['event_value'])) {
        // try to decode if it is JSON string
        $tmp = json_decode($input['event_value'], true);
        if (json_last_error() === JSON_ERROR_NONE) $event_value = json_encode($tmp, JSON_UNESCAPED_UNICODE);
        else $event_value = json_encode(['raw' => $input['event_value']], JSON_UNESCAPED_UNICODE);
    } elseif (is_array($input['event_value'])) {
        $event_value = json_encode($input['event_value'], JSON_UNESCAPED_UNICODE);
    } else {
        $event_value = json_encode(['value' => $input['event_value']], JSON_UNESCAPED_UNICODE);
    }
}

$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? ($input['user_agent'] ?? null);
$ip = $_SERVER['REMOTE_ADDR'] ?? ($input['ip_address'] ?? null);
$country = isset($input['country']) ? substr((string)$input['country'],0,100) : null;

// Lightweight rate-limiting to avoid spam/abuse: counts events from same IP/session in recent window
$RATE_LIMIT_WINDOW = 60; // seconds
$RATE_LIMIT_PER_IP = 60; // max events per IP per window
$RATE_LIMIT_PER_SESSION = 30; // max events per session per window
try {
    if (!empty($ip)) {
        $stmtCountIp = $pdo->prepare("SELECT COUNT(*) FROM tbl_analytics_events WHERE ip_address = ? AND created_at >= (NOW() - INTERVAL ? SECOND)");
        $stmtCountIp->execute([$ip, $RATE_LIMIT_WINDOW]);
        $cntIp = (int)$stmtCountIp->fetchColumn();
        if ($cntIp >= $RATE_LIMIT_PER_IP) {
            http_response_code(429);
            header('Retry-After: ' . $RATE_LIMIT_WINDOW);
            echo json_encode(['success' => false, 'error' => 'rate_limited', 'detail' => 'ip_limit']);
            exit;
        }
    }
    if (!empty($session_id)) {
        $stmtCountSess = $pdo->prepare("SELECT COUNT(*) FROM tbl_analytics_events WHERE session_id = ? AND created_at >= (NOW() - INTERVAL ? SECOND)");
        $stmtCountSess->execute([$session_id, $RATE_LIMIT_WINDOW]);
        $cntSess = (int)$stmtCountSess->fetchColumn();
        if ($cntSess >= $RATE_LIMIT_PER_SESSION) {
            http_response_code(429);
            header('Retry-After: ' . $RATE_LIMIT_WINDOW);
            echo json_encode(['success' => false, 'error' => 'rate_limited', 'detail' => 'session_limit']);
            exit;
        }
    }
} catch (Exception $e) {
    // If counting fails for any reason, do not block ingestion; just log and continue
    error_log('log_event rate-limit check failed: ' . $e->getMessage());
}

try {
    $sql = "INSERT INTO tbl_analytics_events (boutique_id, product_id, cust_id, session_id, event_type, event_value, user_agent, ip_address, country, created_at) VALUES (:boutique_id, :product_id, :cust_id, :session_id, :event_type, :event_value, :user_agent, :ip_address, :country, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':boutique_id' => $boutique_id,
        ':product_id' => $product_id,
        ':cust_id' => $cust_id,
        ':session_id' => $session_id,
        ':event_type' => $event_type,
        ':event_value' => $event_value,
        ':user_agent' => $user_agent,
        ':ip_address' => $ip,
        ':country' => $country
    ]);

    http_response_code(201);
    echo json_encode(['success' => true, 'insert_id' => $pdo->lastInsertId()]);
    exit;

} catch (Exception $e) {
    error_log('log_event error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'server_error']);
    exit;
}

?>
