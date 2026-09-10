<?php
/**
 * AUTOCOMPLETION SIMPLIFIEE - VERSION DE SECOURS
 * Fonctionne uniquement avec tbl_product (minimal)
 */
require_once('admin/inc/config.php');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// Log pour debug
error_log("=== AUTOCOMPLETE REQUEST ===");

$term = isset($_GET['term']) ? trim($_GET['term']) : '';
error_log("Term: " . $term);

if (strlen($term) < 1) {
    echo json_encode([]);
    exit;
}

$results = [];
$term_escaped = '%' . $term . '%';
$term_start = $term . '%';

try {
    // 1. RECHERCHE DANS LES PRODUITS
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.p_id as id,
                p.p_name as label,
                p.p_current_price as price,
                p.p_featured_photo as image,
                p.nom_boutique as boutique
            FROM tbl_product p
            WHERE (
                p.p_name LIKE ? 
                OR p.p_name LIKE ?
                OR p.p_description LIKE ?
                OR p.nom_boutique LIKE ?
            )
            AND p.p_is_active = 1
            ORDER BY 
                CASE 
                    WHEN p.p_name LIKE ? THEN 1
                    WHEN p.p_name LIKE ? THEN 2
                    ELSE 3
                END,
                p.p_is_featured DESC,
                p.p_qty DESC
            LIMIT 8
        ");
        
        $stmt->execute([
            $term_start, 
            $term_escaped, 
            $term_escaped,
            $term_escaped,
            $term_start,
            $term_escaped
        ]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $price_formatted = number_format($row['price'], 0, ',', ' ') . ' FCFA';
            $img = $row['image'] ? "boutique/admin_fin/assets/uploads/{$row['image']}" : '';
            
            $results[] = [
                'id' => $row['id'],
                'label' => $row['label'],
                'value' => $row['label'],
                'type' => 'product',
                'price' => $price_formatted,
                'image' => $img,
                'boutique' => $row['boutique'] ?: 'N/A',
                'icon' => '🛍️',
                'priority' => 800,
                'url' => 'product.php?id=' . $row['id']
            ];
        }
        
        error_log("Found " . count($results) . " products");
    } catch (PDOException $e) {
        error_log("Products query error: " . $e->getMessage());
    }
    
    // 2. RECHERCHE DANS LES CATEGORIES (3 NIVEAUX)
    try {
        // Catégories de niveau final
        $stmt = $pdo->prepare("
            SELECT 
                ec.ecat_id as id,
                ec.ecat_name as label,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_end_category ec
            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
            WHERE ec.ecat_name LIKE ?
            GROUP BY ec.ecat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 3
        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📂 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'category_end',
                'info' => $row['product_count'] . ' produits',
                'icon' => '📂',
                'priority' => 700,
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        
        // Catégories de niveau moyen
        $stmt = $pdo->prepare("
            SELECT 
                mc.mcat_id as id,
                mc.mcat_name as label,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_mid_category mc
            LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id
            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
            WHERE mc.mcat_name LIKE ?
            GROUP BY mc.mcat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 2
        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '📁 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'category_mid',
                'info' => $row['product_count'] . ' produits',
                'icon' => '📁',
                'priority' => 690,
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        
        // Catégories de niveau supérieur
        $stmt = $pdo->prepare("
            SELECT 
                tc.tcat_id as id,
                tc.tcat_name as label,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_top_category tc
            LEFT JOIN tbl_mid_category mc ON tc.tcat_id = mc.tcat_id
            LEFT JOIN tbl_end_category ec ON mc.mcat_id = ec.mcat_id
            LEFT JOIN tbl_product p ON ec.ecat_id = p.ecat_id AND p.p_is_active = 1
            WHERE tc.tcat_name LIKE ?
            GROUP BY tc.tcat_id
            HAVING product_count > 0
            ORDER BY product_count DESC
            LIMIT 2
        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🗂️ ' . $row['label'],
                'value' => $row['label'],
                'type' => 'category_top',
                'info' => $row['product_count'] . ' produits',
                'icon' => '🗂️',
                'priority' => 680,
                'url' => 'products.php?category=' . urlencode($row['label'])
            ];
        }
        
        error_log("Found categories");
    } catch (PDOException $e) {
        error_log("Categories query error: " . $e->getMessage());
    }
    
    // 3. RECHERCHE DANS LES BOUTIQUES (depuis tbl_boutiques)
    try {
        $stmt = $pdo->prepare("
            SELECT 
                b.id,
                b.nom_boutique as label,
                b.description_boutique,
                tb.type_boutique_nom,
                COUNT(DISTINCT p.p_id) as product_count
            FROM tbl_boutiques b
            LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            WHERE (
                b.nom_boutique LIKE ?
                OR b.description_boutique LIKE ?
            )
            AND b.actif = 1
            GROUP BY b.id
            ORDER BY product_count DESC
            LIMIT 4
        ");
        $stmt->execute([$term_escaped, $term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $info = $row['product_count'] . ' produits';
            if ($row['type_boutique_nom']) {
                $info .= ' • ' . $row['type_boutique_nom'];
            }
            
            $results[] = [
                'id' => $row['id'],
                'label' => '🏪 ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique',
                'info' => $info,
                'icon' => '🏪',
                'priority' => 750,
                'url' => 'products.php?boutique=' . urlencode($row['label'])
            ];
        }
        
        error_log("Found boutiques from tbl_boutiques");
    } catch (PDOException $e) {
        error_log("Boutiques query error: " . $e->getMessage());
    }
    
    // 4. RECHERCHE DANS LES TYPES DE BOUTIQUES (avec tbl_boutiques)
    try {
        $stmt = $pdo->prepare("
            SELECT 
                tb.type_boutique_nom as label,
                tb.id,
                COUNT(DISTINCT b.id) as boutique_count,
                COUNT(DISTINCT p.p_id) as product_count
            FROM type_boutique tb
            LEFT JOIN tbl_boutiques b ON tb.id = b.type_boutique AND b.actif = 1
            LEFT JOIN tbl_product p ON b.nom_boutique = p.nom_boutique AND p.p_is_active = 1
            WHERE tb.type_boutique_nom LIKE ?
            GROUP BY tb.id
            HAVING boutique_count > 0
            ORDER BY boutique_count DESC, product_count DESC
            LIMIT 3
        ");
        $stmt->execute([$term_escaped]);
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = [
                'id' => $row['id'],
                'label' => '🏢 Type: ' . $row['label'],
                'value' => $row['label'],
                'type' => 'boutique_type',
                'info' => $row['product_count'] . ' produits • ' . $row['boutique_count'] . ' boutiques',
                'icon' => '🏢',
                'priority' => 740,
                'url' => 'products.php?boutique_type=' . urlencode($row['label'])
            ];
        }
        
        error_log("Found boutique types");
    } catch (PDOException $e) {
        error_log("Boutique types query error: " . $e->getMessage());
    }
    
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode([
        'error' => true,
        'message' => 'Erreur de base de données',
        'debug' => $e->getMessage()
    ]);
    exit;
}

// AJOUTER QUELQUES SUGGESTIONS STATIQUES SI AUCUN RESULTAT
if (empty($results)) {
    error_log("No results, adding suggestions");
    
    $suggestions = [
        'shirt' => 'Chemises et T-shirts',
        'phone' => 'Téléphones et Smartphones',
        'shoe' => 'Chaussures',
        'watch' => 'Montres',
        'bag' => 'Sacs',
        'dress' => 'Robes',
        'laptop' => 'Ordinateurs portables',
        'clothes' => 'Vêtements',
        'electronics' => 'Électronique',
        'fashion' => 'Mode'
    ];
    
    foreach ($suggestions as $key => $label) {
        if (stripos($key, $term) !== false || stripos($label, $term) !== false) {
            $results[] = [
                'label' => '💡 ' . $label,
                'value' => $key,
                'type' => 'suggestion',
                'icon' => '💡',
                'priority' => 500,
                'url' => 'products.php?search=' . urlencode($key)
            ];
        }
    }
}

// TRI PAR PRIORITÉ
usort($results, function($a, $b) {
    $priority_a = isset($a['priority']) ? $a['priority'] : 500;
    $priority_b = isset($b['priority']) ? $b['priority'] : 500;
    return $priority_b - $priority_a;
});

// LIMITER À 20 RÉSULTATS MAX
$results = array_slice($results, 0, 20);

error_log("Final results count: " . count($results));
echo json_encode($results, JSON_UNESCAPED_UNICODE);
?>
