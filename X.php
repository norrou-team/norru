
<?php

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
        <option value="reco">Recommandés</option> <!-- ← Ajouté -->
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
    let loading = false;
    let has_more = true;
    let currentRequest = null; // 🧠 Pour annuler les anciennes requêtes AJAX

    function loaderHTML() {
        return `
        <div class="col-12 text-center py-3 skeleton-loader">
            <span class="spinner-border text-primary" role="status"></span> Chargement...
        </div>`;
    }

    // 🔄 Fonction principale de chargement des produits
    function chargerProduits(reset = false) {
        if (loading) {
            if (currentRequest) currentRequest.abort(); // ⛔ annule l'ancienne requête
        }

        if (reset) {
            page = 1;
            has_more = true;
            $('#produits-resultats').html('');
        }

        if (!has_more) return;
        loading = true;
        $('#produits-resultats').append(loaderHTML());

        currentRequest = $.ajax({
            url: 'ajax_filtre_boutique.php',
            method: 'POST',
            data: {
                id_boutique: <?= $id_boutique ?>,
                cust_id: <?= $_SESSION['customer']['cust_id'] ?? 0 ?>,
                categorie: $('#filtre-categorie').val(),
                tri: $('#filtre-tri').val(),
                recherche: $('#filtre-recherche').val(),
                offre: $('#filtre-offre').val(),
                page: page
            },
            timeout: 12000, // 12 secondes max
            success: function(response) {
                $('#produits-resultats .skeleton-loader').remove();
                loading = false;

                let res;
                try {
                    res = typeof response === "string" ? JSON.parse(response) : response;
                } catch (e) {
                    $('#produits-resultats').html("<div class='col-12 text-center text-danger'>Erreur de format des données.</div>");
                    return;
                }

                if (page === 1) $('#produits-resultats').html(res.html);
                else $('#produits-resultats').append(res.html);

                // 🧾 Mise à jour du texte d'information
                let debut = (page - 1) * res.limit + 1;
                let fin = Math.min(page * res.limit, res.total);
                if (res.total > 0)
                    $('#info-produits').text(`Affichage de ${debut}–${fin} sur ${res.total} produit(s)`);
                else
                    $('#info-produits').text("Aucun produit trouvé");

                has_more = res.has_more;
                page++;
            },
            error: function(xhr, status) {
                $('#produits-resultats .skeleton-loader').remove();
                loading = false;

                if (status !== "abort") {
                    $('#produits-resultats').html("<div class='col-12 text-center text-danger'>Erreur lors du chargement des produits.</div>");
                }
            }
        });
    }

    // 🎯 Rafraîchissement automatique sur changement de filtre ou tri
    $('#filtre-categorie, #filtre-tri, #filtre-offre').on('change', function() {
        chargerProduits(true);
    });

    $('#filtre-recherche').on('keyup', function() {
        chargerProduits(true);
    });

    // 🔁 Scroll infini
    $(window).scroll(function() {
        if ($(window).scrollTop() + $(window).height() > $(document).height() - 150) {
            chargerProduits();
        }
    });

    // 🚀 Chargement initial
    chargerProduits();
});
</script>
--------------------------------------------------$_COOKIE
<?php
session_start();
include("style/admin/inc/config.php");

$id_boutique = intval($_POST['id_boutique'] ?? 0);
$categorie = $_POST['categorie'] ?? '';
$tri = $_POST['tri'] ?? '';
$recherche = $_POST['recherche'] ?? '';
$offre = $_POST['offre'] ?? '';
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 8;
$offset = ($page - 1) * $limit;

if (!$id_boutique) {
    echo json_encode(['html' => '<div class="col-12 text-center">Boutique non spécifiée</div>', 'has_more' => false, 'total' => 0, 'limit' => $limit]);
    exit;
}

$html = '';
$has_more = false;
$total = 0;

// Filtres communs
$where = "nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=$id_boutique) AND p_is_active=1";
if (!empty($categorie)) $where .= " AND tcat_id=" . intval($categorie);
if (!empty($offre)) $where .= " AND offre_speciale=1";
if (!empty($recherche)) {
    $rech = "%".addslashes($recherche)."%";
    $where .= " AND (p_name LIKE '$rech' OR p_short_description LIKE '$rech')";
}

