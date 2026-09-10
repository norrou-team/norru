<?php require_once('header.php'); ?>

<?php
require_once('header.php');

// ID boutique
$id_boutique = $_GET['id'] ?? null;
if (!$id_boutique) {
    echo "<div class='alert alert-danger'>Boutique non spécifiée.</div>";
    require_once('footer.php');
    exit;
}

/*
    Récupération des règles :
    - tbl_boutique_country  → pays
    - tbl_boutique_city     → ville
    - tbl_boutique_commune  → commune
*/
$stmt = $pdo->prepare("
    SELECT r.*,
           co.country_name,
           ci.city_name,
           cm.commune_name
    FROM tbl_shipping_rules r
    LEFT JOIN tbl_boutique_country co ON r.country_id = co.id
    LEFT JOIN tbl_boutique_city ci ON r.city_id = ci.id
    LEFT JOIN tbl_boutique_commune cm ON r.commune_id = cm.id
    WHERE r.boutique_id = ?
    ORDER BY co.country_name ASC, ci.city_name ASC, cm.commune_name ASC
");
$stmt->execute([$id_boutique]);
$rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="content-header">
    <div class="content-header-left">
        <h1>Gestion des règles de livraison</h1>
        <p class="text-muted">Paramétrez précisément les frais de livraison pour votre boutique.</p>
    </div>
</section>

<section class="content">

<?php if (empty($rules)): ?>
    <div class="alert alert-warning" style="font-size:16px; padding:20px;">
        <strong>⚠ Aucune règle enregistrée.</strong><br>
        Ajoutez vos pays, villes, communes et règles pour activer la livraison.
    </div>

<?php else: ?>

<div class="box box-info">
    <div class="box-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
            <tr>
                <th>#</th>
                <th>Pays</th>
                <th>Ville</th>
                <th>Commune</th>
                <th>Type</th>
                <th>Montant / Base</th>
                <th>Poids (kg)</th>
                <th>Prix / kg</th>
                <th>Livraison gratuite</th>
                <th>Actions</th>
            </tr>
            </thead>

            <tbody>
            <?php foreach ($rules as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>

                    <td><?= $r['country_name'] ?: '—' ?></td>
                    <td><?= $r['city_name'] ?: 'Toutes' ?></td>
                    <td><?= $r['commune_name'] ?: 'Toutes' ?></td>

                    <td>
                        <?php if ($r['rule_type'] === 'fixed'): ?>
                            <span class="label label-primary">Frais fixe</span>
                        <?php elseif ($r['rule_type'] === 'zone'): ?>
                            <span class="label label-info">Selon zone</span>
                        <?php elseif ($r['rule_type'] === 'weight'): ?>
                            <span class="label label-warning">Par poids</span>
                        <?php endif; ?>
                    </td>

                    <!-- Montants adaptés selon le type -->
                    <td>
                        <?php
                        if ($r['rule_type'] === 'fixed') {
                            echo number_format($r['fixed_amount'], 2) . " $";
                        } elseif ($r['rule_type'] === 'zone') {
                            echo number_format($r['zone_amount'], 2) . " $";
                        } elseif ($r['rule_type'] === 'weight') {
                            echo number_format($r['weight_amount'], 2) . " $";
                        } else {
                            echo "—";
                        }
                        ?>
                    </td>

                    <td>
                        <?php
                        if ($r['rule_type'] === 'weight') {
                            echo $r['weight_min'] . " - " . $r['weight_max'] . " kg";
                        } else {
                            echo "—";
                        }
                        ?>
                    </td>

                    <td><?= $r['price_per_kg'] ? number_format($r['price_per_kg'], 2) . " $" : '—' ?></td>

                    <td>
                        <?= $r['free_shipping_min'] ? number_format($r['free_shipping_min'], 2) . " $" : '—' ?>
                    </td>

                    <td>
                        <a href="shipping-edit.php?id=<?= $r['id'] ?>&boutique=<?= $id_boutique ?>" 
                           class="btn btn-primary btn-sm">
                            Modifier
                        </a>

                        <a href="shipping-delete.php?id=<?= $r['id'] ?>&boutique=<?= $id_boutique ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Supprimer cette règle ?')">
                            Supprimer
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>

        </table>
    </div>
</div>

<?php endif; ?>

    <br>

    <a href="shipping-add.php?id=<?= $id_boutique ?>" class="btn btn-success btn-lg">
        ➕ Ajouter une règle
    </a>

    <a href="shipping-country.php?id=<?= $id_boutique ?>" class="btn btn-default btn-lg" style="margin-left:10px;">
        🌍 Gérer pays, villes & communes
    </a>

</section>

<?php require_once('footer.php'); ?>

