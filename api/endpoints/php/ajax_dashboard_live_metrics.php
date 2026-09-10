<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
if (!$boutique_id) { echo json_encode(['success'=>false,'error'=>'missing_boutique_id']); exit; }

// Simple file-cache to reduce load for frequent polling dashboards
$cacheDir = __DIR__ . '/cache';
@mkdir($cacheDir, 0755, true);
$cacheFile = $cacheDir . '/metrics_' . $boutique_id . '.json';
$cacheTTL = 10; // seconds
if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTTL) {
    // return cached response
    echo file_get_contents($cacheFile);
    exit;
}

try {
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    // Active users (last 5 minutes)
    $active = 0;
    try {
        $a = $pdo->prepare("SELECT COUNT(*) FROM tbl_active_users WHERE boutique_id = ? AND last_seen >= (NOW() - INTERVAL 5 MINUTE)");
        $a->execute([$boutique_id]); $active = (int)$a->fetchColumn();
    } catch (Exception $__) { }

    // Today's aggregated metrics from tbl_analytics_daily
    $metrics = [];
    $mstmt = $pdo->prepare("SELECT metric, SUM(metric_value) as total FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? GROUP BY metric");
    $mstmt->execute([$boutique_id, $today]);
    while ($r = $mstmt->fetch(PDO::FETCH_ASSOC)) {
        $metrics[$r['metric']] = (int)$r['total'];
    }
    
    // Yesterday's metrics for comparison
    $metrics_yesterday = [];
    $mstmt2 = $pdo->prepare("SELECT metric, SUM(metric_value) as total FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? GROUP BY metric");
    $mstmt2->execute([$boutique_id, $yesterday]);
    while ($r = $mstmt2->fetch(PDO::FETCH_ASSOC)) {
        $metrics_yesterday[$r['metric']] = (int)$r['total'];
    }

    // Calculate changes
    $changes = [];
    foreach ($metrics as $key => $value) {
        $old = $metrics_yesterday[$key] ?? 0;
        $changes[$key] = $old > 0 ? round((($value - $old) / $old) * 100, 1) : 0;
    }

    // Recent event counts in last 15 minutes
    $recent_minutes = 15;
    $rs = $pdo->prepare("SELECT event_type, COUNT(*) as cnt FROM tbl_analytics_events WHERE boutique_id = ? AND created_at >= (NOW() - INTERVAL ? MINUTE) GROUP BY event_type");
    $rs->execute([$boutique_id, $recent_minutes]);
    $recent_counts = [];
    while ($r = $rs->fetch(PDO::FETCH_ASSOC)) { $recent_counts[$r['event_type']] = (int)$r['cnt']; }

    // Top products (last 24h)
    $tp = $pdo->prepare("SELECT product_id, COUNT(*) AS views FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'product_view' AND created_at >= (NOW() - INTERVAL 1 DAY) GROUP BY product_id ORDER BY views DESC LIMIT 10");
    $tp->execute([$boutique_id]); $top_products = $tp->fetchAll(PDO::FETCH_ASSOC);
    
    // Conversion rate (today)
    $visits = $metrics['visits'] ?? 0;
    $purchases = $metrics['purchases'] ?? 0;
    $conversion_rate = $visits > 0 ? round(($purchases / $visits) * 100, 2) : 0;
    
    // Bounce rate estimation (sessions with only 1 page_view)
    $bounce_stmt = $pdo->prepare("SELECT COUNT(DISTINCT session_id) as single_page FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? GROUP BY session_id HAVING COUNT(*) = 1");
    $bounce_stmt->execute([$boutique_id, $today]);
    $single_page_sessions = $bounce_stmt->rowCount();
    $total_sessions = $visits > 0 ? $visits : 1;
    $bounce_rate = round(($single_page_sessions / $total_sessions) * 100, 1);
    
    // Avg session duration (rough estimate from event timestamps)
    $duration_stmt = $pdo->prepare("SELECT session_id, TIMESTAMPDIFF(SECOND, MIN(created_at), MAX(created_at)) as duration FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? GROUP BY session_id HAVING COUNT(*) > 1");
    $duration_stmt->execute([$boutique_id, $today]);
    $durations = $duration_stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    $avg_duration = count($durations) > 0 ? round(array_sum($durations) / count($durations)) : 0;
    
    // Traffic sources (from referrer)
    $sources_stmt = $pdo->prepare("SELECT CASE 
        WHEN referrer IS NULL OR referrer = '' THEN 'Direct'
        WHEN referrer LIKE '%google%' THEN 'Google'
        WHEN referrer LIKE '%facebook%' THEN 'Facebook'
        WHEN referrer LIKE '%instagram%' THEN 'Instagram'
        ELSE 'Other'
    END as source, COUNT(DISTINCT session_id) as sessions 
    FROM tbl_analytics_events 
    WHERE boutique_id = ? AND event_type = 'visit' AND DATE(created_at) = ?
    GROUP BY source");
    $sources_stmt->execute([$boutique_id, $today]);
    $traffic_sources = $sources_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Device breakdown
    $devices_stmt = $pdo->prepare("SELECT device_type, COUNT(DISTINCT session_id) as sessions FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'visit' AND DATE(created_at) = ? GROUP BY device_type");
    $devices_stmt->execute([$boutique_id, $today]);
    $devices = $devices_stmt->fetchAll(PDO::FETCH_ASSOC);

    // If devices result is empty (historic events missing device_type or no 'visit' events),
    // fallback to UA parsing over recent sessions
    $totalDeviceSessions = 0;
    foreach ($devices as $d) $totalDeviceSessions += (int)($d['sessions'] ?? 0);
    if ($totalDeviceSessions === 0) {
        // helper: detect device from user agent
        if (!function_exists('detect_device')) {
            function detect_device($ua) {
                $ua = $ua ?? '';
                $u = strtolower($ua);
                if ($u === '') return 'other';
                if (stripos($u, 'ipad') !== false) return 'tablet';
                if (stripos($u, 'android') !== false && stripos($u, 'mobile') === false) return 'tablet';
                if (stripos($u, 'mobile') !== false) return 'mobile';
                if (stripos($u, 'iphone') !== false) return 'mobile';
                if (stripos($u, 'windows phone') !== false) return 'mobile';
                if (stripos($u, 'tablet') !== false) return 'tablet';
                if (stripos($u, 'mozilla') !== false || stripos($u, 'chrome') !== false || stripos($u, 'safari') !== false || stripos($u, 'firefox') !== false || stripos($u, 'edge') !== false) return 'desktop';
                return 'other';
            }
        }

        $sessStmt = $pdo->prepare("SELECT DISTINCT session_id, device_type, user_agent FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? LIMIT 2000");
        $sessStmt->execute([$boutique_id, $today]);
        $rows = $sessStmt->fetchAll(PDO::FETCH_ASSOC);
        $device_counts = ['mobile'=>0,'tablet'=>0,'desktop'=>0,'other'=>0];
        foreach ($rows as $r) {
            $type = strtolower(trim($r['device_type'] ?? ''));
            $ua = $r['user_agent'] ?? '';
            if (!$type) $type = detect_device($ua);
            if (!isset($device_counts[$type])) $type = 'other';
            $device_counts[$type]++;
        }
        $devices = [];
        foreach ($device_counts as $k=>$v) $devices[] = ['device_type'=>$k,'sessions'=>$v];
    }
    
    // Hourly trends (last 24 hours)
    $hourly_stmt = $pdo->prepare("SELECT hour, SUM(metric_value) as total FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? AND metric = 'page_views' GROUP BY hour ORDER BY hour");
    $hourly_stmt->execute([$boutique_id, $today]);
    $hourly_data = [];
    while ($r = $hourly_stmt->fetch(PDO::FETCH_ASSOC)) {
        $hourly_data[(int)$r['hour']] = (int)$r['total'];
    }
    // Fill missing hours with 0
    $hourly_trends = [];
    for ($h = 0; $h < 24; $h++) {
        $hourly_trends[] = ['hour' => $h, 'value' => $hourly_data[$h] ?? 0];
    }

    $response = [
        'success'=>true,
        'active_users'=>$active,
        'metrics'=>$metrics,
        'changes'=>$changes,
        'recent_counts'=>$recent_counts,
        'top_products'=>$top_products,
        'conversion_rate'=>$conversion_rate,
        'bounce_rate'=>$bounce_rate,
        'avg_duration'=>$avg_duration,
        'traffic_sources'=>$traffic_sources,
        'devices'=>$devices,
        'hourly_trends'=>$hourly_trends
    ];
    $json = json_encode($response);
    echo $json;
    // write cache (best-effort)
    try { @file_put_contents($cacheFile, $json, LOCK_EX); } catch (Exception $__) {}
} catch (Exception $e) {
    error_log('ajax_dashboard_live_metrics error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error','message'=>$e->getMessage()]);
}