try {
    if ($tri == 'reco' || $tri == 'recommande') {

        $cust_id = isset($_SESSION['customer']['cust_id']) ? $_SESSION['customer']['cust_id'] : 0;

        // ----------- CACHE AVANCÉ -----------
        $cache_dir = __DIR__ . "/cache";
        if (!is_dir($cache_dir)) mkdir($cache_dir, 0777, true);

        $cache_key = "reco_{$id_boutique}_{$cust_id}.json";
        $cache_file = "$cache_dir/$cache_key";
        $cache_duration = 60; // 60 secondes

        $is_cache_valid = false;

        // Vérifie si le cache est encore valide
        if (file_exists($cache_file)) {
            $cache_age = time() - filemtime($cache_file);
            if ($cache_age < $cache_duration) {
                $is_cache_valid = true;
            } else {
                unlink($cache_file); // Supprime le cache expiré
            }
        }

        // Vérifie s’il y a eu un nouveau produit publié récemment (invalidate cache)
        $stmt = $pdo->prepare("SELECT MAX(UNIX_TIMESTAMP(date_publication)) as last_update FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=?)");
        $stmt->execute([$id_boutique]);
        $last_update = $stmt->fetchColumn();

        if ($is_cache_valid && filemtime($cache_file) > $last_update) {
            $output = file_get_contents($cache_file);
        } else {
            // Exécute le script Python pour les recommandations

            $cust_id = isset($_SESSION['customer']['cust_id']) ? $_SESSION['customer']['cust_id'] : '0';
$command = "py recommandation_boutique.py " . escapeshellarg($boutique) . " " . escapeshellarg($cust_id);
$output = shell_exec($command);


            if (!empty($output)) {
                file_put_contents($cache_file, $output);
            }
        }

        $reco = json_decode($output, true);

        if (!is_array($reco) || empty($reco)) {
            echo json_encode(['html' => '<div class="col-12 text-center">Aucun produit recommandé</div>', 'has_more' => false, 'total' => 0, 'limit' => $limit]);
            exit;
        }

        $ids = implode(',', array_map('intval', $reco));
        $stmt = $pdo->query("SELECT * FROM tbl_product WHERE p_id IN ($ids)");
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = count($produits);
        $has_more = false;
    }
    else {
        // -------- Tri classique --------
        $order = "ORDER BY date_publication DESC";
        if ($tri == 'prix_asc') $order = "ORDER BY p_current_price ASC";
        if ($tri == 'prix_desc') $order = "ORDER BY p_current_price DESC";
        if ($tri == 'recent') $order = "ORDER BY date_publication DESC";
        if ($tri == 'populaire') $order = "ORDER BY p_total_view DESC";

        $stmt = $pdo->query("SELECT COUNT(*) FROM tbl_product WHERE $where");
        $total = $stmt->fetchColumn();

        $stmt = $pdo->query("SELECT * FROM tbl_product WHERE $where $order LIMIT $limit OFFSET $offset");
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $has_more = ($offset + $limit < $total);
    }

    // ---------- CONSTRUCTION HTML ----------
    if ($total > 0) {
        foreach ($produits as $p) {
            $html .= "
            <div class='col-md-3 col-sm-6 mb-3'>
                <div class='card product-card'>
                    <img src='assets/uploads/{$p['p_featured_photo']}' class='card-img-top' alt='{$p['p_name']}'>
                    <div class='card-body'>
                        <h6 class='card-title'>{$p['p_name']}</h6>
                        <p class='text-muted mb-1'>{$p['p_current_price']} FC</p>
                        <a href='product.php?id={$p['p_id']}' class='btn btn-sm btn-primary'>Voir</a>
                    </div>
                </div>
            </div>";
        }
    } else {
        $html = "<div class='col-12 text-center'>Aucun produit trouvé</div>";
    }

    echo json_encode(['html' => $html, 'has_more' => $has_more, 'total' => $total, 'limit' => $limit]);

} catch (Exception $e) {
    echo json_encode(['html' => '<div class="col-12 text-center text-danger">Erreur : '.$e->getMessage().'</div>', 'has_more' => false, 'total' => 0, 'limit' => $limit]);
}
?>
