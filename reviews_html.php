<?php
// Variables attendues : $reviews, $avg_ratings, $fields, $total_reviews, $average_global
?>

<div class="review-area">
    <h3 class="title fw-bold mb-5">Avis sur cette boutique</h3>

    <!-- Avis global -->
    <div class="review-ratings mb-5 d-flex justify-content-between align-items-center">
        <div class="review-ratings-left">
            <?php foreach ($fields as $f): ?>
                <div class="ratings-container mb-2">
                    <div class="ratings-full">
                        <span class="ratings" style="width: <?= ($avg_ratings[$f] ?? 0) * 20 ?>%;"></span>
                    </div>
                    <label><?= ($avg_ratings[$f] ?? 0) ?>/5 <?= ucfirst($f) ?></label>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="review-ratings-right text-center">
            <div class="average-rating fs-3 fw-bold text-warning"><?= $average_global ?><sub>/5</sub></div>
            <div class="text-muted"><?= $total_reviews ?> avis</div>
            <div class="ratings-container mt-2">
                <div class="ratings-full">
                    <span class="ratings" style="width: <?= $average_global * 20 ?>%;"></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des avis utilisateurs -->
    <?php foreach ($reviews as $review): 
        $photo = !empty($review['photo_profil']) 
            ? "assets/uploads/customers/{$review['photo_profil']}" 
            : "assets/images/vendor/wcfm/avatar.png";
        $average_user = round(
            ($review['feature_rating'] + $review['variety_rating'] + $review['flexibility_rating'] + 
             $review['delivery_rating'] + $review['support_rating']) / 5, 1
        );
    ?>
    <div class="user-wrap mb-5 p-3 border rounded">
        <div class="d-flex align-items-center mb-3">
            <figure class="me-3 mb-0">
                <img src="<?= htmlspecialchars($photo) ?>" alt="Avatar" width="60" height="60" class="rounded-circle" />
            </figure>
            <div>
                <h5 class="mb-1"><?= htmlspecialchars($review['cust_name']) ?></h5>
                <small class="text-muted"><?= date('d M Y H:i', strtotime($review['created_at'])) ?></small>
            </div>
            <div class="ms-auto text-center">
                <div class="rated">
                    <label>Note moyenne</label>
                    <div class="fs-5 fw-bold text-warning"><?= $average_user ?></div>
                </div>
            </div>
        </div>

        <p><?= nl2br(htmlspecialchars($review['review_text'])) ?></p>

        <div class="review-ratings d-flex flex-wrap mt-3 gap-3">
            <?php foreach ($fields as $f): 
                $note = round($review[$f . '_rating'] ?? 0, 1);
            ?>
            <div class="ratings-container">
                <div class="ratings-full">
                    <span class="ratings" style="width: <?= $note * 20 ?>%;"></span>
                </div>
                <label><?= $note ?>/5 <?= ucfirst($f) ?></label>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($reviews)): ?>
        <p class="text-muted">Aucun avis pour le moment.</p>
    <?php endif; ?>
</div>
