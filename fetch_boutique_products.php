<?php
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();
$id_boutique = $_POST['id_boutique'] ?? 0;
$search = trim($_POST['search'] ?? '');
$sort = $_POST['sort'] ?? 'default';
$category = $_POST['category'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM boutique WHERE id = ?");
$stmt->execute([$id_boutique]);
$boutique = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$boutique) exit("Boutique non trouvée.");

$nom_boutique = $boutique['nom_boutique'];

// --- Construction dynamique de la requête ---
$query = "
    SELECT p.*, tc.tcat_name, mc.mcat_name, ec.ecat_name
    FROM tbl_product p
    LEFT JOIN tbl_top_category tc ON p.tcat_id = tc.tcat_id
    LEFT JOIN tbl_mid_category mc ON p.mcat_id = mc.mcat_id
    LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
    WHERE p.nom_boutique = :nom_boutique AND p.p_is_active = 1
";

$params = [':nom_boutique' => $nom_boutique];

// Filtrage recherche
if (!empty($search)) {
    $query .= " AND (p.p_name LIKE :search OR p.p_description LIKE :search)";
    $params[':search'] = "%$search%";
}

// Filtrage catégorie
if (!empty($category)) {
    $query .= " AND p.tcat_id = :category";
    $params[':category'] = $category;
}

// Tri
switch ($sort) {
    case 'price-low':
        $query .= " ORDER BY p.p_current_price ASC";
        break;
    case 'price-high':
        $query .= " ORDER BY p.p_current_price DESC";
        break;
    case 'date':
        $query .= " ORDER BY p.date_publication DESC";
        break;
    case 'popularity':
        $query .= " ORDER BY p.p_total_view DESC";
        break;
    default:
        $query .= " ORDER BY p.p_id DESC";
        break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($produits)) {
    echo "<p class='text-center text-muted my-5'>Aucun produit trouvé.</p>";
    exit;
}

// ---- AFFICHAGE ----
foreach ($produits as $p) {
?>
    <div class="product-wrap">
        <div class="product product-simple text-center">
            <figure class="product-media">
                <a href="product.php?id=<?= $p['p_id'] ?>">
                    <img src="assets/uploads/<?= htmlspecialchars($p['p_featured_photo']) ?>"
                         alt="<?= htmlspecialchars($p['p_name']) ?>" width="300" height="338" />
                </a>
                <div class="product-action-vertical">
                    <a href="#" class="btn-product-icon btn-wishlist w-icon-heart"
                       title="Ajouter à la liste de souhaits"></a>
                    <a href="#" class="btn-product-icon btn-compare w-icon-compare"
                       title="Comparer"></a>
                </div>
                <div class="product-action">
                    <a href="product.php?id=<?= $p['p_id'] ?>" class="btn-product btn-quickview" title="Voir le produit">Voir</a>
                </div>
            </figure>
            <div class="product-details">
                <h4 class="product-name">
                    <a href="product.php?id=<?= $p['p_id'] ?>"><?= htmlspecialchars($p['p_name']) ?></a>
                </h4>
                <div class="product-pa-wrapper">
                    <div class="product-price text-dark">
                        <?= number_format($p['p_current_price'], 2, ',', ' ') ?> FC
                    </div>
                    <div class="product-action">
                        <a href="#" class="btn-cart btn-product btn btn-icon-right btn-link btn-underline">
                            Ajouter au panier
                        </a>
                    </div>
                </div>
                <small class="text-muted"><?= htmlspecialchars($p['tcat_name'] ?? '') ?> / <?= htmlspecialchars($p['mcat_name'] ?? '') ?></small>
            </div>
        </div>
    </div>
<?php
}
?>
