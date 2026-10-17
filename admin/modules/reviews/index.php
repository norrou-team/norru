<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
require_once dirname(__DIR__, 2) . '/includes/list_renderer.php';
$pageTitle = 'Avis & évaluations';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Avis & évaluations</div><div class="page-sub">Modération des commentaires</div></div></div>
<?php
if (!$S['reviews']) { echo '<div class="alert alert-info">Pas de table avis.</div>'; }
else {
    $c = nouru_columns($pdo, $S['reviews']);
    $rateCol = column_exists($pdo, $S['reviews'], 'rating') ? 'rating' : (column_exists($pdo, $S['reviews'], 'stars') ? 'stars' : null);
    $commentCol = column_exists($pdo, $S['reviews'], 'comment') ? 'comment' : (column_exists($pdo, $S['reviews'], 'review') ? 'review' : (column_exists($pdo, $S['reviews'], 'content') ? 'content' : null));
    render_list($pdo, [
        'entity' => 'review', 'table' => $S['reviews'], 'cols' => $c,
        'display' => array_filter([
            ['key' => $c['id'], 'label' => '#', 'type' => 'mono'],
            $rateCol ? ['key' => $rateCol, 'label' => 'Note'] : null,
            $commentCol ? ['key' => $commentCol, 'label' => 'Commentaire'] : null,
            $c['status'] ? ['key' => $c['status'], 'label' => 'Statut', 'type' => 'status'] : null,
            $c['created'] ? ['key' => $c['created'], 'label' => 'Posté', 'type' => 'ago'] : null,
        ]),
        'search_cols' => array_filter([$commentCol]),
        'actions' => [
            ['label' => 'Approuver', 'action' => 'approve', 'class' => 'btn-success', 'if_status' => ['pending','waiting']],
            ['label' => 'Rejeter', 'action' => 'reject', 'class' => 'btn-danger'],
        ],
    ]);
}
require dirname(__DIR__, 2) . '/includes/footer.php';
