<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Boutiques';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Boutiques fournisseurs</div>
    <div class="page-sub">Activation, suspension, approbation — synchronisé avec l'app mobile</div>
  </div>
</div>
<?php
// Boutiques en attente de vérification : normes de l'app, approbation seulement si tout est rempli.
require_once dirname(__DIR__, 3) . '/api_php/_shop_readiness.php';
$pending = [];
try {
    nouru_shop_verification_table($pdo);
    $ids = $pdo->query("SELECT b.id FROM tbl_boutiques b LEFT JOIN nouru_shop_verifications v ON v.boutique_id = b.id
        WHERE b.actif = 0 ORDER BY (v.status = 'submitted') DESC, v.submitted_at DESC, b.id DESC LIMIT 30")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    foreach ($ids as $bid) $pending[] = nouru_shop_readiness($pdo, (int)$bid);
} catch (Throwable $e) { $pending = []; }
$submitted = count(array_filter($pending, static fn($p) => ($p['status'] ?? '') === 'submitted'));
?>
<div class="panel" style="margin-bottom:18px">
  <div class="panel-head" style="display:flex;align-items:center;gap:10px">
    <div class="panel-title">Boutiques à vérifier</div>
    <span class="badge badge-yellow"><?= (int)$submitted ?> demande(s) envoyée(s)</span>
    <span class="badge badge-gray"><?= count($pending) ?> hors ligne</span>
  </div>
  <?php if (!$pending): ?>
    <div class="page-sub">Aucune boutique en attente.</div>
  <?php else: foreach ($pending as $p): ?>
    <div data-row style="border-top:1px solid var(--border);padding:12px 0;display:grid;grid-template-columns:minmax(180px,240px) 1fr auto;gap:14px;align-items:start">
      <div>
        <div style="font-weight:800"><?= e($p['name'] ?? '') ?></div>
        <div class="page-sub"><?= (int)($p['done'] ?? 0) ?>/<?= (int)($p['total'] ?? 0) ?> normes ·
          <?= ($p['status'] ?? '') === 'submitted' ? 'demande envoyée' : (($p['status'] ?? '') === 'rejected' ? 'refusée' : 'en préparation') ?></div>
        <?php if (!empty($p['reject_reason'])): ?><div class="page-sub" style="color:var(--red)">Motif : <?= e($p['reject_reason']) ?></div><?php endif; ?>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:6px">
        <?php foreach (($p['checks'] ?? []) as $c): ?>
          <span class="badge <?= $c['ok'] ? 'badge-green' : 'badge-red' ?>" title="<?= e($c['detail']) ?>"><?= $c['ok'] ? '' : '' ?> <?= e($c['title']) ?></span>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:6px;white-space:nowrap">
        <a class="btn btn-ghost btn-sm" href="view.php?id=<?= (int)$p['boutique_id'] ?>">Détails</a>
        <button class="btn btn-danger btn-sm" data-action="reject" data-entity="boutique" data-id="<?= (int)$p['boutique_id'] ?>" data-reason-prompt="Motif du refus (visible par le vendeur) :">Refuser</button>
        <button class="btn btn-success btn-sm" data-action="approve" data-entity="boutique" data-id="<?= (int)$p['boutique_id'] ?>" <?= empty($p['ready']) ? 'disabled title="Normes incomplètes"' : 'data-confirm="Mettre cette boutique en ligne ?"' ?>>Approuver</button>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>
<?php
if (!$S['boutiques']) { echo '<div class="alert alert-err">Table boutiques introuvable.</div>'; }
else {
    $c = nouru_columns($pdo, $S['boutiques']);
    render_list($pdo, [
        'title' => 'Boutiques', 'entity' => 'boutique',
        'table' => $S['boutiques'], 'cols' => $c,
        'display' => array_filter([
            $c['image'] ? ['key' => $c['image'], 'label' => '', 'type' => 'thumb'] : null,
            ['key' => $c['name'] ?: $c['id'], 'label' => 'Boutique', 'type' => 'bold'],
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Créée', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['name'], $c['email'], $c['phone']]),
        'filters' => $c['status'] ? [[
            'key' => $c['status'], 'label' => 'Statut', 'col' => $c['status'],
            'options' => ['active' => 'Active', 'pending' => 'En attente', 'suspended' => 'Suspendue', 'rejected' => 'Rejetée'],
        ]] : [],
        'actions' => [
            ['label' => 'Approuver', 'action' => 'approve', 'class' => 'btn-success', 'if_status' => ['pending','waiting','new']],
            ['label' => 'Activer', 'action' => 'activate', 'class' => 'btn-success', 'if_status' => ['suspended','inactive']],
            ['label' => 'Suspendre', 'action' => 'suspend', 'class' => 'btn-danger', 'if_status' => ['active','approved'], 'confirm' => 'Suspendre cette boutique ?'],
            ['label' => 'Rejeter', 'action' => 'reject', 'class' => 'btn-danger', 'if_status' => ['pending','waiting'], 'confirm' => 'Rejeter cette demande ?'],
        ],
        'extra_actions' => [['label' => 'Détails', 'href' => 'view.php?id={id}', 'class' => 'btn-ghost']],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
