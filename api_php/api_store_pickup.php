<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
require_once __DIR__ . '/_commerce_finance.php';
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_order_fulfillment.php';

function sp_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $allowed = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)getenv('NOURU_ALLOWED_ORIGINS')) ?: []));
    $fallback = ['http://localhost', 'http://127.0.0.1', 'http://192.168.', 'http://10.', 'http://172.'];
    foreach (array_merge($allowed, $fallback) as $candidate) {
        if ($origin !== '' && stripos($origin, $candidate) === 0) return $origin;
    }
    return $fallback[0];
}

header('Access-Control-Allow-Origin: ' . sp_allowed_origin());
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

nf_start_session();

function sp_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}

function sp_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sp_customer_photo(PDO $pdo, int $custId): string {
    if ($custId <= 0) return '';
    $cols = ['cust_photo', 'photo', 'avatar', 'profile_photo'];
    $available = array_values(array_filter($cols, static fn(string $col): bool => nf_table_column_exists($pdo, 'tbl_customer', $col)));
    if (!$available) return '';
    $expr = implode(', ', array_map(static fn(string $col): string => '`' . $col . '`', $available));
    $st = $pdo->prepare('SELECT COALESCE(' . $expr . ') FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $st->execute([$custId]);
    return nf_s($st->fetchColumn());
}

require_once __DIR__ . '/_media_url.php';

function sp_order_items(PDO $pdo, string $paymentId, int $boutiqueId = 0): array {
    $sql = 'SELECT o.product_id, o.product_name, o.nom_boutique, o.quantity, o.unit_price, o.size, o.color, p.p_featured_photo AS image FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ?';
    $params = [$paymentId];
    if ($boutiqueId > 0) {
        $sql .= ' AND o.nom_boutique IN (SELECT nom_boutique FROM tbl_boutiques WHERE id = ?)';
        $params[] = $boutiqueId;
    }
    $sql .= ' ORDER BY o.id ASC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function sp_pickup_row(PDO $pdo, array $row, bool $includeSecret = true): array {
    $payload = $includeSecret ? nf_store_pickup_payload($row) : [
        'id' => (int)($row['id'] ?? 0),
        'payment_id' => (string)($row['payment_id'] ?? ''),
        'boutique_id' => (int)($row['boutique_id'] ?? 0),
        'public_id' => (string)($row['public_id'] ?? ''),
        'status' => (string)($row['status'] ?? ''),
        'expires_at' => (string)($row['expires_at'] ?? ''),
        'ready_at' => (string)($row['ready_at'] ?? ''),
        'arrived_at' => (string)($row['arrived_at'] ?? ''),
        'confirmed_at' => (string)($row['confirmed_at'] ?? ''),
        'store' => ['name' => (string)($row['store_name'] ?? ''), 'address' => (string)($row['store_address'] ?? ''), 'phone' => (string)($row['store_phone'] ?? '')],
    ];
    $payload['payment_status'] = (string)($row['payment_status'] ?? '');
    $payload['shipping_status'] = (string)($row['shipping_status'] ?? '');
    $payload['amount'] = nf_money($row['paid_amount'] ?? 0);
    $payload['currency'] = strtoupper(nf_s($row['currency'] ?? 'CDF')) ?: 'CDF';
    $payload['client'] = [
        'id' => (int)($row['customer_id'] ?? 0),
        'name' => (string)($row['customer_name'] ?? $row['cust_name'] ?? ''),
        'phone' => (string)($row['customer_phone'] ?? $row['cust_phone'] ?? ''),
        'email' => (string)($row['customer_email'] ?? $row['cust_email'] ?? ''),
        'photo' => (string)($row['customer_photo'] ?? ''),
    ];
    $payload['items'] = $row['items'] ?? [];
    return $payload;
}

function sp_vendor_boutique(PDO $pdo, int $actorId, int $requestedBoutiqueId): ?array {
    $role = nf_customer_type();
    if ($role === 'admin') {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requestedBoutiqueId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
    $sql = 'SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id_proprietaire = ?';
    $params = [$actorId];
    if ($requestedBoutiqueId > 0) { $sql .= ' AND id = ?'; $params[] = $requestedBoutiqueId; }
    $sql .= ' ORDER BY actif DESC, id DESC LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

$input = sp_input();
$action = strtolower(nf_s($input['action'] ?? $_GET['action'] ?? 'my_pickups'));

try {
    $customerId = nf_customer_id(true);
    if (!nf_table_exists($pdo, 'nouru_store_pickups')) sp_json(['success' => false, 'error' => 'Migration retrait boutique requise.', 'migration' => 'db:store-pickup'], 503);

    if ($action === 'my_pickups') {
        $paymentId = nf_s($_GET['payment_id'] ?? $input['payment_id'] ?? '');
        // Rattrapage : commandes payées en retrait boutique sans ticket (paiement en ligne confirmé avant la correction)
        if ($paymentId !== '') {
            try {
                $chk = $pdo->prepare('SELECT payment_status, delivery_type FROM tbl_payment WHERE payment_id = ? AND customer_id = ? LIMIT 1');
                $chk->execute([$paymentId, $customerId]);
                $ord = $chk->fetch(PDO::FETCH_ASSOC) ?: [];
                $has = $pdo->prepare('SELECT COUNT(*) FROM nouru_store_pickups WHERE payment_id = ?');
                $has->execute([$paymentId]);
                if ($ord && in_array(strtoupper(nf_s($ord['delivery_type'] ?? '')), ['STORE_PICKUP', 'MIXED'], true) && of_is_paid(nf_s($ord['payment_status'] ?? '')) && (int)$has->fetchColumn() === 0) {
                    $pdo->beginTransaction();
                    nf_create_store_pickups_for_payment($pdo, $paymentId, 'ready', ['created_from' => 'recovery']);
                    $pdo->commit();
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('pickup recovery: ' . $e->getMessage());
            }
        }
        $sql = 'SELECT sp.*, p.payment_status, p.shipping_status, p.paid_amount, p.currency, p.customer_name, p.customer_email, c.cust_phone AS customer_phone FROM nouru_store_pickups sp JOIN tbl_payment p ON p.payment_id = sp.payment_id LEFT JOIN tbl_customer c ON c.cust_id = sp.customer_id WHERE sp.customer_id = ?';
        $params = [$customerId];
        if ($paymentId !== '') { $sql .= ' AND sp.payment_id = ?'; $params[] = $paymentId; }
        $sql .= ' ORDER BY sp.id DESC LIMIT 80';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $items = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $row['customer_photo'] = sp_customer_photo($pdo, (int)$row['customer_id']);
            $row['items'] = sp_order_items($pdo, (string)$row['payment_id'], (int)$row['boutique_id']);
            $items[] = sp_pickup_row($pdo, $row, true);
        }
        sp_json(['success' => true, 'pickups' => $items, 'count' => count($items)]);
    }

    if ($action === 'vendor_pickups') {
        $boutique = sp_vendor_boutique($pdo, $customerId, (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? 0));
        if (!$boutique) sp_json(['success' => false, 'error' => 'Boutique introuvable ou permission refusee.'], 403);
        $status = nf_s($_GET['status'] ?? $input['status'] ?? '');
        $sql = 'SELECT sp.*, p.payment_status, p.shipping_status, pb.paid_amount, pb.currency, pb.customer_name, pb.customer_email, c.cust_phone AS customer_phone, c.cust_name, c.cust_email, c.cust_phone FROM nouru_store_pickups sp JOIN tbl_payment p ON p.payment_id = sp.payment_id LEFT JOIN tbl_payment_boutique pb ON pb.payment_id = sp.payment_id AND pb.boutique_id = sp.boutique_id LEFT JOIN tbl_customer c ON c.cust_id = sp.customer_id WHERE sp.boutique_id = ?';
        $params = [(int)$boutique['id']];
        if ($status !== '') { $sql .= ' AND sp.status = ?'; $params[] = $status; }
        $sql .= ' ORDER BY FIELD(sp.status,\'ready\',\'client_arrived\',\'paid\',\'pending_payment\',\'confirmed\',\'completed\',\'cancelled\',\'expired\'), sp.created_at DESC LIMIT 150';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $items = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $row['customer_photo'] = sp_customer_photo($pdo, (int)$row['customer_id']);
            $row['items'] = sp_order_items($pdo, (string)$row['payment_id'], (int)$row['boutique_id']);
            $items[] = sp_pickup_row($pdo, $row, false);
        }
        sp_json(['success' => true, 'boutique' => $boutique, 'pickups' => $items, 'count' => count($items)]);
    }

    if ($action === 'mark_arrived') {
        $paymentId = nf_s($input['payment_id'] ?? '');
        $boutiqueId = (int)($input['boutique_id'] ?? 0);
        if ($paymentId === '' || $boutiqueId <= 0) sp_json(['success' => false, 'error' => 'Commande et boutique requises.'], 422);
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM nouru_store_pickups WHERE payment_id = ? AND boutique_id = ? AND customer_id = ? LIMIT 1 FOR UPDATE');
        $st->execute([$paymentId, $boutiqueId, $customerId]);
        $pickup = $st->fetch(PDO::FETCH_ASSOC);
        if (!$pickup) { $pdo->rollBack(); sp_json(['success' => false, 'error' => 'Retrait introuvable.'], 404); }
        if ((string)$pickup['status'] === 'pending_payment') { $pdo->rollBack(); sp_json(['success' => false, 'error' => 'Paiement non confirme.'], 409); }
        $pdo->prepare("UPDATE nouru_store_pickups SET status = 'client_arrived', arrived_at = COALESCE(arrived_at, NOW()) WHERE id = ? AND status IN ('paid','ready','client_arrived')")->execute([(int)$pickup['id']]);
        if (nf_table_column_exists($pdo, 'tbl_payment', 'pickup_arrived_at')) $pdo->prepare("UPDATE tbl_payment SET pickup_status = 'client_arrived', pickup_arrived_at = COALESCE(pickup_arrived_at, NOW()) WHERE payment_id = ?")->execute([$paymentId]);
        nf_store_pickup_event($pdo, (int)$pickup['id'], $paymentId, $boutiqueId, $customerId, 'pickup.client_arrived');
        $pdo->commit();
        nf_realtime_publish('pickup:client_arrived', ['payment_id' => $paymentId, 'boutique_id' => $boutiqueId], ['shop:' . $boutiqueId, 'order:' . $paymentId]);
        sp_json(['success' => true, 'message' => 'Presence signalee a la boutique.']);
    }

    if ($action === 'preview_qr' || $action === 'preview_code') {
        // Vérification du QR / code AVANT remise : le vendeur contrôle le client et les articles.
        $payload = $input;
        if ($action === 'preview_qr' && nf_s($input['qr_payload'] ?? '') !== '') {
            $decoded = json_decode(nf_s($input['qr_payload']), true);
            if (!is_array($decoded) || ($decoded['type'] ?? '') !== 'NOURU_STORE_PICKUP') sp_json(['success' => false, 'error' => 'Ce QR Code n\'est pas un ticket de retrait Nourú.'], 422);
            $payload = array_merge($payload, $decoded);
        }
        $boutique = sp_vendor_boutique($pdo, $customerId, (int)($payload['boutique_id'] ?? $input['boutique_id'] ?? 0));
        // QR d'une autre boutique : refus qui nomme la boutique concernée.
        if (!$boutique && $action === 'preview_qr' && (int)($payload['boutique_id'] ?? 0) > 0) {
            sp_json(['success' => false, 'code' => 'wrong_shop', 'error' => nf_wrong_shop_message($pdo, (int)$payload['boutique_id'])], 403);
        }
        if (!$boutique) sp_json(['success' => false, 'error' => 'Vendeur non autorisé pour cette boutique.'], 403);
        $boutiqueId = (int)$boutique['id'];
        $mode = $action === 'preview_code' ? 'code' : 'token';
        $secret = $mode === 'code' ? nf_s($payload['code'] ?? '') : nf_s($payload['token'] ?? '');
        if ($secret === '') sp_json(['success' => false, 'error' => 'Code de retrait incomplet.'], 422);
        $paymentId = nf_s($payload['payment_id'] ?? '');
        if ($mode === 'code' && $paymentId === '') {
            // Code à 6 chiffres saisi seul : recherche parmi les retraits actifs de la boutique
            $st = $pdo->prepare("SELECT * FROM nouru_store_pickups WHERE boutique_id = ? AND status IN ('paid','ready','client_arrived') ORDER BY id DESC LIMIT 200");
            $st->execute([$boutiqueId]);
            $pickup = null;
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                if (hash_equals((string)$row['code_hash'], nf_store_pickup_hash($secret))) { $pickup = $row; break; }
            }
        } else {
            $st = $pdo->prepare('SELECT * FROM nouru_store_pickups WHERE payment_id = ? AND boutique_id = ? LIMIT 1');
            $st->execute([$paymentId, $boutiqueId]);
            $pickup = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($pickup && !hash_equals($mode === 'code' ? (string)$pickup['code_hash'] : (string)$pickup['token_hash'], nf_store_pickup_hash($secret))) {
                $pdo->prepare('UPDATE nouru_store_pickups SET attempts = attempts + 1, last_attempt_at = NOW() WHERE id = ?')->execute([(int)$pickup['id']]);
                $pickup = null;
            }
        }
        if (!$pickup) sp_json(['success' => false, 'error' => 'QR Code ou code de retrait invalide pour votre boutique.'], 422);
        $status = (string)$pickup['status'];
        $warning = '';
        if (in_array($status, ['confirmed', 'completed'], true)) $warning = 'Cette commande a déjà été remise le ' . date('d/m/Y à H:i', strtotime((string)$pickup['confirmed_at'])) . '.';
        elseif ($status === 'pending_payment') $warning = 'Paiement non confirmé : ne remettez pas la commande.';
        elseif (in_array($status, ['cancelled', 'expired'], true) || strtotime((string)$pickup['expires_at']) < time()) $warning = 'Ce ticket de retrait a expiré.';
        $pay = $pdo->prepare('SELECT p.payment_status, p.paid_amount, p.currency, p.payment_method, c.cust_name, c.cust_phone, c.cust_email FROM tbl_payment p LEFT JOIN tbl_customer c ON c.cust_id = p.customer_id WHERE p.payment_id = ? LIMIT 1');
        $pay->execute([(string)$pickup['payment_id']]);
        $p = $pay->fetch(PDO::FETCH_ASSOC) ?: [];
        $shopAmount = $pdo->prepare('SELECT paid_amount, currency FROM tbl_payment_boutique WHERE payment_id = ? AND (boutique_id = ? OR nom_boutique = ?) LIMIT 1');
        $shopAmount->execute([(string)$pickup['payment_id'], $boutiqueId, (string)$boutique['nom_boutique']]);
        $sa = $shopAmount->fetch(PDO::FETCH_ASSOC) ?: [];
        sp_json([
            'success' => true,
            'can_release' => $warning === '',
            'warning' => $warning,
            'mode' => $mode,
            'secret' => $secret,
            'pickup' => [
                'payment_id' => (string)$pickup['payment_id'],
                'boutique_id' => $boutiqueId,
                'public_id' => (string)$pickup['public_id'],
                'status' => $status,
                'expires_at' => (string)$pickup['expires_at'],
                'paid' => of_is_paid((string)($p['payment_status'] ?? '')),
                'payment_method' => (string)($p['payment_method'] ?? ''),
                'amount' => (float)($sa['paid_amount'] ?? $p['paid_amount'] ?? 0),
                'currency' => strtoupper((string)($sa['currency'] ?? $p['currency'] ?? 'CDF')) ?: 'CDF',
                'client' => [
                    'name' => (string)($p['cust_name'] ?? ''),
                    'phone' => (string)($p['cust_phone'] ?? ''),
                    'email' => (string)($p['cust_email'] ?? ''),
                    'photo' => sp_customer_photo($pdo, (int)$pickup['customer_id']),
                ],
                'items' => array_map(static fn($i) => [
                    'name' => (string)($i['product_name'] ?? ''),
                    'qty' => (int)($i['quantity'] ?? 1),
                    'size' => (string)($i['size'] ?? ''),
                    'color' => (string)($i['color'] ?? ''),
                    'unit_price' => (float)($i['unit_price'] ?? 0),
                    'image' => nouru_media_url((string)($i['image'] ?? ''), (string)($i['nom_boutique'] ?? ''), nouru_web_base()),
                ], sp_order_items($pdo, (string)$pickup['payment_id'], $boutiqueId)),
            ],
        ]);
    }
    if ($action === 'validate_qr' || $action === 'validate_code') {
        $payload = $input;
        if ($action === 'validate_qr' && nf_s($input['qr_payload'] ?? '') !== '') {
            $decoded = json_decode(nf_s($input['qr_payload']), true);
            if (is_array($decoded)) $payload = array_merge($payload, $decoded);
        }
        $paymentId = nf_s($payload['payment_id'] ?? '');
        $boutiqueId = (int)($payload['boutique_id'] ?? 0);
        $boutique = sp_vendor_boutique($pdo, $customerId, $boutiqueId);
        if (!$boutique) sp_json(['success' => false, 'code' => 'wrong_shop', 'error' => $boutiqueId > 0 ? nf_wrong_shop_message($pdo, $boutiqueId) : 'Vendeur non autorisé pour cette boutique.'], 403);
        $boutiqueId = (int)$boutique['id'];
        $secret = $action === 'validate_code' ? nf_s($payload['code'] ?? '') : nf_s($payload['token'] ?? '');
        if ($paymentId === '' || $secret === '') sp_json(['success' => false, 'error' => 'Code de retrait incomplet.'], 422);
        $result = nf_validate_store_pickup($pdo, $paymentId, $boutiqueId, $customerId, $secret, $action === 'validate_code' ? 'code' : 'token');
        if (!empty($result['success']) && empty($result['already_confirmed'])) {
            // Clôture normalisée : statut Retirée, historique, facture PDF, notification et invitation à donner un avis
            of_after_pickup_confirmed($pdo, $paymentId, $boutiqueId, $customerId);
            $inv = of_find_invoice($pdo, $paymentId, (string)$boutique['nom_boutique']);
            if ($inv) $result['invoice'] = ['number' => $inv['number'], 'pdf_url' => $inv['pdf_url']];
        }
        sp_json($result, !empty($result['success']) ? 200 : 422);
    }

    sp_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('api_store_pickup error: ' . $e->getMessage());
    sp_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
