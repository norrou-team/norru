<?php
session_start();
include("style/admin/inc/config.php");

$cust_id = $_SESSION['customer']['cust_id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT b.id, b.nom_boutique, b.date_creation,
           COALESCE(s.logo, '') AS logo,
           COALESCE(s.featured_product_title, '') AS featured_product_title,
           (SELECT COUNT(*) FROM tbl_slider sl WHERE sl.nom_boutique = b.nom_boutique) AS sliders,
           (SELECT COUNT(*) FROM tbl_product p WHERE p.nom_boutique = b.nom_boutique) AS produits
    FROM tbl_boutiques b
    LEFT JOIN tbl_settings s ON s.nom_boutique = b.nom_boutique
    WHERE b.id_proprietaire = ? AND b.actif = 0
    ORDER BY b.date_creation DESC
");
$stmt->execute([$cust_id]);
$boutiques = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($boutiques)) {
    echo "<p class='text-muted text-center mt-4'>Aucune boutique inactive trouvée.</p>";
    exit;
}
?>

<style>
/* ================= TABLEAU ================= */
.table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; background: #fff; border-radius: 12px; padding: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);}
.table-boutiques { width: 100%; border-collapse: collapse; min-width: 800px; text-align: center;}
.table-boutiques th, .table-boutiques td { padding: 10px; border-bottom: 1px solid #eee; white-space: nowrap; font-size: 14px; }
.table-boutiques thead { background: #f4442c; color: #fff; }
.table-boutiques tr:hover { background: #f9f9f9; }

/* ================= PROGRESSION ================= */
.progress { height: 22px; border-radius: 6px; background: #e9ecef; overflow: hidden; }
.progress-bar { font-size: 12px; line-height: 22px; font-weight: bold; color: #fff; transition: width 0.5s ease; }

/* ================= BADGES ================= */
.badge { font-size: 13px; padding: 4px 7px; }
.badge-status { font-weight: bold; padding: 5px 10px; border-radius: 6px; color: #fff; }
.bg-complet { background-color: #28a745; }
.bg-incomplet { background-color: #fd7e14; }

/* ================= BOUTONS ================= */
.btn-custom { padding: 6px 10px; font-size: 13px; border-radius: 6px; }

/* ================= CARTES MOBILE ================= */
.cards-wrapper { display: none; }
.card-boutique { background: #fff; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 15px; padding: 15px; }
.card-boutique h5 { margin: 0 0 10px; font-weight: 600; }
.card-boutique .badges span { margin-right: 5px; }
.card-boutique .actions { margin-top: 10px; display: flex; flex-wrap: wrap; gap: 5px; }

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
    .table-wrapper { display: none; }
    .cards-wrapper { display: block; }
}
</style>

<div class="table-wrapper mt-3">
    <table class="table-boutiques">
        <thead>
            <tr>
                <th>Boutique</th>
                <th>Logo</th>
                <th>Slider</th>
                <th>Produit vedette</th>
                <th>Produits</th>
                <th>Progression</th>
                <th>Statut</th>
                <th>Voir</th>
                <th>Paiement</th>
                <th>Supprimer</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($boutiques as $b): 
                $logo_ok = !empty($b['logo']);
                $slider_ok = $b['sliders'] > 0;
                $featured_ok = !empty($b['featured_product_title']);
                $produit_ok = $b['produits'] > 0;

                $completed = $logo_ok + $slider_ok + $featured_ok + $produit_ok;
                $progress = round(($completed / 4) * 100, 0); // ✅ calcul du pourcentage
                $status_class = $progress == 100 ? 'bg-complet' : 'bg-incomplet';
                $status_text = $progress == 100 ? 'Complet' : 'Incomplet';
            ?>
            <tr>
                <td><?= htmlspecialchars($b['nom_boutique']) ?></td>
                <td><?= $logo_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?></td>
                <td><?= $slider_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?></td>
                <td><?= $featured_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?></td>
                <td><?= $produit_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?></td>
                <td>
                    <div class="progress">
                        <div class="progress-bar bg-<?= $progress == 100 ? 'success' : 'warning' ?>" 
                             data-progress="<?= $progress ?>" style="width:<?= $progress ?>%">
                             <?= $progress ?>%
                        </div>
                    </div>
                </td>
                <td><span class="badge-status <?= $status_class ?>"><?= $status_text ?></span></td>
                <td><a href="boutique.php?id=<?= $b['id'] ?>" class="btn btn-primary btn-custom">Voir</a></td>
                <td>
                    <?php if ($progress == 100): ?>
                        <a href="paiement.php?boutique=<?= urlencode($b['nom_boutique']) ?>" class="btn btn-success btn-custom">Payer</a>
                    <?php else: ?>
                        <span class="text-muted small">Incomplet</span>
                    <?php endif; ?>
                </td>
                <td><button class="btn btn-danger btn-custom delete-boutique" data-id="<?= $b['id'] ?>">Supprimer</button></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- CARTES MOBILE -->
<div class="cards-wrapper mt-3">
    <?php foreach ($boutiques as $b):
        $logo_ok = !empty($b['logo']);
        $slider_ok = $b['sliders'] > 0;
        $featured_ok = !empty($b['featured_product_title']);
        $produit_ok = $b['produits'] > 0;
        $completed = $logo_ok + $slider_ok + $featured_ok + $produit_ok;
        $progress = round(($completed / 4) * 100, 0);
        $status_class = $progress == 100 ? 'bg-complet' : 'bg-incomplet';
        $status_text = $progress == 100 ? 'Complet' : 'Incomplet';
    ?>
    <div class="card-boutique">
        <h5><?= htmlspecialchars($b['nom_boutique']) ?></h5>
        <div class="badges mb-2">
            Logo: <?= $logo_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?>,
            Slider: <?= $slider_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?>,
            Vedette: <?= $featured_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?>,
            Produits: <?= $produit_ok ? "<span class='badge bg-success'>✔</span>" : "<span class='badge bg-danger'>✘</span>" ?>
        </div>
        <div class="progress mb-2">
            <div class="progress-bar bg-<?= $progress == 100 ? 'success' : 'warning' ?>" 
                 data-progress="<?= $progress ?>" style="width:<?= $progress ?>%">
                 <?= $progress ?>%
            </div>
        </div>
        <span class="badge-status <?= $status_class ?> mb-2"><?= $status_text ?></span>
        <div class="actions">
            <a href="boutique.php?id=<?= $b['id'] ?>" class="btn btn-primary btn-custom">Voir</a>
            <?php if ($progress == 100): ?>
                <a href="paiement.php?boutique=<?= urlencode($b['nom_boutique']) ?>" class="btn btn-success btn-custom">Payer</a>
            <?php else: ?>
                <span class="text-muted small">Incomplet</span>
            <?php endif; ?>
            <button class="btn btn-danger btn-custom delete-boutique" data-id="<?= $b['id'] ?>">Supprimer</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<script>
// Suppression AJAX identique à avant
document.querySelectorAll('.delete-boutique').forEach(btn => {
    btn.addEventListener('click', async (e) => {
        if (!confirm('Supprimer cette boutique ?')) return;
        const id = e.target.dataset.id;
        try {
            const res = await fetch('supprimer_boutique.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + encodeURIComponent(id)
            });
            const text = await res.text();
            if (text.trim() === 'success') {
                e.target.closest('tr')?.remove();
                e.target.closest('.card-boutique')?.remove();
            } else {
                alert('Erreur lors de la suppression.');
            }
        } catch {
            alert('Erreur réseau.');
        }
    });
});
</script>
