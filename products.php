<?php
/**
 * PAGE DE LISTING PRODUITS - Avec filtres multiples avancés
 * Catégorie, Boutique, Type de Boutique, Marque, Tag, Recherche générale
 */
require_once('admin/inc/config.php');

// Récupération des paramètres
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$boutique = isset($_GET['boutique']) ? trim($_GET['boutique']) : '';
$boutique_type = isset($_GET['boutique_type']) ? trim($_GET['boutique_type']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$tag = isset($_GET['tag']) ? trim($_GET['tag']) : '';

// Construction du titre de la page
$page_title = 'Tous les produits';
$filter_type = 'all';

if ($category) {
    $page_title = 'Catégorie : ' . htmlspecialchars($category);
    $filter_type = 'category';
} elseif ($boutique) {
    $page_title = 'Boutique : ' . htmlspecialchars($boutique);
    $filter_type = 'boutique';
} elseif ($boutique_type) {
    $page_title = 'Type de boutique : ' . htmlspecialchars($boutique_type);
    $filter_type = 'boutique_type';
} elseif ($search) {
    $page_title = 'Recherche : ' . htmlspecialchars($search);
    $filter_type = 'search';
} elseif ($tag) {
    $page_title = 'Tag : ' . htmlspecialchars($tag);
    $filter_type = 'tag';
}

// Construction de la requête SQL
$sql = "
    SELECT 
        p.p_id,
        p.p_name,
        p.p_current_price,
        p.p_old_price,
        p.p_featured_photo,
        p.nom_boutique,
        p.p_is_featured,
        p.p_qty,
        ec.ecat_name as category,
        tb.type_boutique_nom as boutique_type
    FROM tbl_product p
    LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
    LEFT JOIN type_boutique tb ON p.type_boutique_id = tb.id
    WHERE p.p_is_active = 1
";

$params = [];

if ($category) {
    $sql .= " AND (ec.ecat_name LIKE ? OR 
                   EXISTS(SELECT 1 FROM tbl_mid_category mc WHERE mc.mcat_id = ec.mcat_id AND mc.mcat_name LIKE ?) OR
                   EXISTS(SELECT 1 FROM tbl_mid_category mc 
                          INNER JOIN tbl_top_category tc ON mc.tcat_id = tc.tcat_id 
                          WHERE mc.mcat_id = ec.mcat_id AND tc.tcat_name LIKE ?))";
    $params[] = '%' . $category . '%';
    $params[] = '%' . $category . '%';
    $params[] = '%' . $category . '%';
}

if ($boutique) {
    $sql .= " AND p.nom_boutique LIKE ?";
    $params[] = '%' . $boutique . '%';
}

if ($boutique_type) {
    $sql .= " AND tb.type_boutique_nom LIKE ?";
    $params[] = '%' . $boutique_type . '%';
}

if ($search) {
    $sql .= " AND (p.p_name LIKE ? OR p.p_description LIKE ? OR p.nom_boutique LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($tag) {
    // Mapping des tags
    $tag_filters = [
        'promo' => "p.p_old_price > p.p_current_price",
        'solde' => "p.p_old_price > p.p_current_price",
        'nouveau' => "p.p_id IN (SELECT p_id FROM tbl_product ORDER BY p_id DESC LIMIT 50)",
        'feat' => "p.p_is_featured = 1",
        'best' => "p.p_is_featured = 1",
        'pas cher' => "p.p_current_price < 50000"
    ];
    
    if (isset($tag_filters[$tag])) {
        $sql .= " AND " . $tag_filters[$tag];
    }
}

