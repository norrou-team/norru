<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Lives commerce';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div><div class="page-title">Lives commerce</div><div class="page-sub">LiveKit · suivi des sessions en direct</div></div>
  <div class="live-ind">LIVE</div>
</div>
<?php
if (!$S['lives']) { echo '<div class="alert alert-info">Aucune table de lives détectée.</div>'; }
else {
    $c = nouru_columns($pdo, $S['lives']);
    render_list($pdo, [
        'entity' => 'live', 'table' => $S['lives'], 'cols' => $c,
        'display' => array_filter([
            ['key' => $c['id'], 'label' => 'ID', 'type' => 'mono'],
            $c['name'] ? ['key' => $c['name'], 'label' => 'Titre', 'type' => 'bold'] : null,
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Démarré', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['name']]),
        'filters' => $c['status'] ? [[
            'key' => $c['status'], 'label' => 'Statut', 'col' => $c['status'],
            'options' => ['live'=>'En direct','ended'=>'Terminé','scheduled'=>'Programmé','blocked'=>'Bloqué'],
        ]] : [],
        'actions' => [
            ['label' => 'Terminer', 'action' => 'end', 'class' => 'btn-warning', 'if_status' => ['live'], 'confirm' => 'Terminer ce live ?'],
            ['label' => 'Bloquer', 'action' => 'block', 'class' => 'btn-danger', 'confirm' => 'Bloquer ce live ?'],
        ],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
