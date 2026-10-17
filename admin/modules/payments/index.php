<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Paiements';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Paiements & transactions</div><div class="page-sub">Validation, remboursements</div></div></div>
<?php
if (!$S['payments']) { echo '<div class="alert alert-err">Table paiements introuvable.</div>'; }
else {
    $c = nouru_columns($pdo, $S['payments']);
    render_list($pdo, [
        'entity' => 'payment', 'table' => $S['payments'], 'cols' => $c,
        'display' => array_filter([
            ['key' => $c['id'], 'label' => 'ID', 'type' => 'mono'],
            $c['price'] ? ['key' => $c['price'], 'label' => 'Montant', 'type' => 'money'] : null,
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Date', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['id']]),
        'filters' => $c['status'] ? [[
            'key' => $c['status'], 'label' => 'Statut', 'col' => $c['status'],
            'options' => ['paid'=>'Payé','pending'=>'En attente','failed'=>'Échoué','refunded'=>'Remboursé'],
        ]] : [],
        'actions' => [
            ['label' => 'Approuver', 'action' => 'approve', 'class' => 'btn-success', 'if_status' => ['pending','waiting','processing']],
            ['label' => 'Rejeter', 'action' => 'reject', 'class' => 'btn-danger', 'if_status' => ['pending'], 'confirm' => 'Rejeter ce paiement ?'],
            ['label' => 'Rembourser', 'action' => 'refund', 'class' => 'btn-warning', 'if_status' => ['paid','success','completed'], 'confirm' => 'Rembourser ?'],
        ],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
