<?php
// Script de test pour vérifier l'API FastAPI

echo "🧪 Test de l'API FastAPI\n\n";

// Test 1: Vérifier si l'API est accessible
echo "1️⃣ Test de connexion à l'API...\n";
$response = @file_get_contents("http://127.0.0.1:8000");
if ($response === false) {
    echo "❌ ERREUR : L'API n'est pas accessible sur http://127.0.0.1:8000\n";
    echo "   Lancez le serveur avec : python analyse-product.py\n\n";
    exit(1);
} else {
    echo "✅ API accessible\n\n";
}

// Test 2: Envoyer une requête de test
echo "2️⃣ Test d'analyse de produit...\n";

$testProduct = [
    'product_id' => 999,
    'p_name' => 'Marseille Bandeau - Espresso',
    'p_description' => 'Un magnifique bandeau noir en cuir pour femme',
    'p_feature' => 'Confortable, élégant, haute qualité'
];

$payload = json_encode($testProduct);
echo "📤 Envoi : " . $payload . "\n\n";

$context = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 10,
        'ignore_errors' => true
    ]
]);

$response = @file_get_contents("http://127.0.0.1:8000/analyze-product", false, $context);

if ($response === false) {
    echo "❌ ERREUR : Impossible d'appeler l'endpoint /analyze-product\n\n";
    exit(1);
}

echo "📥 Réponse brute : " . $response . "\n\n";

$result = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "❌ ERREUR JSON : " . json_last_error_msg() . "\n\n";
    exit(1);
}

echo "3️⃣ Analyse de la réponse...\n";
echo "🔑 Clés disponibles : " . implode(', ', array_keys($result)) . "\n";

if (isset($result['attributes'])) {
    $count = count($result['attributes']);
    echo "✅ Attributs trouvés : $count\n\n";
    
    if ($count > 0) {
        echo "📋 Liste des attributs extraits :\n";
        foreach ($result['attributes'] as $attr) {
            echo "   • " . $attr['attr_name'] . " = " . $attr['attr_value'] . "\n";
        }
    } else {
        echo "⚠️ Le tableau d'attributs est vide\n";
        echo "   L'API n'a trouvé aucun mot-clé dans le texte du produit\n";
    }
} else {
    echo "❌ La clé 'attributes' n'existe pas dans la réponse\n";
}

echo "\n✅ Tests terminés avec succès !\n";
?>
