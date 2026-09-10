<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

header('Content-Type: application/json');

try {
    // Informations de session
    $session_id = session_id();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $cust_id = isset($_SESSION['customer']['cust_id']) ? $_SESSION['customer']['cust_id'] : null;
    
    // 1. Vérifier la structure de la table
    $stmt = $pdo->query("DESCRIBE tbl_analytics_events");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 2. Compter tous les événements
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_analytics_events");
    $totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // 3. Compter les événements view_product
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_analytics_events WHERE event_type = 'view_product'");
    $viewEvents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // 4. Vérifier les événements pour cet utilisateur/session
    if ($cust_id) {
        // Utilisateur connecté
        $stmt = $pdo->prepare("
            SELECT event_id, product_id, event_type, created_at 
            FROM tbl_analytics_events 
            WHERE cust_id = ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$cust_id]);
        $userEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Visiteur
        $stmt = $pdo->prepare("
            SELECT event_id, product_id, event_type, session_id, ip_address, created_at 
            FROM tbl_analytics_events 
            WHERE session_id = ? OR ip_address = ?
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$session_id, $ip_address]);
        $userEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // 5. Vérifier les événements view_product récents (14 derniers jours)
    if ($cust_id) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM tbl_analytics_events 
            WHERE event_type = 'view_product'
              AND cust_id = ?
              AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        ");
        $stmt->execute([$cust_id]);
        $recentViewsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    } else {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM tbl_analytics_events 
            WHERE event_type = 'view_product'
              AND (session_id = ? OR ip_address = ?)
              AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        ");
        $stmt->execute([$session_id, $ip_address]);
        $recentViewsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    // 6. Essayer la requête complète
    if ($cust_id) {
        $stmt = $pdo->prepare("
            SELECT 
                p.p_id,
                p.p_name,
                p.p_featured_photo,
                p.p_current_price,
                p.p_old_price,
                p.p_qty,
                p.p_is_active,
                MAX(e.created_at) as last_viewed
            FROM tbl_analytics_events e
            JOIN tbl_product p ON p.p_id = e.product_id
            WHERE e.event_type = 'view_product'
              AND e.cust_id = ?
              AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
              AND p.p_is_active = 1
            GROUP BY p.p_id
            ORDER BY last_viewed DESC
            LIMIT 8
        ");
        $stmt->execute([$cust_id]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("
            SELECT 
                p.p_id,
                p.p_name,
                p.p_featured_photo,
                p.p_current_price,
                p.p_old_price,
                p.p_qty,
                p.p_is_active,
                MAX(e.created_at) as last_viewed
            FROM tbl_analytics_events e
            JOIN tbl_product p ON p.p_id = e.product_id
            WHERE e.event_type = 'view_product'
              AND (e.session_id = ? OR (e.session_id IS NULL AND e.ip_address = ?))
              AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
              AND p.p_is_active = 1
            GROUP BY p.p_id
            ORDER BY last_viewed DESC
            LIMIT 8
        ");
        $stmt->execute([$session_id, $ip_address]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode([
        'debug' => true,
        'session_info' => [
            'session_id' => $session_id,
            'ip_address' => $ip_address,
            'cust_id' => $cust_id,
            'is_logged_in' => $cust_id !== null
        ],
        'table_columns' => array_column($columns, 'Field'),
        'statistics' => [
            'total_events' => $totalEvents,
            'view_product_events' => $viewEvents,
            'recent_views_for_user' => $recentViewsCount
        ],
        'user_recent_events' => $userEvents,
        'products_found' => count($products),
        'products' => $products
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'debug' => true,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
