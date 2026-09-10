<?php
declare(strict_types=1);

$mode = strtolower((string)($argv[1] ?? ''));
$value = (string)($argv[2] ?? '');
$sessionDir = __DIR__ . '/.checkout-test-sessions';
if (!is_dir($sessionDir)) mkdir($sessionDir, 0777, true);
ini_set('session.save_path', $sessionDir);
$sid = 'codexcheckout0624';
$_SERVER['HTTP_X_SESSION_ID'] = $sid;
$_SERVER['HTTP_HOST'] = '192.168.1.36';
$_SERVER['REQUEST_METHOD'] = 'GET';

if ($mode === 'seed') {
    require dirname(__DIR__, 3) . '/style/admin/inc/config.php';
    $product = $pdo->query("SELECT p.p_id,p.p_name,p.p_qty,p.p_current_price,p.p_featured_photo,p.nom_boutique FROM tbl_product p LEFT JOIN tbl_boutiques b ON b.nom_boutique=p.nom_boutique WHERE p.p_qty>0 AND b.id IS NOT NULL ORDER BY p.p_id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $customer = $pdo->query("SELECT cust_id,cust_name,cust_email,cust_phone,type_user FROM tbl_customer ORDER BY cust_id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$product || !$customer) throw new RuntimeException('Fixture produit/client introuvable.');
    session_id($sid);
    session_start();
    $_SESSION['customer'] = $customer;
    $_SESSION['cart_p_id'] = [(int)$product['p_id']];
    $_SESSION['cart_variant_id'] = [0];
    $_SESSION['cart_size_id'] = [0];
    $_SESSION['cart_size_name'] = ['M'];
    $_SESSION['cart_color_id'] = [0];
    $_SESSION['cart_color_name'] = ['Test'];
    $_SESSION['cart_p_qty'] = [1];
    $_SESSION['cart_p_current_price'] = [(float)$product['p_current_price']];
    $_SESSION['cart_p_name'] = [(string)$product['p_name']];
    $_SESSION['cart_p_featured_photo'] = [(string)$product['p_featured_photo']];
    $_SESSION['cart_p_boutiques'] = [(string)$product['nom_boutique']];
    session_write_close();
    echo json_encode(['success' => true, 'session_id' => $sid, 'product' => $product, 'customer_id' => $customer['cust_id']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($mode === 'pickup_quote') {
    $_GET = [
        'action' => 'cart_quote',
        'delivery_type' => 'STORE_PICKUP',
        'shipping_country' => 'RDC',
        'shipping_city' => 'Kinshasa',
    ];
    $_SERVER['SCRIPT_NAME'] = '/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php/api_mobile_orders.php';
    require dirname(__DIR__) . '/api_php/api_mobile_orders.php';
}

if ($mode === 'quote') {
    $_GET = [
        'action' => 'cart_quote',
        'shipping_country' => 'RDC',
        'shipping_province' => 'Kinshasa',
        'shipping_city' => 'Kinshasa',
        'shipping_commune' => 'Gombe',
        'shipping_quartier' => 'Centre',
        'shipping_address' => '1 Avenue Test',
    ];
    $_SERVER['SCRIPT_NAME'] = '/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php/api_mobile_orders.php';
    require dirname(__DIR__) . '/api_php/api_mobile_orders.php';
}

if ($mode === 'pickup_order') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_NAME'] = '/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php/api_mobile_orders.php';
    $_POST = [
        'action' => 'create_order',
        'payment_method' => 'COD',
        'delivery_type' => 'STORE_PICKUP',
        'shipping_country' => 'RDC',
        'shipping_city' => 'Kinshasa',
    ];
    require dirname(__DIR__) . '/api_php/api_mobile_orders.php';
}

if ($mode === 'order') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_NAME'] = '/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php/api_mobile_orders.php';
    $_POST = [
        'action' => 'create_order',
        'payment_method' => 'MaxiCash',
        'shipping_country' => 'RDC',
        'shipping_province' => 'Kinshasa',
        'shipping_city' => 'Kinshasa',
        'shipping_commune' => 'Gombe',
        'shipping_quartier' => 'Centre',
        'shipping_address' => '1 Avenue Test',
        'pickup_point' => 'Point NOURU Test',
    ];
    require dirname(__DIR__) . '/api_php/api_mobile_orders.php';
}

if ($mode === 'intent') {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['SCRIPT_NAME'] = '/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php/api_payment_gateway.php';
    $_POST = [
        'action' => 'create_intent',
        'payment_id' => $value,
        'provider' => 'maxicash',
        'payment_method' => 'mobile_money',
        'phone' => '+243810000000',
        'currency' => 'CDF',
    ];
    require dirname(__DIR__) . '/api_php/api_payment_gateway.php';
}

if ($mode === 'checkout') {
    $_GET = ['token' => $value];
    $_SERVER['SCRIPT_NAME'] = '/00/htdocs/EVANTO/KIMRAH/nouru_/app/paiment/nouru_checkout.php';
    require dirname(__DIR__) . '/paiment/nouru_checkout.php';
    exit;
}

if ($mode === 'cleanup') {
    require dirname(__DIR__, 3) . '/style/admin/inc/config.php';
    require dirname(__DIR__) . '/api_php/_commerce_finance.php';
    if ($value !== '') {
        nf_ensure_commerce_runtime_schema($pdo);
        if (!$pdo->inTransaction()) $pdo->beginTransaction();
        nf_release_checkout_resources($pdo, $value, 'Nettoyage test integration.', false, false);
        foreach ([
            'DELETE FROM nouru_payment_webhook_events WHERE event_id LIKE ?' => ['test-' . $value . '%'],
            'DELETE FROM nouru_store_pickup_events WHERE payment_id = ?' => [$value],
            'DELETE FROM nouru_store_pickups WHERE payment_id = ?' => [$value],
            'DELETE FROM nouru_payment_intents WHERE payment_id = ?' => [$value],
            'DELETE FROM tbl_payment_boutique WHERE payment_id = ?' => [$value],
            'DELETE FROM tbl_order WHERE payment_id = ?' => [$value],
            'DELETE FROM tbl_payment WHERE payment_id = ?' => [$value],
        ] as $sql => $params) {
            $pdo->prepare($sql)->execute($params);
        }
        $pdo->commit();
    }
    session_id($sid);
    session_start();
    $_SESSION = [];
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

fwrite(STDERR, "Mode invalide.
");
exit(2);