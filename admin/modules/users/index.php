<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Utilisateurs';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Utilisateurs</div>
    <div class="page-sub">Clients Nouru — activation, suspension, consultation</div>
  </div>
</div>
<?php
if (!$S['users']) { echo '<div class="alert alert-err">Table utilisateurs introuvable.</div>'; }
else {
    $c = nouru_columns($pdo, $S['users']);
    render_list($pdo, [
        'entity' => 'user', 'table' => $S['users'], 'cols' => $c,
        'display' => array_filter([
            ['key' => $c['id'], 'label' => '#', 'type' => 'mono'],
            ['key' => $c['name'] ?: $c['id'], 'label' => 'Nom', 'type' => 'bold'],
            $c['email'] ? ['key' => $c['email'], 'label' => 'Email'] : null,
            $c['phone'] ? ['key' => $c['phone'], 'label' => 'Téléphone'] : null,
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Inscrit', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['name'], $c['email'], $c['phone']]),
        'filters' => $c['status'] ? [[
            'key' => $c['status'], 'label' => 'Statut', 'col' => $c['status'],
            'options' => ['active' => 'Actif', 'suspended' => 'Suspendu', 'banned' => 'Banni', 'pending' => 'En attente'],
        ]] : [],
        'actions' => [
            ['label' => 'Activer', 'action' => 'activate', 'class' => 'btn-success', 'if_status' => ['suspended','pending','inactive']],
            ['label' => 'Suspendre', 'action' => 'suspend', 'class' => 'btn-danger', 'if_status' => ['active'], 'confirm' => 'Suspendre cet utilisateur ?'],
            ['label' => 'Bannir', 'action' => 'ban', 'class' => 'btn-danger', 'confirm' => 'Bannir définitivement ?'],
        ],
        'extra_actions' => [['label' => 'Fiche', 'href' => 'view.php?id={id}']],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
