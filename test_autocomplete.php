<?php
/**
 * Test simple de l'API d'autocomplétion
 */

$term = isset($_GET['term']) ? $_GET['term'] : 'shirt';

echo "<h2>Test API Autocomplétion</h2>";
echo "<p>Terme recherché : <strong>$term</strong></p>";

$url = "http://localhost/00/htdocs/EVANTO/KIMRAH/ajax_autocomplete_smart.php?term=" . urlencode($term);

echo "<p>URL testée : <code>$url</code></p>";

// Appel avec cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "<h3>Résultat :</h3>";
echo "<p>Code HTTP : <strong>$http_code</strong></p>";

if ($error) {
    echo "<p style='color:red'>Erreur cURL : $error</p>";
}

if ($response) {
    echo "<h4>Réponse brute :</h4>";
    echo "<pre style='background:#f5f5f5;padding:10px;border:1px solid #ccc;'>";
    echo htmlspecialchars($response);
    echo "</pre>";
    
    echo "<h4>Réponse formatée (JSON) :</h4>";
    $data = json_decode($response, true);
    if ($data) {
        echo "<pre style='background:#e8f5e9;padding:10px;border:1px solid #4caf50;'>";
        print_r($data);
        echo "</pre>";
        
        echo "<p><strong>Nombre de résultats : " . count($data) . "</strong></p>";
        
        if (count($data) > 0) {
            echo "<h4>Aperçu des résultats :</h4>";
            echo "<ul>";
            foreach ($data as $item) {
                $priority = isset($item['priority']) ? $item['priority'] : 'N/A';
                echo "<li><strong>{$item['type']}</strong> (priorité: $priority) - {$item['label']}</li>";
            }
            echo "</ul>";
        }
    } else {
        echo "<p style='color:red'>Erreur de décodage JSON</p>";
        echo "<p>Erreur : " . json_last_error_msg() . "</p>";
    }
} else {
    echo "<p style='color:red'>Aucune réponse reçue</p>";
}

echo "<hr>";
echo "<form method='get'>";
echo "Tester un autre terme : <input type='text' name='term' value='$term' />";
echo "<button type='submit'>Tester</button>";
echo "</form>";
?>
