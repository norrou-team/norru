<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
if (!admin_is_logged()) { http_response_code(401); exit; }
header('Content-Type: text/html; charset=utf-8');
$S = nouru_schema($pdo);
$id = $_GET['id'] ?? '';
if (!$S['messages'] || $id === '') { echo '<div class="cell-dim">Pas de données.</div>'; exit; }
$c = nouru_columns($pdo, $S['messages']);
$msgCol = column_exists($pdo, $S['messages'], 'message') ? 'message'
        : (column_exists($pdo, $S['messages'], 'content') ? 'content' : 'body');
$fkCol = column_exists($pdo, $S['messages'], 'conv_id') ? 'conv_id'
    : (column_exists($pdo, $S['messages'], 'conversation_id') ? 'conversation_id'
    : (column_exists($pdo, $S['messages'], 'thread_id') ? 'thread_id' : null));
if ($fkCol) {
    $rows = rows_safe($pdo, "SELECT * FROM `{$S['messages']}` WHERE `$fkCol` = ? ORDER BY `{$c['created']}` ASC LIMIT 500", [$id]);
} else {
    $rows = rows_safe($pdo, "SELECT * FROM `{$S['messages']}` WHERE `{$c['id']}` = ? LIMIT 500", [$id]);
}
if (!$rows) { echo '<div class="cell-dim">Aucun message.</div>'; exit; }
echo '<div style="display:flex;flex-direction:column;gap:8px">';
foreach ($rows as $r) {
    $msg = (string)($r[$msgCol] ?? '—');
    $when = $r[$c['created']] ?? null;
    echo '<div style="padding:9px 11px;background:var(--surface-2);border-radius:10px"><div style="font-size:12.5px">' . e($msg) . '</div><div class="cell-dim" style="font-size:10px;margin-top:3px">' . e(fmt_ago($when)) . '</div></div>';
}
echo '</div>';
