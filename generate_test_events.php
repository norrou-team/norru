<?php
/**
 * Script pour insérer des événements de test
 * Utile pour tester le système avec des données fictives
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';

header('Content-Type: application/json');

try {
    // Vérifier si on est en mode développement
    $isDev = true; // Mettre à false en production
    
    if (!$isDev) {
        throw new Exception("Ce script est réservé au développement");
    }
    
    // Récupérer quelques produits actifs
    $stmt = $pdo->query("SELECT p_id FROM tbl_product WHERE p_is_active = 1 LIMIT 20");
    $products = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($products) === 0) {
        throw new Exception("Aucun produit actif trouvé dans la base de données");
    }
    
    // Générer des événements de test
    $session_id = session_id();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $cust_id = isset($_SESSION['customer']['cust_id']) ? $_SESSION['customer']['cust_id'] : null;
    
    $insertedCount = 0;
    $errors = [];
    
    // Insérer 10-15 événements sur les 7 derniers jours
    $numEvents = rand(10, 15);
    
    for ($i = 0; $i < $numEvents; $i++) {
        // Sélectionner un produit aléatoire
        $product_id = $products[array_rand($products)];
        
        // Générer une date aléatoire dans les 7 derniers jours
        $daysAgo = rand(0, 7);
        $hoursAgo = rand(0, 23);
        $minutesAgo = rand(0, 59);
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO tbl_analytics_events 
                (event_type, product_id, cust_id, session_id, ip_address, created_at)
                VALUES 
                ('view_product', ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY) - INTERVAL ? HOUR - INTERVAL ? MINUTE)
            ");
            
            $stmt->execute([
                $product_id,
                $cust_id,
                $session_id,
                $ip_address,
                $daysAgo,
                $hoursAgo,
                $minutesAgo
            ]);
            
            $insertedCount++;
        } catch (Exception $e) {
            $errors[] = "Erreur pour produit $product_id: " . $e->getMessage();
        }
    }
    
    // Vérifier combien d'événements on a maintenant
    $stmt = $pdo->query("SELECT COUNT(*) FROM tbl_analytics_events WHERE event_type = 'view_product'");
    $totalEvents = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'message' => "Événements de test créés avec succès",
        'inserted' => $insertedCount,
        'total_events' => $totalEvents,
        'products_used' => count($products),
        'session_id' => $session_id,
        'cust_id' => $cust_id,
        'errors' => $errors
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
