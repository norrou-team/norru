<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
$pageTitle = 'Rapports';
$S = nouru_schema($pdo);

// KPIs
$kpi = [];
if ($S['orders']) {
    $c = nouru_columns($pdo, $S['orders']);
    if ($c['price']) {
        $kpi['ca_total'] = (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}`");
        $kpi['ca_30d'] = $c['created'] ? (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}` WHERE `{$c['created']}` > DATE_SUB(NOW(),INTERVAL 30 DAY)") : 0;
        $kpi['ca_prev30d'] = $c['created'] ? (int)scalar_safe_float($pdo, "SELECT COALESCE(SUM(`{$c['price']}`),0) FROM `{$S['orders']}` WHERE `{$c['created']}` BETWEEN DATE_SUB(NOW(),INTERVAL 60 DAY) AND DATE_SUB(NOW(),INTERVAL 30 DAY)") : 0;
        $kpi['avg_basket'] = (int)scalar_safe_float($pdo, "SELECT COALESCE(AVG(`{$c['price']}`),0) FROM `{$S['orders']}`");
    }
    if ($c['status']) {
        $tot = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}`") ?: 1;
        $cancelled = scalar_safe($pdo, "SELECT COUNT(*) FROM `{$S['orders']}` WHERE `{$c['status']}` IN ('cancelled','canceled','rejected')");
        $kpi['cancel_rate'] = round($cancelled * 100 / $tot, 1);
    }
}
$growth = ($kpi['ca_prev30d'] ?? 0) > 0 ? round((($kpi['ca_30d'] - $kpi['ca_prev30d']) / $kpi['ca_prev30d']) * 100, 1) : 0;
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Rapports & analyses</div><div class="page-sub">Indicateurs de performance</div></div></div>

<div class="stat-grid">
  <div class="stat-card green"><div class="stat-head"></div><div class="stat-value"><?= fmt_money($kpi['ca_total'] ?? 0) ?></div><div class="stat-label">CA cumulé</div></div>
  <div class="stat-card blue"><div class="stat-head"><div class="stat-change <?= $growth >= 0 ? 'up' : 'down' ?>"><?= ($growth >= 0 ? '+' : '') . $growth ?>%</div></div><div class="stat-value"><?= fmt_money($kpi['ca_30d'] ?? 0) ?></div><div class="stat-label">CA 30 derniers jours</div></div>
  <div class="stat-card purple"><div class="stat-head"></div><div class="stat-value"><?= fmt_money($kpi['avg_basket'] ?? 0) ?></div><div class="stat-label">Panier moyen</div></div>
  <div class="stat-card red"><div class="stat-head"></div><div class="stat-value"><?= ($kpi['cancel_rate'] ?? 0) ?>%</div><div class="stat-label">Taux d'annulation</div></div>
</div>

<div class="row-2">
  <div class="panel"><div class="panel-head"><div class="panel-title">Ventes · 30 jours</div></div><div class="chart-box"><canvas id="c_sales"></canvas></div></div>
  <div class="panel"><div class="panel-head"><div class="panel-title">Nouveaux clients · 30 jours</div></div><div class="chart-box"><canvas id="c_users"></canvas></div></div>
</div>
<script>
window.addEventListener('load', function(){
  const opts = { responsive:true, maintainAspectRatio:false,
    plugins:{legend:{labels:{color:'#6B6B6B'}}},
    scales:{x:{grid:{color:'rgba(20,20,20,.07)'},ticks:{color:'#6B6B6B'}},y:{grid:{color:'rgba(20,20,20,.07)'},ticks:{color:'#6B6B6B'}}}};
  window.__charts.c_sales = new Chart(document.getElementById('c_sales'), { type:'line', data:{labels:[],datasets:[{label:'CA',data:[],borderColor:'#C8441A',backgroundColor:'rgba(200,68,26,.15)',fill:true,tension:.35,pointRadius:0}]}, options:opts });
  window.__charts.c_users = new Chart(document.getElementById('c_users'), { type:'bar', data:{labels:[],datasets:[{label:'Clients',data:[],backgroundColor:'#15803D',borderRadius:4}]}, options:opts });
  NouruAdmin.refreshChart('c_sales', '/api/charts.php?type=sales_30d');
  NouruAdmin.refreshChart('c_users', '/api/charts.php?type=users_30d');
});
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
