<?php
// Always return JSON
header('Content-Type: application/json; charset=utf-8');

// Connexion à la base de données
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8mb4", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    error_log('DB connection error autocomplete: ' . $exception->getMessage());
    echo json_encode([]);
    exit;
}

// Accept GET or POST (jQuery UI sends term in request.term but we used keyword)
$keyword = '';
if (isset($_GET['keyword'])) $keyword = trim((string)$_GET['keyword']);
elseif (isset($_POST['keyword'])) $keyword = trim((string)$_POST['keyword']);

if ($keyword === '') {
    echo json_encode([]);
    exit;
}
    $keywords = explode(' ', $keyword);
    $likeClausesProduct = [];
    $likeClausesEndCategory = [];
    $likeClausesMidCategory = [];
    $likeClausesTopCategory = [];
    $likeClausesBoutique = [];
    $params = [];

    foreach ($keywords as $word) {
        $likeClausesProduct[] = "p_name LIKE ?";
        $likeClausesProduct[] = "p_description LIKE ?";
        $likeClausesEndCategory[] = "ecat_name LIKE ?";
        $likeClausesMidCategory[] = "mcat_name LIKE ?";
        $likeClausesTopCategory[] = "tcat_name LIKE ?";
        $likeClausesBoutique[] = "nom_boutique LIKE ?";
        $params[] = "%$word%";
        $params[] = "%$word%";
        $params[] = "%$word%";
        $params[] = "%$word%";
        $params[] = "%$word%";
        $params[] = "%$word%";
    }

    $likeSqlProduct = implode(' OR ', $likeClausesProduct);
    $likeSqlEndCategory = implode(' OR ', $likeClausesEndCategory);
    $likeSqlMidCategory = implode(' OR ', $likeClausesMidCategory);
    $likeSqlTopCategory = implode(' OR ', $likeClausesTopCategory);
    $likeSqlBoutique = implode(' OR ', $likeClausesBoutique);

    $sql_combined_search = "
        SELECT p_id AS id, p_name AS label, '' AS label_boutique, p_featured_photo AS image, 'product' AS type 
        FROM tbl_product 
        WHERE $likeSqlProduct
        UNION
        SELECT ecat_id AS id, ecat_name AS label, '' AS label_boutique, '' AS image, 'sub_category' AS type 
        FROM tbl_end_category 
        WHERE $likeSqlEndCategory
        UNION
        SELECT mcat_id AS id, mcat_name AS label, '' AS label_boutique, image_mid_cat AS image, 'category' AS type 
        FROM tbl_mid_category 
        WHERE $likeSqlMidCategory
        UNION
        SELECT tcat_id AS id, tcat_name AS label, '' AS label_boutique, image_categorie AS image, 'top_category' AS type 
        FROM tbl_top_category 
        WHERE $likeSqlTopCategory
        UNION
        SELECT id AS id, nom_boutique AS label, '' AS label_boutique, logo AS image, 'boutique' AS type 
        FROM tbl_settings 
        WHERE $likeSqlBoutique
    ";

    // Requêtes SQL pour récupérer les suggestions individuelles
    $sql_product = "
        SELECT p_id AS id, p_name AS label, nom_boutique AS label_boutique, p_featured_photo AS image, nom_boutique AS boutique, 'product' AS type 
        FROM tbl_product 
        WHERE p_name LIKE :keyword OR p_description LIKE :keyword
    ";

    $sql_sub_categories = "
        SELECT ecat_id AS id, ecat_name AS label, '' AS image, 'sub_category' AS type 
        FROM tbl_end_category 
        WHERE ecat_name LIKE :keyword
    ";

    $sql_categories = "
        SELECT mcat_id AS id, mcat_name AS label, image_mid_cat AS image, 'category' AS type 
        FROM tbl_mid_category 
        WHERE mcat_name LIKE :keyword
    ";

    $sql_top_categories = "
        SELECT tcat_id AS id, tcat_name AS label, image_categorie AS image, 'top_category' AS type 
        FROM tbl_top_category 
        WHERE tcat_name LIKE :keyword
    ";

    $sql_nom_boutique = "
        SELECT id AS id, nom_boutique AS label, logo AS image, 'boutique' AS type 
        FROM tbl_settings 
        WHERE nom_boutique LIKE :keyword
    ";

try {
    $stmt_product = $pdo->prepare($sql_product);
    $stmt_sub_categories = $pdo->prepare($sql_sub_categories);
    $stmt_categories = $pdo->prepare($sql_categories);
    $stmt_top_categories = $pdo->prepare($sql_top_categories);
    $stmt_nom_boutique = $pdo->prepare($sql_nom_boutique);

    $like = "%$keyword%";
    $stmt_product->execute(['keyword' => $like]);
    $products = $stmt_product->fetchAll(PDO::FETCH_ASSOC);

    $stmt_sub_categories->execute(['keyword' => $like]);
    $sub_categories = $stmt_sub_categories->fetchAll(PDO::FETCH_ASSOC);

    $stmt_categories->execute(['keyword' => $like]);
    $categories = $stmt_categories->fetchAll(PDO::FETCH_ASSOC);

    $stmt_top_categories->execute(['keyword' => $like]);
    $top_categories = $stmt_top_categories->fetchAll(PDO::FETCH_ASSOC);

    $stmt_nom_boutique->execute(['keyword' => $like]);
    $nom_boutique = $stmt_nom_boutique->fetchAll(PDO::FETCH_ASSOC);

    // Fusionner les résultats et normaliser les champs attendus par jQuery UI
    $results = array_merge($products, $sub_categories, $categories, $top_categories, $nom_boutique);

    // Normalize: ensure every item has label and value and limit to 12
    $normalized = [];
    foreach ($results as $r) {
        $label = $r['label'] ?? ($r['nom_boutique'] ?? '');
        if (!$label) continue;
        $normalized[] = [
            'id' => $r['id'] ?? null,
            'label' => $label,
            'value' => $label,
            'image' => $r['image'] ?? '',
            'type' => $r['type'] ?? 'product',
            'boutique' => $r['boutique'] ?? ($r['label_boutique'] ?? '')
        ];
        if (count($normalized) >= 12) break;
    }

    echo json_encode(array_values($normalized));

} catch (PDOException $exception) {
    error_log('Autocomplete query error: ' . $exception->getMessage());
    echo json_encode([]);
}
?>
