<?php
// partials/premium_offer.php
// Système "Premium Offer" réutilisable.
// - Utilise $pdo si disponible pour récupérer client réel et coupon.
// - Tombe en fallback sûr si la BD n'est pas disponible.
// - Produit HTML avec IDs/éléments attendus par le JS défensif ci-dessous.

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// DEBUG flag local — activer pour voir diagnostics côté HTML (false en prod)
$DEBUG_PREMIUM = defined('PREMIUM_DEBUG') ? PREMIUM_DEBUG : false;

// Helper: sanitize output (guarded to avoid redeclare)
if (!function_exists('e')) {
    function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

// 1) Essayer de récupérer le client réel via $pdo si disponible
$customer = null;
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        if (isset($_SESSION['customer']['cust_id'])) {
            $stmt = $pdo->prepare('SELECT cust_id, cust_name, birthday FROM tbl_customer WHERE cust_id = ? LIMIT 1');
            $stmt->execute([ (int)$_SESSION['customer']['cust_id'] ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $customer = [
                    'cust_id' => $row['cust_id'],
                    'name' => $row['cust_name'] ?? '',
                    'birthday' => $row['birthday'] ?? null
                    
                ];
            }
        }
    } catch (Exception $ex) {
        // Ignore DB error and fallback to session-only
        if ($DEBUG_PREMIUM) echo "<!-- premium: customer lookup error: " . e($ex->getMessage()) . " -->\n";
    }
}

// Fallback to session if DB lookup failed
if (!is_array($customer) && isset($_SESSION['customer'])) {
    $customer = [
        'cust_id' => $_SESSION['customer']['cust_id'] ?? null,
        'name' => $_SESSION['customer']['cust_name'] ?? 'Client',
        'birthday' => $_SESSION['customer']['birthday'] ?? null
    ];
}

// Determine connection state
$isConnected = is_array($customer) && !empty($customer['cust_id']);

// 2) Determine client type (priority: birthday)
$client_type = 'visitor';
if ($isConnected) {
    $today = new DateTimeImmutable('now');
    $birthdayType = false;
    if (!empty($customer['birthday'])) {
        $b = DateTimeImmutable::createFromFormat('Y-m-d', $customer['birthday']);
        if ($b !== false && $b->format('m-d') === $today->format('m-d')) {
            $birthdayType = true;
        }
    }
    if ($birthdayType) {
        $client_type = 'birthday';
    } else {
        $client_type = $customer['type'] ?? 'regular';
    }
}

// 3) Identify current product id if passed in scope
// Prefer $product_id or $p_id or GET['id'] — keep compatibility
$product_id = null;
if (isset($product_id) && $product_id) {
    $product_id = (int)$product_id;
} elseif (isset($p_id) && $p_id) {
    $product_id = (int)$p_id;
} elseif (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
}

// 4) Coupon lookup: try robust approaches using $pdo if possible
$coupon = null; // array: discount, points, end

if (isset($pdo) && $pdo instanceof PDO && $product_id) {
    try {
        // Attempt 1: find active coupon directly linked to product via tbl_coupon_products
        $sql = "SELECT c.id, c.boutique_id, c.code, c.discount_type, c.discount_value, c.min_order_amount, c.max_discount, c.start_date, c.end_date, c.is_automatic, c.is_global, c.usage_limit, c.used_count, c.per_user_limit, c.target_group, c.status, c.created_at, c.description
                FROM tbl_coupons c
                JOIN tbl_coupon_products cp ON cp.coupon_id = c.id
                WHERE cp.product_id = ? AND (c.status IS NULL OR c.status = 1)
                AND (c.end_date IS NULL OR DATE(c.end_date) >= CURDATE())
                ORDER BY c.created_at DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$product_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $coupon = [
                'id' => $row['id'],
                'boutique_id' => $row['boutique_id'] ?? null,
                'code' => $row['code'] ?? null,
                'discount_type' => $row['discount_type'] ?? null,
                'discount_value' => isset($row['discount_value']) ? (float)$row['discount_value'] : 0.0,
                'min_order_amount' => isset($row['min_order_amount']) ? (float)$row['min_order_amount'] : null,
                'max_discount' => isset($row['max_discount']) ? (float)$row['max_discount'] : null,
                'start_date' => $row['start_date'] ?? null,
                'end' => $row['end_date'] ?? null,
                'is_automatic' => !empty($row['is_automatic']) ? (int)$row['is_automatic'] : 0,
                'is_global' => !empty($row['is_global']) ? (int)$row['is_global'] : 0,
                'usage_limit' => isset($row['usage_limit']) ? (int)$row['usage_limit'] : null,
                'used_count' => isset($row['used_count']) ? (int)$row['used_count'] : 0,
                'per_user_limit' => isset($row['per_user_limit']) ? (int)$row['per_user_limit'] : null,
                'target_group' => $row['target_group'] ?? 'all',
                'status' => isset($row['status']) ? (int)$row['status'] : 1,
                'description' => $row['description'] ?? null,
            ];
        }
    } catch (Throwable $ex1) {
        if ($DEBUG_PREMIUM) echo "<!-- premium: coupon lookup error1: " . e($ex1->getMessage()) . " -->\n";
        // try other fallback queries below
    }

    if (!$coupon) {
        try {
            // Attempt 2: find coupon by boutique of the product (if product table accessible)
            $stmt = $pdo->prepare('SELECT nom_boutique, boutique_id FROM tbl_product WHERE p_id = ? LIMIT 1');
            $stmt->execute([$product_id]);
            $prod = $stmt->fetch(PDO::FETCH_ASSOC);
            $boutiqueName = $prod['nom_boutique'] ?? null;
            $boutiqueId = $prod['boutique_id'] ?? null;
            if ($boutiqueName || $boutiqueId) {
                $sql2 = "SELECT id, boutique_id, code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, is_automatic, is_global, usage_limit, used_count, per_user_limit, target_group, status, created_at, description FROM tbl_coupons WHERE ((boutique_id = ?)
                         OR (nom_boutique = ?) OR (boutique_name = ?) OR (boutique = ?)) AND (status IS NULL OR status = 1) AND (end_date IS NULL OR DATE(end_date) >= CURDATE()) ORDER BY created_at DESC LIMIT 1";
                $stmt = $pdo->prepare($sql2);
                $stmt->execute([$boutiqueId, $boutiqueName, $boutiqueName, $boutiqueName]);
                $row2 = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row2) {
                    $coupon = [
                        'id' => $row2['id'],
                        'boutique_id' => $row2['boutique_id'] ?? null,
                        'code' => $row2['code'] ?? null,
                        'discount_type' => $row2['discount_type'] ?? null,
                        'discount_value' => isset($row2['discount_value']) ? (float)$row2['discount_value'] : 0.0,
                        'min_order_amount' => isset($row2['min_order_amount']) ? (float)$row2['min_order_amount'] : null,
                        'max_discount' => isset($row2['max_discount']) ? (float)$row2['max_discount'] : null,
                        'start_date' => $row2['start_date'] ?? null,
                        'end' => $row2['end_date'] ?? null,
                        'is_automatic' => !empty($row2['is_automatic']) ? (int)$row2['is_automatic'] : 0,
                        'is_global' => !empty($row2['is_global']) ? (int)$row2['is_global'] : 0,
                        'usage_limit' => isset($row2['usage_limit']) ? (int)$row2['usage_limit'] : null,
                        'used_count' => isset($row2['used_count']) ? (int)$row2['used_count'] : 0,
                        'per_user_limit' => isset($row2['per_user_limit']) ? (int)$row2['per_user_limit'] : null,
                        'target_group' => $row2['target_group'] ?? 'all',
                        'status' => isset($row2['status']) ? (int)$row2['status'] : 1,
                        'description' => $row2['description'] ?? null,
                    ];
                }
            }
        } catch (Throwable $ex2) {
            if ($DEBUG_PREMIUM) echo "<!-- premium: coupon lookup error2: " . e($ex2->getMessage()) . " -->\n";
        }
    }
}

// 5) If we still don't have a coupon, fallback to simulated rules to avoid empty UI
if (!$coupon) {
    // Basic safe defaults per client type
    $defaults = [
        'new' => ['discount'=>15, 'points'=>30, 'end'=>'2025-12-31'],
        'follower' => ['discount'=>12, 'points'=>18, 'end'=>'2025-12-25'],
        'birthday' => ['discount'=>20, 'points'=>50, 'end'=>date('Y-m-d')],
        'regular' => ['discount'=>5, 'points'=>5, 'end'=>'2025-12-20'],
        'visitor' => ['discount'=>0, 'points'=>0, 'end'=>null]
    ];
    $coupon = $defaults[$client_type] ?? $defaults['visitor'];
}

$coupon['discount'] = 0.0; // normalized numeric value for UI (percentage or fixed depending on type)
$coupon['discount_type'] = $coupon['discount_type'] ?? null;
$coupon['discount_value'] = isset($coupon['discount_value']) ? (float)$coupon['discount_value'] : 0.0;
$coupon['points'] = isset($coupon['points']) ? (int)$coupon['points'] : 0;
$coupon['end'] = isset($coupon['end']) && $coupon['end'] ? date('Y-m-d', strtotime($coupon['end'])) : null;
// prepare a normalized 'discount' numeric used by existing UI: for percentage, use value; for fixed use absolute value
if (!empty($coupon['discount_type']) && $coupon['discount_value'] > 0) {
    if (in_array(strtolower($coupon['discount_type']), ['percent','percentage','%'])) {
        $coupon['discount'] = (float)$coupon['discount_value'];
    } else {
        // fixed amount (currency)
        $coupon['discount'] = (float)$coupon['discount_value'];
    }
} else {
    $coupon['discount'] = 0.0;
}

$showBadge = false; // will compute after validating rules

