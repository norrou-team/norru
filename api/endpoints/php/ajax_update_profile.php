<?php
// ajax_update_profile.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
// Allow session binding from mobile clients (send X-Session-Id header)
$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}

if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$cust_id = $_SESSION['customer']['cust_id'] ?? null;
if (!$cust_id) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];

$firstname = trim($input['firstname'] ?? '');
$lastname = trim($input['lastname'] ?? '');
$display_name = trim($input['display_name'] ?? '');
$email = trim($input['email'] ?? '');
$cur_password = $input['cur_password'] ?? '';
$new_password = $input['new_password'] ?? '';
$conf_password = $input['conf_password'] ?? '';

// Basic validation
if (mb_strlen($firstname) < 2) { echo json_encode(['success'=>false,'error'=>'Prénom invalide']); exit; }
if (mb_strlen($lastname) < 2) { echo json_encode(['success'=>false,'error'=>'Nom invalide']); exit; }
if (mb_strlen($display_name) < 2) { echo json_encode(['success'=>false,'error'=>'Nom affiché invalide']); exit; }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { echo json_encode(['success'=>false,'error'=>'Email invalide']); exit; }

try{
    // Start transaction
    $pdo->beginTransaction();

    // If password change requested, verify current password first
    if($new_password !== ''){
        if ($new_password !== $conf_password) {
            echo json_encode(['success'=>false,'error'=>'Les nouveaux mots de passe ne correspondent pas']);
            exit;
        }

        // Fetch hashed password from DB (assume column cust_password)
        $stmt = $pdo->prepare('SELECT cust_password FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $stmt->execute([$cust_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $hashed = $row['cust_password'] ?? null;
        if ($hashed) {
            if (!password_verify($cur_password, $hashed)) {
                echo json_encode(['success'=>false,'error'=>'Mot de passe actuel incorrect']);
                exit;
            }
            // Hash new password
            $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE tbl_customer SET cust_password = ? WHERE cust_id = ?');
            $stmt->execute([$new_hashed, $cust_id]);
        } else {
            // If no hashed password found, do nothing for password change
            // (fallback for unusual schemas)
        }
    }

    // Update basic fields
    $stmt = $pdo->prepare('UPDATE tbl_customer SET cust_firstname = ?, cust_lastname = ?, cust_b_name = ?, cust_email = ? WHERE cust_id = ?');
    $stmt->execute([$firstname, $lastname, $display_name, $email, $cust_id]);

    $pdo->commit();

    // Update session values if present
    if(isset($_SESSION['customer'])){
        $_SESSION['customer']['cust_firstname'] = $firstname;
        $_SESSION['customer']['cust_lastname'] = $lastname;
        $_SESSION['customer']['cust_b_name'] = $display_name;
        $_SESSION['customer']['cust_email'] = $email;
    }

    $user = ['firstname'=>$firstname,'lastname'=>$lastname,'display_name'=>$display_name,'email'=>$email];
    echo json_encode(['success'=>true,'message'=>'Profil mis à jour','user'=>$user]);
    exit;

} catch (Exception $e){
    if($pdo->inTransaction()) $pdo->rollBack();
    error_log('ajax_update_profile error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>'Erreur serveur']);
    exit;
}

?>
