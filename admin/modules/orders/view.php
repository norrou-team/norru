<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
$pageTitle = 'Détail commande';
$S = nouru_schema($pdo);
$id = $_GET['id'] ?? '';
$order = null; $items = []; $cols = []; $icols = [];
if ($S['orders'] && $id !== '') {
    $cols = nouru_columns($pdo, $S['orders']);
    $st = $pdo->prepare("SELECT * FROM `{$S['orders']}` WHERE `{$cols['id']}` = ?");
    try { $st->execute([$id]); $order = $st->fetch(); } catch (Throwable $e) {}
    if ($order && $S['order_items']) {
        $icols = nouru_columns($pdo, $S['order_items']);
        $fk = column_exists($pdo, $S['order_items'], 'order_id') ? 'order_id' : ($icols['id'] ?? null);
        $st = $pdo->prepare("SELECT * FROM `{$S['order_items']}` WHERE `$fk` = ?");
        try { $st->execute([$id]); $items = $st->fetchAll() ?: []; } catch (Throwable $e) {}
    }
}
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Commande #<?= e((string)$id) ?></div>
    <a href="index.php" class="page-sub">Retour aux commandes</a>
  </div>
  <?php if ($order && !empty($cols['status'])): ?>
  <div style="display:flex;gap:6px;flex-wrap:wrap">
    <button class="btn btn-success" data-action="verify" data-entity="order" data-id="<?= e((string)$id) ?>">Vérifier</button>
    <button class="btn btn-primary" data-action="validate" data-entity="order" data-id="<?= e((string)$id) ?>">Valider</button>
    <button class="btn btn-primary" data-action="ship" data-entity="order" data-id="<?= e((string)$id) ?>">Expédier</button>
    <button class="btn btn-success" data-action="deliver" data-entity="order" data-id="<?= e((string)$id) ?>">Livrée</button>
    <button class="btn btn-danger" data-action="cancel" data-entity="order" data-id="<?= e((string)$id) ?>" data-confirm="Annuler définitivement ?">Annuler</button>
  </div>
  <?php endif; ?>
</div>

<?php if (!$order): ?>
  <div class="alert alert-err">Commande introuvable.</div>
<?php else: ?>
  <div class="row-21">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Informations</div></div>
      <table class="table">
        <tbody>
        <?php foreach ($order as $k => $v): ?>
          <tr><td class="cell-dim" style="width:30%"><?= e($k) ?></td><td><?= is_scalar($v) ? e((string)$v) : '—' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Statut</div></div>
      <?php if (!empty($cols['status']) && isset($order[$cols['status']])) echo badge((string)$order[$cols['status']]); ?>
      <?php if (!empty($cols['created']) && isset($order[$cols['created']])): ?>
        <div class="cell-dim" style="margin-top:10px;font-size:11.5px">Créée <?= e(fmt_date($order[$cols['created']])) ?></div>
      <?php endif; ?>
      <?php if (!empty($cols['price']) && isset($order[$cols['price']])): ?>
        <div style="margin-top:12px;font-size:22px;font-weight:900;color:var(--accent-2)"><?= e(fmt_money($order[$cols['price']])) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($items): ?>
  <div class="panel">
    <div class="panel-head"><div class="panel-title">Articles (<?= count($items) ?>)</div></div>
    <div class="table-wrap"><table class="table"><thead><tr>
      <?php foreach (array_keys($items[0]) as $h) echo '<th>' . e((string)$h) . '</th>'; ?>
    </tr></thead><tbody>
    <?php foreach ($items as $it): ?><tr>
      <?php foreach ($it as $v): ?><td><?= is_scalar($v) ? e((string)$v) : '—' ?></td><?php endforeach; ?>
    </tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
  <?php endif; ?>
<?php endif; ?>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
