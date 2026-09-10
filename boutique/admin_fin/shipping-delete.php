<?php
require_once('header.php');

// Vérifier si la boutique est fournie
$id_boutique = $_GET['boutique'] ?? null;
$id_rule     = $_GET['id'] ?? null;

if (!$id_boutique || !$id_rule) {
    echo "<div class='alert alert-danger'>Paramètres invalides.</div>";
    require_once('footer.php');
    exit;
}

// Vérifier si la règle appartient bien à cette boutique
$stmt = $pdo->prepare("
    SELECT id 
    FROM tbl_shipping_rules 
    WHERE id = ? AND boutique_id = ?
    LIMIT 1
");
$stmt->execute([$id_rule, $id_boutique]);
$rule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rule) {
    echo "<div class='alert alert-danger'>
            Cette règle de livraison n'existe pas ou ne vous appartient pas.
          </div>";
    require_once('footer.php');
    exit;
}

// Suppression
$stmt = $pdo->prepare("DELETE FROM tbl_shipping_rules WHERE id = ?");
$stmt->execute([$id_rule]);

?>

<script>
    alert("La règle de livraison a été supprimée avec succès.");
    window.location.href = "shipping.php?id=<?= $id_boutique ?>";
</script>

<?php require_once('footer.php'); ?>
