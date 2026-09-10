<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json');

// Récupère la boutique
$boutique = isset($_POST['boutique']) ? trim($_POST['boutique']) : '';
$tri = isset($_POST['tri']) ? trim($_POST['tri']) : '';
$cust_id = isset($_SESSION['customer']['cust_id']) ? $_SESSION['customer']['cust_id'] : '0';

// Sécurité
if ($boutique === '') {
    echo json_encode(['error' => 'Boutique manquante']);
    exit;
}

// Si le tri est "recommandé" → on appelle le script Python
if ($tri === 'recommande') {
    $command = "python3 get_recommendations.py " . escapeshellarg($boutique) . " " . escapeshellarg($cust_id) . " 2>&1";
    $output = shell_exec($command);

    if (!$output) {
        echo json_encode(['error' => 'Aucun produit recommandé']);
        exit;
    }

    $data = json_decode($output, true);

    if (json_last_error() !== JSON_ERROR_NONE || empty($data)) {
        echo json_encode(['error' => 'Aucun produit trouvé']);
        exit;
    }

    echo json_encode(['produits' => $data]);
    exit;
}

// Autres tris (exemple : par prix, récent, etc.)
$sql = "SELECT p_id, p_name, p_current_price, p_featured_photo FROM tbl_product WHERE nom_boutique = ? AND p_is_active = 1";

if ($tri === 'prix_asc') {
    $sql .= " ORDER BY p_current_price ASC";
} elseif ($tri === 'prix_desc') {
    $sql .= " ORDER BY p_current_price DESC";
} elseif ($tri === 'recent') {
    $sql .= " ORDER BY date_publication DESC";
} else {
    $sql .= " ORDER BY p_id DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute([$boutique]);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($produits)) {
    echo json_encode(['error' => 'Aucun produit trouvé']);
    exit;
}

echo json_encode(['produits' => $produits]);
exit;
?>
