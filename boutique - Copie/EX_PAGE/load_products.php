<?php

// Error Reporting Turn On
ini_set('error_reporting', E_ALL);

// Setting up the time zone
date_default_timezone_set('America/Los_Angeles');

// Host Name
$dbhost = 'localhost';

// Database Name
$dbname = 'ecommerceweb';

// Database Username
$dbuser = 'root';

// Database Password
$dbpass = '';

// Defining base url
define("BASE_URL", "");

// Getting Admin url
define("ADMIN_URL", BASE_URL . "admin" . "/");

try {
	$pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass);
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}
catch( PDOException $exception ) {
	echo "Connection error :" . $exception->getMessage();
}
// Retrieve POST data
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
$sortBy = isset($_POST['sortBy']) ? $_POST['sortBy'] : 'position';
$limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 15;
$get_boutique = $_GET['boutique'];

// Calculate the start index
$start = ($page - 1) * $limit;

// Determine sorting order
$sort_query = "p.p_name"; // Default sort by name
if ($sortBy == 'price') {
    $sort_query = "p.p_current_price";
} elseif ($sortBy == 'position') {
    $sort_query = "p.p_total_view";
}

// Fetch products with sorting and pagination
$statement = $pdo->prepare("
    SELECT p.*, 
           TIMESTAMPDIFF(SECOND, NOW(), p.end_date) AS time_remaining_seconds
    FROM tbl_product p
    WHERE p.nom_boutique = :get_boutique 
      AND p.p_is_featured = 1 
      AND p.p_is_active = 1
    ORDER BY $sort_query
    LIMIT :start, :limit
");

$statement->bindParam(':get_boutique', $get_boutique, PDO::PARAM_STR);
$statement->bindParam(':start', $start, PDO::PARAM_INT);
$statement->bindParam(':limit', $limit, PDO::PARAM_INT);
$statement->execute();
$products = $statement->fetchAll(PDO::FETCH_ASSOC);

// Prepare product list HTML
$product_html = '';
foreach ($products as $row) {
    $product_html .= '
    <li class="item col-lg-3 col-md-3 col-sm-3 col-xs-6">
        <div class="item-inner">
            <div class="item-img">
                <div class="item-img-info">
                    <a href="detail.php?id=' . $row['p_id'] . '" title="' . htmlspecialchars($row['p_name']) . '" class="product-image">
                        <img src="products-images/' . htmlspecialchars($row['p_featured_photo']) . '" alt="' . htmlspecialchars($row['p_name']) . '">
                    </a>
                    ' . ($row['p_qty'] == 0 ? '<span class="product-label label-out">Rupture de stock</span>' : '') . '
                    ' . ($row['offre_speciale'] == 1 ? '<span class="product-label label-sale">Offre spéciale</span>' : '') . '
                </div>
            </div>
            <div class="item-info">
                <div class="info-inner">
                    <div class="item-title">
                        <a href="detail.php?id=' . $row['p_id'] . '">' . htmlspecialchars($row['p_name']) . '</a>
                    </div>
                    <div class="item-content">
                        <div class="item-price">
                            <div class="price-box">
                                <span class="regular-price">
                                    <span class="price">$' . htmlspecialchars($row['p_current_price']) . '</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </li>';
}

// Fetch total number of products
$total_statement = $pdo->prepare("
    SELECT COUNT(*) 
    FROM tbl_product 
    WHERE nom_boutique = :get_boutique 
      AND p_is_featured = 1 
      AND p_is_active = 1
");
$total_statement->bindParam(':get_boutique', $get_boutique, PDO::PARAM_STR);
$total_statement->execute();
$total_products = $total_statement->fetchColumn();

// Calculate total pages
$total_pages = ceil($total_products / $limit);

// Generate pagination HTML
$pagination_html = '<ul class="pagination">';
for ($i = 1; $i <= $total_pages; $i++) {
    $active = ($i == $page) ? 'class="active"' : '';
    $pagination_html .= '<li ' . $active . '><a href="#">' . $i . '</a></li>';
}
$pagination_html .= '</ul>';

// Return JSON response
echo json_encode([
    'products' => $product_html,
    'pagination' => $pagination_html
]);
?>
