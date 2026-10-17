<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Catégories';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Catégories</div><div class="page-sub">Arborescence du catalogue</div></div></div>
<?php
if (!$S['categories']) { echo '<div class="alert alert-err">Table catégories introuvable.</div>'; }
else {
    $c = nouru_columns($pdo, $S['categories']);
    render_list($pdo, [
        'entity' => 'category', 'table' => $S['categories'], 'cols' => $c,
        'display' => array_filter([
            ['key' => $c['id'], 'label' => '#', 'type' => 'mono'],
            ['key' => $c['name'] ?: $c['id'], 'label' => 'Nom', 'type' => 'bold'],
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Créée', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['name']]),
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
