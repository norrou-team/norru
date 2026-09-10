
<?php
// boutique.php?id=17

$id_boutique = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id=?");
$stmt->execute([$id_boutique]);
$boutique = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$boutique) { echo "<div class='alert alert-danger'>Boutique introuvable</div>"; exit; }
$nom_boutique = $boutique['nom_boutique'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Produits - <?= htmlspecialchars($nom_boutique) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container mt-4">
    <h3>Produits : <span class="text-primary"><?= htmlspecialchars($nom_boutique) ?></span></h3>

    <div class="row mb-3">
        <div class="col-md-3">
            <select id="filtre-categorie" class="form-control">
                <option value="">Toutes catégories</option>
                <?php
                $stmtCats = $pdo->prepare("SELECT DISTINCT tc.tcat_id, tc.tcat_name
                    FROM tbl_product p
                    JOIN tbl_top_category tc ON p.tcat_id = tc.tcat_id
                    WHERE p.nom_boutique = ? AND p.p_is_active = 1");
                $stmtCats->execute([$nom_boutique]);
                foreach ($stmtCats->fetchAll(PDO::FETCH_ASSOC) as $c) {
                    echo "<option value='{$c['tcat_id']}'>".htmlspecialchars($c['tcat_name'])."</option>";
                }
                ?>
            </select>
        </div>

        <div class="col-md-3">
            <select id="filtre-tri" class="form-control">
                <option value="">Trier par</option>
                <option value="recent">Plus récents</option>
                <option value="prix_asc">Prix croissant</option>
                <option value="prix_desc">Prix décroissant</option>
                <option value="reco">Recommandés</option>
            </select>
        </div>

        <div class="col-md-3">
            <input id="filtre-recherche" class="form-control" placeholder="Rechercher...">
        </div>

        <div class="col-md-3">
            <select id="filtre-offre" class="form-control">
                <option value="">Toutes offres</option>
                <option value="1">Offres spéciales</option>
                <option value="0">Produits normaux</option>
            </select>
        </div>
    </div>

    <div id="info-produits" class="text-muted mb-3"></div>
    <div id="produits-resultats" class="row">
        <!-- skeleton initial -->
        <div id="skeleton" class="w-100 my-4">
            <?php for ($i=0;$i<4;$i++): ?>
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="skeleton-card">
                    <div class="skeleton-img"></div>
                    <div class="skeleton-text"></div>
                    <div class="skeleton-price"></div>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <div id="pagination-container" class="text-center mt-4"></div>
</div>

<script>
const BOUTIQUE_ID = <?= (int)$id_boutique ?>;
let page = 1, loading = false, has_more = true, currentRequest = null;

function loaderHTML(){
    return '<div class="col-12 text-center py-3 skeleton-loader"><span class="spinner-border spinner-border-sm"></span> Chargement...</div>';
}

function chargerProduits(reset=false){
    if(loading && currentRequest) currentRequest.abort();
    if(reset){ page = 1; has_more = true; $('#produits-resultats').html(''); }
    if(!has_more) return;

    loading = true;
    $('#produits-resultats').append(loaderHTML());

    currentRequest = $.ajax({
        url: 'ajax_filtre_boutique.php',
        method: 'POST',
        data: {
            id_boutique: BOUTIQUE_ID,
            cust_id: <?= (int)($_SESSION['customer']['cust_id'] ?? 0) ?>,
            categorie: $('#filtre-categorie').val(),
            tri: $('#filtre-tri').val(),
            recherche: $('#filtre-recherche').val(),
            offre: $('#filtre-offre').val(),
            page: page
        },
        timeout: 15000,
        success: function(res) {
            $('#produits-resultats .skeleton-loader').remove();
            if (typeof res === 'string') res = JSON.parse(res);
            if (page === 1) $('#produits-resultats').html(res.html);
            else $('#produits-resultats').append(res.html);

            let debut = (page-1)*res.limit + 1;
            let fin = Math.min(page * res.limit, res.total);
            $('#info-produits').text(res.total>0 ? `Affichage ${debut}–${fin} sur ${res.total}` : 'Aucun produit trouvé');

            has_more = res.has_more;
            page++;
            loading = false;
            currentRequest = null;
        },
        error: function(xhr, status){
            $('#produits-resultats .skeleton-loader').remove();
            if(status !== 'abort'){
                $('#produits-resultats').html("<div class='col-12 text-center text-danger'>Erreur lors du chargement des produits.</div>");
            }
            loading = false;
            currentRequest = null;
        }
    });
}

$('#filtre-categorie, #filtre-tri, #filtre-offre').on('change', ()=>chargerProduits(true));
$('#filtre-recherche').on('keyup', ()=>chargerProduits(true));
$(window).on('scroll', ()=>{ if($(window).scrollTop()+$(window).height() > $(document).height() - 150) chargerProduits(); });

// initial
chargerProduits();
</script>
</body>
</html>

-------------------------------------
<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json');

$id_boutique = intval($_POST['id_boutique'] ?? 0);
$cust_id = intval($_POST['cust_id'] ?? 0);
$tri = $_POST['tri'] ?? '';
$categorie = $_POST['categorie'] ?? '';
$recherche = $_POST['recherche'] ?? '';
$offre = $_POST['offre'] ?? '';
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 12;
$offset = ($page-1)*$limit;

$html = '';
$total = 0;
$has_more = false;

// ---------- PRODUITS RECOMMANDÉS ----------
if ($tri === 'reco') {
    $ids = null;
    $output = null;
    $return_var = 1;

    // Essayer plusieurs commandes Python
    $python_cmds = ['python3', 'python', 'py'];
    foreach ($python_cmds as $cmd) {
        $command = escapeshellcmd($cmd) . ' ' . escapeshellarg(__DIR__.'/get_recommendations.py') . 
                   ' ' . escapeshellarg($id_boutique) . ' ' . escapeshellarg($cust_id) . ' 2>&1';
        exec($command, $output_lines, $return_var);

        if ($return_var === 0 && !empty($output_lines)) {
            // récupérer uniquement la dernière ligne non vide (JSON)
            $lines = array_filter($output_lines, fn($l) => trim($l) !== '');
            $output = end($lines);
            break;
        }
    }

    // Debug : sauvegarde sortie Python
    file_put_contents(__DIR__.'/debug_python.txt', print_r($output_lines, true));

    // Décoder JSON
    if ($output) {
        $decoded = json_decode($output, true);
        if (is_array($decoded)) $ids = $decoded;
    }

    // Si ids valides, récupérer produits
    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id IN ($placeholders) AND p_is_active=1");
        $stmt->execute($ids);
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($ids as $pid) {
            foreach ($produits as $p) {
                if ($p['p_id'] == $pid) {
                    $html .= "<div class='col-md-3 col-sm-6 mb-4'>
                        <div class='card'>
                            <img src='uploads/{$p['p_featured_photo']}' class='card-img-top' alt='".htmlspecialchars($p['p_name'])."'>
                            <div class='card-body'>
                                <h5 class='card-title'>".htmlspecialchars($p['p_name'])."</h5>
                                <p class='card-text'>".htmlspecialchars($p['p_short_description'])."</p>
                                <p class='text-primary'>FC {$p['p_current_price']}</p>
                            </div>
                        </div>
                    </div>";
                }
            }
        }
        $total = count($produits);
        if ($total === 0) $html = "<div class='col-12 text-center text-muted'>Aucun produit recommandé</div>";
    } else {
        // fallback : produits populaires
        $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=?) AND p_is_active=1 ORDER BY p_total_view DESC LIMIT ?");
        $stmt->execute([$id_boutique, $limit]);
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $html = '';
        foreach ($produits as $p) {
            $html .= "<div class='col-md-3 col-sm-6 mb-4'>
                        <div class='card'>
                            <img src='uploads/{$p['p_featured_photo']}' class='card-img-top' alt='".htmlspecialchars($p['p_name'])."'>
                            <div class='card-body'>
                                <h5 class='card-title'>".htmlspecialchars($p['p_name'])."</h5>
                                <p class='card-text'>".htmlspecialchars($p['p_short_description'])."</p>
                                <p class='text-primary'>FC {$p['p_current_price']}</p>
                            </div>
                        </div>
                    </div>";
        }
        $total = count($produits);
        if ($total === 0) $html = "<div class='col-12 text-center text-muted'>Aucun produit trouvé</div>";
    }

    $has_more = false;

} else {
    // ---------- PRODUITS NORMAUX ----------
    $sql = "SELECT * FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=?) AND p_is_active=1";
    $params = [$id_boutique];

    if ($categorie) { $sql .= " AND tcat_id=?"; $params[] = $categorie; }
    if ($offre !== '') { $sql .= " AND offre_speciale=?"; $params[] = $offre; }
    if ($recherche) { $sql .= " AND p_name LIKE ?"; $params[] = "%$recherche%"; }

    switch($tri){
        case 'recent': $sql.=" ORDER BY date_publication DESC"; break;
        case 'prix_asc': $sql.=" ORDER BY p_current_price ASC"; break;
        case 'prix_desc': $sql.=" ORDER BY p_current_price DESC"; break;
        default: $sql.=" ORDER BY p_id DESC"; break;
    }

    $sql .= " LIMIT $offset,$limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=?) AND p_is_active=1");
    $stmtTotal->execute([$id_boutique]);
    $total = $stmtTotal->fetchColumn();

    $html = '';
    foreach ($produits as $p) {
        $html .= "<div class='col-md-3 col-sm-6 mb-4'>
                    <div class='card'>
                        <img src='uploads/{$p['p_featured_photo']}' class='card-img-top' alt='".htmlspecialchars($p['p_name'])."'>
                        <div class='card-body'>
                            <h5 class='card-title'>".htmlspecialchars($p['p_name'])."</h5>
                            <p class='card-text'>".htmlspecialchars($p['p_short_description'])."</p>
                            <p class='text-primary'>FC {$p['p_current_price']}</p>
                        </div>
                    </div>
                </div>";
    }

    if (!$produits) $html = "<div class='col-12 text-center text-muted'>Aucun produit trouvé</div>";
    $has_more = ($total > $page * $limit);
}

echo json_encode([
    'html' => $html,
    'total' => $total,
    'limit' => $limit,
    'has_more' => $has_more
]);
