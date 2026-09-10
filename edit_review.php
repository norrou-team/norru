<?php
session_start();
include("style/admin/inc/config.php");

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['customer']['cust_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Vous devez être connecté pour modifier votre avis.']);
    exit;
}

$cust_id = $_SESSION['customer']['cust_id'];

// ⚙️ Si requête POST = mise à jour de l’avis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rt_id = intval($_POST['rt_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rt_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
        echo json_encode(['status' => 'error', 'message' => 'Veuillez remplir tous les champs.']);
        exit;
    }

    // Vérifier que l'avis appartient bien à cet utilisateur
    $stmt = $pdo->prepare("SELECT * FROM tbl_rating WHERE rt_id = ? AND cust_id = ?");
    $stmt->execute([$rt_id, $cust_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$review) {
        echo json_encode(['status' => 'error', 'message' => 'Avis introuvable ou non autorisé.']);
        exit;
    }

    // Mettre à jour
    $update = $pdo->prepare("UPDATE tbl_rating SET rating = ?, comment = ?, date_post = NOW() WHERE rt_id = ?");
    $update->execute([$rating, $comment, $rt_id]);

    echo json_encode(['status' => 'success', 'message' => 'Votre avis a été mis à jour avec succès !']);
    exit;
}

// ⚙️ Si requête GET = afficher le formulaire prérempli
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['rt_id'])) {
    $rt_id = intval($_GET['rt_id']);

    $stmt = $pdo->prepare("SELECT * FROM tbl_rating WHERE rt_id = ? AND cust_id = ?");
    $stmt->execute([$rt_id, $cust_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$review) {
        echo "<p class='text-danger'>Avis introuvable ou non autorisé.</p>";
        exit;
    }

    // Formulaire d'édition
    ?>
    <form id="editReviewForm" method="POST">
        <input type="hidden" name="rt_id" value="<?= htmlspecialchars($review['rt_id']) ?>">

        <div class="form-group">
            <label for="rating">Votre note :</label><br>
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($i == $review['rating']) ? 'checked' : '' ?>>
                <label for="star<?= $i ?>">⭐</label>
            <?php endfor; ?>
        </div>

        <div class="form-group mt-3">
            <label for="comment">Votre commentaire :</label>
            <textarea name="comment" id="comment" class="form-control" rows="4"><?= htmlspecialchars($review['comment']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary mt-3">💾 Mettre à jour</button>
    </form>

    <script>
    // 🔹 AJAX pour la mise à jour
    document.getElementById('editReviewForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('edit_review.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                location.reload(); // Recharger les avis après mise à jour
            } else {
                alert(data.message);
            }
        })
        .catch(error => console.error('Erreur:', error));
    });
    </script>
    <?php
    exit;
}
?>
