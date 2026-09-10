<?php
session_start();
include("style/admin/inc/config.php");


$product_id = intval($_GET['product_id'] ?? 0);
$filter = $_GET['filter'] ?? 'all';
$cust_id = $_SESSION['customer']['cust_id'] ?? 0;

// ---- Préparation de la requête principale
$query = "SELECT r.*, c.cust_name, c.photo_profil AS avatar, r.images 
          FROM tbl_rating r 
          LEFT JOIN tbl_customer c ON r.cust_id = c.cust_id
          WHERE r.p_id = :pid";

switch ($filter) {
    case 'positive':
        $query .= " AND r.rating >= 4 ORDER BY r.rating DESC";
        break;
    case 'negative':
        $query .= " AND r.rating <= 2 ORDER BY r.rating ASC";
        break;
    case 'highest':
        $query .= " ORDER BY r.rating DESC";
        break;
    case 'lowest':
        $query .= " ORDER BY r.rating ASC";
        break;
    default:
        $query .= " ORDER BY r.date_post DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute(['pid' => $product_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$reviews) {
    echo '<li class="text-center py-3 text-muted">Aucun avis trouvé pour ce filtre.</li>';
    exit;
}

foreach ($reviews as $r) {
    // --- Compter les votes
    $likeStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_rating_votes WHERE rt_id = ? AND vote_type = 'like'");
    $likeStmt->execute([$r['rt_id']]);
    $likes = $likeStmt->fetchColumn();

    $dislikeStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_rating_votes WHERE rt_id = ? AND vote_type = 'dislike'");
    $dislikeStmt->execute([$r['rt_id']]);
    $dislikes = $dislikeStmt->fetchColumn();

    // --- Vérifier si l’utilisateur connecté a déjà voté
    $userVote = null;
    if ($cust_id) {
        $voteCheck = $pdo->prepare("SELECT vote_type FROM tbl_rating_votes WHERE rt_id = ? AND cust_id = ?");
        $voteCheck->execute([$r['rt_id'], $cust_id]);
        $userVote = $voteCheck->fetchColumn();
    }

    $ratingPercent = ($r['rating'] / 5) * 100;
    $avatar = !empty($r['avatar']) ? 'assets/uploads/profil/' . $r['avatar'] : 'assets/images/agents/default-avatar.png';
    $date = date('d M Y', strtotime($r['date_post']));

    echo '<li class="comment" data-rt-id="' . $r['rt_id'] . '">
        <div class="comment-body">
            <figure class="comment-avatar">
                <img src="' . htmlspecialchars($avatar) . '" width="90" height="90" alt="Avatar utilisateur">
            </figure>
            <div class="comment-content">
                <h4 class="comment-author">
                    <a href="#">' . htmlspecialchars($r['cust_name']) . '</a>
                    <span class="comment-date">' . htmlspecialchars($date) . '</span>
                </h4>
                <div class="ratings-container comment-rating">
                    <div class="ratings-full">
                        <span class="ratings" style="width:' . $ratingPercent . '%;"></span>
                    </div>
                </div>
                <p>' . nl2br(htmlspecialchars($r['comment'])) . '</p>
                <div class="comment-action">';

    // --- Bouton Like
    $likeClass = ($userVote === 'like') ? 'text-primary' : 'text-dark';
    $dislikeClass = ($userVote === 'dislike') ? 'text-primary' : 'text-dark';

    echo '<a href="#" class="btn btn-secondary btn-link btn-underline sm btn-icon-left font-weight-normal vote-btn ' . $likeClass . '" data-vote="like">
            <i class="far fa-thumbs-up"></i> <span class="d-none d-sm-inline">Utile </span>(<span class="like-count" style="display:inline!important;">' . intval($likes) . '</span>)
          </a>
          <a href="#" class="btn btn-dark btn-link btn-underline sm btn-icon-left font-weight-normal vote-btn ' . $dislikeClass . '" data-vote="dislike">
            <i class="far fa-thumbs-down"></i> <span class="d-none d-sm-inline">Inutile </span>(<span class="dislike-count" style="display:inline!important;">' . intval($dislikes) . '</span>)
          </a>
        </div>';

    // --- Afficher les images associées au commentaire
    if (!empty($r['images'])) {
        $images = json_decode($r['images'], true);
        if (is_array($images) && count($images) > 0) {
            echo '<div class="review-images mt-3 d-flex gap-2">';
            foreach ($images as $img) {
                $imgPath = htmlspecialchars($img);
                echo '<div class="review-image">
                        <a href="' . $imgPath . '" data-lightbox="review-' . $r['rt_id'] . '">
                            <img src="' . $imgPath . '" width="80" height="80" alt="Image de l\'avis" style="object-fit: cover; border-radius: 4px; cursor: pointer;">
                        </a>
                      </div>';
            }
            echo '</div>';
        }
    }

    echo '</div>
    </div>
  </li>'; 
}
