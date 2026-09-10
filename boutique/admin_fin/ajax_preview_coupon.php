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

    // CSRF protection: accept token via POST param '_csrf' or header 'X-CSRF-Token'
    include __DIR__ . '/inc/CSRF_Protect.php';
    $csrf = new CSRF_Protect();
    $clientToken = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!$csrf->isTokenValid($clientToken)) {
        echo json_encode(['success' => false, 'message' => 'CSRF token invalide']);
        exit;
    }

    $coupon_code = isset($_REQUEST['coupon_code']) ? trim($_REQUEST['coupon_code']) : '';
    $b_id = isset($_REQUEST['boutique_id']) ? (int)$_REQUEST['boutique_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : null);
    $subtotal = isset($_REQUEST['subtotal']) ? (float)$_REQUEST['subtotal'] : null;

    if (!$coupon_code) {
        echo json_encode(['success' => false, 'message' => 'coupon_code manquant']);
        exit;
    }

    // ownership check: allow preview only to boutique owner or admin
    if (!$sessionIsAdmin) {
        // quick pass if owner param provided in URL matches session user
        $ownerParams = [$_REQUEST['proprietaire'] ?? null, $_REQUEST['owner'] ?? null, $_REQUEST['id'] ?? null];
        foreach ($ownerParams as $op) { if ($op !== null && (int)$op === (int)$sessionUserId) { $ownerOk = true; break; } }
        if (empty($ownerOk)) {
            // check boutique row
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
                    if (is_numeric($val) && (int)$val === (int)$sessionUserId) { $ownerOk = true; break; }
                    if (is_string($val) && (string)$val === (string)$sessionUserId) { $ownerOk = true; break; }
                }
            }
            if (empty($ownerOk)) { echo json_encode(['success' => false, 'message' => 'Accès refusé']); exit; }
        }
    }

    // Find coupon applicable either globally or to this boutique
    $sql = "SELECT * FROM tbl_coupons WHERE coupon_code = :code AND is_active = 1 AND (boutique_id IS NULL" . ($b_id ? " OR boutique_id = :b_id)" : ")");
    $stmt = $pdo->prepare($sql);
    $params = ['code' => $coupon_code];
    if ($b_id) $params['b_id'] = $b_id;
    $stmt->execute($params);
    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$coupon) {
        echo json_encode(['success' => false, 'message' => 'Coupon non trouvé ou inactif']);
        exit;
    }

    // Check dates
    if (!empty($coupon['valid_from']) && strtotime($coupon['valid_from']) > time()) {
        echo json_encode(['success' => false, 'message' => 'Coupon pas encore valide']);
        exit;
    }
    if (!empty($coupon['valid_until']) && strtotime($coupon['valid_until']) < time()) {
        echo json_encode(['success' => false, 'message' => 'Coupon expiré']);
        exit;
    }

    if ($subtotal === null) {
        // try to get from boutique_subtotals if provided
        if (!empty($_REQUEST['boutique_subtotals'])) {
            $payload = json_decode($_REQUEST['boutique_subtotals'], true);
            if (is_array($payload)) {
                foreach ($payload as $p) {
                    if (isset($p['id']) && (int)$p['id'] === (int)$b_id) {
                        $subtotal = (float)$p['subtotal'];
                        break;
                    }
                }
            }
        }
    }

    if ($subtotal === null) {
        echo json_encode(['success' => false, 'message' => 'subtotal introuvable pour la boutique']);
        exit;
    }

    // Check min_purchase
    $min_purchase = (float)$coupon['min_purchase'];
    if ($subtotal < $min_purchase) {
        echo json_encode(['success' => false, 'message' => 'Montant minimum non atteint', 'meta' => ['min_purchase' => $min_purchase, 'subtotal' => $subtotal]]);
        exit;
    }

    $discount = 0.0;
    $type = $coupon['coupon_type'];
    $value = (float)$coupon['discount_value'];
    $max_discount = isset($coupon['max_discount']) ? (float)$coupon['max_discount'] : null;

    if ($type === 'percentage' || $type === 'percent') {
        $discount = $subtotal * ($value / 100.0);
    } elseif ($type === 'fixed') {
        $discount = $value;
    } elseif ($type === 'free_shipping') {
        $discount = 0.0; // preview should mark free shipping separately
    } else {
        // fallback treat as fixed
        $discount = $value;
    }

    if ($max_discount !== null && $discount > $max_discount) {
        $discount = $max_discount;
    }

    // ensure discount does not exceed subtotal
    if ($discount > $subtotal) $discount = $subtotal;

    echo json_encode([
        'success' => true,
        'coupon' => [
            'id' => $coupon['id'],
            'code' => $coupon['coupon_code'],
            'type' => $type,
            'value' => $value,
            'max_discount' => $max_discount
        ],
        'subtotal' => $subtotal,
        'discount' => round($discount,2)
    ]);

} catch (Exception $e) {
    error_log('ajax_preview_coupon error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

?>
