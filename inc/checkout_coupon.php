<?php
// Checkout helpers: select best coupon, prevent stacking, record usage
function get_valid_coupons_for_cart(PDO $pdo, int $boutiqueId, array $cartProducts, int $userId = 0){
    // Very simplified: return coupons active for boutique and within date range
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('SELECT * FROM tbl_coupons WHERE boutique_id = ? AND status = 1 AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?)');
    $stmt->execute([$boutiqueId, $now, $now]);
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Additional filtering (usage limits, target group, min order) can be applied here
    return $coupons;
}

function compute_coupon_discount(array $coupon, array $cart){
    // coupon: discount_type, discount_value, max_discount, apply_on (assume stored or derive), product ties
    $discount = 0.0;
    if ($coupon['discount_type'] === 'percentage'){
        $sum = 0; foreach($cart as $item) $sum += $item['price'] * $item['qty'];
        $discount = ($coupon['discount_value']/100.0) * $sum;
    } else {
        // fixed discount applied once or per item depending on business rules (assume once)
        $discount = floatval($coupon['discount_value']);
    }
    if (!empty($coupon['max_discount'])) $discount = min($discount, floatval($coupon['max_discount']));
    return max(0, $discount);
}

function choose_best_coupon(PDO $pdo, int $boutiqueId, array $cart, int $userId = 0){
    $candidates = get_valid_coupons_for_cart($pdo, $boutiqueId, $cart, $userId);
    $best = null; $bestValue = 0;
    foreach ($candidates as $c){
        $val = compute_coupon_discount($c, $cart);
        if ($val > $bestValue){ $bestValue = $val; $best = $c; }
    }
    return ['coupon'=>$best,'value'=>$bestValue];
}

function apply_and_record_coupon(PDO $pdo, $coupon, $userId, $orderId){
    if (!$coupon) return false;
    // record usage
    require_once __DIR__ . '/coupon_helpers.php';
    ensure_coupon_usage_table($pdo);
    record_coupon_usage($pdo, (int)$coupon['id'], $userId ?: null, $orderId ?: null, $_SERVER['REMOTE_ADDR'] ?? null, 'applied at checkout');
    // decrement usage_limit if not null
    if (!empty($coupon['usage_limit'])){
        $stmt = $pdo->prepare('UPDATE tbl_coupons SET usage_limit = usage_limit - 1 WHERE id = ? AND usage_limit > 0');
        $stmt->execute([(int)$coupon['id']]);
    }
    return true;
}
