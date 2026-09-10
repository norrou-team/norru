<?php
header('Content-Type: application/json; charset=utf-8');
 $boutiqueId = isset($_GET['boutique_id']) ? $_GET['boutique_id'] : null; // can be id or name
 $boutiqueName = isset($_GET['boutique_name']) ? trim($_GET['boutique_name']) : null;
 $limit = isset($_GET['limit']) ? min(500,(int)$_GET['limit']) : 200;

$dbhost = 'localhost'; $dbname = 'kimrah'; $dbuser = 'root'; $dbpass = '';
try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>'DB connection failed: '.$e->getMessage()]);
    exit;
}

    try {
        // Fetch recent orders for the boutique with coupon and points aggregates
        $orders = [];

        // Determine how to filter payments: accept boutique_name param, otherwise resolve boutique_id to a name or use boutique_id column if exists
        $paymentFilterSql = '1=1';
        $params = [];

        // If explicit boutique_name provided, use it
        if (!empty($boutiqueName)) {
            $paymentFilterSql = 'p.nom_boutique = ?';
            $params[] = $boutiqueName;
        } else if (!empty($boutiqueId)) {
            // If numeric-looking, try to treat as id first
            $isNumeric = is_numeric($boutiqueId);

            // Check whether payment table has boutique_id column
            $colCheck = $pdo->query("SHOW COLUMNS FROM tbl_payment_boutique LIKE 'boutique_id'")->fetchAll();
            if (!empty($colCheck) && $isNumeric) {
                $paymentFilterSql = 'p.boutique_id = ?';
                $params[] = (int)$boutiqueId;
            } else if ($isNumeric) {
                // resolve id -> name from tbl_boutiques if possible
                $bn = $pdo->prepare('SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
                $bn->execute([(int)$boutiqueId]);
                $rowbn = $bn->fetch(PDO::FETCH_ASSOC);
                if ($rowbn && !empty($rowbn['nom_boutique'])) {
                    $paymentFilterSql = 'p.nom_boutique = ?';
                    $params[] = $rowbn['nom_boutique'];
                } else {
                    // fallback: treat the provided value as a boutique name string
                    $paymentFilterSql = 'p.nom_boutique = ?';
                    $params[] = (string)$boutiqueId;
                }
            } else {
                // non-numeric boutiqueId: assume it's the boutique name
                $paymentFilterSql = 'p.nom_boutique = ?';
                $params[] = (string)$boutiqueId;
            }
        }

        // MySQL doesn't accept quoted LIMIT parameters reliably across drivers; inline the sanitized integer limit
        $safeLimit = (int)$limit;
        $sql = "SELECT p.id as order_id, p.payment_date, p.paid_amount, p.payment_status, p.shipping_status, p.nom_boutique, p.customer_id, p.customer_name, p.customer_email, p.txnid, p.payment_method, p.tracking_number, p.payment_id
            FROM tbl_payment_boutique p
            WHERE {$paymentFilterSql}
            ORDER BY p.payment_date DESC
            LIMIT " . $safeLimit;

        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        // Pre-fetch coupon usage aggregated by order
        $cuMap = [];
        $cuQ = $pdo->query("SELECT u.order_id, GROUP_CONCAT(DISTINCT c.code SEPARATOR ', ') AS codes, SUM(u.discount_applied) AS total_discount FROM tbl_coupon_usage u LEFT JOIN tbl_coupons c ON c.id = u.coupon_id GROUP BY u.order_id");
        while ($r = $cuQ->fetch(PDO::FETCH_ASSOC)) { $cuMap[$r['order_id']] = $r; }

        // Pre-fetch points aggregated by order
        $ptMap = [];
        $ptQ = $pdo->query("SELECT order_id, SUM(CASE WHEN change_type='earn' THEN points ELSE 0 END) AS points_earned, SUM(CASE WHEN change_type='use' THEN points ELSE 0 END) AS points_spent FROM tbl_points_history GROUP BY order_id");
        while ($r = $ptQ->fetch(PDO::FETCH_ASSOC)) { $ptMap[$r['order_id']] = $r; }

        foreach ($rows as $r) {
            $oid = $r['order_id'];
            $cud = $cuMap[$oid] ?? null;
            $ptd = $ptMap[$oid] ?? null;

            $orders[] = [
                'order_id' => $oid,
                'payment_date' => $r['payment_date'] ?? null,
                'paid_amount' => isset($r['paid_amount']) ? (float)$r['paid_amount'] : 0.0,
                'payment_status' => $r['payment_status'] ?? null,
                'shipping_status' => $r['shipping_status'] ?? null,
                'customer_id' => $r['customer_id'] ?? null,
                'customer_name' => $r['customer_name'] ?? null,
                'customer_email' => $r['customer_email'] ?? null,
                'txnid' => $r['txnid'] ?? null,
                'payment_method' => $r['payment_method'] ?? null,
                'tracking_number' => $r['tracking_number'] ?? null,
                'payment_id' => $r['payment_id'] ?? null,
                'boutique' => $r['nom_boutique'] ?? null,
                'coupon_codes' => $cud['codes'] ?? null,
                'discount_total' => isset($cud['total_discount']) ? (float)$cud['total_discount'] : 0.0,
                'points_earned' => isset($ptd['points_earned']) ? (int)$ptd['points_earned'] : 0,
                'points_spent' => isset($ptd['points_spent']) ? (int)$ptd['points_spent'] : 0,
            ];
        }
    } catch (Exception $e) {
        echo json_encode(['success'=>false,'error'=>'orders_fetch_error: '.$e->getMessage()]);
        exit;
    }

    echo json_encode(['success'=>true,'boutique_id'=>$boutiqueId,'count'=>count($orders),'orders'=>$orders,'generated_at'=>date('c')]);


?>
