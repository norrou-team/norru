<?php
// shipping-country.php
require_once('header.php');


$id_boutique = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$id_boutique) {
    echo "<div class='alert alert-danger'>Boutique non spécifiée.</div>";
    require_once('footer.php');
    exit;
}

// POST Add country
$errors = []; $success = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_country'])) {
    $code = strtoupper(trim($_POST['country_code'] ?? ''));
    $name = trim($_POST['country_name'] ?? '');
    if ($name === '') $errors[] = "Nom du pays requis.";
    if ($code === '') $errors[] = "Code du pays requis.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO tbl_boutique_country (boutique_id, country_code, country_name) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$id_boutique, $code, $name]);
            $success = "Pays ajouté.";
        } catch (Throwable $e) {
            $errors[] = "Erreur DB: " . $e->getMessage();
        }
    }
}

// Delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del = (int)$_GET['delete'];
    // delete zones + rules referencing country_id optionally
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM tbl_shipping_rules WHERE country_id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        $pdo->prepare("DELETE FROM tbl_boutique_zone WHERE country_id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        $pdo->prepare("DELETE FROM tbl_boutique_country WHERE id = ? AND boutique_id = ?")->execute([$del, $id_boutique]);
        $pdo->commit();
        header("Location: shipping-country.php?id=".$id_boutique);
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errors[] = "Impossible de supprimer: ".$e->getMessage();
    }
}

// Fetch countries
$stmt = $pdo->prepare("SELECT * FROM tbl_boutique_country WHERE boutique_id = ? ORDER BY country_name");
$stmt->execute([$id_boutique]);
$countries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="content-header"><h1>Pays livrables</h1></section>
<section class="content">
<?php if ($success): ?><div class="alert alert-success"><?=htmlspecialchars($success)?></div><?php endif; ?>
<?php if ($errors): ?>
  <?php foreach($errors as $err): ?>
    <div class="alert alert-danger"><?=htmlspecialchars($err)?></div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="box box-info">
  <div class="box-body">
    <form method="post" class="form-inline">
      <div class="form-group">
        <input name="country_code" class="form-control" placeholder="Code (ex FR)">
      </div>
      <div class="form-group">
        <input name="country_name" class="form-control" placeholder="Nom du pays (ex France)">
      </div>
      <button name="add_country" class="btn btn-success">Ajouter</button>
    </form>
    <hr>
    <table class="table table-striped">
      <tr><th>#</th><th>Code</th><th>Pays</th><th>Actions</th></tr>
      <?php foreach($countries as $i=>$c): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?=htmlspecialchars($c['country_code'])?></td>
        <td><?=htmlspecialchars($c['country_name'])?></td>
        <td>
          <a class="btn btn-sm btn-primary" href="shipping-zone.php?id=<?= $id_boutique ?>&country=<?= $c['id'] ?>">Zones</a>
          <a class="btn btn-sm btn-danger" href="?id=<?= $id_boutique ?>&delete=<?= $c['id'] ?>" onclick="return confirm('Supprimer pays et toutes ses zones & règles ?')">Supprimer</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>

<a href="shipping.php?id=<?= $id_boutique ?>" class="btn btn-default">Retour aux règles</a>
</section>

<?php require_once('footer.php'); ?>
