<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
header('Content-Type: application/json; charset=utf-8');
if (!admin_is_logged()) { http_response_code(401); echo json_encode(['ok'=>false]); exit; }

$type = $_GET['type'] ?? '';
$S = nouru_schema($pdo);

function days_labels(int $n = 30): array { $r = []; for ($i = $n - 1; $i >= 0; $i--) $r[] = date('d/m', strtotime("-$i day")); return $r; }

switch ($type) {

case 'sales_30d': {
    if (!$S['orders']) { echo json_encode(['ok'=>true,'labels'=>days_labels(),'series'=>[['data'=>array_fill(0,30,0)]]]); exit; }
    $c = nouru_columns($pdo, $S['orders']);
    if (!$c['created'] || !$c['price']) { echo json_encode(['ok'=>true,'labels'=>days_labels(),'series'=>[['data'=>array_fill(0,30,0)]]]); exit; }
    $rows = rows_safe($pdo, "SELECT DATE(`{$c['created']}`) d, COALESCE(SUM(`{$c['price']}`),0) v
                             FROM `{$S['orders']}` WHERE `{$c['created']}` > DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY d");
    $map = []; foreach ($rows as $r) $map[$r['d']] = (float)$r['v'];
    $data = [];
    for ($i = 29; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i day")); $data[] = (int)($map[$k] ?? 0); }
    echo json_encode(['ok'=>true,'labels'=>days_labels(),'series'=>[['data'=>$data]]]);
    exit;
}

case 'users_30d': {
    if (!$S['users']) { echo json_encode(['ok'=>true,'labels'=>days_labels(),'series'=>[['data'=>array_fill(0,30,0)]]]); exit; }
    $c = nouru_columns($pdo, $S['users']);
    if (!$c['created']) { echo json_encode(['ok'=>true,'labels'=>days_labels(),'series'=>[['data'=>array_fill(0,30,0)]]]); exit; }
    $rows = rows_safe($pdo, "SELECT DATE(`{$c['created']}`) d, COUNT(*) v FROM `{$S['users']}`
                             WHERE `{$c['created']}` > DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY d");
    $map = []; foreach ($rows as $r) $map[$r['d']] = (int)$r['v'];
    $data = []; for ($i = 29; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i day")); $data[] = $map[$k] ?? 0; }
    echo json_encode(['ok'=>true,'labels'=>days_labels(),'series'=>[['data'=>$data]]]);
    exit;
}

case 'top_products': {
    if (!$S['order_items'] || !$S['products']) { echo json_encode(['ok'=>true,'labels'=>[],'series'=>[['data'=>[]]]]); exit; }
    $cp = nouru_columns($pdo, $S['products']);
    $pn = $cp['name'] ?: 'name';
    $pid = $cp['id'] ?: 'id';
    $rows = rows_safe($pdo, "SELECT p.`$pn` lbl, COUNT(*) v
                             FROM `{$S['order_items']}` oi
                             JOIN `{$S['products']}` p ON p.`$pid` = oi.product_id
                             GROUP BY oi.product_id ORDER BY v DESC LIMIT 8");
    echo json_encode(['ok'=>true,'labels'=>array_column($rows,'lbl'),'series'=>[['data'=>array_map('intval',array_column($rows,'v'))]]]);
    exit;
}

case 'order_status': {
    if (!$S['orders']) { echo json_encode(['ok'=>true,'labels'=>[],'series'=>[['data'=>[]]]]); exit; }
    $c = nouru_columns($pdo, $S['orders']);
    if (!$c['status']) { echo json_encode(['ok'=>true,'labels'=>[],'series'=>[['data'=>[]]]]); exit; }
    $rows = rows_safe($pdo, "SELECT `{$c['status']}` lbl, COUNT(*) v FROM `{$S['orders']}` GROUP BY `{$c['status']}` ORDER BY v DESC LIMIT 10");
    echo json_encode(['ok'=>true,'labels'=>array_column($rows,'lbl'),'series'=>[['data'=>array_map('intval',array_column($rows,'v'))]]]);
    exit;
}

case 'payment_methods': {
    if (!$S['payments']) { echo json_encode(['ok'=>true,'labels'=>[],'series'=>[['data'=>[]]]]); exit; }
    $col = column_exists($pdo, $S['payments'], 'method') ? 'method'
        : (column_exists($pdo, $S['payments'], 'payment_method') ? 'payment_method'
        : (column_exists($pdo, $S['payments'], 'gateway') ? 'gateway' : null));
    if (!$col) { echo json_encode(['ok'=>true,'labels'=>[],'series'=>[['data'=>[]]]]); exit; }
    $rows = rows_safe($pdo, "SELECT `$col` lbl, COUNT(*) v FROM `{$S['payments']}` GROUP BY `$col` ORDER BY v DESC LIMIT 8");
    echo json_encode(['ok'=>true,'labels'=>array_column($rows,'lbl'),'series'=>[['data'=>array_map('intval',array_column($rows,'v'))]]]);
    exit;
}

}

echo json_encode(['ok'=>false,'error'=>'unknown_type']);
