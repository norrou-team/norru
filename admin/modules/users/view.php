<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
$pageTitle = 'Utilisateur';
$S = nouru_schema($pdo);
$id = $_GET['id'] ?? '';
$row = null; $c = [];
if ($S['users'] && $id !== '') {
    $c = nouru_columns($pdo, $S['users']);
    $st = $pdo->prepare("SELECT * FROM `{$S['users']}` WHERE `{$c['id']}` = ?");
    try { $st->execute([$id]); $row = $st->fetch(); } catch (Throwable $e) {}
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Fiche utilisateur #<?= e((string)$id) ?></div>
    <a href="index.php" class="page-sub">Retour</a>
  </div>
  <?php if ($row): ?>
  <div style="display:flex;gap:6px">
    <button class="btn btn-success" data-action="activate" data-entity="user" data-id="<?= e((string)$id) ?>">Activer</button>
    <button class="btn btn-danger" data-action="suspend" data-entity="user" data-id="<?= e((string)$id) ?>" data-confirm="Suspendre ?">Suspendre</button>
  </div>
  <?php endif; ?>
</div>
<?php if (!$row): ?><div class="alert alert-err">Utilisateur introuvable.</div><?php else: ?>
<div class="panel"><table class="table"><tbody>
<?php foreach ($row as $k => $v): ?><tr>
<td class="cell-dim" style="width:30%"><?= e($k) ?></td>
<td><?= is_scalar($v) ? e((string)$v) : '—' ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
