<?php
// create_coupon.php
// Simple coupon creation form for boutique owners/admins
session_start();
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';
try { $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]); }
catch (Exception $e) { die('DB error'); }

// CSRF helper
include __DIR__ . '/inc/CSRF_Protect.php';
$csrf = new CSRF_Protect();
$nom_boutique= ($_GET['boutique']) ? trim($_GET['boutique']) : '';
// Verify boutique ownership
$boutiqueId = intval($_GET['id']);
if ($boutiqueId <= 0) {
    http_response_code(400); echo json_encode(['error'=>'Boutique invalide']); exit;
}

// CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    http_response_code(400); echo json_encode(['error'=>'Token CSRF invalide']); exit;
}


// read inputs
$points_per_currency = isset($_POST['points_per_currency']) ? max(0,intval($_POST['points_per_currency'])) : 10;
$welcome_bonus = isset($_POST['welcome_bonus']) ? max(0,intval($_POST['welcome_bonus'])) : 0;
$min_order_for_points = isset($_POST['min_order_for_points']) ? floatval($_POST['min_order_for_points']) : 0;
$max_points_per_order = isset($_POST['max_points_per_order']) && $_POST['max_points_per_order'] !== '' ? intval($_POST['max_points_per_order']) : null;
$birthday_bonus = isset($_POST['birthday_bonus']) ? max(0,intval($_POST['birthday_bonus'])) : 0;
$is_active = isset($_POST['is_active']) && $_POST['is_active'] == '1' ? 1 : 0;

try {
    // basic server-side validation
    $serverErrors = [];
    if ($points_per_currency <= 0) $serverErrors[] = 'Le ratio "points par unité" doit être supérieur à 0.';
    if ($min_order_for_points < 0) $serverErrors[] = 'Le montant minimum doit être positif.';
    if ($max_points_per_order !== null && $max_points_per_order <= 0) $serverErrors[] = 'Le nombre maximum de points par commande doit être supérieur à 0 ou vide.';

    if (!empty($serverErrors)){
        http_response_code(400);
        echo json_encode(['success'=>false,'alerts'=>array_map(function($m){return ['type'=>'error','message'=>$m];}, $serverErrors)]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM tbl_loyalty_programs WHERE boutique_id = :b LIMIT 1");
    $stmt->execute([':b'=>$boutiqueId]);
    $exists = $stmt->fetchColumn();

    if ($exists) {
        $sql = "UPDATE tbl_loyalty_programs SET points_per_currency = :ppc, welcome_bonus = :wb, min_order_for_points = :mino, max_points_per_order = :maxp, birthday_bonus = :bb, is_active = :active, updated_at = NOW() WHERE boutique_id = :b";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':ppc'=>$points_per_currency,
            ':wb'=>$welcome_bonus,
            ':mino'=>$min_order_for_points,
            ':maxp'=>$max_points_per_order,
            ':bb'=>$birthday_bonus,
            ':active'=>$is_active,
            ':b'=>$boutiqueId
        ]);
        $alerts = [
            ['type'=>'success','message'=>'Le programme de fidélité a été mis à jour avec succès.'],
            ['type'=>'info','message'=>'Les modifications prendront effet immédiatement.']
        ];
    } else {
        $sql = "INSERT INTO tbl_loyalty_programs (boutique_id, points_per_currency, welcome_bonus, min_order_for_points, max_points_per_order, birthday_bonus, is_active, created_at) VALUES (:b, :ppc, :wb, :mino, :maxp, :bb, :active, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':b'=>$boutiqueId,
            ':ppc'=>$points_per_currency,
            ':wb'=>$welcome_bonus,
            ':mino'=>$min_order_for_points,
            ':maxp'=>$max_points_per_order,
            ':bb'=>$birthday_bonus,
            ':active'=>$is_active
        ]);
        $alerts = [
            ['type'=>'success','message'=>'Le programme de fidélité a été créé avec succès.'],
            ['type'=>'info','message'=>'Les clients pourront commencer à gagner des points selon les nouvelles règles.']
        ];
    }

    header('Content-Type: application/json');
    echo json_encode(['success'=>true,'alerts'=>$alerts]);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'alerts'=>[['type'=>'error','message'=>'Erreur serveur: '.$e->getMessage()]]]);
    exit;
}
