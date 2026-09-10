<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

$response = [
    'success' => false,
    'message' => '',
    'html' => '',
    'avg_rating' => 0,
    'total_reviews' => 0
];

if (!isset($_SESSION['customer']['cust_id'])) {
    $response['message'] = "Vous devez être connecté pour laisser un avis.";
    echo json_encode($response);
    exit;
}

$cust_id = $_SESSION['customer']['cust_id'];
$action = $_POST['action'] ?? '';
$boutique_id = (int)($_POST['boutique_id'] ?? 0);
$criteria = ['feature_rating', 'variety_rating', 'flexibility_rating', 'delivery_rating', 'support_rating'];

// ➕ AJOUT / ✏️ MODIFICATION
if (in_array($action, ['add', 'edit'])) {
    $ratings = [];
    foreach ($criteria as $c) $ratings[$c] = isset($_POST[$c]) ? (int)$_POST[$c] : 0;
    $review_text = trim($_POST['review_text'] ?? '');
    $average = round(array_sum($ratings) / count($ratings), 1);
    $now = date('Y-m-d H:i:s');

    if ($action === 'add') {
        $stmt = $pdo->prepare("
            INSERT INTO tbl_boutique_reviews
            (boutique_id, cust_id, feature_rating, variety_rating, flexibility_rating, delivery_rating, support_rating, review_text, average_rating, created_at)
            VALUES (:boutique_id, :cust_id, :feature, :variety, :flexibility, :delivery, :support, :review_text, :average, :created_at)
        ");
        $stmt->execute([
            ':boutique_id' => $boutique_id,
            ':cust_id' => $cust_id,
            ':feature' => $ratings['feature_rating'],
            ':variety' => $ratings['variety_rating'],
            ':flexibility' => $ratings['flexibility_rating'],
            ':delivery' => $ratings['delivery_rating'],
            ':support' => $ratings['support_rating'],
            ':review_text' => $review_text,
            ':average' => $average,
            ':created_at' => $now
        ]);
        $response['message'] = "Votre avis a été publié avec succès.";
    } else { // edit
        $review_id = (int)($_POST['review_id'] ?? 0);
        $stmt = $pdo->prepare("
            UPDATE tbl_boutique_reviews
            SET feature_rating=:feature, variety_rating=:variety, flexibility_rating=:flexibility, delivery_rating=:delivery, support_rating=:support, review_text=:review_text, average_rating=:average
            WHERE review_id=:review_id AND cust_id=:cust_id
        ");
        $stmt->execute([
            ':feature'=>$ratings['feature_rating'], ':variety'=>$ratings['variety_rating'],
            ':flexibility'=>$ratings['flexibility_rating'], ':delivery'=>$ratings['delivery_rating'],
            ':support'=>$ratings['support_rating'], ':review_text'=>$review_text,
            ':average'=>$average, ':review_id'=>$review_id, ':cust_id'=>$cust_id
        ]);
        $response['message'] = "Votre avis a été mis à jour avec succès.";
    }
}

// ❌ SUPPRESSION
elseif ($action==='delete') {
    $review_id=(int)($_POST['review_id']??0);
    $stmt=$pdo->prepare("DELETE FROM tbl_boutique_reviews WHERE review_id=? AND cust_id=?");
    $stmt->execute([$review_id,$cust_id]);
    $response['message']="Votre avis a été supprimé avec succès.";
}

// 🔄 Récupérer avis et calculer moyennes
$stmt = $pdo->prepare("
    SELECT r.*, c.cust_name, c.photo_profil 
    FROM tbl_boutique_reviews r
    JOIN tbl_customer c ON r.cust_id = c.cust_id
    WHERE r.boutique_id=?
    ORDER BY r.created_at DESC
");
$stmt->execute([$boutique_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_reviews = count($reviews);
$avg_ratings = array_fill_keys($criteria,0);

if($total_reviews>0){
    foreach($reviews as $rev){
        foreach($criteria as $c) $avg_ratings[$c]+=(float)($rev[$c]??0);
    }
    foreach($avg_ratings as $c=>$val) $avg_ratings[$c]=round($val/$total_reviews,1);
    $average_global = round(array_sum($avg_ratings)/count($avg_ratings),1);
}else $average_global=0;

// Génération HTML style template que tu as donné <h3 class="title font-weight-bold mb-5">Reviews--------</h3>
ob_start();
?>
<div class="review-areas">
   

    <?php if($total_reviews>0): ?>
        <!-- Reviewer avatars -->
        <div class="reviewers d-flex align-items-center flex-wrap mb-7">
            <div class="reviewers-picture d-flex mr-2">
                <?php foreach(array_slice($reviews,0,3) as $rev):
                    $photo = !empty($rev['photo_profil']) ? "assets/uploads/customers/".$rev['photo_profil'] : "assets/images/vendor/wcfm/avatar.png"; ?>
                    <figure><img src="<?= htmlspecialchars($photo) ?>" alt="Avatar" width="113" height="112"/></figure>
                <?php endforeach; ?>
            </div>
            <div class="reviewer-name">
                <a href="#" class="font-weight-bold mr-1"><?= htmlspecialchars($reviews[0]['cust_name']) ?></a>has reviewed this store
            </div>
        </div>

        <!-- Ratings left & average -->
        <div class="review-ratings d-flex justify-content-between">
            <div class="review-ratings-left mr-auto">
                <?php foreach($criteria as $c):
                    $val=$avg_ratings[$c]??0;
                    $label = ucfirst(str_replace('_rating','',$c)); ?>
                    <div class="ratings-container">
                        <div class="ratings-full"><span class="ratings" style="width: <?= $val*20 ?>%;"></span></div>
                        <label><?= $val ?>/5 <?= $label ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="review-ratings-right">
                <div class="average-rating"><?= $average_global ?><sub>/5</sub></div>
                <div class="ratings-container">
                    <div class="ratings-full mr-0"><span class="ratings" style="width: <?= $average_global*20 ?>%;"></span></div>
                </div>
            </div>
        </div>

        <!-- Liste avis utilisateurs -->
        <?php foreach($reviews as $rev):
            $photo = !empty($rev['photo_profil']) ? "assets/uploads/customers/".$rev['photo_profil'] : "assets/images/vendor/wcfm/avatar.png";
            $avg_user = round(array_sum(array_map(fn($k)=>$rev[$k]??0,$criteria))/count($criteria),1);
        ?>
        <div class="user-wrap">
            <div class="user-photo">
                <figure><img src="<?= $photo ?>" alt="Avatar" width="113" height="112"/></figure>
                <div class="rated text-center"><label>Rated</label><span class="score"><?= $avg_user ?></span></div>
            </div>
            <div class="user-info">
                <h4 class="user-name"><?= htmlspecialchars($rev['cust_name']) ?></h4>
                <div class="user-date mb-7">
                    <span><?= $total_reviews ?> Reviews</span>
                    <span><?= date('F j, Y H:i', strtotime($rev['created_at'])) ?></span>
                </div>
                <p><?= nl2br(htmlspecialchars($rev['review_text'])) ?></p>
            </div>
            <div class="review-ratings">
                <?php foreach($criteria as $c):
                    $val = round($rev[$c]??0,1);
                    $label = ucfirst(str_replace('_rating','',$c)); ?>
                    <div class="ratings-container">
                        <div class="ratings-full"><span class="ratings" style="width: <?= $val*20 ?>%;"></span></div>
                        <label><?= $val ?>/5 <?= $label ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

    <?php else: ?>
        <p class="text-muted">Aucun avis pour cette boutique pour le moment.</p>
    <?php endif; ?>
</div>
<?php
$html = ob_get_clean();

$response['success'] = true;
$response['html'] = $html;
$response['avg_rating'] = $average_global;
$response['total_reviews'] = $total_reviews;

echo json_encode($response);
exit;
