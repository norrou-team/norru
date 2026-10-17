<?php
declare(strict_types=1);
/**
 * API livraison NOURU
 *  Client  : addresses | save_address | delete_address | set_default_address | shipments
 *  Vendeur : scan_shipment | handoff_shipment | mark_ready | vendor_shipments
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
require_once __DIR__ . '/_commerce_finance.php';
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_order_fulfillment.php';
require_once __DIR__ . '/_delivery_pro.php';

function dv_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $allowed = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)getenv('NOURU_ALLOWED_ORIGINS')) ?: []));
    $fallback = ['http://localhost', 'http://127.0.0.1', 'http://192.168.', 'http://10.', 'http://172.'];
    foreach (array_merge($allowed, $fallback) as $candidate) {
        if ($origin !== '' && stripos($origin, $candidate) === 0) return $origin;
    }
    return $fallback[0];
}
header('Access-Control-Allow-Origin: ' . dv_allowed_origin());
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

nf_start_session();

function dv_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_GET ?: [], $_POST ?: [], is_array($json) ? $json : []);
}

function dv_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function dv_vendor_boutique(PDO $pdo, int $actorId, int $requestedBoutiqueId): ?array {
    if (nf_customer_type() === 'admin') {
        $st = $pdo->prepare('SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requestedBoutiqueId]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    $sql = 'SELECT id, nom_boutique, id_proprietaire FROM tbl_boutiques WHERE id_proprietaire = ?';
    $params = [$actorId];
    if ($requestedBoutiqueId > 0) { $sql .= ' AND id = ?'; $params[] = $requestedBoutiqueId; }
    $st = $pdo->prepare($sql . ' ORDER BY actif DESC, id DESC LIMIT 1');
    $st->execute($params);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function dv_shipment(PDO $pdo, string $paymentId, int $boutiqueId): ?array {
    $st = $pdo->prepare('SELECT * FROM nouru_shipments WHERE payment_id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$paymentId, $boutiqueId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function dv_decode_qr(array $input): array {
    $decoded = json_decode((string)($input['qr_payload'] ?? ''), true);
    if (!is_array($decoded) || ($decoded['type'] ?? '') !== 'NOURU_SHIPMENT') {
        dv_json(['success' => false, 'code' => 'not_shipment_qr', 'error' => 'Ce QR Code n\'est pas un bon de remise Nourú.'], 422);
    }
    return ['payment_id' => dp_s($decoded['p'] ?? ''), 'boutique_id' => (int)($decoded['b'] ?? 0), 'token' => dp_s($decoded['t'] ?? '')];
}

/** Contrôle complet d'un QR : boutique, jeton, paiement, annulation, remise déjà faite, expiration. */
function dv_verify(PDO $pdo, int $actorId, array $qr): array {
    $boutique = dv_vendor_boutique($pdo, $actorId, $qr['boutique_id']);
    if (!$boutique || (int)$boutique['id'] !== $qr['boutique_id']) {
        dv_json(['success' => false, 'code' => 'wrong_shop', 'error' => nf_wrong_shop_message($pdo, (int)$qr['boutique_id'], 'livraison')], 403);
    }
    $shipment = $qr['payment_id'] !== '' ? dv_shipment($pdo, $qr['payment_id'], (int)$boutique['id']) : null;
    if (!$shipment || $qr['token'] === '' || !hash_equals((string)$shipment['handoff_token_hash'], dp_token_hash($qr['token']))) {
        dv_json(['success' => false, 'code' => 'invalid_token', 'error' => 'QR Code invalide ou falsifié.'], 422);
    }
    $shipment = dp_sync_shipment($pdo, $shipment);
    $status = (string)$shipment['status'];
    $problem = null;
    $code = 'ok';
    if ($status === 'PENDING_PAYMENT') { $problem = 'Paiement non confirmé : ne préparez pas et ne remettez pas cette commande.'; $code = 'unpaid'; }
    elseif (in_array($status, ['CANCELLED', 'RETURNED'], true)) { $problem = 'Cette commande est annulée : ce QR Code n\'est plus valide.'; $code = 'cancelled'; }
    elseif (!empty($shipment['handed_at']) || in_array($status, ['DELIVERED', 'PICKED_UP_BY_COURIER', 'IN_TRANSIT', 'ARRIVING'], true)) {
        $problem = 'Cette commande a déjà été remise' . (!empty($shipment['handed_at']) ? ' le ' . date('d/m/Y à H:i', strtotime((string)$shipment['handed_at'])) : '') . '.';
        $code = 'already_used';
    } elseif (!empty($shipment['handoff_expires_at']) && strtotime((string)$shipment['handoff_expires_at']) < time()) { $problem = 'Ce QR Code a expiré.'; $code = 'expired'; }
    return [$boutique, $shipment, $problem, $code];
}

