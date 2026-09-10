<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

$filter = $_GET['filter'] ?? 'all';
$product_id = (int) ($_GET['product_id'] ?? 0);

switch ($filter) {
    case 'positive':
        $sql = "SELECT * FROM tbl_rating WHERE p_id=? AND rating >= 4 ORDER BY rating DESC";
        break;
    case 'negative':
        $sql = "SELECT * FROM tbl_rating WHERE p_id=? AND rating <= 2 ORDER BY rating ASC";
        break;
    case 'highest':
        $sql = "SELECT * FROM tbl_rating WHERE p_id=? ORDER BY rating DESC";
        break;
    case 'lowest':
        $sql = "SELECT * FROM tbl_rating WHERE p_id=? ORDER BY rating ASC";
        break;
    default:
        $sql = "SELECT * FROM tbl_rating WHERE p_id=? ORDER BY date_post DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute([$product_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$reviews) {
    echo '<div class="alert alert-info mt-3 text-center">Aucun avis disponible pour cette catégorie.</div>';
    exit;
}

foreach ($reviews as $review): ?>
    <div class="card mb-3 border-0 shadow-sm rounded-4 p-3">
        <div class="d-flex align-items-center mb-2">
            <img src="uploads/customers/<?php echo htmlspecialchars($review['cust_id']); ?>.jpg"
                 alt="avatar" class="rounded-circle" width="50" height="50"
                 onerror="this.src='assets/img/default-user.png';">
            <div class="ms-3">
                <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($review['cust_id']); ?></h6>
                <small class="text-muted"><?php echo date('d M Y', strtotime($review['date_post'])); ?></small>
            </div>
        </div>
        <div class="text-warning mb-2">
            <?php for ($i=1; $i<=5; $i++): ?>
                <i class="bi bi-star<?= ($i <= $review['rating']) ? '-fill' : ''; ?>"></i>
            <?php endfor; ?>
        </div>
        <p class="text-secondary mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
    </div>
<?php endforeach; ?>
