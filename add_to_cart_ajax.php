<?php
// Allow session binding from mobile clients (send X-Session-Id header)
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}
if (session_status() === PHP_SESSION_NONE) session_start();
include("style/admin/inc/config.php");
require_once __DIR__ . '/analytics_helper.php';
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Erreur inconnue.'];

function nouru_vendor_can_buy(PDO $pdo): bool {
    $customer = $_SESSION['customer'] ?? null;
    if (!is_array($customer)) return true;
    $type = strtolower(trim((string)($customer['type_user'] ?? 'client')));
    if ($type !== 'fournisseur') return true;
    $custId = (int)($customer['cust_id'] ?? $customer['id'] ?? 0);
    if ($custId <= 0) return false;
    try {
        $column = $pdo->prepare("SHOW COLUMNS FROM tbl_customer LIKE 'buyer_mode'");
        $column->execute();
        if (!$column->fetchColumn()) return false;
        $st = $pdo->prepare('SELECT buyer_mode FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$custId]);
        $enabled = (int)($st->fetchColumn() ?: 0) === 1;
        $_SESSION['customer']['buyer_mode'] = $enabled ? 1 : 0;
        return $enabled;
    } catch (Throwable $e) {
        return false;
    }
}

function nouru_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function nouru_currency($value): string {
    $currency = strtoupper(trim((string)$value));
    return in_array($currency, ['USD', 'EUR', 'CDF'], true) ? $currency : 'CDF';
}

if (isset($_POST['form_add_to_cart'])) {
    $product_id = intval($_POST['id'] ?? 0);
    $variant_id = intval($_POST['variant_id'] ?? 0);
    $boutique = htmlspecialchars($_POST['boutique'] ?? '', ENT_QUOTES, 'UTF-8');
    $qty = max(1, intval($_POST['p_qty'] ?? 1));

    if ($product_id <= 0) {
        $response['message'] = 'Produit invalide.';
        echo json_encode($response);
        exit;
    }

    if (!nouru_vendor_can_buy($pdo)) {
        $response['message'] = "Activez le mode achat dans votre profil fournisseur avant d'ajouter un produit au panier.";
        $response['code'] = 'buyer_mode_required';
        echo json_encode($response);
        exit;
    }

    // If a variant_id is provided, prefer variant pricing/stock and metadata
    $variant = null;
    $size_id = intval($_POST['size_id'] ?? 0);
    $color_id = intval($_POST['color_id'] ?? 0);
    $size_name = '';
    $color_name = '';

    if ($variant_id > 0) {
        $currencySelect = nouru_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF' AS product_currency";
        $stmt = $pdo->prepare("SELECT v.*, lp.id AS live_product_id, lp.product_id, p.p_name, p.p_featured_photo, p.nom_boutique, $currencySelect
            FROM tbl_live_product_variants v
            JOIN tbl_live_products lp ON v.live_product_id = lp.id
            JOIN tbl_product p ON lp.product_id = p.p_id
            WHERE v.id = ? AND v.active = 1 LIMIT 1");
        $stmt->execute([$variant_id]);
        $variant = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$variant) {
            $response['message'] = 'Variante introuvable ou inactive.';
            echo json_encode($response);
            exit;
        }
        // override product-level info with variant info
        $product_id = intval($variant['product_id']);
        $color_id = intval($variant['color_id'] ?? 0);
        $size_id = intval($variant['size_id'] ?? 0);
        $variant_stock = intval($variant['stock_live'] ?? 0);
        $variant_price = $variant['price_live'] ?? null;
        if ($variant['stock_live'] === null) {
            $response['message'] = 'Variante sans stock disponible.';
            echo json_encode($response);
            exit;
        }
        // Also reject variants explicitly marked with zero stock and no price
        if (intval($variant['stock_live']) === 0 && ($variant['price_live'] === null || $variant['price_live'] === '')) {
            $response['message'] = 'Variante non disponible.';
            echo json_encode($response);
            exit;
        }
        if ($qty > $variant_stock) {
            $response['message'] = "Stock insuffisant ({$variant_stock} restants).";
            echo json_encode($response);
            exit;
        }
        // fetch color/size names
        if ($size_id > 0) {
            $s = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id=?"); $s->execute([$size_id]); $size_name = $s->fetchColumn() ?: '';
        }
        if ($color_id > 0) {
            $c = $pdo->prepare("SELECT color_name, color_code FROM tbl_color WHERE color_id=?"); $c->execute([$color_id]); $cinfo = $c->fetch(PDO::FETCH_ASSOC); $color_name = $cinfo['color_name'] ?? '';
        }
        // create a minimal product array for session use
        $product = [
            'p_id' => $product_id,
            'p_name' => $variant['p_name'] ?? '',
            'p_featured_photo' => $variant['p_featured_photo'] ?? '',
            'p_current_price' => $variant_price ?? 0,
            'p_qty' => $variant_stock,
            'nom_boutique' => $variant['nom_boutique'] ?? $boutique,
            'product_currency' => nouru_currency($variant['product_currency'] ?? 'CDF')
        ];
        // --- Handle adding variant to session cart (variant path) ---
        // Ensure cart arrays exist (include variant id)
        $keys = ['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_currency','cart_p_name','cart_p_featured_photo','cart_p_boutiques'];
        foreach ($keys as $k) if (!isset($_SESSION[$k])) $_SESSION[$k] = [];

        // Check duplicates by variant id
        $exists = false;
        foreach ($_SESSION['cart_p_id'] as $k => $v) {
            $existingVariantId = $_SESSION['cart_variant_id'][$k] ?? 0;
            if ($variant_id > 0) {
                if ($existingVariantId == $variant_id) { $exists = true; break; }
            }
        }

        if ($exists) {
            $response['message'] = 'Ce produit (variante) est déjà dans votre panier.';
            echo json_encode($response);
            exit;
        }

        // append variant item
        $_SESSION['cart_p_boutiques'][] = $boutique;
        $_SESSION['cart_p_id'][] = $product_id;
        $_SESSION['cart_variant_id'][] = $variant_id > 0 ? $variant_id : 0;
        $_SESSION['cart_size_id'][] = $size_id;
        $_SESSION['cart_size_name'][] = $size_name;
        $_SESSION['cart_color_id'][] = $color_id;
        $_SESSION['cart_color_name'][] = $color_name;
        $_SESSION['cart_p_qty'][] = $qty;
        $_SESSION['cart_p_current_price'][] = $variant_price ?? ($product['p_current_price'] ?? 0);
        $_SESSION['cart_p_currency'][] = nouru_currency($product['product_currency'] ?? 'CDF');
        $_SESSION['cart_p_name'][] = $product['p_name'];
        $_SESSION['cart_p_featured_photo'][] = $product['p_featured_photo'];

        // Track analytics for variant add
        try{
            $boutique_name = $product['nom_boutique'] ?? $boutique;
            $stmt_boutique = $pdo->prepare("SELECT id FROM tbl_boutiques WHERE nom_boutique = ?");
            $stmt_boutique->execute([$boutique_name]);
            $boutique_data = $stmt_boutique->fetch(PDO::FETCH_ASSOC);
            $boutique_id = $boutique_data ? (int)$boutique_data['id'] : null;
            if ($boutique_id) {
                track_analytics_event($pdo, [ 'event_type'=>'add_to_cart','boutique_id'=>$boutique_id,'product_id'=>$product_id,'cust_id'=>$_SESSION['customer']['cust_id'] ?? null,'page'=>'cart','event_value'=>json_encode(['qty'=>$qty,'size'=>$size_name,'color'=>$color_name,'variant_id'=>$variant_id]) ]);
            }
        }catch(Exception $e){ error_log('Analytics add variant error: '.$e->getMessage()); }

        $response['status'] = 'success';
        $response['message'] = 'Variante ajoutée au panier avec succès.';
        $response['cart_count'] = array_sum($_SESSION['cart_p_qty']);
        $response['price'] = (float)($variant_price ?? ($product['p_current_price'] ?? 0));
        $response['currency'] = nouru_currency($product['product_currency'] ?? 'CDF');
        // record live event if present
        try{
            $live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : null;
            if($live_id){
                $payload = json_encode(['product_id'=>$product_id,'variant_id'=>$variant_id,'qty'=>$qty,'boutique'=>$boutique,'size'=>$size_name,'color'=>$color_name]);
                $stmtEv = $pdo->prepare('INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
                $stmtEv->execute([$live_id, $_SESSION['customer']['cust_id'] ?? null, 'activity', 'add_to_cart', $product_id, $payload]);
                try{ $who = $_SESSION['customer']['cust_name'] ?? $_SESSION['customer']['name'] ?? $_SESSION['customer']['display_name'] ?? null; $actor = $who ? $who : 'Quelqu\'un'; $msg = $actor . ' a ajouté ce produit au panier'; $insChat = $pdo->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (?, ?, ?, NOW())'); $insChat->execute([$live_id, $_SESSION['customer']['cust_id'] ?? null, $msg]); }catch(Exception $e){}
            }
        }catch(Exception $e){ }

        echo json_encode($response);
        exit;
    } else {
        $stmt = $pdo->prepare("SELECT * FROM tbl_product WHERE p_id=? AND p_is_active=1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $response['message'] = 'Produit non trouvé.';
            echo json_encode($response);
            exit;
        }
        if ($qty > $product['p_qty']) {
            $response['message'] = "Stock insuffisant ({$product['p_qty']} restants).";
            echo json_encode($response);
            exit;
        }
        // map size/color names if provided
        if ($size_id > 0) {
            $stmt = $pdo->prepare("SELECT size_name FROM tbl_size WHERE size_id=?");
            $stmt->execute([$size_id]);
            $size_name = $stmt->fetchColumn() ?: '';
        }
        if ($color_id > 0) {
            $stmt = $pdo->prepare("SELECT color_name FROM tbl_color WHERE color_id=?");
            $stmt->execute([$color_id]);
            $color_name = $stmt->fetchColumn() ?: '';
        }

        // Initialiser le panier
        $keys = ['cart_p_id','cart_variant_id','cart_size_id','cart_size_name','cart_color_id','cart_color_name','cart_p_qty','cart_p_current_price','cart_p_currency','cart_p_name','cart_p_featured_photo','cart_p_boutiques'];
        foreach ($keys as $k) if (!isset($_SESSION[$k])) $_SESSION[$k] = [];

        $exists = false;
        foreach ($_SESSION['cart_p_id'] as $k => $v) {
            // if variant present, match by variant id; otherwise match by product + size/color
            $existingVariantId = $_SESSION['cart_variant_id'][$k] ?? 0;
            if ($variant_id > 0) {
                if ($existingVariantId == $variant_id) { $exists = true; break; }
            } else {
                if ($v == $product_id && ($_SESSION['cart_size_id'][$k] ?? 0) == $size_id && ($_SESSION['cart_color_id'][$k] ?? 0) == $color_id) { $exists = true; break; }
            }
        }

        if ($exists) {
            $response['message'] = 'Ce produit est déjà dans votre panier.';
        } else {
            $_SESSION['cart_p_boutiques'][] = $boutique;
            $_SESSION['cart_p_id'][] = $product_id;
            $_SESSION['cart_variant_id'][] = $variant_id > 0 ? $variant_id : 0;
            $_SESSION['cart_size_id'][] = $size_id;
            $_SESSION['cart_size_name'][] = $size_name;
            $_SESSION['cart_color_id'][] = $color_id;
            $_SESSION['cart_color_name'][] = $color_name;
            $_SESSION['cart_p_qty'][] = $qty;
            // Use variant price if available, otherwise product current price
            $_SESSION['cart_p_current_price'][] = ($variant && isset($variant_price)) ? $variant_price : ($product['p_current_price'] ?? 0);
            $_SESSION['cart_p_currency'][] = nouru_currency($product['product_currency'] ?? 'CDF');
            $_SESSION['cart_p_name'][] = $product['p_name'];
            $_SESSION['cart_p_featured_photo'][] = $product['p_featured_photo'];

            // Track add_to_cart analytics event
            try {
                // Get boutique_id from product's nom_boutique field or from parameter
                $boutique_name = $product['nom_boutique'] ?? $boutique;
                $stmt_boutique = $pdo->prepare("SELECT id FROM tbl_boutiques WHERE nom_boutique = ?");
                $stmt_boutique->execute([$boutique_name]);
                $boutique_data = $stmt_boutique->fetch(PDO::FETCH_ASSOC);
                $boutique_id = $boutique_data ? (int)$boutique_data['id'] : null;
                
                error_log('Analytics add_to_cart: boutique_name=' . $boutique_name . ', boutique_id=' . ($boutique_id ?? 'NULL'));
                
                if ($boutique_id) {
                    $result = track_analytics_event($pdo, [
                        'event_type' => 'add_to_cart',
                        'boutique_id' => $boutique_id,
                        'product_id' => $product_id,
                        'cust_id' => $_SESSION['customer']['cust_id'] ?? null,
                        'page' => 'cart',
                        'event_value' => json_encode(['qty' => $qty, 'size' => $size_name, 'color' => $color_name])
                    ]);
                    error_log('Analytics add_to_cart: tracking result=' . ($result ? 'success' : 'failed'));
                } else {
                    error_log('Analytics add_to_cart: boutique_id not found for boutique_name=' . $boutique_name);
                }
            } catch (Exception $e) {
                // Log error but don't fail the cart operation
                error_log('Analytics tracking error in add_to_cart: ' . $e->getMessage());
            }

            $response['status'] = 'success';
            $response['message'] = 'Produit ajouté au panier avec succès.';
            $response['cart_count'] = array_sum($_SESSION['cart_p_qty']);
            $response['price'] = (float)(($variant && isset($variant_price)) ? $variant_price : ($product['p_current_price'] ?? 0));
            $response['currency'] = nouru_currency($product['product_currency'] ?? 'CDF');
            // If this request originates from a live (optional live_id), record the event
            try{
                $live_id = isset($_POST['live_id']) ? intval($_POST['live_id']) : null;
                if($live_id){
                    $payload = json_encode(['product_id'=>$product_id,'qty'=>$qty,'boutique'=>$boutique,'size'=>$size_name,'color'=>$color_name]);
                    $stmtEv = $pdo->prepare('INSERT INTO tbl_live_events (live_id, cust_id, event_type, event_action, product_id, payload, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
                    $stmtEv->execute([$live_id, $_SESSION['customer']['cust_id'] ?? null, 'activity', 'add_to_cart', $product_id, $payload]);
                    // also add readable chat message
                    try{
                        $who = isset($_SESSION['customer']['cust_name']) ? $_SESSION['customer']['cust_name'] : (isset($_SESSION['customer']['name']) ? $_SESSION['customer']['name'] : (isset($_SESSION['customer']['display_name']) ? $_SESSION['customer']['display_name'] : null));
                        $actor = $who ? $who : 'Quelqu\'un';
                        $msg = $actor . ' a ajouté ce produit au panier';
                        $insChat = $pdo->prepare('INSERT INTO tbl_live_chat (live_id, cust_id, message, created_at) VALUES (?, ?, ?, NOW())');
                        $insChat->execute([$live_id, $_SESSION['customer']['cust_id'] ?? null, $msg]);
                    }catch(Exception $e){ }
                }
            }catch(Exception $e){
                try{ file_put_contents(__DIR__.'/live_events.log', json_encode(['ts'=>time(),'file'=>'add_to_cart_ajax.php','live_id'=>$live_id,'cust_id'=>$_SESSION['customer']['cust_id'] ?? null,'action'=>'add_to_cart','product_id'=>$product_id,'error'=>$e->getMessage()]) . PHP_EOL, FILE_APPEND | LOCK_EX); }catch(Exception $ee){}
            }
        }
    }
}

echo json_encode($response);
