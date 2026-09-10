<?php
header('Content-Type: application/json; charset=utf-8');
// Simple endpoint returning coupons & loyalty analytics for a boutique
// Accepts: ?boutique_id=ID

$boutiqueId = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : null;
$cacheKey = 'cache_coupons_loyalty_' . ($boutiqueId ? $boutiqueId : 'global');
$cacheFile = __DIR__ . '/tmp/' . $cacheKey . '.json';
$ttl = 2; // seconds (shorter TTL for more real-time updates)

// Return cached if fresh
if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $ttl)) {
    echo file_get_contents($cacheFile);
    exit;
}

// DB connection (local default used in dashboard)
$dbhost = 'localhost'; $dbname = 'kimrah'; $dbuser = 'root'; $dbpass = '';
try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>'DB connection failed: '.$e->getMessage()]);
    exit;
}

// include helper
if (file_exists(__DIR__ . '/inc/analytics_loyalty_coupons.php')) {
    include_once __DIR__ . '/inc/analytics_loyalty_coupons.php';
}

try {
    if (function_exists('getCouponsLoyaltyStats')) {
        $data = getCouponsLoyaltyStats($pdo, $boutiqueId);
    } else {
        // fallback: minimal stats
        $data = ['success'=>true,'generated_at'=>date('c'),'summary'=>[]];
        if ($boutiqueId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupons WHERE boutique_id = ?"); $stmt->execute([$boutiqueId]);
            $data['summary']['total_coupons_boutique'] = (int)$stmt->fetchColumn();
        }
    }

    // Additionally fetch a coupon list (for admin table) with more details
    try {
        $coupons = [];
        if ($boutiqueId) {
            $q = "SELECT c.*, b.nom_boutique as boutique_name
                  FROM tbl_coupons c LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id
                  WHERE c.boutique_id = ? OR c.boutique_id IS NULL
                  ORDER BY c.created_at DESC LIMIT 200";
            $st = $pdo->prepare($q);
            $st->execute([$boutiqueId]);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) $coupons[] = $r;
        } else {
            $q = "SELECT c.*, b.nom_boutique as boutique_name FROM tbl_coupons c LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id ORDER BY c.created_at DESC LIMIT 200";
            $st = $pdo->query($q);
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) $coupons[] = $r;
        }
        // Enrich coupons with associated products and usage limit status
        foreach ($coupons as $i => $c) {
            $cid = $c['id'];
            // fetch associated products if table exists
            $products = [];
            try {
                $pQ = "SELECT cp.product_id, p.nom_produit, p.prix, p.prix_promo FROM tbl_coupon_products cp LEFT JOIN tbl_product p ON p.id = cp.product_id WHERE cp.coupon_id = ?";
                $pSt = $pdo->prepare($pQ);
                $pSt->execute([$cid]);
                while ($pr = $pSt->fetch(PDO::FETCH_ASSOC)) $products[] = $pr;
            } catch (Exception $e) { $products = []; }
            $coupons[$i]['products'] = $products;
            // normalize numeric fields
            $coupons[$i]['usage_limit'] = isset($c['usage_limit']) ? (is_null($c['usage_limit']) ? null : (int)$c['usage_limit']) : null;
            $coupons[$i]['used_count'] = isset($c['used_count']) ? (int)$c['used_count'] : 0;
            $coupons[$i]['is_limit_reached'] = ($coupons[$i]['usage_limit'] !== null && $coupons[$i]['used_count'] >= $coupons[$i]['usage_limit']);
            // expose target group and automatic/global flags if present
            $coupons[$i]['target_group'] = $c['target_group'] ?? 'all';
            $coupons[$i]['is_automatic'] = isset($c['is_automatic']) ? (int)$c['is_automatic'] : 0;
            $coupons[$i]['is_global'] = isset($c['is_global']) ? (int)$c['is_global'] : 0;
        }
        $data['coupons'] = $coupons;
    } catch (Exception $e) {
        // non-fatal
        $data['coupons'] = [];
    }

    // Add aggregates: total redemptions (7d), avg discount, active coupons, automatic/global counts
    try {
        $bind = $boutiqueId ? [$boutiqueId] : [];
        $whereJoin = $boutiqueId ? 'AND (c.boutique_id = ? OR c.boutique_id IS NULL)' : '';
        // total redemptions last 7d
        $sqlR = "SELECT COUNT(*) as uses, IFNULL(SUM(u.discount_applied),0) as total_discount FROM tbl_coupon_usage u JOIN tbl_coupons c ON c.id = u.coupon_id WHERE u.used_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) $whereJoin";
        $st = $pdo->prepare($sqlR);
        $st->execute($bind);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        $data['summary']['redemptions_7d'] = isset($r['uses']) ? (int)$r['uses'] : 0;
        $data['summary']['total_discount_7d'] = isset($r['total_discount']) ? (float)$r['total_discount'] : 0.0;
        $data['summary']['avg_discount'] = ($r && $r['uses']>0) ? ((float)$r['total_discount'] / (int)$r['uses']) : 0.0;

        // active coupon count
        $sqlActive = $boutiqueId ? "SELECT COUNT(*) FROM tbl_coupons WHERE (boutique_id = ? OR boutique_id IS NULL) AND status = 1" : "SELECT COUNT(*) FROM tbl_coupons WHERE status = 1";
        $st = $pdo->prepare($sqlActive);
        $st->execute($bind);
        $data['summary']['active_coupons'] = (int)$st->fetchColumn();

        // automatic vs code
        $sqlAuto = $boutiqueId ? "SELECT SUM(CASE WHEN is_automatic=1 THEN 1 ELSE 0 END) as auto_cnt, SUM(CASE WHEN is_global=1 THEN 1 ELSE 0 END) as global_cnt FROM tbl_coupons WHERE boutique_id = ? OR boutique_id IS NULL" : "SELECT SUM(CASE WHEN is_automatic=1 THEN 1 ELSE 0 END) as auto_cnt, SUM(CASE WHEN is_global=1 THEN 1 ELSE 0 END) as global_cnt FROM tbl_coupons";
        $st = $pdo->prepare($sqlAuto);
        $st->execute($bind);
        $ra = $st->fetch(PDO::FETCH_ASSOC);
        $data['summary']['automatic_coupons'] = isset($ra['auto_cnt']) ? (int)$ra['auto_cnt'] : 0;
        $data['summary']['global_coupons'] = isset($ra['global_cnt']) ? (int)$ra['global_cnt'] : 0;
    } catch (Exception $e) {
        // ignore aggregates on error
    }

    // Add recent coupon usage rows (last 50)
    try {
        $recent = [];
        $q = "SELECT u.id, u.coupon_id, u.cust_id, u.order_id, u.discount_applied, u.used_at, c.code as coupon_code, c.boutique_id, b.nom_boutique FROM tbl_coupon_usage u LEFT JOIN tbl_coupons c ON c.id = u.coupon_id LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id " . ($boutiqueId ? "WHERE (c.boutique_id = ? OR c.boutique_id IS NULL)" : "") . " ORDER BY u.used_at DESC LIMIT 50";
        $st = $pdo->prepare($q);
        if ($boutiqueId) $st->execute([$boutiqueId]); else $st->execute();
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) $recent[] = $r;
        // Ensure coupon_code is populated for usages: map coupon_id -> code if join failed
        try {
            $ids = array_values(array_unique(array_filter(array_map(function($x){ return isset($x['coupon_id']) ? $x['coupon_id'] : null; }, $recent))));
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $mapQ = "SELECT id, code FROM tbl_coupons WHERE id IN ($placeholders)";
                $mapSt = $pdo->prepare($mapQ);
                $mapSt->execute($ids);
                $idToCode = [];
                while ($m = $mapSt->fetch(PDO::FETCH_ASSOC)) {
                    $idToCode[(string)$m['id']] = $m['code'];
                }
                foreach ($recent as $i => $row) {
                    if ((empty($row['coupon_code']) || is_null($row['coupon_code'])) && !empty($row['coupon_id'])) {
                        $cid = (string)$row['coupon_id'];
                        if (isset($idToCode[$cid])) $recent[$i]['coupon_code'] = $idToCode[$cid];
                    }
                }
            }
        } catch (Exception $e) {
            // non-fatal mapping error
        }
        $data['recent_coupon_usage'] = $recent;
    } catch (Exception $e) {
        $data['recent_coupon_usage'] = [];
    }

    // Add recent points history (last 50) from `tbl_customer_points` (customer-level snapshots)
    try {
        $recentPoints = [];
        $q2 = "SELECT id, cust_id, boutique_id, total_points, used_points, updated_at FROM tbl_customer_points " . ($boutiqueId ? "WHERE boutique_id = ?" : "") . " ORDER BY updated_at DESC LIMIT 50";
        $st2 = $pdo->prepare($q2);
        if ($boutiqueId) $st2->execute([$boutiqueId]); else $st2->execute();
        while ($r = $st2->fetch(PDO::FETCH_ASSOC)) $recentPoints[] = $r;
        $data['recent_points_history'] = $recentPoints;
    } catch (Exception $e) {
        $data['recent_points_history'] = [];
    }
    // Ensure timeseries for the last 7 days are present (fill zeros where missing)
    try {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $days[] = date('Y-m-d', strtotime("-{$i} days"));
        }

        // coupon_redemptions_7d -> array of {day,count}
        $red = $data['timeseries']['coupon_redemptions_7d'] ?? [];
        $mapR = [];
        foreach ($red as $r) { $mapR[$r['day']] = (int)($r['count'] ?? $r['cnt'] ?? 0); }
        $filledR = [];
        foreach ($days as $d) { $filledR[] = ['day'=>$d,'count'=>($mapR[$d] ?? 0)]; }
        $data['timeseries']['coupon_redemptions_7d'] = $filledR;

        // coupon_discount_7d -> array of {day,total}
        $disc = $data['timeseries']['coupon_discount_7d'] ?? [];
        $mapD = [];
        foreach ($disc as $r) { $mapD[$r['day']] = (float)($r['total'] ?? $r['total_recent'] ?? 0); }
        $filledD = [];
        foreach ($days as $d) { $filledD[] = ['day'=>$d,'total'=>($mapD[$d] ?? 0.0)]; }
        $data['timeseries']['coupon_discount_7d'] = $filledD;

        // points 7d (earned/spent)
        $p = $data['points']['7d'] ?? [];
        $mapP = [];
        foreach ($p as $r) { $mapP[$r['day']] = ['earned'=>(int)($r['earned']??0),'spent'=>(int)($r['spent']??0)]; }
        $filledP = [];
        foreach ($days as $d) { $filledP[] = ['day'=>$d,'earned'=>($mapP[$d]['earned'] ?? 0),'spent'=>($mapP[$d]['spent'] ?? 0)]; }
        $data['points']['7d'] = $filledP;
    } catch (Exception $e) {
        // ignore
    }

    // Small debug info to help frontend diagnostics
    $data['debug'] = [
        'coupons_count' => isset($coupons) ? count($coupons) : 0,
        'recent_usage_count' => isset($recent) ? count($recent) : 0,
        'timeseries_redemptions_length' => isset($data['timeseries']['coupon_redemptions_7d']) ? count($data['timeseries']['coupon_redemptions_7d']) : 0,
        'timeseries_discount_length' => isset($data['timeseries']['coupon_discount_7d']) ? count($data['timeseries']['coupon_discount_7d']) : 0
    ];

    $json = json_encode($data);
    // ensure tmp dir exists
    @mkdir(__DIR__ . '/tmp', 0755, true);
    @file_put_contents($cacheFile, $json);
    echo $json;
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}

?>
