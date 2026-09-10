<?php
/**
 * AJAX endpoint to mark a product offer as expired
 * Called automatically when countdown reaches 0 on client side
 */
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

try {
    $product_id = intval($_POST['product_id'] ?? 0);
    
    if (!$product_id) {
        echo json_encode(['status' => 'error', 'message' => 'ID produit manquant']);
        exit;
    }
    
    // Mettre à jour le produit : retirer l'offre spéciale et restaurer le prix d'origine
    $stmt = $pdo->prepare("
        UPDATE tbl_product 
        SET offre_speciale = 0, 
            pourcentage_promo = 0,
            p_current_price = CASE 
                WHEN p_old_price > 0 THEN p_old_price 
                ELSE p_current_price 
            END,
            p_old_price = 0
        WHERE p_id = ? 
        AND offre_speciale = 1
        AND end_date IS NOT NULL 
        AND end_date <= NOW()
    ");
    
    $stmt->execute([$product_id]);
    $affected = $stmt->rowCount();
    
    if ($affected > 0) {
        echo json_encode([
            'status' => 'success', 
            'message' => 'Offre expirée mise à jour',
            'product_id' => $product_id
        ]);
    } else {
        echo json_encode([
            'status' => 'info', 
            'message' => 'Aucune mise à jour nécessaire',
            'product_id' => $product_id
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>