$sql .= " ORDER BY p.p_is_featured DESC, p.p_id DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_products = count($products);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Kimrah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
        }

        .header-banner {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }

        .header-banner h1 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .breadcrumb {
            background: rgba(255,255,255,0.2);
            padding: 12px 20px;
            border-radius: 10px;
        }

        .breadcrumb-item a {
            color: white;
            text-decoration: none;
        }

        .breadcrumb-item.active {
            color: rgba(255,255,255,0.8);
        }

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
            cursor: pointer;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .product-img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: #f5f5f5;
        }

        .product-body {
            padding: 20px;
        }

        .product-badges {
            display: flex;
            gap: 5px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .badge-custom {
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .product-title {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 44px;
        }

        .product-price {
            font-size: 22px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .old-price {
            text-decoration: line-through;
            color: #9ca3af;
            font-size: 14px;
            margin-left: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 100px 20px;
            background: white;
            border-radius: 15px;
        }

        .empty-state i {
            font-size: 80px;
            color: #d1d5db;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Header Banner -->
    <div class="header-banner">
        <div class="container">
            <h1><i class="fas fa-box-open"></i> <?php echo $page_title; ?></h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="search_ai.php">Recherche</a></li>
                    <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Stats -->
        <div class="stats-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1"><i class="fas fa-check-circle text-success"></i> <strong><?php echo $total_products; ?></strong> produit(s) trouvé(s)</h5>
                    <small class="text-muted">
                        <?php if ($filter_type === 'category'): ?>
                            <i class="fas fa-folder"></i> Filtré par catégorie
                        <?php elseif ($filter_type === 'boutique'): ?>
                            <i class="fas fa-store"></i> Filtré par boutique
                        <?php elseif ($filter_type === 'boutique_type'): ?>
                            <i class="fas fa-building"></i> Filtré par type de boutique
                        <?php elseif ($filter_type === 'search'): ?>
                            <i class="fas fa-search"></i> Résultats de recherche
                        <?php elseif ($filter_type === 'tag'): ?>
                            <i class="fas fa-tag"></i> Filtré par tag
                        <?php endif; ?>
                    </small>
                </div>
                <a href="search_ai.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left"></i> Retour à la recherche
                </a>
            </div>
        </div>

        <!-- Products Grid -->
        <?php if ($total_products > 0): ?>
            <div class="products-grid">
                <?php foreach ($products as $p): ?>
                    <div class="product-card" onclick="window.location.href='product.php?id=<?php echo $p['p_id']; ?>'">
                        <img src="<?php echo $p['p_featured_photo'] ? 'boutique/admin_fin/assets/uploads/' . $p['p_featured_photo'] : 'assets/placeholder.jpg'; ?>" 
                             class="product-img" 
                             alt="<?php echo htmlspecialchars($p['p_name']); ?>"
                             onerror="this.src='assets/placeholder.jpg'">
                        
                        <div class="product-body">
                            <div class="product-badges">
                                <?php if ($p['p_is_featured']): ?>
                                    <span class="badge-custom bg-warning text-dark">⭐ Mis en avant</span>
                                <?php endif; ?>
                                <?php if ($p['p_old_price'] > $p['p_current_price']): ?>
                                    <span class="badge-custom bg-danger text-white">🔥 Promo</span>
                                <?php endif; ?>
                                <?php if ($p['p_qty'] == 0): ?>
                                    <span class="badge-custom bg-secondary text-white">Rupture</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="product-title"><?php echo htmlspecialchars($p['p_name']); ?></div>
                            
                            <div class="mb-2">
                                <span class="product-price"><?php echo number_format($p['p_current_price'], 0, ',', ' '); ?> FCFA</span>
                                <?php if ($p['p_old_price'] > $p['p_current_price']): ?>
                                    <span class="old-price"><?php echo number_format($p['p_old_price'], 0, ',', ' '); ?> FCFA</span>
                                <?php endif; ?>
                            </div>
                            
                            <small class="text-muted">
                                <i class="fas fa-store"></i> <?php echo htmlspecialchars($p['nom_boutique'] ?: 'N/A'); ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3>Aucun produit trouvé</h3>
                <p class="text-muted mb-4">Essayez de modifier vos critères de recherche</p>
                <a href="search_ai.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-search"></i> Nouvelle recherche
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
