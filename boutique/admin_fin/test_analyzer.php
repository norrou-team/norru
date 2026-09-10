<?php
/**
 * Script de test pour l'analyseur de produits
 * Vérifie que tout fonctionne correctement
 */

echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║  TEST ANALYSEUR DE PRODUITS IA - KIMRAH                 ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

// Test 1: Connexion à la base de données
echo "TEST 1: Connexion à la base de données\n";
echo "----------------------------------------\n";
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=kimrah;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    echo "✅ Connexion réussie à la base de données 'kimrah'\n\n";
} catch (PDOException $e) {
    echo "❌ Erreur de connexion: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 2: Vérifier les tables
echo "TEST 2: Vérification des tables\n";
echo "----------------------------------------\n";

$tables = [
    'tbl_product' => 'Table des produits',
    'tbl_product_attributes' => 'Table des attributs IA',
    'tbl_search_dictionary' => 'Dictionnaire de recherche'
];

$missingTables = [];
foreach ($tables as $table => $desc) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch();
        echo "✅ $desc ($table): {$result['count']} entrées\n";
    } catch (PDOException $e) {
        echo "❌ $desc ($table) n'existe pas\n";
        $missingTables[] = $table;
    }
}

if (!empty($missingTables)) {
    echo "\n⚠️  Tables manquantes détectées!\n";
    echo "Exécutez: create_analyzer_tables.sql\n\n";
}

echo "\n";

// Test 3: Vérifier l'API FastAPI
echo "TEST 3: Vérification de l'API FastAPI\n";
echo "----------------------------------------\n";

$apiUrl = "http://127.0.0.1:8000";
$testEndpoint = "$apiUrl/health";

$context = stream_context_create([
    'http' => [
        'timeout' => 5,
        'ignore_errors' => true
    ]
]);

$response = @file_get_contents($testEndpoint, false, $context);

if ($response !== false) {
    echo "✅ API FastAPI accessible sur $apiUrl\n";
    echo "Réponse: $response\n";
} else {
    echo "❌ API FastAPI non accessible sur $apiUrl\n";
    echo "Démarrez le serveur FastAPI:\n";
    echo "  cd [dossier_fastapi]\n";
    echo "  uvicorn main:app --reload --port 8000\n";
}

echo "\n";

// Test 4: Vérifier les produits disponibles
echo "TEST 4: Vérification des produits\n";
echo "----------------------------------------\n";

