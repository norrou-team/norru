<?php
$user_id = 11;  // ID de l'utilisateur
$product_id = 131;  // ID du produit actuel

$api_url = "http://localhost:5001/recommend/$user_id/$product_id";


$response = file_get_contents($api_url);

if ($response === FALSE) {
    echo "Erreur lors de la récupération des recommandations.";
} else {
    $recommendations = json_decode($response, true);
    foreach ($recommendations as $product) {
        echo "<div>";
        echo "<h3>{$product['p_name']}</h3>";
        echo "<p>Prix: {$product['p_current_price']} €</p>";
        echo "<img src='{$product['p_featured_photo']}' alt='{$product['p_name']}'>";
        echo "</div>";
    }
}
?>
