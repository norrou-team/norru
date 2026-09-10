<?php
// ===================================================
// 🔹 ANALYSEUR DE PRODUITS IA - KIMRAH 🔹
// Version finale complète - dynamique et évolutive
// ===================================================

// Connexion PDO
$pdo = new PDO(
    "mysql:host=localhost;dbname=kimrah;charset=utf8mb4",
    "root",
    "",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

// ===================================================
// Fonction pour appeler l'API FastAPI et analyser le produit
// ===================================================
function analyzeProduct($product_id) {
    global $pdo;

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
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        echo "❌ Produit ID $product_id non trouvé dans la base de données\n";
        return false;
    }

    $payload = json_encode($product);

    // Appel API FastAPI
    $context = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 30,
            'ignore_errors' => true
        ]
    ]);

    $response = @file_get_contents("http://127.0.0.1:8000/analyze-product", false, $context);
    if ($response === false) {
        echo "❌ Impossible de contacter l'API FastAPI\n";
        return false;
    }

    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "❌ Erreur JSON: " . json_last_error_msg() . "\n";
        return false;
    }

    return $result;
}

// ===================================================
// Fonction pour enregistrer les attributs et dictionnaire
// ===================================================
function saveProductAttributes($product_id) {
    global $pdo;

    echo "🔍 Analyse du produit ID: $product_id\n";

    $result = analyzeProduct($product_id);
    if (!$result || !isset($result['attributes'])) {
        echo "❌ Aucun attribut retourné par l'API\n";
        return false;
    }

    $attributes = $result['attributes'];

    // Préparer les requêtes d'insertion
    $insertAttr = $pdo->prepare("
        INSERT INTO tbl_product_attributes (product_id, attr_name, attr_value, created_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE attr_value = VALUES(attr_value), created_at = NOW()
    ");
    $insertDict = $pdo->prepare("
        INSERT INTO tbl_search_dictionary (term, normalized_term, term_type)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE normalized_term = VALUES(normalized_term), term_type = VALUES(term_type)
    ");

    $countAttr = 0;
    $countDict = 0;

    foreach ($attributes as $attr) {
        $name = $attr['attr_name'];
        $value = $attr['attr_value'];
        $normalized = mb_strtolower(trim($value));

        // tbl_product_attributes
        $insertAttr->execute([$product_id, $name, $value]);
        $countAttr++;

        // tbl_search_dictionary
        $insertDict->execute([$value, $normalized, $name]);
        $countDict++;
    }

    echo "✅ Attributs insérés dans tbl_product_attributes: $countAttr\n";
    echo "✅ Termes insérés dans tbl_search_dictionary: $countDict\n";
}

// ===================================================
// Exemple d'utilisation après insertion d'un produit
// ===================================================



// Récupérer l'ID du produit inséré
$product_id = $pdo->lastInsertId();
echo "Produit inséré avec ID: $product_id\n";

// Appel de l'analyse automatique
saveProductAttributes($product_id);

?>
