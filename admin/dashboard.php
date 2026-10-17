<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/schema.php';
$pageTitle = 'Tableau de bord';
$S = nouru_schema($pdo);

// Préchargement des stats initiales (le JS les rafraîchit toutes les 15s)
$stats = [];
if ($S['users']) {
    $c = nouru_columns($pdo, $S['users']);
    $stats['total_users'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['users']}`");
    if ($c['created']) $stats['new_users_today'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['users']}` WHERE DATE(`{$c['created']}`) = CURDATE()");
}
if ($S['orders']) {
    $c = nouru_columns($pdo, $S['orders']);
    $stats['total_orders'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}`");
    if ($c['created']) $stats['orders_today'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}` WHERE DATE(`{$c['created']}`) = CURDATE()");
    if ($c['price']) {
        $stats['revenue_total'] = (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}`");
        if ($c['created']) $stats['revenue_today'] = (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}` WHERE DATE(`{$c['created']}`) = CURDATE()");
    }
    if ($c['status']) $stats['pending_orders'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}` WHERE LOWER(COALESCE(`{$c['status']}`, '')) IN ('pending','processing','waiting','in_progress','en attente')");
}
if ($S['products']) {
    $c = nouru_columns($pdo, $S['products']);
    $stats['total_products'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['products']}`");
    if ($c['stock']) $stats['low_stock'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['products']}` WHERE `{$c['stock']}` IS NOT NULL AND `{$c['stock']}` < 5");
}
if ($S['payments']) {
    $c = nouru_columns($pdo, $S['payments']);
    if ($c['status']) {
        $stats['payments_success'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['payments']}` WHERE LOWER(COALESCE(`{$c['status']}`, '')) IN ('paid','success','completed','payee','paye')");
        $stats['payments_pending'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['payments']}` WHERE LOWER(COALESCE(`{$c['status']}`, '')) IN ('pending','waiting','processing','en attente')");
    }
}
if ($S['boutiques']) {
    $c = nouru_columns($pdo, $S['boutiques']);
    $stats['total_boutiques'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['boutiques']}`");
    if ($c['status']) $stats['pending_boutiques'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['boutiques']}` WHERE `{$c['status']}` IN ('pending','waiting','new')");
}
if ($S['messages']) {
    $c = nouru_columns($pdo, $S['messages']);
    $stats['total_messages'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['messages']}`");
}
if ($S['active_users']) {
  $c = nouru_columns($pdo, $S['active_users']);
  if ($c['activity']) {
    $stats['active_now'] = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['active_users']}` WHERE `{$c['activity']}` > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
  }
}
$stats['active_now'] = $stats['active_now'] ?? 0;

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <div class="page-title">Bienvenue, <?= e($me['full_name'] ?: $me['username']) ?></div>
    <div class="page-sub">Vue d'ensemble en temps réel — rafraîchissement automatique toutes les 15 secondes</div>
  </div>
  <div style="display:flex;gap:8px">
    <a href="<?= e(ADMIN_URL) ?>/modules/reports/" class="btn btn-ghost">Rapports</a>
    <a href="<?= e(ADMIN_URL) ?>/modules/settings/" class="btn btn-ghost">Paramètres</a>
  </div>
</div>

<!-- Cartes statistiques -->
<div class="stat-grid">
  <div class="stat-card purple">
    <div class="stat-head"><div class="stat-change up">en direct</div></div>
    <div class="stat-value" data-stat="total_users"><?= number_format($stats['total_users'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Utilisateurs totaux</div>
  </div>
  <div class="stat-card green">
    <div class="stat-head"><div class="stat-change up">aujourd'hui</div></div>
    <div class="stat-value" data-stat="new_users_today"><?= number_format($stats['new_users_today'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Nouveaux utilisateurs</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-head"><div class="stat-change flat">total</div></div>
    <div class="stat-value" data-stat="total_orders"><?= number_format($stats['total_orders'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Commandes</div>
  </div>
  <div class="stat-card yellow">
    <div class="stat-head"><div class="stat-change flat">à traiter</div></div>
    <div class="stat-value" data-stat="pending_orders"><?= number_format($stats['pending_orders'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Commandes en attente</div>
  </div>
  <div class="stat-card green">
    <div class="stat-head"><div class="stat-change up">total</div></div>
    <div class="stat-value" data-stat="revenue_total" data-money><?= fmt_money($stats['revenue_total'] ?? 0) ?></div>
    <div class="stat-label">Chiffre d'affaires</div>
  </div>
  <div class="stat-card green">
    <div class="stat-head"><div class="stat-change up">24h</div></div>
    <div class="stat-value" data-stat="revenue_today" data-money><?= fmt_money($stats['revenue_today'] ?? 0) ?></div>
    <div class="stat-label">CA aujourd'hui</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-head"><div class="stat-change flat">catalogue</div></div>
    <div class="stat-value" data-stat="total_products"><?= number_format($stats['total_products'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Produits</div>
  </div>
  <div class="stat-card red">
    <div class="stat-head"><div class="stat-change down">rupture</div></div>
    <div class="stat-value" data-stat="low_stock"><?= number_format($stats['low_stock'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Stock faible</div>
  </div>
  <div class="stat-card green">
    <div class="stat-head"><div class="stat-change up">réussis</div></div>
    <div class="stat-value" data-stat="payments_success"><?= number_format($stats['payments_success'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Paiements validés</div>
  </div>
  <div class="stat-card yellow">
    <div class="stat-head"><div class="stat-change flat">en attente</div></div>
    <div class="stat-value" data-stat="payments_pending"><?= number_format($stats['payments_pending'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Paiements en attente</div>
  </div>
  <div class="stat-card purple">
    <div class="stat-head"><div class="stat-change flat">total</div></div>
    <div class="stat-value" data-stat="total_boutiques"><?= number_format($stats['total_boutiques'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Boutiques</div>
  </div>
  <div class="stat-card green">
    <div class="stat-head"><div class="stat-change up">en ligne</div></div>
    <div class="stat-value" data-stat="active_now"><?= number_format($stats['active_now'] ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-label">Actifs maintenant</div>
  </div>
</div>

<!-- Graphiques principaux -->
<div class="row-21">
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Ventes — 30 derniers jours</div><div class="panel-sub">Évolution du chiffre d'affaires</div></div>
    </div>
    <div class="chart-box"><canvas id="chart_sales"></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Statuts de commande</div><div class="panel-sub">Répartition</div></div>
    </div>
    <div class="chart-box sm"><canvas id="chart_order_status"></canvas></div>
  </div>
</div>

<div class="row-3">
  <div class="panel">
    <div class="panel-head"><div class="panel-title">Croissance utilisateurs</div></div>
    <div class="chart-box sm"><canvas id="chart_users"></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head"><div class="panel-title">Produits top vendus</div></div>
    <div class="chart-box sm"><canvas id="chart_top_products"></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head"><div class="panel-title">Méthodes de paiement</div></div>
    <div class="chart-box sm"><canvas id="chart_payment_methods"></canvas></div>
  </div>
</div>

<!-- Flux temps réel : dernières commandes + derniers inscrits -->
<div class="row-2">
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Dernières commandes</div><div class="panel-sub">Temps réel</div></div>
      <a href="<?= e(ADMIN_URL) ?>/modules/orders/" class="btn btn-ghost btn-sm">Voir tout</a>
    </div>
    <div data-feed="/api/feed.php?type=orders"><div class="cell-dim">Chargement…</div></div>
  </div>
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Derniers utilisateurs</div><div class="panel-sub">Temps réel</div></div>
      <a href="<?= e(ADMIN_URL) ?>/modules/users/" class="btn btn-ghost btn-sm">Voir tout</a>
    </div>
    <div data-feed="/api/feed.php?type=users"><div class="cell-dim">Chargement…</div></div>
  </div>
</div>

<div class="row-2">
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Boutiques à valider</div><div class="panel-sub">Activation / Suspension en 1 clic</div></div>
      <a href="<?= e(ADMIN_URL) ?>/modules/boutiques/" class="btn btn-ghost btn-sm">Voir tout</a>
    </div>
    <div data-feed="/api/feed.php?type=boutiques_pending"><div class="cell-dim">Chargement…</div></div>
  </div>
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Messages récents</div><div class="panel-sub">Chat clients et vendeurs</div></div>
      <a href="<?= e(ADMIN_URL) ?>/modules/messages/" class="btn btn-ghost btn-sm">Voir tout</a>
    </div>
    <div data-feed="/api/feed.php?type=messages"><div class="cell-dim">Chargement…</div></div>
  </div>
</div>

<script>
window.addEventListener('load', function(){
  const common = {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ labels:{ color:'#6B6B6B', font:{size:11,weight:'600'} } } },
    scales:{
      x:{ grid:{ color:'rgba(20,20,20,.07)' }, ticks:{ color:'#6B6B6B', font:{size:10} } },
      y:{ grid:{ color:'rgba(20,20,20,.07)' }, ticks:{ color:'#6B6B6B', font:{size:10} } }
    }
  };
  const makeLine = (ctx, label, color) => new Chart(ctx, {
    type:'line',
    data:{ labels:[], datasets:[{ label, data:[], borderColor:color, backgroundColor:color+'22', fill:true, tension:.35, borderWidth:2, pointRadius:0 }] },
    options:common
  });
  const makeBar = (ctx, label, color) => new Chart(ctx, {
    type:'bar',
    data:{ labels:[], datasets:[{ label, data:[], backgroundColor:color, borderRadius:4 }] },
    options:common
  });
  const makeDoughnut = (ctx) => new Chart(ctx, {
    type:'doughnut',
    data:{ labels:[], datasets:[{ data:[], backgroundColor:['#C8441A','#141414','#6B6B6B','#15803D','#B45309','#B91C1C','#D6D3CC'] }] },
    options:{ ...common, cutout:'65%', scales:{} }
  });

  window.__charts.chart_sales = makeLine(document.getElementById('chart_sales'),'CA (FC)','#C8441A');
  window.__charts.chart_users = makeLine(document.getElementById('chart_users'),'Nouveaux','#15803D');
  window.__charts.chart_top_products = makeBar(document.getElementById('chart_top_products'),'Ventes','#141414');
  window.__charts.chart_order_status = makeDoughnut(document.getElementById('chart_order_status'));
  window.__charts.chart_payment_methods = makeDoughnut(document.getElementById('chart_payment_methods'));

  const refreshAll = () => {
    NouruAdmin.refreshChart('chart_sales', '/api/charts.php?type=sales_30d');
    NouruAdmin.refreshChart('chart_users', '/api/charts.php?type=users_30d');
    NouruAdmin.refreshChart('chart_top_products', '/api/charts.php?type=top_products');
    NouruAdmin.refreshChart('chart_order_status', '/api/charts.php?type=order_status');
    NouruAdmin.refreshChart('chart_payment_methods', '/api/charts.php?type=payment_methods');
  };
  refreshAll();
  setInterval(() => { if(document.visibilityState==='visible') refreshAll(); }, 30000);
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
