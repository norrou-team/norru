
<div class="page-content mb-8">
    <div class="container">
        <div class="vendor-wcfm-map br-sm mb-6">
                        <div class="google-map" id="googlemaps"></div>
                    </div>
        <div class="row gutter-lg">
            <!-- ================== SIDEBAR ================= -->
            <aside class="sidebar vendor-sidebar left-sidebar sidebar-fixed">
                <div class="sidebar-content">
                    <div class="widget widget-search-form">
                        <div class="widget-body">
                            <form id="filter-form">
                                <input type="text" name="search" class="form-control mb-2" placeholder="Rechercher une boutique...">
                                
                               

                                  <select name="type_boutique" class="form-control mb-2">
                                    <option value="">Tous les types</option>
                                    <?php
                                    $countries = $pdo->query("SELECT * FROM type_boutique ORDER BY type_boutique_nom ASC")->fetchAll();
                                    foreach ($countries as $country) {
                                        echo "<option value='{$country['id']}'>{$country['type_boutique_nom']}</option>";
                                    }
                                    ?>
                                </select>

                                <select name="pays" class="form-control mb-2">
                                    <option value="">Tous les pays</option>
                                    <?php
                                    $countries = $pdo->query("SELECT * FROM tbl_country ORDER BY country_name ASC")->fetchAll();
                                    foreach ($countries as $country) {
                                        echo "<option value='{$country['country_id']}'>{$country['country_name']}</option>";
                                    }
                                    ?>
                                </select>

                                <input type="text" name="ville" class="form-control mb-2" placeholder="Ville">

                                <select name="orderby" class="form-control mb-2">
                                    <option value="new-old">Nouveau au plus ancien</option>
                                    <option value="old-new">Ancien au plus récent</option>
                                    <option value="a-z">A → Z</option>
                                    <option value="z-a">Z → A</option>
                                </select>

                                <button type="submit" class="btn btn-primary btn-rounded w-100">Filtrer</button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- ================== CONTENU PRINCIPAL ================= -->
            <div class="main-content col-md-9">
                <div id="boutique-container" class="row cols-sm-2"></div>
            </div>
        </div>
    </div>
</div>

<!-- =============== SCRIPT AJAX =============== -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Fonction pour charger les boutiques
    function loadBoutiques() {
        $.ajax({
            url: "fetch_boutiques.php",
            type: "GET",
            data: $("#filter-form").serialize(),
            beforeSend: function() {
                $("#boutique-container").html("<p>Chargement...</p>");
            },
            success: function(data) {
                $("#boutique-container").html(data);
            }
        });
    }

    // Chargement initial
    loadBoutiques();

    // Quand le formulaire change
    $("#filter-form").on("submit", function(e) {
        e.preventDefault();
        loadBoutiques();
    });

    // Filtrage instantané sur champ texte
    $("#filter-form input, #filter-form select").on("change keyup", function() {
        loadBoutiques();
    });
});
</script>















------------------------------------------------------------------------------------



<?php
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();

// Récupération des filtres AJAX
$search = $_GET['search'] ?? '';
$type = $_GET['type_boutique'] ?? '';
$pays = $_GET['pays'] ?? '';
$ville = $_GET['ville'] ?? '';
$orderby = $_GET['orderby'] ?? 'new-old';

// Requête SQL principale avec jointures
$sql = "
SELECT 
    b.*, 
    c.cust_name, c.cust_email, c.cust_phone, c.cust_city, c.cust_country, 
    t.country_name,
    tb.type_boutique_nom
FROM tbl_boutiques b
JOIN tbl_customer c ON b.id_proprietaire = c.cust_id
LEFT JOIN tbl_country t ON c.cust_country = t.country_id
LEFT JOIN type_boutique tb ON b.type_boutique = tb.id
WHERE b.actif = 1
";

// Filtres dynamiques
$params = [];

if ($search !== '') {
    $sql .= " AND b.nom_boutique LIKE :search";
    $params[':search'] = "%$search%";
}

if ($type !== '') {
    $sql .= " AND b.type_boutique = :type";
    $params[':type'] = $type;
}

if ($pays !== '') {
    $sql .= " AND t.country_id = :pays";
    $params[':pays'] = $pays;
}

if ($ville !== '') {
    $sql .= " AND c.cust_city LIKE :ville";
    $params[':ville'] = "%$ville%";
}

// Tri dynamique
switch ($orderby) {
    case 'old-new':
        $sql .= " ORDER BY b.date_creation ASC";
        break;
    case 'new-old':
        $sql .= " ORDER BY b.date_creation DESC";
        break;
    case 'a-z':
        $sql .= " ORDER BY b.nom_boutique ASC";
        break;
    case 'z-a':
        $sql .= " ORDER BY b.nom_boutique DESC";
        break;
    default:
        $sql .= " ORDER BY b.date_creation DESC";
}

// Exécution
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ====== AFFICHAGE ======
if (count($boutiques) > 0):
    foreach ($boutiques as $b):
        $logo = "uploads/boutiques/{$b['id']}.jpg";
        if (!file_exists($logo)) {
            $logo = "assets/images/vendor/dokan/default.jpg";
        }
?>
    <div class="store-wrap mb-4">
        <div class="store store-grid store-wcfm">
            <div class="store-header">
                <figure class="store-banner">
                    <img src="<?php echo htmlspecialchars($logo); ?>" 
                         alt="<?php echo htmlspecialchars($b['nom_boutique']); ?>" 
                         width="400" height="194" 
                         style="background-color: #40475E;">
                </figure>
            </div>

            <div class="store-content">
                <h4 class="store-title">
                    <a href="boutique.php?id=<?php echo $b['id']; ?>">
                        <?php echo htmlspecialchars($b['nom_boutique']); ?>
                    </a>
                </h4>

                <div class="ratings-container">
                    <div class="ratings-full">
                        <span class="ratings" style="width: 100%;"></span>
                    </div>
                </div>

                <ul class="seller-info-list list-style-none">
                    <li class="store-email">
                        <a href="mailto:<?php echo htmlspecialchars($b['email']); ?>">
                            <i class="far fa-envelope"></i>
                            <?php echo htmlspecialchars($b['email']); ?>
                        </a>
                    </li>
                    <li class="store-phone">
                        <a href="tel:<?php echo htmlspecialchars($b['numero_telephone']); ?>">
                            <i class="w-icon-phone"></i>
                            <?php echo htmlspecialchars($b['numero_telephone']); ?>
                        </a>
                    </li>
                    <li class="store-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars($b['cust_city']); ?>, 
                        <?php echo htmlspecialchars($b['country_name']); ?>
                    </li>
                    <li class="store-type">
                        <i class="fas fa-store"></i>
                        <?php echo htmlspecialchars($b['type_boutique_nom']); ?>
                    </li>
                </ul>
            </div>

            <div class="store-footer">
                <figure class="seller-brand">
                    <img src="<?php echo htmlspecialchars($logo); ?>" 
                         alt="Brand" width="80" height="80">
                </figure>
                <a href="contact_vendeur.php?id=<?php echo $b['id']; ?>" 
                   class="btn btn-inquiry btn-rounded btn-icon-left">
                   <i class="far fa-question-circle"></i>Contacter
                </a>
                <a href="boutique.php?id=<?php echo $b['id']; ?>" 
                   class="btn btn-rounded btn-visit">
                   Visiter la boutique
                </a>
            </div>
        </div>
    </div>
<?php
    endforeach;
else:
    echo '<p>Aucune boutique trouvée.</p>';
endif;
?>





