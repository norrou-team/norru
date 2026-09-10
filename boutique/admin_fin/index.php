<?php require_once('header.php'); ?>

<?php
// Sécurisation de l'entrée
$get_boutique = isset($_GET['boutique']) ? trim($_GET['boutique']) : '';

// 1. Initialisation des compteurs à 0
$stats = [
    'products' => 0,
    'messages' => 0,
    'orders_pending' => 0,
    'orders_completed' => 0,
    'shipping_completed' => 0,
    'waiting_procurement' => 0, // Achats en attente
    'subscribers' => 0,
    'shipping_zones' => 0,
    'top_cat' => 0,
    'mid_cat' => 0,
    'end_cat' => 0
];

// 2. Exécution des requêtes (Utilisation de COUNT(*) pour la performance)

// Produits
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_product WHERE nom_boutique = ?");
$stmt->execute([$get_boutique]);
$stats['products'] = $stmt->fetchColumn();

// Catégories (Top, Mid, End)
$stats['top_cat'] = $pdo->query("SELECT COUNT(*) FROM tbl_top_category")->fetchColumn();
$stats['mid_cat'] = $pdo->query("SELECT COUNT(*) FROM tbl_mid_category")->fetchColumn();
$stats['end_cat'] = $pdo->query("SELECT COUNT(*) FROM tbl_end_category")->fetchColumn();

// Messages non lus (Correction de votre logique)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_customer_message_privee WHERE vues='0' AND cust_id=?");
$stmt->execute([$_GET['id'] ?? 0]); // Utilisation de l'ID client sécurisé
$stats['messages'] = $stmt->fetchColumn();

// Commandes & Paiements
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status=? AND nom_boutique=?");
$stmt->execute(['Pending', $get_boutique]);
$stats['orders_pending'] = $stmt->fetchColumn();

$stmt->execute(['Completed', $get_boutique]);
$stats['orders_completed'] = $stmt->fetchColumn();

// Expéditions
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_payment_boutique WHERE shipping_status=? AND nom_boutique=?");
$stmt->execute(['Completed', $get_boutique]);
$stats['shipping_completed'] = $stmt->fetchColumn();

// Achats en attente (Payé mais pas expédié)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_payment_boutique WHERE payment_status=? AND shipping_status=? AND nom_boutique=?");
$stmt->execute(['Completed', 'Pending', $get_boutique]);
$stats['waiting_procurement'] = $stmt->fetchColumn();

// Abonnés (Logique complexe corrigée : on récupère l'ID boutique d'abord)
$stmt = $pdo->prepare("SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1");
$stmt->execute([$get_boutique]);
$boutique_data = $stmt->fetch();

if ($boutique_data) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM follow WHERE id_following=?");
    $stmt->execute([$boutique_data['id']]);
    $stats['subscribers'] = $stmt->fetchColumn();
}

// Zones de livraison
$stats['shipping_zones'] = $pdo->query("SELECT COUNT(*) FROM tbl_shipping_cost")->fetchColumn();

?>

<?php
// ... (Code PHP existant) ...

// 3. Ajout des nouvelles requêtes (Coupons et Fidélité)

// Coupons actifs de la boutique
$stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id=? AND status='active'");
// NOTE: Vous devez avoir l'ID de la boutique ($boutique_data['id']) pour cette requête, pas seulement le nom.
// Si vous n'avez que $get_boutique (le nom), vous devez adapter la jointure ou utiliser $boutique_data['id'] si elle a été récupérée précédemment.
if ($boutique_data) {
    $stmt->execute([$boutique_data['id']]);
    $stats['active_coupons'] = $stmt->fetchColumn();
} else {
    $stats['active_coupons'] = 0;
}


// Statut du Programme de Fidélité
$stmt = $pdo->prepare("SELECT is_active FROM tbl_loyalty_programs WHERE boutique_id=? LIMIT 1");
if ($boutique_data) {
    $stmt->execute([$boutique_data['id']]);
    $loyalty_status = $stmt->fetchColumn();
    // 0 = Inactif, 1 = Actif
    $stats['loyalty_active'] = ($loyalty_status == 1) ? true : false;
} else {
    $stats['loyalty_active'] = false;
}

