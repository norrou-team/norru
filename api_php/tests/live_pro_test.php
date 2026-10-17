<?php
/**
 * Tests automatisés du Live Commerce NOURU (API réelle + base locale).
 *
 *   php nouru_/app/api_php/tests/live_pro_test.php [url_api_live]
 *
 * Prérequis : Apache + MySQL démarrés, comptes clients 1 (vendeur du test), 6, 38 et 73 présents.
 * Le test crée un live temporaire (titre TEST_LIVE_PRO) et le supprime à la fin. Il remet aussi en l'état
 * le stock du produit utilisé pour la course au dernier exemplaire.
 */
$root = dirname(__FILE__, 5);
require_once $root . '/style/admin/inc/config.php';
require_once dirname(__FILE__, 2) . '/_commerce_finance.php';

$base = $argv[1] ?? 'http://localhost/00/htdocs/EVANTO/KIMRAH';
$api = $base . '/nouru_/app/api_php/api_live_commerce.php';
$orders = $base . '/nouru_/app/api_php/api_mobile_orders.php';
$cartAdd = $base . '/add_to_cart_ajax.php';
$token = $base . '/livekit/token-service.php';
$webhook = $base . '/livekit/webhook-handler.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  [OK]   $name\n"; }
    else { $fail++; echo "  [FAIL] $name" . ($detail !== '' ? " -> $detail" : '') . "\n"; }
}
function section(string $title): void { echo "\n== $title ==\n"; }

function mksess(string $id, int $uid): void {
    session_id($id);
    session_start();
    $_SESSION = $uid > 0 ? ['customer' => ['cust_id' => $uid, 'cust_name' => 'T' . $uid, 'type_user' => 'client']] : [];
    session_write_close();
}
function http(string $url, array $body, ?string $sid, bool $form = false): array {
    $ch = curl_init($url);
    $headers = $form ? [] : ['Content-Type: application/json'];
    if ($sid) $headers[] = 'X-Session-Id: ' . $sid;
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $form ? http_build_query($body) : json_encode($body), CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
    $out = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string)$out, true);
    return is_array($json) ? $json + ['_http' => $code] : ['_raw' => $out, '_http' => $code];
}
function live(string $api, string $sid, string $action, array $body = []): array { return http($api, ['action' => $action] + $body, $sid); }

$S = ['owner' => 'testowner00000000001', 'a' => 'testuserA000000000006', 'b' => 'testuserB000000000073', 'c' => 'testuserC000000000038', 'anon' => 'testanon00000000000000'];
mksess($S['owner'], 1); mksess($S['a'], 6); mksess($S['b'], 73); mksess($S['c'], 38); mksess($S['anon'], 0);

// Le premier appel à l'API crée les colonnes / tables complémentaires (lp_ensure_schema).
http($api, ['action' => 'list', 'status' => 'live'], $S['owner']);

// ── Mise en place ──────────────────────────────────────────────────────────────────────────────────
$pdo->exec("DELETE FROM nouru_live_events WHERE title = 'TEST_LIVE_PRO'");
$prod = $pdo->query("SELECT p.p_id, p.p_qty, p.p_current_price, p.nom_boutique, b.id AS boutique_id FROM tbl_product p JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
    WHERE p.p_is_active = 1 AND p.p_qty >= 3 AND p.p_current_price > 100 AND (p.product_currency = 'CDF' OR p.product_currency IS NULL) ORDER BY p.p_id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$prod) { echo "Aucun produit de test disponible.\n"; exit(2); }
