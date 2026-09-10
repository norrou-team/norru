<?php
session_start();
$user_id = $_SESSION['customer']['cust_id']; // Récupérer l'ID utilisateur de la session
$product_id = $_GET['product_id']; // L'ID du produit courant

// Appel à l'API Python pour obtenir des recommandations
$api_url = "http://127.0.0.1:5000/recommend/$user_id/$product_id";
$response = file_get_contents($api_url);
$recommendations = json_decode($response, true);

// Connexion à MySQL
$pdo = new PDO('mysql:host=localhost;dbname=ecommerceweb', 'root', '');

// Afficher les recommandations
echo "<h3>Produits recommandés</h3>";
echo "<ul>";
foreach ($recommendations as $recommended_product_id) {
    $stmt = $pdo->prepare("SELECT p_name, p_current_price, p_featured_photo FROM tbl_product WHERE p_id = ?");
    $stmt->execute([$recommended_product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        echo "<li>";
        echo "<img src='images/products/{$product['p_featured_photo']}' alt='{$product['p_name']}' width='100'>";
        echo "<h4>{$product['p_name']}</h4>";
        echo "<p>Prix: {$product['p_current_price']}€</p>";
        echo "</li>";
    }
}
echo "</ul>";
?>