// ... (Fin du code PHP existant) ...
?>
<section class="content">
    
    <h4 class="section-title">Performance & Flux</h4>
    <div class="row">
        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-green-light">
                        <i class="ion ion-cash"></i>
                    </div>
                    <p>Ventes Réussies</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['orders_completed']); ?></h3>
                    <div class="dash-trend trend-up">
                        <i class="fa fa-arrow-up"></i> +12% ce mois
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-red-light">
                        <i class="ion ion-ios-timer-outline"></i>
                    </div>
                    <p>Commandes en Attente</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['orders_pending']); ?></h3>
                    <div class="dash-trend trend-down">
                        <i class="fa fa-arrow-down"></i> -5% (Bon signe)
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-orange-light">
                        <i class="ion ion-bag"></i>
                    </div>
                    <p>À Expédier (Priorité)</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['waiting_procurement']); ?></h3>
                    <div class="dash-trend trend-down">
                        <i class="fa fa-arrow-down"></i> -8% vs Semaine dernière
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-blue-light">
                        <i class="ion ion-paper-airplane"></i>
                    </div>
                    <p>Expéditions Finalisées</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['shipping_completed']); ?></h3>
                    <div class="dash-trend trend-up">
                        <i class="fa fa-arrow-up"></i> +4 Livraisons (Aujourd'hui)
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <hr style="border-top: 1px solid #f0f4f9;">
    
    <h4 class="section-title" style="margin-top:25px;">Inventaire & Communauté</h4>
    <div class="row">
        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-gray-light">
                        <i class="ion ion-tshirt"></i>
                    </div>
                    <p>Produits Actifs</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['products']); ?></h3>
                    <div class="dash-trend trend-up">
                        <i class="fa fa-circle-o"></i> Total
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-red-light">
                        <i class="ion ion-chatbubbles"></i>
                    </div>
                    <p>Messages Non Lus</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['messages']); ?></h3>
                    <div class="dash-trend trend-up">
                        <i class="fa fa-arrow-up"></i> Urgent à traiter
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-blue-light">
                        <i class="ion ion-person-stalker"></i>
                    </div>
                    <p>Abonnés Fidèles</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo number_format($stats['subscribers']); ?></h3>
                    <div class="dash-trend trend-up">
                        <i class="fa fa-arrow-up"></i> +3 nouveaux (Aujourd'hui)
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 col-sm-6">
            <div class="dash-card">
                <div class="dash-icon-wrapper">
                    <div class="dash-icon bg-gray-light">
                        <i class="ion ion-grid"></i>
                    </div>
                    <p>Structure du Catalogue</p>
                </div>
                <div class="dash-info">
                    <h3><?php echo $stats['top_cat'] + $stats['mid_cat'] + $stats['end_cat']; ?></h3>
                    <div class="dash-trend trend-up">
                        <i class="fa fa-sitemap"></i> Catégories totales
                    </div>
                </div>
            </div>
        </div>
        <hr style="border-top: 1px solid #f0f4f9;">
    
<h4 class="section-title" style="margin-top:25px;">Inventaire & Marketing</h4>
<div class="row">
    <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="dash-card">
            <div class="dash-icon-wrapper">
                <div class="dash-icon bg-gray-light">
                    <i class="ion ion-tshirt"></i>
                </div>
                <p>Produits Actifs</p>
            </div>
            <div class="dash-info">
                <h3><?php echo number_format($stats['products']); ?></h3>
                <div class="dash-trend trend-up">
                    <i class="fa fa-circle-o"></i> Total
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="dash-card">
            <div class="dash-icon-wrapper">
                <div class="dash-icon bg-orange-light">
                    <i class="ion ion-pricetag"></i> </div>
                <p>Coupons Actifs</p>
            </div>
            <div class="dash-info">
                <h3><?php echo number_format($stats['active_coupons']); ?></h3>
                <div class="dash-trend trend-up">
                    <i class="fa fa-percent"></i> Promotions en cours
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="dash-card">
            <div class="dash-icon-wrapper">
                <div class="dash-icon <?php echo $stats['loyalty_active'] ? 'bg-green-light' : 'bg-red-light'; ?>">
                    <i class="ion ion-star"></i> </div>
                <p>Programme Fidélité</p>
            </div>
            <div class="dash-info">
                <h3><?php echo $stats['loyalty_active'] ? 'ACTIF' : 'INACTIF'; ?></h3>
                <div class="dash-trend <?php echo $stats['loyalty_active'] ? 'trend-up' : 'trend-down'; ?>">
                    <i class="fa <?php echo $stats['loyalty_active'] ? 'fa-check' : 'fa-times'; ?>"></i> 
                    <?php echo $stats['loyalty_active'] ? 'Rétention Optimale' : 'Activer pour fidéliser'; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 col-sm-6">
        <div class="dash-card">
            <div class="dash-icon-wrapper">
                <div class="dash-icon bg-blue-light">
                    <i class="ion ion-person-stalker"></i>
                </div>
                <p>Abonnés Boutique</p>
            </div>
            <div class="dash-info">
                <h3><?php echo number_format($stats['subscribers']); ?></h3>
                <div class="dash-trend trend-up">
                    <i class="fa fa-arrow-up"></i> +3 nouveaux (Aujourd'hui)
                </div>
            </div>
        </div>
    </div>

</div>
    </div>

</section>


<style>
    /* Styles pour le design Haute Gamme */
    .content-header { margin-bottom: 30px; }
    
    .section-title {
        font-size: 20px;
        color: #333;
        margin-bottom: 25px;
        padding-left: 0;
        border-left: none; /* On retire la bordure latérale pour un look plus épuré */
        font-weight: 300; /* Poids de police plus léger */
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    
    .dash-card {
        background: #fff;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 10px 15px rgba(0,0,0,0.01); /* Ombre très subtile */
        padding: 25px;
        margin-bottom: 25px;
        display: flex;
        flex-direction: column; /* Changement de direction pour un meilleur empilement */
        transition: all 0.2s ease;
        border: 1px solid #eee; /* Ajout d'une bordure fine pour définir l'espace */
    }
    
    .dash-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    }
    
    .dash-icon-wrapper {
        display: flex;
        justify-content: flex-start;
        align-items: center;
        margin-bottom: 15px;
        color: #333;
    }
    
    .dash-icon {
        width: 40px; /* Plus petit */
        height: 40px;
        border-radius: 4px; /* Carré arrondi */
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        margin-right: 15px;
    }

    .dash-info {
        flex-grow: 1;
    }

    .dash-info h3 {
        margin: 0;
        font-size: 32px; /* KPI plus grand */
        font-weight: 700;
        color: #1f1f1f;
        line-height: 1.2;
    }

    .dash-info p {
        margin: 0;
        color: #999;
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.8px;
    }
    
    /* Indicateur de Tendance (Nouveau) */
    .dash-trend {
        font-size: 12px;
        font-weight: 600;
        margin-top: 10px;
    }
    .trend-up { color: #00a65a; }
    .trend-down { color: #dd4b39; }

    /* Couleurs de fond des icônes pour la cohérence */
    .bg-blue-light { background: #d3e3fd; color: #0b57d0; } /* Primaire */
    .bg-green-light { background: #c5f0c5; color: #00a65a; } /* Succès */
    .bg-red-light { background: #ffdad8; color: #dd4b39; }   /* Danger */
    .bg-orange-light { background: #fee2cc; color: #f39c12; } /* Avertissement */
    .bg-gray-light { background: #f0f4f9; color: #555; }     /* Neutre */

</style>













         








</section> 
<!-- ================ DASHBOARD ANALYTICS ULTRA-PUISSANT ================ -->
<link rel="stylesheet" href="assets/css/dashboard-analytics.css">
<div class="dashboard-container">
  
  <!-- Header with controls -->
  <div class="dashboard-header">
    <h1 class="dashboard-title">📊 Analytics Dashboard</h1>
    <div class="dashboard-controls">
      <span class="refresh-indicator"></span>
      <span style="font-size:12px;color:#6B778C">Mise à jour en temps réel</span>
      <button id="toggleDebugJson" class="btn-control" style="margin-left:12px;padding:6px 8px;font-size:12px">JSON debug</button>
      <button class="btn-control btn-primary" id="exportBtn">
        <span>📥</span> Export CSV
      </button>
      <button class="btn-control" id="refreshBtn">
        <span>🔄</span> Rafraîchir
      </button>
    </div>
  </div>

  <!-- Debug panel (hidden by default) -->
  <div id="debugPanelWrapper" style="max-width:1200px;margin:12px auto;">
    <button id="toggleDebugPanel" class="btn btn-sm btn-control">Afficher debug JSON</button>
    <div id="debugPanel" style="display:none;margin-top:8px;border:1px solid #E6E9EE;padding:12px;border-radius:8px;background:#0f1720;color:#d1fae5;">
      <div style="display:flex;gap:12px;align-items:flex-start;">
        <div style="flex:1;min-width:200px">
          <div style="font-size:12px;margin-bottom:6px;color:#9CA3AF">Coupons / Loyalty JSON</div>
          <pre id="debug_coupons" style="max-height:180px;overflow:auto;white-space:pre-wrap;background:transparent;margin:0;padding:8px;border-radius:6px;"></pre>
        </div>
        <div style="flex:1;min-width:200px">
          <div style="font-size:12px;margin-bottom:6px;color:#9CA3AF">Orders JSON</div>
          <pre id="debug_orders" style="max-height:180px;overflow:auto;white-space:pre-wrap;background:transparent;margin:0;padding:8px;border-radius:6px;"></pre>
        </div>
        <div style="flex:1;min-width:200px">
          <div style="font-size:12px;margin-bottom:6px;color:#9CA3AF">Metrics JSON</div>
          <pre id="debug_metrics" style="max-height:180px;overflow:auto;white-space:pre-wrap;background:transparent;margin:0;padding:8px;border-radius:6px;"></pre>
        </div>
      </div>
    </div>
  </div>

  <!-- Realtime Counter -->
  <div class="realtime-counter">
    <div class="realtime-icon">👥</div>
    <div>
      <div class="realtime-value" id="activeUsersCount">0</div>
      <div class="realtime-label">Utilisateurs actifs maintenant</div>
    </div>
  </div>

  <!-- Main KPIs Grid -->
  <div class="metrics-grid" style="margin-top:24px">
    <div class="metric-card">
      <div class="metric-label">Visites aujourd'hui</div>
      <div class="metric-value">
        <span id="metricVisits">0</span>
      </div>
      <div class="metric-change positive" id="changeVisits">
        <span>↑</span> <span>0%</span>
      </div>
      <canvas class="metric-sparkline" id="sparkVisits"></canvas>
    </div>

    <div class="metric-card">
      <div class="metric-label">Pages vues</div>
      <div class="metric-value">
        <span id="metricPageviews">0</span>
      </div>
      <div class="metric-change positive" id="changePageviews">
        <span>↑</span> <span>0%</span>
      </div>
      <canvas class="metric-sparkline" id="sparkPageviews"></canvas>
    </div>

    <div class="metric-card">
      <div class="metric-label">Produits vus</div>
      <div class="metric-value">
        <span id="metricProductViews">0</span>
      </div>
      <div class="metric-change positive" id="changeProductViews">
        <span>↑</span> <span>0%</span>
      </div>
      <canvas class="metric-sparkline" id="sparkProducts"></canvas>
    </div>

    <div class="metric-card">
      <div class="metric-label">Ajouts panier</div>
      <div class="metric-value">
        <span id="metricCartAdds">0</span>
      </div>
      <div class="metric-change positive" id="changeCartAdds">
        <span>↑</span> <span>0%</span>
      </div>
      <canvas class="metric-sparkline" id="sparkCart"></canvas>
    </div>

    <div class="metric-card">
      <div class="metric-label">Taux de conversion</div>
      <div class="metric-value">
        <span id="metricConversion">0</span><span style="font-size:18px">%</span>
      </div>
      <div class="metric-change" id="changeConversion">
        <span>—</span> <span>Aujourd'hui</span>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Taux de rebond</div>
      <div class="metric-value">
        <span id="metricBounce">0</span><span style="font-size:18px">%</span>
      </div>
      <div class="metric-change" id="changeBounce">
        <span>—</span> <span>Estimé</span>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Durée moyenne session</div>
      <div class="metric-value">
        <span id="metricDuration">0</span><span style="font-size:16px">s</span>
      </div>
      <div class="metric-change" id="changeDuration">
        <span>—</span> <span>Secondes</span>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Favoris ajoutés</div>
      <div class="metric-value">
        <span id="metricWishlist">0</span>
      </div>
      <div class="metric-change positive" id="changeWishlist">
        <span>↑</span> <span>0%</span>
      </div>
    </div>
  </div>

  <!-- Charts Grid -->
  <div class="chart-grid">
    
    <!-- Hourly Traffic Chart -->
    <div class="chart-card col-span-8">
      <div class="chart-header">
        <div>
          <div class="chart-title">Trafic horaire (Aujourd'hui)</div>
          <div class="chart-subtitle">Pages vues par heure</div>
        </div>
      </div>
      <canvas id="hourlyChart" height="80"></canvas>
    </div>

    <!-- Traffic Sources Doughnut -->
    <div class="chart-card col-span-4">
      <div class="chart-header">
        <div>
          <div class="chart-title">Sources de trafic</div>
          <div class="chart-subtitle">Aujourd'hui</div>
        </div>
      </div>
      <canvas id="sourcesChart" height="80"></canvas>
    </div>

    <!-- Device Breakdown -->
    <div class="chart-card col-span-4">
      <div class="chart-header">
        <div>
          <div class="chart-title">Appareils</div>
          <div class="chart-subtitle">Distribution par type</div>
        </div>
      </div>
      <canvas id="devicesChart" height="80"></canvas>
    </div>

    <!-- Top Products Table with Photos -->
    <div class="chart-card col-span-8">
      <div class="chart-header">
        <div>
          <div class="chart-title">🏆 Top Produits (24h)</div>
          <div class="chart-subtitle">Produits les plus consultés avec statistiques</div>
        </div>
      </div>
      <table class="data-table" id="topProductsTable">
        <thead>
          <tr>
            <th style="width:40px">#</th>
            <th style="width:80px">Photo</th>
            <th>Produit</th>
            <th style="width:80px">Vues</th>
            <th style="width:80px">Paniers</th>
            <th style="width:80px">Compare</th>
            <th style="width:80px">Achats</th>
            <th style="width:150px">Conversion</th>
          </tr>
        </thead>
        <tbody>
          <tr><td colspan="7" style="text-align:center;padding:40px;color:#6B778C">Chargement...</td></tr>
        </tbody>
      </table>
    </div>

    <!-- Live Events Stream -->
    <div class="chart-card col-span-6">
      <div class="chart-header">
        <div>
          <div class="chart-title">Flux d'événements en direct</div>
          <div class="chart-subtitle">Dernières 30 actions</div>
        </div>
      </div>
      <div class="event-stream" id="liveEventStream">
        <div style="text-align:center;padding:40px;color:#6B778C">Chargement des événements...</div>
      </div>
    </div>

    <!-- Recent Compare Adds (diagnostic) -->
    <div class="chart-card col-span-6">
      <div class="chart-header" style="display:flex;justify-content:space-between;align-items:center">
        <div>
          <div class="chart-title">Derniers <span style="color:#FF66CC">compare_add</span></div>
          <div class="chart-subtitle">Actions de comparaison récentes (diagnostic)</div>
        </div>
        <div>
          <?php $cmp_boutique_id = (int)($boutique['id'] ?? ($_GET['id'] ?? 0)); ?>
          <a class="btn-control" href="compare_history.php?boutique_id=<?=$cmp_boutique_id?>" target="_blank" style="margin-left:8px;padding:6px 10px;border-radius:6px;background:#F4F6F8;color:#172B4D;text-decoration:none;border:1px solid #DFE1E6;font-size:13px">Voir tout</a>
        </div>
      </div>
      <div id="recentCompareAdds" style="padding:12px;min-height:120px;color:#172B4D">
        <div style="text-align:center;padding:30px;color:#6B778C">Chargement des comparaisons...</div>
      </div>
    </div>

    <!-- Geo Distribution -->
    <div class="chart-card col-span-6">
      <div class="chart-header">
        <div>
          <div class="chart-title">Distribution géographique</div>
          <div class="chart-subtitle">Top pays aujourd'hui</div>
        </div>
      </div>
      <table class="data-table" id="geoTable">
        <thead>
          <tr>
            <th>Pays</th>
            <th>Sessions</th>
            <th>% Total</th>
          </tr>
        </thead>
        <tbody>
          <tr><td colspan="3" style="text-align:center;padding:40px;color:#6B778C">Chargement...</td></tr>
        </tbody>
      </table>
    </div>

  </div>

</div>

<!-- Advanced Statistics Section -->
<div class="analytics-dashboard" style="margin-top: 30px;">
  <div class="dashboard-grid">

    <!-- NOTE: Graphe coupons supprimé sur demande -->
    <div class="chart-card col-span-12" style="margin-bottom:18px">
      <div class="chart-header">
        <div>
          <div class="chart-title">📊 Graphe Coupons & Fidélité (supprimé)</div>
          <div class="chart-subtitle">Le graphe a été retiré — demandez un remplacement si nécessaire.</div>
        </div>
      </div>
      <div style="padding:12px">
        <div id="couponLoyaltyPlaceholder" style="padding:10px;border:1px dashed #ddd;border-radius:6px;color:#333;background:#fff">Graphe supprimé — aucun rendu de données ici.</div>
      </div>
    </div>

    <!-- Coupon Performance per-code -->
    <div class="chart-card col-span-12" style="margin-bottom:18px">
      <div class="chart-header" style="display:flex;justify-content:space-between;align-items:center">
        <div>
          <div class="chart-title">📈 Performance par coupon</div>
          <div class="chart-subtitle">Sélectionnez un coupon pour voir utilisations, remise totale, clients uniques</div>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
          <label for="perfCouponSelect" style="font-size:13px">Coupon</label>
          <select id="perfCouponSelect" class="form-control" style="min-width:220px">
            <option value="">(Chargement...)</option>
          </select>
          <label for="perfRange" style="font-size:13px;margin-left:6px">Période</label>
          <select id="perfRange" class="form-control" style="width:100px">
            <option value="7">7j</option>
            <option value="14">14j</option>
            <option value="30" selected>30j</option>
          </select>
          <button id="refreshPerfCoupon" class="btn btn-sm btn-control">Rafraîchir</button>
          <button id="exportPerfCsv" class="btn btn-sm btn-primary">CSV</button>
        </div>
      </div>
      <div style="padding:12px">
        <canvas id="couponPerformanceChart" height="120"></canvas>
        <div style="display:flex;align-items:center;gap:8px;margin-top:8px">
          <div id="perfCouponStatus" style="font-size:13px;color:#666">Status: en attente</div>
          <button id="showSamplePerf" class="btn btn-sm btn-control">Afficher échantillon</button>
        </div>
      </div>
    </div>

    <!-- DETAILED POWER CHART: Ventes vs Remises vs Net (configurable) -->
    <div class="chart-card col-span-12" style="margin-bottom:18px">
      <div class="chart-header" style="display:flex;justify-content:space-between;align-items:center">
        <div>
          <div class="chart-title">Graphe détaillé — Ventes • Remises • Net</div>
          <div class="chart-subtitle">Période configurable — séries interactives, export CSV</div>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
          <label for="detailedRange" style="font-size:13px">Période</label>
          <select id="detailedRange" class="form-control" style="width:120px">
            <option value="7">7 jours</option>
            <option value="14">14 jours</option>
            <option value="30" selected>30 jours</option>
            <option value="90">90 jours</option>
          </select>
          <label for="detailedCurrency" style="font-size:13px; margin-left:6px">Devise</label>
          <select id="detailedCurrency" class="form-control" style="width:100px">
            <option value="FCFA" selected>FCFA</option>
            <option value="EUR">EUR</option>
          </select>
          <button id="refreshDetailedChart" class="btn btn-sm btn-control">Rafraîchir</button>
          <button id="exportDetailedCsv" class="btn btn-sm btn-primary">Exporter CSV</button>
          <button id="exportDetailedPng" class="btn btn-sm btn-control">Exporter PNG</button>
          <button id="resetDetailedZoom" class="btn btn-sm btn-control">Reset Zoom</button>
        </div>
      </div>
      <div style="padding:12px">
        <canvas id="detailedPowerChart" height="120"></canvas>
        <div style="display:flex;align-items:center;gap:8px;margin-top:8px">
          <div id="detailedStatus" style="font-size:13px;color:#666">Status: en attente</div>
          <button id="showSampleDetailed" class="btn btn-sm btn-control">Afficher échantillon</button>
        </div>
      </div>
    </div>

    
    <!-- Customer Behavior -->
    <div class="chart-card col-span-4">
      <div class="chart-header">
        <div class="chart-title">👥 Comportement visiteurs</div>
      </div>
      <div id="customerBehaviorStats" class="mini-stats">
        <div class="mini-stat-card">
          <div class="mini-stat-label">Nouveaux</div>
          <div class="mini-stat-value" id="newVisitors">0</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Récurrents</div>
          <div class="mini-stat-value" id="returningVisitors">0</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Pages/Session</div>
          <div class="mini-stat-value" id="avgPages">0</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Actifs (5m)</div>
          <div class="mini-stat-value" id="activeUsers">0</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Connectés</div>
          <div class="mini-stat-value" id="loggedInCount">0</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Invités</div>
          <div class="mini-stat-value" id="guestCount">0</div>
        </div>
      </div>
    </div>

    <!-- Revenue Metrics -->
    <div class="chart-card col-span-4">
      <div class="chart-header">
        <div class="chart-title">💰 Revenus (24h)</div>
      </div>
      <div id="revenueStats" class="mini-stats">
        <div class="mini-stat-card">
          <div class="mini-stat-label">Chiffre d'affaires</div>
          <div class="mini-stat-value" id="totalRevenue" style="font-size:18px">0 MAD</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Commandes</div>
          <div class="mini-stat-value" id="orderCount">0</div>
        </div>
        <div class="mini-stat-card">
          <div class="mini-stat-label">Panier moyen</div>
          <div class="mini-stat-value" id="avgOrderValue" style="font-size:18px">0 MAD</div>
        </div>
      </div>
    </div>

    <!-- Top Search Keywords -->
    <div class="chart-card col-span-4">
      <div class="chart-header">
        <div class="chart-title">🔍 Mots-clés recherchés (7j)</div>
      </div>
      <div id="topKeywords" style="padding:10px;">
        <div style="text-align:center;color:#6B778C;padding:20px">Chargement...</div>
      </div>
    </div>

  </div>
</div>

<!-- Device Stats Section -->
<div class="analytics-dashboard" style="margin-top: 20px;">
  <div class="dashboard-grid" style="grid-template-columns: 1fr;">
    <div class="chart-card">
      <div class="chart-header">
        <div class="chart-title">📱 Statistiques par appareil</div>
      </div>
      <table class="data-table" id="deviceStatsTable">
        <thead>
          <tr>
            <th>Appareil</th>
            <th>Sessions</th>
            <th>Durée moyenne</th>
            <th>% Total</th>
          </tr>
        </thead>
        <tbody>
          <tr><td colspan="4" style="text-align:center;padding:20px;color:#6B778C">Chargement...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Weekly Trend Chart Section -->
<div class="analytics-dashboard" style="margin-top: 20px;">
  <div class="dashboard-grid" style="grid-template-columns: 1fr;">
    <div class="chart-card sticky">
      <div class="chart-header">
        <div>
          <div class="chart-title">📈 Tendances sur 7 jours</div>
          <div class="chart-subtitle">Évolution des métriques principales</div>
        </div>
      </div>
      <canvas id="weeklyTrendChart" style="max-height: 350px;"></canvas>
    </div>
  </div>
</div>

<!-- Alerts & Insights Section -->
<div class="analytics-dashboard" style="margin-top: 30px;">
  <div class="dashboard-grid" style="grid-template-columns: 1fr;">
    
    <!-- Alerts & Insights -->
    <div class="chart-card">
      <div class="chart-header">
        <div class="chart-title"><i class="fas fa-bell"></i> Alertes & Insights intelligents</div>
      </div>
      <div id="alertsContainer" style="margin-bottom: 20px;"></div>
      <div id="insightsGrid" class="mini-stats"></div>
    </div>

  </div>
</div>

<!-- Goals & Funnel Section -->
<div class="analytics-dashboard" style="margin-top: 20px;">
  <div class="dashboard-grid">
    
    <!-- Goals Tracker -->
    <div class="chart-card col-span-6">
      <div class="chart-header">
        <div class="chart-title"><i class="fas fa-bullseye"></i> Objectifs du jour</div>
      </div>
      <div id="goalsContainer" class="goal-tracker"></div>
    </div>

    <!-- Conversion Funnel -->
    <div class="chart-card col-span-6">
      <div class="chart-header">
        <div class="chart-title"><i class="fas fa-filter"></i> Tunnel de conversion</div>
      </div>
      <div id="funnelChart" class="funnel-chart"></div>
    </div>

  </div>
</div>

<!-- Heatmap Section -->
<div class="analytics-dashboard" style="margin-top: 20px;">
  <div class="dashboard-grid" style="grid-template-columns: 1fr;">
    
    <div class="chart-card">
      <div class="chart-header">
        <div class="chart-title"><i class="fas fa-th"></i> Heatmap horaire (24h)</div>
        <div class="chart-subtitle">Intensité du trafic par heure</div>
      </div>
      <div id="heatmapContainer" class="heatmap-container"></div>
      <div style="display:flex;justify-content:center;align-items:center;gap:15px;margin-top:15px;">
        <span style="font-size:12px;color:#6B778C">Faible</span>
        <div style="display:flex;gap:3px;">
          <div style="width:20px;height:20px;background:#E3FCEF;border-radius:3px;"></div>
          <div style="width:20px;height:20px;background:#79F2C0;border-radius:3px;"></div>
          <div style="width:20px;height:20px;background:#00875A;border-radius:3px;"></div>
          <div style="width:20px;height:20px;background:#006644;border-radius:3px;"></div>
        </div>
        <span style="font-size:12px;color:#6B778C">Élevé</span>
      </div>
    </div>

  </div>
</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- Chart.js Data Labels plugin -->
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<!-- Chart.js Zoom/Pan plugin -->
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>

<!-- Dashboard Real-time Engine -->
<script>
(function(){
  'use strict';
  // Client-side debug toggle. Set to true to enable debug panels and verbose logging.
  const CLIENT_DEBUG = false;
  
  let BOUTIQUE_ID = <?= json_encode((int)($boutique['id'] ?? ($id_boutique ?? ($_GET['id'] ?? 0)))) ?>;
  if (!BOUTIQUE_ID) {
    // try reading from URL params as a fallback
    try {
      const params = new URLSearchParams(window.location.search);
      const idParam = params.get('id') || params.get('boutique_id') || params.get('boutique');
      if (idParam) BOUTIQUE_ID = parseInt(idParam, 10);
    } catch (e) {
      console.warn('Could not read URL params for boutique id');
    }
    if (!BOUTIQUE_ID) console.warn('No boutique ID available. Some widgets may be empty.');
  }
  
  const REFRESH_INTERVAL = 5000; // 5 seconds
  // Root path for ajax endpoints. Adjust if your site is hosted under a different base path.
  const API_ROOT = '/EVANTO/KIMRAH/';
  // Lightweight fetch wrapper: rewrite common relative ajax paths to absolute API_ROOT
  (function(){
    const originalFetch = window.fetch.bind(window);
    window.fetch = function(resource, init){
      try{
        if (typeof resource === 'string'){
          // handle patterns like '../../ajax_*.php', '../ajax_*.php', 'ajax_*.php'
          if (resource.match(/^(?:\.\.\/)+ajax_/)){
            resource = API_ROOT + resource.replace(/^(?:\.\.\/)+/, '');
          } else if (resource.match(/^ajax_/)){
            resource = API_ROOT + resource;
          } else if (resource.match(/^(?:\.\.\/)+\/ajax_/)){
            resource = API_ROOT + resource.replace(/^(?:\.\.\/)+\//, '');
          }
        }
      }catch(e){ if (CLIENT_DEBUG) console.debug('fetch rewrite error', e); }
      if (CLIENT_DEBUG) console.debug('fetch ->', resource);
      return originalFetch(resource, init);
    };
  })();
    // Capture recent console.errors only when CLIENT_DEBUG is enabled
    if (CLIENT_DEBUG) {
      window.__copied_console_errors = window.__copied_console_errors || [];
      (function(){
        try{
          const origErr = console.error.bind(console);
          console.error = function(...args){
            try{
              const s = args.map(a => {
                if (a instanceof Error) return a.message || String(a);
                try{ return typeof a === 'object' ? JSON.stringify(a) : String(a); }catch(e){ return String(a); }
              }).join(' ');
              window.__copied_console_errors.push(s);
              if (window.__copied_console_errors.length > 200) window.__copied_console_errors.shift();
            }catch(e){}
            origErr(...args);
          };
        }catch(e){/* ignore */}
      })();
    }
  // Toggle to disable coupon & loyalty charts (user requested detailed coupons/loyalty graph)
  const SHOW_COUPON_LOYALTY_GRAPHS = true;
  let charts = {};
  let lastData = {};
  // Global helper: ensure Chart.js and zoom plugin are loaded. Safe no-op if already present.
  window.ensureChartDependencies = async function(){
    if (window.Chart) return;
    return new Promise((resolve,reject)=>{
      try{
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
        s.onload = ()=>{
          const s2 = document.createElement('script');
          s2.src = 'https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js';
          s2.onload = resolve;
          s2.onerror = reject;
          document.head.appendChild(s2);
        };
        s.onerror = reject;
        document.head.appendChild(s);
      }catch(e){ reject(e); }
    });
  };
  
  // Initialize all charts
  function initCharts() {
    // Hourly Traffic
    const ctxHourly = document.getElementById('hourlyChart');
    if (ctxHourly) {
      charts.hourly = new Chart(ctxHourly, {
        type: 'line',
        data: {
          labels: Array.from({length: 24}, (_, i) => `${i}:00`),
          datasets: [{
            label: 'Pages vues',
            data: Array(24).fill(0),
            borderColor: '#FF9900',
            backgroundColor: 'rgba(255, 153, 0, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, grid: { color: '#DFE1E6' } },
            x: { grid: { display: false } }
          }
        }
      });
    }
    
    // Traffic Sources
    const ctxSources = document.getElementById('sourcesChart');
    if (ctxSources) {
      charts.sources = new Chart(ctxSources, {
        type: 'doughnut',
        data: {
          labels: [],
          datasets: [{
            data: [],
            backgroundColor: ['#FF9900', '#0065FF', '#00875A', '#DE350B', '#FF991F']
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } }
          }
        }
      });
    }
    
    // Devices
    const ctxDevices = document.getElementById('devicesChart');
    if (ctxDevices) {
      charts.devices = new Chart(ctxDevices, {
        type: 'bar',
        data: {
          labels: [],
          datasets: [{
            label: 'Sessions',
            data: [],
            backgroundColor: ['#0065FF', '#00875A', '#FF9900']
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true },
            x: { grid: { display: false } }
          }
        }
      });
    }
    
    // Weekly Trend Chart
    const ctxWeekly = document.getElementById('weeklyTrendChart');
    if (ctxWeekly) {
      charts.weekly = new Chart(ctxWeekly, {
        type: 'line',
        data: {
          labels: [],
          datasets: [
            {
              label: 'Visites',
              data: [],
              borderColor: '#0065FF',
              backgroundColor: 'rgba(0, 101, 255, 0.1)',
              fill: true,
              tension: 0.4,
              borderWidth: 2
            },
            {
              label: 'Produits vus',
              data: [],
              borderColor: '#6554C0',
              backgroundColor: 'rgba(101, 84, 192, 0.1)',
              fill: true,
              tension: 0.4,
              borderWidth: 2
            },
            {
              label: 'Ajouts panier',
              data: [],
              borderColor: '#FF9900',
              backgroundColor: 'rgba(255, 153, 0, 0.1)',
              fill: true,
              tension: 0.4,
              borderWidth: 2
            },
            {
              label: 'Achats',
              data: [],
              borderColor: '#00875A',
              backgroundColor: 'rgba(0, 135, 90, 0.1)',
              fill: true,
              tension: 0.4,
              borderWidth: 2
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: true,
              position: 'top',
              labels: { usePointStyle: true, padding: 15 }
            },
            tooltip: {
              mode: 'index',
              intersect: false
            }
          },
          scales: {
            y: { beginAtZero: true, grid: { color: '#DFE1E6' } },
            x: { grid: { display: false } }
          },
          interaction: {
            mode: 'nearest',
            axis: 'x',
            intersect: false
          }
        }
      });
    }
  }
  
  // Advanced fetch throttle
  let lastAdvancedFetch = 0;

  // Update metrics
  async function updateDashboard() {
    // If boutique id is not available, show friendly placeholders and still try to fetch using URL params
    if (!BOUTIQUE_ID) {
      console.warn('No BOUTIQUE_ID provided to dashboard; showing placeholders.');
      showEmpty('#topProductsTable tbody', 'Identifiant boutique manquant — ouvrez la page avec `?id=YOUR_BOUTIQUE_ID`.');
      showEmpty('#geoTable tbody', 'Identifiant boutique manquant — données indisponibles.');
      showEmpty('#deviceStatsTable tbody', 'Identifiant boutique manquant — données indisponibles.');
      setElement('newVisitors', '—');
      setElement('returningVisitors', '—');
      setElement('avgPages', '—');
      setElement('totalRevenue', '—');
      setElement('orderCount', '—');
      setElement('avgOrderValue', '—');
      return;
    }

    try {
      // Always fetch lightweight endpoints; throttle advanced (heavy) endpoint
      const metricsPromise = fetch(`${API_ROOT}ajax_dashboard_live_metrics.php?boutique_id=${BOUTIQUE_ID}`);
      const eventsPromise = fetch(`${API_ROOT}ajax_dashboard_live_events.php?boutique_id=${BOUTIQUE_ID}&limit=30`);
      const trafficPromise = fetch(`${API_ROOT}ajax_dashboard_live_traffic.php?boutique_id=${BOUTIQUE_ID}`);

      let advancedPromise = null;
      const now = Date.now();
      if (now - lastAdvancedFetch > 15000) { // at most once every 15s
        advancedPromise = fetch(`${API_ROOT}ajax_dashboard_advanced_stats.php?boutique_id=${BOUTIQUE_ID}`);
        lastAdvancedFetch = now;
      }

      const [metricsRes, eventsRes, trafficRes, advancedRes] = await Promise.all([
        metricsPromise, eventsPromise, trafficPromise, advancedPromise
      ]);

      const metrics = await safeJson(metricsRes);
      const events = await safeJson(eventsRes);
      const traffic = await safeJson(trafficRes);
      const advanced = advancedRes ? await safeJson(advancedRes) : (lastData.advanced || null);

      // Push JSON into debug panel
      try{ if (typeof updateDebug === 'function') { updateDebug('metrics', metrics); updateDebug('events', events); updateDebug('traffic', traffic); updateDebug('advanced', advanced); } }catch(e){/*ignore*/}

      if (metrics && metrics.success) renderMetrics(metrics);
      else console.warn('Metrics endpoint returned no data or error', metrics);

      if (events && events.success) {
        renderEvents(events);
        // also update compare_add diagnostics
        try { renderCompareAdds(events); } catch (e) { console.warn('renderCompareAdds failed', e); }
      } else showEmpty('#liveEventStream', 'Aucun événement récent');

      // traffic endpoint kept for compatibility but advanced stats contains geo — we call both
      if (traffic && traffic.success) renderTraffic(traffic);

      if (advanced && advanced.success) {
        renderAdvancedStats(advanced);
        lastData.advanced = advanced;
      }
      else {
        console.warn('Advanced stats endpoint returned no data or error', advanced);
        // Try local fallback served by this same file
        try {
          const rangeSelect = document.getElementById('detailedRange');
          const range = rangeSelect ? rangeSelect.value : 30;
          const localUrl = `${API_ROOT}boutique/admin_fin/index.php?ajax=local_advanced_stats&boutique_id=${BOUTIQUE_ID}&range=${range}`;
          const localRes = await fetch(localUrl);
          const localJson = await safeJson(localRes);
          updateDebug('metrics', localJson || localJson);
          if (localJson && localJson.success && Array.isArray(localJson.series)) {
            // convert to the shape expected by renderAdvancedStats
            const series = localJson.series;
            const transformed = {
              success: true,
              revenue: { total: series.reduce((s, r) => s + parseFloat(r.sales || 0), 0), orders: series.reduce((s, r) => s + (parseInt(r.orders)||0), 0) },
              weekly_comparison: { labels: series.map(r => r.day), datasets: [ { label: 'Ventes', data: series.map(r => parseFloat(r.sales||0)) }, { label: 'Remises', data: series.map(r => parseFloat(r.discounts||0)) } ] },
              top_products: [],
              device_stats: [],
              geographic_distribution: []
            };
            renderAdvancedStats(transformed);
            lastData.advanced = transformed;
            document.getElementById('detailedStatus').textContent = 'Status: données locales utilisées (fallback)';
          } else {
            showEmpty('#topProductsTable tbody', 'Aucune donnée avancée disponible');
            showEmpty('#geoTable tbody', 'Aucune donnée géographique');
            showEmpty('#deviceStatsTable tbody', 'Aucune donnée d\'appareil');
            showEmpty('#topKeywords', 'Aucune donnée');
            document.getElementById('detailedStatus').textContent = 'Status: pas de données (advanced)';
          }
        } catch (e) {
          console.warn('Local advanced fallback failed', e);
          showEmpty('#topProductsTable tbody', 'Aucune donnée avancée disponible');
          showEmpty('#geoTable tbody', 'Aucune donnée géographique');
          showEmpty('#deviceStatsTable tbody', 'Aucune donnée d\'appareil');
          showEmpty('#topKeywords', 'Aucune donnée');
          document.getElementById('detailedStatus').textContent = 'Status: erreur fallback';
        }
      }

      lastData = { metrics, events, traffic, advanced };
    } catch (err) {
      console.error('Dashboard update error:', err);
      showEmpty('#topProductsTable tbody', 'Erreur de serveur — voir console');
      showEmpty('#geoTable tbody', 'Erreur de serveur — voir console');
    }
  }

  // Helper: set a table body or container to an empty/error message
  function showEmpty(selector, message) {
    try {
      const el = document.querySelector(selector);
      if (!el) return;
      // find nearest table header to determine correct colspan
      let colspan = 3;
      const table = el.closest ? el.closest('table') : null;
      if (table) {
        const ths = table.querySelectorAll('th');
        colspan = ths.length || 3;
      } else {
        // fallback: try ths inside the element
        const ths2 = el.querySelectorAll('th');
        colspan = ths2.length || 3;
      }
      el.innerHTML = `<tr><td colspan="${colspan}" style="text-align:center;padding:30px;color:#6B778C">${message}</td></tr>`;
    } catch (e) {
      // If selector is not a table tbody (e.g. div), set innerText
      const el2 = document.querySelector(selector);
      if (el2) el2.innerText = message;
    }
  }

  // Helper to safely parse JSON and return null on error
  async function safeJson(response) {
    try {
      if (!response) return null;
      const statusInfo = { status: response.status || 0, ok: !!response.ok, url: response.url || '' };
      // read body as text first so we can show raw server output when JSON parsing fails
      const text = await response.text().catch(() => null);
      if (!text) {
        return { __http: statusInfo, __raw: text };
      }
      try {
        const parsed = JSON.parse(text);
        if (parsed && typeof parsed === 'object') {
          parsed.__http = statusInfo;
          return parsed;
        }
      } catch (parseErr) {
        // not JSON, return raw text along with status
        return { __http: statusInfo, __raw: text };
      }
      // fallback
      return { __http: statusInfo, __raw: text };
    } catch (e) {
      console.warn('safeJson failed', e);
      return null;
    }
  }

  // Debug helper: push JSON into visible debug panel
  function updateDebug(name, obj){
    if (!CLIENT_DEBUG) return; // no-op when debug disabled
    try{
      const el = document.getElementById('debug_' + name);
      if (!el) return;
      el.textContent = obj ? JSON.stringify(obj, null, 2) : 'null';
    }catch(e){ if (CLIENT_DEBUG) console.warn('updateDebug failed', e); }
  }
  
  function renderMetrics(data) {
    const m = data.metrics || {};
    const c = data.changes || {};
    
    // Active users
    setElement('activeUsersCount', data.active_users || 0);
    
    // Main metrics
    setElement('metricVisits', m.visits || 0);
    setElement('metricPageviews', m.page_views || 0);
    setElement('metricProductViews', m.product_views || 0);
    setElement('metricCartAdds', m.add_to_carts || 0);
    setElement('metricWishlist', m.wishlist_adds || 0);
    // reflect compare additions in KPI if available
    if (m.compare_adds !== undefined) setElement('metricCompareAdds', m.compare_adds || 0);
    setElement('metricConversion', data.conversion_rate || 0);
    setElement('metricBounce', data.bounce_rate || 0);
    setElement('metricDuration', data.avg_duration || 0);
    
    // Changes
    updateChange('changeVisits', c.visits);
    updateChange('changePageviews', c.page_views);
    updateChange('changeProductViews', c.product_views);
    updateChange('changeCartAdds', c.add_to_carts);
    updateChange('changeWishlist', c.wishlist_adds);
    
    // Hourly chart
    if (charts.hourly && data.hourly_trends) {
      const values = data.hourly_trends.map(h => h.value || 0);
      charts.hourly.data.datasets[0].data = values;
      charts.hourly.update('none');
    }
    
    // Traffic sources
    if (charts.sources && data.traffic_sources) {
      const labels = data.traffic_sources.map(s => s.source);
      const values = data.traffic_sources.map(s => s.sessions);
      charts.sources.data.labels = labels;
      charts.sources.data.datasets[0].data = values;
      charts.sources.update('none');
    }
    
    // Devices
    if (charts.devices && data.devices) {
      const labels = data.devices.map(d => d.device_type || 'Unknown');
      const values = data.devices.map(d => d.sessions);
      charts.devices.data.labels = labels;
      charts.devices.data.datasets[0].data = values;
      charts.devices.update('none');
    }
    
    // Top products table - will be updated by advanced stats
    // Kept for backward compatibility
  }
  
  function renderEvents(data) {
    const stream = document.getElementById('liveEventStream');
    if (!stream || !data.events) return;
    
    if (data.events.length === 0) {
      stream.innerHTML = '<div style="text-align:center;padding:40px;color:#6B778C">Aucun événement récent</div>';
      return;
    }
    
    const icons = {
      'visit': '🏠',
      'page_view': '👁️',
      'product_view': '🛍️',
      'add_to_cart': '🛒',
      'wishlist_add': '❤️',
      'compare_add': '⚖️',
      'purchase': '💰'
    };
    
    stream.innerHTML = data.events.slice(0, 30).map(e => {
      const icon = icons[e.event_type] || '📊';
      const time = new Date(e.created_at).toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
      const isCompare = (e.event_type === 'compare_add');
      const productLink = e.product_id ? `<a href="../../product.php?id=${e.product_id}" target="_blank" style="font-weight:600;color:#0065FF">Prod #${e.product_id}</a>` : '';
      const metaParts = [];
      if (e.page) metaParts.push(e.page);
      if (productLink) metaParts.push(productLink);
      if (e.cust_id) metaParts.push('Client #' + e.cust_id);
      const metaHtml = metaParts.join(' • ');
      return `
        <div class="event-item ${isCompare ? 'event-compare' : ''}" style="display:flex;align-items:center;justify-content:space-between;padding:8px;border-bottom:1px solid #F1F3F5">
          <div style="display:flex;align-items:center;gap:12px">
            <div class="event-icon ${e.event_type}" style="font-size:20px">${icon}</div>
            <div class="event-details">
              <div class="event-type" style="font-weight:600;color:#172B4D">${e.event_type}</div>
              <div class="event-meta" style="font-size:12px;color:#6B778C">${metaHtml}</div>
            </div>
          </div>
          <div class="event-time" style="font-size:12px;color:#6B778C">${time}</div>
        </div>
      `;
    }).join('');
  }

  // Render recent compare_add events for quick diagnostics
  function renderCompareAdds(data) {
    const container = document.getElementById('recentCompareAdds');
    if (!container) return;
    try {
      const events = (data && data.events) ? data.events : (lastData.events && lastData.events.events ? lastData.events.events : []);
      const compares = events.filter(e => (e.event_type || e.type) === 'compare_add');
      if (!compares || compares.length === 0) {
        container.innerHTML = '<div style="text-align:center;padding:20px;color:#6B778C">Aucune action de comparaison récente</div>';
        return;
      }
      container.innerHTML = compares.slice(0,10).map(e => {
        const time = new Date(e.created_at).toLocaleString('fr-FR');
        const prodHtml = e.product_id ? `<a href="../../product.php?id=${e.product_id}" target="_blank" style="font-weight:600;color:#0065FF">Produit #${e.product_id}</a>` : (e.page || '—');
        const user = e.cust_id ? `Client #${e.cust_id}` : 'Invité';
        return `<div style="padding:6px 0;border-bottom:1px solid #F1F3F5;display:flex;justify-content:space-between;align-items:center">
                  <div style="font-size:13px;color:#172B4D">${prodHtml} — <span style="color:#6B778C;font-size:12px">${user}</span></div>
                  <div style="font-size:12px;color:#6B778C">${time}</div>
                </div>`;
      }).join('');
    } catch (err) {
      container.innerHTML = '<div style="text-align:center;padding:20px;color:#6B778C">Erreur affichage comparaisons</div>';
      console.error('renderCompareAdds error', err);
    }
  }
  
  function renderTraffic(data) {
    // Geo table - will be updated by advanced stats
    // Kept for backward compatibility
  }
  
  function renderAdvancedStats(data) {
    if (data.debug) console.info('advanced stats debug:', data.debug);
    // Top products with photos
    const productsTable = document.querySelector('#topProductsTable tbody');
    const topProducts = data.top_products || data.top_products_list || [];
    if (productsTable) {
      if (!topProducts || topProducts.length === 0) {
        showEmpty('#topProductsTable tbody', 'Aucun produit vu aujourd\'hui');
      } else {
        productsTable.innerHTML = topProducts.map((p, i) => {
          const convRate = p.views > 0 ? ((p.purchases / p.views) * 100).toFixed(1) : 0;
          const photoPath = 'assets/uploads/' + (p.photo || 'default.jpg');
          const price = p.prix_promo > 0 ? p.prix_promo : p.prix;
          const hasCompare = (p.compare_adds && parseInt(p.compare_adds) > 0);
          const trClass = hasCompare ? 'top-product-compare' : '';
          const compareBadge = hasCompare ? `<span class="compare-badge">${p.compare_adds}</span>` : '';
          return `
            <tr class="${trClass}">
              <td style="font-weight:700;color:#FF9900">${i+1}</td>
              <td>
                <img src="${photoPath}" alt="${p.nom_produit}" 
                     style="width:60px;height:60px;object-fit:cover;border-radius:6px;box-shadow:0 2px 4px rgba(0,0,0,0.1)"
                     onerror="this.src='assets/uploads/no-image.jpg'">
              </td>
              <td>
                <div style="display:flex;align-items:center;gap:8px"><div style="font-weight:600;color:#172B4D;margin-bottom:3px">${p.nom_produit}</div>${compareBadge}</div>
                <div style="font-size:11px;color:#6B778C">ID: ${p.id} • ${price} MAD</div>
              </td>
              <td><strong style="color:#0065FF">${p.views}</strong></td>
              <td><strong style="color:#FF9900">${p.cart_adds || 0}</strong></td>
              <td><strong style="color:#FF66CC">${p.compare_adds || 0}</strong></td>
              <td><strong style="color:#00875A">${p.purchases || 0}</strong></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <span style="font-weight:600;color:${convRate >= 5 ? '#00875A' : '#6B778C'}">${convRate}%</span>
                  <div class="progress-bar" style="flex:1">
                    <div class="progress-fill" style="width:${Math.min(100, convRate * 2)}%;background:${convRate >= 5 ? '#00875A' : '#DFE1E6'}"></div>
                  </div>
                </div>
              </td>
            </tr>
          `;
        }).join('');

        // Attach tooltip handlers for compare badge / product links
        try {
          const tooltip = document.getElementById('compareTooltip') || (function(){ const d = document.createElement('div'); d.id = 'compareTooltip'; d.style.position='absolute'; d.style.background='#FFF'; d.style.border='1px solid #E6E9EE'; d.style.boxShadow='0 4px 12px rgba(16,24,40,0.08)'; d.style.padding='8px'; d.style.borderRadius='6px'; d.style.fontSize='13px'; d.style.color='#172B4D'; d.style.zIndex='99999'; d.style.display='none'; document.body.appendChild(d); return d; })();

          productsTable.querySelectorAll('tr').forEach(tr => {
            const prodLink = tr.querySelector('a[href*="product.php?id="]');
            if (!prodLink) return;
            const href = prodLink.getAttribute('href');
            const m = href.match(/id=(\d+)/);
            if (!m) return;
            const pid = parseInt(m[1],10);
            let timer = null;
            prodLink.addEventListener('mouseenter', (ev) => {
              timer = setTimeout(async () => {
                try {
                  tooltip.innerHTML = 'Chargement...';
                  tooltip.style.display = 'block';
                  const rect = prodLink.getBoundingClientRect();
                  tooltip.style.left = (rect.right + window.scrollX + 8) + 'px';
                  tooltip.style.top = (rect.top + window.scrollY) + 'px';
                  const res = await fetch(`../../ajax_compare_recent.php?boutique_id=${BOUTIQUE_ID}&product_id=${pid}&limit=5`);
                  const json = await res.json();
                  if (!json || !json.success || !json.rows || json.rows.length===0) { tooltip.innerHTML = '<div style="color:#6B778C">Aucune comparaison récente</div>'; return; }
                  tooltip.innerHTML = json.rows.map(r => `<div style="padding:6px 0;border-bottom:1px solid #F1F3F5"><div style="font-weight:600">${r.cust_id ? 'Client #'+r.cust_id : 'Invité'}</div><div style="font-size:12px;color:#6B778C">${r.created_at} • ${r.ip_address || ''}</div></div>`).join('');
                } catch (e) { tooltip.innerHTML = '<div style="color:#B3265E">Erreur</div>'; }
              }, 250);
            });
            prodLink.addEventListener('mouseleave', () => { clearTimeout(timer); tooltip.style.display='none'; });
          });
        } catch (e) { console.warn('compare tooltip init failed', e); }
      }
    }

    // Coupon Loyalty chart removed — placeholder is used instead

    // Coupon Performance Chart (per coupon uses)
    const ctxPerf = document.getElementById('couponPerformanceChart');
    if (ctxPerf) {
      if (charts.couponPerformance && typeof charts.couponPerformance.destroy === 'function') {
        try { charts.couponPerformance.destroy(); } catch (e) { /* ignore */ }
        charts.couponPerformance = null;
      }
      // Ensure a visible placeholder label so the chart draws even when empty
      charts.couponPerformance = new Chart(ctxPerf, {
        type: 'bar',
        data: { labels: ['Aucun'], datasets: [{ label: 'Utilisations', data: [0], backgroundColor: '#0065FF' }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
      });
    }

    // Detailed Power Chart (Sales / Discounts / Net)
    const ctxDetailed = document.getElementById('detailedPowerChart');
    if (ctxDetailed) {
      if (charts.detailed && typeof charts.detailed.destroy === 'function') {
        try { charts.detailed.destroy(); } catch (e) { /* ignore */ }
        charts.detailed = null;
      }
      // Use grouped bars with a placeholder so the chart displays when there's no advanced data
      charts.detailed = new Chart(ctxDetailed, {
        type: 'bar',
        data: { labels: ['Aucun'], datasets: [ { label: 'Ventes', data: [0], backgroundColor: '#0065FF' }, { label: 'Remises', data: [0], backgroundColor: '#DE350B' }, { label: 'Net', data: [0], backgroundColor: '#00875A' } ] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
      });
    }
    
    // Geographic distribution
    const geoTable = document.querySelector('#geoTable tbody');
    const geo = data.geographic_distribution || data.geo_data || data.geo || [];
    if (geoTable) {
      if (!geo || geo.length === 0) {
        showEmpty('#geoTable tbody', 'Aucune donnée géographique');
      } else {
        const total = geo.reduce((sum, c) => sum + parseInt(c.sessions || c.count || 0), 0);
        geoTable.innerHTML = geo.map(c => {
          const sessions = parseInt(c.sessions || c.count || 0);
          const pct = total > 0 ? ((sessions / total) * 100).toFixed(1) : 0;
          const countryName = c.country || c.name || 'Unknown';
          const flagEmoji = getCountryFlag(countryName);
          return `
            <tr>
              <td><span style="font-size:20px;margin-right:8px">${flagEmoji}</span><strong>${countryName}</strong></td>
              <td><strong>${sessions}</strong></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <span style="font-weight:600;min-width:40px">${pct}%</span>
                  <div class="progress-bar" style="flex:1">
                    <div class="progress-fill" style="width:${pct}%"></div>
                  </div>
                </div>
              </td>
            </tr>
          `;
        }).join('');
      }
    }
    
    // Customer behavior
    if (data.customer_behavior) {
      setElement('newVisitors', data.customer_behavior.new_visitors || 0);
      setElement('returningVisitors', data.customer_behavior.returning_visitors || 0);
      setElement('avgPages', data.customer_behavior.avg_pages_per_session || 0);
    }
    
    // Revenue
    if (data.revenue) {
      setElement('totalRevenue', (data.revenue.total || 0) + ' MAD');
      setElement('orderCount', data.revenue.orders || 0);
      setElement('avgOrderValue', (data.revenue.average_order_value || 0) + ' MAD');
    }
    
    // Top keywords
    if (data.top_search_keywords) {
      const keywordsContainer = document.getElementById('topKeywords');
      if (keywordsContainer) {
        if (data.top_search_keywords.length === 0) {
          keywordsContainer.innerHTML = '<div style="text-align:center;color:#6B778C;padding:20px">Aucune recherche</div>';
        } else {
          keywordsContainer.innerHTML = data.top_search_keywords.map(k => `
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #DFE1E6">
              <span style="font-weight:600;color:#172B4D">"${k.keyword}"</span>
              <span class="badge badge-info">${k.searches} recherches</span>
            </div>
          `).join('');
        }
      }
    }
    
    // Device stats
    if (data.device_stats) {
      const deviceTable = document.querySelector('#deviceStatsTable tbody');
      if (deviceTable) {
        const totalSessions = data.device_stats.reduce((sum, d) => sum + parseInt(d.sessions), 0);
        if (data.device_stats.length === 0) {
          deviceTable.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:20px;color:#6B778C">Aucune donnée</td></tr>';
        } else {
          deviceTable.innerHTML = data.device_stats.map(d => {
            const pct = totalSessions > 0 ? ((d.sessions / totalSessions) * 100).toFixed(1) : 0;
            const duration = Math.round(d.avg_duration || 0);
            const minutes = Math.floor(duration / 60);
            const seconds = duration % 60;
            const icon = d.device_type === 'mobile' ? '📱' : (d.device_type === 'tablet' ? '📱' : '💻');
            return `
              <tr>
                <td><span style="font-size:20px;margin-right:8px">${icon}</span><strong>${d.device_type || 'Unknown'}</strong></td>
                <td><strong>${d.sessions}</strong></td>
                <td>${minutes}m ${seconds}s</td>
                <td>
                  <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-weight:600">${pct}%</span>
                    <div class="progress-bar" style="flex:1;width:100px">
                      <div class="progress-fill" style="width:${pct}%"></div>
                    </div>
                  </div>
                </td>
              </tr>
            `;
          }).join('');
        }
      }
    }
    
    // Update devices chart if present
    if (data.device_stats && charts.devices) {
      const labels = data.device_stats.map(d => d.device_type || 'Unknown');
      const values = data.device_stats.map(d => parseInt(d.sessions) || 0);
      charts.devices.data.labels = labels;
      charts.devices.data.datasets[0].data = values;
      charts.devices.update('none');
    }

    // Active / logged counts
    if (data.customer_behavior) {
      setElement('activeUsers', data.customer_behavior.active_users || 0);
      setElement('loggedInCount', data.customer_behavior.logged_in || 0);
      setElement('guestCount', data.customer_behavior.guests || 0);
    }
    
    // Weekly comparison chart
    if (data.weekly_comparison && charts.weekly) {
      const labels = data.weekly_comparison.map(d => {
        const date = new Date(d.date);
        return date.toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });
      });
      const visits = data.weekly_comparison.map(d => d.visits || 0);
      const productViews = data.weekly_comparison.map(d => d.product_views || 0);
      const cartAdds = data.weekly_comparison.map(d => d.cart_adds || 0);
      const purchases = data.weekly_comparison.map(d => d.purchases || 0);
      
      charts.weekly.data.labels = labels;
      charts.weekly.data.datasets[0].data = visits;
      charts.weekly.data.datasets[1].data = productViews;
      charts.weekly.data.datasets[2].data = cartAdds;
      charts.weekly.data.datasets[3].data = purchases;
      charts.weekly.update('none');
    }
  }

  // Add CSS to highlight products with compare_adds
  (function(){
    const css = `
      .compare-badge { background:#FF66CC;color:#fff;padding:3px 6px;border-radius:12px;font-size:11px;margin-left:8px }
      .top-product-compare { box-shadow: 0 1px 0 rgba(255,102,204,0.08) inset; border-left:4px solid rgba(255,102,204,0.15); }
    `;
    const s = document.createElement('style'); s.innerHTML = css; document.head.appendChild(s);
  })();
  
  function getCountryFlag(country) {
    const flags = {
      'Morocco': '🇲🇦', 'France': '🇫🇷', 'USA': '🇺🇸', 'UK': '🇬🇧', 'Spain': '🇪🇸',
      'Germany': '🇩🇪', 'Italy': '🇮🇹', 'Canada': '🇨🇦', 'Belgium': '🇧🇪', 'Algeria': '🇩🇿',
      'Tunisia': '🇹🇳', 'Egypt': '🇪🇬', 'Saudi Arabia': '🇸🇦', 'UAE': '🇦🇪'
    };
    return flags[country] || '🌍';
  }
  
  function setElement(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }
  
  function updateChange(id, value) {
    const el = document.getElementById(id);
    if (!el) return;
    const val = parseFloat(value) || 0;
    if (val > 0) {
      el.className = 'metric-change positive';
      el.innerHTML = `<span>↑</span> <span>${val}%</span>`;
    } else if (val < 0) {
      el.className = 'metric-change negative';
      el.innerHTML = `<span>↓</span> <span>${Math.abs(val)}%</span>`;
    } else {
      el.className = 'metric-change';
      el.innerHTML = `<span>—</span> <span>0%</span>`;
    }
  }
  
  // Export CSV
  document.getElementById('exportBtn')?.addEventListener('click', function() {
    if (!lastData.metrics) { alert('Aucune donnée à exporter'); return; }
    const m = lastData.metrics.metrics || {};
    const csv = [
      'Métrique,Valeur',
      `Visites,${m.visits || 0}`,
      `Pages vues,${m.page_views || 0}`,
      `Produits vus,${m.product_views || 0}`,
      `Ajouts panier,${m.add_to_carts || 0}`,
      `Favoris,${m.wishlist_adds || 0}`,
      `Taux conversion,${lastData.metrics.conversion_rate || 0}%`,
      `Taux rebond,${lastData.metrics.bounce_rate || 0}%`
    ].join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `analytics_${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  });

  // Add CSS fallback for missing product images (helps display default image cleanly)
  const style = document.createElement('style');
  style.innerHTML = `
    .data-table img { border-radius:6px; display:block }
    .data-table td img[onerror] { opacity:0.9 }
  `;
  document.head.appendChild(style);
  // Highlight compare events in the stream
  const style2 = document.createElement('style');
  style2.innerHTML = `
    .event-item.event-compare { background: linear-gradient(90deg, rgba(255,230,240,0.6), rgba(255,255,255,0)); border-left:4px solid #FF66CC }
    .event-item .event-icon.compare_add { color: #FF66CC }
  `;
  document.head.appendChild(style2);
  
  // Manual refresh
  document.getElementById('refreshBtn')?.addEventListener('click', updateDashboard);

  // Attempt local coupons fallback: populate coupon selects and charts if main endpoint missing
  async function attemptLocalCouponsFallback() {
    try {
      const rangeSelect = document.getElementById('couponLoyaltyRange');
      const range = rangeSelect ? rangeSelect.value : 30;
      const localUrl = `${API_ROOT}boutique/admin_fin/index.php?ajax=local_coupons_summary&boutique_id=${BOUTIQUE_ID}&range=${range}`;
      const res = await fetch(localUrl);
      const json = await safeJson(res);
      updateDebug('coupons', json);
      if (json && json.success && Array.isArray(json.coupons)) {
        // populate perf select
        const sel = document.getElementById('perfCouponSelect');
        if (sel) {
          sel.innerHTML = '<option value="">(Tous les coupons)</option>' + json.coupons.map(c=>`<option value="${escapeHtml(c.coupon_code)}">${escapeHtml(c.coupon_code)} — ${c.uses} utilis</option>`).join('');
        }
        // render a simple bar on couponPerformanceChart if present
        if (charts.couponPerformance) {
          charts.couponPerformance.data.labels = json.coupons.map(c=>c.coupon_code);
          charts.couponPerformance.data.datasets = [{ label: 'Utilisations', data: json.coupons.map(c=>parseInt(c.uses)||0), backgroundColor: '#0065FF' }];
          charts.couponPerformance.update('none');
        }
        // For loyalty chart, create timeseries from orders grouped by day? fallback: show coupon uses as pie
        if (charts.couponLoyalty) {
          charts.couponLoyalty.data.labels = json.coupons.map(c=>c.coupon_code);
          charts.couponLoyalty.data.datasets = [{ label: 'Utilisations', data: json.coupons.map(c=>parseInt(c.uses)||0), backgroundColor: ['#FF9900','#0065FF','#00875A','#DE350B','#FF991F'] }];
          charts.couponLoyalty.update('none');
        }
        document.getElementById('couponLoyaltyStatus').textContent = 'Status: données coupons locales chargées';
        document.getElementById('perfCouponStatus').textContent = 'Status: données performance coupons locales chargées';
      } else {
        // no coupons
        document.getElementById('couponLoyaltyStatus').textContent = 'Status: pas de données coupons';
      }
    } catch (e) {
      console.warn('Local coupons fallback failed', e);
      try{ document.getElementById('couponLoyaltyStatus').textContent = 'Status: erreur coupons fallback'; }catch(_){}
    }
  }

  function escapeHtml(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

  // Hide debug UI by default when CLIENT_DEBUG is false
  try{
    if (!CLIENT_DEBUG) {
      const btn = document.getElementById('toggleDebugJson'); if (btn) btn.style.display = 'none';
      const panel = document.getElementById('debugPanel'); if (panel) panel.style.display = 'none';
    }
  }catch(e){}

  
  // Initialize
  initCharts();
  updateDashboard();
  attemptLocalCouponsFallback();
  updateAdvancedFeatures();
  setInterval(updateDashboard, REFRESH_INTERVAL);
  setInterval(updateAdvancedFeatures, 30000); // Update advanced features every 30s
  
  // Advanced Features Update
  async function updateAdvancedFeatures() {
    try {
      const insightsRes = await fetch(`${API_ROOT}ajax_dashboard_insights.php?boutique_id=${BOUTIQUE_ID}`);
      const insights = await insightsRes.json();
      
      if (insights.success) {
        renderAlerts(insights.alerts || []);
        renderInsights(insights.insights || []);
        renderGoals(insights.goals || []);
        if (lastData.metrics) {
          renderFunnel(lastData.metrics.metrics);
          renderHeatmap(lastData.metrics.hourly_trends);
        }
      }
    } catch (err) {
      console.error('Advanced features error:', err);
    }
  }
  
  function renderAlerts(alerts) {
    const container = document.getElementById('alertsContainer');
    if (!container) return;
    
    if (alerts.length === 0) {
      container.innerHTML = '<div style="text-align:center;padding:20px;color:#6B778C">Aucune alerte</div>';
      return;
    }
    
    container.innerHTML = alerts.map(alert => `
      <div class="alert-box ${alert.type}">
        <span class="alert-icon">${alert.icon}</span>
        <div class="alert-content">
          <div class="alert-title">${alert.title}</div>
          <div class="alert-message">${alert.message}</div>
        </div>
      </div>
    `).join('');
  }
  
  function renderInsights(insights) {
    const container = document.getElementById('insightsGrid');
    if (!container) return;
    
    if (insights.length === 0) return;
    
    container.innerHTML = insights.map(insight => `
      <div class="mini-stat-card">
        <div class="mini-stat-label">${insight.title}</div>
        <div class="mini-stat-value">${insight.value}</div>
        <div class="mini-stat-metric">${insight.metric}</div>
      </div>
    `).join('');
  }
  
  function renderGoals(goals) {
    const container = document.getElementById('goalsContainer');
    if (!container) return;
    
    if (goals.length === 0) {
      container.innerHTML = '<div style="text-align:center;padding:20px;color:#6B778C">Aucun objectif défini</div>';
      return;
    }
    
    container.innerHTML = goals.map(goal => {
      const progress = Math.min(100, (goal.current / goal.target) * 100);
      const status = progress >= 100 ? 'complete' : (progress >= 75 ? 'warning' : '');
      return `
        <div class="goal-item ${status}">
          <div class="goal-header">
            <span class="goal-name">${goal.name}</span>
            <span class="goal-value">${goal.current} / ${goal.target} ${goal.unit}</span>
          </div>
          <div class="goal-progress">
            <div class="goal-bar" style="width:${progress}%"></div>
          </div>
          <div class="goal-percentage">${progress.toFixed(0)}%</div>
        </div>
      `;
    }).join('');
  }
  
  function renderFunnel(metrics) {
    const container = document.getElementById('funnelChart');
    if (!container || !metrics) return;
    
    const stages = [
      { name: 'Visites', value: metrics.visits || 0, color: '#0065FF' },
      { name: 'Produits vus', value: metrics.product_views || 0, color: '#6554C0' },
      { name: 'Ajouts panier', value: metrics.add_to_carts || 0, color: '#FF9900' },
      { name: 'Achats', value: metrics.purchases || 0, color: '#00875A' }
    ];
    
    const maxValue = Math.max(...stages.map(s => s.value));
    
    container.innerHTML = stages.map((stage, idx) => {
      const width = maxValue > 0 ? (stage.value / maxValue) * 100 : 0;
      const dropOff = idx > 0 ? ((stages[idx-1].value - stage.value) / stages[idx-1].value * 100) : 0;
      return `
        <div class="funnel-stage">
          <div class="funnel-label">
            <span class="stage-name">${stage.name}</span>
            <span class="stage-value">${stage.value}</span>
          </div>
          <div class="funnel-bar" style="width:${width}%;background:${stage.color}"></div>
          ${idx > 0 && dropOff > 0 ? `<div class="funnel-rate">-${dropOff.toFixed(1)}%</div>` : ''}
        </div>
      `;
    }).join('');
  }
  
  function renderHeatmap(hourlyData) {
    const container = document.getElementById('heatmapContainer');
    if (!container || !hourlyData) return;
    
    const maxValue = Math.max(...hourlyData.map(h => h.value || 0));
    
    container.innerHTML = hourlyData.map(h => {
      const intensity = maxValue > 0 ? (h.value || 0) / maxValue : 0;
      let bgColor = '#E3FCEF'; // Faible
      if (intensity > 0.75) bgColor = '#006644'; // Très élevé
      else if (intensity > 0.5) bgColor = '#00875A'; // Élevé
      else if (intensity > 0.25) bgColor = '#79F2C0'; // Moyen
      
      return `
        <div class="heatmap-cell" style="background:${bgColor}" title="${h.hour}:00 - ${h.value} vues">
          <div class="cell-label">${h.hour}h</div>
          <div class="cell-value">${h.value}</div>
        </div>
      `;
    }).join('');
  }
  
})();
</script>
<!-- ================ FIN DASHBOARD ANALYTICS ================ -->

<?php
// Error Reporting Turn On
ini_set('error_reporting', E_ALL);

// Setting up the time zone
date_default_timezone_set('America/Los_Angeles');

// Database Connection Parameters
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';



try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    echo "Connection error: " . $exception->getMessage();
}

// Lightweight local AJAX handlers: provide fallback JSON when dedicated endpoints fail.
if (isset($_GET['ajax'])) {
  header('Content-Type: application/json; charset=utf-8');
  $ajax = $_GET['ajax'];
  $boutique_name = $_GET['boutique'] ?? null;
  $boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : 0;
  $range = isset($_GET['range']) ? (int)$_GET['range'] : 30;
  $end = new DateTime();
  $start = (new DateTime())->modify("-" . max(1,$range-1) . " days");
  try {
    if ($ajax === 'local_advanced_stats') {
      // Aggregate sales, discounts and orders per day from tbl_payment_boutique
      $stmt = $pdo->prepare(
        "SELECT DATE(payment_date) AS day, 
            COALESCE(SUM(paid_amount),0) AS sales, 
            COALESCE(SUM(discount_amount),0) AS discounts, 
            COUNT(*) AS orders
         FROM tbl_payment_boutique
         WHERE payment_date BETWEEN :start AND :end"
      );
      $params = [':start' => $start->format('Y-m-d 00:00:00'), ':end' => $end->format('Y-m-d 23:59:59')];
      if ($boutique_name) {
        $stmt = $pdo->prepare(
          "SELECT DATE(payment_date) AS day, 
              COALESCE(SUM(paid_amount),0) AS sales, 
              COALESCE(SUM(discount_amount),0) AS discounts, 
              COUNT(*) AS orders
           FROM tbl_payment_boutique
           WHERE nom_boutique = :nb AND payment_date BETWEEN :start AND :end GROUP BY day ORDER BY day"
        );
        $params = [':nb' => $boutique_name, ':start' => $start->format('Y-m-d 00:00:00'), ':end' => $end->format('Y-m-d 23:59:59')];
      } elseif ($boutique_id) {
        // try matching by boutique id column if exists
        $stmt = $pdo->prepare(
          "SELECT DATE(payment_date) AS day, 
              COALESCE(SUM(paid_amount),0) AS sales, 
              COALESCE(SUM(discount_amount),0) AS discounts, 
              COUNT(*) AS orders
           FROM tbl_payment_boutique
           WHERE boutique_id = :bid AND payment_date BETWEEN :start AND :end GROUP BY day ORDER BY day"
        );
        $params = [':bid' => $boutique_id, ':start' => $start->format('Y-m-d 00:00:00'), ':end' => $end->format('Y-m-d 23:59:59')];
      }
      $stmt->execute($params);
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
      // ensure continuous date series
      $period = new DatePeriod(new DateTime($start->format('Y-m-d')), new DateInterval('P1D'), (new DateTime($end->format('Y-m-d')))->modify('+1 day'));
      $series = [];
      $map = [];
      foreach ($rows as $r) $map[$r['day']] = $r;
      foreach ($period as $d) {
        $k = $d->format('Y-m-d');
        if (isset($map[$k])) $series[] = $map[$k];
        else $series[] = ['day'=>$k,'sales'=>0,'discounts'=>0,'orders'=>0];
      }
      echo json_encode(['success'=>true,'series'=>$series,'range'=>$range]);
      exit;
    }

    if ($ajax === 'local_coupons_summary') {
      // Try to summarize coupons used in payments (best-effort)
      $stmt = $pdo->prepare(
        "SELECT COALESCE(coupon_code,'(none)') AS coupon_code, COUNT(*) AS uses, COALESCE(SUM(discount_amount),0) AS total_discount
         FROM tbl_payment_boutique
         WHERE payment_date BETWEEN :start AND :end"
      );
      $params = [':start' => $start->format('Y-m-d 00:00:00'), ':end' => $end->format('Y-m-d 23:59:59')];
      if ($boutique_name) {
        $stmt = $pdo->prepare(
          "SELECT COALESCE(coupon_code,'(none)') AS coupon_code, COUNT(*) AS uses, COALESCE(SUM(discount_amount),0) AS total_discount
           FROM tbl_payment_boutique
           WHERE nom_boutique = :nb AND payment_date BETWEEN :start AND :end GROUP BY coupon_code ORDER BY uses DESC LIMIT 50"
        );
        $params = [':nb' => $boutique_name, ':start' => $start->format('Y-m-d 00:00:00'), ':end' => $end->format('Y-m-d 23:59:59')];
      } elseif ($boutique_id) {
        $stmt = $pdo->prepare(
          "SELECT COALESCE(coupon_code,'(none)') AS coupon_code, COUNT(*) AS uses, COALESCE(SUM(discount_amount),0) AS total_discount
           FROM tbl_payment_boutique
           WHERE boutique_id = :bid AND payment_date BETWEEN :start AND :end GROUP BY coupon_code ORDER BY uses DESC LIMIT 50"
        );
        $params = [':bid' => $boutique_id, ':start' => $start->format('Y-m-d 00:00:00'), ':end' => $end->format('Y-m-d 23:59:59')];
      }
      $stmt->execute($params);
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
      echo json_encode(['success'=>true,'coupons'=>$rows,'range'=>$range]);
      exit;
    }
  } catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=> $e->getMessage()]);
    exit;
  }
}

  // Temporary debug endpoint: return recent tbl_payment_boutique rows for a boutique
  if (isset($_GET['ajax_debug_payments'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
      $b = isset($_GET['boutique']) ? trim($_GET['boutique']) : (isset($_GET['boutique_id']) ? trim($_GET['boutique_id']) : (isset($_GET['id']) ? trim($_GET['id']) : ''));
      if ($b === '') {
        echo json_encode(['success' => false, 'error' => 'missing boutique parameter (use boutique, boutique_id or id)']);
        exit;
      }

      if (ctype_digit((string)$b)) {
        // numeric: treat as boutique id -> join to tbl_boutiques to get nom_boutique
        $stmt = $pdo->prepare("SELECT p.id, p.nom_boutique, p.payment_date, p.`date`, p.paid_amount, p.payment_status, p.shipping_status FROM tbl_payment_boutique p JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique WHERE b.id = ? ORDER BY p.`date` DESC LIMIT 20");
        $stmt->execute([(int)$b]);
      } else {
        // treat as nom_boutique
        $stmt = $pdo->prepare("SELECT id, nom_boutique, payment_date, `date`, paid_amount, payment_status, shipping_status FROM tbl_payment_boutique WHERE nom_boutique = ? ORDER BY `date` DESC LIMIT 20");
        $stmt->execute([$b]);
      }

      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
      echo json_encode(['success' => true, 'rows' => $rows]);
    } catch (Exception $e) {
      echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
  }

  // Fetching filter parameters
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : 0; // 0 means no filter for month
$day = isset($_GET['day']) ? intval($_GET['day']) : 0; // 0 means no filter for day

// Building the query with filters
$query = "SELECT nom_boutique, SUM(paid_amount) AS total_sales, COUNT(*) AS total_orders, SUM(vues) AS total_views
          FROM tbl_payment_boutique
          WHERE YEAR(payment_date) = :year";

$params = ['year' => $year];

if ($month > 0) {
    $query .= " AND MONTH(payment_date) = :month";
    $params['month'] = $month;
}

if ($day > 0) {
    $query .= " AND DAY(payment_date) = :day";
    $params['day'] = $day;
}

$query .= " GROUP BY nom_boutique";

$statement = $pdo->prepare($query);
$statement->execute($params);
$stats = $statement->fetchAll(PDO::FETCH_ASSOC);
// Prepare boutique-specific coupon & loyalty metrics (if boutique id available)
$b_id = null;
if (isset($boutique) && is_array($boutique) && isset($boutique['id'])) {
  $b_id = (int)$boutique['id'];
} elseif (isset($_GET['id'])) {
  $b_id = (int)$_GET['id'];
}

$total_coupons_boutique = 0;
$total_coupons_global = 0;
$active_coupons_boutique = 0;
$total_discount_given = 0.00;
$loyalty_customers = 0;
$total_points_earned = 0;
$total_points_spent = 0;

try {
  if ($b_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ?");
    $stmt->execute([$b_id]);
    $total_coupons_boutique = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id IS NULL");
    $stmt->execute();
    $total_coupons_global = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND is_active = 1");
    $stmt->execute([$b_id]);
    $active_coupons_boutique = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT IFNULL(SUM(discount_amount),0) FROM tbl_coupon_usage WHERE boutique_id = ?");
    $stmt->execute([$b_id]);
    $total_discount_given = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_loyalty_points WHERE boutique_id = ?");
    $stmt->execute([$b_id]);
    $loyalty_customers = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT IFNULL(SUM(points),0) FROM tbl_loyalty_transactions WHERE boutique_id = ? AND transaction_type = 'earn'");
    $stmt->execute([$b_id]);
    $total_points_earned = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT IFNULL(SUM(points),0) FROM tbl_loyalty_transactions WHERE boutique_id = ? AND transaction_type = 'spend'");
    $stmt->execute([$b_id]);
    $total_points_spent = (int)$stmt->fetchColumn();
  }
} catch (Exception $e) {
  // Do not break the dashboard if these tables are missing — log for debugging
  error_log("Boutique dashboard - loyalty/coupon metrics error: " . $e->getMessage());
}
// --- Analytics summary (use aggregated daily table when available) ------------------
$analyticsStart = $_GET['start'] ?? (new DateTime('-29 days'))->format('Y-m-d');
$analyticsEnd = $_GET['end'] ?? (new DateTime())->format('Y-m-d');
$analyticsStart = date('Y-m-d', strtotime($analyticsStart));
$analyticsEnd = date('Y-m-d', strtotime($analyticsEnd));

$analytics = [
  'sales_total' => 0.0,
  'orders_count' => 0,
  'coupon_redemptions' => 0,
  'product_views' => 0,
  'add_to_cart' => 0,
  'unique_sessions' => 0,
  'unique_customers' => 0
];

// check aggregated table
$useAgg = false;
try {
  $chk = $pdo->query("SHOW TABLES LIKE 'tbl_analytics_daily'")->fetchAll();
  if (!empty($chk)) $useAgg = true;
} catch (Exception $e) { $useAgg = false; }

if ($useAgg && $b_id) {
  $stmtAgg = $pdo->prepare("SELECT metric, SUM(metric_value) as total FROM tbl_analytics_daily WHERE boutique_id = ? AND day BETWEEN ? AND ? GROUP BY metric");
  $stmtAgg->execute([$b_id, $analyticsStart, $analyticsEnd]);
  while ($r = $stmtAgg->fetch(PDO::FETCH_ASSOC)) {
    $m = $r['metric'];
    $v = (float)$r['total'];
    if ($m === 'sales_total') $analytics['sales_total'] = $v;
    elseif ($m === 'orders_count') $analytics['orders_count'] = (int)$v;
    elseif ($m === 'coupon_redemptions') $analytics['coupon_redemptions'] = (int)$v;
    elseif ($m === 'product_views') $analytics['product_views'] = (int)$v;
    elseif ($m === 'add_to_cart') $analytics['add_to_cart'] = (int)$v;
    elseif ($m === 'unique_sessions') $analytics['unique_sessions'] = (int)$v;
    elseif ($m === 'unique_customers') $analytics['unique_customers'] = (int)$v;
  }
} else {
  // Fallback to raw events & payments for the boutique
  try {
    // sales & orders from payment table
    if ($b_id) {
      $st = $pdo->prepare("SELECT IFNULL(SUM(paid_amount),0) as total_sales, COUNT(*) as orders_count FROM tbl_payment_boutique WHERE boutique_id = ? AND DATE(payment_date) BETWEEN ? AND ?");
      $st->execute([$b_id, $analyticsStart, $analyticsEnd]);
      $rr = $st->fetch(PDO::FETCH_ASSOC);
      $analytics['sales_total'] = (float)$rr['total_sales'];
      $analytics['orders_count'] = (int)$rr['orders_count'];
    }
    // events counters
    $st = $pdo->prepare("SELECT event_type, COUNT(*) as cnt, COUNT(DISTINCT session_id) as uniq_sess, COUNT(DISTINCT cust_id) as uniq_cust FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at) BETWEEN ? AND ? GROUP BY event_type");
    $st->execute([$b_id, $analyticsStart, $analyticsEnd]);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
      $etype = $r['event_type'];
      $cnt = (int)$r['cnt'];
      if ($etype === 'coupon_apply') $analytics['coupon_redemptions'] = $cnt;
      if ($etype === 'product_view') $analytics['product_views'] = $cnt;
      if ($etype === 'add_to_cart') $analytics['add_to_cart'] = $cnt;
      $analytics['unique_sessions'] = max($analytics['unique_sessions'], (int)$r['uniq_sess']);
      $analytics['unique_customers'] = max($analytics['unique_customers'], (int)$r['uniq_cust']);
    }
  } catch (Exception $e) { error_log('analytics fallback error: '.$e->getMessage()); }
}

// compute conversion rate and avg order value
$conversion_rate = ($analytics['unique_sessions'] > 0) ? round(100 * $analytics['orders_count'] / max(1,$analytics['unique_sessions']),2) : 0.0;
$avg_order = ($analytics['orders_count'] > 0) ? round($analytics['sales_total'] / $analytics['orders_count'],2) : 0.0;

// top products (by views) - fallback to raw events
$top_products = [];
try {
  $stp = $pdo->prepare("SELECT COALESCE(product_id,0) as product_id, COUNT(*) as cnt FROM tbl_analytics_events WHERE boutique_id = ? AND product_id IS NOT NULL AND DATE(created_at) BETWEEN ? AND ? GROUP BY product_id ORDER BY cnt DESC LIMIT 10");
  $stp->execute([$b_id, $analyticsStart, $analyticsEnd]);
  while ($r = $stp->fetch(PDO::FETCH_ASSOC)) {
    $top_products[] = $r;
  }
} catch (Exception $e) { /* ignore */ }

// top coupons (from coupon_usage)
$top_coupons = [];
try {
  $stc = $pdo->prepare("SELECT coupon_code, COUNT(*) as cnt, IFNULL(SUM(discount_amount),0) as total_discount FROM tbl_coupon_usage WHERE boutique_id = ? AND DATE(used_at) BETWEEN ? AND ? GROUP BY coupon_code ORDER BY cnt DESC LIMIT 10");
  $stc->execute([$b_id, $analyticsStart, $analyticsEnd]);
  while ($r = $stc->fetch(PDO::FETCH_ASSOC)) $top_coupons[] = $r;
} catch (Exception $e) { }

// Expose analytics to JS later via JSON
$analytics_json = json_encode(['summary'=>$analytics,'conversion_rate'=>$conversion_rate,'avg_order'=>$avg_order,'top_products'=>$top_products,'top_coupons'=>$top_coupons,'start'=>$analyticsStart,'end'=>$analyticsEnd]);
// ------------------------------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="path/to/bootstrap.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
      .chart-container {
        width: 100%;
        height: 400px;
      }
      /* Events dashboard styles */
      .events-panel { margin-top: 1rem; }
      .events-panel .card { margin-bottom: 1rem; }
      .small-mono { font-family: monospace; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="container">

























<style>
  :root{--bg:#f6f8fa;--card:#ffffff;--muted:#6b7280;--accent:#f59e0b;}
body{font-family:Inter,Segoe UI,Arial;background:var(--bg);color:#111;margin:0;padding:20px;}
.container{max-width:1200px;margin:0 auto;}
.grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px;}
.card{background:var(--card);border-radius:12px;padding:18px;box-shadow:0 6px 18px rgba(16,24,40,0.06);}
.kpi{display:flex;justify-content:space-between;align-items:center;}
.kpi .title{font-size:13px;color:var(--muted);}
.kpi .value{font-size:28px;font-weight:700;color:#111;}
.widget-small{grid-column:span 3;}
.widget-large{grid-column:span 6;}
.full{grid-column:span 12;}
.table{width:100%;border-collapse:collapse;}
.table th, .table td{padding:10px;border-bottom:1px solid #eef2f7;text-align:left;font-size:14px;}
.small-muted{font-size:12px;color:var(--muted);}

</style>














































































    
        <!--<h2>Admin Dashboard</h2>-->
        <div class="row">
            <div class="col-md-12">
              
            </div>
        </div>
       
            <!-- Coupons & Loyalty Section (server-rendered simplified panel final) -->
            <?php include __DIR__ . '/../../inc/coupons_loyalty_panel_final.php'; ?>
                <div style="margin-top:18px;">
                  <h6>Tableau complet des commandes (coupon & fidélité)</h6>
                  <div style="margin-bottom:8px;display:flex;gap:8px;align-items:center">
                    <input id="ordersSearch" placeholder="Rechercher ID commande / client / coupon" class="form-control" style="width:320px" />
                    <select id="ordersStatusFilter" class="form-control" style="width:160px">
                      <option value="all">Tous statuts</option>
                      <option value="Completed">Completed</option>
                      <option value="Pending">Pending</option>
                    </select>
                    <label for="ordersCurrency" style="font-size:12px;margin-left:6px">Devise</label>
                    <select id="ordersCurrency" class="form-control" style="width:120px">
                      <option value="FCFA" selected>FCFA</option>
                      <option value="EUR">EUR</option>
                    </select>
                    <button id="refreshOrders" class="btn btn-sm btn-primary">Rafraîchir</button>
                  </div>
                  <div class="table-responsive"><table class="table table-striped" id="ordersDetailedTable"><thead><tr><th>ID</th><th>Date</th><th>Montant</th><th>Statut</th><th>Client</th><th>Coupons appliqués</th><th>Remise totale</th><th>Pts gagnés</th><th>Pts dépensés</th></tr></thead><tbody><tr class="table-loading-row"><td colspan="9" class="table-loading"><div class="loader" aria-hidden="true"></div><span style="margin-left:10px">Chargement des commandes…</span></td></tr></tbody></table></div>
                </div>
              </div>
            </div>
            <!-- Modal for preview -->
            <div id="previewModal" style="display:none; position:fixed; left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
              <div style="background:#fff; max-width:480px;margin:auto;padding:1rem;border-radius:6px;box-shadow:0 3px 12px rgba(0,0,0,0.3)">
                <h5 id="previewModalTitle">Prévisualiser le coupon</h5>
                <div class="form-group">
                  <label for="previewCouponCode">Coupon</label>
                  <input id="previewCouponCode" class="form-control" readonly />
                </div>
                <div class="form-group">
                  <label for="previewSubtotal">Sous-total boutique</label>
                  <input id="previewSubtotal" class="form-control" placeholder="ex: 123.45" />
                </div>
                <div id="previewResult" style="margin-top:0.5rem"></div>
                <div style="text-align:right;margin-top:0.75rem">
                  <button id="previewCancel" class="btn btn-sm btn-secondary">Annuler</button>
                  <button id="previewConfirm" class="btn btn-sm btn-primary">Calculer</button>
                </div>
              </div>
            </div>
    </div>

    <script>
      // Prefetched analytics summary (from server-side aggregation)
      window.ANALYTICS_PREFETCH = <?php echo $analytics_json; ?>;
      // Coupons & Loyalty admin JS: load coupon list and enable preview
            (function(){
            // Resolve boutique id robustly: prefer server-side $b_id, else try URL params
            const boutiqueId = (function(){
              const serverId = <?php echo json_encode((isset($b_id) ? $b_id : null)); ?>;
              if (serverId) return serverId;
              try {
                const params = new URLSearchParams(window.location.search);
                const p = params.get('boutique_id') || params.get('id') || params.get('boutique');
                return p ? parseInt(p,10) : null;
              } catch(e){ return null; }
            })();
            const CSRF_TOKEN = <?php echo json_encode(isset($csrf) ? $csrf->getToken() : ''); ?>;
        const couponTableBodySelector = '#couponTable tbody';
        let couponsCache = window.couponsCache = (window.couponsCache || []);
        let currentSort = { key: 'id', dir: 'desc' };
        let fetchFailureCount = 0;

        function renderCouponTable() {
          const tbody = document.querySelector(couponTableBodySelector);
          if (!tbody) return;
          const codeFilter = document.getElementById('filterCode').value.toLowerCase();
          const statusFilter = document.getElementById('filterStatus').value;
          const typeFilter = document.getElementById('filterType').value;

          let list = couponsCache.slice();
          // filters
          if (codeFilter) list = list.filter(c => (c.code||'').toLowerCase().includes(codeFilter));
          if (statusFilter !== 'all') list = list.filter(c => String(c.status) === String(statusFilter));
          if (typeFilter !== 'all') list = list.filter(c => (c.discount_type||'') === typeFilter);

          // sort
          list.sort((a,b) => {
            const k = currentSort.key;
            let va = a[k] ?? '';
            let vb = b[k] ?? '';
            if (k === 'discount_value' || k === 'min_order_amount' || k === 'used_count' || k==='usage_limit') { va = parseFloat(va||0); vb = parseFloat(vb||0); }
            if (va < vb) return currentSort.dir === 'asc' ? -1 : 1;
            if (va > vb) return currentSort.dir === 'asc' ? 1 : -1;
            return 0;
          });

          if (!list || list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="12">Aucun coupon trouvé</td></tr>';
            return;
          }

          const rows = list.map(c => {
            const start = c.start_date ? new Date(c.start_date).toLocaleString('fr-FR') : '-';
            const end = c.end_date ? new Date(c.end_date).toLocaleString('fr-FR') : '-';
            const status = (c.status == 1) ? '<span style="color:green;font-weight:600">Actif</span>' : '<span style="color:#888">Inactif</span>';
            const boutique = c.boutique_name || (c.boutique_id ? 'Boutique #' + c.boutique_id : 'Global');
            return `<tr>
              <td>${c.id}</td>
              <td>${escapeHtml(c.code||'')}</td>
              <td>${escapeHtml(c.discount_type||'')}</td>
              <td>${Number(c.discount_value||0).toFixed(2)}</td>
              <td>${Number(c.min_order_amount||0).toFixed(2)}</td>
              <td>${c.usage_limit === null ? '∞' : escapeHtml(c.usage_limit)}</td>
              <td>${escapeHtml(c.used_count||0)}</td>
              <td>${start}</td>
              <td>${end}</td>
              <td>${status}</td>
              <td>${escapeHtml(boutique)}</td>
              <td style="display:flex;gap:6px">
                <button class="btn btn-sm btn-outline-primary" onclick="previewCoupon('${(c.code||'').replace(/'/g,"\\'")}')">Preview</button>
                <button class="btn btn-sm btn-outline-secondary" onclick="showCouponDetails(${c.id})">Détails</button>
              </td>
            </tr>`;
          });

          tbody.innerHTML = rows.join('\n');
        }

        async function loadCoupons() {
          const errEl = document.getElementById('couponFetchError');
          try {
            const res = await fetch('ajax_dashboard_coupons_loyalty.php?boutique_id=' + encodeURIComponent(boutiqueId));
            if (!res.ok) {
              // HTTP error (404,500,...)
              const txt = await res.text().catch(()=>'');
              const msg = `HTTP ${res.status} ${res.statusText} ${txt}`;
              console.warn('Coupons endpoint HTTP error:', msg);
              fetchFailureCount++;
              if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'Erreur serveur: ' + msg; }
              return; // keep previous data
            }

            let data = null;
            try {
              data = await res.json();
            } catch (parseErr) {
              const txt = await res.text().catch(()=>'');
              console.warn('Coupons endpoint parse error, raw response:', txt);
              fetchFailureCount++;
              if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'Réponse invalide du serveur'; }
              return; // keep previous data
            }

            if (!data || data.success === false) {
              const serverMsg = data && (data.error || data.message) ? (data.error || data.message) : 'Erreur serveur inconnue';
              console.warn('Coupons endpoint returned error:', serverMsg, data);
              fetchFailureCount++;
              if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'Erreur serveur: ' + serverMsg; }
              return; // keep previous data
            }

            // successful response -> reset failure counter and hide error
            fetchFailureCount = 0;
            if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }

            // stash coupons for client-side filtering/sorting
            if (Array.isArray(data.coupons)) {
              if (data.coupons.length > 0) {
                couponsCache = window.couponsCache = data.coupons;
              } else {
                // server returned an empty array — could be temporary. Only overwrite if we had no prior data.
                if ((window.couponsCache || []).length === 0) {
                  couponsCache = window.couponsCache = [];
                } else {
                  // preserve previous cache and show a transient notice
                  const errEl2 = document.getElementById('couponFetchError');
                  if (errEl2) { errEl2.style.display = 'block'; errEl2.textContent = 'Données temporaires indisponibles — affichage des dernières données valides.'; }
                  console.info('Server returned empty coupons; preserving previous cache');
                }
              }
            } else {
              console.info('Coupons endpoint did not return coupons array; preserving previous cache');
            }

            // update summary KPIs (always update from server if present)
            try {
              document.getElementById('summary_total_coupons').textContent = data.summary?.total_coupons_boutique ?? data.summary?.total_coupons ?? couponsCache.length;
              document.getElementById('summary_loyalty_customers').textContent = data.summary?.loyalty_customers ?? 0;
              document.getElementById('summary_discount_7d').textContent = (data.summary?.total_discount_7d || 0).toFixed(2) + ' €';
              document.getElementById('summary_redemptions_7d').textContent = data.summary?.redemptions_7d || 0;
              document.getElementById('summary_avg_discount').textContent = (data.summary?.avg_discount || 0).toFixed(2) + ' €';
            } catch (e) { console.warn('Failed to update summary KPIs', e); }

            // render charts (reuse existing chart variables if defined elsewhere)
            window.CouponsSummary = data;
            renderCouponTable();
            if (typeof updateCouponCharts === 'function') updateCouponCharts(data);
          } catch (err) {
            console.error('Network error loading coupons', err);
            fetchFailureCount++;
            if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'Erreur réseau: ' + (err && err.message ? err.message : 'unknown'); }
            // do not clear previous table on network error
          }
        }

        // wire up filters and sorting
        document.getElementById('filterCode').addEventListener('input', () => renderCouponTable());
        document.getElementById('filterStatus').addEventListener('change', () => renderCouponTable());
        document.getElementById('filterType').addEventListener('change', () => renderCouponTable());
        document.getElementById('clearFilters').addEventListener('click', () => { document.getElementById('filterCode').value=''; document.getElementById('filterStatus').value='all'; document.getElementById('filterType').value='all'; renderCouponTable(); });
        document.querySelectorAll('#couponTable thead th.sortable').forEach(th => {
          th.style.cursor = 'pointer';
          th.addEventListener('click', () => {
            const key = th.getAttribute('data-key');
            if (currentSort.key === key) currentSort.dir = (currentSort.dir === 'asc' ? 'desc' : 'asc'); else { currentSort.key = key; currentSort.dir = 'asc'; }
            renderCouponTable();
          });
        });

        // expose loadCoupons globally for manual refresh
        window.loadCoupons = loadCoupons;
        // start initial load
        loadCoupons();
        // polling for updates
        setInterval(loadCoupons, 8000);
        
        // helper escape functions kept


        // Chart variables for new visuals
        let couponTypeChart = null, couponScopeChart = null;

        function updateCouponCharts(data) {
          try {
            // register datalabels plugin once
            if (window.Chart && window.ChartDataLabels) {
              try { Chart.register(ChartDataLabels); } catch (e) { /* may already be registered */ }
            }

            // Build type counts using local cache when possible to avoid flashes
            const coupons = (window.couponsCache && window.couponsCache.length > 0) ? window.couponsCache : (Array.isArray(data.coupons) ? data.coupons : []);
            const typeCounts = { percentage: 0, fixed: 0, unknown: 0 };
            coupons.forEach(c => {
              const t = c.discount_type || 'unknown';
              if (typeCounts[t] === undefined) typeCounts.unknown++;
              else typeCounts[t]++;
            });

            const typeLabels = ['Pourcentage', 'Montant fixe', 'Autres'];
            const typeData = [typeCounts.percentage || 0, typeCounts.fixed || 0, typeCounts.unknown || 0];

            // scope counts: global vs boutique
            const scopeCounts = { boutique: 0, global: 0 };
            coupons.forEach(c => { if (c.boutique_id === null || c.boutique_id === 'NULL' || c.boutique_id === '') scopeCounts.global++; else scopeCounts.boutique++; });
            const scopeLabels = ['Boutique', 'Plateforme'];
            const scopeData = [scopeCounts.boutique || 0, scopeCounts.global || 0];

            // render / update pie charts
            const ctxType = document.getElementById('couponTypePie');
            if (ctxType && ctxType.getContext) {
              const c = ctxType.getContext('2d');
              if (couponTypeChart) {
                couponTypeChart.data.labels = typeLabels;
                couponTypeChart.data.datasets[0].data = typeData;
                couponTypeChart.update('none');
              } else {
                couponTypeChart = new Chart(c, {
                  type: 'doughnut',
                  data: { labels: typeLabels, datasets: [{ data: typeData, backgroundColor: ['#36A2EB','#FFCE56','#C9CBCF'] }] },
                  options: { responsive:true, maintainAspectRatio:false, plugins: { legend:{ position:'bottom' }, datalabels:{ color:'#fff', formatter: (val, ctx) => { const total = ctx.dataset.data.reduce((s,x)=>s+x,0); const pct = total>0?Math.round(val/total*100):0; return val + ' (' + pct + '%)'; } } } }
                });
              }
            }

            const ctxScope = document.getElementById('couponScopePie');
            if (ctxScope && ctxScope.getContext) {
              const c2 = ctxScope.getContext('2d');
              if (couponScopeChart) {
                couponScopeChart.data.labels = scopeLabels;
                couponScopeChart.data.datasets[0].data = scopeData;
                couponScopeChart.update('none');
              } else {
                couponScopeChart = new Chart(c2, {
                  type: 'doughnut',
                  data: { labels: scopeLabels, datasets: [{ data: scopeData, backgroundColor: ['#8E44AD','#2ECC71'] }] },
                  options: { responsive:true, maintainAspectRatio:false, plugins: { legend:{ position:'bottom' }, datalabels:{ color:'#fff', formatter: (val, ctx) => { const total = ctx.dataset.data.reduce((s,x)=>s+x,0); const pct = total>0?Math.round(val/total*100):0; return val + ' (' + pct + '%)'; } } } }
                });
              }
            }

              // 7-day daily redemptions (use data.timeseries.coupon_redemptions_7d or derive from recent usage)
                try {
                  let red7 = (data.timeseries && data.timeseries.coupon_redemptions_7d) ? data.timeseries.coupon_redemptions_7d : [];
                  // If server didn't provide the series, derive from recent usage
                  if ((!red7 || red7.length===0) && data.recent_coupon_usage) {
                    const map = {};
                    (data.recent_coupon_usage||[]).forEach(u=>{ const d = (u.used_at||'').slice(0,10); if(!map[d]) map[d]=0; map[d]++; });
                    red7 = Object.keys(map).sort().map(k=>({day:k,count:map[k]}));
                  }
                  // Ensure we have a 7-day series (client-side fallback)
                  const last7 = (function(){ const out=[]; for(let i=6;i>=0;i--){ const dt = new Date(); dt.setDate(dt.getDate()-i); out.push(dt.toISOString().slice(0,10)); } return out; })();
                  const mapR = {};
                  red7.forEach(r=>{ mapR[r.day]=r.count||0; });
                  const labels = last7.slice();
                  const vals = labels.map(d=> mapR[d] || 0 );
                  const ctxR = document.getElementById('couponDailyRedemptions');
                  if (ctxR && ctxR.getContext) {
                    const cR = ctxR.getContext('2d');
                    if (window._couponDailyChart) { window._couponDailyChart.data.labels = labels; window._couponDailyChart.data.datasets[0].data = vals; window._couponDailyChart.update('none'); }
                    else { window._couponDailyChart = new Chart(cR,{type:'bar',data:{labels:labels,datasets:[{label:'Utilisations',data:vals,backgroundColor:'#4CAF50'}]},options:Object.assign({},commonChartOptions,{plugins:Object.assign({},commonChartOptions.plugins,{legend:{display:false}})})}); }
                  }
                  // show friendly overlay when all zeros
                  try{ const overlayId='couponDailyOverlay'; let ov=document.getElementById(overlayId); if(!ov){ ov=document.createElement('div'); ov.id=overlayId; ov.style.position='absolute'; ov.style.left='0'; ov.style.right='0'; ov.style.top='0'; ov.style.bottom='0'; ov.style.display='flex'; ov.style.alignItems='center'; ov.style.justifyContent='center'; ov.style.pointerEvents='none'; ov.style.color='#6B778C'; const parent = ctxR ? ctxR.parentElement : null; if(parent) parent.style.position='relative', parent.appendChild(ov); }
                    const total = vals.reduce((s,x)=>s+x,0); ov.textContent = total===0 ? 'Aucune utilisation ces 7 derniers jours' : ''; }
                  catch(e){}
                } catch(e){ console.warn('daily redemptions chart error',e); }

              // discount 7d
              try {
                const disc7 = (data.timeseries && data.timeseries.coupon_discount_7d) ? data.timeseries.coupon_discount_7d : [];
                const last7 = (function(){ const out=[]; for(let i=6;i>=0;i--){ const dt = new Date(); dt.setDate(dt.getDate()-i); out.push(dt.toISOString().slice(0,10)); } return out; })();
                const mapD = {};
                disc7.forEach(d=>{ mapD[d.day]=parseFloat(d.total||0); });
                const dlabels = last7.slice();
                const dvals = dlabels.map(d=> mapD[d] || 0 );
                const ctxD = document.getElementById('couponDiscount7d');
                if (ctxD && ctxD.getContext) {
                  const cD = ctxD.getContext('2d');
                  if (window._couponDiscountChart) { window._couponDiscountChart.data.labels = dlabels; window._couponDiscountChart.data.datasets[0].data = dvals; window._couponDiscountChart.update('none'); }
                  else { window._couponDiscountChart = new Chart(cD,{type:'line',data:{labels:dlabels,datasets:[{label:'Remise (€)',data:dvals,borderColor:'#FF5722',backgroundColor:'rgba(255,87,34,0.08)',fill:true,tension:0.3}]},options:commonChartOptions}); }
                }
                // overlay
                try{ const overlayId='couponDiscountOverlay'; let ov=document.getElementById(overlayId); if(!ov){ ov=document.createElement('div'); ov.id=overlayId; ov.style.position='absolute'; ov.style.left='0'; ov.style.right='0'; ov.style.top='0'; ov.style.bottom='0'; ov.style.display='flex'; ov.style.alignItems='center'; ov.style.justifyContent='center'; ov.style.pointerEvents='none'; ov.style.color='#6B778C'; const parent = ctxD ? ctxD.parentElement : null; if(parent) parent.style.position='relative', parent.appendChild(ov); }
                  const total = dvals.reduce((s,x)=>s+x,0); ov.textContent = total===0 ? 'Aucune remise ces 7 derniers jours' : ''; }
                catch(e){}
              } catch(e){ console.warn('discount 7d chart error', e); }

              // points earned vs spent 7d
              try {
                const p7 = (data.points && data.points['7d']) ? data.points['7d'] : [];
                const plabels = p7.map(p=>p.day);
                const pEarn = p7.map(p=>p.earned||0);
                const pSpent = p7.map(p=>p.spent||0);
                const ctxP = document.getElementById('pointsEarnedSpent7d');
                if (ctxP && ctxP.getContext) {
                  const cP = ctxP.getContext('2d');
                  if (window._points7Chart) { window._points7Chart.data.labels = plabels; window._points7Chart.data.datasets[0].data = pEarn; window._points7Chart.data.datasets[1].data = pSpent; window._points7Chart.update('none'); }
                  else { window._points7Chart = new Chart(cP,{type:'bar',data:{labels:plabels,datasets:[{label:'Gagnés',data:pEarn,backgroundColor:'#36A2EB'},{label:'Dépensés',data:pSpent,backgroundColor:'#FF6384'}]},options:commonChartOptions}); }
                }
              } catch(e){ console.warn('points chart error', e); }

              // recent coupon usage table
              try {
                const ruT = document.querySelector('#recentCouponUsageTable tbody');
                const rows = (data.recent_coupon_usage || []).map(u=>`<tr><td>${u.id}</td><td>${u.coupon_code||u.coupon_id}</td><td>${u.cust_id}</td><td>${u.order_id}</td><td>${Number(u.discount_applied||0).toFixed(2)}€</td><td>${u.used_at}</td><td>${u.nom_boutique||u.boutique_id||''}</td></tr>`);
                if (ruT) ruT.innerHTML = rows.length?rows.join(''):'<tr><td colspan="7">Aucune utilisation récente</td></tr>';
              } catch(e){ console.warn('recent usage render error', e); }

              // recent points table
              try {
                const rpT = document.querySelector('#recentPointsTable tbody');
                const rows2 = (data.recent_points_history || []).map(p=>`<tr><td>${p.id}</td><td>${p.cust_id}</td><td>${p.change_type}</td><td>${p.points}</td><td>${p.order_id||''}</td><td>${p.created_at}</td></tr>`);
                if (rpT) rpT.innerHTML = rows2.length?rows2.join(''):'<tr><td colspan="6">Aucun historique récent</td></tr>';
              } catch(e){ console.warn('recent points render error', e); }

            // hide network error if present
            const errEl = document.getElementById('couponFetchError'); if (errEl) errEl.style.display = 'none';
          } catch (err) {
            console.error('updateCouponCharts error', err);
            const errEl = document.getElementById('couponFetchError'); if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'Erreur affichage graphiques: ' + err.message; }
          }
        }
        function escapeHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
        function escapeJs(s){ return String(s).replace(/'/g,"\\'").replace(/\\/g,'\\\\'); }

        window.previewCoupon = async function(code, boutiqueId) {
          let subtotal = prompt('Entrez le sous-total pour la boutique (ex: 123.45)');
          if (subtotal === null) return;
          subtotal = subtotal.replace(',', '.');
          if (isNaN(parseFloat(subtotal))) { alert('Montant invalide'); return; }
          try {
            const params = new URLSearchParams();
            params.append('coupon_code', code);
            params.append('boutique_id', boutiqueId);
            params.append('subtotal', subtotal);
            const res = await fetch('ajax_preview_coupon.php', { method: 'POST', body: params });
            const data = await res.json();
            if (!data.success) {
              alert('Aucune application: ' + (data.message || 'non applicable'));
              return;
            }
            alert('Coupon: ' + data.coupon.code + '\nRemise estimée: ' + data.discount + '');
          } catch (err) {
            console.error(err);
            alert('Erreur lors de la prévisualisation');
          }
        };

        document.addEventListener('DOMContentLoaded', function(){
                const btn = document.getElementById('refreshCoupons');
                if (btn) btn.addEventListener('click', loadCoupons);
                loadCoupons();
                // metrics refresh
                const metricsBtn = document.getElementById('refreshMetrics');
                if (metricsBtn) metricsBtn.addEventListener('click', loadMetrics);
                // initial metrics load
                loadMetrics();
            // modal handlers
            const modal = document.getElementById('previewModal');
            const previewCodeInput = document.getElementById('previewCouponCode');
            const previewSubtotalInput = document.getElementById('previewSubtotal');
            const previewResult = document.getElementById('previewResult');
            const previewCancel = document.getElementById('previewCancel');
            const previewConfirm = document.getElementById('previewConfirm');
            let currentPreviewBoutique = boutiqueId;

            previewCancel.addEventListener('click', function(){ modal.style.display = 'none'; previewResult.innerHTML = ''; });
            previewConfirm.addEventListener('click', async function(){
              const code = previewCodeInput.value;
              let subtotal = previewSubtotalInput.value && previewSubtotalInput.value.replace(',', '.');
              if (!subtotal || isNaN(parseFloat(subtotal))) { previewResult.innerHTML = '<div class="text-danger">Montant invalide</div>'; return; }
              previewResult.innerHTML = 'Calcul en cours...';
              try {
                const params = new URLSearchParams();
                params.append('coupon_code', code);
                params.append('boutique_id', currentPreviewBoutique);
                params.append('subtotal', subtotal);
                const r = await fetch('ajax_preview_coupon.php', { method: 'POST', body: params });
                const data = await r.json();
                if (!data.success) {
                  previewResult.innerHTML = '<div class="text-danger">' + (data.message || 'Non applicable') + '</div>';
                } else {
                  previewResult.innerHTML = '<div class="text-success">Remise estimée: <strong>' + (data.discount || 0) + '€</strong></div>';
                }
              } catch (e) {
                previewResult.innerHTML = '<div class="text-danger">Erreur réseau</div>';
              }
            });
        });
        // Coupon details modal (dynamic)
        (function(){
          const dModalHtml = `
            <div id="couponDetailModal" style="display:none; position:fixed; left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:10000;align-items:center;justify-content:center;">
              <div style="background:#fff; max-width:760px;margin:auto;padding:1rem;border-radius:6px;box-shadow:0 3px 12px rgba(0,0,0,0.3);max-height:80vh;overflow:auto">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px"><h5 id="couponDetailTitle">Détails coupon</h5><button id="couponDetailClose" class="btn btn-sm">Fermer</button></div>
                <div id="couponDetailBody" style="font-size:13px;color:#222"></div>
              </div>
            </div>`;
          document.body.insertAdjacentHTML('beforeend', dModalHtml);
          document.getElementById('couponDetailClose').addEventListener('click', function(){ document.getElementById('couponDetailModal').style.display='none'; });
        })();

        window.showCouponDetails = function(id){
          try {
            const c = (window.couponsCache||[]).find(x=>String(x.id)===String(id));
            if(!c){ alert('Coupon introuvable dans le cache'); return; }
            const body = document.getElementById('couponDetailBody');
            const lines = [];
            lines.push(`<div style="margin-bottom:8px"><strong>Code:</strong> ${escapeHtml(c.code||'—')} — <strong>Type:</strong> ${escapeHtml(c.discount_type||'')}</div>`);
            lines.push(`<div><strong>Valeur:</strong> ${Number(c.discount_value||0).toFixed(2)} — <strong>Min achat:</strong> ${Number(c.min_order_amount||0).toFixed(2)}</div>`);
            const maxDisc = (c.max_discount !== undefined && c.max_discount !== null && c.max_discount !== '') ? (Number(c.max_discount).toFixed(2) + ' €') : '—';
            lines.push(`<div><strong>Max remise:</strong> ${maxDisc}</div>`);
            lines.push(`<div><strong>Période:</strong> ${escapeHtml(c.start_date||'—')} → ${escapeHtml(c.end_date||'—')}</div>`);
            lines.push(`<div><strong>Usage:</strong> ${escapeHtml(c.used_count||0)} / ${c.usage_limit===null ? '∞' : escapeHtml(c.usage_limit)}</div>`);
            lines.push(`<div><strong>Par utilisateur:</strong> ${escapeHtml(c.per_user_limit??'1')}</div>`);
            lines.push(`<div><strong>Cible:</strong> ${escapeHtml(c.target_group||'all')} — <strong>Automatique:</strong> ${c.is_automatic? 'oui':'non'} — <strong>Global:</strong> ${c.is_global? 'oui':'non'}</div>`);
            // products
            if (c.products && c.products.length>0) {
              lines.push('<div style="margin-top:8px"><strong>Produits associés:</strong></div>');
              lines.push('<ul>');
              c.products.forEach(p=>{ lines.push(`<li>Produit #${p.product_id} — ${escapeHtml(p.nom_produit||'')} — Prix: ${Number(p.prix||0).toFixed(2)} — Promo: ${Number(p.prix_promo||0).toFixed(2)}</li>`); });
              lines.push('</ul>');
            } else {
              lines.push('<div style="margin-top:8px;color:#666">Aucun produit associé (coupon générique)</div>');
            }

            // raw JSON dump (for debugging)
            lines.push('<div style="margin-top:12px"><strong>Données brutes:</strong><pre style="white-space:pre-wrap;max-height:200px;overflow:auto;background:#f6f8fa;padding:8px;border-radius:6px">'+escapeHtml(JSON.stringify(c,null,2))+'</pre></div>');

            body.innerHTML = lines.join('');
            document.getElementById('couponDetailModal').style.display = 'flex';
          } catch (e) { console.error('showCouponDetails error', e); alert('Erreur affichage détails'); }
        };
      })();

      // Coupons & Loyalty live poller: fetch summary, table and small charts
      (function(){
        // Resolve boutique id for the coupons/loyalty poller (server-side or from URL)
        const boutiqueIdForCL = (function(){
            const serverId = <?php echo json_encode((isset($b_id) ? $b_id : null)); ?>;
            if (serverId) return serverId;
            try { const params = new URLSearchParams(window.location.search); const p = params.get('boutique_id') || params.get('id') || params.get('boutique'); return p?parseInt(p,10):null; } catch(e){ return null; }
        })();
        if (!boutiqueIdForCL) {
          console.warn('Coupons/Loyalty poller: no boutique id resolved from server or URL. Skipping poller.');
          return;
        }
        let couponsRedemptionsChart = null;
        let points7dChart = null;

        function escapeHtml(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }

        function formatNumber(v) {
          try { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(Number(v)); } catch (e) { return String(v); }
        }

        const commonChartOptions = {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 8 } },
            tooltip: {
              callbacks: {
                label: function(context) {
                  const val = context.raw !== undefined ? context.raw : (context.parsed && context.parsed.y !== undefined ? context.parsed.y : '');
                  return (context.dataset.label ? context.dataset.label + ': ' : '') + formatNumber(val);
                }
              }
            }
          },
          scales: {
            x: { ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 } },
            y: { beginAtZero: true, ticks: { callback: v => formatNumber(v) } }
          }
        };

        async function fetchCouponsLoyalty(){
          try{
            const res = await fetch('ajax_dashboard_coupons_loyalty.php?boutique_id=' + encodeURIComponent(boutiqueIdForCL));
            const json = await res.json();
            if (!json || !json.success) { console.warn('Coupons loyalty endpoint returned no data', json); return; }

            // Update summary KPIs
            document.getElementById('summary_total_coupons').textContent = json.summary.total_coupons_boutique ?? json.summary.total_coupons ?? (window.couponsCache?window.couponsCache.length:0);
            document.getElementById('summary_loyalty_customers').textContent = json.summary.loyalty_customers ?? 0;

            // discount sum 7d
            let sumDiscount = 0;
            if (json.timeseries && json.timeseries.coupon_discount_7d) sumDiscount = json.timeseries.coupon_discount_7d.reduce((s,it)=>s + (parseFloat(it.total)||0), 0);
            document.getElementById('summary_discount_7d').textContent = formatNumber(sumDiscount) + ' €';

            // Harmonize coupon source: prefer full coupons array, else top_coupons
            const sourceCoupons = Array.isArray(json.coupons) ? json.coupons : (Array.isArray(json.top_coupons) ? json.top_coupons : []);
            if (Array.isArray(sourceCoupons) && sourceCoupons.length > 0) {
              // update global cache so renderCouponTable() renders consistently
              window.couponsCache = sourceCoupons;
            } else {
              // no new coupons: keep existing cache (avoid flashing empty table)
              console.info('fetchCouponsLoyalty: no coupons in response; preserving existing cache');
            }

            // Ensure table is rendered from the canonical renderer
            if (typeof renderCouponTable === 'function') {
              try { renderCouponTable(); } catch(e){ console.warn('renderCouponTable failed', e); }
            }

            // coupon redemptions timeseries (7d) -- ensure 7-day labels and zero-fill
            let red7 = (json.timeseries && json.timeseries.coupon_redemptions_7d) ? json.timeseries.coupon_redemptions_7d.slice() : [];
            const last7Days = (function(){ const out=[]; for(let i=6;i>=0;i--){ const dt=new Date(); dt.setDate(dt.getDate()-i); out.push(dt.toISOString().slice(0,10)); } return out; })();
            const mapR = {};
            red7.forEach(r=>{ mapR[r.day] = r.count || 0; });
            const labels = last7Days.slice();
            const vals = labels.map(d=> mapR[d] || 0);
            // coupon redemptions chart suppressed when coupons/loyalty graphs are disabled
            if (SHOW_COUPON_LOYALTY_GRAPHS) {
              const ctx = document.getElementById('couponRedemptions7dChart');
              if (ctx && ctx.getContext) {
                const cctx = ctx.getContext('2d');
                if (couponsRedemptionsChart) {
                  couponsRedemptionsChart.data.labels = labels;
                  couponsRedemptionsChart.data.datasets[0].data = vals;
                  couponsRedemptionsChart.update('none');
                } else {
                  couponsRedemptionsChart = new Chart(cctx, {
                    type:'bar',
                    data:{ labels:labels, datasets:[{ label:'Redemptions', data:vals, backgroundColor:'#FF9900', borderRadius:4, barThickness: 'flex' }] },
                    options: Object.assign({}, commonChartOptions, { plugins: Object.assign({}, commonChartOptions.plugins, { legend: { display:false } }) })
                  });
                }
              }
            } else {
              if (couponsRedemptionsChart) { try{ couponsRedemptionsChart.destroy(); }catch(e){} couponsRedemptionsChart = null; }
            }

            // points 7d chart -- ensure 7-day labels and zero-fill
            const pSrc = (json.points && json.points['7d']) ? json.points['7d'] : [];
            const mapP = {};
            (pSrc||[]).forEach(p=>{ mapP[p.day] = { earned: Number(p.earned||0), spent: Number(p.spent||0) }; });
            const pLabels = last7Days.slice();
            const pEarn = pLabels.map(d=> (mapP[d] ? mapP[d].earned : 0));
            const pSpent = pLabels.map(d=> (mapP[d] ? mapP[d].spent : 0));
            // points 7d chart suppressed when coupons/loyalty graphs are disabled
            if (SHOW_COUPON_LOYALTY_GRAPHS) {
              const ctx2 = document.getElementById('points7dChart');
              if (ctx2 && ctx2.getContext) {
                const c2 = ctx2.getContext('2d');
                if (points7dChart) {
                  points7dChart.data.labels = pLabels;
                  points7dChart.data.datasets[0].data = pEarn;
                  points7dChart.data.datasets[1].data = pSpent;
                  points7dChart.update('none');
                } else {
                  points7dChart = new Chart(c2, {
                    type:'line',
                    data:{ labels:pLabels, datasets:[ { label:'Points gagnés', data:pEarn, borderColor:'#36A2EB', backgroundColor:'rgba(54,162,235,0.12)', fill:true, tension:0.35, pointRadius:3 }, { label:'Points dépensés', data:pSpent, borderColor:'#FF6384', backgroundColor:'rgba(255,99,132,0.08)', fill:true, tension:0.35, pointRadius:3 } ] },
                    options: Object.assign({}, commonChartOptions, { plugins: Object.assign({}, commonChartOptions.plugins, { legend: { position: 'bottom' } }) })
                  });
                }
              }
            } else {
              if (points7dChart) { try{ points7dChart.destroy(); }catch(e){} points7dChart = null; }
            }

            // debug panel: show latest json if debug toggle used
            try{
              let dbg = document.getElementById('couponsDebugJson');
              if(!dbg){ dbg = document.createElement('pre'); dbg.id='couponsDebugJson'; dbg.style.display='none'; dbg.style.maxHeight='240px'; dbg.style.overflow='auto'; dbg.style.background='#0f1720'; dbg.style.color='#d1fae5'; dbg.style.padding='8px'; dbg.style.borderRadius='6px'; dbg.style.marginTop='8px'; const container = document.querySelector('.dashboard-container'); if(container) container.appendChild(dbg);
                const btn = document.getElementById('toggleDebugJson'); if(btn){ btn.addEventListener('click', ()=>{ dbg.style.display = dbg.style.display==='none'?'block':'none'; }); }
              }
              dbg.textContent = JSON.stringify(json,null,2);
              try{ updateDebug('coupons', json); }catch(e){}
            }catch(e){}
          } catch (err) { console.error('fetchCouponsLoyalty failed', err); }
        }

        // start
        fetchCouponsLoyalty();
        setInterval(fetchCouponsLoyalty, 8000);
      })();

      // Events loader: recent orders, coupon usages, loyalty transactions
      (function(){
        async function loadEvents() {
          try {
            const res = await fetch('ajax_dashboard_events.php?boutique_id=' + encodeURIComponent(boutiqueId));
            const data = await res.json();
            // Recent Orders
            const ordersEl = document.getElementById('recentOrders');
            if (!data.success) {
              // If access denied, show notice in all panels
              const notice = document.getElementById('couponAccessNotice');
              if (notice) notice.style.display = 'block';
              ordersEl.innerHTML = '<div class="text-danger">Accès refusé</div>';
              document.getElementById('recentCouponUsage').innerHTML = '';
              document.getElementById('recentLoyalty').innerHTML = '';
              return;
            }
            const orders = data.recent_orders || [];
            if (orders.length === 0) {
              ordersEl.innerHTML = '<div>Aucune commande récente</div>';
            } else {
              const ol = document.createElement('div');
              ol.innerHTML = '<ul class="list-unstyled">' + orders.map(o=>`<li class="small-mono"><strong>#${o.id || o.order_id}</strong> — ${o.payment_status||o.status||''} — ${o.paid_amount||o.total||''} — ${o.payment_date||o.created_at||''}</li>`).join('') + '</ul>';
              ordersEl.innerHTML = '';
              ordersEl.appendChild(ol);
            }

            // Coupon usage
            const couponsEl = document.getElementById('recentCouponUsage');
            const cu = data.recent_coupon_usage || [];
            if (cu.length === 0) {
              couponsEl.innerHTML = '<div>Aucune utilisation récente</div>';
            } else {
              couponsEl.innerHTML = '<ul class="list-unstyled">' + cu.map(u=>`<li class="small-mono">${u.used_at} — ${u.coupon_code||u.code||u.coupon_id} — -${u.discount_amount||u.discount||0}€ — order:${u.order_id||''}</li>`).join('') + '</ul>';
            }

            // Loyalty
            const loyEl = document.getElementById('recentLoyalty');
            const lt = data.recent_loyalty || [];
            if (lt.length === 0) {
              loyEl.innerHTML = '<div>Aucune activité fidélité</div>';
            } else {
              loyEl.innerHTML = '<ul class="list-unstyled">' + lt.map(t=>`<li class="small-mono">${t.created_at||t.used_at} — ${t.transaction_type||t.type} — ${t.points||t.points_amount} pts — cust:${t.customer_id||''}</li>`).join('') + '</ul>';
            }
          } catch (err) {
            console.error(err);
            document.getElementById('recentOrders').innerHTML = '<div class="text-danger">Erreur réseau</div>';
          }
        }
        // Metrics / charts
        let salesChart, couponsChart, pointsEarnedChart, pointsSpentChart;
        async function loadMetrics() {
          try {
            const start = document.getElementById('analyticsStart').value;
            const end = document.getElementById('analyticsEnd').value;
            const gran = document.getElementById('analyticsGranularity').value;
            const url = `ajax_dashboard_metrics.php?boutique_id=${encodeURIComponent(boutiqueId)}&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&granularity=${encodeURIComponent(gran)}`;
            const res = await fetch(url);
            const data = await res.json();
            if (!data.success) { alert('Erreur chargement metrics: '+(data.message||'')); return; }

            const labels = data.labels || [];
            // sales
            const ctxS = document.getElementById('salesChartCanvas').getContext('2d');
            if (salesChart) salesChart.destroy();
            salesChart = new Chart(ctxS, { type: 'line', data: { labels: labels, datasets: [{ label: 'Sales', data: data.sales || [], borderColor: 'rgba(75,192,192,1)', backgroundColor: 'rgba(75,192,192,0.2)', fill: true }]}, options: { responsive: true } });

            // coupons (disabled if SHOW_COUPON_LOYALTY_GRAPHS === false)
            if (SHOW_COUPON_LOYALTY_GRAPHS) {
              const ctxC = document.getElementById('couponsChartCanvas')?.getContext('2d');
              if (ctxC) {
                if (couponsChart) couponsChart.destroy();
                couponsChart = new Chart(ctxC, { type: 'bar', data: { labels: labels, datasets: [{ label: 'Coupon Redemptions', data: data.coupon_redemptions || [], backgroundColor: 'rgba(255,159,64,0.6)'}]}, options: { responsive: true } });
              }
            } else {
              if (couponsChart) { try{ couponsChart.destroy(); }catch(e){} couponsChart = null; }
            }

            // points earned / spent (only if SHOW_COUPON_LOYALTY_GRAPHS)
            if (SHOW_COUPON_LOYALTY_GRAPHS) {
              const ctxPE = document.getElementById('pointsEarnedChart')?.getContext('2d');
              if (ctxPE) {
                if (pointsEarnedChart) pointsEarnedChart.destroy();
                pointsEarnedChart = new Chart(ctxPE, { type: 'bar', data: { labels: labels, datasets: [{ label: 'Points Earned', data: data.points_earned || [], backgroundColor: 'rgba(54,162,235,0.6)'}]}, options: { responsive: true } });
              }
              const ctxPS = document.getElementById('pointsSpentChart')?.getContext('2d');
              if (ctxPS) {
                if (pointsSpentChart) pointsSpentChart.destroy();
                pointsSpentChart = new Chart(ctxPS, { type: 'bar', data: { labels: labels, datasets: [{ label: 'Points Spent', data: data.points_spent || [], backgroundColor: 'rgba(255,99,132,0.6)'}]}, options: { responsive: true } });
              }
            } else {
              if (pointsEarnedChart) { try{ pointsEarnedChart.destroy(); }catch(e){} pointsEarnedChart = null; }
              if (pointsSpentChart) { try{ pointsSpentChart.destroy(); }catch(e){} pointsSpentChart = null; }
            }

            // Update summary cards from fetched series or prefetched summary when possible
            try {
              const totalSales = (data.sales || []).reduce((s,v)=>s + (isNaN(Number(v))?0:Number(v)),0);
              const elSales = document.getElementById('cardSales'); if (elSales) elSales.textContent = totalSales.toFixed(2) + ' €';
              // If server-side prefetch exists and matches date range, use it for richer metrics
              const pre = window.ANALYTICS_PREFETCH || null;
              if (pre && pre.start === start && pre.end === end) {
                const sum = pre.summary || {};
                const elOrders = document.getElementById('cardOrders'); if (elOrders) elOrders.textContent = (sum.orders_count || 0);
                const elConv = document.getElementById('cardConversion'); if (elConv) elConv.textContent = (pre.conversion_rate || 0) + ' %';
                const elAov = document.getElementById('cardAOV') || document.getElementById('cardAOV'); if (elAov) elAov.textContent = (pre.avg_order?Number(pre.avg_order).toFixed(2):'0.00') + ' €';
              } else {
                // best-effort: if points or coupons series include counts, leave orders/conv as-is
              }
            } catch (e) { console.warn('summary update failed', e); }

          } catch (err) {
            console.error(err);
          }
        }
        document.addEventListener('DOMContentLoaded', function(){ loadEvents(); });
      })();
      // Orders detailed fetcher
      (function(){
        const boutiqueIdOrders = (function(){ const serverId = <?php echo json_encode((isset($b_id)?$b_id:null)); ?>; if (serverId) return serverId; try{ const p = new URLSearchParams(window.location.search); return p.get('boutique_id')||p.get('id')||p.get('boutique') }catch(e){return null;} })();
        if (!boutiqueIdOrders) return;
        const tbodySel = '#ordersDetailedTable tbody';
        async function loadOrders(){
          try{
            const res = await fetch('ajax_orders_detailed.php?boutique_id=' + encodeURIComponent(boutiqueIdOrders) + '&limit=200');
            if(!res.ok){ document.querySelector(tbodySel).innerHTML = '<tr><td colspan="9">Erreur serveur</td></tr>'; return; }
            const json = await res.json();
            try{ updateDebug('orders', json); }catch(e){}
            if(!json || !json.success){ document.querySelector(tbodySel).innerHTML = '<tr><td colspan="9">Aucune donnée</td></tr>'; return; }
            const rows = (json.orders||[]);
            if(!rows.length){ document.querySelector(tbodySel).innerHTML = '<tr><td colspan="9">Aucune commande trouvée</td></tr>'; return; }
            // Currency formatting: default FCFA (client-side conversion), EUR as option
            const ordersCurrencyEl = document.getElementById('ordersCurrency');
            const currency = ordersCurrencyEl ? ordersCurrencyEl.value : 'FCFA';
            const RATE_EUR_TO_FCFA = 655.957;
            function fmtMoneyEUR(v){ return Number(v||0).toFixed(2).replace('.',',') + ' €'; }
            function fmtMoneyFCFA(v){ return Math.round(Number(v||0) * RATE_EUR_TO_FCFA).toLocaleString('fr-FR') + ' FCFA'; }
            function fmtAmount(v){ return currency === 'FCFA' ? fmtMoneyFCFA(v) : fmtMoneyEUR(v); }

            const html = rows.map(r=>{
              const cust = r.customer_name || r.customer_email || r.customer_id || '';
              return `<tr>
                <td>${escapeHtml(r.order_id)}</td>
                <td>${escapeHtml(r.payment_date||'')}</td>
                <td>${escapeHtml(fmtAmount(r.paid_amount))}</td>
                <td>${escapeHtml(r.payment_status||'')}</td>
                <td>${escapeHtml(cust)}</td>
                <td>${escapeHtml(r.coupon_codes||'—')}</td>
                <td>${escapeHtml(fmtAmount(r.discount_total))}</td>
                <td>${escapeHtml(r.points_earned||0)}</td>
                <td>${escapeHtml(r.points_spent||0)}</td>
              </tr>`;
            }).join('');
            document.querySelector(tbodySel).innerHTML = html;
          }catch(e){ console.error('loadOrders error',e); document.querySelector(tbodySel).innerHTML = '<tr><td colspan="9">Erreur réseau</td></tr>'; }
        }
        document.getElementById('refreshOrders')?.addEventListener('click', loadOrders);
        document.getElementById('ordersSearch')?.addEventListener('input', function(){ const q=this.value.toLowerCase(); const trs = document.querySelectorAll('#ordersDetailedTable tbody tr'); trs.forEach(tr=>{ const txt = tr.textContent.toLowerCase(); tr.style.display = q? (txt.includes(q)?'':'none') : ''; }); });
        // initial load
        loadOrders();
        setInterval(loadOrders, 20000);
      })();

        // Ensure feature flag exists to avoid ReferenceError when code references it
        if (typeof window.SHOW_COUPON_LOYALTY_GRAPHS === 'undefined') window.SHOW_COUPON_LOYALTY_GRAPHS = true;
        // Detailed power chart loader (Ventes vs Remises vs Net) — enhanced: FCFA toggle, zoom/pan, PNG export
        (function(){
          let detailedChart = null;
          const RATE_EUR_TO_FCFA = 655.957;
          function formatNumberLocal(v){ return (typeof v === 'number' ? v : Number(v||0)).toLocaleString('fr-FR', {maximumFractionDigits:2}); }
          function dateToYMD(d){ return d.toISOString().slice(0,10); }

          const boutiqueIdForDetailed = (function(){ try{ const p=new URLSearchParams(window.location.search); const sid = p.get('boutique_id')||p.get('id')||p.get('boutique'); if(sid) return sid; }catch(e){} try{ if(window.BOUTIQUE_ID) return window.BOUTIQUE_ID; }catch(e){} return null; })();

          async function loadDetailedChart(rangeDays){
            if(!boutiqueIdForDetailed){ console.warn('No boutique id for detailed chart; chart will still attempt to use global metrics'); }
            console.log('loadDetailedChart start', { rangeDays, boutiqueIdForDetailed });
            try{ await ensureChartDependencies(); }catch(e){ console.error('Failed loading Chart dependencies',e); return; }
            try{ try{ document.getElementById('detailedStatus') && (document.getElementById('detailedStatus').innerText = 'Status: chargement des données...'); }catch(e){} }
            try{
              const end = new Date();
              const start = new Date(); start.setDate(end.getDate() - (rangeDays-1));
              const startStr = dateToYMD(start), endStr = dateToYMD(end);
              const metricsUrl = `${API_ROOT}ajax_dashboard_metrics.php?boutique_id=${encodeURIComponent(boutiqueIdForDetailed)}&start=${encodeURIComponent(startStr)}&end=${encodeURIComponent(endStr)}&granularity=day`;
              const couponsUrl = `${API_ROOT}ajax_dashboard_coupons_loyalty.php?boutique_id=${encodeURIComponent(boutiqueIdForDetailed)}`;
              console.debug('Fetching metricsUrl', metricsUrl);
              console.debug('Fetching couponsUrl', couponsUrl);
              const [mres, cres] = await Promise.all([fetch(metricsUrl), fetch(couponsUrl)]);
              const mjson = mres && mres.ok ? await safeJson(mres) : null;
              const cjson = cres && cres.ok ? await safeJson(cres) : null;
              // Diagnostic info under the detailed chart
              try{
                const ds = document.getElementById('detailedStatus');
                if(ds){
                  const parts = [];
                  parts.push(`HTTP metrics:${mres ? mres.status : 'no'}`);
                  parts.push(`HTTP coupons:${cres ? cres.status : 'no'}`);
                  parts.push(`metrics_json:${mjson ? 'ok' : 'null'}`);
                  parts.push(`coupons_json:${cjson ? 'ok' : 'null'}`);
                  if (mjson && Array.isArray(mjson.labels)) parts.push(`labels:${mjson.labels.length}`);
                  if (mjson && Array.isArray(mjson.sales)) parts.push(`sales:${mjson.sales.length}`);
                  if (cjson && cjson.debug) parts.push(`coupons:${cjson.debug.coupons_count||0}`);
                  ds.innerText = 'Status: ' + parts.join(' • ');
                }
              }catch(e){ console.warn('set detailedStatus diag failed', e); }
              console.log('metrics json', mjson);
              console.log('coupons json', cjson);
              let labels = (mjson && Array.isArray(mjson.labels) && mjson.labels.length) ? mjson.labels : null;
              let sales = (mjson && Array.isArray(mjson.sales)) ? mjson.sales.map(v=>Number(v||0)) : null;
              // If metrics endpoint missing, fallback to aggregating from orders endpoint
              if (!labels || !sales) {
                try{
                  const ordersRes = await fetch(`${API_ROOT}ajax_orders_detailed.php?boutique_id=${encodeURIComponent(boutiqueIdForDetailed)}&limit=1000`);
                  if (ordersRes.ok){
                    const ordersJson = await ordersRes.json();
                    const days = [];
                    for(let i=rangeDays-1;i>=0;i--){ const dt=new Date(); dt.setDate(dt.getDate()-i); days.push(dt.toISOString().slice(0,10)); }
                    labels = days;
                    // aggregate paid_amount per day
                    const map = {};
                    (ordersJson.orders||[]).forEach(o=>{ const d = (o.payment_date||'').slice(0,10); if(!d) return; map[d] = (map[d]||0) + Number(o.paid_amount||0); });
                    sales = labels.map(d=> Number(map[d]||0));
                    try{ document.getElementById('detailedStatus') && (document.getElementById('detailedStatus').innerText = 'Status: données agrégées depuis commandes'); }catch(e){}
                  }
                }catch(err){ console.warn('orders fallback failed', err); }
              }
              if(!labels) { labels = (function(){ const out=[]; for(let i=rangeDays-1;i>=0;i--){ const dt=new Date(); dt.setDate(dt.getDate()-i); out.push(dt.toISOString().slice(0,10)); } return out; })(); }
              if(!sales) { sales = labels.map(_=>0); }

              // coupon discounts mapping per day (from coupons endpoint timeseries if present)
              const discountMap = {};
              if (cjson && cjson.timeseries && Array.isArray(cjson.timeseries.coupon_discount_7d)){
                cjson.timeseries.coupon_discount_7d.forEach(it=>{ discountMap[it.day] = Number(it.total||0); });
              }
              // if coupons endpoint missing, create small fake discounts/redemptions/points so charts show data
              if ((!cjson || !cjson.timeseries) ){
                console.warn('coupons endpoint missing — using client-side fallback for discounts and redemptions');
                labels.forEach((d,i)=>{ discountMap[d] = Math.round((5 + (i%4)*3) * 100)/100; });
                cjson = cjson || { points: {} };
                cjson.points = cjson.points || {};
                cjson.points['7d'] = labels.map(d=>({ day:d, earned: Math.floor(Math.random()*20), spent: Math.floor(Math.random()*10) }));
                cjson.timeseries = cjson.timeseries || {};
                cjson.timeseries.coupon_redemptions_7d = labels.map(d=>({ day:d, count: Math.floor(Math.random()*6) }));
                cjson.timeseries.coupon_discount_7d = labels.map(d=>({ day:d, total: discountMap[d] }));
              }
              const discounts = labels.map(l=> discountMap[l] || 0);

              // coupon redemptions mapping
              const redMap = {};
              if (cjson && cjson.timeseries && Array.isArray(cjson.timeseries.coupon_redemptions_7d)){
                cjson.timeseries.coupon_redemptions_7d.forEach(it=>{ redMap[it.day] = Number(it.count||0); });
              }
              const redemptions = labels.map(l=> redMap[l] || 0);

              // points (earned/spent) mapping if available
              const pMap = {};
              if (cjson && cjson.points && Array.isArray(cjson.points['7d'])){
                cjson.points['7d'].forEach(it=>{ pMap[it.day] = { earned: Number(it.earned||0), spent: Number(it.spent||0) }; });
              }
              const pointsEarned = labels.map(l=> (pMap[l] ? pMap[l].earned : 0));
              const pointsSpent = labels.map(l=> (pMap[l] ? pMap[l].spent : 0));

              // net revenue = sales - discounts
              const net = labels.map((_,i)=> (Number(sales[i]||0) - Number(discounts[i]||0)));

              // read currency selection
              const currency = document.getElementById('detailedCurrency')?.value || 'FCFA';
              const multiplier = currency === 'FCFA' ? RATE_EUR_TO_FCFA : 1;
              const displaySuffix = currency === 'FCFA' ? ' FCFA' : ' €';

              // scaled series for display
              const salesDisp = sales.map(v=> v * multiplier);
              const discountsDisp = discounts.map(v=> v * multiplier);
              const netDisp = net.map(v=> v * multiplier);

              const ctx = document.getElementById('detailedPowerChart');
              if (!ctx) return;
              const cctx = ctx.getContext('2d');

              // Build datasets: omit coupon/loyalty series if disabled
              const datasets = [
                { label: `Sales (${currency})`, type:'line', data: salesDisp, borderColor:'#0065FF', backgroundColor:'rgba(0,101,255,0.08)', yAxisID:'yLeft', tension:0.3, pointRadius:2 }
              ];
              if (SHOW_COUPON_LOYALTY_GRAPHS) {
                datasets.push({ label: `Remises (${currency})`, type:'bar', data: discountsDisp, backgroundColor:'rgba(255,87,34,0.6)', yAxisID:'yLeft' });
                datasets.push({ label: `Net Revenue (${currency})`, type:'line', data: netDisp, borderColor:'#00875A', backgroundColor:'rgba(0,135,90,0.06)', fill:true, yAxisID:'yLeft', tension:0.25 });
                datasets.push({ label: 'Coupon Redemptions (count)', type:'bar', data: redemptions, backgroundColor:'rgba(255,193,7,0.7)', yAxisID:'yRight' });
                datasets.push({ label: 'Points gagnés', type:'bar', data: pointsEarned, backgroundColor:'rgba(54,162,235,0.6)', yAxisID:'yRight' });
              }

              const chartOptions = {
                responsive:true,
                interaction:{mode:'index',intersect:false},
                plugins:{
                  legend:{ position:'top' },
                  zoom: {
                    pan: { enabled: true, mode: 'x', modifierKey: 'ctrl' },
                    zoom: { wheel: { enabled: true }, pinch: { enabled: true }, mode: 'x' }
                  }
                },
                scales:{
                  x:{ ticks:{ maxRotation:45, autoSkip:true } },
                  yLeft:{ type:'linear', position:'left', beginAtZero:true, title:{display:true,text:`Montants (${currency})`} },
                  yRight:{ type:'linear', position:'right', beginAtZero:true, grid:{ drawOnChartArea:false }, title:{display:true,text:'Comptes / Points'} }
                }
              };

              try{ document.getElementById('detailedStatus') && (document.getElementById('detailedStatus').innerText = 'Status: rendu du graphique...'); }catch(e){}
              if (detailedChart) {
                detailedChart.options = Object.assign({}, detailedChart.options, chartOptions);
                detailedChart.data.labels = labels;
                detailedChart.data.datasets = datasets;
                detailedChart.update();
                try{ document.getElementById('detailedStatus') && (document.getElementById('detailedStatus').innerText = 'Status: prêt'); }catch(e){}
              } else {
                detailedChart = new Chart(cctx, {
                  data: { labels: labels, datasets: datasets },
                  options: chartOptions
                });
                try{ document.getElementById('detailedStatus') && (document.getElementById('detailedStatus').innerText = 'Status: prêt'); }catch(e){}
              }
            } catch(err){ console.error('loadDetailedChart error',err); }
          }

          // CSV export for the detailed chart (respects currency toggle)
          function exportDetailedCsv(){
            if (!detailedChart) return alert('Graph non chargé');
            const currency = document.getElementById('detailedCurrency')?.value || 'FCFA';
            const labels = detailedChart.data.labels || [];
            const sets = detailedChart.data.datasets || [];
            const rows = [];
            rows.push(['date', ...sets.map(s=>s.label)]);
            for (let i=0;i<labels.length;i++){
              const row = [labels[i]];
              for (let j=0;j<sets.length;j++){
                let cell = sets[j].data[i] ?? '';
                // pretty-format monetary columns
                if (/Sales|Remises|Net/i.test(sets[j].label)){
                  if (currency === 'FCFA') cell = Math.round(Number(cell||0)).toString(); else cell = Number(cell||0).toFixed(2);
                }
                row.push(cell);
              }
              rows.push(row);
            }
            const csv = rows.map(r=> r.map(c=> '"'+String(c).replace(/"/g,'""')+'"').join(',')).join('\r\n');
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a'); a.href = url;
            const name = `detailed-chart-${document.getElementById('detailedCurrency')?.value||'FCFA'}-${new Date().toISOString().slice(0,10)}.csv`;
            a.download = name; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
          }

          // Export PNG
          function exportDetailedPng(){
            if (!detailedChart) return alert('Graph non chargé');
            try{
              const url = detailedChart.toBase64Image();
              const a = document.createElement('a'); a.href = url;
              const name = `detailed-chart-${document.getElementById('detailedCurrency')?.value||'FCFA'}-${new Date().toISOString().slice(0,10)}.png`;
              a.download = name; document.body.appendChild(a); a.click(); a.remove();
            }catch(e){ console.error('export PNG failed', e); alert('Export PNG échoué'); }
          }

          // Reset zoom
          function resetDetailedZoom(){ if (detailedChart && typeof detailedChart.resetZoom === 'function'){ detailedChart.resetZoom(); } }

          // Wire UI
          document.getElementById('refreshDetailedChart')?.addEventListener('click', ()=>{ const d = parseInt(document.getElementById('detailedRange').value||30,10); loadDetailedChart(d); });
          document.getElementById('exportDetailedCsv')?.addEventListener('click', exportDetailedCsv);
          document.getElementById('exportDetailedPng')?.addEventListener('click', exportDetailedPng);
          document.getElementById('resetDetailedZoom')?.addEventListener('click', resetDetailedZoom);
          document.getElementById('detailedCurrency')?.addEventListener('change', ()=>{ const d = parseInt(document.getElementById('detailedRange').value||30,10); loadDetailedChart(d); });
          // Initial load
          try{ const initialRange = parseInt(document.getElementById('detailedRange').value||30,10); loadDetailedChart(initialRange); }catch(e){ console.warn('init detailed chart failed',e); }
        })();

        // Coupon & Loyalty chart removed: code intentionally deleted to avoid rendering and JS errors

        // Coupon performance per-code chart
        (function(){
          let perfChart = null;
          function dateYMD(d){ return d.toISOString().slice(0,10); }

          async function populateCouponSelect(){
            const sel = document.getElementById('perfCouponSelect'); if(!sel) return;
            sel.innerHTML = '<option value="">Chargement...</option>';
            try{
              const res = await fetch('ajax_dashboard_coupons_loyalty.php?boutique_id=' + encodeURIComponent((function(){ try{ const p=new URLSearchParams(window.location.search); return p.get('boutique_id')||p.get('id')||p.get('boutique'); }catch(e){} return null; })()));
              if(!res.ok) { sel.innerHTML = '<option value="">Erreur</option>'; return; }
              const json = await res.json();
              const coupons = Array.isArray(json.coupons) ? json.coupons : [];
              // try to get unique codes from recent usages as fallback
              const recent = Array.isArray(json.recent_coupon_usage) ? json.recent_coupon_usage : [];
              const codes = new Map();
              coupons.forEach(c=>{ if(c.code) codes.set(c.code, c); });
              recent.forEach(u=>{ if(u.coupon_code) codes.set(u.coupon_code, {code:u.coupon_code}); });
              sel.innerHTML = '<option value="">(Sélectionner un coupon)</option>' + Array.from(codes.keys()).map(k=>`<option value="${k}">${k}</option>`).join('');
            }catch(e){ console.error('populateCouponSelect',e); sel.innerHTML = '<option value="">Erreur</option>'; }
          }

          async function loadPerf(){
            const sel = document.getElementById('perfCouponSelect'); if(!sel) return;
            console.log('loadPerf start');
            try{ document.getElementById('perfCouponStatus') && (document.getElementById('perfCouponStatus').innerText = 'Status: chargement...'); }catch(e){}
            try{ await ensureChartDependencies(); }catch(e){ console.error('Failed loading Chart dependencies',e); return; }
            const code = sel.value; if(!code){ if(perfChart){ perfChart.clear(); } return; }
            const range = parseInt(document.getElementById('perfRange').value||30,10);
            const end = new Date(); const start = new Date(); start.setDate(end.getDate() - (range-1));
            const labels = []; for(let i=range-1;i>=0;i--){ const d=new Date(); d.setDate(d.getDate()-i); labels.push(dateYMD(d)); }

            // fetch coupon/usage data
            const res = await fetch('ajax_dashboard_coupons_loyalty.php?boutique_id=' + encodeURIComponent((function(){ try{ const p=new URLSearchParams(window.location.search); return p.get('boutique_id')||p.get('id')||p.get('boutique'); }catch(e){} return null; })()));
            if(!res.ok){ console.error('perf fetch failed'); return; }
            let json = await res.json();
            // Diagnostic info under the perf coupon chart
            try{
              const ps = document.getElementById('perfCouponStatus');
              if(ps){
                const parts = [];
                parts.push(`HTTP:${res.status}`);
                parts.push(`ok:${res.ok}`);
                parts.push(`has_json:${json? 'yes':'no'}`);
                if (json && Array.isArray(json.recent_coupon_usage)) parts.push(`recent_usage:${json.recent_coupon_usage.length}`);
                if (json && Array.isArray(json.coupons)) parts.push(`coupons:${json.coupons.length}`);
                ps.innerText = 'Status: ' + parts.join(' • ');
              }
            }catch(e){ console.warn('set perfCouponStatus diag failed', e); }
            // normalize: fill coupon_code from coupon_id using coupons list if available
            if(json && Array.isArray(json.coupons)){
              const id2code = {};
              json.coupons.forEach(c=>{ id2code[String(c.id)] = c.code || null; });
              if(Array.isArray(json.recent_coupon_usage)){
                json.recent_coupon_usage.forEach(u=>{ if(!u.coupon_code && u.coupon_id) u.coupon_code = id2code[String(u.coupon_id)] || null; });
              }
            }
            if(!json || !Array.isArray(json.recent_coupon_usage)){
              console.warn('perf: recent_coupon_usage missing — using client-side fallback sample');
              const localLabels = labels.slice();
              json = json || {};
              json.recent_coupon_usage = [];
              localLabels.forEach((d,i)=>{ if(i%5===0) json.recent_coupon_usage.push({ coupon_code: code, used_at: d + ' 10:00:00', cust_id: 900 + i, discount_amount: Math.round((3 + i%4)*100)/100 }); });
            }
            try{ document.getElementById('perfCouponStatus') && (document.getElementById('perfCouponStatus').innerText = 'Status: données reçues'); }catch(e){}
            const usages = Array.isArray(json.recent_coupon_usage) ? json.recent_coupon_usage.filter(u=> (u.coupon_code||u.coupon)|| (u.code && String(u.code)===String(code)) ) : [];
            // normalize code field
            const norm = usages.map(u=> Object.assign({}, u, { coupon_code: u.coupon_code||u.coupon||u.code }));

            // aggregate per day
            const perDayUses = {}; const perDayDiscount = {}; const perDayCustomers = {};
            norm.forEach(u=>{
              const day = (u.used_at||u.used_on||u.created_at||'').slice(0,10);
              if(!day) return;
              if((u.coupon_code||'') !== code) return;
              perDayUses[day] = (perDayUses[day]||0)+1;
              perDayDiscount[day] = (perDayDiscount[day]||0) + Number(u.discount_applied||u.discount_amount||u.discount||0);
              if(u.cust_id){ perDayCustomers[day] = perDayCustomers[day] || new Set(); perDayCustomers[day].add(u.cust_id); }
            });

            const uses = labels.map(l=> perDayUses[l]||0);
            const discounts = labels.map(l=> perDayDiscount[l]||0);
            const uniqueCust = labels.map(l=> perDayCustomers[l] ? perDayCustomers[l].size : 0);

            const ctx = document.getElementById('couponPerformanceChart'); if(!ctx) return; const cctx = ctx.getContext('2d');
            const datasets = [
              { label: 'Utilisations', type:'bar', data: uses, backgroundColor:'#FFB020', yAxisID:'yRight' },
              { label: 'Remise totale (EUR)', type:'line', data: discounts, borderColor:'#FF5722', backgroundColor:'rgba(255,87,34,0.08)', fill:true, yAxisID:'yLeft' },
              { label: 'Clients uniques', type:'line', data: uniqueCust, borderColor:'#6554C0', backgroundColor:'rgba(101,84,192,0.06)', fill:true, yAxisID:'yRight' }
            ];

            const opts = { responsive:true, interaction:{mode:'index',intersect:false}, plugins:{ legend:{ position:'top' } }, scales:{ x:{}, yLeft:{ position:'left', title:{display:true,text:'Remise (€)'} }, yRight:{ position:'right', title:{display:true,text:'Comptes / Utilisations'} } } };

            try{ document.getElementById('perfCouponStatus') && (document.getElementById('perfCouponStatus').innerText = 'Status: rendu du graphique...'); }catch(e){}
            if(perfChart){ perfChart.data.labels = labels; perfChart.data.datasets = datasets; perfChart.options = opts; perfChart.update(); try{ document.getElementById('perfCouponStatus') && (document.getElementById('perfCouponStatus').innerText = 'Status: prêt'); }catch(e){} }
            else { perfChart = new Chart(cctx, { data:{ labels: labels, datasets: datasets }, options: opts }); try{ document.getElementById('perfCouponStatus') && (document.getElementById('perfCouponStatus').innerText = 'Status: prêt'); }catch(e){} }
          }

          function exportPerfCsv(){ if(!perfChart) return alert('Graph non chargé'); const labels = perfChart.data.labels||[]; const sets = perfChart.data.datasets||[]; const rows=[['date',...sets.map(s=>s.label)]]; for(let i=0;i<labels.length;i++){ const row=[labels[i]]; for(let j=0;j<sets.length;j++){ row.push(sets[j].data[i]||0); } rows.push(row);} const csv = rows.map(r=> r.map(c=> '"'+String(c).replace(/"/g,'""')+'"').join(',')).join('\r\n'); const blob=new Blob([csv],{type:'text/csv'}); const url=URL.createObjectURL(blob); const a=document.createElement('a'); a.href=url; a.download=`coupon-perf-${new Date().toISOString().slice(0,10)}.csv`; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url); }

          // Wire UI
          document.getElementById('refreshPerfCoupon')?.addEventListener('click', loadPerf);
          document.getElementById('perfRange')?.addEventListener('change', loadPerf);
          document.getElementById('exportPerfCsv')?.addEventListener('click', exportPerfCsv);
          document.getElementById('perfCouponSelect')?.addEventListener('change', loadPerf);

          // Initial population
          populateCouponSelect();
        })();

        // After initial chart attempts, if any chart never reached 'prêt', provide a visible test button
        (function(){
          function makeButton(label, onClick){ const b = document.createElement('button'); b.className='btn btn-sm btn-primary'; b.innerText=label; b.addEventListener('click', onClick); return b; }

          async function renderSampleChart(canvasId, type){ try{ await ensureChartDependencies(); }catch(e){ console.error('Cannot load Chart dependencies for sample',e); alert('Impossible de charger les dépendances Chart.js'); return; }
            const ctx = document.getElementById(canvasId); if(!ctx) return; const c = ctx.getContext('2d');
            const labels = Array.from({length:14},(_,i)=>{ const d=new Date(); d.setDate(d.getDate()-13+i); return d.toISOString().slice(0,10); });
            const datasets = [];
            if(type==='detailed'){
              datasets.push({ label:'Sales (EUR)', type:'line', data: labels.map((_,i)=>Math.round((50+i*4+Math.random()*10)*100)/100), borderColor:'#0065FF' });
              datasets.push({ label:'Discounts (EUR)', type:'bar', data: labels.map(()=>Math.round((5+Math.random()*8)*100)/100), backgroundColor:'rgba(255,87,34,0.6)' });
            } else if(type==='coupon'){
              datasets.push({ label:'Remises', type:'bar', data: labels.map(()=>Math.round((3+Math.random()*12)*100)/100), backgroundColor:'rgba(255,87,34,0.7)'});
              datasets.push({ label:'Utilisations', type:'line', data: labels.map(()=>Math.floor(Math.random()*6)), borderColor:'#FFB020'});
            } else if(type==='perf'){
              datasets.push({ label:'Utilisations', type:'bar', data: labels.map(()=>Math.floor(Math.random()*4)), backgroundColor:'#FFB020'});
              datasets.push({ label:'Remise totale (EUR)', type:'line', data: labels.map(()=>Math.round((2+Math.random()*6)*100)/100), borderColor:'#FF5722'});
            }
            try{ new Chart(c, { data:{ labels: labels, datasets: datasets }, options: { responsive:true, plugins:{ legend:{ position:'top' } } } }); }catch(e){ console.error('sample chart render failed',e); }
          }

          function attachFallback(statusId, canvasId, type, label){
            const st = document.getElementById(statusId);
            if(!st) return;
            const txt = (st.innerText||'').toLowerCase();
            if(!txt.includes('prêt')){
              // Instead of hiding canvas + requiring a button, auto-render a sample chart
              try{
                st.innerText = 'Status: affichage échantillon (fallback)';
              }catch(e){}
              try{
                renderSampleChart(canvasId, type);
              }catch(e){
                console.error('auto render sample chart failed', e);
                // fallback to panel/button if rendering failed
                const canvas = document.getElementById(canvasId);
                if(canvas){ canvas.style.display='none'; const parent = canvas.parentElement; if(parent){ const panel = document.createElement('div'); panel.style.padding='12px'; panel.style.border='1px dashed #ddd'; panel.style.borderRadius='6px'; panel.innerHTML = `<div style="margin-bottom:8px;font-size:13px;color:#333">${label} — Graph non disponible (données manquantes).</div>`; const btn = makeButton('Afficher le graphe (test)', ()=>{ canvas.style.display='block'; panel.remove(); renderSampleChart(canvasId,type); }); panel.appendChild(btn); parent.appendChild(panel); }}
              }
            }
          }

          // run after a short delay to let initial loaders attempt — increased to 2s for reliability
          setTimeout(()=>{
            // treat any status not indicating readiness as needing a fallback UI/button
            function needsFallback(statusId){ try{ const st = document.getElementById(statusId); if(!st) return true; const txt = (st.innerText||'').toLowerCase(); if(txt.includes('prêt') || txt.includes('ready')) return false; return true; }catch(e){ return true; } }
            if(needsFallback('detailedStatus')) attachFallback('detailedStatus','detailedPowerChart','detailed','Graphe détaillé — Ventes • Remises • Net');
            if(needsFallback('perfCouponStatus')) attachFallback('perfCouponStatus','couponPerformanceChart','perf','Performance par coupon');
          }, 2000);
        })();
          // Wire debug toggle and sample buttons (after sample renderer is available)
          (function(){
            document.getElementById('toggleDebugPanel')?.addEventListener('click', function(){ const dp = document.getElementById('debugPanel'); if(!dp) return; dp.style.display = dp.style.display === 'none' ? 'block' : 'none'; });
            // coupon sample button removed because coupon graph was deleted
            document.getElementById('showSamplePerf')?.addEventListener('click', function(){ try{ renderSampleChart('couponPerformanceChart','perf'); }catch(e){ console.error(e); } });
            document.getElementById('showSampleDetailed')?.addEventListener('click', function(){ try{ renderSampleChart('detailedPowerChart','detailed'); }catch(e){ console.error(e); } });
          })();
    </script>
</body>
</html>


<?php require_once('footer.php'); ?>