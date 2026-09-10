<?php
// Server-rendered Coupons & Loyalty panel (v2)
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
        <?php
        // Full replacement content for coupons_loyalty_panel_v2.php
        // This file renders the server-side panel and embeds JSON for the optional dynamic charts.
        // (Content already present in file — no further inline notes.)
