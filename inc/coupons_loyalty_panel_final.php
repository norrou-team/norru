<?php
// Server-rendered Coupons & Loyalty panel (final)
// Expects $pdo and $boutique (array with id and nom_boutique) available in caller
if (!isset($pdo)) {
    echo '<div class="alert alert-danger">Erreur: base de données non disponible.</div>';
    return;
}
$bid = isset($boutique['id']) ? (int)$boutique['id'] : null;
$bn = isset($boutique['nom_boutique']) ? $boutique['nom_boutique'] : ($get_boutique ?? '');

// If we have a boutique name but no id, try to resolve id from `tbl_boutiques`
if (empty($bid) && !empty($bn)) {
    try {
        $stmt = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
        $stmt->execute([$bn]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r && isset($r['id'])) { $bid = (int)$r['id']; }
    } catch (Exception $e) {
        // ignore resolution failure
    }
}

try {
    // Coupons list for boutique
    if ($bid) {
        $stmt = $pdo->prepare('SELECT * FROM tbl_coupons WHERE boutique_id = ? ORDER BY created_at DESC');
        $stmt->execute([$bid]);
    } else {
        if (!empty($bn)) {
            $stmt = $pdo->prepare('SELECT c.* FROM tbl_coupons c JOIN tbl_boutiques b ON c.boutique_id = b.id WHERE b.nom_boutique = ? ORDER BY c.created_at DESC');
            $stmt->execute([$bn]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM tbl_coupons WHERE 0');
            $stmt->execute([]);
        }
    }
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Total coupons
    $totalCoupons = count($coupons);

    // Loyalty customers (distinct cust_id in points_history)
    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT cust_id) AS c FROM tbl_points_history WHERE boutique_id = ?');
    $stmt->execute([$bid]);
    $loyaltyCustomers = (int)($stmt->fetchColumn() ?? 0);

    // Last 7 days redemptions
    $stmt = $pdo->prepare("SELECT DATE(u.used_at) AS day, COUNT(*) AS cnt, SUM(u.discount_applied) AS total_discount
        FROM tbl_coupon_usage u
        LEFT JOIN tbl_coupons c ON c.id = u.coupon_id
        WHERE c.boutique_id = ? AND u.used_at >= CURDATE() - INTERVAL 6 DAY
        GROUP BY DATE(u.used_at)");
    $stmt->execute([$bid]);
    $redRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $redMap = [];
    foreach ($redRows as $r) { $redMap[$r['day']] = ['count'=> (int)$r['cnt'], 'total'=> (float)$r['total_discount']]; }

    // Points last 7 days
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS day, SUM(CASE WHEN change_type='earn' THEN points ELSE 0 END) AS earned, SUM(CASE WHEN change_type='use' THEN ABS(points) ELSE 0 END) AS spent
        FROM tbl_points_history
        WHERE boutique_id = ? AND created_at >= CURDATE() - INTERVAL 6 DAY
        GROUP BY DATE(created_at)");
    $stmt->execute([$bid]);
    $ptRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $ptMap = [];
    foreach ($ptRows as $p) { $ptMap[$p['day']] = ['earned'=>(int)$p['earned'], 'spent'=>(int)$p['spent']]; }

    // Recent coupon usage
    $stmt = $pdo->prepare("SELECT u.*, c.code AS coupon_code FROM tbl_coupon_usage u LEFT JOIN tbl_coupons c ON c.id=u.coupon_id WHERE c.boutique_id = ? ORDER BY u.used_at DESC LIMIT 12");
    $stmt->execute([$bid]);
    $recentUsage = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent points history
    $stmt = $pdo->prepare("SELECT * FROM tbl_points_history WHERE boutique_id = ? ORDER BY created_at DESC LIMIT 12");
    $stmt->execute([$bid]);
    $recentPoints = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    echo '<div class="alert alert-danger">Erreur récupération données: ' . htmlspecialchars($e->getMessage()) . '</div>';
    return;
}

// Produce 7-day labels
$last7 = [];
for ($i=6;$i>=0;$i--) {
    $d = new DateTime(); $d->modify("-{$i} days"); $last7[] = $d->format('Y-m-d');
}

function h($s){ return htmlspecialchars((string)$s); }
?>
<div class="row mt-4">
  <div class="col-md-12">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <h4>Coupons &amp; Fidélité (vue serveur)</h4>
      <div style="display:flex;gap:8px;align-items:center">
        <label style="font-size:12px;color:#333;margin-right:6px">Devise</label>
        <select id="couponsCurrency" class="form-control" style="width:100px;padding:4px;font-size:13px">
          <option value="FCFA">FCFA</option>
          <option value="EUR">€</option>
        </select>
        <button id="couponsExportCsv" class="btn btn-sm btn-primary">Export CSV</button>
        <button id="couponsToggleDynamic" class="btn btn-sm">Mode dynamique</button>
      </div>
    </div>
    <div style="display:flex;gap:12px;align-items:center;margin-bottom:12px">
      <div style="flex:1;min-width:160px;"><div style="font-size:13px;color:#6B778C">Coupons boutique</div><div style="font-size:20px;font-weight:700"><?= h($totalCoupons) ?></div></div>
      <div style="flex:1;min-width:160px;"><div style="font-size:13px;color:#6B778C">Clients fidélité</div><div style="font-size:20px;font-weight:700"><?= h($loyaltyCustomers) ?></div></div>
      <div style="flex:1;min-width:160px;"><div style="font-size:13px;color:#6B778C">Boutique</div><div style="font-size:20px;font-weight:700"><?= h($bn) ?></div></div>
    </div>

    <div style="display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap">
      <div style="flex:1;min-width:260px;">
        <div style="font-size:13px;color:#6B778C;margin-bottom:6px">Utilisations quotidiennes (7 jours)</div>
        <table class="table table-sm table-striped"><thead><tr><th>Date</th><th>Utilisations</th><th>Spark</th></tr></thead><tbody>
        <?php foreach ($last7 as $d): $c = $redMap[$d]['count'] ?? 0; ?>
          <tr><td><?= h($d) ?></td><td><?= h($c) ?></td><td style="width:120px"><?php
            // Mini-sparkline as simple SVG using 7 points from $redMap
            $vals = [];
            foreach ($last7 as $dd) { $vals[] = $redMap[$dd]['count'] ?? 0; }
            $max = max(1, max($vals));
            $points = [];
            $w = 100; $h = 18; $n = count($vals);
            foreach ($vals as $i=>$v) { $x = ($i/($n-1))*$w; $y = $h - (($v/$max) * $h); $points[] = $x.','.$y; }
            echo '<svg width="100" height="18" viewBox="0 0 100 18" preserveAspectRatio="none"><polyline fill="none" stroke="#4CAF50" stroke-width="1.5" points="'.implode(' ',$points).'" /></svg>';
          ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
      </div>

      <div style="flex:1;min-width:260px;">
        <div style="font-size:13px;color:#6B778C;margin-bottom:6px">Remises totales (7 jours) <small><span class="currencySymbol">€</span></small></div>
        <table class="table table-sm table-striped"><thead><tr><th>Date</th><th>Remise <span class="currencySymbol">€</span></th><th>Spark</th></tr></thead><tbody>
        <?php foreach ($last7 as $d): $t = $redMap[$d]['total'] ?? 0; ?>
          <tr><td><?= h($d) ?></td><td><span class="currencyValue" data-eur="<?= htmlspecialchars((float)$t) ?>"><?= number_format((float)$t,2,',',' ') ?></span></td><td style="width:120px"><?php
            $vals2 = [];
            foreach ($last7 as $dd) { $vals2[] = $redMap[$dd]['total'] ?? 0; }
            $max2 = max(1, max($vals2)); $points2 = [];
            foreach ($vals2 as $i=>$v) { $x = ($i/(count($vals2)-1))*100; $y = 18 - (($v/$max2)*18); $points2[] = $x.','.$y; }
            echo '<svg width="100" height="18" viewBox="0 0 100 18" preserveAspectRatio="none"><polyline fill="none" stroke="#FF5722" stroke-width="1.5" points="'.implode(' ',$points2).'" /></svg>';
          ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
      </div>

      <div style="flex:1;min-width:260px;">
        <div style="font-size:13px;color:#6B778C;margin-bottom:6px">Points gagnés / dépensés (7 jours)</div>
        <table class="table table-sm table-striped"><thead><tr><th>Date</th><th>Gagnés</th><th>Dépensés</th><th>Spark</th></tr></thead><tbody>
        <?php foreach ($last7 as $d): $pe = $ptMap[$d]['earned'] ?? 0; $ps = $ptMap[$d]['spent'] ?? 0; ?>
          <tr><td><?= h($d) ?></td><td><?= h($pe) ?></td><td><?= h($ps) ?></td><td style="width:120px"><?php
            $vals3e = []; $vals3s = [];
            foreach ($last7 as $dd) { $vals3e[] = $ptMap[$dd]['earned'] ?? 0; $vals3s[] = $ptMap[$dd]['spent'] ?? 0; }
            $max3 = max(1, max(array_merge($vals3e,$vals3s)));
            $pts = [];
            foreach ($vals3e as $i=>$v) { $x = ($i/(count($vals3e)-1))*100; $y = 18 - (($v/$max3)*18); $pts[] = $x.','.$y; }
            $pts2 = [];
            foreach ($vals3s as $i=>$v) { $x = ($i/(count($vals3s)-1))*100; $y = 18 - (($v/$max3)*18); $pts2[] = $x.','.$y; }
            echo '<svg width="100" height="18" viewBox="0 0 100 18" preserveAspectRatio="none"><polyline fill="none" stroke="#36A2EB" stroke-width="1.5" points="'.implode(' ',$pts).'" /><polyline fill="none" stroke="#FF6384" stroke-width="1.5" points="'.implode(' ',$pts2).'" /></svg>';
          ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
      </div>
    </div>

    <h5>Coupons (<?= h($totalCoupons) ?>)</h5>
    <div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>ID</th><th>Code</th><th>Type</th><th>Valeur</th><th>Usages</th><th>Début</th><th>Fin</th></tr></thead><tbody>
    <?php if (empty($coupons)): ?>
      <tr><td colspan="7">Aucun coupon</td></tr>
    <?php else: foreach ($coupons as $c): ?>
      <tr>
        <td><?= h($c['id']) ?></td>
        <td><?= h($c['code'] ?? '—') ?></td>
        <td><?= h($c['discount_type']) ?></td>
        <td><span class="currencyValue" data-eur="<?= htmlspecialchars((float)($c['discount_value'] ?? 0)) ?>"><?= number_format((float)($c['discount_value'] ?? 0),2,',',' ') ?></span></td>
        <td><?= h($c['used_count'] ?? 0) ?> / <?= h($c['usage_limit'] ?? '∞') ?></td>
        <td><?= h($c['start_date']) ?></td>
        <td><?= h($c['end_date']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>

The file continues... (truncated)
