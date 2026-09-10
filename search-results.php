<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de la recherche</title>
    <!-- Intégration de Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Styles personnalisés */
        .result-item {
            margin-bottom: 20px;
        }
        .result-item img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Résultats de la recherche</h2>
        <div id="results" class="row">
            <?php
            // Vérifie si le paramètre 'keyword' est défini dans l'URL
            if (isset($_GET['keyword'])) {
                $keyword = $_GET['keyword'];

                // Connexion à la base de données
                $dbhost = 'localhost';
                $dbname = 'ecommerceweb';
                $dbuser = 'root';
                $dbpass = '';

                try {
                    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    // Requête SQL pour recherche combinée
                    $sql_combined_search = "
                        SELECT p_id AS id, p_name AS label, '' AS label_boutique, p_featured_photo AS image, 'product' AS type 
                        FROM tbl_product 
                      
                        WHERE p_name LIKE :keyword OR p_description LIKE :keyword
                        UNION
                        SELECT ecat_id AS id, ecat_name AS label, '' AS label_boutique, '' AS image, 'sub_category' AS type 
                        FROM tbl_end_category 
                        WHERE ecat_name LIKE :keyword
                        UNION
                        SELECT mcat_id AS id, mcat_name AS label, '' AS label_boutique, image_mid_cat AS image, 'category' AS type 
                        FROM tbl_mid_category 
                        WHERE mcat_name LIKE :keyword
                        UNION
                        SELECT tcat_id AS id, tcat_name AS label, '' AS label_boutique, image_categorie AS image, 'top_category' AS type 
                        FROM tbl_top_category 
                        WHERE tcat_name LIKE :keyword
                        UNION
                        SELECT id AS id, nom_boutique AS label, '' AS label_boutique, logo AS image, 'boutique' AS type 
                        FROM tbl_settings 
                        WHERE nom_boutique LIKE :keyword
                    ";

                    $stmt_combined_search = $pdo->prepare($sql_combined_search);
                    $stmt_combined_search->execute(['keyword' => "%$keyword%"]);
                    $results = $stmt_combined_search->fetchAll(PDO::FETCH_ASSOC);

                    // Affichage des résultats
                    if (!empty($results)) {
                        foreach ($results as $result) {
                            $imagePath = '';
                            switch ($result['type']) {
                                case 'product':
                                    $imagePath = 'new_boutiques/shop/admin_fin/assets/uploads/products/' . $result['image'];
                                    break;
                                case 'sub_category':
                                    $imagePath = 'new_boutiques/shop/admin_fin/assets/uploads/sub_categories/' . $result['image'];
                                    break;
                                case 'category':
                                    $imagePath = 'new_boutiques/shop/admin_fin/assets/uploads/categories/' . $result['image'];
                                    break;
                                case 'top_category':
                                    $imagePath = 'new_boutiques/shop/admin_fin/assets/uploads/top_categories/' . $result['image'];
                                    break;
                                case 'boutique':
                                    $imagePath = 'new_boutiques/shop/admin_fin/assets/uploads/boutiques/' . $result['image'];
                                    break;
                            }

                            $url = '';
                            switch ($result['type']) {
                                case 'product':
                                    $url = 'product-details.php?id=' . $result['id'];
                                    break;
                                case 'sub_category':
                                    $url = 'sub-category-details.php?id=' . $result['id'];
                                    break;
                                case 'category':
                                    $url = 'category-details.php?id=' . $result['id'];
                                    break;
                                case 'top_category':
                                    $url = 'top-category-details.php?id=' . $result['id'];
                                    break;
                                case 'boutique':
                                    $url = 'boutique-details.php?id=' . $result['id'];
                                    break;
                            }

                            echo '<div class="col-md-4">';
                            echo '<div class="card result-item">';
                            echo '<a href="' . $url . '">';
                            echo '<img src="' . $imagePath . '" class="card-img-top" alt="' . htmlspecialchars($result['label']) . '">';
                            echo '<div class="card-body">';
                            echo '<h5 class="card-title">' . htmlspecialchars($result['label']) . '</h5>';
                            echo '</div>';
                            echo '</a>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="col">';
                        echo '<p>Aucun résultat trouvé pour : ' . htmlspecialchars($keyword) . '</p>';
                        echo '</div>';
                    }
                } catch (PDOException $exception) {
                    echo "Erreur de connexion : " . $exception->getMessage();
                }
            } else {
                echo '<div class="col">';
                echo '<p>Veuillez entrer un mot-clé de recherche.</p>';
                echo '</div>';
            }
            ?>
        </div>
    </div>

    <!-- Intégration de Bootstrap JS et dépendances -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
