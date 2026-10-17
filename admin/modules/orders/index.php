<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Commandes';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Commandes</div>
    <div class="page-sub">Vérification, validation et suivi — temps réel</div>
  </div>
</div>
<?php
if (!$S['orders']) { echo '<div class="alert alert-err">Table commandes introuvable dans la base.</div>'; }
else {
    $cols = nouru_columns($pdo, $S['orders']);
    render_list($pdo, [
        'title' => 'Commandes', 'entity' => 'order',
        'table' => $S['orders'], 'cols' => $cols,
        'display' => [
            ['key' => $cols['id'], 'label' => 'Réf.', 'type' => 'mono'],
            ['key' => $cols['name'] ?? $cols['id'], 'label' => 'Référence'],
            ['key' => $cols['price'] ?? $cols['id'], 'label' => 'Montant', 'type' => 'money'],
            ['key' => $cols['status'] ?? $cols['id'], 'label' => 'Statut', 'type' => 'status'],
            ['key' => $cols['created'] ?? $cols['id'], 'label' => 'Date', 'type' => 'ago'],
        ],
        'search_cols' => array_filter([$cols['id'], $cols['name'], $cols['email']]),
        'filters' => $cols['status'] ? [[
            'key' => $cols['status'], 'label' => 'Statut', 'col' => $cols['status'],
            'options' => ['pending'=>'En attente','processing'=>'En traitement','verified'=>'Vérifiée','validated'=>'Validée','shipped'=>'Expédiée','delivered'=>'Livrée','cancelled'=>'Annulée'],
        ]] : [],
        'actions' => [
            ['label' => 'Vérifier', 'action' => 'verify', 'class' => 'btn-success', 'if_status' => ['pending','waiting','new'], 'confirm' => 'Marquer cette commande comme vérifiée ?'],
            ['label' => 'Valider', 'action' => 'validate', 'class' => 'btn-success', 'if_status' => ['verified','processing']],
            ['label' => 'Expédier', 'action' => 'ship', 'class' => 'btn-primary', 'if_status' => ['validated','confirmed']],
            ['label' => 'Livrée', 'action' => 'deliver', 'class' => 'btn-primary', 'if_status' => ['shipped']],
            ['label' => 'Annuler', 'action' => 'cancel', 'class' => 'btn-danger', 'confirm' => 'Annuler cette commande ?'],
        ],
        'extra_actions' => [['label' => 'Détails', 'href' => 'view.php?id={id}', 'class' => 'btn-ghost']],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
