<?php
declare(strict_types=1);

/**
 * Réductions personnelles négociées (voir _cart_offers.php).
 *
 * Vendeur (sa boutique) :
 *   GET  ?action=carts                         → clients ayant ses produits en panier (photo, prix, quantité, offre en cours)
 *   POST {action: "grant", customer_id, product_id, type: percent|fixed, value, note?, hours?}
 *   POST {action: "revoke", offer_id}
 * Client :
 *   GET  ?action=mine                          → ses réductions actives
 */
require_once __DIR__ . '/_security_bootstrap.php';
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_commerce_finance.php';
require_once __DIR__ . '/_cart_offers.php';
require_once __DIR__ . '/_media_url.php';

header('Content-Type: application/json; charset=utf-8');
nouru_apply_api_cors();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
nf_start_session();

function co_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function co_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_GET ?: [], $_POST ?: [], is_array($json) ? $json : []);
}

function co_money_text(float $v, string $cur): string {
    return strtoupper($cur) === 'USD' ? number_format($v, 2, ',', ' ') . ' USD' : number_format($v, 0, ',', ' ') . ' FC';
}

/** Message dans la conversation boutique ↔ client (carte « réduction accordée » dans le chat). */
function co_chat_message(PDO $pdo, int $boutiqueId, int $ownerId, int $customerId, string $message, string $preview): void {
    $st = $pdo->prepare('SELECT conv_id FROM tbl_conversations WHERE cust_id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$customerId, $boutiqueId]);
    $convId = (int)($st->fetchColumn() ?: 0);
    if ($convId > 0) {
        $pdo->prepare("UPDATE tbl_conversations SET last_message = ?, last_update = NOW(), status = 'active', archived_by_cust = 0 WHERE conv_id = ?")->execute([$preview, $convId]);
    } else {
        $pdo->prepare("INSERT INTO tbl_conversations (cust_id, boutique_id, last_message, last_update, status) VALUES (?, ?, ?, NOW(), 'active')")->execute([$customerId, $boutiqueId, $preview]);
        $convId = (int)$pdo->lastInsertId();
    }
    $pdo->prepare('INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu, created_at, media) VALUES (?, ?, ?, ?, 0, 0, NOW(), NULL)')
        ->execute([$convId, $ownerId, $customerId, $message]);
}

try {
    $actorId = nf_customer_id(true);
    $input = co_input();
    $action = strtolower(nf_s($input['action'] ?? 'carts'));
    nco_tables($pdo);

    if ($action === 'mine') {
        $st = $pdo->prepare("SELECT o.*, p.p_name, p.p_current_price, b.nom_boutique FROM nouru_cart_offers o
            JOIN tbl_product p ON p.p_id = o.product_id LEFT JOIN tbl_boutiques b ON b.id = o.boutique_id
            WHERE o.customer_id = ? AND o.status = 'active' AND (o.expires_at IS NULL OR o.expires_at > NOW()) ORDER BY o.id DESC LIMIT 50");
        $st->execute([$actorId]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $o) {
            $out[] = nco_offer_payload($o, (float)$o['p_current_price']) + ['product_id' => (int)$o['product_id'], 'product_name' => (string)$o['p_name'], 'boutique_name' => (string)($o['nom_boutique'] ?? '')];
        }
        co_json(['success' => true, 'offers' => $out]);
    }

    // ── Vendeur ──
    $shopSt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY actif DESC, id DESC LIMIT 1');
    $shopSt->execute([$actorId]);
    $shop = $shopSt->fetch(PDO::FETCH_ASSOC);
    if (!$shop) co_json(['success' => false, 'error' => 'Aucune boutique pour ce compte.'], 403);
    $boutiqueId = (int)$shop['id'];
    $currencyExpr = nf_table_column_exists($pdo, 'tbl_product', 'product_currency') ? 'p.product_currency' : "'CDF'";

    if ($action === 'carts') {
        // Paniers mis à jour depuis 30 jours, produits de cette boutique uniquement.
        $st = $pdo->prepare("SELECT s.customer_id, s.product_id, s.qty, s.size_name, s.color_name, s.updated_at,
                p.p_name, p.p_current_price, p.p_old_price, p.p_featured_photo, p.p_qty, $currencyExpr AS currency,
                c.cust_name, c.photo_profil, c.last_activity
            FROM nouru_cart_snapshots s
            JOIN tbl_product p ON p.p_id = s.product_id
            LEFT JOIN tbl_customer c ON c.cust_id = s.customer_id
            WHERE s.boutique_id = ? AND s.customer_id <> ? AND s.updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY s.updated_at DESC LIMIT 300");
        $st->execute([$boutiqueId, $actorId]);
        $base = nouru_web_base();
        $customers = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $cid = (int)$r['customer_id'];
            if (!isset($customers[$cid])) {
                $photo = trim((string)($r['photo_profil'] ?? ''));
                $customers[$cid] = [
                    'customer_id' => $cid,
                    'name' => trim((string)($r['cust_name'] ?? '')) ?: 'Client',
                    'photo' => $photo !== '' ? nouru_media_url(strpos($photo, '/') === false ? 'assets/uploads/profil/' . $photo : $photo, '', $base) : null,
                    'online' => !empty($r['last_activity']) && strtotime((string)$r['last_activity']) > time() - 180,
                    'updated_at' => (string)$r['updated_at'],
                    'items' => [],
                    'total' => [],
                ];
            }
            $price = (float)$r['p_current_price'];
            $offer = nco_active_offer($pdo, $cid, (int)$r['product_id']);
            if ($offer && (int)$offer['boutique_id'] !== $boutiqueId) $offer = null;
            $unit = $offer ? nco_apply($price, $offer) : $price;
            $cur = strtoupper((string)($r['currency'] ?? 'CDF')) ?: 'CDF';
            $customers[$cid]['items'][] = [
                'product_id' => (int)$r['product_id'],
                'name' => (string)$r['p_name'],
                'image' => nouru_media_url((string)($r['p_featured_photo'] ?? ''), (string)$shop['nom_boutique'], $base),
                'qty' => (int)$r['qty'],
                'size' => (string)$r['size_name'],
                'color' => (string)$r['color_name'],
                'price' => $price,
                'final_price' => $unit,
                'currency' => $cur,
                'stock' => (int)$r['p_qty'],
                'on_sale' => (float)$r['p_old_price'] > $price,
                'offer' => $offer ? nco_offer_payload($offer, $price) : null,
            ];
            $customers[$cid]['total'][$cur] = round(($customers[$cid]['total'][$cur] ?? 0) + $unit * (int)$r['qty'], 2);
        }
        co_json(['success' => true, 'boutique_id' => $boutiqueId, 'customers' => array_values($customers)]);
    }

    if ($action === 'grant') {
        $customerId = (int)($input['customer_id'] ?? 0);
        $productId = (int)($input['product_id'] ?? 0);
        $type = nf_s($input['type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $value = round((float)str_replace(',', '.', (string)($input['value'] ?? 0)), 2);
        $hours = max(1, min(168, (int)($input['hours'] ?? 48)));
        $note = mb_substr(trim((string)($input['note'] ?? '')), 0, 255);
        if ($customerId <= 0 || $productId <= 0 || $customerId === $actorId) co_json(['success' => false, 'error' => 'Client ou produit invalide.'], 422);

        $p = $pdo->prepare("SELECT p.p_name, p.p_current_price, $currencyExpr AS currency FROM tbl_product p WHERE p.p_id = ? AND p.nom_boutique = ? LIMIT 1");
        $p->execute([$productId, (string)$shop['nom_boutique']]);
        $product = $p->fetch(PDO::FETCH_ASSOC);
        if (!$product) co_json(['success' => false, 'error' => 'Ce produit n\'appartient pas à votre boutique.'], 403);
        $price = (float)$product['p_current_price'];
        $cur = strtoupper((string)($product['currency'] ?? 'CDF')) ?: 'CDF';
        if ($type === 'percent' && ($value <= 0 || $value > NCO_MAX_PERCENT)) co_json(['success' => false, 'error' => 'Réduction entre 1 et ' . NCO_MAX_PERCENT . ' %.'], 422);
        if ($type === 'fixed' && ($value <= 0 || $value >= $price)) co_json(['success' => false, 'error' => 'Le montant doit être inférieur au prix du produit (' . co_money_text($price, $cur) . ').'], 422);
        // Le client doit avoir ce produit en panier (offre négociée, pas une remise générale).
        $inCart = $pdo->prepare('SELECT 1 FROM nouru_cart_snapshots WHERE customer_id = ? AND product_id = ? LIMIT 1');
        $inCart->execute([$customerId, $productId]);
        if (!$inCart->fetchColumn()) co_json(['success' => false, 'error' => 'Ce produit n\'est plus dans le panier du client.'], 409);

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE nouru_cart_offers SET status = 'replaced' WHERE customer_id = ? AND product_id = ? AND boutique_id = ? AND status = 'active'")->execute([$customerId, $productId, $boutiqueId]);
            $pdo->prepare("INSERT INTO nouru_cart_offers (boutique_id, customer_id, product_id, discount_type, discount_value, base_price, currency, note, status, expires_at, created_by)
                VALUES (?,?,?,?,?,?,?,?, 'active', DATE_ADD(NOW(), INTERVAL ? HOUR), ?)")
                ->execute([$boutiqueId, $customerId, $productId, $type, $value, $price, $cur, $note !== '' ? $note : null, $hours, $actorId]);
            $offerId = (int)$pdo->lastInsertId();
            $offer = ['id' => $offerId, 'discount_type' => $type, 'discount_value' => $value, 'currency' => $cur, 'note' => $note, 'expires_at' => date('Y-m-d H:i:s', time() + $hours * 3600)];
            $newPrice = nco_apply($price, $offer);
            // Carte « réduction accordée » dans la conversation (le client la voit aussi dans son panier).
            $card = json_encode(['pid' => $productId, 'n' => (string)$product['p_name'], 'old' => co_money_text($price, $cur), 'new' => co_money_text($newPrice, $cur), 'l' => nco_label($offer), 'h' => $hours], JSON_UNESCAPED_SLASHES); // accents échappés : tbl_messages est en latin1
            $text = '[[NO:' . $card . ']]' . "\n" . 'Réduction accordée sur « ' . $product['p_name'] . ' » : ' . co_money_text($newPrice, $cur) . ' au lieu de ' . co_money_text($price, $cur) . '. Elle est déjà appliquée dans votre panier.' . ($note !== '' ? "\n" . $note : '');
            co_chat_message($pdo, $boutiqueId, $actorId, $customerId, $text, 'Réduction accordée : ' . $product['p_name']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        co_json(['success' => true, 'offer' => nco_offer_payload($offer, $price), 'message' => 'Réduction envoyée au client.']);
    }

    if ($action === 'revoke') {
        $offerId = (int)($input['offer_id'] ?? 0);
        $st = $pdo->prepare("UPDATE nouru_cart_offers SET status = 'revoked' WHERE id = ? AND boutique_id = ? AND status = 'active'");
        $st->execute([$offerId, $boutiqueId]);
        co_json(['success' => $st->rowCount() > 0, 'error' => $st->rowCount() > 0 ? null : 'Offre introuvable ou déjà utilisée.']);
    }

    co_json(['success' => false, 'error' => 'unknown_action'], 400);
} catch (Throwable $e) {
    co_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
