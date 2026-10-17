<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
if (!admin_is_logged()) { http_response_code(401); exit; }
header('Content-Type: text/html; charset=utf-8');
$S = nouru_schema($pdo);
if (!$S['messages']) { echo '<div class="cell-dim" style="padding:14px">Aucun message.</div>'; exit; }
$c = nouru_columns($pdo, $S['messages']);
$orderCol = $c['created'] ?: $c['id'];
$msgCol = column_exists($pdo, $S['messages'], 'message') ? 'message'
        : (column_exists($pdo, $S['messages'], 'content') ? 'content'
        : (column_exists($pdo, $S['messages'], 'body') ? 'body' : null));
$sel = ["`{$c['id']}` AS id"];
if ($msgCol) $sel[] = "`$msgCol` AS msg";
if ($c['created']) $sel[] = "`{$c['created']}` AS created";
foreach (['sender_id','receiver_id','from_user','to_user','sender','receiver'] as $f) {
    if (column_exists($pdo, $S['messages'], $f)) $sel[] = "`$f`";
}
$rows = rows_safe($pdo, "SELECT " . implode(',', $sel) . " FROM `{$S['messages']}` ORDER BY `$orderCol` DESC LIMIT 30");
if (!$rows) { echo '<div class="cell-dim" style="padding:14px">Aucun message.</div>'; exit; }
echo '<div style="display:flex;flex-direction:column-reverse;gap:6px">';
foreach ($rows as $r) {
    $msg = (string)($r['msg'] ?? '—');
    $when = $r['created'] ?? null;
    $from = $r['sender_id'] ?? $r['from_user'] ?? $r['sender'] ?? '?';
    $to = $r['receiver_id'] ?? $r['to_user'] ?? $r['receiver'] ?? '?';
    echo '<div style="padding:9px 11px;background:var(--surface-2);border-radius:9px;border-left:3px solid var(--accent)">';
    echo '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px">';
    echo '<span style="font-size:10.5px;color:var(--muted);font-weight:700">#' . e((string)$from) . ' #' . e((string)$to) . '</span>';
    echo '<span class="cell-dim" style="font-size:10px">' . e(fmt_ago($when)) . '</span>';
    echo '</div>';
    echo '<div style="font-size:12px">' . e(mb_substr($msg, 0, 180)) . '</div>';
    echo '</div>';
}
echo '</div>';
