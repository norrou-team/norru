
<?php


$id_boutique = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Vérification boutique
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
/* Skeleton Loader */
.skeleton-card { background:#f0f0f0;border-radius:8px;margin-bottom:20px;position:relative;overflow:hidden; }
.skeleton-card::after { content:"";position:absolute;top:0;left:-150px;width:150px;height:100%;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.4),transparent);animation:loading 1.2s infinite;}
@keyframes loading {0%{left:-150px;}100%{left:100%;}}
.skeleton-img{width:100%;height:180px;background:#e0e0e0;}
.skeleton-text{height:16px;background:#e0e0e0;margin:10px 15px;border-radius:4px;}
.skeleton-price{height:20px;width:50%;background:#e0e0e0;margin:10px 15px;border-radius:4px;}
.skeleton-badge{height:14px;width:30%;background:#e0e0e0;margin:5px 15px;border-radius:4px;}
</style>
</head>
<body>
<div class="container mt-4">
<h3 class="mb-4">Produits de la boutique : <span class="text-primary"><?= htmlspecialchars($nom_boutique) ?></span></h3>

<!-- Filtres -->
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
foreach ($cats as $cat) echo "<option value='{$cat['tcat_id']}'>{$cat['cat_name']}</option>";
?>
</select>
</div>
<div class="col-md-3 mb-2">
<select id="filtre-tri" class="form-control">
<option value="">Trier par</option>
<option value="recent">Plus récents</option>
<option value="prix_asc">Prix croissant</option>
<option value="prix_desc">Prix décroissant</option>
<option value="reco">Recommandés</option>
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

<!-- Info produits -->
<div class="d-flex justify-content-between align-items-center mb-3">
<p id="info-produits" class="text-muted m-0"></p>
</div>

<!-- Résultats -->
<div id="produits-resultats" class="row">
<?php for($i=0;$i<4;$i++): ?>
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

<!-- Pagination -->
<div id="pagination-container" class="text-center mt-4"></div>
</div>

<script>
$(function() {
let page=1, loading=false, has_more=true, currentRequest=null;

function loaderHTML() {
return `<div class="col-12 text-center py-3 skeleton-loader"><span class="spinner-border text-primary"></span> Chargement...</div>`;
}

function chargerProduits(reset=false){
if(loading && currentRequest) currentRequest.abort();
if(reset){page=1; has_more=true; $('#produits-resultats').html('');}
if(!has_more) return;
loading=true;
$('#produits-resultats').append(loaderHTML());

currentRequest = $.ajax({
url:'ajax_filtre_boutique.php',
method:'POST',
data:{
id_boutique: <?= $id_boutique ?>,
cust_id: <?= $_SESSION['customer']['cust_id'] ?? 0 ?>,
categorie: $('#filtre-categorie').val(),
tri: $('#filtre-tri').val(),
recherche: $('#filtre-recherche').val(),
offre: $('#filtre-offre').val(),
page: page
},
timeout:12000,
success:function(response){
$('#produits-resultats .skeleton-loader').remove();
loading=false;

let res;
try{res = typeof response==='string'?JSON.parse(response):response;}
catch(e){
$('#produits-resultats').html("<div class='col-12 text-center text-danger'>Erreur de format des données.</div>");
return;
}

if(page===1) $('#produits-resultats').html(res.html);
else $('#produits-resultats').append(res.html);

let debut=(page-1)*res.limit+1;
let fin=Math.min(page*res.limit,res.total);
$('#info-produits').text(res.total>0?`Affichage de ${debut}–${fin} sur ${res.total} produit(s)`:"Aucun produit trouvé");

has_more=res.has_more;
page++;
},
error:function(xhr,status){
$('#produits-resultats .skeleton-loader').remove();
loading=false;
if(status!=="abort")
$('#produits-resultats').html("<div class='col-12 text-center text-danger'>Erreur lors du chargement des produits.</div>");
}
});
}

$('#filtre-categorie,#filtre-tri,#filtre-offre').on('change',()=>chargerProduits(true));
$('#filtre-recherche').on('keyup',()=>chargerProduits(true));
$(window).scroll(()=>{if($(window).scrollTop()+$(window).height()>$(document).height()-150) chargerProduits();});

chargerProduits();
});
</script>
</body>
</html>





























                                            <div class="product-wrap">
                                                <div class="product product-simple text-center">
                                                    <figure class="product-media">
                                                        <a href="product-default.html">
                                                            <img src="assets/images/shop/12.jpg" alt="Product"
                                                                width="300" height="338" />
                                                        </a>
                                                        <div class="product-action-vertical">
                                                            <a href="#"
                                                                class="btn-product-icon btn-wishlist w-icon-heart"
                                                                title="Add to wishlist"></a>
                                                            <a href="#"
                                                                class="btn-product-icon btn-compare w-icon-compare"
                                                                title="Add to Compare"></a>
                                                        </div>
                                                        <div class="product-action">
                                                            <a href="#" class="btn-product btn-quickview"
                                                                title="Quick View">Quick
                                                                View</a>
                                                        </div>
                                                    </figure>
                                                    <div class="product-details">
                                                        <h4 class="product-name"><a href="product-default.html">Classic
                                                                Simple Backpack</a></h4>
                                                        <div class="ratings-container">
                                                            <div class="ratings-full">
                                                                <span class="ratings" style="width: 100%;"></span>
                                                                <span class="tooltiptext tooltip-top"></span>
                                                            </div>
                                                            <a href="product-default.html" class="rating-reviews">(9
                                                                reviews)</a>
                                                        </div>
                                                        <div class="product-pa-wrapper">
                                                            <div class="product-price">$85.00</div>
                                                            <div class="product-action">
                                                                <a href="#"
                                                                    class="btn-cart btn-product btn btn-icon-right btn-link btn-underline">Add
                                                                    To Cart</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                    </div>



                                    <div class="tab-pane" id="tab-2">
                                        <p class="mb-4"><strong>L</strong>orem ipsum dolor sit amet, consectetur
                                            adipiscing elit,
                                            sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                                            Venenatis tellus in metus vulputate eu scelerisque felis. Vel
                                            pretium lectus quam id leo in vitae turpis massa. Nunc id cursus
                                            metus aliquam. Libero id faucibus nisl tincidunt eget. Aliquam
                                            id diam maecenas ultricies mi eget mauris.</p>
                                        <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                            sed do eiusmod tempor incididunt tellus in metus vulputate eu scelerisque
                                            felis. Vel pretium lectus quam id leo. id faucibus nisl tincidunt eget.
                                            Aliquam id diam maecenas ultricies mi eget mauris. ut labore et dolore magna
                                            aliqua. Venenatis.</p>
                                    </div>
                                    <div class="tab-pane" id="tab-3">
                                        <div class="policies-area">
                                            <h3 class="title">Shipping Policy</h3>
                                            <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                                sed do eiusmod tempor incididunt arcu cursus. Sagittis id consectetur
                                                purus
                                                ut. Tellus rutrum tellus pelle.</p>
                                        </div>
                                        <div class="policies-area">
                                            <h3 class="title">Refund Policy</h3>
                                            <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                                sed do eiusmod tempor incididunt arcu cursus. Sagittis id consectetur
                                                purus ut. Tellus rutrum tellus pelle.</p>
                                        </div>
                                        <div class="policies-area">
                                            <h3 class="title text-left">Cancellation / Return / Exchange Policy</h3>
                                            <p><strong>L</strong>orem ipsum dolor sit amet, consectetur adipiscing elit,
                                                sed do eiusmod tempor incididunt arcu cursus. Sagittis id consectetur
                                                purus ut. Tellus rutrum tellus pelle.</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="tab-4">
                                        <div class="review-area">
                                            <h3 class="title font-weight-bold mb-5">Write A Review</h3>
                                            <input name="review" type="text" class="form-control"
                                                placeholder="your review">
                                            <button class="btn btn-rounded">Add Your Review</button>
                                        </div>
                                        <!-- End of Reveiw Area -->
                                        <div class="review-area">
                                            <h3 class="title font-weight-bold mb-5">Reviews</h3>
                                            <div class="reviewers d-flex align-items-center flex-wrap mb-7">
                                                <div class="reviewers-picture d-flex mr-2">
                                                    <figure>
                                                        <img src="assets/images/vendor/wcfm/avatar.png" alt="Avatar"
                                                            width="113" height="112" />
                                                    </figure>
                                                    <figure>
                                                        <img src="assets/images/vendor/wcfm/avatar.png" alt="Avatar"
                                                            width="113" height="112" />
                                                    </figure>
                                                    <figure>
                                                        <img src="assets/images/vendor/wcfm/avatar.png" alt="Avatar"
                                                            width="113" height="112" />
                                                    </figure>
                                                </div>
                                                <div class="reviewer-name">
                                                    <a href="#" class="font-weight-bold mr-1">John Doe</a>has reviewed
                                                    this store
                                                </div>
                                            </div>
                                            <!-- End of Reviewers -->
                                            <div class="review-ratings">
                                                <div class="review-ratings-left mr-auto">
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Feature</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Varity</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Flexibility</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Delivery</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Support</label>
                                                    </div>
                                                </div>
                                                <!-- End of Review Ratings Left -->
                                                <div class="review-ratings-right">
                                                    <div class="average-rating">5.0<sub>/5</sub></div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full mr-0">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- End of Review Ratings Right -->
                                            </div>
                                            <!-- End of Review Ratings -->
                                            <div class="user-wrap">
                                                <div class="user-photo">
                                                    <figure>
                                                        <img src="assets/images/vendor/wcfm/avatar.png" alt="Avatar"
                                                            width="113" height="112" />
                                                    </figure>
                                                    <div class="rated text-center">
                                                        <label>Rated</label>
                                                        <span class="score">5.0</span>
                                                    </div>
                                                </div>
                                                <!-- End of User Photo -->
                                                <div class="user-info">
                                                    <h4 class="user-name">John Doe</h4>
                                                    <div class="user-date mb-7">
                                                        <span>1 Reviews</span>
                                                        <span>April 1, 2021 12:12 Pm</span>
                                                    </div>
                                                    <p>Diam in arcu cursus euismod quis. Eget sit amet tellusvitae
                                                        sapien pellentesque habitant morbi tristique senectus et.
                                                        Cras adipiscing enim ermentum et sollicitudin ac orci phasellus.
                                                    </p>
                                                </div>
                                                <!-- End of User Info -->
                                                <div class="review-ratings">
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Feature</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Varity</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Flexibility</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Delivery</label>
                                                    </div>
                                                    <div class="ratings-container">
                                                        <div class="ratings-full">
                                                            <span class="ratings" style="width: 100%;"></span>
                                                        </div>
                                                        <label>5.0 Support</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- End of User Wrap -->
                                        </div>
                                        <!-- End of Reveiw Area -->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- End of Main Content -->
                    </div>
                </div>
            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->

        <!-- Start of Footer -->
       <?php  require('partials/footer.php');?>
    <!-- End of Quick view -->

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/jquery.plugin/jquery.plugin.min.js"></script>
    <script src="assets/vendor/sticky/sticky.min.js"></script>
    <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="assets/vendor/jquery.countdown/jquery.countdown.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/vendor/jquery.gmap/jquery.gmap.min.js"></script>

    <!-- Main JS -->
    <script src="assets/js/main.min.js"></script>

    <script src="https://maps.googleapis.com/maps/api/js?key="></script>
    <script>

        /*
        Map Settings

            Find the Latitude and Longitude of your address:
                - https://www.latlong.net/
                - http://www.findlatitudeandlongitude.com/find-address-from-latitude-and-longitude/

        */

        // Map Markers
        var mapMarkers = [{
            address: "New York, NY 10017",
            html: "<strong>New York Office<\/strong><br>New York, NY 10017",
            popup: true
        }];

        // Map Initial Location
        var initLatitude = 40.75198;
        var initLongitude = -73.96978;

        // Map Extended Settings
        var mapSettings = {
            controls: {
                draggable: !window.Wolmart.isMobile,
                panControl: true,
                zoomControl: true,
                mapTypeControl: true,
                scaleControl: true,
                streetViewControl: true,
                overviewMapControl: true
            },
            scrollwheel: false,
            markers: mapMarkers,
            latitude: initLatitude,
            longitude: initLongitude,
            zoom: 11
        };

        var map = $('#googlemaps').gMap(mapSettings);

        // Map text-center At
        var mapCenterAt = function (options, e) {
            e.preventDefault();
            $('#googlemaps').gMap("centerAt", options);
        }

    </script>
</body>

</html>
---------------------------------------------------------------$_COOKIE

#!/usr/bin/env python3
import sys, json
import mysql.connector
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import numpy as np

# ---------- PARAMÈTRES ----------
WEIGHTS = {
    'click': 1.0,
    'cart': 1.5,
    'purchase': 2.0
}
MAX_RECO = 5  # Nombre de produits recommandés

# ---------- ENTRÉES ----------
try:
    id_boutique = int(sys.argv[1])
except:
    id_boutique = 0

try:
    cust_id = int(sys.argv[2])
except:
    cust_id = 0

# ---------- CONNEXION DB ----------
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="kimrah"
)
cursor = db.cursor(dictionary=True)

# ---------- RÉCUPÉRATION PRODUITS ----------
cursor.execute("""
SELECT p_id, p_name, p_short_description, p_total_view, p_is_featured
FROM tbl_product
WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=%s)
  AND p_is_active=1
""", (id_boutique,))
produits = cursor.fetchall()

if not produits:
    print(json.dumps([]))
    sys.exit()

# ---------- HISTORIQUE UTILISATEUR ----------
user_history = []
if cust_id > 0:
    cursor.execute("""
        SELECT activity_type, product_id
        FROM tbl_user_activity
        WHERE cust_id=%s
    """, (cust_id,))
    activities = cursor.fetchall()
    for act in activities:
        cursor.execute("SELECT p_short_description FROM tbl_product WHERE p_id=%s", (act['product_id'],))
        desc = cursor.fetchone()
        if desc and desc['p_short_description']:
            weight = WEIGHTS.get(act['activity_type'], 1.0)
            user_history.extend([desc['p_short_description']] * int(weight * 2))

# ---------- TF-IDF ----------
corpus = [p['p_short_description'] if p['p_short_description'] else "" for p in produits]
vectorizer = TfidfVectorizer(stop_words='english')
prod_vecs = vectorizer.fit_transform(corpus)

scores = np.zeros(len(produits))

if user_history:
    user_vec = vectorizer.transform([' '.join(user_history)])
    sims = cosine_similarity(user_vec, prod_vecs).flatten()
    scores += sims

# ---------- Facteurs popularité et produit mis en avant ----------
pop_scores = np.array([p['p_total_view'] for p in produits])
featured_scores = np.array([p['p_is_featured'] for p in produits])

# Normalisation + pondération
if pop_scores.max() > 0:
    scores += 0.3 * (pop_scores / pop_scores.max())
scores += 0.2 * featured_scores

# ---------- TRI ----------
# Indices triés par score décroissant
sorted_indices = scores.argsort()[::-1]

# Récupération IDs produits
reco_ids = [produits[i]['p_id'] for i in sorted_indices[:MAX_RECO]]

# ---------- CAS NOUVEL UTILISATEUR ----------
if not user_history or len(reco_ids) < MAX_RECO:
    cursor.execute("""
        SELECT p_id
        FROM tbl_product
        WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=%s)
        ORDER BY p_total_view DESC, p_is_featured DESC, date_publication DESC
        LIMIT %s
    """, (id_boutique, MAX_RECO))
    top_products = [r['p_id'] for r in cursor.fetchall()]
    # Ajouter ceux qui manquent pour compléter la liste
    for pid in top_products:
        if pid not in reco_ids:
            reco_ids.append(pid)
        if len(reco_ids) >= MAX_RECO:
            break

# ---------- SORTIE JSON ----------
print(json.dumps(reco_ids))
---------------------------------------------------------------------$_COOKIE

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
$page = intval($_POST['page'] ?? 1);
$limit = 12;
$offset = ($page-1)*$limit;

// ---------- PRODUITS ----------
$html = '';
$total = 0;
$has_more = false;

if ($tri === 'reco') {
    // Appel Python pour recommandations
    $python = 'py get_recommendations.py ' . escapeshellarg($id_boutique) . ' ' . escapeshellarg($cust_id);
    $output = [];
    $return_var = 0;
    exec($python, $output, $return_var);

    if ($return_var === 0 && !empty($output)) {
        $ids = json_decode(implode('', $output), true);
        if ($ids && is_array($ids)) {
            $ids_placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id IN ($ids_placeholders) AND p_is_active=1");
            $stmt->execute($ids);
            $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $total = count($produits);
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
        } else {
            $html = "<div class='col-12 text-center text-muted'>Aucun produit recommandé</div>";
        }
    } else {
        $html = "<div class='col-12 text-center text-danger'>Erreur lors du chargement des recommandations</div>";
    }

} else {
    // Produits normaux avec filtres
    $sql = "SELECT * FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=?) AND p_is_active=1";
    $params = [$id_boutique];

    if ($categorie) { $sql .= " AND tcat_id=?"; $params[] = $categorie; }
    if ($offre !== '') { $sql .= " AND offre_speciale=?"; $params[] = $offre; }
    if ($recherche) { $sql .= " AND p_name LIKE ?"; $params[] = "%$recherche%"; }

    // Tri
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

    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=?) AND p_is_active=1");
    $total_stmt->execute([$id_boutique]);
    $total = $total_stmt->fetchColumn();

    if ($produits) {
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
    } else {
        $html = "<div class='col-12 text-center text-muted'>Aucun produit trouvé</div>";
    }
}

// Pagination
$has_more = ($total > $page * $limit);

echo json_encode([
    'html' => $html,
    'total' => $total,
    'limit' => $limit,
    'has_more' => $has_more
]);

INSERT INTO tbl_user_activity (cust_id, product_id, activity_type, activity_time, nom_boutique, session_id, ip_address)
VALUES
(1, 101, 'view', NOW(), '@toteka', '11', '127.0.0.1'),
(1, 102, 'click', NOW(), '@toteka', '11', '127.0.0.1'),
(1, 103, 'cart', NOW(), '@toteka', '11', '127.0.0.1'),
(2, 201, 'view', NOW(), '@toteka', '11', '127.0.0.1'),
(2, 202, 'click', NOW(), '@toteka', '11', '127.0.0.1'),
(NULL, 301, 'view', NOW(), '@toteka', '11', '127.0.0.1'),
(NULL, 302, 'click', NOW(), '@toteka', '11', '127.0.0.1');83 . 89 .92 96 101 