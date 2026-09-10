<?php
/**
 * Helper functions to compute coupons & loyalty analytics.
 * Exports one function: getCouponsLoyaltyStats(PDO $pdo, ?int $boutiqueId): array
 */

function getCouponsLoyaltyStats(PDO $pdo, $boutiqueId = null) {
    $out = [
        'success' => true,
        'generated_at' => date('c'),
        'boutique_id' => $boutiqueId,
        'summary' => [],
        'timeseries' => [],
        'top_coupons' => [],
        'points' => []
    ];

    try {
        // Coupon counts
        if ($boutiqueId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ?");
            $stmt->execute([$boutiqueId]);
            $out['summary']['total_coupons_boutique'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id IS NULL");
            $stmt->execute();
            $out['summary']['total_coupons_global'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ? AND status = 1");
            $stmt->execute([$boutiqueId]);
            $out['summary']['active_coupons_boutique'] = (int)$stmt->fetchColumn();
        } else {
            $stmt = $pdo->query("SELECT COUNT(*) FROM tbl_coupons");
            $out['summary']['total_coupons'] = (int)$stmt->fetchColumn();
        }

        // Total discount given in last 7 days (joins coupons)
        $bind = $boutiqueId ? [$boutiqueId] : [];
        $whereJoin = $boutiqueId ? 'AND (c.boutique_id = ? OR c.boutique_id IS NULL)' : '';

        $sqlRecent = "SELECT IFNULL(SUM(u.discount_applied),0) as total_recent, DATE(u.used_at) as day
                      FROM tbl_coupon_usage u
                      JOIN tbl_coupons c ON c.id = u.coupon_id
                      WHERE u.used_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) $whereJoin
                      GROUP BY DATE(u.used_at) ORDER BY DATE(u.used_at) ASC";
        $stmt = $pdo->prepare($sqlRecent);
        $stmt->execute($bind);
        $ts = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $ts[] = ['day' => $r['day'], 'total' => (float)$r['total_recent']];
        }
        $out['timeseries']['coupon_discount_7d'] = $ts;

        // Top coupons (30d)
        $sqlTop = "SELECT c.id, c.code as coupon_code, COUNT(*) as uses, IFNULL(SUM(u.discount_applied),0) as total_discount
                   FROM tbl_coupon_usage u
                   JOIN tbl_coupons c ON c.id = u.coupon_id
                   WHERE u.used_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) $whereJoin
                   GROUP BY c.id ORDER BY uses DESC LIMIT 10";
        $stmt = $pdo->prepare($sqlTop);
        $stmt->execute($bind);
        $top = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $top[] = ['id' => (int)$r['id'], 'code' => $r['coupon_code'], 'uses' => (int)$r['uses'], 'total_discount' => (float)$r['total_discount']];
        }
        $out['top_coupons'] = $top;

        // Coupon redemptions per day (7d)
        $sqlRed = "SELECT DATE(u.used_at) as day, COUNT(*) as cnt FROM tbl_coupon_usage u JOIN tbl_coupons c ON c.id = u.coupon_id WHERE u.used_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) $whereJoin GROUP BY DATE(u.used_at) ORDER BY day ASC";
        $stmt = $pdo->prepare($sqlRed);
        $stmt->execute($bind);
        $rs = [];
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) $rs[] = ['day'=>$r['day'],'count'=>(int)$r['cnt']];
        $out['timeseries']['coupon_redemptions_7d'] = $rs;

        // Loyalty: customers with points, total earned/spent in last 30 days
        if ($boutiqueId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_customer_points WHERE boutique_id = ?");
            $stmt->execute([$boutiqueId]);
            $out['summary']['loyalty_customers'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT IFNULL(SUM(points),0) FROM tbl_points_history WHERE boutique_id = ? AND change_type = 'earn' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
            $stmt->execute([$boutiqueId]);
            $out['summary']['points_earned_30d'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT IFNULL(SUM(points),0) FROM tbl_points_history WHERE boutique_id = ? AND change_type = 'use' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
            $stmt->execute([$boutiqueId]);
            $out['summary']['points_spent_30d'] = (int)$stmt->fetchColumn();

            // Points timeseries (7d)
            $stmt = $pdo->prepare("SELECT DATE(created_at) as day, SUM(CASE WHEN change_type='earn' THEN points ELSE 0 END) as earned, SUM(CASE WHEN change_type='use' THEN points ELSE 0 END) as spent FROM tbl_points_history WHERE boutique_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC");
            $stmt->execute([$boutiqueId]);
            $pts = [];
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) $pts[] = ['day'=>$r['day'],'earned'=>(int)$r['earned'],'spent'=>(int)$r['spent']];
            $out['points']['7d'] = $pts;
        }

    } catch (Exception $e) {
        return ['success'=>false, 'error'=>$e->getMessage()];
    }

    return $out;
}

?>
