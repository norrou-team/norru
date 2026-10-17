<?php

declare(strict_types=1);

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_commerce_finance.php';
require_once __DIR__ . '/gateways/MaxiCashGateway.php';

function checkout_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function checkout_money($amount, string $currency): string {
    $currency = strtoupper(trim($currency)) ?: 'CDF';
    $decimals = $currency === 'CDF' ? 0 : 2;
    return number_format((float)$amount, $decimals, ',', ' ') . ' ' . $currency;
}

function checkout_request_base(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = $scriptName !== '' ? dirname(dirname($scriptName)) : '/nouru_/app';
    return $scheme . '://' . $host . rtrim($basePath, '/');
}

function checkout_callback_base(string $requestBase): string {
    $configured = rtrim((string)getenv('NOURU_PAYMENT_CALLBACK_BASE'), '/');
    if ($configured === '') return $requestBase . '/api_php/api_payment_gateway.php';
    $configuredHost = strtolower((string)(parse_url($configured, PHP_URL_HOST) ?: ''));
    $requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $isLoopback = in_array($configuredHost, ['localhost', '127.0.0.1'], true);
    $isLanRequest = preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)/', $requestHost) === 1;
    return $isLoopback && $isLanRequest ? $requestBase . '/api_php/api_payment_gateway.php' : $configured;
}

function checkout_media_url(string $value, string $base): string {
    $value = trim($value);
    if ($value === '') return '';
    if (preg_match('#^https?://#i', $value)) {
        $path = (string)(parse_url($value, PHP_URL_PATH) ?: '');
        if (str_contains($path, '/nouru_/app/')) {
            $origin = preg_replace('#/00/htdocs/EVANTO/KIMRAH/nouru_/app$#', '', $base);
            return rtrim((string)$origin, '/') . $path;
        }
        return $value;
    }
    $value = ltrim(str_replace('\\', '/', $value), '/');
    if (str_starts_with($value, 'assets/')) return $base . '/' . $value;
    return $base . '/assets/uploads/' . $value;
}

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    http_response_code(400);
    exit('Lien de paiement invalide.');
}

