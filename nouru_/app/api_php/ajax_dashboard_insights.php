<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
if (!$boutique_id) { echo json_encode(['success'=>false,'error'=>'missing_boutique_id']); exit; }

try {
    $alerts = [];
    $insights = [];
    
    // Check for unusual patterns
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $last_week = date('Y-m-d', strtotime('-7 days'));
    
    // Get today's metrics
    $stmt = $pdo->prepare("SELECT metric, SUM(metric_value) as total FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? GROUP BY metric");
    $stmt->execute([$boutique_id, $today]);
    $today_metrics = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $today_metrics[$r['metric']] = (int)$r['total'];
    }
    
    // Get yesterday's metrics
    $stmt->execute([$boutique_id, $yesterday]);
    $yesterday_metrics = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $yesterday_metrics[$r['metric']] = (int)$r['total'];
    }
    
    // Get last week average
    $stmt2 = $pdo->prepare("SELECT metric, AVG(metric_value) as avg FROM tbl_analytics_daily WHERE boutique_id = ? AND day >= ? AND day < ? GROUP BY metric");
    $stmt2->execute([$boutique_id, $last_week, $today]);
    $week_avg = [];
    while ($r = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        $week_avg[$r['metric']] = (float)$r['avg'];
    }
    
    // Alert: Traffic spike
    $visits_today = $today_metrics['visits'] ?? 0;
    $visits_week_avg = $week_avg['visits'] ?? 1;
    if ($visits_today > $visits_week_avg * 1.5) {
        $alerts[] = [
            'type' => 'success',
            'icon' => '🚀',
            'title' => 'Pic de trafic détecté !',
            'message' => "Vous avez {$visits_today} visites aujourd'hui (+" . round((($visits_today - $visits_week_avg) / $visits_week_avg) * 100) . "% vs moyenne)",
            'priority' => 'high'
        ];
    }
    
    // Alert: Low conversion
    $cart_adds = $today_metrics['add_to_carts'] ?? 0;
    $purchases = $today_metrics['purchases'] ?? 0;
    if ($cart_adds > 10 && $purchases < $cart_adds * 0.1) {
        $alerts[] = [
            'type' => 'warning',
            'icon' => '⚠️',
            'title' => 'Taux de conversion faible',
            'message' => "Seulement {$purchases} achats pour {$cart_adds} ajouts au panier (" . round(($purchases / $cart_adds) * 100) . "%)",
            'priority' => 'medium'
        ];
    }
    
    // Alert: High bounce rate
    $bounce_stmt = $pdo->prepare("SELECT COUNT(DISTINCT session_id) as single FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) = ? GROUP BY session_id HAVING COUNT(*) = 1");
    $bounce_stmt->execute([$boutique_id, $today]);
    $bounces = $bounce_stmt->rowCount();
    $bounce_rate = $visits_today > 0 ? ($bounces / $visits_today) * 100 : 0;
    if ($bounce_rate > 70) {
        $alerts[] = [
            'type' => 'warning',
            'icon' => '📉',
            'title' => 'Taux de rebond élevé',
            'message' => round($bounce_rate) . "% des visiteurs quittent sans interaction",
            'priority' => 'medium'
        ];
    }
    
    // Alert: Popular product
    $top_product = $pdo->prepare("SELECT product_id, COUNT(*) as views FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'product_view' AND DATE(created_at) = ? GROUP BY product_id ORDER BY views DESC LIMIT 1");
    $top_product->execute([$boutique_id, $today]);
    $top = $top_product->fetch(PDO::FETCH_ASSOC);
    if ($top && $top['views'] > 20) {
        $alerts[] = [
            'type' => 'info',
            'icon' => '🔥',
            'title' => 'Produit tendance',
            'message' => "Le produit #{$top['product_id']} a {$top['views']} vues aujourd'hui",
            'priority' => 'low'
        ];
    }
    
    // Insights: Best traffic source
    $sources = $pdo->prepare("SELECT CASE 
        WHEN referrer LIKE '%google%' THEN 'Google'
        WHEN referrer LIKE '%facebook%' THEN 'Facebook'
        WHEN referrer LIKE '%instagram%' THEN 'Instagram'
        ELSE 'Autre'
    END as source, COUNT(*) as cnt 
    FROM tbl_analytics_events 
    WHERE boutique_id = ? AND event_type = 'visit' AND DATE(created_at) = ? AND referrer IS NOT NULL 
    GROUP BY source ORDER BY cnt DESC LIMIT 1");
    $sources->execute([$boutique_id, $today]);
    $best_source = $sources->fetch(PDO::FETCH_ASSOC);
    if ($best_source) {
        $insights[] = [
            'type' => 'source',
            'title' => 'Meilleure source',
            'value' => $best_source['source'],
            'metric' => $best_source['cnt'] . ' visites'
        ];
    }
    
    // Insights: Peak hour
    $peak_hour = $pdo->prepare("SELECT hour, SUM(metric_value) as total FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? AND metric = 'page_views' GROUP BY hour ORDER BY total DESC LIMIT 1");
    $peak_hour->execute([$boutique_id, $today]);
    $peak = $peak_hour->fetch(PDO::FETCH_ASSOC);
    if ($peak) {
        $insights[] = [
            'type' => 'time',
            'title' => 'Heure de pointe',
            'value' => $peak['hour'] . ':00',
            'metric' => $peak['total'] . ' pages vues'
        ];
    }
    
    // Insights: Most viewed page type
    $page_types = $pdo->prepare("SELECT 
        CASE 
            WHEN page LIKE 'product/%' THEN 'Produits'
            WHEN page LIKE 'boutique/%' THEN 'Boutique'
            WHEN page = 'wishlist' THEN 'Favoris'
            ELSE 'Autre'
        END as page_type,
        COUNT(*) as views 
    FROM tbl_analytics_events 
    WHERE boutique_id = ? AND DATE(created_at) = ? AND page IS NOT NULL 
    GROUP BY page_type ORDER BY views DESC LIMIT 1");
    $page_types->execute([$boutique_id, $today]);
    $page_type = $page_types->fetch(PDO::FETCH_ASSOC);
    if ($page_type) {
        $insights[] = [
            'type' => 'page',
            'title' => 'Section populaire',
            'value' => $page_type['page_type'],
            'metric' => $page_type['views'] . ' vues'
        ];
    }
    
    // Goals (predefined)
    $goals = [
        [
            'id' => 'daily_visits',
            'name' => 'Visites quotidiennes',
            'target' => 100,
            'current' => $visits_today,
            'unit' => 'visites'
        ],
        [
            'id' => 'daily_sales',
            'name' => 'Ventes quotidiennes',
            'target' => 10,
            'current' => $purchases,
            'unit' => 'achats'
        ],
        [
            'id' => 'cart_conversion',
            'name' => 'Taux panier → achat',
            'target' => 30,
            'current' => $cart_adds > 0 ? round(($purchases / $cart_adds) * 100) : 0,
            'unit' => '%'
        ],
        [
            'id' => 'product_views',
            'name' => 'Produits consultés',
            'target' => 200,
            'current' => $today_metrics['product_views'] ?? 0,
            'unit' => 'vues'
        ]
    ];
    
    echo json_encode([
        'success' => true,
        'alerts' => $alerts,
        'insights' => $insights,
        'goals' => $goals
    ]);
    
} catch (Exception $e) {
    error_log('ajax_dashboard_insights error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'server_error','message'=>$e->getMessage()]);
}