$pdo->prepare("INSERT INTO nouru_live_events (boutique_id, owner_customer_id, title, status, visibility, is_active, started_at, last_vendor_ping, allow_comments, allow_reactions, allow_video_guests) VALUES (?,1,'TEST_LIVE_PRO','live','public',1,NOW(),NOW(),1,1,1)")->execute([(int)$prod['boutique_id']]);
$liveId = (int)$pdo->lastInsertId();
$livePrice = round((float)$prod['p_current_price'] * 0.8, 2);
$pdo->prepare('INSERT INTO nouru_live_products (live_id, product_id, sort_order, promo_price, stock_live, is_pinned) VALUES (?,?,0,?,?,1)')->execute([$liveId, (int)$prod['p_id'], $livePrice, 50]);
$originalQty = (int)$prod['p_qty'];
$cleanup = static function () use ($pdo, $liveId, $prod, $originalQty): void {
    $pdo->prepare('UPDATE tbl_product SET p_qty = ? WHERE p_id = ?')->execute([$originalQty, (int)$prod['p_id']]);
    foreach (['nouru_live_products', 'nouru_live_comments', 'nouru_live_reactions', 'nouru_live_viewers', 'nouru_live_moderation', 'nouru_live_moderators', 'nouru_live_comment_reports', 'nouru_live_interventions', 'nouru_live_activity'] as $t) {
        try { $pdo->prepare("DELETE FROM $t WHERE live_id = ?")->execute([$liveId]); } catch (Throwable $e) {}
    }
    $pdo->prepare('DELETE FROM tbl_payment_boutique WHERE live_id = ? AND payment_id LIKE \'TESTPAY%\'')->execute([$liveId]);
    $pdo->prepare('DELETE FROM nouru_live_events WHERE id = ?')->execute([$liveId]);
    $pdo->exec("DELETE FROM nouru_order_reservations WHERE payment_id LIKE 'TEST%'");
};
echo "Live de test #$liveId, produit #{$prod['p_id']} (stock $originalQty, prix {$prod['p_current_price']}, prix live $livePrice)\n";

