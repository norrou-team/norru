<?php
header('Content-Type: application/json');
// Simple product metadata endpoint used by coupon form client-side validation
try {
    $dbhost = 'localhost';
    $dbname = 'kimrah';
    $dbuser = 'root';
    $dbpass = '';
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'error'=>'DB connection']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'error'=>'Invalid method']); exit;
}

$raw = $_POST['product_ids'] ?? ($_POST['ids'] ?? '');
$boutique = trim($_POST['boutique'] ?? '');
if (!$raw) { echo json_encode(['success'=>false,'error'=>'No product ids']); exit; }

// support comma-separated or array
if (is_string($raw)) {
    $parts = explode(',', $raw);
} elseif (is_array($raw)) {
    $parts = $raw;
} else {
    $parts = [];
}

$ids = array_values(array_filter(array_map('intval', $parts), function($v){ return $v>0; }));
if (count($ids) === 0) { echo json_encode(['success'=>false,'error'=>'Invalid product ids']); exit; }

// Build placeholders
$placeholders = implode(',', array_fill(0, count($ids), '?'));
try {
    // If boutique provided, restrict; otherwise return products regardless
    if ($boutique !== '') {
        $sql = "SELECT p_id, p_name, p_current_price, p_old_price, actif FROM tbl_product WHERE p_id IN ($placeholders) AND nom_boutique = ?";
        $params = array_merge($ids, [$boutique]);
    } else {
        $sql = "SELECT p_id, p_name, p_current_price, p_old_price, actif FROM tbl_product WHERE p_id IN ($placeholders)";
        $params = $ids;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $r) {
        $cur = floatval($r['p_current_price'] ?? 0);
        $old = floatval($r['p_old_price'] ?? 0);
        $on_promo = ($old > 0 && $cur < $old) ? true : false;
        $out[] = [
            'p_id' => (int)$r['p_id'],
            'p_name' => $r['p_name'],
            'p_current_price' => $cur,
            'p_old_price' => $old,
            'actif' => (int)$r['actif'],
            'on_promotion' => $on_promo
        ];
    }
    echo json_encode(['success'=>true,'products'=>$out]);
    exit;
} catch (Exception $e) {
    http_response_code(500); echo json_encode(['success'=>false,'error'=>'Query failed']); exit;
}