// ---------------------------
// Rule validation helpers
// ---------------------------
if (!function_exists('getProductBoutique')) {
    function getProductBoutique($pdo, $product_id){
        try{
            $stmt = $pdo->prepare('SELECT nom_boutique, boutique_id FROM tbl_product WHERE p_id = ? LIMIT 1');
            $stmt->execute([$product_id]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            return $r ?: null;
        }catch(Throwable $e){ return null; }
    }
}

if (!function_exists('getProductPrice')) {
    function getProductPrice($pdo, $product_id){
        try{
            $stmt = $pdo->prepare('SELECT * FROM tbl_product WHERE p_id = ? LIMIT 1');
            $stmt->execute([$product_id]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if(!$p) return null;
            $priceCandidates = ['price','p_price','amount','price_regular','p_old_price','old_price','price_before','original_price','price_ht'];
            foreach($priceCandidates as $c){ if(isset($p[$c]) && is_numeric($p[$c])) return (float)$p[$c]; }
            return null;
        }catch(Throwable $e){ return null; }
    }
}

if (!function_exists('isFollower')) {
    function isFollower($pdo, $cust_id, $boutique_identifier){
        if(!$cust_id) return false;
        try{
            // if numeric boutique identifier, check directly against id_following
            if(is_numeric($boutique_identifier)){
                $stmt = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
                $stmt->execute([$cust_id, (int)$boutique_identifier]);
                if($stmt->fetch()) return true;
                return false;
            }

            // otherwise try to resolve boutique name -> boutique_id via tbl_product
            if(is_string($boutique_identifier) && $boutique_identifier !== ''){
                $stmt = $pdo->prepare('SELECT boutique_id FROM tbl_product WHERE nom_boutique = ? LIMIT 1');
                $stmt->execute([$boutique_identifier]);
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                if($r && isset($r['boutique_id']) && $r['boutique_id'] !== null){
                    $bid = $r['boutique_id'];
                    $stmt2 = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
                    $stmt2->execute([$cust_id, (int)$bid]);
                    if($stmt2->fetch()) return true;
                }

                // fallback: some installations store the boutique identifier (id_following) as the boutique name/string
                // try a direct match on follow.id_following = nom_boutique
                try{
                    $stmt3 = $pdo->prepare('SELECT 1 FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1');
                    $stmt3->execute([$cust_id, $boutique_identifier]);
                    if($stmt3->fetch()) return true;
                }catch(Throwable $e){ /* ignore and continue */ }
            }
            return false;
        }catch(Throwable $e){ return false; }
    }
}

if (!function_exists('customerOrderCount')) {
    function customerOrderCount($pdo, $cust_id){
        if(!$cust_id) return 0;
        try{
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM tbl_order WHERE cust_id = ?');
            $stmt->execute([$cust_id]);
            return (int)$stmt->fetchColumn();
        }catch(Throwable $e){ return 0; }
    }
}

if (!function_exists('isNewCustomer')) {
    /**
     * Determine whether a customer should be considered "new".
     * Checks both `tbl_payment_boutique` (customer_id) and `tbl_order` (user_id).
     * Returns true when no paid/recorded payments/orders exist for the customer.
     */
    function isNewCustomer($pdo, $cust_id){
        if(!$cust_id) return false;
        try{
            // Check payments table for this customer. We consider a payment row with paid_amount>0
            // or payment_status indicating a completed payment as evidence the customer is not new.
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM tbl_payment_boutique WHERE customer_id = ? AND (payment_status IN ("paid","completed") OR paid_amount IS NOT NULL AND paid_amount > 0)');
            $stmt->execute([$cust_id]);
            $payments = (int)$stmt->fetchColumn();

            if($payments > 0) return false;

            // Check orders table (some systems use tbl_order.user_id)
            $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM tbl_order WHERE user_id = ?');
            $stmt2->execute([$cust_id]);
            $orders = (int)$stmt2->fetchColumn();
            if($orders > 0) return false;

            return true;
        }catch(Throwable $e){
            // In case of DB issues, be conservative and return false (not new)
            return false;
        }
    }
}

if (!function_exists('couponUsageByCustomer')) {
    function couponUsageByCustomer($pdo, $coupon_id, $cust_id){
        if(!$coupon_id || !$cust_id) return 0;
        try{
                // count only usages that look like actual uses: used_at set or discount_applied non-zero
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ? AND cust_id = ? AND ((used_at IS NOT NULL AND used_at <> '') OR (discount_applied IS NOT NULL AND discount_applied <> 0))");
                $stmt->execute([$coupon_id, $cust_id]);
                return (int)$stmt->fetchColumn();
        }catch(Throwable $e){ return 0; }
    }
}

if (!function_exists('getCouponProducts')) {
    function getCouponProducts($pdo, $coupon_id){
        try{
            $stmt = $pdo->prepare('SELECT product_id FROM tbl_coupon_products WHERE coupon_id = ?');
            $stmt->execute([$coupon_id]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        }catch(Throwable $e){ return []; }
    }
}

if (!function_exists('couponTotalUsage')) {
    function couponTotalUsage($pdo, $coupon_id){
        try{
                // count only usages that look like actual uses: used_at set or discount_applied non-zero
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ? AND ((used_at IS NOT NULL AND used_at <> '') OR (discount_applied IS NOT NULL AND discount_applied <> 0))");
                $stmt->execute([$coupon_id]);
                return (int)$stmt->fetchColumn();
        }catch(Throwable $e){ return 0; }
    }
}

if (!function_exists('isProductOnPromotion')) {
    function isProductOnPromotion($pdo, $product_id){
        try{
            $stmt = $pdo->prepare('SELECT * FROM tbl_product WHERE p_id = ? LIMIT 1');
            $stmt->execute([$product_id]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            if(!$p) return false;
            // common promotion flags / columns heuristics
            // include French-specific fields used by this project: 'offre_speciale', 'pourcentage_promo'
            $promoFlags = ['is_on_promo','on_promotion','promo_active','p_promo','on_sale','discount_active','offre_speciale'];
            foreach($promoFlags as $f){ if(isset($p[$f]) && ($p[$f] == 1 || $p[$f] === '1' || $p[$f] === true)) return true; }
            // price-based heuristics
            $priceNames = ['price','p_price','amount','price_regular','p_old_price','old_price','price_before','original_price'];
            // include current price names used in this project (p_current_price) and other common promo price fields
            $saleNames = ['sale_price','promo_price','price_promo','discounted_price','p_price_promo','special_price','p_current_price','price_current'];
            $price = null; $sale = null;
            foreach($priceNames as $n){ if(isset($p[$n]) && is_numeric($p[$n])){ $price = (float)$p[$n]; break; } }
            foreach($saleNames as $n){ if(isset($p[$n]) && is_numeric($p[$n])){ $sale = (float)$p[$n]; break; } }
            // project-specific: if an old price and current price fields exist, use them directly
            if(isset($p['p_old_price']) && isset($p['p_current_price']) && is_numeric($p['p_old_price']) && is_numeric($p['p_current_price'])){
                $old = (float)$p['p_old_price'];
                $curr = (float)$p['p_current_price'];
                if($curr < $old) return true;
            }
            // project-specific percentage-based promo
            if(isset($p['pourcentage_promo']) && is_numeric($p['pourcentage_promo']) && (float)$p['pourcentage_promo'] > 0){ return true; }
            if($price !== null && $sale !== null && $sale < $price) return true;
            // fallback: percent or discount column
            if(isset($p['discount_percent']) && (float)$p['discount_percent'] > 0) return true;
            // also consider pourcentage_promo if present as fallback
            if(isset($p['pourcentage_promo']) && is_numeric($p['pourcentage_promo']) && (float)$p['pourcentage_promo'] > 0) return true;
            return false;
        }catch(Throwable $e){ return false; }
    }
}

if (!function_exists('customerLastOrderTotal')) {
    function customerLastOrderTotal($pdo, $cust_id){
        if(!$cust_id) return 0;
        try{
            // try several common total columns
            $stmt = $pdo->prepare('SELECT * FROM tbl_order WHERE cust_id = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$cust_id]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if(!$r) return 0;
            $colCandidates = ['total','order_total','amount','total_price','grand_total','subtotal'];
            foreach($colCandidates as $c){ if(isset($r[$c]) && is_numeric($r[$c])) return (float)$r[$c]; }
            // try summing line items if present (unlikely) — fallback to 0
            return 0;
        }catch(Throwable $e){ return 0; }
    }
}

    if (!function_exists('validateCouponRules')) {
    function validateCouponRules($pdo, $couponRow, $product_id, $customer){
    $now = new DateTimeImmutable('now');
    if(!$couponRow) return [false, 'no_coupon'];
    // status / active
    if(isset($couponRow['status']) && (int)$couponRow['status'] !== 1){ return [false, 'inactive']; }
    // date range (start_date / end_date)
    if(!empty($couponRow['start_date'])){
        $sd = DateTimeImmutable::createFromFormat('Y-m-d', substr($couponRow['start_date'],0,10));
        if($sd && $sd > $now) return [false, 'not_started'];
    }
    if(!empty($couponRow['end_date'])){
        $ed = DateTimeImmutable::createFromFormat('Y-m-d', substr($couponRow['end_date'],0,10));
        if($ed && $ed < $now) return [false, 'expired'];
    }
    // usage limit (global)
    if(!empty($couponRow['usage_limit']) && (int)$couponRow['usage_limit'] > 0){
        $totalUsed = 0;
        if(isset($couponRow['used_count']) && $couponRow['used_count'] !== null){
            $totalUsed = (int)$couponRow['used_count'];
        } else {
            $totalUsed = couponTotalUsage($pdo, $couponRow['id']);
        }
        if($totalUsed >= (int)$couponRow['usage_limit']) return [false, 'usage_exhausted'];
    }
    // per user limit
    if(!empty($couponRow['per_user_limit']) && $customer && !empty($customer['cust_id'])){
        $used = couponUsageByCustomer($pdo, $couponRow['id'], $customer['cust_id']);
        if($used >= (int)$couponRow['per_user_limit']) return [false, 'per_user_limit_reached'];
    }
    // product-specific restriction
    $products = getCouponProducts($pdo, $couponRow['id']);
    if(count($products) > 0 && $product_id){
        if(!in_array($product_id, $products)) return [false, 'product_not_eligible'];
    }
    // ensure product is not already on promotion
    if($product_id && isProductOnPromotion($pdo, $product_id)) return [false, 'product_on_promo'];

    // boutique matching: if coupon is tied to a boutique and is not global
    if(!empty($couponRow['boutique_id']) && $product_id && empty($couponRow['is_global'])){
        $prod = getProductBoutique($pdo, $product_id);
        $prodBoutiqueId = $prod['boutique_id'] ?? null;
        if($prodBoutiqueId && (string)$prodBoutiqueId !== (string)$couponRow['boutique_id']) return [false, 'boutique_mismatch'];
    }

    // target group verification (support multiple values: CSV/semicolon/whitespace or JSON array)
    $rawTg = $couponRow['target_group'] ?? 'all';
    $groups = [];
    if(is_string($rawTg)){
        $trim = trim($rawTg);
        if($trim === ''){
            $groups = ['all'];
        } else {
            // JSON array like ["all","followers"]
            if(($trim[0] === '[') || ($trim[0] === '{')){
                $decoded = json_decode($trim, true);
                if(is_array($decoded)){
                    $groups = $decoded;
                } else {
                    $groups = preg_split('/[;,\s]+/', $trim);
                }
            } else {
                // split on comma, semicolon or whitespace
                $groups = preg_split('/[;,\s]+/', $trim);
            }
        }
    } elseif(is_array($rawTg)){
        $groups = $rawTg;
    } else {
        $groups = ['all'];
    }

    // normalize values to lowercase trimmed strings
    $groups = array_values(array_filter(array_map(function($g){ return strtolower(trim((string)$g)); }, $groups), function($x){ return $x !== ''; }));

    // debug trace for target groups
    if(defined('PREMIUM_DEBUG') && PREMIUM_DEBUG && isset($couponRow['id'])){
        // attach parsed groups into the couponRow for the debug panel upstream
        $couponRow['_parsed_target_group'] = $groups;
    }

    if(!in_array('all', $groups, true)){
        // followers check
        if(in_array('followers', $groups, true)){
            $prod = getProductBoutique($pdo, $product_id);
            // Prefer coupon's boutique_id when present (coupon tied to a boutique)
            $boutique_identifier = $couponRow['boutique_id'] ?? ($prod['boutique_id'] ?? $prod['nom_boutique'] ?? null);
            $isFollowerResult = isFollower($pdo, $customer['cust_id'] ?? null, $boutique_identifier);

            if(defined('PREMIUM_DEBUG') && PREMIUM_DEBUG && isset($couponRow['id'])){
                $follow_debug = ['boutique_identifier' => $boutique_identifier, 'is_follower' => (bool)$isFollowerResult, 'queries' => []];
                // include coupon's boutique id if available for clarity
                if(isset($couponRow['boutique_id'])) $follow_debug['coupon_boutique_id'] = $couponRow['boutique_id'];
                try{
                    // numeric path
                    if(is_numeric($boutique_identifier)){
                        $sqlN = 'SELECT * FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1';
                        $stmtN = $pdo->prepare($sqlN);
                        $stmtN->execute([$customer['cust_id'] ?? null, (int)$boutique_identifier]);
                        $rowN = $stmtN->fetch(PDO::FETCH_ASSOC);
                        $follow_debug['queries'][] = ['sql' => $sqlN, 'params' => [$customer['cust_id'] ?? null, (int)$boutique_identifier], 'row' => $rowN ?: null];
                    } else {
                        // try resolve boutique_id
                        $stmtR = $pdo->prepare('SELECT boutique_id FROM tbl_product WHERE nom_boutique = ? LIMIT 1');
                        $stmtR->execute([$boutique_identifier]);
                        $r = $stmtR->fetch(PDO::FETCH_ASSOC);
                        if($r && isset($r['boutique_id']) && $r['boutique_id'] !== null){
                            $sql2 = 'SELECT * FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1';
                            $stmt2 = $pdo->prepare($sql2);
                            $stmt2->execute([$customer['cust_id'] ?? null, (int)$r['boutique_id']]);
                            $row2 = $stmt2->fetch(PDO::FETCH_ASSOC);
                            $follow_debug['queries'][] = ['sql' => $sql2, 'params' => [$customer['cust_id'] ?? null, (int)$r['boutique_id']], 'row' => $row2 ?: null];
                        }
                        // fallback: string match on id_following
                        $sql3 = 'SELECT * FROM follow WHERE id_follower = ? AND id_following = ? LIMIT 1';
                        $stmt3 = $pdo->prepare($sql3);
                        $stmt3->execute([$customer['cust_id'] ?? null, $boutique_identifier]);
                        $row3 = $stmt3->fetch(PDO::FETCH_ASSOC);
                        $follow_debug['queries'][] = ['sql' => $sql3, 'params' => [$customer['cust_id'] ?? null, $boutique_identifier], 'row' => $row3 ?: null];
                    }
                }catch(Throwable $e){ $follow_debug['error'] = $e->getMessage(); }
                $couponRow['_follow_check'] = $follow_debug;
            }

            if(!$isFollowerResult) return [false, 'not_follower'];
        }

        // new customer check (use payments/orders tables)
        if(in_array('new_customers', $groups, true) || in_array('new_customer', $groups, true)){
            $isNew = isNewCustomer($pdo, $customer['cust_id'] ?? null);
            if(defined('PREMIUM_DEBUG') && PREMIUM_DEBUG && isset($couponRow['id'])){
                $couponRow['_new_customer_check'] = ['is_new' => $isNew];
            }
            if(!$isNew) return [false, 'not_new_customer'];
        }

        // birthday check: compare month-day only
        if(in_array('birthday', $groups, true) || in_array('anniversary', $groups, true)){
            $custBirthday = $customer['birthday'] ?? null;
            if(empty($custBirthday)) return [false, 'no_birthday_info'];
            // try multiple formats
            $bd = false;
            // yyyy-mm-dd
            if(preg_match('/^\d{4}-\d{2}-\d{2}/', $custBirthday)){
                $bd = DateTimeImmutable::createFromFormat('Y-m-d', substr($custBirthday,0,10));
            }
            if(!$bd){
                // try generic parse
                try{ $tmp = new DateTimeImmutable($custBirthday); $bd = $tmp; }catch(Throwable $e){ $bd = false; }
            }
            if(!$bd) return [false, 'invalid_birthday'];
            $now = new DateTimeImmutable('now');
            if($bd->format('m-d') !== $now->format('m-d')) return [false, 'not_birthday'];
        }
    }

    return [true, 'ok'];
    }
}

if (!function_exists('getLoyaltyProgram')) {
    function getLoyaltyProgram($pdo, $boutique_identifier){
        try{
            // try by numeric id first
            if(is_numeric($boutique_identifier)){
                $stmt = $pdo->prepare('SELECT * FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
                $stmt->execute([(int)$boutique_identifier]);
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                if($r) return $r;
            }
            // else try by boutique name via product join
            $stmt = $pdo->prepare('SELECT l.* FROM tbl_loyalty_programs l JOIN tbl_product p ON p.boutique_id = l.boutique_id OR p.nom_boutique = ? WHERE p.nom_boutique = ? LIMIT 1');
            $stmt->execute([$boutique_identifier, $boutique_identifier]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }catch(Throwable $e){ return null; }
    }
}

// ---------------------------
// Validate coupon candidates & loyalty before showing banner
// - Gather candidate coupons (product-linked, boutique-level, global)
// - Validate each candidate using validateCouponRules()
// - Compute monetary reduction for the current product (percent → price*% capped by max_discount, fixed → amount)
// - Select coupon that yields the largest monetary reduction
// ---------------------------
$coupon_applicable = false;
$coupon_reason = '';
$loyalty_applicable = false;
$loyalty = null;
if (isset($pdo) && $pdo instanceof PDO && $product_id){
    $productPrice = getProductPrice($pdo, $product_id);

    // Collect candidates keyed by id to avoid duplicates
    $candidates = [];

    try{
        // product-linked coupons
        $stmt = $pdo->prepare('SELECT c.* FROM tbl_coupons c JOIN tbl_coupon_products cp ON cp.coupon_id = c.id WHERE cp.product_id = ? AND (c.status IS NULL OR c.status = 1) AND (c.end_date IS NULL OR DATE(c.end_date) >= CURDATE())');
        $stmt->execute([$product_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as $r) { $candidates[$r['id']] = $r; }
    }catch(Throwable $e){ if($DEBUG_PREMIUM) echo "<!-- premium: gather product coupons error: " . e($e->getMessage()) . " -->\n"; }

    // boutique-level coupons (resolve boutique from product)
    $prod = getProductBoutique($pdo, $product_id);
    $boutique_identifier = $prod['boutique_id'] ?? $prod['nom_boutique'] ?? null;
    if($boutique_identifier){
        try{
            $sql2 = "SELECT * FROM tbl_coupons WHERE ((boutique_id = ?) OR (nom_boutique = ?) OR (boutique_name = ?) OR (boutique = ?)) AND (status IS NULL OR status = 1) AND (end_date IS NULL OR DATE(end_date) >= CURDATE())";
            $stmt2 = $pdo->prepare($sql2);
            $stmt2->execute([$boutique_identifier, $boutique_identifier, $boutique_identifier, $boutique_identifier]);
            $rows2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);
            foreach($rows2 as $r){ $candidates[$r['id']] = $r; }
        }catch(Throwable $e){ if($DEBUG_PREMIUM) echo "<!-- premium: gather boutique coupons error: " . e($e->getMessage()) . " -->\n"; }
    }

    // global coupons (is_global flag)
    try{
        $stmtG = $pdo->prepare('SELECT * FROM tbl_coupons WHERE (is_global = 1 OR is_global = "1") AND (status IS NULL OR status = 1) AND (end_date IS NULL OR DATE(end_date) >= CURDATE())');
        $stmtG->execute([]);
        $rowsG = $stmtG->fetchAll(PDO::FETCH_ASSOC);
        foreach($rowsG as $r){ $candidates[$r['id']] = $r; }
    }catch(Throwable $e){ if($DEBUG_PREMIUM) echo "<!-- premium: gather global coupons error: " . e($e->getMessage()) . " -->\n"; }

    // Evaluate candidates: validate and compute monetary reduction
    $best = null;
    $bestReduction = 0.0;
    $selectionDiag = [];
    foreach($candidates as $cand){
        // validate rules
        list($ok,$reason) = validateCouponRules($pdo, $cand, $product_id, $customer);
        $candId = $cand['id'] ?? null;
        $computed = 0.0;
        if($ok){
            // compute monetary reduction only if discount value present
            $dv = isset($cand['discount_value']) ? (float)$cand['discount_value'] : 0.0;
            $dt = strtolower($cand['discount_type'] ?? '');
            if($dv > 0 && $productPrice !== null){
                if(in_array($dt, ['percent','percentage','%'])){
                    $computed = ($productPrice * ($dv / 100.0));
                    // cap by max_discount if present
                    if(isset($cand['max_discount']) && is_numeric($cand['max_discount']) && (float)$cand['max_discount'] > 0){
                        $computed = min($computed, (float)$cand['max_discount']);
                    }
                } else {
                    // fixed amount
                    $computed = $dv;
                }
            } elseif($dv > 0 && $productPrice === null){
                // product price unknown: fall back to numeric discount_value as heuristic
                $computed = $dv;
            }
        }

        $selectionDiag[] = ['id'=>$candId,'ok'=>$ok,'reason'=>$reason,'computed_reduction'=>round($computed,2),'discount_value'=>isset($cand['discount_value'])?(float)$cand['discount_value']:0.0,'discount_type'=>$cand['discount_type'] ?? null];

        if($ok && $computed > $bestReduction){
            $bestReduction = $computed;
            $best = $cand;
        } elseif($ok && $computed == $bestReduction && $best !== null){
            // tie-breaker: prefer coupon with higher discount_value numeric
            $curDv = isset($cand['discount_value']) ? (float)$cand['discount_value'] : 0.0;
            $bestDv = isset($best['discount_value']) ? (float)$best['discount_value'] : 0.0;
            if($curDv > $bestDv){ $best = $cand; }
        }
    }

    // expose selection diagnostics for debug
    if(defined('PREMIUM_DEBUG') && PREMIUM_DEBUG){
        $dbg = ['candidates_count'=>count($candidates),'selection_diag'=>$selectionDiag,'best_reduction'=>round($bestReduction,2),'product_price'=>$productPrice];
        // attach to coupon debug so final emitter can include it
        $coupon['_selection_debug'] = $dbg;
    }

    // finalize selected coupon
    if($best){
        $full = $best;
        list($ok,$reason) = validateCouponRules($pdo, $full, $product_id, $customer);
        $coupon_applicable = $ok;
        $coupon_reason = $reason;

        // normalize $coupon fields for UI/JS (keep existing structure)
        $coupon = array_merge($coupon, [
            'id' => $full['id'],
            'boutique_id' => $full['boutique_id'] ?? null,
            'code' => $full['code'] ?? null,
            'discount_type' => $full['discount_type'] ?? null,
            'discount_value' => isset($full['discount_value']) ? (float)$full['discount_value'] : 0.0,
            'min_order_amount' => isset($full['min_order_amount']) ? (float)$full['min_order_amount'] : null,
            'max_discount' => isset($full['max_discount']) ? (float)$full['max_discount'] : null,
            'start_date' => $full['start_date'] ?? null,
            'end' => $full['end_date'] ?? null,
            'is_automatic' => !empty($full['is_automatic']) ? (int)$full['is_automatic'] : 0,
            'is_global' => !empty($full['is_global']) ? (int)$full['is_global'] : 0,
            'usage_limit' => isset($full['usage_limit']) ? (int)$full['usage_limit'] : null,
            'used_count' => isset($full['used_count']) ? (int)$full['used_count'] : 0,
            'per_user_limit' => isset($full['per_user_limit']) ? (int)$full['per_user_limit'] : null,
            'target_group' => $full['target_group'] ?? 'all',
            'status' => isset($full['status']) ? (int)$full['status'] : 1,
            'description' => $full['description'] ?? null,
        ]);

        // compute normalized 'discount' numeric used by existing UI
        if (!empty($coupon['discount_type']) && $coupon['discount_value'] > 0) {
            if (in_array(strtolower($coupon['discount_type']), ['percent','percentage','%'])) {
                $coupon['discount'] = (float)$coupon['discount_value'];
            } else {
                $coupon['discount'] = (float)$coupon['discount_value'];
            }
        } else {
            $coupon['discount'] = 0.0;
        }
    } else {
        // no valid coupon among candidates: leave coupon_applicable false
        $coupon_applicable = false;
        $coupon_reason = 'no_valid_candidate';
    }

    // Loyalty program check: unchanged (kept below)
    $prod = $prod ?? getProductBoutique($pdo, $product_id);
    $boutique_identifier = $prod['boutique_id'] ?? $prod['nom_boutique'] ?? null;
    if($boutique_identifier){
        $lp = getLoyaltyProgram($pdo, $boutique_identifier);
        if($lp && (empty($lp['is_active']) ? false : (int)$lp['is_active'] === 1)){
            // check optional threshold fields (adaptive names)
            $thresholdFields = ['threshold','min_order_amount','min_amount','min_total','required_amount'];
            $threshold = null;
            foreach($thresholdFields as $tf){ if(isset($lp[$tf]) && is_numeric($lp[$tf])){ $threshold = (float)$lp[$tf]; break; } }
            $meets = true;
            if($threshold !== null){
                // check customer's last order total (we don't have cart context)
                $last = customerLastOrderTotal($pdo, $customer['cust_id'] ?? null);
                if($last < $threshold) $meets = false;
            }
            if($meets){
                $loyalty_applicable = true;
                $loyalty = $lp;
            }
        }
    }
}

// Decide showBadge and what to present: show if coupon_applicable OR loyalty_applicable
$showBadge = ($coupon_applicable || $loyalty_applicable);

// Prepare badge text and JS-facing coupon: only expose coupon to UI/JS when validated
$badge_text = '';
// build badge based on coupon type (percentage or fixed amount)
if ($coupon_applicable && isset($coupon['discount_value']) && (float)$coupon['discount_value'] > 0) {
    $dt = strtolower($coupon['discount_type'] ?? '');
    if (in_array($dt, ['percent','percentage','%'])) {
        $badge_text = '-' . round($coupon['discount_value']) . '%';
    } else {
        // fixed amount - try to format with euro symbol (no locale dependency)
        $badge_text = '-' . number_format((float)$coupon['discount_value'], 2, ',', ' ') . ' €';
    }
} elseif ($loyalty_applicable) {
    // try to show points value if available in loyalty program
    $pointsCandidates = ['points','points_reward','reward_points','points_per_order'];
    $pts = null;
    foreach($pointsCandidates as $pc){ if(isset($loyalty[$pc]) && is_numeric($loyalty[$pc])){ $pts = (int)$loyalty[$pc]; break; } }
    if($pts !== null && $pts > 0){
        $badge_text = '+' . $pts . ' pts';
    } else {
        $badge_text = 'FID';
    }
}
// Expose coupon to JS only when validated
$coupon_js = ($coupon_applicable ? $coupon : null);

// If there is no validated coupon with a positive discount and no loyalty, render nothing
$hasOffer = false;
if ($coupon_applicable && isset($coupon['discount_value']) && (float)$coupon['discount_value'] > 0) {
    $hasOffer = true;
}
if ($loyalty_applicable) {
    $hasOffer = true;
}

// Hide the partial for anonymous users when the coupon is product-specific (not global)
// Exception: if the coupon exists but is exhausted (used_count >= usage_limit) we still want to show the "all used" message.
if (!$isConnected && isset($coupon['is_global']) && (int)$coupon['is_global'] === 0) {
    $isExhausted = false;
    // First, if we have a specific coupon loaded, prefer checking it
    if (!empty($coupon['id']) && isset($pdo) && $pdo instanceof PDO) {
        try{
            $limit = isset($coupon['usage_limit']) && $coupon['usage_limit'] !== null ? (int)$coupon['usage_limit'] : null;
            if ($limit !== null) {
                // prefer cached used_count if present
                if (isset($coupon['used_count']) && $coupon['used_count'] !== null) {
                    if ((int)$coupon['used_count'] >= $limit) $isExhausted = true;
                } else {
                    $totalUsedCheck = couponTotalUsage($pdo, $coupon['id']);
                    if($totalUsedCheck !== null && $totalUsedCheck >= $limit) $isExhausted = true;
                }
            }
        }catch(Throwable $e){ $isExhausted = false; }
    }

    // If we still don't know and product_id is available, check any product-linked coupons for exhaustion
    if(!$isExhausted && isset($pdo) && $pdo instanceof PDO && !empty($product_id)){
        try{
            $stmtCheck = $pdo->prepare('SELECT c.id, c.usage_limit, c.used_count FROM tbl_coupons c JOIN tbl_coupon_products cp ON cp.coupon_id = c.id WHERE cp.product_id = ? AND c.usage_limit IS NOT NULL AND c.usage_limit > 0');
            $stmtCheck->execute([$product_id]);
            $rows = $stmtCheck->fetchAll(PDO::FETCH_ASSOC);
            foreach($rows as $r){
                $limitR = isset($r['usage_limit']) ? (int)$r['usage_limit'] : null;
                if($limitR === null) continue;
                if(isset($r['used_count']) && $r['used_count'] !== null){
                    if((int)$r['used_count'] >= $limitR){ $isExhausted = true; break; }
                } else {
                    $tu = couponTotalUsage($pdo, $r['id']);
                    if($tu !== null && $tu >= $limitR){ $isExhausted = true; break; }
                }
            }
        }catch(Throwable $e){ /* ignore: treat as not exhausted */ }
    }

    if ($isExhausted) {
        if ($DEBUG_PREMIUM) echo "<!-- premium: anonymous user, product-specific coupon exhausted (by usage count) — showing message -->\n";
        // continue to render the banner so message about exhaustion appears
    } else {
        if ($DEBUG_PREMIUM) {
            echo "<!-- premium: hiding product-specific coupon for anonymous user -->\n";
        }
        return;
    }
}

if (!$hasOffer) {
    if ($DEBUG_PREMIUM) {
        echo "<!-- premium: no applicable coupon or loyalty for product_id=" . e($product_id) . " | coupon_reason=" . e($coupon_reason) . " -->\n";
    }

    // If a coupon exists but is not applicable, show a clear reason to the connected user
    $noOfferMessage = null;
    if (!empty($coupon['id']) && !$coupon_applicable) {
        switch($coupon_reason) {
            case 'usage_exhausted':
                $noOfferMessage = '🔔 Toutes les réductions disponibles ont déjà été utilisées.';
                break;
            case 'per_user_limit_reached':
                $noOfferMessage = '🎁 Avantage déjà utilisé — merci de votre fidélité.';
                break;
            case 'inactive':
                $noOfferMessage = '📅 Une offre spéciale sera disponible bientôt.';
                break;
            default:
                $noOfferMessage = null;
        }
    }

    // If nothing set yet, try to detect exhausted/limited coupons linked to this product
    if (empty($noOfferMessage) && isset($pdo) && $pdo instanceof PDO && !empty($product_id)){
        try{
            $stmtP = $pdo->prepare('SELECT c.id, c.usage_limit, c.used_count, c.per_user_limit, c.status FROM tbl_coupons c JOIN tbl_coupon_products cp ON cp.coupon_id = c.id WHERE cp.product_id = ?');
            $stmtP->execute([$product_id]);
            $rowsP = $stmtP->fetchAll(PDO::FETCH_ASSOC);
            foreach($rowsP as $rc){
                // inactive
                if(isset($rc['status']) && (int)$rc['status'] === 0){
                    $noOfferMessage = '📅 Une offre spéciale sera disponible bientôt.'; break;
                }
                // usage limit exhausted
                if(isset($rc['usage_limit']) && $rc['usage_limit'] !== null){
                    $limitR = (int)$rc['usage_limit'];
                    $usedStored = isset($rc['used_count']) ? (int)$rc['used_count'] : null;
                    $totalUsed = null;
                    if($usedStored !== null && $usedStored >= $limitR){
                        $noOfferMessage = '🔔 Toutes les réductions disponibles ont déjà été utilisées.'; break;
                    } else {
                        $totalUsed = couponTotalUsage($pdo, $rc['id']);
                        if($totalUsed !== null && $totalUsed >= $limitR){
                            $noOfferMessage = '🔔 Toutes les réductions disponibles ont déjà été utilisées.'; break;
                        }
                    }
                }
                // per-user limit reached for connected user
                if(!empty($customer['cust_id']) && isset($rc['per_user_limit']) && $rc['per_user_limit'] !== null){
                    $pul = (int)$rc['per_user_limit'];
                    $userUsed = couponUsageByCustomer($pdo, $rc['id'], $customer['cust_id']);
                    if($userUsed !== null && $userUsed >= $pul){
                        $noOfferMessage = '🎁 Avantage déjà utilisé — merci de votre fidélité.'; break;
                    }
                }
            }
        }catch(Throwable $e){ /* ignore DB issues */ }
    }

    if ($noOfferMessage) {
        // compute usage counters if coupon id present
        $usageInfo = null;
        if (!empty($coupon['id']) && isset($pdo) && $pdo instanceof PDO) {
            try{ $totalUsed = couponTotalUsage($pdo, $coupon['id']); }catch(Throwable $e){ $totalUsed = null; }
            try{ $userUsed = couponUsageByCustomer($pdo, $coupon['id'], $customer['cust_id'] ?? 0); }catch(Throwable $e){ $userUsed = null; }
            $usageInfo = ['totalUsed'=>$totalUsed,'userUsed'=>$userUsed,'usage_limit'=>$coupon['usage_limit'] ?? null,'per_user_limit'=>$coupon['per_user_limit'] ?? null];
        }

        // Determine message type for styling
        $msgType = 'info';
        if ($coupon_reason === 'per_user_limit_reached') $msgType = 'success';
        if ($coupon_reason === 'usage_exhausted') $msgType = 'warning';
        if ($coupon_reason === 'inactive') $msgType = 'muted';

        // Structured, stylized banner with animation
        ?>
        <?php $compact_sub_id = 'premium-compact-sub-' . (!empty($product_id) ? (int)$product_id : '0'); ?>
        <div id="premium-offer" class="kimrah-premium-offer compact kimrah-offer-<?php echo e($msgType); ?>" role="status" aria-live="polite" data-coupon-ok="<?= $coupon_applicable ? '1' : '0' ?>" data-coupon-reason="<?= e($coupon_reason) ?>" aria-describedby="<?= e($compact_sub_id) ?>">
                <?php if(!empty($badge_text) && $coupon_applicable): ?>
                    <span class="sr-only" aria-live="polite">Réduction disponible : <?= e($badge_text) ?><?php if(!empty($coupon['end'])): ?>, valide jusqu'au <?= e(date('d/m/Y', strtotime($coupon['end']))) ?><?php endif; ?></span>
                <?php endif; ?>
                <div class="kimrah-compact" style="display:flex;align-items:center;gap:10px;position:relative;">
                <div class="kimrah-compact-icon" aria-hidden="true">
                    <?php
                    // very small tasteful SVG icons
                    if ($msgType === 'success') {
                        echo '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#F2FBF6"/><path d="M7.5 12.5l2.5 2.5L16.5 9" stroke="#0B8A57" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    } elseif ($msgType === 'warning') {
                        echo '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#FFF9F3"/><path d="M12 7v6" stroke="#B35A00" stroke-width="1.4" stroke-linecap="round"/><path d="M12 16h.01" stroke="#B35A00" stroke-width="1.4" stroke-linecap="round"/></svg>';
                    } elseif ($msgType === 'muted') {
                        echo '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#F6F7F8"/><path d="M8 12h8" stroke="#6B7280" stroke-width="1.4" stroke-linecap="round"/></svg>';
                    } else {
                        echo '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#F3F8FF"/><path d="M12 8v4l2 2" stroke="#0B63D6" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                    }
                    ?>
                    <div class="kimrah-accent-pill" aria-hidden="true"></div>
                </div>
                <div class="kimrah-compact-body" style="flex:1;min-width:0;">
                    <?php
                        $specialClass = ($coupon_reason === 'per_user_limit_reached') ? 'kimrah-premium-used' : '';
                    ?>
                    <div class="kimrah-compact-title <?= e($specialClass) ?>" style="font-weight:700;font-size:15px;color:#0F1724;line-height:1.18;margin-bottom:4px;">
                        <span class="kimrah-compact-msg"><?= e($noOfferMessage) ?></span>
                    </div>
                    <?php if(!empty($usageInfo) && ($usageInfo['totalUsed'] !== null || $usageInfo['userUsed'] !== null)): ?>
                        <div id="<?= e($compact_sub_id) ?>" class="kimrah-compact-sub" style="font-size:13px;color:#64748B;margin-top:2px;"> 
                            <?php if($coupon_reason === 'usage_exhausted' && !empty($usageInfo['totalUsed']) && !empty($usageInfo['usage_limit'])): ?>
                                <?= e((int)$usageInfo['totalUsed']) ?> utilisés / <?= e((int)$usageInfo['usage_limit']) ?> disponibles
                            <?php elseif($coupon_reason === 'per_user_limit_reached' && !empty($usageInfo['userUsed']) && !empty($usageInfo['per_user_limit'])): ?>
                                Vous: <?= e((int)$usageInfo['userUsed']) ?>/<?= e((int)$usageInfo['per_user_limit']) ?>
                            <?php else: ?>
                                Consultez d'autres offres en boutique
                            <?php endif; ?>
                            <?php
                                // compute boutique href early so we can show a small link under the sub text
                                $boutique_id_final = null;
                                if (!empty($coupon['boutique_id'])) {
                                    $boutique_id_final = (int)$coupon['boutique_id'];
                                } elseif (!empty($prod['boutique_id'])) {
                                    $boutique_id_final = (int)$prod['boutique_id'];
                                }
                                if (!empty($boutique_id_final)) {
                                    $boutique_href_final = '/boutique.php?id=' . $boutique_id_final;
                                } elseif (!empty($prod['nom_boutique'])) {
                                    $boutique_href_final = '/boutique.php?nom=' . rawurlencode($prod['nom_boutique']);
                                } else {
                                    $boutique_href_final = '/boutique.php';
                                }
                            ?>
                            <a href="/EVANTO/KIMRAH<?= e($boutique_href_final) ?>" class="kimrah-small-link">Voir la boutique</a>
                        </div>
                    <?php endif; ?>
                </div>
                        <div class="kimrah-compact-cta" style="margin-left:8px;display:flex;align-items:center;gap:8px;">
                            <!-- CTA button removed per request; keep only dismiss button -->
                            <button type="button" id="premium-close" class="kimrah-compact-close" aria-label="Fermer l'information" aria-controls="premium-offer" title="Fermer" style="background:transparent;border:none;padding:6px;cursor:pointer;color:#64748B;font-size:14px">✕</button>
                        </div>
            </div>
        </div>

        <style>
        /* Compact, high-end variant */
        :root{
            --kimrah-accent: #ff5722; /* updated accent as requested */
            --kimrah-accent-contrast: #ffffff;
            --kimrah-accent-rgba-08: rgba(255,87,34,0.08);
            --kimrah-accent-rgba-12: rgba(255,87,34,0.12);
            --kimrah-accent-rgba-14: rgba(255,87,34,0.14);
            --kimrah-accent-rgba-16: rgba(255,87,34,0.16);
            --kimrah-accent-rgba-18: rgba(255,87,34,0.18);
            --kimrah-accent-rgba-90: rgba(255,87,34,0.9);
            --kimrah-bg-1: #fffaf5;
            --kimrah-bg-2: #fff5ef;
            --kimrah-text-strong: #0F1724;
            --kimrah-muted: #64748B;
            --kimrah-radius: 12px;
            --kimrah-padding: 12px 14px;
        }

        .kimrah-premium-offer.compact{
            display:block;
            padding:var(--kimrah-padding);
            border-radius:var(--kimrah-radius);
            background:linear-gradient(180deg,var(--kimrah-bg-1),var(--kimrah-bg-2));
            box-shadow:0 10px 30px rgba(9,30,66,0.06);
            max-width:720px;
            position:relative;
            overflow:hidden;
            transition:transform .28s ease, box-shadow .28s ease, opacity .28s ease;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
            min-height:56px; /* reserve space to avoid layout shift when badge appears */
        }
        .kimrah-premium-offer.compact:hover{ transform:translateY(-6px); box-shadow:0 22px 56px rgba(9,30,66,0.10) }
        .kimrah-compact-icon{ width:28px; height:28px; display:flex; align-items:center; justify-content:center; flex:0 0 28px }
        .kimrah-compact-title{ line-height:1.18; word-break:keep-all }
        .kimrah-compact-sub{ color:var(--kimrah-muted); opacity:0.95 }
        .kimrah-small-link{ display:inline-block; margin-top:6px; font-size:12px; color:var(--kimrah-accent); text-decoration:underline; font-weight:600 }
        .kimrah-small-link:focus{ outline:2px solid var(--kimrah-accent-rgba-14); outline-offset:2px; border-radius:4px }
        .kimrah-compact-link{ display:inline-flex; align-items:center; gap:8px; padding:8px 12px; border-radius:10px; border:1px solid var(--kimrah-accent-rgba-12); color:var(--kimrah-accent); background:transparent; transition:transform .18s ease, box-shadow .18s ease, background-color .18s ease }
        .kimrah-compact-link:hover{ transform:translateY(-2px); box-shadow:0 10px 28px var(--kimrah-accent-rgba-12); background:var(--kimrah-accent-rgba-08) }
        .kimrah-compact-link:focus{ outline:2px solid var(--kimrah-accent-rgba-14); outline-offset:2px }
        /* Filled CTA variant */
        .kimrah-compact-link.kimrah-compact-btn{ background: linear-gradient(90deg, var(--kimrah-accent), var(--kimrah-accent-rgba-90)); color:var(--kimrah-accent-contrast); border-color: transparent; padding:8px 12px; box-shadow:0 8px 26px var(--kimrah-accent-rgba-12); }
        .kimrah-compact-link.kimrah-compact-btn:hover{ transform:translateY(-3px); box-shadow:0 16px 40px var(--kimrah-accent-rgba-16); }
        .kimrah-compact-link.kimrah-compact-btn .kimrah-chevron svg{ stroke: var(--kimrah-accent-contrast); }
        .kimrah-inline-badge{ display:inline-block; background:rgba(255,255,255,0.14); color:var(--kimrah-accent-contrast); font-weight:800; padding:4px 8px; border-radius:999px; margin-right:8px; font-size:12px; box-shadow: inset 0 -1px 0 rgba(0,0,0,0.06); }
        .kimrah-compact-link .kimrah-compact-link-label{ display:inline-block; margin-right:8px }

        /* Static CTA text styling (typewriter removed) */
        .kimrah-cta-text{ display:inline-block; font-weight:700; font-size:13px; color:inherit; white-space:nowrap; }
        .kimrah-chevron{ display:inline-flex; width:14px; height:14px; opacity:0.95 }
        .kimrah-chevron svg{ width:14px; height:14px; fill:none; stroke:var(--kimrah-accent); stroke-width:1.6 }
        .kimrah-compact-close{ border-radius:8px; background:transparent; border:0; padding:6px; cursor:pointer; color:var(--kimrah-muted); transition:transform .12s ease, color .12s ease }
        .kimrah-compact-close:focus{ outline:2px solid var(--kimrah-accent-rgba-14); outline-offset:3px; border-radius:8px }

        /* Non-interactive CTA text styling for 'Voir la boutique' */
        .kimrah-plain-text{
            display:inline-block;
            font-weight:700;
            font-size:13px;
            color:var(--kimrah-accent);
            padding:6px 10px;
            border-radius:10px;
            background:transparent;
            letter-spacing:0.2px;
            text-decoration:none;
            -webkit-font-smoothing:antialiased;
            cursor:default;
            transition:color .14s ease, background-color .14s ease, transform .12s ease;
            box-shadow: none;
        }
        /* subtle visual difference when the benefit was used */
        .kimrah-plain-text.kimrah-premium-used{ color:#9AA0A6; font-weight:600 }

        /* Fallback typewriter text (no-JS visible fallback) should also match styling */
        .kimrah-typewriter-fallback{ font-weight:700; font-size:13px; color:var(--kimrah-accent); }

        /* Respect user preference for reduced motion */
        @media (prefers-reduced-motion: reduce){
            .kimrah-compact-link, .kimrah-plain-text, .kimrah-compact-close{ transition:none !important; }
        }

        /* floating + pulse animation for icon (reduced by default) */
        @keyframes kimrah-float { 0%{ transform:translateY(0) } 50%{ transform:translateY(-3px) } 100%{ transform:translateY(0) } }
        @keyframes kimrah-pulse { 0%{ transform:scale(1) } 50%{ transform:scale(1.04) } 100%{ transform:scale(1) } }
        .kimrah-compact-icon{ animation: kimrah-float 4.2s ease-in-out infinite; will-change:transform }
        .kimrah-compact-icon svg{ animation: kimrah-pulse 2.8s ease-in-out infinite; will-change:transform }

        /* subtle shimmer on title when shown */
        .kimrah-compact-title.kimrah-shimmer{ position:relative; overflow:hidden }
        .kimrah-compact-title.kimrah-shimmer::before{ content:''; position:absolute; top:0; left:-140%; height:100%; width:140%; background:linear-gradient(90deg, rgba(255,255,255,0), rgba(255,255,255,0.85), rgba(255,255,255,0)); transform:skewX(-20deg); }
        @keyframes kimrah-shimmer { 0%{ left:-140% } 100%{ left:140% } }
        .kimrah-compact-title.kimrah-shimmer.kimrah-animate::before{ animation: kimrah-shimmer 1.1s ease-in-out 1 both }

        /* pop variants and glow */
        @keyframes kimrah-pop { 0%{ transform:scale(0.8); opacity:0 } 60%{ transform:scale(1.06); opacity:1 } 100%{ transform:scale(1); opacity:1 } }
        .kimrah-pop { animation: kimrah-pop 520ms cubic-bezier(.2,.9,.3,1) both }
        @keyframes kimrah-pop-strong { 0%{ transform:scale(0.65); opacity:0 } 55%{ transform:scale(1.18); opacity:1 } 100%{ transform:scale(1); opacity:1 } }
        .kimrah-pop-strong { animation: kimrah-pop-strong 620ms cubic-bezier(.16,.9,.28,1) both }
        @keyframes kimrah-pop-glow { 0%{ box-shadow: 0 0 0 rgba(0,0,0,0) } 55%{ box-shadow: 0 14px 40px var(--kimrah-accent-rgba-16) } 100%{ box-shadow: 0 0 0 rgba(0,0,0,0) } }
        .kimrah-pop-strong.kimrah-pop-glow{ animation-name: kimrah-pop-strong, kimrah-pop-glow; animation-duration: 620ms, 620ms }

        .kimrah-badge-loop { animation-iteration-count: 2 }
        .kimrah-badge-infinite { animation-iteration-count: infinite }
        @keyframes kimrah-badge-pulse { 0%{ transform:scale(1); } 50%{ transform:scale(1.06); } 100%{ transform:scale(1); } }
        .kimrah-badge-infinite { animation-name: kimrah-badge-pulse; animation-duration: 1400ms; animation-timing-function: ease-in-out }

        /* ripple effect for badge */
        .kimrah-offer-badge{ position:relative; overflow:visible }
        .kimrah-offer-badge .kimrah-ripple{ position:absolute; left:50%; top:50%; transform:translate(-50%,-50%); width:6px; height:6px; border-radius:50%; background:rgba(255,255,255,0.5); opacity:0; pointer-events:none }
        @keyframes kimrah-ripple { 0%{ transform:translate(-50%,-50%) scale(0.2); opacity:0.9 } 70%{ transform:translate(-50%,-50%) scale(3.6); opacity:0.14 } 100%{ opacity:0 } }
        .kimrah-offer-badge.kimrah-rippling .kimrah-ripple{ animation: kimrah-ripple 900ms ease-out 1 both }

        @media (max-width:520px){ .kimrah-premium-offer.compact{ padding:10px 12px; } .kimrah-compact-title{ font-size:14px } .kimrah-compact-sub{ font-size:13px } }

        /* Mobile layout: stack the compact content and move CTA under the body */
        @media (max-width:420px){
            .kimrah-compact{ display:flex; flex-direction:column; align-items:flex-start; gap:8px; }
            .kimrah-compact-body{ width:100%; }
            .kimrah-compact-cta{ width:100%; margin-left:0; display:flex; justify-content:space-between; gap:8px; margin-top:6px }
            .kimrah-compact-link{ flex:0 0 auto }
            .kimrah-compact-close{ position:relative; top:auto; right:auto }
            .kimrah-compact-title.kimrah-premium-used .kimrah-compact-msg{ max-width:100%; }
            .kimrah-premium-offer.compact{ padding:10px; }
            /* reposition badge to top-right on narrow screens */
            .kimrah-premium-offer.compact .kimrah-offer-badge{ left:auto; right:8px; top:8px; }
        }

        /* replace left border with a small accent 'pill' at top-right */
        .kimrah-accent-pill{ position:absolute; right:10px; top:8px; width:10px; height:36px; border-radius:10px; background: linear-gradient(180deg, var(--kimrah-accent), var(--kimrah-accent-rgba-90)); box-shadow: 0 6px 20px var(--kimrah-accent-rgba-12); transform-origin:center; opacity:0.98 }
        @keyframes kimrah-pill-pop { 0%{ transform:scaleY(0.4) scaleX(0.8); opacity:0 } 60%{ transform:scaleY(1.08) scaleX(1.02); opacity:1 } 100%{ transform:scaleY(1) scaleX(1); opacity:1 } }
        @keyframes kimrah-pill-pulse { 0%{ box-shadow: 0 6px 20px var(--kimrah-accent-rgba-12) } 50%{ box-shadow: 0 18px 40px var(--kimrah-accent-rgba-18) } 100%{ box-shadow: 0 6px 20px var(--kimrah-accent-rgba-12) } }
        .kimrah-accent-pill.kimrah-pop{ animation: kimrah-pill-pop 520ms cubic-bezier(.2,.9,.3,1) both }
        .kimrah-accent-pill.kimrah-infinite{ animation-name: kimrah-pill-pulse; animation-duration: 1600ms; animation-iteration-count: infinite; animation-timing-function: ease-in-out }

        /* focus outline for keyboard users */
        .kimrah-premium-offer.compact:focus{ outline:2px solid var(--kimrah-accent-rgba-12); outline-offset:3px }

        /* Special single-line high-end style for 'Avantage déjà utilisé' */
        .kimrah-compact-title.kimrah-premium-used{ display:flex; align-items:center; gap:10px; white-space:nowrap; overflow:hidden }
        .kimrah-compact-title.kimrah-premium-used .kimrah-compact-msg{
            font-weight:800; font-size:15px; letter-spacing:0.2px; color:var(--kimrah-text-strong);
            background:linear-gradient(90deg, var(--kimrah-accent-rgba-08), rgba(255,255,255,0)); padding:6px 10px; border-radius:999px; box-shadow:0 6px 20px rgba(15,23,36,0.06);
            display:inline-block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:calc(100% - 160px);
        }

        /* sr-only helper for screen readers */
        .sr-only{ position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0 }
        .kimrah-compact-title.kimrah-premium-used .kimrah-compact-msg::before{ content:'🎁'; display:inline-block; margin-right:8px; transform:translateY(-1px) }
        @keyframes kimrah-used-slide { 0%{ transform:translateX(-8px); opacity:0 } 100%{ transform:translateX(0); opacity:1 } }
        @keyframes kimrah-used-pulse { 0%{ transform:scale(1) } 50%{ transform:scale(1.02) } 100%{ transform:scale(1) } }
        .kimrah-compact-title.kimrah-premium-used.kimrah-animate .kimrah-compact-msg{ animation: kimrah-used-slide 420ms cubic-bezier(.2,.9,.3,1) both, kimrah-used-pulse 2200ms ease-in-out 1.2s 1 both }
        .kimrah-compact-title.kimrah-premium-used.kimrah-shimmer .kimrah-compact-msg::before{ animation: kimrah-shimmer 1.1s ease-in-out 1 both }

        /* subtle fade-in */
        .kimrah-premium-offer.compact{ opacity:0; transform:translateY(6px); }
        .kimrah-premium-offer.compact[data-visible="1"]{ opacity:1; transform:translateY(0) }

        /* Respect user preference for reduced motion */
        @media (prefers-reduced-motion: reduce){
            .kimrah-compact-icon, .kimrah-compact-icon svg, .kimrah-pop, .kimrah-pop-strong, .kimrah-badge-infinite{ animation: none !important; transition: none !important }
        }
        </style>

        <script>
        (function(){
            try{
                var el = document.getElementById('premium-offer');
                if(!el) return;
                // respect dismissal
                try{ if(localStorage.getItem('kimrah_premium_dismiss_v1') === '1'){ el.style.display='none'; return; } }catch(e){}

                // wire dismiss button with improved accessibility
                var btn = document.getElementById('premium-close') || el.querySelector('.kimrah-compact-close');
                function closeBanner(){ try{ localStorage.setItem('kimrah_premium_dismiss_v1','1'); }catch(e){} try{ el.setAttribute('aria-hidden','true'); el.style.display='none'; }catch(e){}
                    // announce to screen readers a short message
                    try{
                        var ann = document.getElementById('premium-offer-announcer');
                        if(!ann){ ann = document.createElement('div'); ann.id='premium-offer-announcer'; ann.setAttribute('aria-live','polite'); ann.setAttribute('role','status'); ann.style.position='absolute'; ann.style.width='1px'; ann.style.height='1px'; ann.style.overflow='hidden'; ann.style.clip='rect(1px, 1px, 1px, 1px)'; el.appendChild(ann);
                        }
                        ann.textContent = 'Information fermée';
                        setTimeout(function(){ ann.textContent = ''; }, 1400);
                    }catch(e){}
                }
                if(btn){ btn.addEventListener('click', function(){ closeBanner(); }); btn.addEventListener('keydown', function(ev){ if(ev.key === 'Enter' || ev.key === ' ' || ev.key === 'Spacebar'){ ev.preventDefault(); closeBanner(); } }); }
                // close on Escape globally when banner visible
                document.addEventListener('keydown', function(ev){ try{ if(ev.key === 'Escape' || ev.key === 'Esc'){ if(el && el.style.display !== 'none'){ closeBanner(); } } }catch(e){} });

                // show with subtle animation
                setTimeout(function(){ el.setAttribute('data-visible','1');
                    try{
                        var ttl = el.querySelector('.kimrah-compact-title');
                        var reason = el.getAttribute('data-coupon-reason') || '';

                        // For the special per-user 'used' message, run a more pronounced sequence:
                        if(ttl && reason === 'per_user_limit_reached'){
                            ttl.classList.add('kimrah-premium-used','kimrah-shimmer');
                            // slide + pulse sequence
                            setTimeout(function(){ ttl.classList.add('kimrah-animate'); }, 90);
                            // keep shimmer for a bit longer to accent the gift emoji
                            setTimeout(function(){ ttl.classList.remove('kimrah-animate'); }, 1600);
                            // ensure the accent pill and icon also pop
                            var ico2 = el.querySelector('.kimrah-compact-icon'); if(ico2){ ico2.classList.add('kimrah-pop'); setTimeout(function(){ ico2.classList.remove('kimrah-pop'); }, 900); }
                            var pill2 = el.querySelector('.kimrah-accent-pill'); if(pill2){ pill2.classList.add('kimrah-pop'); setTimeout(function(){ pill2.classList.remove('kimrah-pop'); }, 900); setTimeout(function(){ pill2.classList.add('kimrah-infinite'); }, 1400); }
                        } else if(ttl){
                            // default small shimmer path for other messages
                            ttl.classList.add('kimrah-shimmer'); setTimeout(function(){ ttl.classList.add('kimrah-animate'); }, 120); setTimeout(function(){ ttl.classList.remove('kimrah-animate'); }, 1400);
                        }

                        // pop the icon briefly for non-per-user flows as well
                        var ico = el.querySelector('.kimrah-compact-icon');
                        if(ico && reason !== 'per_user_limit_reached'){ ico.classList.add('kimrah-pop'); setTimeout(function(){ ico.classList.remove('kimrah-pop'); }, 900); }

                        // if there's a discount badge AND this context has a valid coupon, make a stronger pop to draw attention
                        try{
                            var badgeEl = el.querySelector('#discount-badge');
                            var couponOk = el.getAttribute('data-coupon-ok') === '1';
                            if(badgeEl && couponOk){
                                badgeEl.classList.add('kimrah-pop-strong','kimrah-badge-loop','kimrah-pop-glow');
                                if(!badgeEl.querySelector('.kimrah-ripple')){ var r = document.createElement('span'); r.className='kimrah-ripple'; badgeEl.appendChild(r); }
                                badgeEl.classList.add('kimrah-rippling'); setTimeout(function(){ badgeEl.classList.remove('kimrah-rippling'); }, 1100);
                                try{ if(el.classList.contains('kimrah-offer-success')){ setTimeout(function(){ badgeEl.classList.add('kimrah-badge-infinite'); }, 1400); } }catch(e){}
                                setTimeout(function(){ badgeEl.classList.remove('kimrah-pop-strong'); badgeEl.classList.remove('kimrah-badge-loop'); badgeEl.classList.remove('kimrah-pop-glow'); }, 1600);
                            }
                        }catch(e){}
                    }catch(e){}
                }, 60);
            }catch(e){}
        })();
        </script>
        <?php
    }

    // nothing more to render
    return;
}

// Render HTML
?>
<div id="premium-offer" class="kimrah-premium-offer" aria-live="polite" data-coupon-ok="<?= $coupon_applicable ? '1' : '0' ?>">
    <div class="kimrah-offer-icon">✨</div>
    <div class="kimrah-offer-content">
        <div id="premium-title" class="kimrah-offer-title">
            <?php if ($isConnected): ?>
                <?php if ($coupon_applicable && !empty($coupon['is_global']) && (int)$coupon['is_global'] === 1): ?>
                    <?= e('Réduction disponible sur cette boutique !') ?>
                <?php else: ?>
                    <?= e('Réduction disponible !') ?>
                <?php endif; ?>
            <?php else: ?>
                <?= e('Avantages exclusifs') ?>
            <?php endif; ?>
        </div>
        <div id="premium-sub" class="kimrah-offer-desc">
            <?php if ($isConnected && ($coupon_applicable || $loyalty_applicable)): ?>
                <?php if ($coupon_applicable): ?>
                    <?php if (!empty($coupon['is_global']) && (int)$coupon['is_global'] === 1): ?>
                        <strong><?= e($badge_text) ?></strong>
                        Profitez jusqu’à <?= in_array(strtolower($coupon['discount_type'] ?? ''), ['percent','percentage','%']) ? ('-' . round($coupon['discount_value']) . '%') : ('-' . number_format((float)$coupon['discount_value'],2,',',' ') . ' €') ?> sur vos achats (appliqué dans le panier).<br>
                        <?php if (!empty($coupon['points'])): ?>⭐ Vous gagnerez <strong><?= e($coupon['points']) ?> points fidélité</strong>.<br><?php endif; ?>
                        <?php if (!empty($coupon['end'])): ?>⏳ Valide jusqu’au <strong><?= e(date('d/m/Y', strtotime($coupon['end']))) ?></strong>.
                        <?php endif; ?>
                    <?php else: ?>
                        <strong><?= e($badge_text) ?></strong>
                        <?php
                            // formatted reduction text for product-specific coupon
                            $fmt = '';
                            if (in_array(strtolower($coupon['discount_type'] ?? ''), ['percent','percentage','%'])) {
                                $fmt = '-' . round($coupon['discount_value']) . '%';
                            } else {
                                $fmt = '-' . number_format((float)$coupon['discount_value'], 2, ',', ' ') . ' €';
                            }
                        ?>
                        <div><?= e("Coupon disponible : {$fmt} sur ce produit !") ?></div>
                        <div>Appliqué automatiquement dans le panier.</div>
                        <?php if (!empty($coupon['points'])): ?>⭐ Vous gagnerez <strong><?= e($coupon['points']) ?> points fidélité</strong>.<br><?php endif; ?>
                        <?php if (!empty($coupon['end'])): ?>⏳ Valide jusqu’au <strong><?= e(date('d/m/Y', strtotime($coupon['end']))) ?></strong>.
                        <?php endif; ?>
                    <?php endif; ?>
                <?php elseif ($loyalty_applicable): ?>
                    <?php if (!empty($badge_text)): ?><strong><?= e($badge_text) ?></strong><br><?php endif; ?>
                    ⭐ Programme fidélité actif — consultez votre compte pour en bénéficier.
                <?php endif; ?>
            <?php elseif ($isConnected): ?>
                <!-- Utilisateur connecté mais aucune offre valide pour ce produit -->
                Aucune réduction disponible pour ce produit pour le moment. Consultez votre espace fidélité ou revenez plus tard.
            <?php else: ?>
                Connectez-vous pour découvrir :
                <ul class="kimrah-offer-list">
                    <li>Réductions personnalisées</li>
                    <li>Coupons automatiques</li>
                    <li>Points fidélité cumulables</li>
                </ul>
            <?php endif; ?>
        </div>

        <div id="premium-action" class="kimrah-offer-action">
            <?php
                // Build a safe boutique href for the main CTA (prefer coupon -> product)
                $prodMain = $prod ?? (isset($pdo) && $pdo instanceof PDO && !empty($product_id) ? getProductBoutique($pdo, $product_id) : null);
                if (!empty($coupon['boutique_id'])) {
                    $boutique_href_main = '/boutique.php?id=' . (int)$coupon['boutique_id'];
                } elseif (!empty($prodMain['boutique_id'])) {
                    $boutique_href_main = '/boutique.php?id=' . (int)$prodMain['boutique_id'];
                } elseif (!empty($prodMain['nom_boutique'])) {
                    $boutique_href_main = '/boutique.php?nom=' . rawurlencode($prodMain['nom_boutique']);
                } else {
                    $boutique_href_main = '/boutique.php';
                }
            ?>
            <?php if ($isConnected && $coupon_applicable && !empty($coupon['discount']) && (float)$coupon['discount'] > 0): ?>
                <span class="kimrah-plain-text" aria-label="Voir la boutique">Voir la boutique</span>
          
                <?php elseif ($isConnected && $loyalty_applicable): ?>
                <a href="/account.php" class="kimrah-cta-card" aria-label="Voir mon compte">
                    <div class="kimrah-cta-body">
                        <div class="kimrah-cta-title">Programme fidélité</div>
                        <div class="kimrah-cta-sub">Consultez vos avantages</div>
                    </div>
                    <span class="kimrah-cta-arrow" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </a>
            <?php elseif ($isConnected): ?>
                <a href="/account.php" class="kimrah-cta-card" aria-label="Mon compte">
                    <div class="kimrah-cta-body">
                        <div class="kimrah-cta-title">Mon compte</div>
                        <div class="kimrah-cta-sub">Gérez vos commandes et avantages</div>
                    </div>
                    <span class="kimrah-cta-arrow" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </a>
            <?php else: ?>
                <a href="/login.php" class="kimrah-cta-card" aria-label="Se connecter ou créer un compte">
                    <div class="kimrah-cta-body">
                        <div class="kimrah-cta-title">Se connecter</div>
                        <div class="kimrah-cta-sub">Accédez à vos offres personnalisées</div>
                    </div>
                    <span class="kimrah-cta-arrow" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($showBadge && $badge_text): ?>
    <div id="discount-badge" class="kimrah-offer-badge"><?= e($badge_text) ?></div>
    <?php endif; ?>
</div>

<!-- confetti canvas & audio (hidden) -->
<canvas id="confetti-canvas" style="position:fixed;left:0;top:0;pointer-events:none;opacity:0;z-index:9999;width:100%;height:100%;"></canvas>
<audio id="premium-sound" preload="auto" src="<?= e($soundSrc ?? '/sounds/premium-pop.mp3') ?>"></audio>

<style>
/* Scoped styles for premium offer (kept minimal) */
.kimrah-premium-offer { position: relative; background: linear-gradient(135deg,#fff7e6,#ffeacc); padding:14px 18px; border-radius:12px; box-shadow: 0 6px 18px rgba(0,0,0,0.08); margin-top:12px; }
.kimrah-offer-icon{ position:absolute; right:10px; top:-6px; font-size:40px; opacity:0.12 }
.kimrah-offer-title{ font-weight:700; color:#d35400; }
.kimrah-offer-desc{ color:#5a452f; margin-bottom:8px }
.kimrah-offer-btn{ background:linear-gradient(90deg,#ff9800,#ff6f00); color:#fff; border:none; padding:8px 12px; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:36px; }
.kimrah-offer-badge{ position:absolute; left: -12px; top: -12px; background:var(--kimrah-accent); color:var(--kimrah-accent-contrast); padding:6px 10px; border-radius:20px; font-weight:700; box-shadow: 0 6px 20px var(--kimrah-accent-rgba-08) }

/* CTA card styles */
.kimrah-cta-card{ display:inline-flex; align-items:center; gap:12px; padding:10px 14px; border-radius:12px; background:linear-gradient(90deg, rgba(255,87,34,0.06), rgba(255,255,255,0.02)); border:1px solid rgba(255,87,34,0.12); text-decoration:none; color:var(--kimrah-text-strong); box-shadow:0 8px 30px rgba(15,23,36,0.04); transition:transform .18s ease, box-shadow .18s ease; }
.kimrah-cta-card:hover{ transform:translateY(-3px); box-shadow:0 18px 40px rgba(15,23,36,0.08); }
.kimrah-cta-body{ display:flex; flex-direction:column; align-items:flex-start; min-width:0 }
.kimrah-cta-title{ font-weight:800; font-size:14px; color:var(--kimrah-text-strong); line-height:1 }
.kimrah-cta-sub{ font-size:12px; color:var(--kimrah-muted); margin-top:4px }
.kimrah-cta-badge{ background:var(--kimrah-accent); color:var(--kimrah-accent-contrast); padding:4px 8px; border-radius:999px; font-size:12px; font-weight:800; margin-bottom:6px }
.kimrah-cta-arrow{ margin-left:auto; color:var(--kimrah-accent); display:inline-flex }

/* Pill CTA for stable display */
.kimrah-cta-pill{ display:inline-flex; align-items:center; gap:10px; padding:10px 14px; border-radius:999px; background:var(--kimrah-accent); color:var(--kimrah-accent-contrast); text-decoration:none; font-weight:800; box-shadow:0 12px 36px var(--kimrah-accent-rgba-12); }
.kimrah-cta-pill:hover{ transform:translateY(-2px); box-shadow:0 20px 46px var(--kimrah-accent-rgba-16); }
.kimrah-cta-pill-text{ font-size:14px; }
.kimrah-inline-pill-badge{ background:rgba(255,255,255,0.12); color:var(--kimrah-accent-contrast); padding:4px 8px; border-radius:999px; font-size:12px; font-weight:800 }
.kimrah-cta-card.kimrah-cta-filled{ background: linear-gradient(90deg,var(--kimrah-accent), var(--kimrah-accent-rgba-90)); color:var(--kimrah-accent-contrast); border-color: transparent; box-shadow:0 18px 48px var(--kimrah-accent-rgba-16); }
.kimrah-cta-card.kimrah-cta-filled .kimrah-cta-badge{ background: rgba(255,255,255,0.14); color: var(--kimrah-accent-contrast); }
.kimrah-cta-card.kimrah-cta-filled .kimrah-cta-title{ color: var(--kimrah-accent-contrast); }
.kimrah-cta-card.kimrah-cta-filled .kimrah-cta-sub{ color: rgba(255,255,255,0.9); }
.kimrah-cta-card.kimrah-cta-filled .kimrah-cta-arrow{ color: var(--kimrah-accent-contrast); }
</style>

<script>(function(){
    'use strict';
    // Defensive JS — ne s'exécute que si le DOM contient les éléments attendus
    var premium = document.getElementById('premium-offer');
    if(!premium) return;

    var isConnected = <?= $isConnected ? 'true' : 'false' ?>;
    var coupon = <?= json_encode($coupon_js) ?>;

    var title = document.getElementById('premium-title');
    var sub = document.getElementById('premium-sub');
    var action = document.getElementById('premium-action');
    var badge = document.getElementById('discount-badge');
    var canvas = document.getElementById('confetti-canvas');
    var audio = document.getElementById('premium-sound');
    // Do not autoplay audio/confetti — wait for a user interaction first (bypass autoplay policies)
    window._kimrah_user_interacted = false;
    function _kimrah_mark_interaction(){ window._kimrah_user_interacted = true; }
    ['pointerdown','keydown','touchstart'].forEach(function(ev){ document.addEventListener(ev, function onceHandler(){ _kimrah_mark_interaction(); document.removeEventListener(ev, onceHandler); }, { once:true }); });

    function formatDate(d){ if(!d) return ''; try{ var dt=new Date(d); return ('0'+dt.getDate()).slice(-2) + '/' + ('0'+(dt.getMonth()+1)).slice(-2) + '/' + dt.getFullYear(); }catch(e){return d; } }

    // Setup CTA handlers
    var btnCart = document.getElementById('premium-go-cart');
    if(btnCart){ btnCart.addEventListener('click', function(){ window.location.href = '/cart.php'; }); }
    var btnLogin = document.getElementById('premium-go-login');
    if(btnLogin){ btnLogin.addEventListener('click', function(){ window.location.href = '/login.php'; }); }
    var btnAccount = document.getElementById('premium-go-account');
    if(btnAccount){ btnAccount.addEventListener('click', function(){ window.location.href = '/account.php'; }); }

    // Appear animation
    try{ premium.style.transition = 'transform 0.35s ease, opacity 0.35s ease'; premium.style.opacity = 0; premium.style.transform = 'translateY(8px)'; setTimeout(function(){ premium.style.opacity = 1; premium.style.transform = 'translateY(0)';
            // small shimmer on main title
            try{ var mainTitle = document.querySelector('#premium-offer .kimrah-offer-title'); if(mainTitle){ mainTitle.classList.add('kimrah-shimmer'); setTimeout(function(){ mainTitle.classList.add('kimrah-animate'); }, 160); setTimeout(function(){ mainTitle.classList.remove('kimrah-animate'); }, 1500); } }catch(e){}
            // pop badge if coupon is valid
            try{ var badgeMain = document.getElementById('discount-badge'); var couponOkMain = (typeof coupon !== 'undefined' && coupon && coupon.discount && Number(coupon.discount) > 0); if(badgeMain && couponOkMain){ badgeMain.classList.add('kimrah-pop-strong'); setTimeout(function(){ badgeMain.classList.remove('kimrah-pop-strong'); }, 1100); } }catch(e){}
        }, 220); }catch(e){}

    // Play sound + confetti if eligible — only after interaction to satisfy autoplay restrictions
    function playCelebration(){
        try{
            if(audio && audio.play && window._kimrah_user_interacted){ audio.currentTime = 0; audio.play().catch(function(){/* autoplay blocked */}); }
        }catch(e){}
        // simple confetti: small burst of colored rectangles
        if(!canvas) return;
        var ctx = canvas.getContext('2d');
        canvas.width = window.innerWidth; canvas.height = window.innerHeight; canvas.style.opacity = 1;
        var pieces = [], colors=['#ff6f00','#ffd166','#ff8fab','#7ae7c7','#8ea0ff'];
        for(var i=0;i<60;i++){ pieces.push({ x: Math.random()*canvas.width, y: -Math.random()*200, r: 4+Math.random()*8, dx: -2+Math.random()*4, dy: 2+Math.random()*3, color: colors[Math.floor(Math.random()*colors.length)] }); }
        var ttl = 0;
        (function anim(){ ctx.clearRect(0,0,canvas.width,canvas.height); for(var i=0;i<pieces.length;i++){ var p=pieces[i]; p.x += p.dx; p.y += p.dy; p.dy += 0.06; ctx.fillStyle = p.color; ctx.fillRect(p.x, p.y, p.r, p.r*0.6); if(p.y > canvas.height+30){ p.y = -20; p.x = Math.random()*canvas.width; p.dy = 2+Math.random()*3; } } ttl++; if(ttl<160){ requestAnimationFrame(anim); } else { ctx.clearRect(0,0,canvas.width,canvas.height); canvas.style.opacity = 0; } })();
    }

    if(isConnected && coupon && coupon.discount && Number(coupon.discount) > 0){
        var triggerCelebration = function(){ setTimeout(function(){ playCelebration(); }, 700); };
        if(window._kimrah_user_interacted){ triggerCelebration(); }
        else {
            var _kimrah_on_interact = function(){ triggerCelebration(); document.removeEventListener('pointerdown', _kimrah_on_interact); document.removeEventListener('keydown', _kimrah_on_interact); document.removeEventListener('touchstart', _kimrah_on_interact); };
            document.addEventListener('pointerdown', _kimrah_on_interact);
            document.addEventListener('keydown', _kimrah_on_interact);
            document.addEventListener('touchstart', _kimrah_on_interact);
        }
    }

    /* Typewriter effect removed — CTA is static text now */

})();</script>

<?php if ($DEBUG_PREMIUM) echo "<!-- premium: rendered partial for product_id=" . e($product_id) . " client_type=" . e($client_type) . " -->\n"; ?>

<?php if ($DEBUG_PREMIUM && isset($pdo) && $pdo instanceof PDO):
    // emit diagnostic details about coupon/loyalty decision
    $diag = [];
    $diag[] = 'coupon_id=' . ($coupon['id'] ?? 'null');
    $diag[] = 'coupon_applicable=' . ($coupon_applicable ? '1' : '0');
    $diag[] = 'coupon_reason=' . ($coupon_reason ?: 'none');
    if(!empty($coupon['id'])){
        $diag[] = 'total_used=' . couponTotalUsage($pdo, $coupon['id']);
        $diag[] = 'used_by_user=' . couponUsageByCustomer($pdo, $coupon['id'], $customer['cust_id'] ?? 0);
    }
    $diag[] = 'product_on_promo=' . ($product_id ? (isProductOnPromotion($pdo, $product_id) ? '1' : '0') : 'unknown');
    // include session customer id and resolved product boutique for debugging
    $diag[] = 'session_cust_id=' . ($customer['cust_id'] ?? 'null');
    if($product_id){
        $prodInfo = getProductBoutique($pdo, $product_id);
        $diag[] = 'resolved_boutique_id=' . ($prodInfo['boutique_id'] ?? 'null');
        $diag[] = 'resolved_boutique_name=' . ($prodInfo['nom_boutique'] ?? 'null');
    }
    // include parsed target group and follow-check if available on coupon debug
    if(!empty($coupon['_parsed_target_group'])){
        $diag[] = 'parsed_target_group=' . json_encode($coupon['_parsed_target_group']);
    }
    if(!empty($coupon['_follow_check'])){
        $diag[] = 'follow_check=' . json_encode($coupon['_follow_check']);
    }
    if($loyalty_applicable && isset($loyalty)){
        $diag[] = 'loyalty_id=' . ($loyalty['id'] ?? 'n/a');
        // try to show threshold if any
        $th = 'none';
        foreach(['threshold','min_order_amount','min_amount','min_total','required_amount'] as $tf){ if(isset($loyalty[$tf])){ $th = $loyalty[$tf]; break; } }
        $diag[] = 'loyalty_threshold=' . $th;
        $diag[] = 'last_order_total=' . customerLastOrderTotal($pdo, $customer['cust_id'] ?? 0);
    }
    // Build a richer debug payload (JSON) to aid troubleshooting. Includes the existing diag strings
    // plus selection debug and usage counters when available.
    $debugPayload = ['diag' => $diag];
    if (!empty($coupon['_selection_debug'])) $debugPayload['selection_debug'] = $coupon['_selection_debug'];
    if (!empty($coupon['id']) && isset($pdo) && $pdo instanceof PDO) {
        try{ $debugPayload['total_used'] = couponTotalUsage($pdo, $coupon['id']); }catch(Throwable $e){ $debugPayload['total_used'] = null; }
        try{ $debugPayload['used_by_user'] = couponUsageByCustomer($pdo, $coupon['id'], $customer['cust_id'] ?? 0); }catch(Throwable $e){ $debugPayload['used_by_user'] = null; }
        $debugPayload['usage_limit'] = $coupon['usage_limit'] ?? null;
        $debugPayload['per_user_limit'] = $coupon['per_user_limit'] ?? null;
    }
    // Also include resolved selection reason if available
    $debugPayload['coupon_applicable'] = $coupon_applicable ? 1 : 0;
    $debugPayload['coupon_reason'] = $coupon_reason ?? null;
    echo "<!-- premium: " . json_encode($debugPayload) . " -->\n";
endif; ?>
