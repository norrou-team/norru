<?php
// Activer l'affichage des erreurs pour le debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) session_start();

echo "Tentative de chargement du fichier de config...<br>";

try {
    require_once __DIR__ . '/style/admin/inc/config.php';
    echo "✓ Config chargé<br>";
    
    if (isset($pdo)) {
        echo "✓ PDO disponible<br>";
    } else {
        echo "✗ PDO non disponible<br>";
    }
    
    // Test de requête simple
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_analytics_events");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "✓ Total événements: $total<br>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM tbl_product");
    $totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "✓ Total produits: $totalProducts<br>";
    
    echo "<br>Session ID: " . session_id() . "<br>";
    echo "IP Address: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "<br>";
    echo "Cust ID: " . ($_SESSION['customer']['cust_id'] ?? 'NULL') . "<br>";
    
} catch (Exception $e) {
    echo "<br><strong style='color: red;'>ERREUR:</strong><br>";
    echo "Message: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
