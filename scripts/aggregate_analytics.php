<?php
// scripts/aggregate_analytics.php
// Aggregates raw events from tbl_analytics_events into tbl_analytics_daily
// Usage (CLI): php aggregate_analytics.php [YYYY-MM-DD]
// If no date provided, aggregates yesterday's events.

if (php_sapi_name() === 'cli') {
    $dayArg = $argv[1] ?? null;
} else {
    $dayArg = $_GET['day'] ?? null;
}

require_once __DIR__ . '/../style/admin/inc/config.php';

if ($dayArg) {
    $day = date('Y-m-d', strtotime($dayArg));
} else {
    // default: yesterday
    $day = date('Y-m-d', strtotime('yesterday'));
}

$start = $day . ' 00:00:00';
$end = date('Y-m-d H:i:s', strtotime($day . ' +1 day'));

echo "Aggregating analytics for: $day\n";

// Pull events for the day
$sql = "SELECT boutique_id, event_type, event_value, session_id, cust_id FROM tbl_analytics_events WHERE created_at >= ? AND created_at < ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$start, $end]);

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$buckets = [];
foreach ($rows as $r) {
    $b = (int)($r['boutique_id'] ?? 0);
    if ($b === 0) continue; // skip unknown boutiques to keep metrics useful
    if (!isset($buckets[$b])) {
        $buckets[$b] = [
            'orders_count' => 0,
            'sales_total' => 0.0,
            'coupon_redemptions' => 0,
            'product_views' => 0,
            'add_to_cart' => 0,
            'remove_from_cart' => 0,
            'recommendation_clicks' => 0,
            'searches' => 0,
            'unique_sessions' => [],
            'unique_customers' => []
        ];
    }
    $etype = $r['event_type'];
    $ev = null;
    if (!empty($r['event_value'])) {
        $ev = json_decode($r['event_value'], true);
        if (json_last_error() !== JSON_ERROR_NONE) $ev = null;
    }

    switch ($etype) {
        case 'purchase':
            $buckets[$b]['orders_count'] += 1;
            if (is_array($ev) && isset($ev['order_total'])) {
                $buckets[$b]['sales_total'] += floatval($ev['order_total']);
            }
            break;
        case 'coupon_apply':
            $buckets[$b]['coupon_redemptions'] += 1;
            break;
        case 'product_view':
            $buckets[$b]['product_views'] += 1;
            break;
        case 'add_to_cart':
            $buckets[$b]['add_to_cart'] += 1;
            break;
        case 'remove_from_cart':
            $buckets[$b]['remove_from_cart'] += 1;
            break;
        case 'recommendation_click':
            $buckets[$b]['recommendation_clicks'] += 1;
            break;
        case 'search':
            $buckets[$b]['searches'] += 1;
            break;
    }

    if (!empty($r['session_id'])) $buckets[$b]['unique_sessions'][$r['session_id']] = true;
    if (!empty($r['cust_id'])) $buckets[$b]['unique_customers'][(int)$r['cust_id']] = true;
}

// Now upsert into tbl_analytics_daily
$upsert = $pdo->prepare("INSERT INTO tbl_analytics_daily (boutique_id, day, metric, metric_value) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE metric_value = VALUES(metric_value)");

foreach ($buckets as $boutique_id => $data) {
    $metrics = [
        'orders_count' => (double)$data['orders_count'],
        'sales_total' => (double)$data['sales_total'],
        'coupon_redemptions' => (double)$data['coupon_redemptions'],
        'product_views' => (double)$data['product_views'],
        'add_to_cart' => (double)$data['add_to_cart'],
        'remove_from_cart' => (double)$data['remove_from_cart'],
        'recommendation_clicks' => (double)$data['recommendation_clicks'],
        'searches' => (double)$data['searches'],
        'unique_sessions' => (double)count($data['unique_sessions']),
        'unique_customers' => (double)count($data['unique_customers'])
    ];

    foreach ($metrics as $metric => $value) {
        $upsert->execute([$boutique_id, $day, $metric, $value]);
    }
    echo "Boutique $boutique_id: inserted/updated metrics for $day\n";
}

echo "Aggregation complete. Processed " . count($buckets) . " boutiques.\n";

return 0;
