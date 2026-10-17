<?php
declare(strict_types=1);

require_once __DIR__ . '/_security_bootstrap.php';

function pg_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $allowed = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)getenv('NOURU_ALLOWED_ORIGINS')) ?: ''));
    $fallback = ['http://localhost', 'http://127.0.0.1', 'http://192.168.', 'http://10.', 'http://172.'];
    foreach (array_merge($allowed, $fallback) as $candidate) {
        if ($origin !== '' && stripos($origin, $candidate) === 0) {
            return $origin;
        }
    }
    return $fallback[0];
}

header('Access-Control-Allow-Origin: ' . pg_allowed_origin());
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Nouru-Signature, Flutterwave-Signature, Verif-Hash');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/_commerce_finance.php';
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/paiment/gateways/MaxiCashGateway.php';
require_once dirname(__DIR__) . '/paiment/gateways/FlutterwaveGateway.php';

function pg_header(string $name): string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $key => $value) {
        if (strcasecmp((string)$key, $name) === 0) return trim((string)$value);
    }
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return trim((string)($_SERVER[$serverKey] ?? ''));
}

function pg_base_url(): string {
    $configured = rtrim(nf_s(getenv('NOURU_PAYMENT_PUBLIC_BASE')), '/');
    $requestHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    $configuredHost = $configured !== '' ? (string)(parse_url($configured, PHP_URL_HOST) ?: '') : '';
    $isLoopbackConfig = in_array(strtolower($configuredHost), ['localhost', '127.0.0.1'], true);
    $isLanRequest = preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)/', $requestHost) === 1;
    if ($configured !== '' && !($isLoopbackConfig && $isLanRequest)) return $configured;
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = $scriptName !== '' ? dirname(dirname($scriptName)) : '/nouru_/app';
    $basePath = rtrim($basePath, '/');
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($basePath !== '' ? $basePath : '/nouru_/app');
}

