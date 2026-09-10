<?php
// Inclure la connexion à la base de données
include('config.php');

// Vérifier si l'ID du produit est passé dans l'URL
if (isset($_GET['product_id'])) {
    $product_id = $_GET['product_id'];

    // Récupérer tous les commentaires associés à ce produit
    $statement = $pdo->prepare("SELECT * FROM tbl_rating t1 JOIN tbl_customer t2 ON t1.cust_id = t2.cust_id WHERE t1.p_id=?");
    $statement->execute(array($product_id));
    $comments = $statement->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Si aucun produit n'est spécifié, rediriger vers la page d'accueil ou afficher un message d'erreur
    echo "Produit non trouvé.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tous les Commentaires</title>
    <link rel="stylesheet" href="styles.css"> <!-- Inclure votre fichier CSS -->
</head>
<body>

<div class="comments-section">
    <h2>Tous les Commentaires</h2>

    <?php if (count($comments) > 0): ?>
        <?php foreach ($comments as $comment): ?>
            <div class="review-card">
                <div class="review-header">
                    <div class="d-flex align-items-center">
                        <img src="assets/images/products/2.jpg" alt="Profil">
                        <div>
                            <strong><?php echo $comment['cust_name']; ?></strong><br>
                            <small class="text-muted">Posté il y a <?php echo $comment['date_post']; ?></small>
                        </div>
                    </div>
                </div>
                <div class="stars">⭐️⭐️⭐️⭐️⭐️</div>
                <div class="review-body">
                    <p><?php echo $comment['comment']; ?></p>
                </div>
                <div class="review-feedback">
                    <span><i class="fa fa-thumbs-up"></i> 12</span>
                    <span><i class="fa fa-thumbs-down"></i> 2</span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Aucun commentaire disponible pour ce produit.</p>
    <?php endif; ?>
</div>

</body>
</html>