$st = $pdo->prepare("SELECT * FROM nouru_payment_intents WHERE public_token = ? AND provider = 'maxicash' AND status IN ('created','pending') AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
$st->execute([$token]);
$intent = $st->fetch(PDO::FETCH_ASSOC);
if (!$intent) {
    http_response_code(404);
    exit('Paiement introuvable, déjà traité ou expiré.');
}

$customerSt = $pdo->prepare('SELECT cust_name, cust_email, cust_phone FROM tbl_customer WHERE cust_id = ? LIMIT 1');
$customerSt->execute([(int)$intent['customer_id']]);
$customer = $customerSt->fetch(PDO::FETCH_ASSOC) ?: [];

$orderSt = $pdo->prepare('SELECT * FROM tbl_payment WHERE payment_id = ? AND customer_id = ? LIMIT 1');
$orderSt->execute([(string)$intent['payment_id'], (int)$intent['customer_id']]);
$order = $orderSt->fetch(PDO::FETCH_ASSOC) ?: [];

$snapshot = json_decode((string)($intent['checkout_snapshot_json'] ?? ''), true);
if (!is_array($snapshot)) $snapshot = json_decode((string)($order['order_summary_json'] ?? ''), true);
if (!is_array($snapshot)) $snapshot = [];

$items = is_array($snapshot['items'] ?? null) ? $snapshot['items'] : [];
if (!$items) {
    $itemSt = $pdo->prepare('SELECT o.product_id, o.product_name AS name, o.nom_boutique AS boutique, o.quantity, o.unit_price, o.size, o.color, p.p_featured_photo AS image FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? ORDER BY o.id ASC');
    $itemSt->execute([(string)$intent['payment_id']]);
    $items = $itemSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
foreach ($items as &$item) {
    if (trim((string)($item['image'] ?? '')) === '' && (int)($item['product_id'] ?? 0) > 0) {
        $photoSt = $pdo->prepare('SELECT p_featured_photo FROM tbl_product WHERE p_id = ? LIMIT 1');
        $photoSt->execute([(int)$item['product_id']]);
        $item['image'] = (string)($photoSt->fetchColumn() ?: '');
    }
}
unset($item);

$shops = is_array($snapshot['shops'] ?? null) ? $snapshot['shops'] : [];
if (!$shops) {
    $shopSt = $pdo->prepare('SELECT nom_boutique AS name, paid_amount AS total, shipping_amount, currency FROM tbl_payment_boutique WHERE payment_id = ? ORDER BY id ASC');
    $shopSt->execute([(string)$intent['payment_id']]);
    $shops = $shopSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

$location = is_array($snapshot['location'] ?? null) ? $snapshot['location'] : [];
$subtotal = (float)($snapshot['subtotal'] ?? 0);
if ($subtotal <= 0) {
    foreach ($items as $item) {
        $subtotal += (float)($item['unit_price'] ?? $item['price'] ?? 0) * max(1, (int)($item['quantity'] ?? $item['qty'] ?? 1));
    }
}
$shipping = (float)($snapshot['shipping_amount'] ?? $order['shipping_amount'] ?? 0);
$total = (float)$intent['amount'];
$discount = max(0, (float)($snapshot['discount_amount'] ?? ($subtotal + $shipping - $total)));
$currency = strtoupper((string)($intent['currency'] ?? 'CDF')) ?: 'CDF';
$requestBase = checkout_request_base();
$callbackBase = checkout_callback_base($requestBase);
$gateway = new MaxiCashGateway();
$allowedMethods = ['maxicash_wallet', 'mobile_money', 'mpesa', 'airtel_money', 'orange_money', 'africell_money', 'card'];
$selectedMethod = strtolower(trim((string)($_POST['payment_method'] ?? $intent['payment_method'] ?? 'mobile_money')));
if (!in_array($selectedMethod, $allowedMethods, true)) $selectedMethod = 'mobile_money';
$phone = preg_replace('/[^0-9+]/', '', (string)($_POST['phone'] ?? $intent['phone'] ?? $customer['cust_phone'] ?? ''));
$error = '';
$fields = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['confirm'] ?? '') === '1') {
    if (!in_array($selectedMethod, ['maxicash_wallet', 'card'], true) && $phone === '') {
        $error = 'Renseignez le numéro qui recevra la demande de paiement.';
    } else {
        try {
            $pdo->prepare("UPDATE nouru_payment_intents SET payment_method = ?, phone = ?, status = 'pending', updated_at = NOW() WHERE id = ?")
                ->execute([$selectedMethod, $phone ?: null, $intent['id']]);
            $intent['payment_method'] = $selectedMethod;
            $intent['phone'] = $phone;
            $fields = $gateway->formFields($intent, $customer, [
                'success' => $callbackBase . '?provider=maxicash&result=success&token=' . rawurlencode($token),
                'cancel' => $callbackBase . '?provider=maxicash&result=cancel&token=' . rawurlencode($token),
                'decline' => $callbackBase . '?provider=maxicash&result=decline&token=' . rawurlencode($token),
                'notify' => $callbackBase . '?provider=maxicash&webhook=1',
            ]);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$methodLabels = [
    'mobile_money' => 'Mobile Money',
    'mpesa' => 'M-Pesa',
    'airtel_money' => 'Airtel Money',
    'orange_money' => 'Orange Money',
    'africell_money' => 'Africell Money',
    'maxicash_wallet' => 'MaxiCash Wallet',
    'card' => 'Visa / Mastercard',
];
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title>Paiement sécurisé NOURU</title>
  <style>
    :root{color-scheme:dark;--bg:#080611;--card:#151021;--soft:#21182f;--line:#302442;--text:#fff;--muted:#afa7bc;--brand:#7c3aed;--pink:#ec4899;--green:#22c55e}
    *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,system-ui,-apple-system,sans-serif;min-height:100vh}
    .shell{width:min(760px,100%);margin:auto;padding:calc(18px + env(safe-area-inset-top)) 14px calc(28px + env(safe-area-inset-bottom))}
    header{display:flex;align-items:center;gap:12px;margin-bottom:16px}.mark{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,var(--brand),var(--pink));display:grid;place-items:center;font-weight:900}
    h1,h2,p{margin:0}h1{font-size:19px}header p,.muted{color:var(--muted);font-size:12px;margin-top:3px}.secure{margin-left:auto;color:var(--green);font-size:11px;font-weight:800}
    .card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:12px}.title{font-size:13px;font-weight:900;margin-bottom:11px}
    .item{display:grid;grid-template-columns:54px 1fr auto;gap:10px;align-items:center;padding:9px 0;border-top:1px solid var(--line)}.item:first-of-type{border-top:0;padding-top:0}
    .thumb{width:54px;height:54px;border-radius:10px;background:var(--soft);object-fit:cover}.placeholder{display:grid;place-items:center;color:var(--muted);font-size:10px}
    .name{font-size:12px;font-weight:800}.meta{font-size:10px;color:var(--muted);margin-top:3px}.price{font-size:12px;font-weight:900;white-space:nowrap}
    .line{display:flex;justify-content:space-between;gap:12px;padding:5px 0;font-size:12px}.line strong{font-weight:900}.total{border-top:1px solid var(--line);margin-top:7px;padding-top:11px;font-size:16px}
    .address{font-size:12px;line-height:1.55;color:#ded8e8}.method-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
    .method{position:relative}.method input{position:absolute;opacity:0}.method span{display:flex;align-items:center;min-height:48px;padding:10px;border:1px solid var(--line);border-radius:11px;background:var(--soft);font-size:11px;font-weight:800}
    .method input:checked+span{border-color:#a855f7;background:rgba(124,58,237,.22);box-shadow:0 0 0 1px #a855f7 inset}
    label.field{display:block;font-size:11px;font-weight:800;margin:12px 0 6px}input.phone{width:100%;background:var(--soft);border:1px solid var(--line);border-radius:11px;padding:13px;color:#fff;font:inherit}
    .error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.35);color:#fecaca;border-radius:11px;padding:11px;font-size:11px;margin-bottom:10px}
    button{width:100%;border:0;border-radius:11px;padding:14px;background:linear-gradient(90deg,var(--brand),var(--pink));color:#fff;font-weight:900;font-size:13px;margin-top:13px}
    .legal{text-align:center;color:var(--muted);font-size:10px;line-height:1.45;margin-top:10px}.loader{width:38px;height:38px;border:3px solid var(--line);border-top-color:var(--pink);border-radius:50%;animation:s .8s linear infinite;margin:26px auto}@keyframes s{to{transform:rotate(360deg)}}
    @media(min-width:680px){.method-grid{grid-template-columns:repeat(4,minmax(0,1fr))}.shell{padding-left:24px;padding-right:24px}}
  </style>
</head>
<body>
<div class="shell">
  <header><div class="mark">N</div><div><h1>Paiement NOURU</h1><p>Commande <?= checkout_h($intent['payment_id']) ?></p></div><div class="secure">Paiement sécurisé</div></header>

  <?php if (is_array($fields)): ?>
    <div class="card" style="text-align:center;padding:28px 18px">
      <h2 style="font-size:18px">Connexion à MaxiCash</h2>
      <p class="muted" style="margin-top:8px">Votre commande et son montant ont été vérifiés. Ne fermez pas cette fenêtre.</p>
      <div class="loader"></div>
      <form id="maxicash-form" method="post" action="<?= checkout_h($gateway->endpoint()) ?>">
        <?php foreach ($fields as $name => $value): ?><input type="hidden" name="<?= checkout_h($name) ?>" value="<?= checkout_h($value) ?>"><?php endforeach; ?>
        <button type="submit">Continuer maintenant</button>
      </form>
    </div>
    <script>setTimeout(function(){document.getElementById('maxicash-form').submit()},900)</script>
  <?php else: ?>
    <div class="card">
      <div class="title">Votre commande</div>
      <?php foreach ($items as $item):
        $image = checkout_media_url((string)($item['image'] ?? ''), $requestBase);
        $qty = max(1, (int)($item['quantity'] ?? $item['qty'] ?? 1));
        $unit = (float)($item['unit_price'] ?? $item['price'] ?? 0);
      ?>
        <div class="item">
          <?php if ($image !== ''): ?><img class="thumb" src="<?= checkout_h($image) ?>" alt=""><?php else: ?><div class="thumb placeholder">Produit</div><?php endif; ?>
          <div><div class="name"><?= checkout_h($item['name'] ?? $item['product_name'] ?? 'Produit') ?></div><div class="meta"><?= checkout_h($item['boutique'] ?? $item['boutique_name'] ?? '') ?> · Qté <?= $qty ?></div></div>
          <div class="price"><?= checkout_h(checkout_money($unit * $qty, $currency)) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="title">Livraison multi-boutiques</div>
      <?php foreach ($shops as $shop): ?>
        <div class="line"><span><?= checkout_h($shop['name'] ?? $shop['nom_boutique'] ?? 'Boutique') ?></span><strong><?= checkout_h(checkout_money((float)($shop['shipping_amount'] ?? 0), $currency)) ?></strong></div>
      <?php endforeach; ?>
      <div class="address" style="margin-top:9px"><?= checkout_h($location['address'] ?? $order['shipping_address'] ?? '') ?><br><?= checkout_h(implode(' · ', array_filter([$location['commune'] ?? '', $location['city'] ?? '', $location['province'] ?? '', $location['country'] ?? '']))) ?></div>
    </div>

    <div class="card">
      <div class="title">Récapitulatif</div>
      <div class="line"><span>Sous-total</span><strong><?= checkout_h(checkout_money($subtotal, $currency)) ?></strong></div>
      <div class="line"><span>Livraison</span><strong><?= checkout_h(checkout_money($shipping, $currency)) ?></strong></div>
      <?php if ($discount > 0): ?><div class="line" style="color:var(--green)"><span>Coupon et fidélité</span><strong>- <?= checkout_h(checkout_money($discount, $currency)) ?></strong></div><?php endif; ?>
      <div class="line total"><span>Total à payer</span><strong><?= checkout_h(checkout_money($total, $currency)) ?></strong></div>
    </div>

    <form method="post" class="card">
      <input type="hidden" name="token" value="<?= checkout_h($token) ?>">
      <input type="hidden" name="confirm" value="1">
      <div class="title">Choisissez votre moyen de paiement</div>
      <?php if ($error !== ''): ?><div class="error"><?= checkout_h($error) ?></div><?php endif; ?>
      <div class="method-grid">
        <?php foreach ($methodLabels as $key => $label): ?><label class="method"><input type="radio" name="payment_method" value="<?= checkout_h($key) ?>" <?= $selectedMethod === $key ? 'checked' : '' ?>><span><?= checkout_h($label) ?></span></label><?php endforeach; ?>
      </div>
      <label class="field" for="phone">Numéro de paiement</label>
      <input class="phone" id="phone" name="phone" inputmode="tel" value="<?= checkout_h($phone) ?>" placeholder="+243 ...">
      <button type="submit">Payer <?= checkout_h(checkout_money($total, $currency)) ?></button>
      <div class="legal">Les informations de carte et de portefeuille sont saisies uniquement dans l'interface sécurisée MaxiCash.</div>
    </form>
  <?php endif; ?>
</div>
</body>
</html>