try {
    $stmt = $pdo->query("
        SELECT p_id, p_name, 
               LENGTH(p_description) as desc_length,
               p_is_active
        FROM tbl_product 
        WHERE p_is_active = 1
        ORDER BY p_id DESC 
        LIMIT 5
    ");
    
    $products = $stmt->fetchAll();
    
    if (empty($products)) {
        echo "⚠️  Aucun produit actif trouvé dans la base\n";
    } else {
        echo "✅ " . count($products) . " produits actifs trouvés\n\n";
        echo "Produits disponibles pour test:\n";
        foreach ($products as $product) {
            echo "  - ID {$product['p_id']}: {$product['p_name']}\n";
            echo "    Description: {$product['desc_length']} caractères\n";
        }
        
        echo "\n💡 Pour tester, modifiez product_analyzer.php:\n";
        echo "   \$product_id = {$products[0]['p_id']};\n";
    }
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 5: Simuler un appel API (si l'API est accessible)
echo "TEST 5: Test d'appel API simulé\n";
echo "----------------------------------------\n";

if ($response !== false && !empty($products)) {
    $testProductId = $products[0]['p_id'];
    $testProductName = $products[0]['p_name'];
    
    echo "Test avec produit ID $testProductId: $testProductName\n\n";
    
    // Récupérer les données du produit
    $stmt = $pdo->prepare("
        SELECT 
            p.p_id, p.p_name, p.p_description, p.p_feature, 
            b.nom_boutique, bt.type_boutique_nom AS type_boutique, 
            tc.tcat_name AS ecat_name, mc.mcat_name AS mcat_name
        FROM tbl_product p
        LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
        LEFT JOIN type_boutique bt ON bt.type_boutique_nom = b.type_boutique
        LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
        LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
        WHERE p.p_id = ?
    ");
    $stmt->execute([$testProductId]);
    $productData = $stmt->fetch();
    
    if ($productData) {
        echo "📊 Données du produit:\n";
        echo "  - Nom: {$productData['p_name']}\n";
        echo "  - Boutique: " . ($productData['nom_boutique'] ?? 'N/A') . "\n";
        echo "  - Type boutique: " . ($productData['type_boutique'] ?? 'N/A') . "\n";
        echo "  - Catégorie: " . ($productData['ecat_name'] ?? 'N/A') . "\n";
        echo "  - Sous-catégorie: " . ($productData['mcat_name'] ?? 'N/A') . "\n";
        echo "  - Description: " . substr($productData['p_description'] ?? '', 0, 100) . "...\n\n";
        
        $payload = [
            "product_id"    => (int)$productData['p_id'],
            "p_name"        => $productData['p_name'] ?? '',
            "p_description" => $productData['p_description'] ?? '',
            "p_feature"     => $productData['p_feature'] ?? '',
            "nom_boutique"  => $productData['nom_boutique'] ?? '',
            "type_boutique" => $productData['type_boutique'] ?? '',
            "ecat_name"     => $productData['ecat_name'] ?? '',
            "mcat_name"     => $productData['mcat_name'] ?? ''
        ];
        
        echo "📤 Envoi à l'API FastAPI...\n";
        
        $context = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n",
                'content' => json_encode($payload),
                'timeout' => 30,
                'ignore_errors' => true
            ]
        ]);
        
        $apiResponse = @file_get_contents("$apiUrl/analyze-product", false, $context);
        
        if ($apiResponse !== false) {
            echo "✅ Réponse API reçue\n";
            $result = json_decode($apiResponse, true);
            
            if ($result && isset($result['attributes'])) {
                echo "✅ " . count($result['attributes']) . " attributs extraits\n";
                echo "\nPremiers attributs:\n";
                foreach (array_slice($result['attributes'], 0, 5) as $attr) {
                    echo "  - {$attr['attr_name']}: {$attr['attr_value']}\n";
                }
            } else {
                echo "⚠️  Réponse API invalide ou aucun attribut extrait\n";
                echo "Réponse: " . substr($apiResponse, 0, 200) . "...\n";
            }
        } else {
            echo "❌ Pas de réponse de l'API\n";
        }
    }
} else {
    echo "⏭️  Test ignoré (API non accessible ou pas de produits)\n";
}

echo "\n";

// Résumé
echo "╔══════════════════════════════════════════════════════════╗\n";
echo "║  RÉSUMÉ DES TESTS                                        ║\n";
echo "╚══════════════════════════════════════════════════════════╝\n\n";

if (empty($missingTables) && $response !== false && !empty($products)) {
    echo "✅ TOUS LES TESTS SONT PASSÉS!\n";
    echo "Vous pouvez maintenant utiliser product_analyzer.php\n\n";
    echo "Commandes utiles:\n";
    echo "  php product_analyzer.php\n";
    echo "  php -f product_analyzer.php\n";
} else {
    echo "⚠️  QUELQUES PROBLÈMES DÉTECTÉS:\n\n";
    
    if (!empty($missingTables)) {
        echo "  1. Tables manquantes:\n";
        echo "     → Exécutez: create_analyzer_tables.sql\n";
    }
    
    if ($response === false) {
        echo "  2. API FastAPI non accessible:\n";
        echo "     → Démarrez: uvicorn main:app --reload --port 8000\n";
    }
    
    if (empty($products)) {
        echo "  3. Aucun produit dans la base:\n";
        echo "     → Ajoutez des produits via l'admin\n";
    }
}

echo "\n📖 Documentation: INSTALLATION_PYTHON_IA.md\n";
?>
