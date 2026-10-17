<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';

header('Content-Type: application/json; charset=utf-8');
if (!admin_is_logged()) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'unauthorized']); exit; }

$S = nouru_schema($pdo);
$stats = [];
$badges = [];

if ($S['users']) {
    $c = nouru_columns($pdo, $S['users']);
    $stats['total_users'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['users']}`");
    if ($c['created']) $stats['new_users_today'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['users']}` WHERE DATE(`{$c['created']}`) = CURDATE()");
}
if ($S['orders']) {
    $c = nouru_columns($pdo, $S['orders']);
    $stats['total_orders'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}`");
    if ($c['created']) $stats['orders_today'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}` WHERE DATE(`{$c['created']}`) = CURDATE()");
    if ($c['price']) {
        $stats['revenue_total'] = (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}`");
        if ($c['created']) $stats['revenue_today'] = (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}` WHERE DATE(`{$c['created']}`) = CURDATE()");
    }
    if ($c['status']) {
        $stats['pending_orders'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}` WHERE LOWER(COALESCE(`{$c['status']}`, '')) IN ('pending','processing','waiting','in_progress','en attente')");
        $badges['pending_orders'] = $stats['pending_orders'];
    }
}
if ($S['products']) {
    $c = nouru_columns($pdo, $S['products']);
    $stats['total_products'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['products']}`");
    if ($c['stock']) $stats['low_stock'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['products']}` WHERE `{$c['stock']}` IS NOT NULL AND `{$c['stock']}` < 5");
}
if ($S['payments']) {
    $c = nouru_columns($pdo, $S['payments']);
    if ($c['status']) {
        $stats['payments_success'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['payments']}` WHERE LOWER(COALESCE(`{$c['status']}`, '')) IN ('paid','success','completed','payee','paye')");
        $stats['payments_pending'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['payments']}` WHERE LOWER(COALESCE(`{$c['status']}`, '')) IN ('pending','waiting','processing','en attente')");
    }
}
if ($S['boutiques']) {
    $c = nouru_columns($pdo, $S['boutiques']);
    $stats['total_boutiques'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['boutiques']}`");
    if ($c['status']) {
        $stats['pending_boutiques'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['boutiques']}` WHERE `{$c['status']}` IN ('pending','waiting','new')");
        $badges['pending_boutiques'] = $stats['pending_boutiques'];
    }
}
if ($S['messages']) {
    $stats['total_messages'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['messages']}`");
    $messageReadCol = column_exists($pdo, $S['messages'], 'is_read') ? 'is_read'
        : (column_exists($pdo, $S['messages'], 'vus') ? 'vus' : null);
    if ($messageReadCol) {
        $badges['unread_messages'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['messages']}` WHERE `{$messageReadCol}` = 0");
    }
}
if ($S['notifications']) {
    if (column_exists($pdo, $S['notifications'], 'is_read')) {
        $badges['unread_notifications'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['notifications']}` WHERE is_read = 0");
    }
}
if ($S['active_users']) {
    $c = nouru_columns($pdo, $S['active_users']);
    if ($c['activity']) {
        $stats['active_now'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['active_users']}` WHERE `{$c['activity']}` > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    }
}

echo json_encode(['ok'=>true,'stats'=>$stats,'badges'=>$badges,'ts'=>time()]);
