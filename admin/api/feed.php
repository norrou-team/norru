<?php
// Rend des fragments HTML de tableaux pour l'auto-refresh des panneaux du dashboard.
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
if (!admin_is_logged()) { http_response_code(401); exit; }

$S = nouru_schema($pdo);
$type = $_GET['type'] ?? '';
header('Content-Type: text/html; charset=utf-8');

function dim($t){ return '<div class="cell-dim" style="padding:14px;text-align:center">' . e($t) . '</div>'; }

switch ($type) {

case 'orders': {
    if (!$S['orders']) { echo dim('Table commandes introuvable.'); exit; }
    $c = nouru_columns($pdo, $S['orders']);
    $orderCol = $c['created'] ?: $c['id'];
    $sel = ["`{$c['id']}` AS id"];
    if ($c['status']) $sel[] = "`{$c['status']}` AS status";
    if ($c['price'])  $sel[] = "`{$c['price']}` AS price";
    if ($c['created']) $sel[] = "`{$c['created']}` AS created";
    if ($c['user_fk']) $sel[] = "`{$c['user_fk']}` AS user_fk";
    $sql = "SELECT " . implode(',', $sel) . " FROM `{$S['orders']}` ORDER BY `$orderCol` DESC LIMIT 8";
    $rows = rows_safe($pdo, $sql);
    if (!$rows) { echo dim('Aucune commande.'); exit; }
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>Réf.</th><th>Client</th><th>Montant</th><th>Statut</th><th>Date</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $client = '—';
        if (!empty($r['user_fk']) && $S['users']) {
            $uc = nouru_columns($pdo, $S['users']);
            if ($uc['id'] && $uc['name']) {
                $st = $pdo->prepare("SELECT `{$uc['name']}` FROM `{$S['users']}` WHERE `{$uc['id']}` = ?");
                try { $st->execute([$r['user_fk']]); $client = (string)($st->fetchColumn() ?: '—'); } catch (Throwable $e) {}
            }
        }
        echo '<tr>';
        echo '<td class="cell-mono">#' . e((string)$r['id']) . '</td>';
        echo '<td>' . e($client) . '</td>';
        echo '<td>' . (isset($r['price']) ? e(fmt_money($r['price'])) : '—') . '</td>';
        echo '<td>' . (isset($r['status']) ? badge((string)$r['status']) : '—') . '</td>';
        echo '<td class="cell-dim">' . e(fmt_ago($r['created'] ?? null)) . '</td>';
        echo '<td style="text-align:right">';
        if (isset($r['status']) && in_array(strtolower((string)$r['status']), ['pending','waiting','new','in_progress','processing'], true)) {
            echo '<button class="btn btn-success btn-sm" data-action="verify" data-entity="order" data-id="' . e((string)$r['id']) . '" data-refresh-feed data-confirm="Vérifier et valider cette commande ?">Vérifier</button> ';
        }
        echo '<a class="btn btn-ghost btn-sm" href="' . e(ADMIN_URL) . '/modules/orders/view.php?id=' . urlencode((string)$r['id']) . '">Voir</a>';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
    exit;
}

case 'users': {
    if (!$S['users']) { echo dim('Table utilisateurs introuvable.'); exit; }
    $c = nouru_columns($pdo, $S['users']);
    $orderCol = $c['created'] ?: $c['id'];
    $sel = ["`{$c['id']}` AS id"];
    if ($c['name']) $sel[] = "`{$c['name']}` AS name";
    if ($c['email']) $sel[] = "`{$c['email']}` AS email";
    if ($c['status']) $sel[] = "`{$c['status']}` AS status";
    if ($c['created']) $sel[] = "`{$c['created']}` AS created";
    $rows = rows_safe($pdo, "SELECT " . implode(',', $sel) . " FROM `{$S['users']}` ORDER BY `$orderCol` DESC LIMIT 8");
    if (!$rows) { echo dim('Aucun utilisateur.'); exit; }
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>Nom</th><th>Email</th><th>Statut</th><th>Inscrit</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $n = (string)($r['name'] ?? '—');
        echo '<tr>';
        echo '<td><div style="display:flex;align-items:center;gap:8px"><span class="user-avatar">' . e(strtoupper(substr($n, 0, 1))) . '</span> ' . e($n) . '</div></td>';
        echo '<td class="cell-dim">' . e((string)($r['email'] ?? '—')) . '</td>';
        echo '<td>' . (isset($r['status']) ? badge((string)$r['status']) : '—') . '</td>';
        echo '<td class="cell-dim">' . e(fmt_ago($r['created'] ?? null)) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    exit;
}

case 'boutiques_pending': {
    if (!$S['boutiques']) { echo dim('Table boutiques introuvable.'); exit; }
    $c = nouru_columns($pdo, $S['boutiques']);
    $sel = ["`{$c['id']}` AS id"];
    if ($c['name']) $sel[] = "`{$c['name']}` AS name";
    if ($c['status']) $sel[] = "`{$c['status']}` AS status";
    if ($c['created']) $sel[] = "`{$c['created']}` AS created";
    $where = '';
    if ($c['status']) $where = "WHERE `{$c['status']}` IN ('pending','waiting','new','suspended')";
    $orderCol = $c['created'] ?: $c['id'];
    $rows = rows_safe($pdo, "SELECT " . implode(',', $sel) . " FROM `{$S['boutiques']}` $where ORDER BY `$orderCol` DESC LIMIT 8");
    if (!$rows) { echo dim('Aucune boutique à traiter.'); exit; }
    echo '<div class="table-wrap"><table class="table"><thead><tr><th>Nom</th><th>Statut</th><th>Depuis</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        echo '<td><strong>' . e((string)($r['name'] ?? '—')) . '</strong></td>';
        echo '<td>' . (isset($r['status']) ? badge((string)$r['status']) : '—') . '</td>';
        echo '<td class="cell-dim">' . e(fmt_ago($r['created'] ?? null)) . '</td>';
        echo '<td style="text-align:right">';
        $isSuspended = isset($r['status']) && strtolower((string)$r['status']) === 'suspended';
        if ($isSuspended) {
            echo '<button class="btn btn-success btn-sm" data-action="activate" data-entity="boutique" data-id="' . e((string)$r['id']) . '" data-refresh-feed>Réactiver</button>';
        } else {
            echo '<button class="btn btn-success btn-sm" data-action="approve" data-entity="boutique" data-id="' . e((string)$r['id']) . '" data-refresh-feed>Approuver</button> ';
            echo '<button class="btn btn-danger btn-sm" data-action="suspend" data-entity="boutique" data-id="' . e((string)$r['id']) . '" data-refresh-feed data-confirm="Suspendre cette boutique ?">Suspendre</button>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
    exit;
}

case 'messages': {
    if (!$S['messages']) { echo dim('Table messages introuvable.'); exit; }
    $c = nouru_columns($pdo, $S['messages']);
    $orderCol = $c['created'] ?: $c['id'];
    $msgCol = column_exists($pdo, $S['messages'], 'message') ? 'message'
            : (column_exists($pdo, $S['messages'], 'content') ? 'content'
            : (column_exists($pdo, $S['messages'], 'body') ? 'body' : null));
    $sel = ["`{$c['id']}` AS id"];
    if ($msgCol) $sel[] = "`$msgCol` AS message";
    if ($c['created']) $sel[] = "`{$c['created']}` AS created";
    $rows = rows_safe($pdo, "SELECT " . implode(',', $sel) . " FROM `{$S['messages']}` ORDER BY `$orderCol` DESC LIMIT 8");
    if (!$rows) { echo dim('Aucun message.'); exit; }
    echo '<div style="display:flex;flex-direction:column;gap:8px">';
    foreach ($rows as $r) {
        $m = mb_substr((string)($r['message'] ?? '—'), 0, 100);
        echo '<div style="padding:10px;background:var(--surface-2);border-radius:9px;border:1px solid var(--border)">';
        echo '<div style="font-size:12.5px">' . e($m) . '</div>';
        echo '<div class="cell-dim" style="font-size:10.5px;margin-top:4px">' . e(fmt_ago($r['created'] ?? null)) . '</div>';
        echo '</div>';
    }
    echo '</div>';
    exit;
}

}
echo dim('Flux inconnu.');
