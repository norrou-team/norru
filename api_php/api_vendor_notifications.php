<?php
declare(strict_types=1);

/**
 * Centre de notifications du VENDEUR : l'activité réelle de SA boutique, chaque notification menant à la bonne section.
 *
 *   GET  ?action=list                      → items, compteurs (toutes / non lues / lues)
 *   POST {action: "mark_read", key}        → une seule notification passe en « lue »
 *   POST {action: "mark_all_read"}         → toutes les notifications actuelles passent en « lues »
 *
 * Sources : commandes (nouvelle, payée, annulée, passée pendant un live), client arrivé pour un retrait,
 * nouveaux abonnés, avis produits et avis boutique, ruptures et stocks faibles des produits en ligne.
 * L'état « lu » est propre à la boutique (table nouru_vendor_notification_reads) : il ne touche à aucune
 * notification des clients.
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
require_once __DIR__ . '/_commerce_finance.php';
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_order_fulfillment.php';

function vn_allowed_origin(): string {
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $allowed = array_filter(array_map('trim', preg_split('/\s*,\s*/', (string)getenv('NOURU_ALLOWED_ORIGINS')) ?: []));
    $fallback = ['http://localhost', 'http://127.0.0.1', 'http://192.168.', 'http://10.', 'http://172.'];
    foreach (array_merge($allowed, $fallback) as $candidate) {
        if ($origin !== '' && stripos($origin, $candidate) === 0) return $origin;
    }
    return $fallback[0];
}

header('Access-Control-Allow-Origin: ' . vn_allowed_origin());
header('Vary: Origin');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id, X-Device-Name');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

nf_start_session();

function vn_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vn_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_GET ?: [], $_POST ?: [], is_array($json) ? $json : []);
}

/** Texte lisible même si la colonne est en latin1 et contient de l'UTF-8 (cas des anciennes lignes). */
function vn_text($value): string {
    $s = trim((string)($value ?? ''));
    if ($s !== '' && !mb_check_encoding($s, 'UTF-8')) $s = mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
    return $s;
}

function vn_money(float $amount, string $currency): string {
    $cur = strtoupper($currency) === 'USD' ? 'USD' : 'CDF';
    return $cur === 'USD'
        ? number_format($amount, 2, ',', ' ') . ' $'
        : number_format($amount, 0, ',', ' ') . ' FC';
}