try {
    // ── 1. Spectateurs : comptage honnête ──────────────────────────────────────────────────────────
    section('1. Compteur de spectateurs');
    live($api, $S['a'], 'viewer_ping', ['live_id' => $liveId, 'session_key' => 'forge-1']);
    live($api, $S['a'], 'viewer_ping', ['live_id' => $liveId, 'session_key' => 'forge-2']);
    $r = live($api, $S['b'], 'viewer_ping', ['live_id' => $liveId]);
    check('deux personnes = 2 spectateurs (clés forgées ignorées)', ($r['stats']['viewers'] ?? -1) === 2, json_encode($r['stats'] ?? $r));
    $r = live($api, $S['anon'], 'viewer_ping', ['live_id' => $liveId]);
    check('un visiteur anonyme compte pour 1', ($r['stats']['viewers'] ?? -1) === 3);
    live($api, $S['a'], 'viewer_leave', ['live_id' => $liveId]);
    $r = live($api, $S['b'], 'viewer_ping', ['live_id' => $liveId]);
    check('le départ est décompté', ($r['stats']['viewers'] ?? -1) === 2);
    live($api, $S['a'], 'viewer_ping', ['live_id' => $liveId]);
    live($api, $S['c'], 'viewer_ping', ['live_id' => $liveId]);
    $joined = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND user_id = 6 AND message = 'a rejoint le live'");
    $joined->execute([$liveId]);
    check('message « a rejoint le live » créé une seule fois', (int)$joined->fetchColumn() === 1);

    // ── 2. Commentaires ───────────────────────────────────────────────────────────────────────────
    section('2. Commentaires');
    $r = live($api, $S['a'], 'comment', ['live_id' => $liveId, 'message' => 'Bonjour le live']);
    check('un spectateur peut commenter', !empty($r['success']));
    $commentA = (int)$pdo->query("SELECT id FROM nouru_live_comments WHERE live_id = $liveId AND message = 'Bonjour le live'")->fetchColumn();
    $pdo->exec("UPDATE nouru_live_events SET allow_comments = 0 WHERE id = $liveId");
    $r = live($api, $S['a'], 'comment', ['live_id' => $liveId, 'message' => 'test fermé']);
    check('commentaires fermés : refusé (comments_disabled)', ($r['error'] ?? '') === 'comments_disabled');
    $r = live($api, $S['owner'], 'comment', ['live_id' => $liveId, 'message' => 'Le vendeur répond']);
    check('le vendeur écrit toujours', !empty($r['success']));
    $pdo->exec("UPDATE nouru_live_events SET allow_comments = 1 WHERE id = $liveId");
    $limited = false;
    for ($i = 0; $i < 7; $i++) {
        $r = live($api, $S['c'], 'comment', ['live_id' => $liveId, 'message' => "spam $i"]);
        if (($r['error'] ?? '') === 'rate_limited') { $limited = true; break; }
    }
    check('anti-spam : trop de messages en peu de temps = limité', $limited);
    $r = live($api, $S['a'], 'comments', ['live_id' => $liveId, 'limit' => 2]);
    check('commentaires paginés', !empty($r['success']) && count($r['comments'] ?? []) === 2 && isset($r['has_more']));

    // ── 3. Modération avec rôles ──────────────────────────────────────────────────────────────────
    section('3. Modérateurs et droits');
    $r = live($api, $S['a'], 'moderate', ['live_id' => $liveId, 'moderation' => 'delete_message', 'comment_id' => $commentA]);
    check('un spectateur ne modère pas', ($r['error'] ?? '') === 'not_moderator');
    $r = live($api, $S['a'], 'set_moderator', ['live_id' => $liveId, 'target_user_id' => 38, 'enabled' => true]);
    check('un spectateur ne désigne pas de modérateur', ($r['error'] ?? '') === 'live_not_owned');
    $r = live($api, $S['owner'], 'set_moderator', ['live_id' => $liveId, 'target_user_id' => 73, 'enabled' => true]);
    check('le vendeur désigne un modérateur présent', !empty($r['success']) && count($r['moderators'] ?? []) === 1, json_encode($r));
    $r = live($api, $S['owner'], 'set_moderator', ['live_id' => $liveId, 'target_user_id' => 999999, 'enabled' => true]);
    check('impossible de désigner quelqu\'un qui n\'est pas dans le live', ($r['error'] ?? '') === 'target_not_in_live');
    $r = live($api, $S['b'], 'moderate', ['live_id' => $liveId, 'moderation' => 'ban', 'target_user_id' => 1]);
    check('un modérateur ne peut pas exclure le vendeur', ($r['error'] ?? '') === 'cannot_moderate_target');
    $r = live($api, $S['b'], 'moderate', ['live_id' => $liveId, 'moderation' => 'delete_message', 'comment_id' => $commentA]);
    check('un modérateur supprime un commentaire abusif', !empty($r['success']));
    $r = live($api, $S['b'], 'set_moderator', ['live_id' => $liveId, 'target_user_id' => 38, 'enabled' => true]);
    check('un modérateur ne désigne pas d\'autres modérateurs', ($r['error'] ?? '') === 'live_not_owned');
    $r = live($api, $S['b'], 'moderate', ['live_id' => $liveId, 'moderation' => 'ban', 'target_user_id' => 6, 'reason' => 'test']);
    check('un modérateur exclut un utilisateur', !empty($r['success']));
    $r = live($api, $S['a'], 'comment', ['live_id' => $liveId, 'message' => 'je reviens']);
    check('un utilisateur exclu ne peut plus écrire', ($r['error'] ?? '') === 'user_banned');
    $r = live($api, $S['owner'], 'moderate', ['live_id' => $liveId, 'moderation' => 'unban', 'target_user_id' => 6]);
    $pdo->exec("DELETE FROM nouru_live_comments WHERE live_id = $liveId AND user_id = 38 AND message LIKE 'spam%'");
    $r = live($api, $S['a'], 'comment', ['live_id' => $liveId, 'message' => 'merci']);
    check('après réintégration il peut de nouveau écrire', !empty($r['success']), json_encode($r));
    $mine = (int)$pdo->query("SELECT id FROM nouru_live_comments WHERE live_id = $liveId AND message = 'merci'")->fetchColumn();
    $r = live($api, $S['owner'], 'moderate', ['live_id' => $liveId, 'moderation' => 'pin_comment', 'comment_id' => $mine]);
    check('le vendeur épingle un commentaire', !empty($r['success']) && ($r['pinned_comment']['message'] ?? '') === 'merci');
    $r = live($api, $S['b'], 'report_comment', ['live_id' => $liveId, 'comment_id' => $mine, 'reason' => 'abus']);
    live($api, $S['c'], 'report_comment', ['live_id' => $liveId, 'comment_id' => $mine]);
    $self = live($api, $S['a'], 'report_comment', ['live_id' => $liveId, 'comment_id' => $mine]);
    check('on ne signale pas son propre message', ($self['error'] ?? '') === 'cannot_report_self');
    live($api, $S['owner'], 'report_comment', ['live_id' => $liveId, 'comment_id' => $mine]);
    $hidden = $pdo->query("SELECT status FROM nouru_live_comments WHERE id = $mine")->fetchColumn();
    check('3 signalements masquent le commentaire', $hidden === 'spam', (string)$hidden);

    // ── 4. Sécurité des ventes ─────────────────────────────────────────────────────────────────────
    section('4. Ventes : plus de chemin non fiable');
    $r = live($api, $S['a'], 'purchase_live_product', ['live_id' => $liveId, 'product_id' => (int)$prod['p_id'], 'value' => 1]);
    check('l\'ancien achat à prix client est fermé (410)', ($r['_http'] ?? 0) === 410);
    $r = live($api, $S['a'], 'create_live_checkout', ['live_id' => $liveId, 'product_id' => (int)$prod['p_id'], 'value' => 1]);
    check('l\'ancien checkout du live est fermé (410)', ($r['_http'] ?? 0) === 410);
    $r = live($api, $S['a'], 'track_event', ['live_id' => $liveId, 'event_type' => 'purchase', 'value' => 999999]);
    check('un téléphone ne peut pas déclarer une vente', ($r['error'] ?? '') === 'invalid_event_type');
    $r = live($api, $S['a'], 'detail', ['live_id' => $liveId]);
    $stockShown = $r['live']['products'][0]['stock'] ?? null;
    check('le stock affiché est le stock réel de la boutique', $stockShown === $originalQty, (string)$stockShown);

    // ── 5. Panier central : prix du live validé par le serveur ──────────────────────────────────────
    section('5. Prix du live et attribution (panier central)');
    $add = http($cartAdd, ['form_add_to_cart' => 1, 'id' => (int)$prod['p_id'], 'boutique' => $prod['nom_boutique'], 'p_qty' => 1, 'live_id' => $liveId, 'price' => 1], $S['b'], true);
    check('ajout au panier depuis le live', ($add['status'] ?? '') === 'success', json_encode($add));
    $quote = http($orders . '?action=cart_quote', ['action' => 'cart_quote'], $S['b']);
    $sub = (float)($quote['subtotal'] ?? 0);
    check('le panier facture le prix du live fixé par le vendeur', abs($sub - $livePrice) < 0.01, "subtotal=$sub attendu=$livePrice");
    $pdo->exec("UPDATE nouru_live_events SET status='ended', ended_at=NOW() WHERE id = $liveId");
    $quote = http($orders . '?action=cart_quote', ['action' => 'cart_quote'], $S['b']);
    check('live terminé : retour au prix catalogue', abs((float)($quote['subtotal'] ?? 0) - (float)$prod['p_current_price']) < 0.01, 'subtotal=' . ($quote['subtotal'] ?? '?'));
    $pdo->exec("UPDATE nouru_live_events SET status='live', ended_at=NULL WHERE id = $liveId");
    // Commande réelle (retrait en boutique, paiement à la livraison) : le prix du live et le rattachement au live sont enregistrés.
    $order = http($orders, ['action' => 'create_order', 'payment_method' => 'cod', 'delivery_type' => 'STORE_PICKUP'], $S['b']);
    $paymentId = (string)($order['order']['payment_id'] ?? '');
    check('commande créée par le système central', !empty($order['success']) && $paymentId !== '', json_encode($order['error'] ?? $order['message'] ?? ''));
    if ($paymentId !== '') {
        $line = $pdo->query("SELECT unit_price, live_id FROM tbl_order WHERE payment_id = '$paymentId'")->fetch(PDO::FETCH_ASSOC);
        $shop = $pdo->query("SELECT source, live_id FROM tbl_payment_boutique WHERE payment_id = '$paymentId'")->fetch(PDO::FETCH_ASSOC);
        check('la ligne de commande garde le prix du live et le live d\'origine', abs((float)$line['unit_price'] - $livePrice) < 0.01 && (int)$line['live_id'] === $liveId, json_encode($line));
        check('la commande boutique est marquée « live »', ($shop['source'] ?? '') === 'live' && (int)($shop['live_id'] ?? 0) === $liveId, json_encode($shop));
        // Nettoyage de la commande de test dans toutes les tables qui la référencent.
        foreach ($pdo->query("SELECT table_name FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'payment_id'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $pdo->exec("DELETE FROM `$t` WHERE payment_id = '" . addslashes($paymentId) . "'");
        }
    }

    // ── 6. Course au dernier exemplaire ────────────────────────────────────────────────────────────
    section('6. Deux acheteurs, un seul exemplaire');
    $pdo->prepare('UPDATE tbl_product SET p_qty = 1 WHERE p_id = ?')->execute([(int)$prod['p_id']]);
    $startAt = microtime(true) + 1.5;
    $procs = [];
    foreach ([6, 73, 38, 1, 6, 73] as $i => $cust) {
        $cmd = [PHP_BINARY, dirname(__FILE__) . '/stock_race_worker.php', (string)$prod['p_id'], (string)$cust, (string)$startAt];
        $pipes = [];
        $procs[] = [proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes), $pipes];
    }
    $reserved = 0; $refused = 0;
    foreach ($procs as [$proc, $pipes]) {
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]); fclose($pipes[2]); proc_close($proc);
        if (strpos($out, 'RESERVED') === 0) $reserved++; elseif (strpos($out, 'REFUSED') === 0) $refused++;
    }
    $left = (int)$pdo->query('SELECT p_qty FROM tbl_product WHERE p_id = ' . (int)$prod['p_id'])->fetchColumn();
    check('6 acheteurs simultanés : un seul obtient le dernier exemplaire', $reserved === 1 && $refused === 5, "réservés=$reserved refusés=$refused");
    check('le stock ne devient jamais négatif', $left === 0, "stock=$left");
    $pdo->prepare('UPDATE tbl_product SET p_qty = ? WHERE p_id = ?')->execute([$originalQty, (int)$prod['p_id']]);
    $pdo->exec("DELETE FROM nouru_order_reservations WHERE payment_id LIKE 'TEST%'");

    // ── 7. Intervention vidéo ──────────────────────────────────────────────────────────────────────
    section('7. Invités vidéo');
    $a = live($api, $S['a'], 'request_intervention', ['live_id' => $liveId]);
    $b = live($api, $S['b'], 'request_intervention', ['live_id' => $liveId]);
    check('plusieurs clients peuvent demander à intervenir', !empty($a['success']) && !empty($b['success']));
    $reqA = $a['request']['id'] ?? 0;
    $r = live($api, $S['owner'], 'intervention_action', ['live_id' => $liveId, 'request_id' => $reqA, 'status' => 'accepted']);
    check('le vendeur accepte', !empty($r['success']));
    $r = live($api, $S['owner'], 'intervention_media', ['live_id' => $liveId, 'request_id' => $reqA, 'camera' => false]);
    check('le vendeur coupe la caméra de l\'invité', !empty($r['success']) && ($r['requests'][0]['cam_allowed'] ?? true) === false);
    $r = live($api, $S['b'], 'intervention_media', ['live_id' => $liveId, 'request_id' => $reqA, 'camera' => true]);
    check('un autre client ne peut pas commander l\'invité', ($r['error'] ?? '') === 'live_not_owned');
    $pdo->exec("UPDATE nouru_live_events SET allow_video_guests = 0 WHERE id = $liveId");
    $r = live($api, $S['c'], 'request_intervention', ['live_id' => $liveId]);
    check('invités désactivés : demande refusée', ($r['error'] ?? '') === 'guests_disabled');
    $pdo->exec("UPDATE nouru_live_events SET allow_video_guests = 1 WHERE id = $liveId");

    // ── 8. Jetons LiveKit ──────────────────────────────────────────────────────────────────────────
    section('8. Jetons LiveKit');
    $t = http($token, ['live_id' => $liveId, 'role' => 'viewer'], $S['c']);
    check('spectateur : jeton sans droit de publier', !empty($t['token']) && ($t['can_publish'] ?? true) === false, json_encode($t));
    $t = http($token, ['live_id' => $liveId, 'role' => 'vendor'], $S['c']);
    check('un autre utilisateur ne peut pas se faire passer pour le vendeur', ($t['error'] ?? '') === 'forbidden_live_owner');
    $t = http($token, ['live_id' => $liveId, 'role' => 'vendor'], $S['owner']);
    check('le vendeur obtient un jeton de diffusion', !empty($t['token']) && ($t['can_publish'] ?? false) === true);
    $t = http($token, ['live_id' => $liveId, 'role' => 'viewer'], $S['a']);
    check('invité accepté sans caméra : micro seulement', ($t['can_publish'] ?? false) === true);

    // ── 9. Webhook ─────────────────────────────────────────────────────────────────────────────────
    section('9. Webhook LiveKit');
    $room = 'nouru-live-' . $liveId;
    $pdo->prepare('UPDATE nouru_live_events SET stream_room = ? WHERE id = ?')->execute([$room, $liveId]);
    $w = http($webhook, ['event' => 'room_finished', 'room' => ['name' => $room]], null);
    $still = $pdo->query("SELECT status FROM nouru_live_events WHERE id = $liveId")->fetchColumn();
    check('webhook non signé refusé, le live continue', ($w['_http'] ?? 0) === 401 && $still === 'live');

    // ── 10. Bilan, fermeture, live abandonné ───────────────────────────────────────────────────────
    section('10. Bilan et fin de live');
    $ins = $pdo->prepare("INSERT INTO tbl_payment_boutique (boutique_id, nom_boutique, customer_id, payment_id, payment_status, paid_amount, currency, source, live_id) VALUES (?,?,?,?,?,?,?,?,?)");
    foreach ([['TESTPAY1', 'Pay' . chr(0xC3) . chr(0xA9), 20000], ['TESTPAY2', 'Paye', 5000], ['TESTPAY3', 'En attente', 7000], ['TESTPAY4', 'Expir' . chr(0xC3) . chr(0xA9) . 'e', 9000]] as [$pid, $status, $amt]) {
        $ins->execute([(int)$prod['boutique_id'], $prod['nom_boutique'], 6, $pid, $status, $amt, 'CDF', 'live', $liveId]);
    }
    $r = live($api, $S['a'], 'live_report', ['live_id' => $liveId]);
    check('un spectateur ne lit pas le bilan', ($r['error'] ?? '') === 'live_not_owned');
    $r = live($api, $S['owner'], 'live_report', ['live_id' => $liveId]);
    $rep = $r['report'] ?? [];
    check('bilan : commandes créées / payées / en attente / échouées', ($rep['orders_created'] ?? 0) === 4 && ($rep['orders_paid'] ?? 0) === 2 && ($rep['orders_pending'] ?? 0) === 1 && ($rep['orders_failed'] ?? 0) === 1, json_encode($rep));
    check('bilan : chiffre d\'affaires = seulement les paiements confirmés', abs(($rep['revenue_confirmed']['CDF'] ?? 0) - 25000) < 0.01, json_encode($rep['revenue_confirmed'] ?? null));
    check('bilan : spectateurs uniques et pic', ($rep['unique_viewers'] ?? 0) >= 3 && ($rep['peak_viewers'] ?? 0) >= 2, 'uniques=' . ($rep['unique_viewers'] ?? '?') . ' pic=' . ($rep['peak_viewers'] ?? '?'));
    check('bilan : règle d\'attribution fournie', !empty($rep['attribution_rule']));
    $r = live($api, $S['owner'], 'vendor_ping', ['live_id' => $liveId]);
    check('battement de cœur du vendeur', !empty($r['success']));
    $r = live($api, $S['a'], 'viewer_ping', ['live_id' => $liveId]);
    $pdo->exec("UPDATE nouru_live_events SET last_vendor_ping = NOW() - INTERVAL 10 MINUTE WHERE id = $liveId");
    live($api, $S['a'], 'list', ['status' => 'live']);
    $row = $pdo->query("SELECT status, end_reason FROM nouru_live_events WHERE id = $liveId")->fetch(PDO::FETCH_ASSOC);
    check('vendeur disparu 10 min : le live est fermé automatiquement', $row['status'] === 'ended' && $row['end_reason'] === 'vendor_lost', json_encode($row));
    $r = live($api, $S['a'], 'viewer_ping', ['live_id' => $liveId]);
    check('un live terminé n\'accepte plus de spectateurs', ($r['error'] ?? '') === 'live_not_active');
    $t = http($token, ['live_id' => $liveId, 'role' => 'viewer'], $S['c']);
    check('un live terminé ne délivre plus de jeton', ($t['error'] ?? '') === 'live_ended');
    $r = live($api, $S['owner'], 'start', ['live_id' => $liveId]);
    check('un live terminé ne peut pas être relancé', ($r['error'] ?? '') === 'live_already_ended');
} finally {
    $cleanup();
}

echo "\n----------------------------------------\n";
echo "Résultat : $pass réussis, $fail échoués\n";
exit($fail > 0 ? 1 : 0);
