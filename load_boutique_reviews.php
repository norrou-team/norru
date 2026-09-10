<?php
session_start();
include("style/admin/inc/config.php");

$boutique_id = $_GET['id'] ?? 0;

// Récupérer les avis
$stmt_reviews = $pdo->prepare("SELECT r.*, c.cust_name, c.photo_profil 
                               FROM tbl_boutique_reviews r
                               JOIN tbl_customer c ON r.cust_id = c.cust_id
                               WHERE r.boutique_id=? ORDER BY r.created_at DESC");
$stmt_reviews->execute([$boutique_id]);
$reviews = $stmt_reviews->fetchAll(PDO::FETCH_ASSOC);

// Calcul moyenne globale
$avg_ratings = ['feature'=>0,'variety'=>0,'flexibility'=>0,'delivery'=>0,'support'=>0];
$count = count($reviews);
if($count){
    foreach($reviews as $r){
        foreach($avg_ratings as $k => $v) $avg_ratings[$k] += $r[$k.'_rating'];
    }
    foreach($avg_ratings as $k => $v) $avg_ratings[$k] = round($v/$count,1);
}

?>

<div class="review-ratings mb-4">
    <div class="review-ratings-left">
        <?php foreach($avg_ratings as $k => $v): ?>
        <div class="ratings-container">
            <div class="ratings-full">
                <span class="ratings" style="width: <?= $v*20 ?>%;"></span>
            </div>
            <label><?= $v ?> <?= ucfirst($k) ?></label>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="review-ratings-right text-center">
        <?php $avg_total = round(array_sum($avg_ratings)/count($avg_ratings),1); ?>
        <div class="average-rating"><?= $avg_total ?><sub>/5</sub></div>
        <div class="ratings-container">
            <div class="ratings-full mr-0">
                <span class="ratings" style="width: <?= $avg_total*20 ?>%;"></span>
            </div>
        </div>
    </div>
</div>

<?php foreach($reviews as $r): ?>
<div class="user-wrap mb-4 p-3 border rounded shadow-sm">
    <div class="d-flex align-items-center mb-3">
        <img src="<?= $r['photo_profil'] ?: 'assets/images/vendor/wcfm/avatar.png' ?>" alt="Avatar" width="60" height="60" class="rounded-circle me-3">
        <div>
            <h6 class="fw-bold mb-0"><?= htmlspecialchars($r['cust_name']) ?></h6>
            <small class="text-muted"><?= date('d M Y à H:i',strtotime($r['created_at'])) ?></small>
        </div>
    </div>
    <p><?= nl2br(htmlspecialchars($r['review_text'])) ?></p>
    <div class="d-flex flex-wrap gap-2">
        <?php foreach(['feature','variety','flexibility','delivery','support'] as $c): ?>
        <div class="ratings-container me-3">
            <div class="ratings-full">
                <span class="ratings" style="width: <?= $r[$c.'_rating']*20 ?>%;"></span>
            </div>
            <label><?= $r[$c.'_rating'] ?> <?= ucfirst($c) ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
