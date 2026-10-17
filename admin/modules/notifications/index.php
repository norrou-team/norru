<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Notifications';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Notifications</div><div class="page-sub">Historique et envoi</div></div></div>
<?php
if (!$S['notifications']) { echo '<div class="alert alert-info">Pas de table notifications.</div>'; }
else {
    $c = nouru_columns($pdo, $S['notifications']);
    render_list($pdo, [
        'entity' => 'notification', 'table' => $S['notifications'], 'cols' => $c,
        'display' => array_filter([
            ['key' => $c['id'], 'label' => '#', 'type' => 'mono'],
            $c['name'] ? ['key' => $c['name'], 'label' => 'Titre', 'type' => 'bold'] : (column_exists($pdo, $S['notifications'], 'message') ? ['key' => 'message', 'label' => 'Message'] : null),
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Envoyée', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['name']]),
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