function vn_ensure_reads_table(PDO $pdo): void {
    if (function_exists('nouru_schema_has_table') && nouru_schema_has_table($pdo, 'nouru_vendor_notification_reads')) return;
    $pdo->exec('CREATE TABLE IF NOT EXISTS nouru_vendor_notification_reads (
        boutique_id INT NOT NULL,
        notif_key VARCHAR(120) NOT NULL,
        read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (boutique_id, notif_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    if (function_exists('nouru_schema_forget')) nouru_schema_forget();
}

/** Boutique du vendeur connecté (ou de l'admin pour l'id demandé). */
function vn_boutique(PDO $pdo, int $actorId, int $requested): ?array {
    if (nf_customer_type() === 'admin' && $requested > 0) {
        $st = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$requested]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    $sql = 'SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ?';
    $params = [$actorId];
    if ($requested > 0) { $sql .= ' AND id = ?'; $params[] = $requested; }
    $st = $pdo->prepare($sql . ' ORDER BY actif DESC, id DESC LIMIT 1');
    $st->execute($params);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Construit le flux (au plus $limit éléments, du plus récent au plus ancien). */
function vn_collect(PDO $pdo, int $boutiqueId, string $shopName, int $limit = 80): array {
    $items = [];
    $add = static function (array $item) use (&$items): void { $items[$item['key']] = $item; };

    // 1. Commandes des 60 derniers jours : une notification par état (nouvelle → payée → annulée).
    try {
        $st = $pdo->prepare("SELECT pb.payment_id, pb.customer_name, pb.paid_amount, pb.currency, pb.payment_status, pb.shipping_status, pb.payment_date, pb.delivery_type, pb.live_id,
                                    (SELECT COALESCE(SUM(CAST(o.quantity AS UNSIGNED)), 0) FROM tbl_order o WHERE o.payment_id = pb.payment_id AND o.nom_boutique = pb.nom_boutique) AS qty
                             FROM tbl_payment_boutique pb
                             WHERE (pb.boutique_id = ? OR pb.nom_boutique = ?) AND pb.payment_date >= NOW() - INTERVAL 60 DAY
                             ORDER BY pb.payment_date DESC LIMIT 40");
        $st->execute([$boutiqueId, $shopName]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $o) {
            $pid = (string)$o['payment_id'];
            $status = vn_text($o['payment_status']);
            $paid = of_is_paid($status);
            $cancelled = of_is_cancelled($status);
            $cod = stripos($status, 'livraison') !== false;
            $state = $cancelled ? 'cancelled' : ($paid ? 'paid' : ($cod ? 'cod' : 'new'));
            $qty = max(1, (int)$o['qty']);
            $client = vn_text($o['customer_name']) ?: 'Un client';
            $amount = vn_money((float)$o['paid_amount'], (string)$o['currency']);
            $pickup = strtoupper((string)$o['delivery_type']) === 'STORE_PICKUP';
            // Déjà préparée, expédiée ou remise : plus « à préparer ».
            $stage = of_stage(vn_text($o['shipping_status'] ?? ''));
            $handled = $paid && $stage >= 1;
            $title = [
                'cancelled' => 'Commande annulée',
                'paid' => $handled ? ($stage >= 3 ? 'Commande payée · remise au client' : 'Commande payée · en cours') : 'Commande payée : à préparer',
                'cod' => 'Nouvelle commande (paiement à la livraison)',
                'new' => 'Nouvelle commande : paiement en attente',
            ][$state];
            if ((int)($o['live_id'] ?? 0) > 0 && $state !== 'cancelled') $title .= ' · live';
            $add([
                'key' => 'order:' . $pid . ':' . $state,
                'kind' => 'order',
                'tone' => $state === 'cancelled' || $handled ? 'muted' : ($state === 'new' ? 'info' : 'action'),
                'title' => $title,
                'body' => $client . ' · ' . $qty . ' article' . ($qty > 1 ? 's' : '') . ' · ' . $amount . ($pickup ? ' · retrait en boutique' : ''),
                'created_at' => (string)$o['payment_date'],
                'target' => ['section' => 'orders', 'payment_id' => $pid],
            ]);
        }
    } catch (Throwable $e) { error_log('vendor notifs orders: ' . $e->getMessage()); }

    // 2. Client arrivé en boutique pour un retrait.
    try {
        if (nf_table_exists($pdo, 'nouru_store_pickup_events')) {
            $st = $pdo->prepare("SELECT e.id, e.payment_id, e.created_at, c.cust_name FROM nouru_store_pickup_events e LEFT JOIN tbl_customer c ON c.cust_id = e.actor_cust_id
                                 WHERE e.boutique_id = ? AND e.event_type = 'pickup.client_arrived' AND e.created_at >= NOW() - INTERVAL 30 DAY ORDER BY e.id DESC LIMIT 20");
            $st->execute([$boutiqueId]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $e) {
                $add([
                    'key' => 'pickup:' . (int)$e['id'],
                    'kind' => 'pickup',
                    'tone' => 'action',
                    'title' => 'Client arrivé pour un retrait',
                    'body' => (vn_text($e['cust_name']) ?: 'Le client') . ' attend sa commande #' . $e['payment_id'] . '. Scannez son QR Code.',
                    'created_at' => (string)$e['created_at'],
                    'target' => ['section' => 'orders', 'payment_id' => (string)$e['payment_id'], 'scan' => true],
                ]);
            }
        }
    } catch (Throwable $e) { error_log('vendor notifs pickup: ' . $e->getMessage()); }

    // 3. Nouveaux abonnés.
    try {
        $st = $pdo->prepare('SELECT f.id, f.date_du_suiveur, c.cust_name FROM follow f JOIN tbl_customer c ON c.cust_id = f.id_follower WHERE f.id_following = ? ORDER BY f.date_du_suiveur DESC LIMIT 20');
        $st->execute([$boutiqueId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $f) {
            $add([
                'key' => 'follow:' . (int)$f['id'],
                'kind' => 'follow',
                'tone' => 'info',
                'title' => 'Nouvel abonné',
                'body' => (vn_text($f['cust_name']) ?: 'Un client') . ' suit votre boutique. Il sera prévenu de vos nouveautés et de vos lives.',
                'created_at' => (string)$f['date_du_suiveur'],
                'target' => ['section' => 'marketing'],
            ]);
        }
    } catch (Throwable $e) { error_log('vendor notifs follow: ' . $e->getMessage()); }

    // 4. Avis sur les produits et sur la boutique.
    try {
        $st = $pdo->prepare('SELECT r.rt_id, r.rating, r.comment, r.date_post, p.p_id, p.p_name, c.cust_name FROM tbl_rating r JOIN tbl_product p ON p.p_id = r.p_id LEFT JOIN tbl_customer c ON c.cust_id = r.cust_id
                             WHERE p.nom_boutique = ? ORDER BY r.date_post DESC LIMIT 20');
        $st->execute([$shopName]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $stars = max(1, min(5, (int)$r['rating']));
            $comment = vn_text($r['comment']);
            $add([
                'key' => 'review:' . (int)$r['rt_id'],
                'kind' => 'review',
                'tone' => $stars <= 2 ? 'action' : 'info',
                'title' => 'Avis ' . $stars . '/5 · ' . mb_strimwidth(vn_text($r['p_name']), 0, 48, '…', 'UTF-8'),
                'body' => (vn_text($r['cust_name']) ?: 'Un client') . ($comment !== '' ? ' : « ' . mb_strimwidth($comment, 0, 120, '…', 'UTF-8') . ' »' : ' a noté ce produit.'),
                'created_at' => (string)$r['date_post'],
                'target' => ['section' => 'products', 'product_id' => (int)$r['p_id']],
            ]);
        }
        $st = $pdo->prepare('SELECT r.review_id, r.average_rating, r.review_text, r.created_at, c.cust_name FROM tbl_boutique_reviews r LEFT JOIN tbl_customer c ON c.cust_id = r.cust_id WHERE r.boutique_id = ? ORDER BY r.created_at DESC LIMIT 10');
        $st->execute([$boutiqueId]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $text = vn_text($r['review_text']);
            $add([
                'key' => 'shop-review:' . (int)$r['review_id'],
                'kind' => 'review',
                'tone' => (float)$r['average_rating'] <= 2 ? 'action' : 'info',
                'title' => 'Avis sur votre boutique · ' . number_format((float)$r['average_rating'], 1, ',', '') . '/5',
                'body' => (vn_text($r['cust_name']) ?: 'Un client') . ($text !== '' ? ' : « ' . mb_strimwidth($text, 0, 120, '…', 'UTF-8') . ' »' : ''),
                'created_at' => (string)$r['created_at'],
                'target' => ['section' => 'reports'],
            ]);
        }
    } catch (Throwable $e) { error_log('vendor notifs reviews: ' . $e->getMessage()); }

    // 5. Stock des produits EN LIGNE : rupture (0) ou stock faible (1 à 3). Date = dernière vente du produit.
    try {
        $st = $pdo->prepare("SELECT p.p_id, p.p_name, p.p_qty, COALESCE((SELECT MAX(o.order_date) FROM tbl_order o WHERE o.product_id = p.p_id), p.date_publication) AS last_at
                             FROM tbl_product p WHERE p.nom_boutique = ? AND (p.p_is_active = 1 OR p.actif = 1) AND CAST(p.p_qty AS SIGNED) <= 3
                             ORDER BY CAST(p.p_qty AS SIGNED) ASC LIMIT 15");
        $st->execute([$shopName]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $p) {
            $qty = max(0, (int)$p['p_qty']);
            $add([
                'key' => 'stock:' . (int)$p['p_id'] . ':' . ($qty === 0 ? 'out' : 'low' . $qty),
                'kind' => 'stock',
                'tone' => $qty === 0 ? 'action' : 'info',
                'title' => $qty === 0 ? 'Rupture de stock' : 'Stock faible : ' . $qty . ' restant' . ($qty > 1 ? 's' : ''),
                'body' => mb_strimwidth(vn_text($p['p_name']), 0, 70, '…', 'UTF-8') . ($qty === 0 ? ' n\'est plus achetable. Réapprovisionnez ou masquez-le.' : ' : pensez à réapprovisionner.'),
                'created_at' => (string)($p['last_at'] ?: date('Y-m-d H:i:s')),
                'target' => ['section' => 'products', 'product_id' => (int)$p['p_id']],
            ]);
        }
    } catch (Throwable $e) { error_log('vendor notifs stock: ' . $e->getMessage()); }

    $items = array_values($items);
    usort($items, static fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
    return array_slice($items, 0, $limit);
}

$input = vn_input();
$action = strtolower(nf_s($input['action'] ?? 'list'));

try {
    $actorId = nf_customer_id(true);
    $boutique = vn_boutique($pdo, $actorId, (int)($input['boutique_id'] ?? 0));
    if (!$boutique) vn_json(['success' => false, 'error' => 'Boutique introuvable pour ce compte.'], 403);
    $boutiqueId = (int)$boutique['id'];
    $shopName = (string)$boutique['nom_boutique'];
    vn_ensure_reads_table($pdo);

    if ($action === 'mark_read') {
        $key = mb_substr(nf_s($input['key'] ?? ''), 0, 120);
        if ($key === '') vn_json(['success' => false, 'error' => 'Notification inconnue.'], 422);
        $pdo->prepare('INSERT IGNORE INTO nouru_vendor_notification_reads (boutique_id, notif_key) VALUES (?, ?)')->execute([$boutiqueId, $key]);
        vn_json(['success' => true, 'key' => $key]);
    }

    $items = vn_collect($pdo, $boutiqueId, $shopName);

    if ($action === 'mark_all_read') {
        $ins = $pdo->prepare('INSERT IGNORE INTO nouru_vendor_notification_reads (boutique_id, notif_key) VALUES (?, ?)');
        foreach ($items as $it) $ins->execute([$boutiqueId, $it['key']]);
        vn_json(['success' => true, 'marked' => count($items)]);
    }

    if ($action !== 'list') vn_json(['success' => false, 'error' => 'unknown_action'], 400);

    $read = [];
    if ($items) {
        $keys = array_column($items, 'key');
        $st = $pdo->prepare('SELECT notif_key FROM nouru_vendor_notification_reads WHERE boutique_id = ? AND notif_key IN (' . implode(',', array_fill(0, count($keys), '?')) . ')');
        $st->execute(array_merge([$boutiqueId], $keys));
        $read = array_fill_keys($st->fetchAll(PDO::FETCH_COLUMN) ?: [], true);
    }
    // Plus de 14 jours : considérée comme vue (évite des dizaines de « non lues » héritées du passé).
    $cutoff = date('Y-m-d H:i:s', time() - 14 * 86400);
    $unread = 0;
    foreach ($items as &$it) {
        $it['unread'] = !isset($read[$it['key']]) && (string)$it['created_at'] >= $cutoff;
        if ($it['unread']) $unread++;
    }
    unset($it);
    vn_json(['success' => true, 'boutique_id' => $boutiqueId, 'items' => $items, 'unread_count' => $unread, 'count' => count($items)]);
} catch (Throwable $e) {
    vn_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
