<?php
session_start();
include("style/admin/inc/config.php");
header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_SESSION['customer']['cust_id'])) {
        throw new Exception('Connectez-vous pour effectuer cette action.');
    }

    $cust_id = $_SESSION['customer']['cust_id'];
    $action = $_POST['action'] ?? '';
    $boutique_id = intval($_POST['boutique_id'] ?? 0);

    if (!$action || !$boutique_id) throw new Exception('Paramètres manquants.');

    // Vérifier achat
    $check_purchase = $pdo->prepare("
        SELECT COUNT(*) 
        FROM tbl_payment_boutique pb
        JOIN tbl_order o ON pb.payment_id = o.payment_id
        WHERE pb.customer_id = ? 
        AND o.nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = ?)
        AND pb.payment_status = 'terminer'
    ");
    $check_purchase->execute([$cust_id, $boutique_id]);
    $has_purchase = $check_purchase->fetchColumn() > 0;
    if (!$has_purchase) throw new Exception('Vous devez avoir acheté dans cette boutique.');

    $fields = ['feature', 'variety', 'flexibility', 'delivery', 'support'];
    $ratings = [];
    foreach ($fields as $f) {
        $ratings[$f] = intval($_POST[$f.'_rating'] ?? 0);
    }
    $average = round(array_sum($ratings) / count($ratings), 2);
    $text = trim($_POST['review_text'] ?? '');

    if ($action === 'add') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_boutique_reviews WHERE boutique_id=? AND cust_id=?");
        $stmt->execute([$boutique_id, $cust_id]);
        if ($stmt->fetchColumn() > 0) throw new Exception('Avis déjà existant.');

        $ins = $pdo->prepare("INSERT INTO tbl_boutique_reviews (boutique_id,cust_id,feature_rating,variety_rating,flexibility_rating,delivery_rating,support_rating,average_rating,review_text,created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())");
        $ins->execute([$boutique_id,$cust_id,$ratings['feature'],$ratings['variety'],$ratings['flexibility'],$ratings['delivery'],$ratings['support'],$average,$text]);
        $message = 'Avis ajouté avec succès.';
    } elseif ($action === 'edit') {
        $review_id = intval($_POST['review_id'] ?? 0);
        $upd = $pdo->prepare("UPDATE tbl_boutique_reviews SET feature_rating=?,variety_rating=?,flexibility_rating=?,delivery_rating=?,support_rating=?,average_rating=?,review_text=?,created_at=NOW() WHERE review_id=? AND cust_id=? AND boutique_id=?");
        $upd->execute([$ratings['feature'],$ratings['variety'],$ratings['flexibility'],$ratings['delivery'],$ratings['support'],$average,$text,$review_id,$cust_id,$boutique_id]);
        $message = 'Avis mis à jour.';
    } elseif ($action === 'delete') {
        $review_id = intval($_POST['review_id'] ?? 0);
        $del = $pdo->prepare("DELETE FROM tbl_boutique_reviews WHERE review_id=? AND cust_id=? AND boutique_id=?");
        $del->execute([$review_id, $cust_id, $boutique_id]);
        $message = 'Avis supprimé.';
    } else {
        throw new Exception('Action non reconnue.');
    }

    // Recharger les avis et la moyenne
    $stmt = $pdo->prepare("SELECT ROUND(AVG(average_rating),2) AS avg_rating, COUNT(*) AS total_reviews FROM tbl_boutique_reviews WHERE boutique_id=?");
    $stmt->execute([$boutique_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    $html = '';
    $list = $pdo->prepare("SELECT r.*, c.cust_name FROM tbl_boutique_reviews r JOIN tbl_customer c ON r.cust_id=c.cust_id WHERE boutique_id=? ORDER BY created_at DESC");
    $list->execute([$boutique_id]);
    foreach ($list as $r) {
        $avg = round(($r['feature_rating'] + $r['variety_rating'] + $r['flexibility_rating'] + $r['delivery_rating'] + $r['support_rating']) / 5, 1);
        $html .= '<div class="border rounded p-3 mb-3">
                    <div class="fw-bold">'.htmlspecialchars($r['cust_name']).'</div>
                    <div class="text-warning">★ '.$avg.'/5</div>
                    <p>'.nl2br(htmlspecialchars($r['review_text'])).'</p>
                    <small class="text-muted">'.date('d/m/Y H:i', strtotime($r['created_at'])).'</small>
                  </div>';
    }

    echo json_encode(['success' => true, 'message' => $message, 'avg_rating' => $data['avg_rating'], 'total_reviews' => $data['total_reviews'], 'html' => $html]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
