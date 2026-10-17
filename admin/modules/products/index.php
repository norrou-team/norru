<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Produits';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Catalogue produits</div><div class="page-sub">Modération et stock</div></div></div>
<?php
if (!$S['products']) { echo '<div class="alert alert-err">Table produits introuvable.</div>'; }
else {
    $c = nouru_columns($pdo, $S['products']);
    render_list($pdo, [
        'entity' => 'product', 'table' => $S['products'], 'cols' => $c,
        'display' => array_filter([
            $c['image'] ? ['key' => $c['image'], 'label' => '', 'type' => 'thumb'] : null,
            ['key' => $c['name'] ?: $c['id'], 'label' => 'Produit', 'type' => 'bold'],
            $c['price'] ? ['key' => $c['price'], 'label' => 'Prix', 'type' => 'money'] : null,
            $c['stock'] ? ['key' => $c['stock'], 'label' => 'Stock'] : null,
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Ajouté', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$c['name']]),
        'filters' => $c['status'] ? [[
            'key' => $c['status'], 'label' => 'Statut', 'col' => $c['status'],
            'options' => ['active' => 'Actif', 'suspended' => 'Suspendu', 'featured' => 'En vedette', 'pending' => 'En attente'],
        ]] : [],
        'actions' => [
            ['label' => 'Activer', 'action' => 'activate', 'class' => 'btn-success', 'if_status' => ['suspended','pending','inactive']],
            ['label' => 'Suspendre', 'action' => 'suspend', 'class' => 'btn-danger', 'if_status' => ['active','featured'], 'confirm' => 'Suspendre ce produit ?'],
            ['label' => 'Mettre en vedette', 'action' => 'feature', 'class' => 'btn-primary', 'if_status' => ['active']],
        ],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
