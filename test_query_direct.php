<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

echo "<h2>Test de la requête utilisateur connecté</h2>";

try {
    $cust_id = 11; // Votre cust_id
    $limit = 8;
    
    echo "cust_id: $cust_id<br>";
    echo "limit: $limit<br><br>";
    
    $sql = "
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
        JOIN tbl_product p ON p.p_id = e.product_id
        WHERE e.event_type = 'view_product'
          AND e.cust_id = ?
          AND e.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
          AND p.p_is_active = 1
        GROUP BY p.p_id
        ORDER BY last_viewed DESC
        LIMIT ?
    ";
    
    echo "SQL préparé...<br>";
    
    $stmt = $pdo->prepare($sql);
    echo "✓ Requête préparée<br>";
    
    $stmt->execute([$cust_id, $limit]);
    echo "✓ Requête exécutée<br>";
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✓ Résultats récupérés: " . count($products) . " produits<br><br>";
    
    if (count($products) > 0) {
        echo "<h3>Produits trouvés:</h3>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Prix</th><th>Photo</th><th>Dernière vue</th></tr>";
        foreach ($products as $p) {
            echo "<tr>";
            echo "<td>" . $p['p_id'] . "</td>";
            echo "<td>" . htmlspecialchars($p['p_name']) . "</td>";
            echo "<td>" . $p['p_current_price'] . "</td>";
            echo "<td>" . htmlspecialchars($p['p_featured_photo']) . "</td>";
            echo "<td>" . $p['last_viewed'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>JSON formaté:</h3>";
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
        
        echo "<pre>" . json_encode([
            'success' => true,
            'count' => count($formatted_products),
            'products' => $formatted_products
        ], JSON_PRETTY_PRINT) . "</pre>";
    } else {
        echo "<p style='color: orange;'>Aucun produit trouvé</p>";
    }
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>ERREUR:</h3>";
    echo "<strong>Message:</strong> " . $e->getMessage() . "<br>";
    echo "<strong>File:</strong> " . $e->getFile() . "<br>";
    echo "<strong>Line:</strong> " . $e->getLine() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
