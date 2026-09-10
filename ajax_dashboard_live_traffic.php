<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
if (!$boutique_id) { echo json_encode(['success'=>false,'error'=>'missing_boutique_id']); exit; }

try {
    $today = date('Y-m-d');
    
    // Top referrers (last 7 days)
    $ref_stmt = $pdo->prepare("SELECT referrer, COUNT(*) as visits FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'visit' AND referrer IS NOT NULL AND referrer != '' AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY referrer ORDER BY visits DESC LIMIT 10");
    $ref_stmt->execute([$boutique_id]);
    $top_referrers = $ref_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Geographic distribution (countries)
    $geo_stmt = $pdo->prepare("SELECT country, COUNT(DISTINCT session_id) as sessions FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'visit' AND country IS NOT NULL AND DATE(created_at) = ? GROUP BY country ORDER BY sessions DESC LIMIT 15");
    $geo_stmt->execute([$boutique_id, $today]);
    $countries = $geo_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Browser/OS stats (parsed from user_agent)
    $ua_stmt = $pdo->prepare("SELECT user_agent FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'visit' AND DATE(created_at) = ? AND user_agent IS NOT NULL LIMIT 500");
    $ua_stmt->execute([$boutique_id, $today]);
    $user_agents = $ua_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $browsers = ['Chrome'=>0, 'Firefox'=>0, 'Safari'=>0, 'Edge'=>0, 'Other'=>0];
    $os = ['Windows'=>0, 'Mac'=>0, 'Linux'=>0, 'Android'=>0, 'iOS'=>0, 'Other'=>0];
    
    foreach ($user_agents as $ua) {
        // Simple browser detection
        if (stripos($ua, 'Chrome') !== false && stripos($ua, 'Edg') === false) $browsers['Chrome']++;
        elseif (stripos($ua, 'Firefox') !== false) $browsers['Firefox']++;
        elseif (stripos($ua, 'Safari') !== false && stripos($ua, 'Chrome') === false) $browsers['Safari']++;
        elseif (stripos($ua, 'Edg') !== false) $browsers['Edge']++;
        else $browsers['Other']++;
        
        // Simple OS detection
        if (stripos($ua, 'Windows') !== false) $os['Windows']++;
        elseif (stripos($ua, 'Mac') !== false) $os['Mac']++;
        elseif (stripos($ua, 'Linux') !== false) $os['Linux']++;
        elseif (stripos($ua, 'Android') !== false) $os['Android']++;
        elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) $os['iOS']++;
        else $os['Other']++;
    }
    
    // Pages performance (top viewed pages)
    $pages_stmt = $pdo->prepare("SELECT page, COUNT(*) as views FROM tbl_analytics_events WHERE boutique_id = ? AND page IS NOT NULL AND DATE(created_at) = ? GROUP BY page ORDER BY views DESC LIMIT 15");
    $pages_stmt->execute([$boutique_id, $today]);
    $top_pages = $pages_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Exit pages (last page before session end)
    $exit_stmt = $pdo->prepare("
        SELECT e1.page, COUNT(*) as exits 
        FROM tbl_analytics_events e1
        LEFT JOIN tbl_analytics_events e2 ON e1.session_id = e2.session_id AND e2.created_at > e1.created_at
        WHERE e1.boutique_id = ? AND DATE(e1.created_at) = ? AND e2.id IS NULL AND e1.page IS NOT NULL
        GROUP BY e1.page
        ORDER BY exits DESC
        LIMIT 10
    ");
    $exit_stmt->execute([$boutique_id, $today]);
    $exit_pages = $exit_stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'=>true,
        'top_referrers'=>$top_referrers,
        'countries'=>$countries,
        'browsers'=>$browsers,
        'os'=>$os,
        'top_pages'=>$top_pages,
        'exit_pages'=>$exit_pages
    ]);
} catch (Exception $e) {
    error_log('ajax_dashboard_live_traffic error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error','message'=>$e->getMessage()]);
}
