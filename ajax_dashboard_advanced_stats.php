<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

// Accept multiple parameter names for boutique id for compatibility with different callers
$boutique_id = 0;
if (isset($_GET['boutique_id'])) $boutique_id = (int)$_GET['boutique_id'];
elseif (isset($_GET['id'])) $boutique_id = (int)$_GET['id'];
elseif (isset($_GET['boutique'])) $boutique_id = (int)$_GET['boutique'];
if (!$boutique_id) { echo json_encode(['success'=>false,'error'=>'missing_boutique_id']); exit; }

try {
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $last_7_days = date('Y-m-d', strtotime('-7 days'));
    $last_30_days = date('Y-m-d', strtotime('-30 days'));
    // Use a rolling 24-hour window for "Top Produits (24h)" to avoid day-boundary/timezone issues
    $since_24h = date('Y-m-d H:i:s', strtotime('-24 hours'));
    $since_7d = date('Y-m-d H:i:s', strtotime('-7 days'));

    // Temporary verbose debug: log incoming GET params and counts for product_view in 24h & 7d
    try {
        $dbg_get = json_encode($_GET);
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'product_view' AND created_at >= ?");
        $cntStmt->execute([$boutique_id, $since_24h]); $cnt24 = (int)$cntStmt->fetchColumn();
        $cntStmt->execute([$boutique_id, $since_7d]); $cnt7 = (int)$cntStmt->fetchColumn();
        $dbg_line = sprintf("%s AJAX_ADVANCED_CALL boutique_id=%d GET=%s cnt24=%d cnt7=%d\n", date('c'), $boutique_id, $dbg_get, $cnt24, $cnt7);
        @file_put_contents(__DIR__ . '/analytics_debug.log', $dbg_line, FILE_APPEND | LOCK_EX);
    } catch (Exception $__) { }
    
    // ============ TOP PRODUCTS WITH DETAILS ============
    $top_products = [];
    // Query top products in last 24 hours by joining events->products (using tbl_product.p_id)
    $tp_sql = "SELECT p.p_id AS id, p.p_name AS nom_produit, p.p_featured_photo AS photo, p.p_current_price AS prix, COALESCE(p.p_old_price, p.p_current_price) AS prix_promo, p.nom_boutique AS nom_boutique, COUNT(ae.event_id) AS views
        FROM tbl_analytics_events ae
        JOIN tbl_product p ON ae.product_id = p.p_id
        WHERE ae.boutique_id = :boutique_id
          AND ae.event_type = 'product_view'
          AND ae.created_at >= :since_24h
        GROUP BY p.p_id
        ORDER BY views DESC
        LIMIT 10";

    $tp_stmt = $pdo->prepare($tp_sql);
    $tp_stmt->execute([':boutique_id' => $boutique_id, ':since_24h' => $since_24h]);
    $top_products = $tp_stmt->fetchAll(PDO::FETCH_ASSOC);

    // If no results, aggregate by product_id from events (24h window)
    if (empty($top_products)) {
        $agg = $pdo->prepare("SELECT product_id, COUNT(*) AS views FROM tbl_analytics_events WHERE boutique_id = ? AND product_id IS NOT NULL AND created_at >= ? GROUP BY product_id ORDER BY views DESC LIMIT 10");
        $agg->execute([$boutique_id, $since_24h]);
        $aggRows = $agg->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($aggRows)) {
            $pids = array_map(function($r){ return $r['product_id']; }, $aggRows);
            $placeholders = implode(',', array_fill(0, count($pids), '?'));
            $prodStmt = $pdo->prepare("SELECT p_id AS id, p_name AS nom_produit, p_featured_photo AS photo, p_current_price AS prix, COALESCE(p_old_price, p_current_price) AS prix_promo FROM tbl_product WHERE p_id IN ($placeholders)");
            $prodStmt->execute($pids);
            $prods = [];
            while ($row = $prodStmt->fetch(PDO::FETCH_ASSOC)) { $prods[$row['id']] = $row; }

            foreach ($aggRows as $ar) {
                $pid = $ar['product_id'];
                $prod = $prods[$pid] ?? null;
                $top_products[] = [
                    'id' => $prod['id'] ?? $pid,
                    'nom_produit' => $prod['nom_produit'] ?? ('Produit #' . $pid),
                    'photo' => $prod['photo'] ?? null,
                    'prix' => $prod['prix'] ?? 0,
                    'prix_promo' => $prod['prix_promo'] ?? 0,
                    'views' => (int)$ar['views'],
                    'cart_adds' => 0,
                    'compare_adds' => 0,
                    'purchases' => 0
                ];
            }

            // populate cart_adds, purchases, compare_adds per product via one query
            $countsSql = "SELECT product_id, event_type, COUNT(*) AS cnt FROM tbl_analytics_events WHERE boutique_id = ? AND created_at >= ? AND product_id IN ($placeholders) GROUP BY product_id, event_type";
            $countsStmt = $pdo->prepare($countsSql);
            $params = array_merge([$boutique_id, $since_24h], $pids);
            $countsStmt->execute($params);
            $counts = [];
            while ($r = $countsStmt->fetch(PDO::FETCH_ASSOC)) {
                $counts[$r['product_id']][$r['event_type']] = (int)$r['cnt'];
            }
            foreach ($top_products as &$tp) {
                $pid = $tp['id'];
                $tp['cart_adds'] = $counts[$pid]['add_to_cart'] ?? 0;
                $tp['compare_adds'] = $counts[$pid]['compare_add'] ?? 0;
                $tp['purchases'] = $counts[$pid]['purchase'] ?? 0;
            }
            unset($tp);

            // debug log
            try {
                $foundIds = array_map(function($x){ return $x['id']; }, $top_products);
                $dbg_line = sprintf("%s TOP_FALLBACK_PRODUCTS boutique=%d ids=%s\n", date('c'), $boutique_id, implode(',', $foundIds));
                @file_put_contents(__DIR__ . '/analytics_debug.log', $dbg_line, FILE_APPEND | LOCK_EX);
            } catch (Exception $__) { }
        }
    }

    // If still empty after 24h fallback, try extended window (7 days)
    if (empty($top_products)) {
        $since_7d = date('Y-m-d H:i:s', strtotime('-7 days'));
        $agg7 = $pdo->prepare("SELECT product_id, COUNT(*) AS views FROM tbl_analytics_events WHERE boutique_id = ? AND product_id IS NOT NULL AND created_at >= ? GROUP BY product_id ORDER BY views DESC LIMIT 10");
        $agg7->execute([$boutique_id, $since_7d]);
        $aggRows7 = $agg7->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($aggRows7)) {
            $pids = array_map(function($r){ return $r['product_id']; }, $aggRows7);
            $placeholders = implode(',', array_fill(0, count($pids), '?'));
            $prodStmt = $pdo->prepare("SELECT p_id AS id, p_name AS nom_produit, p_featured_photo AS photo, p_current_price AS prix, COALESCE(p_old_price, p_current_price) AS prix_promo FROM tbl_product WHERE p_id IN ($placeholders)");
            $prodStmt->execute($pids);
            $prods = [];
            while ($row = $prodStmt->fetch(PDO::FETCH_ASSOC)) { $prods[$row['id']] = $row; }

            foreach ($aggRows7 as $ar) {
                $pid = $ar['product_id'];
                $prod = $prods[$pid] ?? null;
                $top_products[] = [
                    'id' => $prod['id'] ?? $pid,
                    'nom_produit' => $prod['nom_produit'] ?? ('Produit #' . $pid),
                    'photo' => $prod['photo'] ?? null,
                    'prix' => $prod['prix'] ?? 0,
                    'prix_promo' => $prod['prix_promo'] ?? 0,
                    'views' => (int)$ar['views'],
                    'cart_adds' => 0,
                    'compare_adds' => 0,
                    'purchases' => 0
                ];
            }

            $countsSql = "SELECT product_id, event_type, COUNT(*) AS cnt FROM tbl_analytics_events WHERE boutique_id = ? AND created_at >= ? AND product_id IN ($placeholders) GROUP BY product_id, event_type";
            $countsStmt = $pdo->prepare($countsSql);
            $params = array_merge([$boutique_id, $since_7d], $pids);
            $countsStmt->execute($params);
            $counts = [];
            while ($r = $countsStmt->fetch(PDO::FETCH_ASSOC)) {
                $counts[$r['product_id']][$r['event_type']] = (int)$r['cnt'];
            }
            foreach ($top_products as &$tp) {
                $pid = $tp['id'];
                $tp['cart_adds'] = $counts[$pid]['add_to_cart'] ?? 0;
                $tp['compare_adds'] = $counts[$pid]['compare_add'] ?? 0;
                $tp['purchases'] = $counts[$pid]['purchase'] ?? 0;
            }
            unset($tp);

            try {
                $dbg_line2 = sprintf("%s EXTENDED_TOP_FALLBACK boutique=%d ids=%s\n", date('c'), $boutique_id, implode(',', array_map(function($x){return $x['id'];}, $top_products)));
                @file_put_contents(__DIR__ . '/analytics_debug.log', $dbg_line2, FILE_APPEND | LOCK_EX);
            } catch (Exception $__) { }
        }
    }

    // Helper: detect device from user agent string
    if (!function_exists('detect_device')) {
        function detect_device($ua) {
            $ua = $ua ?? '';
            $ua = trim($ua);
            if ($ua === '') return 'other';
            $u = strtolower($ua);
            // iPad -> tablet
            if (stripos($u, 'ipad') !== false) return 'tablet';
            // Android tablets usually do NOT contain 'Mobile'
            if (stripos($u, 'android') !== false && stripos($u, 'mobile') === false) return 'tablet';
            // Mobile devices
            if (stripos($u, 'mobile') !== false) return 'mobile';
            if (stripos($u, 'iphone') !== false) return 'mobile';
            if (stripos($u, 'windows phone') !== false) return 'mobile';
            // Fallback: if contains 'tablet' keyword
            if (stripos($u, 'tablet') !== false) return 'tablet';
            // If common desktop browsers present, consider desktop
            if (stripos($u, 'mozilla') !== false || stripos($u, 'chrome') !== false || stripos($u, 'safari') !== false || stripos($u, 'firefox') !== false || stripos($u, 'edge') !== false) {
                // but avoid misclassifying old mobile UA strings
                if (stripos($u, 'mobile') !== false) return 'mobile';
                return 'desktop';
            }
            return 'other';
        }
    }
    
    // ============ GEOGRAPHIC DISTRIBUTION (FROM IP) ============
    $geo_data = [];
    // Use any event as source for geo distribution (visit events may be missing)
    $geo_stmt = $pdo->prepare(
        "SELECT 
            COALESCE(country, '') as country,
            COUNT(DISTINCT session_id) as sessions
        FROM tbl_analytics_events 
        WHERE boutique_id = ? 
        AND DATE(created_at) = ?
        GROUP BY country
        ORDER BY sessions DESC
        LIMIT 15"
    );
    $geo_stmt->execute([$boutique_id, $today]);
    $geo_data = $geo_stmt->fetchAll(PDO::FETCH_ASSOC);

    // If country column doesn't exist or all values are empty, try to get from IP
    $hasCountry = false;
    foreach ($geo_data as $g) { if (trim($g['country']) !== '' && trim($g['country']) !== 'Unknown') { $hasCountry = true; break; } }
    if (empty($geo_data) || !$hasCountry) {
        require_once __DIR__ . '/ip_geo_lookup.php';
        $ip_stmt = $pdo->prepare("
            SELECT DISTINCT ip_address, session_id
            FROM tbl_analytics_events 
            WHERE boutique_id = ? 
            AND DATE(created_at) = ?
            AND ip_address IS NOT NULL
            LIMIT 200
        ");
        $ip_stmt->execute([$boutique_id, $today]);
        $ips = $ip_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $country_counts = [];
        foreach ($ips as $row) {
            $geo = geo_lookup($row['ip_address']);
            $country = $geo['country'] ?? 'Unknown';
            $country_counts[$country] = ($country_counts[$country] ?? 0) + 1;
        }
        
        arsort($country_counts);
        $geo_data = [];
        foreach (array_slice($country_counts, 0, 15, true) as $country => $sessions) {
            $geo_data[] = ['country' => $country, 'sessions' => $sessions];
        }
    }
    
    // ============ PERFORMANCE METRICS ============
    // Avg page load time per page (if tracked)
    $perf_stmt = $pdo->prepare("
        SELECT 
            page,
            COUNT(*) as loads,
            AVG(CASE WHEN event_value REGEXP '^[0-9.]+$' THEN CAST(event_value AS DECIMAL(10,2)) ELSE NULL END) as avg_load_time
        FROM tbl_analytics_events
        WHERE boutique_id = ?
        AND event_type = 'page_view'
        AND DATE(created_at) = ?
        GROUP BY page
        ORDER BY loads DESC
        LIMIT 10
    ");
    $perf_stmt->execute([$boutique_id, $today]);
    $page_performance = $perf_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ============ CUSTOMER BEHAVIOR ============
    // Average pages per session
    $pages_per_session = $pdo->prepare("
        SELECT AVG(page_count) as avg_pages
        FROM (
            SELECT session_id, COUNT(*) as page_count
            FROM tbl_analytics_events
            WHERE boutique_id = ?
            AND event_type = 'page_view'
            AND DATE(created_at) = ?
            GROUP BY session_id
        ) as session_pages
    ");
    $pages_per_session->execute([$boutique_id, $today]);
    $avg_pages = round($pages_per_session->fetchColumn() ?: 0, 1);
    
    // New vs Returning visitors (based on session existence before today)
    $new_visitors = $pdo->prepare("
        SELECT COUNT(DISTINCT e1.session_id) as new_count
        FROM tbl_analytics_events e1
        WHERE e1.boutique_id = ?
        AND e1.event_type = 'visit'
        AND DATE(e1.created_at) = ?
        AND NOT EXISTS (
            SELECT 1 FROM tbl_analytics_events e2
            WHERE e2.session_id = e1.session_id
            AND DATE(e2.created_at) < ?
        )
    ");
    $new_visitors->execute([$boutique_id, $today, $today]);
    $new_count = (int)$new_visitors->fetchColumn();
    
    $total_visitors = $pdo->prepare("SELECT COUNT(DISTINCT session_id) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'visit' AND DATE(created_at) = ?");
    $total_visitors->execute([$boutique_id, $today]);
    $total_count = (int)$total_visitors->fetchColumn();
    $returning_count = $total_count - $new_count;

    // Active users (from tbl_active_users)
    $active_users = 0;
    try {
        $au = $pdo->prepare("SELECT COUNT(*) FROM tbl_active_users WHERE boutique_id = ? AND last_seen >= (NOW() - INTERVAL 5 MINUTE)");
        $au->execute([$boutique_id]);
        $active_users = (int)$au->fetchColumn();
    } catch (Exception $__) { }

    // Logged-in vs guest visitors (cust_id present)
    $logged_stmt = $pdo->prepare("SELECT COUNT(DISTINCT session_id) FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? AND cust_id IS NOT NULL");
    $logged_stmt->execute([$boutique_id, $today]);
    $logged_count = (int)$logged_stmt->fetchColumn();
    $guest_count = max(0, $total_count - $logged_count);
    
    // ============ REVENUE METRICS (if available) ============
    $revenue_stmt = $pdo->prepare("
        SELECT 
            SUM(CAST(event_value AS DECIMAL(10,2))) as total_revenue,
            COUNT(*) as order_count,
            AVG(CAST(event_value AS DECIMAL(10,2))) as avg_order_value
        FROM tbl_analytics_events
        WHERE boutique_id = ?
        AND event_type = 'purchase'
        AND DATE(created_at) = ?
        AND event_value IS NOT NULL
        AND event_value REGEXP '^[0-9.]+$'
    ");
    $revenue_stmt->execute([$boutique_id, $today]);
    $revenue_data = $revenue_stmt->fetch(PDO::FETCH_ASSOC);
    
    // ============ HOURLY ACTIVITY (detailed) ============
    $hourly_detailed = [];
    for ($h = 0; $h < 24; $h++) {
        $hourly_detailed[$h] = [
            'hour' => $h,
            'visits' => 0,
            'page_views' => 0,
            'product_views' => 0,
            'cart_adds' => 0,
            'purchases' => 0
        ];
    }
    
    $hourly_stmt = $pdo->prepare("
        SELECT 
            HOUR(created_at) as hour,
            event_type,
            COUNT(*) as count
        FROM tbl_analytics_events
        WHERE boutique_id = ?
        AND DATE(created_at) = ?
        GROUP BY HOUR(created_at), event_type
    ");
    $hourly_stmt->execute([$boutique_id, $today]);
    while ($row = $hourly_stmt->fetch(PDO::FETCH_ASSOC)) {
        $h = (int)$row['hour'];
        $type = $row['event_type'];
        $count = (int)$row['count'];
        if (isset($hourly_detailed[$h][$type . 's'])) {
            $hourly_detailed[$h][$type . 's'] = $count;
        }
    }
    $hourly_detailed = array_values($hourly_detailed);
    
    // ============ SEARCH KEYWORDS ============
    $search_keywords = $pdo->prepare("
        SELECT 
            event_value as keyword,
            COUNT(*) as searches
        FROM tbl_analytics_events
        WHERE boutique_id = ?
        AND event_type = 'search'
        AND DATE(created_at) >= ?
        AND event_value IS NOT NULL
        AND event_value != ''
        GROUP BY event_value
        ORDER BY searches DESC
        LIMIT 10
    ");
    $search_keywords->execute([$boutique_id, $last_7_days]);
    $top_keywords = $search_keywords->fetchAll(PDO::FETCH_ASSOC);
    
    // ============ DEVICE STATS ============
    // Device stats: if device_type field isn't populated, fallback to user_agent parsing
    // Compute session durations per session (min/max timestamps) to estimate avg durations
    $sessStmt = $pdo->prepare("SELECT session_id, MIN(created_at) as start_at, MAX(created_at) as end_at FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? GROUP BY session_id");
    $sessStmt->execute([$boutique_id, $today]);
    $sessionDur = [];
    while ($s = $sessStmt->fetch(PDO::FETCH_ASSOC)) {
        $sid = $s['session_id'];
        $start = strtotime($s['start_at']);
        $end = strtotime($s['end_at']);
        $dur = max(0, $end - $start);
        $sessionDur[$sid] = $dur;
    }

    $ua_stmt = $pdo->prepare("SELECT DISTINCT session_id, device_type, user_agent FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? LIMIT 2000");
    $ua_stmt->execute([$boutique_id, $today]);
    $rows = $ua_stmt->fetchAll(PDO::FETCH_ASSOC);
    $device_counts = ['mobile'=>0,'tablet'=>0,'desktop'=>0,'other'=>0];
    $device_durations = ['mobile'=>[], 'tablet'=>[], 'desktop'=>[], 'other'=>[]];
    foreach ($rows as $r) {
        $sid = $r['session_id'];
        $type = strtolower(trim($r['device_type'] ?? ''));
        $ua = $r['user_agent'] ?? '';
        if (!$type) {
            $type = detect_device($ua);
        }
        if (!isset($device_counts[$type])) $type = 'other';
        $device_counts[$type]++;
        $dur = $sessionDur[$sid] ?? 0;
        $device_durations[$type][] = $dur;
    }
    $device_stats = [];
    foreach ($device_counts as $k=>$v) {
        $avg = 0;
        if (!empty($device_durations[$k])) $avg = round(array_sum($device_durations[$k]) / count($device_durations[$k]));
        $device_stats[] = ['device_type'=>$k, 'sessions'=>$v, 'avg_duration'=>$avg];
    }
    
    // ============ WEEKLY COMPARISON ============
    $weekly_metrics = [];
    $weekly_stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as day,
            event_type,
            COUNT(*) as count
        FROM tbl_analytics_events
        WHERE boutique_id = ?
        AND DATE(created_at) >= ?
        GROUP BY DATE(created_at), event_type
    ");
    $weekly_stmt->execute([$boutique_id, $last_7_days]);
    while ($row = $weekly_stmt->fetch(PDO::FETCH_ASSOC)) {
        $day = $row['day'];
        if (!isset($weekly_metrics[$day])) {
            $weekly_metrics[$day] = ['date' => $day, 'visits' => 0, 'page_views' => 0, 'product_views' => 0, 'cart_adds' => 0, 'purchases' => 0];
        }
        $weekly_metrics[$day][$row['event_type'] . 's'] = (int)$row['count'];
    }
    $weekly_metrics = array_values($weekly_metrics);
    
    $response = [
        'success' => true,
        'top_products' => $top_products,
        'geographic_distribution' => $geo_data,
        'page_performance' => $page_performance,
        'customer_behavior' => [
            'avg_pages_per_session' => $avg_pages,
            'new_visitors' => $new_count,
            'returning_visitors' => $returning_count,
            'active_users' => $active_users,
            'logged_in' => $logged_count,
            'guests' => $guest_count,
            'total_visitors' => $total_count
        ],
        'revenue' => [
            'total' => round((float)($revenue_data['total_revenue'] ?? 0), 2),
            'orders' => (int)($revenue_data['order_count'] ?? 0),
            'average_order_value' => round((float)($revenue_data['avg_order_value'] ?? 0), 2)
        ],
        'hourly_detailed' => $hourly_detailed,
        'top_search_keywords' => $top_keywords,
        'device_stats' => $device_stats,
        'weekly_comparison' => $weekly_metrics,
        'debug' => [
            'top_products_count' => count($top_products),
            'geo_count' => count($geo_data),
            'sample_user_agents' => min(5, count($rows ?? []))
        ]
    ];

    // write minimal debug info to file for server-side diagnostics
    try {
        $dbg = sprintf("%s ajax_dashboard_advanced_stats boutique_id=%d top=%d geo=%d ua_sample=%d\n", date('c'), $boutique_id, count($top_products), count($geo_data), min(5, count($rows ?? [])));
        @file_put_contents(__DIR__ . '/analytics_debug.log', $dbg, FILE_APPEND | LOCK_EX);
    } catch (Exception $__) { }

    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('ajax_dashboard_advanced_stats error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error','message'=>$e->getMessage()]);
}
