<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
if (!admin_is_logged()) { http_response_code(401); exit; }
header('Content-Type: text/html; charset=utf-8');
$S = nouru_schema($pdo);
if (!$S['conversations']) {
    // Fallback : agrège les messages par sender/receiver si pas de table conversations
    if (!$S['messages']) { echo '<div class="cell-dim" style="padding:14px">Aucune donnée.</div>'; exit; }
    $c = nouru_columns($pdo, $S['messages']);
    $orderCol = $c['created'] ?: $c['id'];
    $rows = rows_safe($pdo, "SELECT * FROM `{$S['messages']}` ORDER BY `$orderCol` DESC LIMIT 20");
} else {
    $c = nouru_columns($pdo, $S['conversations']);
    $orderCol = $c['created'] ?: $c['id'];
    $rows = rows_safe($pdo, "SELECT * FROM `{$S['conversations']}` ORDER BY `$orderCol` DESC LIMIT 20");
}
if (!$rows) { echo '<div class="cell-dim" style="padding:14px">Aucune conversation.</div>'; exit; }
echo '<div style="display:flex;flex-direction:column;gap:6px">';
foreach ($rows as $r) {
    $title = $r['subject'] ?? $r['title'] ?? $r['name'] ?? ('Conversation #' . ($r[$c['id']] ?? ''));
    $preview = $r['last_message'] ?? $r['message'] ?? $r['content'] ?? $r['body'] ?? '';
    $when = $r[$c['created'] ?? ''] ?? null;
    echo '<div style="padding:10px 12px;background:var(--surface-2);border-radius:9px;border:1px solid var(--border);cursor:pointer" onclick="window.location=\'thread.php?id=' . urlencode((string)($r[$c['id']] ?? '')) . '\'">';
    echo '<div style="font-size:12.5px;font-weight:700">' . e(mb_substr((string)$title, 0, 50)) . '</div>';
    if ($preview) echo '<div class="cell-dim" style="font-size:11px;margin-top:2px">' . e(mb_substr((string)$preview, 0, 80)) . '</div>';
    if ($when) echo '<div class="cell-dim" style="font-size:10px;margin-top:3px">' . e(fmt_ago($when)) . '</div>';
    echo '</div>';
}
echo '</div>';
