<?php
// ajax_apply_coupon.php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';
require_once __DIR__ . '/includes/CouponManager.php';

// Buffer cleaning
if (ob_get_level()) ob_end_clean();
ob_start();

$code = trim($_POST['coupon_code'] ?? '');
$subtotal = floatval($_POST['subtotal'] ?? 0);
$boutiqueId = isset($_POST['boutique_id']) && $_POST['boutique_id'] !== '' ? (int)$_POST['boutique_id'] : null;
$boutique_subtotals = [];
if (!empty($_POST['boutique_subtotals'])) {
    $bs = json_decode($_POST['boutique_subtotals'], true);
    if (is_array($bs)) {
        foreach ($bs as $k => $v) {
            // normalize values
            $amt = floatval($v);
            if ($amt > 0) $boutique_subtotals[strval($k)] = round($amt, 2);
        }
    }
}
$customerId = $_SESSION['customer']['cust_id'] ?? null;

if ($code === '') {
    echo json_encode(['success' => false, 'error' => 'Code manquant']);
    exit;
}
if ($subtotal <= 0) {
    echo json_encode(['success' => false, 'error' => 'Montant invalide']);
    exit;
}

try {
    $cMgr = new CouponManager($pdo);
    // Build cart items array for preview: prefer boutique_subtotals if provided
    $cartItems = [];
    if (!empty($boutique_subtotals)) {
        foreach ($boutique_subtotals as $boutiqueName => $amt) {
            $cartItems[] = ['p_id' => 0, 'category_id' => null, 'boutique' => $boutiqueName, 'subtotal' => $amt];
        }
    } else {
        $cartItems[] = ['p_id' => 0, 'category_id' => null, 'boutique' => $boutiqueId, 'subtotal' => $subtotal];
    }
    $preview = $cMgr->previewCoupon($code, $cartItems, $customerId);
    if (!$preview['ok']) {
        // Prepare failure response with helpful debug info (matched count and applicable subtotal)
        $resp = ['success' => false, 'error' => $preview['error']];
        if (!empty($preview['min_remaining'])) $resp['min_remaining'] = $preview['min_remaining'];
        if (!empty($preview['meta'])) $resp['meta'] = $preview['meta'];
        // matched_items may be large; expose count and applicable_subtotal for debugging
        if (isset($preview['matched_items']) && is_array($preview['matched_items'])) {
            $resp['matched_count'] = count($preview['matched_items']);
        }
        if (!empty($preview['meta']['applicable_subtotal'])) {
            $resp['applicable_subtotal'] = $preview['meta']['applicable_subtotal'];
        }
        // Server-side logging to help diagnose mismatches without exposing internals publicly
        error_log('ajax_apply_coupon preview failed: ' . json_encode([ 'code'=>$code, 'customerId'=>$customerId, 'subtotal'=>$subtotal, 'boutique_subtotals'=>($_POST['boutique_subtotals'] ?? null), 'preview_error'=>$preview['error'], 'applicable_subtotal'=>$preview['meta']['applicable_subtotal'] ?? null ]));
        echo json_encode($resp);
        exit;
    }

    $_SESSION['applied_coupon_preview'] = [
        'coupon_id' => $preview['coupon']['id'] ?? null,
        'coupon_code' => $preview['coupon']['coupon_code'] ?? $code,
        'discount' => $preview['discount'],
        'meta' => $preview['meta'] ?? []
    ];

    echo json_encode(['success' => true, 'discount' => number_format($preview['discount'],2,'.',''), 'coupon_code' => $preview['coupon']['coupon_code'] ?? $code, 'meta' => $preview['meta']]);
    exit;

} catch (Exception $e) {
    error_log('ajax_apply_coupon error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    exit;
}
