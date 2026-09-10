<?php
// Gestion des erreurs pour debug
error_reporting(E_ALL);
ini_set('display_errors', 0); // Désactiver pour ne pas casser le JSON

if (session_status() === PHP_SESSION_NONE) session_start();

try {
    require_once __DIR__ . '/style/admin/inc/config.php';
} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur de configuration',
        'message' => $e->getMessage()
    ]);
    exit;
}

header('Content-Type: application/json');

try {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 8;
    $products = [];
    
    // Vérifier si l'utilisateur est connecté
    if (isset($_SESSION['customer']) && !empty($_SESSION['customer']['cust_id'])) {
        // CAS UTILISATEUR CONNECTÉ
        $cust_id = $_SESSION['customer']['cust_id'];
        
        $stmt = $pdo->prepare("
            SELECT 
                p.p_id,
                p.p_name,
                p.p_featured_photo,
                p.p_current_price,
                p.p_old_price,
                p.p_qty,
                p.p_is_featured,
                p.p_is_active,
                MAX(e.created_at) as last_viewed
            FROM tbl_analytics_events e
            JOIN tbl_product p ON p.p_id = e.p_id
            WHERE e.event_type = 'product_view'
              AND e.cust_id = :cust_id
              AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
              AND p.p_is_active = 1
            GROUP BY p.p_id
            ORDER BY last_viewed DESC
            LIMIT :limit
        ");
        
        $stmt->bindValue(':cust_id', $cust_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        // CAS VISITEUR NON CONNECTÉ
        $session_id = session_id();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $stmt = $pdo->prepare("
            SELECT 
                p.p_id,
                p.p_name,
                p.p_featured_photo,
                p.p_current_price,
                p.p_old_price,
                p.p_qty,
                p.p_is_featured,
                p.p_is_active,
                MAX(e.created_at) as last_viewed
            FROM tbl_analytics_events e
            JOIN tbl_product p ON p.p_id = e.p_id
            WHERE e.event_type = 'product_view'
              AND (
                    e.session_id = :session_id
                    OR (
                        e.session_id IS NULL
                        AND e.ip_address = :ip_address
                    )
                  )
              AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
              AND p.p_is_active = 1
            GROUP BY p.p_id
            ORDER BY last_viewed DESC
            LIMIT :limit
        ");
        
        $stmt->bindValue(':session_id', $session_id, PDO::PARAM_STR);
        $stmt->bindValue(':ip_address', $ip_address, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Formatter les données pour le frontend
    $formatted_products = [];
    foreach ($products as $product) {
        $formatted_products[] = [
            'p_id' => $product['p_id'],
            'p_name' => htmlspecialchars($product['p_name'], ENT_QUOTES, 'UTF-8'),
            'p_featured_photo' => htmlspecialchars($product['p_featured_photo'], ENT_QUOTES, 'UTF-8'),
            'p_current_price' => number_format((float)$product['p_current_price'], 2, '.', ''),
            'p_old_price' => $product['p_old_price'] ? number_format((float)$product['p_old_price'], 2, '.', '') : null,
            'p_qty' => intval($product['p_qty']),
            'p_is_featured' => intval($product['p_is_featured']),
            'last_viewed' => $product['last_viewed']
        ];
    }
    
    // Mode debug optionnel
    $debug = isset($_GET['debug']) ? true : false;
    
    $response = [
        'success' => true,
        'count' => count($formatted_products),
        'products' => $formatted_products
    ];
    
    if ($debug) {
        $response['debug'] = [
            'session_id' => session_id(),
            'cust_id' => $_SESSION['customer']['cust_id'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'is_logged' => isset($_SESSION['customer']) && !empty($_SESSION['customer']['cust_id']),
            'raw_products_count' => count($products)
        ];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur lors du chargement des produits',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => explode("\n", $e->getTraceAsString())
    ], JSON_PRETTY_PRINT);
}
