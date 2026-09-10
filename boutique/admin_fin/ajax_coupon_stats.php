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
    if (!empty($_REQUEST['boutique_id'])) {
        $b_id = (int)$_REQUEST['boutique_id'];
    } elseif (!empty($_GET['id'])) {
        $b_id = (int)$_GET['id'];
    }

    if (!$b_id) {
        echo json_encode(['success' => false, 'message' => 'boutique_id manquant']);
        exit;
    }

    // ownership check: allow if session user is boutique owner or admin
    if (!$sessionIsAdmin) {
        // Quick allow: if dashboard passed owner/proprietaire/id param matching session user
        $ownerParams = [
            $_REQUEST['proprietaire'] ?? null,
            $_REQUEST['owner'] ?? null,
            $_REQUEST['owner_id'] ?? null,
            $_REQUEST['id'] ?? null
        ];
        foreach ($ownerParams as $op) {
            if ($op !== null && (int)$op === (int)$sessionUserId) {
                $ownerOk = true;
                break;
            }
        }
        if (empty($ownerOk)) {
            // Fetch boutique row and try to detect owner columns or any field matching session id
            if ($b_id) {
                $stmtOwner = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ? LIMIT 1");
                $stmtOwner->execute([$b_id]);
            } elseif (!empty($_REQUEST['boutique'])) {
                $stmtOwner = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1");
                $stmtOwner->execute([$_REQUEST['boutique']]);
            } else {
                $stmtOwner = null;
            }
            $bout = $stmtOwner ? $stmtOwner->fetch(PDO::FETCH_ASSOC) : null;
            $ownerOk = false;
            if ($bout && $sessionUserId) {
                foreach ($bout as $col => $val) {
                    if ($val === null) continue;
                    // numeric match
                    if (is_numeric($val) && (int)$val === (int)$sessionUserId) { $ownerOk = true; break; }
                    // string match for common patterns
                    if (is_string($val) && strlen(trim($val)) > 0 && ((string)$val === (string)$sessionUserId)) { $ownerOk = true; break; }
                }
            }
            if (empty($ownerOk)) {
                echo json_encode(['success' => false, 'message' => 'Accès refusé']);
                exit;
            }
        }
    }

    // Fetch coupons (boutique-specific + global)
    $sql = "SELECT c.id, c.coupon_code, c.coupon_type, c.discount_value, c.min_purchase, c.max_uses, c.uses_count,
                   IFNULL(SUM(u.discount_amount),0) AS total_discount_given, IFNULL(COUNT(u.id),0) AS usage_count
            FROM tbl_coupons c
            LEFT JOIN tbl_coupon_usage u ON u.coupon_id = c.id AND u.boutique_id = :b_id
            WHERE (c.boutique_id = :b_id OR c.boutique_id IS NULL)
            GROUP BY c.id
            ORDER BY c.created_at DESC
            LIMIT 200";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['b_id' => $b_id]);
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Loyalty summary
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_loyalty_points WHERE boutique_id = ?");
    $stmt->execute([$b_id]);
    $loyalty_customers = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT IFNULL(SUM(points),0) FROM tbl_loyalty_transactions WHERE boutique_id = ? AND transaction_type = 'earn'");
    $stmt->execute([$b_id]);
    $points_earned = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT IFNULL(SUM(points),0) FROM tbl_loyalty_transactions WHERE boutique_id = ? AND transaction_type = 'spend'");
    $stmt->execute([$b_id]);
    $points_spent = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'coupons' => $coupons,
        'loyalty' => [
            'customers' => $loyalty_customers,
            'points_earned' => $points_earned,
            'points_spent' => $points_spent
        ]
    ]);
} catch (Exception $e) {
    error_log('ajax_coupon_stats error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

?>
