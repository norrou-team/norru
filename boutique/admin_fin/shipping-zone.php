<?php
// shipping-zone.php
require_once('header.php');


$id_boutique = isset($_GET['id']) ? (int)$_GET['id'] : null;
$country_id  = isset($_GET['country']) ? (int)$_GET['country'] : null;

if (!$id_boutique) {
    echo "<div class='alert alert-danger'>Boutique non spécifiée.</div>";
    require_once('footer.php');
    exit;
}

$errors = []; $success = null;

/* ---------- Vérifier que le pays appartient à la boutique ---------- */
if ($country_id) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_boutique_country WHERE id = ? AND boutique_id = ? LIMIT 1");
    $stmt->execute([$country_id, $id_boutique]);
    $country = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$country) {
        echo "<div class='alert alert-danger'>Pays introuvable pour cette boutique.</div>";
        require_once('footer.php');
        exit;
    }
}

/* ---------- Ajout d'une ville ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_city'])) {
    $city_name = trim($_POST['city_name'] ?? '');
    $c_country = isset($_POST['country_for_city']) ? (int)$_POST['country_for_city'] : null;
    if ($city_name === '' || !$c_country) {
        $errors[] = "Nom de la ville et pays requis.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO tbl_boutique_city (boutique_id, country_id, city_name, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$id_boutique, $c_country, $city_name]);
            $success = "Ville ajoutée.";
            // redirect pour éviter re-post
            header("Location: shipping-zone.php?id={$id_boutique}&country={$c_country}");
            exit;
        } catch (Throwable $e) {
            $errors[] = "Erreur DB: " . $e->getMessage();
        }
    }
}

/* ---------- Ajout d'une commune ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_commune'])) {
    $commune_name = trim($_POST['commune_name'] ?? '');
    $c_city = isset($_POST['city_for_commune']) ? (int)$_POST['city_for_commune'] : null;
    if ($commune_name === '' || !$c_city) {
        $errors[] = "Nom de la commune et ville requis.";
    } else {
        try {
            // vérifier que la city appartient à la boutique
            $chk = $pdo->prepare("SELECT id FROM tbl_boutique_city WHERE id = ? AND boutique_id = ? LIMIT 1");
            $chk->execute([$c_city, $id_boutique]);
            if (!$chk->fetch()) throw new Exception("Ville invalide.");
            $stmt = $pdo->prepare("INSERT INTO tbl_boutique_commune (boutique_id, city_id, commune_name, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$id_boutique, $c_city, $commune_name]);
            $success = "Commune ajoutée.";
            header("Location: shipping-zone.php?id={$id_boutique}&country={$country_id}");
            exit;
        } catch (Throwable $e) {
            $errors[] = "Erreur DB: " . $e->getMessage();
        }
    }
}

/* ---------- Delete city or commune ---------- */
if (isset($_GET['delete_city']) && is_numeric($_GET['delete_city'])) {
    $del = (int)$_GET['delete_city'];
    $pdo->beginTransaction();
    try {
        // supprimer règles utilisant cette ville
        $pdo->prepare("DELETE FROM tbl_shipping_rules WHERE city_id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        // supprimer communes de la ville
        $pdo->prepare("DELETE FROM tbl_boutique_commune WHERE city_id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        // supprimer la ville
        $pdo->prepare("DELETE FROM tbl_boutique_city WHERE id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        $pdo->commit();
        header("Location: shipping-zone.php?id={$id_boutique}&country={$country_id}");
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errors[] = "Impossible de supprimer la ville: " . $e->getMessage();
    }
}

if (isset($_GET['delete_commune']) && is_numeric($_GET['delete_commune'])) {
    $del = (int)$_GET['delete_commune'];
    try {
        $pdo->prepare("DELETE FROM tbl_shipping_rules WHERE commune_id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        $pdo->prepare("DELETE FROM tbl_boutique_commune WHERE id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        header("Location: shipping-zone.php?id={$id_boutique}&country={$country_id}");
        exit;
    } catch (Throwable $e) {
        $errors[] = "Impossible de supprimer la commune: " . $e->getMessage();
    }
}

/* ---------- Récupération données ---------- */
$stmt = $pdo->prepare("SELECT * FROM tbl_boutique_country WHERE boutique_id = ? ORDER BY country_name");
$stmt->execute([$id_boutique]);
$countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cities = [];
$communes = [];
if ($country_id) {
    $stmt = $pdo->prepare("SELECT * FROM tbl_boutique_city WHERE boutique_id = ? AND country_id = ? ORDER BY city_name");
    $stmt->execute([$id_boutique, $country_id]);
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // fetch communes for those cities
    if ($cities) {
        $ids = array_column($cities, 'id');
        // build placeholders
        $place = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$id_boutique], $ids);
        $sql = "SELECT * FROM tbl_boutique_commune WHERE boutique_id = ? AND city_id IN ($place) ORDER BY commune_name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $communes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<section class="content-header">
    <h1>Villes & Communes</h1>
    <p class="text-muted">Boutique #<?= htmlspecialchars($id_boutique) ?> — Pays sélectionné:
        <?= $country_id ? htmlspecialchars($country['country_name']) : '<em>Aucun</em>' ?></p>
</section>

<section class="content">

<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if (!empty($errors)): foreach($errors as $er): ?><div class="alert alert-danger"><?= htmlspecialchars($er) ?></div><?php endforeach; endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="box box-info">
            <div class="box-body">
                <h4>Choisir un pays</h4>
                <form method="get" class="form-inline">
                    <input type="hidden" name="id" value="<?= $id_boutique ?>">
                    <select name="country" class="form-control">
                        <option value="">-- Sélectionner pays --</option>
                        <?php foreach ($countries as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($country_id && $country_id == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['country_name']) ?> (<?= htmlspecialchars($c['country_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary">Voir</button>
                </form>

                <hr>

                <h4>Ajouter une ville</h4>
                <form method="post" class="form-inline">
                    <input type="hidden" name="country_for_city" value="<?= $country_id ?: '' ?>">
                    <div class="form-group">
                        <input type="text" name="city_name" class="form-control" placeholder="Nom de la ville">
                    </div>
                    <button name="add_city" class="btn btn-success">Ajouter ville</button>
                </form>

                <hr>

                <?php if ($country_id): ?>
                    <h4>Ajouter une commune (pour une ville)</h4>
                    <form method="post" class="form-inline">
                        <div class="form-group">
                            <select name="city_for_commune" class="form-control" required>
                                <option value="">-- Sélectionner ville --</option>
                                <?php foreach ($cities as $ct): ?>
                                    <option value="<?= $ct['id'] ?>"><?= htmlspecialchars($ct['city_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="text" name="commune_name" class="form-control" placeholder="Nom commune">
                        </div>
                        <button name="add_commune" class="btn btn-success">Ajouter commune</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">Sélectionne un pays pour ajouter des villes/communes.</div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="col-md-6">

        <div class="box box-default">
            <div class="box-body">
                <h4>Villes du pays</h4>
                <?php if (empty($cities)): ?>
                    <div class="text-muted">Aucune ville définie.</div>
                <?php else: ?>
                    <table class="table table-striped">
                        <tr><th>#</th><th>Ville</th><th>Actions</th></tr>
                        <?php foreach ($cities as $i=>$ct): ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td><?= htmlspecialchars($ct['city_name']) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-primary" href="shipping.php?id=<?= $id_boutique ?>&country=<?= $country_id ?>&city=<?= $ct['id'] ?>">Voir règles</a>
                                    <a class="btn btn-sm btn-danger" href="?id=<?= $id_boutique ?>&country=<?= $country_id ?>&delete_city=<?= $ct['id'] ?>" onclick="return confirm('Supprimer cette ville et ses communes/règles ?')">Supprimer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>

                <hr>
                <h4>Communes</h4>
                <?php if (empty($communes)): ?>
                    <div class="text-muted">Aucune commune définie.</div>
                <?php else: ?>
                    <table class="table table-striped">
                        <tr><th>#</th><th>Commune</th><th>Ville</th><th>Actions</th></tr>
                        <?php foreach ($communes as $j=>$cm): 
                            // find city name
                            $cityName = '';
                            foreach($cities as $c) if ($c['id'] == $cm['city_id']) { $cityName = $c['city_name']; break; }
                        ?>
                            <tr>
                                <td><?= $j+1 ?></td>
                                <td><?= htmlspecialchars($cm['commune_name']) ?></td>
                                <td><?= htmlspecialchars($cityName) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-danger" href="?id=<?= $id_boutique ?>&country=<?= $country_id ?>&delete_commune=<?= $cm['id'] ?>" onclick="return confirm('Supprimer cette commune et ses règles ?')">Supprimer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<a href="shipping.php?id=<?= $id_boutique ?>" class="btn btn-default">🔙 Retour aux règles</a>

</section>

<?php require_once('footer.php'); ?>
