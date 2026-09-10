php


// Récupération de la boutique via l’ID dans l’URL
$id_boutique = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Vérification boutique existante
$stmt = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ?");
$stmt->execute([$id_boutique]);
$boutique = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$boutique) {
    echo "<div class='alert alert-danger text-center mt-5'>Boutique introuvable</div>";
    exit;
}

$nom_boutique = $boutique['nom_boutique'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Produits de <?= htmlspecialchars($nom_boutique) ?></title>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* ---------------- SKELETON PREMIUM ---------------- */
        .skeleton-card {
            background-color: #f0f0f0;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
            position: relative;
        }
        .skeleton-card::after {
            content: "";
            position: absolute;
            top: 0;
            left: -150px;
            height: 100%;
            width: 150px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            animation: loading 1.2s infinite;
        }
        @keyframes loading {
            0% { left: -150px; }
            100% { left: 100%; }
        }
        .skeleton-img {
            width: 100%;
            height: 180px;
            background-color: #e0e0e0;
        }
        .skeleton-text {
            height: 16px;
            background-color: #e0e0e0;
            margin: 10px 15px;
            border-radius: 4px;
        }
        .skeleton-price {
            height: 20px;
            width: 50%;
            background-color: #e0e0e0;
            margin: 10px 15px;
            border-radius: 4px;
        }
        .skeleton-badge {
            height: 14px;
            width: 30%;
            background-color: #e0e0e0;
            margin: 5px 15px;
            border-radius: 4px;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <h3 class="mb-4">Produits de la boutique : <span class="text-primary"><?= htmlspecialchars($nom_boutique) ?></span></h3>

    <!-- 🔍 FILTRES -->
    <div class="row mb-3">
        <div class="col-md-3 mb-2">
            <select id="filtre-categorie" class="form-control">
                <option value="">Toutes les catégories</option>
                <?php
                $cats = $pdo->prepare("
                    SELECT DISTINCT tcat_id,
                    (SELECT tcat_name FROM tbl_top_category WHERE tbl_top_category.tcat_id = tbl_product.tcat_id) AS cat_name
                    FROM tbl_product WHERE nom_boutique = ?
                ");
                $cats->execute([$nom_boutique]);
                foreach ($cats as $cat) {
                    echo "<option value='{$cat['tcat_id']}'>{$cat['cat_name']}</option>";
                }
                ?>
            </select>
        </div>
        <div class="col-md-3 mb-2">
            <select id="filtre-tri" class="form-control">
                <option value="">Trier par</option>
                <option value="recent">Plus récents</option>
                <option value="prix_asc">Prix croissant</option>
                <option value="prix_desc">Prix décroissant</option>
            </select>
        </div>
        <div class="col-md-3 mb-2">
            <input type="text" id="filtre-recherche" class="form-control" placeholder="Rechercher un produit...">
        </div>
        <div class="col-md-3 mb-2">
            <select id="filtre-offre" class="form-control">
                <option value="">Toutes les offres</option>
                <option value="1">Offres spéciales</option>
                <option value="0">Produits normaux</option>
            </select>
        </div>
    </div>

    <!-- 🧾 Barre d'infos -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p id="info-produits" class="text-muted m-0"></p>
    </div>

    <!-- 🧱 Contenu dynamique -->
    <div id="produits-resultats" class="row">
        <!-- Skeleton initial -->
        <div id="loader" class="w-100 my-4">
            <?php for ($i=0;$i<4;$i++): ?>
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="skeleton-card">
                    <div class="skeleton-img"></div>
                    <div class="skeleton-text"></div>
                    <div class="skeleton-price"></div>
                    <div class="skeleton-badge"></div>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- 🔢 Pagination AJAX -->
    <div id="pagination-container" class="text-center mt-4"></div>
</div>

<script>
$(document).ready(function() {
    let page = 1;
    let totalProduits = 0;

    function chargerProduits(resetPage=false) {
        if(resetPage) page=1;
        $('#loader').show();

        $.ajax({
            url: 'ajax_filtre_boutique.php',
            method: 'POST',
            data: {
                id_boutique: <?= $id_boutique ?>,
                categorie: $('#filtre-categorie').val(),
                tri: $('#filtre-tri').val(),
                recherche: $('#filtre-recherche').val(),
                offre: $('#filtre-offre').val(),
                page: page
            },
            success: function(data) {
                $('#loader').hide();
                let response = JSON.parse(data);

                if(page === 1) $('#produits-resultats').html(response.html);
                else $('#produits-resultats').append(response.html);

                totalProduits = response.total;
                let debut = (page-1)*response.limit + 1;
                let fin = Math.min(page*response.limit, totalProduits);
                $('#info-produits').text(totalProduits>0 ? `Affichage de ${debut}–${fin} sur ${totalProduits} produit(s)` : "Aucun produit trouvé");

                if(response.has_more) $('#pagination-container').html('<button id="load-more" class="btn btn-outline-primary px-4">Charger plus</button>');
                else $('#pagination-container').html('');
            },
            error: function() {
                $('#loader').hide();
                $('#produits-resultats').html("<div class='col-12 text-center text-danger'>Erreur lors du chargement des produits.</div>");
            }
        });
    }

    $('#filtre-categorie, #filtre-tri, #filtre-offre').on('change', ()=>chargerProduits(true));
    $('#filtre-recherche').on('keyup', ()=>chargerProduits(true));
    $(document).on('click','#load-more',()=>{ page++; chargerProduits(false); });

    // Chargement initial
    chargerProduits();
});
</script>
</body>
</html>


-----------------------------------------------------------
<?php
ob_start();
session_start();
include("style/admin/inc/config.php");

$id_boutique = $_POST['id_boutique'] ?? 0;
$categorie = $_POST['categorie'] ?? '';
$tri = $_POST['tri'] ?? '';
$recherche = $_POST['recherche'] ?? '';
$offre = $_POST['offre'] ?? '';
$page = $_POST['page'] ?? 1;
$limit = 8;
$offset = ($page-1)*$limit;

// Nom boutique
$stmt = $pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id=?");
$stmt->execute([$id_boutique]);
$nom_boutique = $stmt->fetchColumn();
if(!$nom_boutique) {
    echo json_encode(['html'=>"<div class='col-12 text-center text-danger'>Boutique introuvable</div>",'has_more'=>false]);
    exit;
}

// Construction query
$query = "FROM tbl_product WHERE nom_boutique=:boutique AND p_is_active=1";
$params = [':boutique'=>$nom_boutique];

if($categorie) { $query .= " AND tcat_id=:categorie"; $params[':categorie']=$categorie; }
if($recherche) { $query .= " AND p_name LIKE :recherche"; $params[':recherche']="%$recherche%"; }
if($offre !== '') { $query .= " AND offre_speciale=:offre"; $params[':offre']=$offre; }

// Tri
switch($tri){
    case 'recent': $order="ORDER BY date_publication DESC"; break;
    case 'prix_asc': $order="ORDER BY p_current_price ASC"; break;
    case 'prix_desc': $order="ORDER BY p_current_price DESC"; break;
    default: $order="ORDER BY p_id DESC";
}

// Total
$stmtCount = $pdo->prepare("SELECT COUNT(*) $query");
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();

// Produits
$stmt = $pdo->prepare("SELECT * $query $order LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// HTML produit
$html = '';
foreach($produits as $p){
    $photo = htmlspecialchars($p['p_featured_photo']);
    $nom = htmlspecialchars($p['p_name']);
    $prix = number_format($p['p_current_price'],0,',',' ');
    $offreBadge = ($p['offre_speciale']==1) ? "<span class='badge bg-danger ms-1'>Offre spéciale</span>":"";

    $html .= "
    <div class='col-md-3 col-sm-6 mb-4'>
        <div class='card h-100 shadow-sm border-0'>
            <img src='assets/uploads/$photo' class='card-img-top' alt='$nom'>
            <div class='card-body'>
                <h6 class='card-title mb-1'>$nom</h6>
                <p class='text-danger fw-bold mb-2'>$prix FC</p>
                $offreBadge
            </div>
        </div>
    </div>";
}

$has_more = ($offset+$limit)<$total;

echo json_encode([
    'html'=>$html ?: "<div class='col-12 text-center text-muted'>Aucun produit trouvé.</div>",
    'has_more'=>$has_more,
    'total'=>(int)$total,
    'limit'=>$limit
]);