function pg_customer(PDO $pdo, int $custId): array {
    $st = $pdo->prepare('SELECT cust_id, cust_name, cust_email, cust_phone FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $st->execute([$custId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: [];
}

function pg_order(PDO $pdo, string $paymentId, int $custId): ?array {
    $st = $pdo->prepare('SELECT * FROM tbl_payment WHERE payment_id = ? AND customer_id = ? LIMIT 1');
    $st->execute([$paymentId, $custId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function pg_payment_status_key(string $status): string {
    $status = strtolower(trim($status));
    $status = str_replace(['?','?','?','?','?','?','?','?','?','?','?','?'], ['e','e','e','e','a','a','u','u','i','i','o','c'], $status);
    if (function_exists('iconv')) {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $status);
        if (is_string($ascii) && $ascii !== '') $status = strtolower($ascii);
    }
    return preg_replace('/[^a-z0-9]+/', '_', $status) ?: '';
}

function pg_supported_currency(string $currency): string {
    $currency = strtoupper(nf_s($currency));
    return in_array($currency, ['USD', 'EUR', 'CDF'], true) ? $currency : 'CDF';
}

function pg_currency_rate(string $currency): float {
    $rates = ['USD' => 1.0, 'EUR' => 0.92, 'CDF' => 2850.0];
    $currency = pg_supported_currency($currency);
    return $rates[$currency] ?? 1.0;
}

function pg_convert_money(float $amount, string $fromCurrency, string $toCurrency): float {
    $fromCurrency = pg_supported_currency($fromCurrency);
    $toCurrency = pg_supported_currency($toCurrency);
    if ($fromCurrency === $toCurrency) return nf_money($amount);
    $usd = $amount / pg_currency_rate($fromCurrency);
    return nf_money($usd * pg_currency_rate($toCurrency));
}

function pg_convert_snapshot_currency(array $snapshot, string $fromCurrency, string $toCurrency): array {
    $fromCurrency = pg_supported_currency($fromCurrency);
    $toCurrency = pg_supported_currency($toCurrency);
    if ($fromCurrency === $toCurrency) {
        $snapshot['currency'] = $toCurrency;
        return $snapshot;
    }
    foreach ($snapshot['items'] as &$item) {
        $item['unit_price'] = pg_convert_money((float)($item['unit_price'] ?? 0), $fromCurrency, $toCurrency);
    }
    unset($item);
    foreach ($snapshot['shops'] as &$shop) {
        $shop['total'] = pg_convert_money((float)($shop['total'] ?? 0), $fromCurrency, $toCurrency);
        $shop['shipping_amount'] = pg_convert_money((float)($shop['shipping_amount'] ?? 0), $fromCurrency, $toCurrency);
        $shop['currency'] = $toCurrency;
    }
    unset($shop);
    foreach (['subtotal', 'shipping_amount', 'discount_amount', 'total'] as $key) {
        $snapshot[$key] = pg_convert_money((float)($snapshot[$key] ?? 0), $fromCurrency, $toCurrency);
    }
    $snapshot['currency'] = $toCurrency;
    $snapshot['converted_from_currency'] = $fromCurrency;
    return $snapshot;
}

function pg_order_snapshot(PDO $pdo, array $order, string $paymentId): array {
    $stored = json_decode(nf_s($order['order_summary_json'] ?? ''), true);
    $items = is_array($stored['items'] ?? null) ? $stored['items'] : [];
    if (!$items) {
        $st = $pdo->prepare('SELECT o.product_id, o.product_name AS name, o.nom_boutique AS boutique, o.quantity, o.unit_price, o.size, o.color, p.p_featured_photo AS image FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? ORDER BY o.id ASC');
        $st->execute([$paymentId]);
        $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    $shops = [];
    if (nf_table_exists($pdo, 'tbl_payment_boutique')) {
        $st = $pdo->prepare('SELECT boutique_id, nom_boutique AS name, paid_amount AS total, shipping_amount, currency FROM tbl_payment_boutique WHERE payment_id = ? ORDER BY id ASC');
        $st->execute([$paymentId]);
        $shops = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    $productImages = [];
    $productIds = array_values(array_unique(array_filter(array_map(static fn($it) => (int)($it['product_id'] ?? 0), $items))));
    if (!empty($productIds) && nf_table_exists($pdo, 'tbl_product')) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $imgStmt = $pdo->prepare("SELECT p_id, p_featured_photo FROM tbl_product WHERE p_id IN ($placeholders)");
        $imgStmt->execute($productIds);
        foreach ($imgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $imgRow) {
            $productImages[(int)($imgRow['p_id'] ?? 0)] = nf_s($imgRow['p_featured_photo'] ?? '');
        }
    }

    $subtotal = 0.0;
    foreach ($items as &$item) {
        $item['product_id'] = (int)($item['product_id'] ?? 0);
        $item['quantity'] = max(1, (int)($item['quantity'] ?? $item['qty'] ?? 1));
        $item['unit_price'] = nf_money($item['unit_price'] ?? $item['price'] ?? 0);
        $item['name'] = nf_s($item['name'] ?? $item['product_name'] ?? '');
        $item['boutique'] = nf_s($item['boutique'] ?? $item['boutique_name'] ?? '');
        $item['image'] = nf_s($item['image'] ?? $item['p_featured_photo'] ?? ($productImages[$item['product_id']] ?? ''));
        $subtotal += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    unset($item);
    $shipping = nf_money($order['shipping_amount'] ?? ($stored['quote']['shipping_amount'] ?? 0));
    $total = nf_money($order['paid_amount'] ?? 0);
    $discount = max(0, nf_money($subtotal + $shipping - $total));
    $location = is_array($stored['location'] ?? null) ? $stored['location'] : [
        'address' => nf_s($order['shipping_address'] ?? ''),
        'country' => nf_s($order['shipping_country'] ?? ''),
        'province' => nf_s($order['shipping_province'] ?? ''),
        'city' => nf_s($order['shipping_city'] ?? ''),
        'commune' => nf_s($order['shipping_commune'] ?? ''),
        'quartier' => nf_s($order['shipping_quartier'] ?? ''),
        'pickup_point' => nf_s($order['pickup_point'] ?? ''),
    ];
    return [
        'items' => array_values($items),
        'shops' => array_values($shops),
        'subtotal' => nf_money($subtotal),
        'shipping_amount' => $shipping,
        'discount_amount' => nf_money($discount),
        'total' => $total,
        'currency' => strtoupper(nf_s($order['currency'] ?? $stored['quote']['currency'] ?? 'CDF')) ?: 'CDF',
        'location' => $location,
    ];
}

function pg_intent_by_reference(PDO $pdo, string $reference): ?array {
    $st = $pdo->prepare('SELECT * FROM nouru_payment_intents WHERE intent_ref = ? OR provider_reference = ? LIMIT 1');
    $st->execute([$reference, $reference]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function pg_notify_customer(PDO $pdo, int $customerId, string $message): void {
    if ($customerId <= 0 || $message === '' || !nf_table_exists($pdo, 'notification')) return;
    try {
        $cols = array_fill_keys(array_map(static fn($r) => (string)$r['Field'], $pdo->query('SHOW COLUMNS FROM notification')->fetchAll(PDO::FETCH_ASSOC) ?: []), true);
        $insertCols = [];
        $insertVals = [];
        $params = [];
        foreach ([['id_follower', $customerId], ['id_boutique', 0], ['id_product', null], ['notification', $message], ['vues', 0], ['date_du_suiveur', 'NOW()']] as [$col, $value]) {
            if (!isset($cols[$col])) continue;
            $insertCols[] = $col;
            if ($value === 'NOW()') { $insertVals[] = 'NOW()'; } else { $insertVals[] = '?'; $params[] = $value; }
        }
        if ($insertCols) {
            $pdo->prepare('INSERT INTO notification (' . implode(',', $insertCols) . ') VALUES (' . implode(',', $insertVals) . ')')->execute($params);
        }
    } catch (Throwable $e) {
        error_log('pg_notify_customer: ' . $e->getMessage());
    }
}

function pg_set_payment_status(PDO $pdo, array $intent, string $status, string $providerReference = ''): void {
    $normalized = strtolower($status);
    $successful = in_array($normalized, ['successful', 'success', 'succeeded', 'paid', 'completed'], true);
    $failed = in_array($normalized, ['failed', 'declined', 'cancelled', 'canceled'], true);
    $intentStatus = $successful ? 'successful' : ($failed ? ($normalized === 'cancelled' || $normalized === 'canceled' ? 'cancelled' : 'failed') : 'pending');
    $paymentStatus = $successful ? 'Paye' : ($failed ? 'Echoue' : 'En attente');
    $pdo->prepare('UPDATE nouru_payment_intents SET status = ?, provider_reference = COALESCE(NULLIF(?,\'\'), provider_reference), paid_at = CASE WHEN ? = \'successful\' THEN COALESCE(paid_at, NOW()) ELSE paid_at END WHERE id = ?')
        ->execute([$intentStatus, $providerReference, $intentStatus, $intent['id']]);
    $pdo->prepare('UPDATE tbl_payment SET payment_status = ?, txnid = COALESCE(NULLIF(?,\'\'), txnid) WHERE payment_id = ?')
        ->execute([$paymentStatus, $providerReference, $intent['payment_id']]);
    if (nf_table_exists($pdo, 'tbl_payment_boutique')) {
        $pdo->prepare('UPDATE tbl_payment_boutique SET payment_status = ?, txnid = COALESCE(NULLIF(?,\'\'), txnid) WHERE payment_id = ?')
            ->execute([$paymentStatus, $providerReference, $intent['payment_id']]);
    }
    if (nf_table_exists($pdo, 'nouru_payment_intents')) {
        $pdo->prepare("UPDATE nouru_payment_intents SET last_status_at = NOW(), last_webhook_event_id = COALESCE(NULLIF(?,''), last_webhook_event_id) WHERE id = ?")
            ->execute([$providerReference, $intent['id']]);
    }
    if ($successful) {
        nf_finalize_checkout_resources($pdo, (string)$intent['payment_id']);
        // Retrait en boutique : le ticket (QR Code + code à 6 chiffres) est créé dès que le paiement est confirmé
        if (function_exists('nf_create_store_pickups_for_payment')) {
            try {
                nf_create_store_pickups_for_payment($pdo, (string)$intent['payment_id'], 'ready', ['created_from' => 'payment_' . (string)($intent['provider'] ?? 'online')]);
            } catch (Throwable $e) {
                error_log('store pickup ticket: ' . $e->getMessage());
            }
        }
    } elseif ($failed) {
        nf_release_checkout_resources($pdo, (string)$intent['payment_id'], 'Paiement echoue ou annule.', false, false);
        if (nf_table_exists($pdo, 'nouru_affiliate_commissions')) {
            nf_reverse_commissions($pdo, (string)$intent['payment_id'], 'Paiement echoue ou annule.');
        }
    }
    nf_audit($pdo, (int)$intent['customer_id'], 'payment.' . $intentStatus, 'payment_intent', (string)$intent['id'], ['payment_id' => $intent['payment_id'], 'provider' => $intent['provider']]);
    nf_realtime_publish('payment:status', [
        'payment_id' => (string)$intent['payment_id'],
        'status' => $intentStatus,
        'provider' => (string)$intent['provider'],
    ], ['user:' . (int)$intent['customer_id'], 'order:' . (string)$intent['payment_id']]);
}

function pg_verify_flutterwave_signature(string $raw): bool {
    $secretHash = nf_s(getenv('FLW_SECRET_HASH'));
    if ($secretHash === '') return false;
    $signature = pg_header('flutterwave-signature');
    if ($signature !== '') {
        $expected = base64_encode(hash_hmac('sha256', $raw, $secretHash, true));
        return hash_equals($expected, $signature);
    }
    $legacy = pg_header('verif-hash');
    return $legacy !== '' && hash_equals($secretHash, $legacy);
}

function pg_sync_boutique_payment_method(PDO $pdo, string $paymentId, int $custId, string $method): void {
    if (!nf_table_exists($pdo, 'tbl_payment_boutique')) return;
    $hasCustomerId = nf_table_column_exists($pdo, 'tbl_payment_boutique', 'customer_id');
    $sql = 'UPDATE tbl_payment_boutique SET payment_method = ? WHERE payment_id = ?';
    $params = [$method, $paymentId];
    if ($hasCustomerId) {
        $sql .= ' AND customer_id = ?';
        $params[] = $custId;
    }
    $pdo->prepare($sql)->execute($params);
}

function pg_verify_flutterwave_transaction(array $data, array $intent): bool {
    $secretKey = nf_s(getenv('FLW_SECRET_KEY'));
    $transactionId = nf_s($data['id'] ?? $data['transaction_id'] ?? '');
    if ($secretKey === '' || $transactionId === '' || !function_exists('curl_init')) return false;
    $template = nf_s(getenv('FLW_VERIFY_URL_TEMPLATE') ?: 'https://api.flutterwave.com/v3/transactions/%s/verify');
    $url = sprintf($template, rawurlencode($transactionId));
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 18, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secretKey]]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($raw) || $status < 200 || $status >= 300) return false;
    $verified = json_decode($raw, true);
    $payload = is_array($verified) ? ($verified['data'] ?? []) : [];
    $paymentStatus = strtolower(nf_s($payload['status'] ?? ''));
    $reference = nf_s($payload['tx_ref'] ?? $payload['reference'] ?? '');
    $amount = nf_money($payload['amount'] ?? 0);
    $currency = strtoupper(nf_s($payload['currency'] ?? ''));
    return in_array($paymentStatus, ['successful', 'succeeded'], true)
        && hash_equals((string)$intent['intent_ref'], $reference)
        && abs($amount - (float)$intent['amount']) < 0.01
        && $currency === strtoupper((string)$intent['currency']);
}

function pg_verify_maxicash_transaction(array $data, array $intent): bool {
    $reference = nf_s($data['reference'] ?? $data['Reference'] ?? $data['merchantReference'] ?? '');
    if ($reference === '' || !hash_equals((string)$intent['intent_ref'], $reference)) return false;
    $currency = strtoupper(nf_s($data['currency'] ?? $data['Currency'] ?? ''));
    if ($currency !== '' && $currency !== strtoupper((string)$intent['currency'])) return false;
    $rawAmount = $data['amount'] ?? $data['Amount'] ?? null;
    if ($rawAmount !== null && $rawAmount !== '') {
        $received = nf_money($rawAmount);
        $expected = nf_money($intent['amount'] ?? 0);
        $matchesUnits = abs($received - $expected) < 0.01;
        $matchesCents = abs(($received / 100) - $expected) < 0.01;
        if (!$matchesUnits && !$matchesCents) return false;
    }
    return true;
}

function pg_verify_maxicash_signature(string $raw): bool {
    $secret = nf_s(getenv('NOURU_MAXICASH_WEBHOOK_SECRET'));
    if ($secret === '') return false;
    $signature = pg_header('X-Nouru-Signature');
    if ($signature === '') $signature = pg_header('X-MaxiCash-Signature');
    if ($signature === '') $signature = pg_header('X-Signature');
    if ($signature === '') return false;
    $signature = trim(preg_replace('/^sha256=/i', '', $signature) ?? $signature);
    $hex = hash_hmac('sha256', $raw, $secret);
    $base64 = base64_encode(hash_hmac('sha256', $raw, $secret, true));
    return hash_equals($hex, $signature) || hash_equals($base64, $signature);
}
$rawBody = file_get_contents('php://input');
$provider = strtolower(nf_s($_GET['provider'] ?? ''));
$isWebhook = (int)($_GET['webhook'] ?? 0) === 1 || $provider !== '' && nf_s($_GET['result'] ?? '') === '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

try {
    nf_require_schema($pdo);

    if ($isWebhook) {
        $payload = json_decode(is_string($rawBody) ? $rawBody : '', true);
        if (!is_array($payload)) $payload = $_POST ?: [];
        if (!in_array($provider, ['maxicash', 'flutterwave'], true)) nf_json(['success' => false, 'error' => 'Provider invalide.'], 400);
        $eventId = nf_s($payload['id'] ?? $payload['event_id'] ?? $payload['Reference'] ?? $payload['reference'] ?? $payload['tx_ref'] ?? '');
        if ($eventId === '') $eventId = hash('sha256', (string)$rawBody);
        $payloadHash = hash('sha256', (string)$rawBody);
        $signatureValid = false;
        if ($provider === 'flutterwave') {
            $signatureValid = pg_verify_flutterwave_signature((string)$rawBody);
        } else {
            $signatureValid = pg_verify_maxicash_signature((string)$rawBody);
            if (!$signatureValid && nf_s(getenv('NOURU_ALLOW_UNSIGNED_MAXICASH_WEBHOOKS')) === '1') $signatureValid = true;
        }
        if (!$signatureValid) nf_json(['success' => false, 'error' => 'Signature webhook invalide.'], 401);

        $insert = $pdo->prepare('INSERT IGNORE INTO nouru_payment_webhook_events (provider, event_id, event_type, signature_valid, payload_hash, payload_json) VALUES (?,?,?,?,?,?)');
        $insert->execute([$provider, $eventId, nf_s($payload['type'] ?? $payload['event'] ?? ''), 1, $payloadHash, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        if ($insert->rowCount() === 0) nf_json(['success' => true, 'duplicate' => true]);

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $reference = nf_s($data['tx_ref'] ?? $data['reference'] ?? $data['Reference'] ?? '');
        $intent = pg_intent_by_reference($pdo, $reference);
        if (!$intent) nf_json(['success' => false, 'error' => 'Intention de paiement introuvable.'], 404);
        $status = strtolower(nf_s($data['status'] ?? $data['Status'] ?? $payload['status'] ?? 'pending'));
        if ($provider === 'flutterwave' && in_array($status, ['successful', 'succeeded'], true) && !pg_verify_flutterwave_transaction($data, $intent)) {
            nf_json(['success' => false, 'error' => 'Transaction Flutterwave non confirmée.'], 409);
        }
        if ($provider === 'maxicash' && in_array($status, ['successful', 'success', 'succeeded', 'paid', 'completed'], true) && !pg_verify_maxicash_transaction($data, $intent)) {
            nf_json(['success' => false, 'error' => 'Transaction MaxiCash non confirmée: référence, montant ou devise invalide.'], 409);
        }
        $pdo->beginTransaction();
        pg_set_payment_status($pdo, $intent, $status, nf_s($data['id'] ?? $data['transaction_id'] ?? $eventId));
        $pdo->prepare('UPDATE nouru_payment_webhook_events SET processed_at = NOW() WHERE provider = ? AND event_id = ?')->execute([$provider, $eventId]);
        $pdo->commit();
        nf_json(['success' => true]);
    }

    $result = strtolower(nf_s($_GET['result'] ?? ''));
    if ($provider === 'maxicash' && $result !== '') {
        $token = nf_s($_GET['token'] ?? '');
        $st = $pdo->prepare('SELECT * FROM nouru_payment_intents WHERE public_token = ? LIMIT 1');
        $st->execute([$token]);
        $intent = $st->fetch(PDO::FETCH_ASSOC);
        if ($intent && in_array($result, ['cancel', 'decline'], true)) {
            $pdo->beginTransaction();
            pg_set_payment_status($pdo, $intent, $result === 'cancel' ? 'cancelled' : 'failed');
            $pdo->commit();
        }
        header('Content-Type: text/html; charset=utf-8');
        $label = $result === 'success' ? 'Paiement reçu. Vérification en cours.' : ($result === 'cancel' ? 'Paiement annulé.' : 'Paiement refusé.');
        echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="margin:0;background:#090711;color:white;font-family:system-ui;display:grid;place-items:center;min-height:100vh;text-align:center"><main><h1>NOURU</h1><p>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</p><p style="color:#a9a3b7">Vous pouvez revenir dans l&rsquo;application.</p></main></body>';
        exit;
    }

    nf_start_session();
    $custId = nf_customer_id(true);
    $input = nf_input();
    $action = strtolower(nf_s($input['action'] ?? $_GET['action'] ?? 'status'));
    if ($action === 'status') {
        $paymentId = nf_s($input['payment_id'] ?? $_GET['payment_id'] ?? '');
        $st = $pdo->prepare('SELECT intent_ref, payment_id, provider, payment_method, amount, currency, status, checkout_url, provider_reference, paid_at, created_at FROM nouru_payment_intents WHERE customer_id = ? AND payment_id = ? ORDER BY id DESC LIMIT 1');
        $st->execute([$custId, $paymentId]);
        nf_json(['success' => true, 'intent' => $st->fetch(PDO::FETCH_ASSOC) ?: null]);
    }
    if ($action === 'simulate_payment') {
        // Paiement simulé en attendant l'intégration officielle des opérateurs.
        // Passe par pg_set_payment_status : même finalisation qu'un vrai paiement.
        if (strtolower(nf_s(getenv('NOURU_PAYMENT_MODE'))) === 'live') {
            nf_json(['success' => false, 'error' => 'La simulation de paiement est désactivée en production.'], 403);
        }
        $paymentId = nf_s($input['payment_id'] ?? '');
        $method = strtolower(nf_s($input['method'] ?? ''));
        if (!in_array($method, ['mobile_money', 'card'], true)) nf_json(['success' => false, 'code' => 'invalid_method', 'error' => 'Moyen de paiement invalide.'], 422);
        $order = pg_order($pdo, $paymentId, $custId);
        if (!$order) nf_json(['success' => false, 'code' => 'order_not_found', 'error' => 'Commande introuvable.'], 404);
        $currentStatus = strtolower(nf_s($order['payment_status'] ?? ''));
        if (in_array($currentStatus, ['payé', 'paye', 'paid'], true)) nf_json(['success' => false, 'code' => 'already_paid', 'error' => 'Cette commande est déjà payée.'], 409);
        $amount = nf_money($order['paid_amount'] ?? 0);
        $currency = pg_supported_currency((string)($order['currency'] ?? 'CDF'));
        if ($amount <= 0) nf_json(['success' => false, 'code' => 'invalid_amount', 'error' => 'Montant de commande invalide.'], 422);

        $failure = null;
        $phone = '';
        $operator = '';
        $cardLast4 = '';
        if ($method === 'mobile_money') {
            $operator = strtolower(nf_s($input['operator'] ?? ''));
            $digits = preg_replace('/\D/', '', nf_s($input['phone'] ?? ''));
            if (strpos($digits, '243') === 0) $digits = substr($digits, 3);
            $digits = ltrim($digits, '0');
            $prefixes = [
                'mpesa' => ['81', '82', '83'],
                'airtel' => ['97', '98', '99'],
                'orange' => ['80', '84', '85', '89'],
                'africell' => ['90', '91'],
            ];
            if (!isset($prefixes[$operator])) {
                $failure = ['invalid_operator', 'Choisissez votre opérateur Mobile Money.'];
            } elseif (strlen($digits) !== 9) {
                $failure = ['invalid_phone', 'Le numéro doit contenir 9 chiffres après +243.'];
            } elseif (!in_array(substr($digits, 0, 2), $prefixes[$operator], true)) {
                $failure = ['operator_mismatch', 'Ce numéro ne correspond pas à l\'opérateur choisi.'];
            } elseif (substr($digits, -4) === '0000') {
                $failure = ['insufficient_funds', 'Solde Mobile Money insuffisant pour régler cette commande.'];
            } elseif (substr($digits, -4) === '1111') {
                $failure = ['timeout', 'La demande de paiement a expiré sans confirmation sur votre téléphone.'];
            }
            $phone = '+243' . $digits;
        } else {
            $cardLast4 = preg_replace('/\D/', '', nf_s($input['card_last4'] ?? ''));
            $expMonth = (int)($input['exp_month'] ?? 0);
            $expYear = (int)($input['exp_year'] ?? 0);
            if ($expYear > 0 && $expYear < 100) $expYear += 2000;
            $expired = $expMonth < 1 || $expMonth > 12 || $expYear < (int)date('Y') || ($expYear === (int)date('Y') && $expMonth < (int)date('n'));
            if (strlen($cardLast4) !== 4) {
                $failure = ['invalid_card', 'Les informations de la carte sont incomplètes.'];
            } elseif ($expired) {
                $failure = ['card_expired', 'Cette carte a expiré.'];
            } elseif ($cardLast4 === '0002') {
                $failure = ['card_declined', 'Paiement refusé par la banque émettrice.'];
            } elseif ($cardLast4 === '9995') {
                $failure = ['insufficient_funds', 'Fonds insuffisants sur cette carte.'];
            }
        }

        $intentRef = 'SIM-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $token = hash('sha256', $intentRef . '|' . random_bytes(32));
        $provider = $method === 'card' ? 'flutterwave' : 'maxicash';
        $methodKey = $method === 'card' ? 'sim_card' : 'sim_mobile_' . ($operator ?: 'money');
        $snapshotJson = json_encode(['simulation' => true, 'operator' => $operator, 'card_last4' => $cardLast4], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $pdo->prepare("INSERT INTO nouru_payment_intents (intent_ref, public_token, customer_id, payment_id, provider, payment_method, phone, amount, currency, status, checkout_snapshot_json, expires_at) VALUES (?,?,?,?,?,?,?,?,?,'pending',?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))")
            ->execute([$intentRef, $token, $custId, $paymentId, $provider, $methodKey, $phone ?: null, $amount, $currency, $snapshotJson]);
        $intentId = (int)$pdo->lastInsertId();
        $intent = ['id' => $intentId, 'intent_ref' => $intentRef, 'customer_id' => $custId, 'payment_id' => $paymentId, 'provider' => $provider, 'payment_method' => $methodKey, 'phone' => $phone, 'amount' => $amount, 'currency' => $currency];

        if ($failure) {
            // Échec : la commande reste en attente pour permettre un nouvel essai.
            $pdo->prepare("UPDATE nouru_payment_intents SET status = 'failed', provider_reference = ? WHERE id = ?")->execute([$intentRef, $intentId]);
            nf_audit($pdo, $custId, 'payment.simulation_failed', 'payment_intent', (string)$intentId, ['payment_id' => $paymentId, 'code' => $failure[0]]);
            pg_notify_customer($pdo, $custId, 'Paiement non abouti – Commande ' . $paymentId . ' : ' . $failure[1] . ' Aucun montant n\'a été débité. Vous pouvez réessayer depuis votre panier dans les 30 minutes.');
            nf_json(['success' => false, 'code' => $failure[0], 'error' => $failure[1], 'reference' => $intentRef]);
        }

        $methodLabel = $method === 'card' ? 'Carte Visa' : 'Mobile Money';
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE tbl_payment SET payment_method = ? WHERE payment_id = ? AND customer_id = ?')->execute([$methodLabel, $paymentId, $custId]);
        pg_sync_boutique_payment_method($pdo, $paymentId, $custId, $methodLabel);
        pg_set_payment_status($pdo, $intent, 'successful', $intentRef);
        $pdo->commit();
        $paidWith = $method === 'card'
            ? 'carte se terminant par ' . $cardLast4
            : 'Mobile Money (' . ['mpesa' => 'M-Pesa', 'airtel' => 'Airtel Money', 'orange' => 'Orange Money', 'africell' => 'Afrimoney'][$operator] . ')';
        pg_notify_customer(
            $pdo,
            $custId,
            'Paiement confirmé – Nous avons bien reçu votre paiement de ' . number_format($amount, 2, ',', ' ') . ' ' . $currency
            . ' pour la commande ' . $paymentId . ', réglé par ' . $paidWith . '. Référence : ' . $intentRef
            . '. La boutique prépare votre commande, vous serez informé de chaque étape. Merci pour votre confiance.'
        );
        nf_json([
            'success' => true,
            'reference' => $intentRef,
            'payment_id' => $paymentId,
            'amount' => $amount,
            'currency' => $currency,
            'method' => $methodLabel,
            'paid_at' => date('Y-m-d H:i:s'),
        ]);
    }

    if ($action !== 'create_intent') nf_json(['success' => false, 'error' => 'Action inconnue.'], 400);

    $paymentId = nf_s($input['payment_id'] ?? '');
    $provider = strtolower(nf_s($input['provider'] ?? 'maxicash'));
    if (!in_array($provider, ['maxicash', 'flutterwave'], true)) nf_json(['success' => false, 'error' => 'Moyen de paiement invalide.'], 422);
    $order = pg_order($pdo, $paymentId, $custId);
    if (!$order) nf_json(['success' => false, 'error' => 'Commande introuvable.'], 404);
    if (strtolower(nf_s($order['payment_status'] ?? '')) === 'payé') nf_json(['success' => false, 'error' => 'Cette commande est déjà payée.'], 409);
    $orderCurrency = pg_supported_currency((string)($order['currency'] ?? 'CDF'));
    $amount = nf_money($order['paid_amount'] ?? 0);
    if ($amount <= 0) nf_json(['success' => false, 'error' => 'Montant de commande invalide.'], 422);
    $snapshot = pg_order_snapshot($pdo, $order, $paymentId);
    $currency = $orderCurrency;
    $method = $provider === 'maxicash' ? strtolower(nf_s($input['payment_method'] ?? 'mobile_money')) : 'card';
    $allowedMaxiCashMethods = ['maxicash_wallet', 'mobile_money', 'mpesa', 'airtel_money', 'orange_money', 'africell_money', 'card'];
    if ($provider === 'maxicash' && !in_array($method, $allowedMaxiCashMethods, true)) {
        nf_json(['success' => false, 'error' => 'Mode de paiement MaxiCash invalide.'], 422);
    }
    if ($provider === 'maxicash' && !(new MaxiCashGateway())->configured()) {
        nf_json(['success' => false, 'error' => 'MaxiCash n est pas configuré sur le serveur.'], 503);
    }
    if ($provider === 'flutterwave' && !(new FlutterwaveGateway())->configured()) {
        nf_json(['success' => false, 'error' => 'Flutterwave n est pas configure sur le serveur.'], 503);
    }
    $phone = preg_replace('/[^0-9+]/', '', nf_s($input['phone'] ?? ''));
    $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $existingSt = $pdo->prepare("SELECT * FROM nouru_payment_intents WHERE customer_id = ? AND payment_id = ? AND provider = ? AND status IN ('created','pending') AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY id DESC LIMIT 1");
    $existingSt->execute([$custId, $paymentId, $provider]);
    $existing = $existingSt->fetch(PDO::FETCH_ASSOC);
    if ($existing && strtoupper((string)($existing['currency'] ?? '')) !== $currency) {
        $existing = false;
    }
    if ($existing) {
        $checkoutUrl = $provider === 'maxicash'
            ? pg_base_url() . '/paiment/nouru_checkout.php?token=' . rawurlencode((string)$existing['public_token'])
            : nf_s($existing['checkout_url'] ?? '');
        $pdo->prepare('UPDATE nouru_payment_intents SET payment_method = ?, phone = ?, checkout_url = ?, checkout_snapshot_json = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$method, $phone ?: null, $checkoutUrl, $snapshotJson, $existing['id']]);
        nf_json(['success' => true, 'reused' => true, 'intent' => [
            'reference' => (string)$existing['intent_ref'],
            'payment_id' => $paymentId,
            'provider' => $provider,
            'payment_method' => $method,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'pending',
            'checkout_url' => $checkoutUrl,
            'summary' => $snapshot,
        ]]);
    }

    $intentRef = 'NR-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $token = hash('sha256', $intentRef . '|' . random_bytes(32));
    $st = $pdo->prepare("INSERT INTO nouru_payment_intents (intent_ref, public_token, customer_id, payment_id, provider, payment_method, phone, amount, currency, status, checkout_snapshot_json, expires_at) VALUES (?,?,?,?,?,?,?,?,?,'created',?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))");
    $st->execute([$intentRef, $token, $custId, $paymentId, $provider, $method, $phone ?: null, $amount, $currency, $snapshotJson]);
    $intentId = (int)$pdo->lastInsertId();
    $intent = ['id' => $intentId, 'intent_ref' => $intentRef, 'customer_id' => $custId, 'payment_id' => $paymentId, 'provider' => $provider, 'payment_method' => $method, 'phone' => $phone, 'amount' => $amount, 'currency' => $currency];
    $checkoutUrl = '';
    if ($provider === 'maxicash') {
        $checkoutUrl = pg_base_url() . '/paiment/nouru_checkout.php?token=' . rawurlencode($token);
    } else {
        $gateway = new FlutterwaveGateway();
        $created = $gateway->createHostedPayment($intent, pg_customer($pdo, $custId), pg_base_url() . '/api_php/api_payment_gateway.php?provider=flutterwave&result=return&token=' . rawurlencode($token));
        $checkoutUrl = $created['link'];
        $pdo->prepare('UPDATE nouru_payment_intents SET request_json = ?, response_json = ? WHERE id = ?')->execute([
            json_encode($created['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($created['response'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $intentId,
        ]);
    }
    $pdo->prepare("UPDATE nouru_payment_intents SET checkout_url = ?, status = 'pending' WHERE id = ?")->execute([$checkoutUrl, $intentId]);
    $methodLabel = $provider === 'maxicash' ? 'MaxiCash' : 'Flutterwave';
    $pdo->prepare('UPDATE tbl_payment SET payment_method = ? WHERE payment_id = ? AND customer_id = ?')->execute([$methodLabel, $paymentId, $custId]);
    pg_sync_boutique_payment_method($pdo, $paymentId, $custId, $methodLabel);
    nf_audit($pdo, $custId, 'payment.intent_created', 'payment_intent', (string)$intentId, ['provider' => $provider, 'payment_id' => $paymentId]);
    nf_json(['success' => true, 'intent' => ['reference' => $intentRef, 'payment_id' => $paymentId, 'provider' => $provider, 'payment_method' => $method, 'amount' => $amount, 'currency' => $currency, 'status' => 'pending', 'checkout_url' => $checkoutUrl, 'summary' => $snapshot]]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('api_payment_gateway: ' . $e->getMessage());
    $public = nouru_public_error($e, 'server_error');
    nf_json(['success' => false, 'error' => $public['error'], 'message' => $public['message']], 500);
}


