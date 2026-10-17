<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$pageTitle = 'Journaux d\'activité';
$q = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT l.*, a.username FROM admin_activity_log l LEFT JOIN admin_users a ON a.id = l.admin_id';
$params = [];
if ($q !== '') { $sql .= ' WHERE l.action LIKE ? OR l.entity_type LIKE ? OR a.username LIKE ?'; $params = ["%$q%", "%$q%", "%$q%"]; }
$sql .= ' ORDER BY l.id DESC LIMIT 200';
$rows = rows_safe($pdo, $sql, $params);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Journaux d'activité</div><div class="page-sub">Actions des administrateurs — 200 dernières lignes</div></div></div>
<form method="get" class="toolbar">
  <input class="form-input" type="text" name="q" value="<?= e($q) ?>" placeholder="Chercher action, entité, user…" style="min-width:280px">
  <button class="btn btn-primary">Filtrer</button>
</form>
<div class="panel" style="padding:0"><div class="table-wrap"><table class="table">
<thead><tr><th>Date</th><th>Admin</th><th>Action</th><th>Entité</th><th>ID</th><th>IP</th><th>Détails</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td class="cell-dim"><?= e(fmt_date($r['created_at'])) ?></td>
  <td><strong><?= e((string)($r['username'] ?? '—')) ?></strong></td>
  <td><?= badge((string)$r['action']) ?></td>
  <td class="cell-dim"><?= e((string)($r['entity_type'] ?? '—')) ?></td>
  <td class="cell-mono"><?= e((string)($r['entity_id'] ?? '—')) ?></td>
  <td class="cell-dim"><?= e((string)($r['ip_address'] ?? '—')) ?></td>
  <td class="cell-dim" style="max-width:300px;overflow:hidden;text-overflow:ellipsis"><?= e((string)($r['details'] ?? '—')) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="cell-dim" style="text-align:center;padding:20px">Aucun journal.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
