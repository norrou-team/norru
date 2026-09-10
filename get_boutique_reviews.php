<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');


$boutique_id = $_GET['boutique_id'] ?? 0;

// Moyennes
$stmt_avg = $pdo->prepare("SELECT 
    AVG(feature_rating) AS avg_feature,
    AVG(variety_rating) AS avg_variety,
    AVG(flexibility_rating) AS avg_flexibility,
    AVG(delivery_rating) AS avg_delivery,
    AVG(support_rating) AS avg_support,
    AVG(average_rating) AS avg_total
    FROM tbl_boutique_reviews WHERE boutique_id = ?");
$stmt_avg->execute([$boutique_id]);
$avg = $stmt_avg->fetch(PDO::FETCH_ASSOC);

// Avis individuels
$stmt = $pdo->prepare("SELECT r.*, c.cust_name, c.photo_profil 
                       FROM tbl_boutique_reviews r
                       JOIN tbl_customer c ON r.cust_id = c.cust_id
                       WHERE r.boutique_id = ?
                       ORDER BY r.created_at DESC");
$stmt->execute([$boutique_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if ($reviews): ?>
<div class="review-ratings mb-4">
    <div class="review-ratings-left">
        <?php 
        $labels = ['Feature', 'Variety', 'Flexibility', 'Delivery', 'Support'];
        $fields = ['avg_feature', 'avg_variety', 'avg_flexibility', 'avg_delivery', 'avg_support'];
        foreach ($fields as $i => $f):
            $width = ($avg[$f] ?? 0) * 20;
            $note = number_format($avg[$f], 1);
        ?>
            <div class="ratings-container">
                <div class="ratings-full">
                    <span class="ratings" style="width: <?= $width ?>%;"></span>
                </div>
                <label><?= $note ?> <?= $labels[$i] ?></label>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="review-ratings-right text-center">
        <div class="average-rating"><?= number_format($avg['avg_total'], 1) ?><sub>/5</sub></div>
        <div class="ratings-container">
            <div class="ratings-full mr-0">
                <span class="ratings" style="width: <?= ($avg['avg_total'] ?? 0) * 20 ?>%;"></span>
            </div>
        </div>
    </div>
</div>

<?php foreach ($reviews as $r): ?>
<div class="user-wrap mb-4 p-3 border rounded shadow-sm">
    <div class="d-flex align-items-center mb-3">
        <img src="<?= !empty($r['photo_profil']) ? '../uploads/customers/'.$r['photo_profil'] : '../assets/images/vendor/wcfm/avatar.png' ?>" 
             alt="Avatar" width="60" height="60" class="rounded-circle me-3">
        <div>
            <h6 class="fw-bold mb-0"><?= htmlspecialchars($r['cust_name']) ?></h6>
            <small class="text-muted"><?= date('d M Y à H:i', strtotime($r['created_at'])) ?></small>
        </div>
    </div>
    <p class="mb-2"><?= nl2br(htmlspecialchars($r['review_text'])) ?></p>
    <div class="d-flex flex-wrap gap-2">
        <?php 
        foreach ([
            'feature_rating' => 'Feature', 
            'variety_rating' => 'Variety', 
            'flexibility_rating' => 'Flexibility', 
            'delivery_rating' => 'Delivery', 
            'support_rating' => 'Support'
        ] as $f => $label):
            $width = $r[$f] * 20;
        ?>
            <div class="ratings-container me-3">
                <div class="ratings-full">
                    <span class="ratings" style="width: <?= $width ?>%;"></span>
                </div>
                <label><?= $r[$f] ?> <?= $label ?></label>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<?php else: ?>
<p class="text-muted">Aucun avis pour cette boutique pour le moment.</p>
<?php endif; ?>
