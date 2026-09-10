<?php
// fetch_comments.php
if (isset($_GET['product_id'])) {
    $product_id = $_GET['product_id'];

    // Récupérer les commentaires supplémentaires (en ignorant les 3 premiers)
    $statement = $pdo->prepare("SELECT * FROM tbl_rating t1 JOIN tbl_customer t2 ON t1.cust_id = t2.cust_id WHERE t1.p_id=? LIMIT 3, 1000");
    $statement->execute(array($product_id));
    $result = $statement->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les commentaires en HTML
    foreach ($result as $row) {
        ?>
        <div class="review-cards">
            <div class="review-header">
                <div class="d-flex align-items-center">
                    <img src="assets/images/products/2.jpg" alt="Profil">
                    <div>
                        <strong style="color:#000;"><?php echo $row['cust_name']; ?></strong><br>
                        <small style="color:#000;" class="text-muted">Posté il y a 2 jours</small>
                    </div>
                </div>
                <div class="review-actions">
                    <span class="edit-btn"><i class="fa fa-edit"></i></span>
                    <span class="delete-btn"><i class="fa fa-trash"></i></span>
                </div>
            </div>
            <div class="stars">⭐️⭐️⭐️⭐️⭐️</div>
            <div class="review-body">
                <p><?php echo $row['comment']; ?></p>
                <img src="assets/images/products/2.jpg" alt="Image du produit">
            </div>
            <div class="review-feedback">
                <span><i class="fa fa-thumbs-up"></i> 12</span>
                <span><i class="fa fa-thumbs-down"></i> 2</span>
            </div>
        </div>
        <?php
    }
}
?>
