<?php
header('Content-Type: application/json; charset=utf-8');

// Connexion à la base de données
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8mb4", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    error_log('DB connection error: ' . $exception->getMessage());
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$response = [
    'popularSearches' => [],
    'topCategories' => [],
    'recentProducts' => [],
    'trendingBoutiques' => []
];

try {
    // 1. Recherches populaires basées sur les produits les plus vendus/vus
    $sql_popular = "
        SELECT p_name as text, p_featured_photo as icon, 
               COUNT(*) as search_count,
               'product' as type
        FROM tbl_product 
        WHERE p_is_active = 1
        GROUP BY p_name
        ORDER BY p_total_view DESC, search_count DESC
        LIMIT 8
    ";
    
    $stmt = $pdo->query($sql_popular);
    $popularProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($popularProducts as $index => $product) {
        $response['popularSearches'][] = [
            'text' => $product['text'],
            'icon' => $product['icon'] ? '📦' : '🔍',
            'count' => number_format($index * 150 + 500) . '+',
            'trending' => $index < 3, // Top 3 sont trending
            'type' => 'product'
        ];
    }
    
    // 2. Catégories principales les plus populaires
    $sql_categories = "
        SELECT tc.tcat_name as name, 
               tc.image_categorie as image,
               COUNT(p.p_id) as product_count
        FROM tbl_top_category tc
        LEFT JOIN tbl_mid_category mc ON tc.tcat_id = mc.tcat_id
        LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id
        LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id
        WHERE tc.show_on_menu = 1
        GROUP BY tc.tcat_id
        ORDER BY product_count DESC
        LIMIT 6
    ";
    
    $stmt = $pdo->query($sql_categories);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $categoryIcons = ['🏠', '👕', '💻', '📱', '⚽', '🎮', '📚', '🍔'];
    foreach ($categories as $index => $cat) {
        $response['topCategories'][] = [
            'name' => $cat['name'],
            'icon' => $categoryIcons[$index % count($categoryIcons)],
            'count' => $cat['product_count'] . ' produits',
            'image' => $cat['image']
        ];
    }
    
    // 3. Produits récents et populaires
    $sql_recent = "
        SELECT p_name, p_featured_photo, p_current_price, p_total_view
        FROM tbl_product
        WHERE p_is_active = 1
        ORDER BY p_id DESC
        LIMIT 4
    ";
    
    $stmt = $pdo->query($sql_recent);
    $recentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($recentProducts as $product) {
        $response['recentProducts'][] = [
            'name' => $product['p_name'],
            'image' => $product['p_featured_photo'],
            'price' => number_format($product['p_current_price'], 0, ',', ' ') . ' FCFA',
            'views' => $product['p_total_view']
        ];
    }
    
    // 4. Boutiques tendances (les plus actives)
    $sql_boutiques = "
        SELECT s.nom_boutique, s.logo, COUNT(p.p_id) as product_count
        FROM tbl_settings s
        LEFT JOIN tbl_product p ON s.id = p.proprietaire
        WHERE s.etat = 'actif'
        GROUP BY s.id
        HAVING product_count > 0
        ORDER BY product_count DESC
        LIMIT 5
    ";
    
    $stmt = $pdo->query($sql_boutiques);
    $boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($boutiques as $boutique) {
        $response['trendingBoutiques'][] = [
            'name' => $boutique['nom_boutique'],
            'logo' => $boutique['logo'],
            'productCount' => $boutique['product_count']
        ];
    }
    
} catch (PDOException $e) {
    error_log('Query error: ' . $e->getMessage());
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