function dv_items(PDO $pdo, string $paymentId, int $boutiqueId): array {
    require_once __DIR__ . '/_media_url.php';
    $st = $pdo->prepare('SELECT o.product_name, o.nom_boutique, o.quantity, o.size, o.color, o.unit_price, p.p_featured_photo FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? AND o.nom_boutique IN (SELECT nom_boutique FROM tbl_boutiques WHERE id = ?) ORDER BY o.id ASC');
    $st->execute([$paymentId, $boutiqueId]);
    $base = nouru_web_base();
    return array_map(static fn($i) => ['name' => (string)$i['product_name'], 'qty' => (int)$i['quantity'], 'size' => (string)$i['size'], 'color' => (string)$i['color'], 'unit_price' => (float)$i['unit_price'], 'image' => nouru_media_url((string)($i['p_featured_photo'] ?? ''), (string)$i['nom_boutique'], $base)], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

/** Informations strictement utiles à la boutique (pas d'e-mail ni de photo du client). */
function dv_vendor_view(PDO $pdo, array $shipment, array $boutique): array {
    $p = dp_shipment_payload($pdo, $shipment, false);
    $addr = $p['address'];
    $pay = $pdo->prepare('SELECT paid_amount, currency, payment_status, payment_method FROM tbl_payment_boutique WHERE payment_id = ? AND boutique_id = ? LIMIT 1');
    $pay->execute([$shipment['payment_id'], $shipment['boutique_id']]);
    $row = $pay->fetch(PDO::FETCH_ASSOC) ?: [];
    return [
        'payment_id' => (string)$shipment['payment_id'], 'boutique_id' => (int)$shipment['boutique_id'], 'shipment_id' => (int)$shipment['id'],
        'status' => $p['status'], 'status_label' => $p['status_label'], 'paid' => $shipment['status'] !== 'PENDING_PAYMENT',
        'payment_method' => (string)($row['payment_method'] ?? ''), 'amount' => (float)($row['paid_amount'] ?? 0), 'currency' => strtoupper((string)($row['currency'] ?? 'CDF')) ?: 'CDF',
        'delivery' => [
            'zone_label' => $p['zone_label'], 'zone_scope' => $p['zone_scope'], 'courier_type' => $p['courier_type'], 'fee' => $p['amount'], 'is_free' => $p['is_free'],
            'eta_label' => $p['eta_label'],
            'recipient_name' => (string)($addr['recipient_name'] ?? ''), 'recipient_phone' => (string)($addr['phone'] ?? ''),
            'address_line' => $p['address_line'], 'instructions' => (string)($addr['instructions'] ?? ''), 'landmark' => (string)($addr['landmark'] ?? ''),
            'latitude' => $addr['latitude'] ?? null, 'longitude' => $addr['longitude'] ?? null,
        ],
        'items' => dv_items($pdo, (string)$shipment['payment_id'], (int)$shipment['boutique_id']),
        'events' => $p['events'],
    ];
}

/** « Livré demain », « Livré vendredi »… à partir du délai réel de la zone (préparation boutique + trajet). */
function dv_eta_label(array $eta): string {
    $min = (int)($eta['min'] ?? 0);
    $max = (int)($eta['max'] ?? 0);
    if ($max <= 0) return "Livré aujourd'hui";
    if ($max <= 1) return 'Livré demain';
    if ($min === $max && $max <= 6 && !empty($eta['to'])) {
        $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        return 'Livré ' . $days[(int)date('w', strtotime((string)$eta['to']))];
    }
    return $min === $max ? 'Livré sous ' . $max . ' jours' : 'Livré en ' . $min . '–' . $max . ' jours';
}

/** Adresse de référence : celle envoyée par l'application (position), sinon l'adresse du client connecté. */
function dv_reference_address(PDO $pdo, array $input): array {
    $loc = is_array($input['location'] ?? null) ? $input['location'] : [];
    $addr = dp_address($loc);
    if (dp_norm($addr['country']) !== '' && (dp_norm($addr['city']) !== '' || dp_norm($addr['province']) !== '' || dp_norm($addr['commune']) !== '')) return $addr;
    $customerId = nf_customer_id(false);
    if ($customerId <= 0) return $addr;
    $st = $pdo->prepare('SELECT * FROM nouru_customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC LIMIT 1');
    $st->execute([$customerId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) return dp_address($row);
    $c = $pdo->prepare('SELECT delivery_country, delivery_city, delivery_commune, cust_country, cust_city, cust_state FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $c->execute([$customerId]);
    $r = $c->fetch(PDO::FETCH_ASSOC) ?: [];
    $country = dp_s($r['delivery_country'] ?? '') ?: dp_s($r['cust_country'] ?? '');
    if ($country !== '' && ctype_digit($country)) {
        $n = $pdo->prepare('SELECT country_name FROM tbl_country WHERE country_id = ? LIMIT 1');
        $n->execute([(int)$country]);
        $country = dp_s($n->fetchColumn() ?: '');
    }
    return dp_address(['country' => $country, 'city' => dp_s($r['delivery_city'] ?? '') ?: dp_s($r['cust_city'] ?? ''), 'province' => dp_s($r['cust_state'] ?? ''), 'commune' => dp_s($r['delivery_commune'] ?? '')]);
}

$input = dv_input();
$action = strtolower(dp_s($input['action'] ?? 'addresses'));

try {
    dp_ensure_schema($pdo);

    // ── Délais de livraison par boutique (listes de produits, assistant) — public, lecture seule ──────
    if ($action === 'eta_batch') {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', (array)($input['boutique_ids'] ?? []))))), 0, 40);
        $names = array_slice(array_values(array_unique(array_filter(array_map('dp_s', (array)($input['boutique_names'] ?? []))))), 0, 40);
        $byName = [];
        foreach ($names as $name) {
            $st = $pdo->prepare('SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
            $st->execute([$name]);
            $id = (int)$st->fetchColumn();
            if ($id > 0) { $byName[mb_strtolower($name)] = $id; $ids[] = $id; }
        }
        $ids = array_values(array_unique($ids));
        $addr = dv_reference_address($pdo, $input);
        $hasAddr = dp_norm($addr['country']) !== '' && (dp_norm($addr['city']) !== '' || dp_norm($addr['province']) !== '' || dp_norm($addr['commune']) !== '');
        $etas = [];
        foreach ($ids as $bid) {
            $etas[(string)$bid] = null;
            if (!$hasAddr) continue;
            $nameSt = $pdo->prepare('SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
            $nameSt->execute([$bid]);
            $quote = dp_quote_shop($pdo, ['boutique_id' => $bid, 'name' => dp_s($nameSt->fetchColumn() ?: ''), 'subtotal' => 0.0, 'currency' => 'CDF'], ['mode' => 'delivery'], $addr);
            if (($quote['status'] ?? '') === 'ok' && is_array($quote['eta'] ?? null)) {
                $etas[(string)$bid] = [
                    'label' => dv_eta_label($quote['eta']),
                    'days_min' => (int)$quote['eta']['min'],
                    'days_max' => (int)$quote['eta']['max'],
                    'estimated' => !empty($quote['eta']['estimated']),
                    'date_label' => (string)($quote['eta']['date_label'] ?? ''),
                ];
            }
        }
        dv_json(['success' => true, 'location_known' => $hasAddr, 'etas' => (object)$etas, 'names' => (object)$byName]);
    }

    $customerId = nf_customer_id(true);

    // ── Adresses enregistrées ────────────────────────────────────────────────
    if ($action === 'addresses') {
        $st = $pdo->prepare('SELECT * FROM nouru_customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
        $st->execute([$customerId]);
        $rows = array_map(static fn($r) => dp_address($r) + ['is_default' => (int)$r['is_default'] === 1, 'line' => dp_address_line($r)], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
        dv_json(['success' => true, 'addresses' => $rows]);
    }

    if ($action === 'save_address') {
        $a = dp_address(is_array($input['address'] ?? null) ? $input['address'] : $input);
        $id = (int)($input['id'] ?? $a['id']);
        if ($a['recipient_name'] === '') dv_json(['success' => false, 'error' => 'Indiquez le nom du destinataire.'], 422);
        if (strlen(preg_replace('/\D+/', '', $a['phone'])) < 8) dv_json(['success' => false, 'error' => 'Indiquez un numéro de téléphone valide.'], 422);
        if ($a['country'] === '' || ($a['city'] === '' && $a['province'] === '')) dv_json(['success' => false, 'error' => 'Indiquez au moins le pays et la ville.'], 422);
        if ($a['label'] === '') $a['label'] = 'Maison';
        $count = $pdo->prepare('SELECT COUNT(*) FROM nouru_customer_addresses WHERE customer_id = ?');
        $count->execute([$customerId]);
        $isDefault = !empty($input['is_default']) || (int)$count->fetchColumn() === 0;
        $pdo->beginTransaction();
        if ($isDefault) $pdo->prepare('UPDATE nouru_customer_addresses SET is_default = 0 WHERE customer_id = ?')->execute([$customerId]);
        $vals = [$a['label'], $a['recipient_name'], $a['phone'], $a['country'], $a['province'], $a['city'], $a['commune'], $a['quartier'], $a['avenue'], $a['number'], $a['landmark'], $a['latitude'], $a['longitude'], $a['instructions']];
        if ($id > 0) {
            $own = $pdo->prepare('SELECT is_default FROM nouru_customer_addresses WHERE id = ? AND customer_id = ?');
            $own->execute([$id, $customerId]);
            $existing = $own->fetch(PDO::FETCH_ASSOC);
            if (!$existing) { $pdo->rollBack(); dv_json(['success' => false, 'error' => 'Adresse introuvable.'], 404); }
            $pdo->prepare('UPDATE nouru_customer_addresses SET label=?, recipient_name=?, phone=?, country=?, province=?, city=?, commune=?, quartier=?, avenue=?, number=?, landmark=?, latitude=?, longitude=?, instructions=?, is_default = ? WHERE id = ? AND customer_id = ?')
                ->execute(array_merge($vals, [$isDefault ? 1 : (int)$existing['is_default'], $id, $customerId]));
        } else {
            $pdo->prepare('INSERT INTO nouru_customer_addresses (label, recipient_name, phone, country, province, city, commune, quartier, avenue, number, landmark, latitude, longitude, instructions, is_default, customer_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute(array_merge($vals, [$isDefault ? 1 : 0, $customerId]));
            $id = (int)$pdo->lastInsertId();
        }
        $pdo->commit();
        dv_json(['success' => true, 'id' => $id, 'address' => dp_customer_address($pdo, $customerId, $id)]);
    }

    if ($action === 'delete_address' || $action === 'set_default_address') {
        $id = (int)($input['id'] ?? 0);
        $own = dp_customer_address($pdo, $customerId, $id);
        if (!$own) dv_json(['success' => false, 'error' => 'Adresse introuvable.'], 404);
        if ($action === 'delete_address') {
            $pdo->prepare('DELETE FROM nouru_customer_addresses WHERE id = ? AND customer_id = ?')->execute([$id, $customerId]);
            if (!empty($own['is_default'])) $pdo->prepare('UPDATE nouru_customer_addresses SET is_default = 1 WHERE customer_id = ? ORDER BY id DESC LIMIT 1')->execute([$customerId]);
        } else {
            $pdo->prepare('UPDATE nouru_customer_addresses SET is_default = IF(id = ?, 1, 0) WHERE customer_id = ?')->execute([$id, $customerId]);
        }
        dv_json(['success' => true]);
    }

    // ── Suivi client ─────────────────────────────────────────────────────────
    if ($action === 'shipments') {
        $paymentId = dp_s($input['payment_id'] ?? '');
        $sql = 'SELECT s.*, b.nom_boutique FROM nouru_shipments s LEFT JOIN tbl_boutiques b ON b.id = s.boutique_id WHERE s.customer_id = ?';
        $params = [$customerId];
        if ($paymentId !== '') { $sql .= ' AND s.payment_id = ?'; $params[] = $paymentId; }
        $st = $pdo->prepare($sql . ' ORDER BY s.id DESC LIMIT 60');
        $st->execute($params);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $row = dp_sync_shipment($pdo, $row);
            $out[] = dp_shipment_payload($pdo, $row, true) + ['boutique_name' => (string)($row['nom_boutique'] ?? '')];
        }
        dv_json(['success' => true, 'shipments' => $out]);
    }

    // ── Espace vendeur ───────────────────────────────────────────────────────
    if (in_array($action, ['scan_shipment', 'handoff_shipment', 'mark_ready', 'vendor_shipments'], true)) {
        if (!in_array(nf_customer_type(), ['fournisseur', 'admin'], true)) dv_json(['success' => false, 'error' => 'Action réservée au vendeur.'], 403);

        if ($action === 'vendor_shipments') {
            $boutique = dv_vendor_boutique($pdo, $customerId, (int)($input['boutique_id'] ?? 0));
            if (!$boutique) dv_json(['success' => false, 'error' => 'Boutique introuvable.'], 404);
            $st = $pdo->prepare('SELECT * FROM nouru_shipments WHERE boutique_id = ? ORDER BY id DESC LIMIT 100');
            $st->execute([(int)$boutique['id']]);
            $out = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $row = dp_sync_shipment($pdo, $row);
                $out[] = dv_vendor_view($pdo, $row, $boutique);
            }
            dv_json(['success' => true, 'shipments' => $out]);
        }

        if ($action === 'mark_ready') {
            $boutique = dv_vendor_boutique($pdo, $customerId, (int)($input['boutique_id'] ?? 0));
            $paymentId = dp_s($input['payment_id'] ?? '');
            $shipment = $boutique ? dv_shipment($pdo, $paymentId, (int)$boutique['id']) : null;
            if (!$shipment) dv_json(['success' => false, 'error' => 'Expédition introuvable pour cette boutique.'], 404);
            $shipment = dp_sync_shipment($pdo, $shipment);
            if (!in_array($shipment['status'], ['PAID', 'PROCESSING'], true)) dv_json(['success' => false, 'error' => 'Cette commande ne peut pas être marquée prête dans son état actuel (' . dp_status_label((string)$shipment['status']) . ').'], 409);
            dp_shipment_event($pdo, (int)$shipment['id'], 'READY', 'Commande prête, en attente du livreur', 'vendor', $customerId);
            $pdo->prepare("UPDATE nouru_shipments SET status = 'READY' WHERE id = ?")->execute([(int)$shipment['id']]);
            dv_json(['success' => true, 'status' => 'READY', 'status_label' => dp_status_label('READY')]);
        }

        $qr = dv_decode_qr($input);
        [$boutique, $shipment, $problem, $code] = dv_verify($pdo, $customerId, $qr);

        if ($action === 'scan_shipment') {
            dv_json(['success' => true, 'can_release' => $problem === null, 'warning' => $problem, 'code' => $code, 'shipment' => dv_vendor_view($pdo, $shipment, $boutique)]);
        }

        // handoff_shipment : remise au livreur → commande « Expédiée », jeton consommé
        if ($problem !== null) dv_json(['success' => false, 'code' => $code, 'error' => $problem], 409);
        $courierName = mb_substr(dp_s($input['courier_name'] ?? ''), 0, 160);
        $courierPhone = mb_substr(dp_s($input['courier_phone'] ?? ''), 0, 40);
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT handed_at FROM nouru_shipments WHERE id = ? FOR UPDATE');
        $lock->execute([(int)$shipment['id']]);
        if ($lock->fetchColumn()) { $pdo->rollBack(); dv_json(['success' => false, 'code' => 'already_used', 'error' => 'Cette commande vient d\'être remise.'], 409); }
        $pdo->prepare("UPDATE nouru_shipments SET handed_at = NOW(), handed_by = ?, courier_name = ?, courier_phone = ?, status = 'PICKED_UP_BY_COURIER' WHERE id = ?")
            ->execute([$customerId, $courierName !== '' ? $courierName : null, $courierPhone !== '' ? $courierPhone : null, (int)$shipment['id']]);
        dp_shipment_event($pdo, (int)$shipment['id'], 'PICKED_UP_BY_COURIER', $courierName !== '' ? 'Remise à ' . $courierName : 'Remise au livreur', 'vendor', $customerId);
        $pdo->commit();

        $step = null;
        $rowSt = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE payment_id = ? AND boutique_id = ? LIMIT 1');
        $rowSt->execute([(string)$shipment['payment_id'], (int)$boutique['id']]);
        $shopRow = $rowSt->fetch(PDO::FETCH_ASSOC);
        if ($shopRow) {
            if (of_stage(of_s($shopRow['shipping_status'] ?? '')) < 1) of_apply_step($pdo, $shopRow, 'prepare', [], $customerId);
            $shopRow = $rowSt->execute([(string)$shipment['payment_id'], (int)$boutique['id']]) ? $rowSt->fetch(PDO::FETCH_ASSOC) : $shopRow;
            if ($shopRow && of_stage(of_s($shopRow['shipping_status'] ?? '')) < 2) {
                $step = of_apply_step($pdo, $shopRow, 'ship', ['carrier' => $courierName], $customerId);
            }
        }
        $pdo->prepare("UPDATE nouru_shipments SET status = 'IN_TRANSIT' WHERE id = ? AND status = 'PICKED_UP_BY_COURIER'")->execute([(int)$shipment['id']]);
        dp_shipment_event($pdo, (int)$shipment['id'], 'IN_TRANSIT', 'Colis en route vers le client', 'system');
        dv_json(['success' => true, 'message' => 'Remise enregistrée : le client est prévenu que sa commande est en route.', 'status' => 'IN_TRANSIT', 'fulfillment' => $step]);
    }

    dv_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('api_delivery error: ' . $e->getMessage());
    dv_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
