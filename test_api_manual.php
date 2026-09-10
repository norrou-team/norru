<?php
// Test manuel de l'API FastAPI
echo "<h2>🔍 Test de diagnostic de l'API FastAPI</h2>";

$payload = json_encode([
    'product_id'     => 232,
    'p_name'         => 'Test Product',
    'p_description'  => 'Test description rouge femme',
    'p_feature'      => 'Test feature',
    'nom_boutique'   => 'Test Store',
    'type_boutique'  => 'Fashion',
    'ecat_name'      => 'Vêtements',
    'mcat_name'      => 'Mode'
], JSON_UNESCAPED_UNICODE);

echo "<h3>📤 Payload envoyé :</h3>";
echo "<pre>" . htmlspecialchars($payload) . "</pre>";

$context = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 30,
        'ignore_errors' => true
    ]
]);

echo "<h3>🔄 Appel de l'API...</h3>";
$response = @file_get_contents("http://127.0.0.1:8000/analyze-product", false, $context);

if ($response === false) {
    echo "<p style='color: red;'>❌ Impossible de contacter l'API. Le serveur est-il démarré ?</p>";
    echo "<p>Lancez : <code>python -m uvicorn analyse-product:app --reload</code></p>";
    exit;
}

echo "<h3>📥 Réponse brute :</h3>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<h3>📊 Headers HTTP :</h3>";
if (isset($http_response_header)) {
    echo "<pre>";
    foreach ($http_response_header as $header) {
        echo htmlspecialchars($header) . "\n";
    }
    echo "</pre>";
}

$result = json_decode($response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo "<p style='color: red;'>❌ Erreur JSON: " . json_last_error_msg() . "</p>";
} else {
    echo "<h3>✅ Réponse décodée :</h3>";
    echo "<pre>" . print_r($result, true) . "</pre>";
}
?>
