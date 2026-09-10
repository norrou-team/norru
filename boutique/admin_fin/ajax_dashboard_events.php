<?php
header('Content-Type: application/json; charset=utf-8');
try {
    $dbhost = 'localhost';
    $dbname = 'kimrah';
    $dbuser = 'root';
    $dbpass = '';
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    session_start();
    $sessionUserId = $_SESSION['customer']['cust_id'] ?? null;
    $sessionIsAdmin = $_SESSION['customer']['is_admin'] ?? $_SESSION['is_admin'] ?? false;

    $b_id = null;
    $boutique_name = null;
    if (!empty($_REQUEST['boutique_id'])) {
        $b_id = (int)$_REQUEST['boutique_id'];
    }
    if (empty($b_id) && !empty($_REQUEST['boutique'])) {
        $boutique_name = trim($_REQUEST['boutique']);
    }

    if (!$b_id && !$boutique_name) {
        echo json_encode(['success' => false, 'message' => 'boutique parameter missing']);
        exit;
    }

    // ownership check: allow only boutique owner or admin
    if (!$sessionIsAdmin) {
        // quick check: allow if owner id passed in URL matches session
        $ownerParams = [$_REQUEST['proprietaire'] ?? null, $_REQUEST['owner'] ?? null, $_REQUEST['id'] ?? null];
        foreach ($ownerParams as $op) { if ($op !== null && (int)$op === (int)$sessionUserId) { $ownerOk = true; break; } }
        if (empty($ownerOk)) {
            if ($b_id) {
                $stmtOwner = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ? LIMIT 1");
                $stmtOwner->execute([$b_id]);
            } else {
                $stmtOwner = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1");
                $stmtOwner->execute([$boutique_name]);
            }
            $bout = $stmtOwner->fetch(PDO::FETCH_ASSOC);
            $ownerOk = false;
            if ($bout && $sessionUserId) {
                foreach ($bout as $col => $val) {
                    if ($val === null) continue;
                    if (is_numeric($val) && (int)$val === (int)$sessionUserId) { $ownerOk = true; break; }
                    if (is_string($val) && (string)$val === (string)$sessionUserId) { $ownerOk = true; break; }
                }
            }
            if (empty($ownerOk)) { echo json_encode(['success' => false, 'message' => 'Accès refusé']); exit; }
        }
    }

    // recent orders (tbl_payment_boutique)
    if ($b_id) {
        $stmt = $pdo->prepare("SELECT id, order_id, paid_amount, payment_date, payment_status, shipping_status FROM tbl_payment_boutique WHERE boutique_id = ? ORDER BY payment_date DESC LIMIT 10");
        $stmt->execute([$b_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id, order_id, paid_amount, payment_date, payment_status, shipping_status FROM tbl_payment_boutique WHERE nom_boutique = ? ORDER BY payment_date DESC LIMIT 10");
        $stmt->execute([$boutique_name]);
    }
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // recent coupon usage
    if ($b_id) {
        $stmt = $pdo->prepare("SELECT u.id, u.coupon_id, c.coupon_code, u.discount_amount, u.order_id, u.used_at FROM tbl_coupon_usage u LEFT JOIN tbl_coupons c ON c.id = u.coupon_id WHERE u.boutique_id = ? ORDER BY u.used_at DESC LIMIT 10");
        $stmt->execute([$b_id]);
    } else {
        $stmt = $pdo->prepare("SELECT u.id, u.coupon_id, c.coupon_code, u.discount_amount, u.order_id, u.used_at FROM tbl_coupon_usage u LEFT JOIN tbl_coupons c ON c.id = u.coupon_id WHERE u.boutique_id = (SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1) ORDER BY u.used_at DESC LIMIT 10");
        $stmt->execute([$boutique_name]);
    }
    $recent_coupon_usage = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // recent loyalty transactions
    if ($b_id) {
        $stmt = $pdo->prepare("SELECT id, customer_id, points, transaction_type, description, created_at FROM tbl_loyalty_transactions WHERE boutique_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$b_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id, customer_id, points, transaction_type, description, created_at FROM tbl_loyalty_transactions WHERE boutique_id = (SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1) ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$boutique_name]);
    }
    $recent_loyalty = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'recent_orders' => $recent_orders,
        'recent_coupon_usage' => $recent_coupon_usage,
        'recent_loyalty' => $recent_loyalty
    ]);

} catch (Exception $e) {
    error_log('ajax_dashboard_events error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

?>
