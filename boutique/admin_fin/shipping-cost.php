<?php require_once('header.php'); ?>

<?php
// ID de la boutique connectée
$id_boutique = $_GET['id'] ?? null;
if (!$id_boutique) {
    echo "<div class='alert alert-danger'>Boutique non spécifiée.</div>";
    exit;
}

// Récupérer les règles de livraison pour cette boutique, triées par pays puis zone
$statement = $pdo->prepare("
    SELECT * 
    FROM tbl_shipping_rules 
    WHERE boutique_id = ? 
    ORDER BY country, zone_name
");
$statement->execute([$id_boutique]);
$rules = $statement->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="content-header">
    <div class="content-header-left">
        <h1>Gestion des tarifs de livraison</h1>
    </div>
</section>

<section class="content">

<?php if (empty($rules)): ?>
    <div class="alert alert-warning" style="font-size:16px; padding:20px;">
        <strong>🎯 Aucune règle de livraison ajoutée pour le moment.</strong><br>
        Veuillez configurer vos tarifs pour activer les commandes dans votre boutique.
    </div>
<?php else: ?>

    <div class="box box-info">
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pays</th>
                        <th>Zone</th>
                        <th>Type</th>
                        <th>Base Price</th>
                        <th>Price / kg</th>
                        <th>Free Shipping ≥</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($rules as $i => $r): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= htmlspecialchars($r['country']) ?></td>
                        <td><?= htmlspecialchars($r['zone_name'] ?? 'N/A') ?></td>
                        <td>
                            <?= $r['rule_type']=='fixed' ? 'Frais fixe' : '' ?>
                            <?= $r['rule_type']=='zone' ? 'Frais par zone' : '' ?>
                            <?= $r['rule_type']=='weight' ? 'Frais par poids / volume' : '' ?>
                        </td>
                        <td><?= htmlspecialchars($r['fixed_amount'] ?? $r['zone_amount'] ?? $r['weight_amount']) ?> $</td>
                        <td><?= htmlspecialchars($r['price_per_kg'] ?? 0) ?> $</td>
                        <td><?= htmlspecialchars($r['free_shipping_min'] ?? '-') ?> $</td>
                        <td>
                            <a href="shipping-edit.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Modifier</a>
                            <a href="shipping-delete.php?id=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Confirmer la suppression ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<a href="country.php?id=<?= $id_boutique ?>" class="btn btn-success btn-lg">➕ Ajouter une règle de livraison</a>

</section>

<?php require_once('footer.php'); ?>
