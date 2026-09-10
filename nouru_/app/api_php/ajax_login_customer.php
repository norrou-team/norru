<?php
// ajax_login_customer.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ajax_login_customer');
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

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$email = trim((string)($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'Veuillez remplir tous les champs requis.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Adresse e-mail invalide.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT cust_id, cust_password, cust_status, cust_name, cust_email, photo_profil, type_user FROM tbl_customer WHERE cust_email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'Aucun compte trouvé avec cette adresse e-mail.']);
        exit;
    }

    $stored = (string)($user['cust_password'] ?? '');
    $ok = false;

    // Support legacy md5() passwords and modern password_hash() passwords.
    if (preg_match('/^\$2y\$|^\$2a\$|^\$argon2/i', $stored)) {
        $ok = password_verify($password, $stored);
    } else {
        $ok = hash_equals($stored, md5($password));
    }

    if (!$ok) {
        echo json_encode(['success' => false, 'error' => 'Le mot de passe est incorrect.']);
        exit;
    }

    if ((int)($user['cust_status'] ?? 0) === 0) {
        echo json_encode(['success' => false, 'error' => 'Votre compte n\'est pas encore activé. Veuillez vérifier votre e-mail.']);
        exit;
    }

    $rawType = $user['type_user'] ?? '';
    $typeUser = is_string($rawType) ? strtolower(trim($rawType)) : '';
    if ($typeUser !== 'client' && $typeUser !== 'fournisseur' && $typeUser !== 'admin') {
        $typeUser = 'client';
    }

    // --- Boutique principale du fournisseur (si applicable) ---
    $boutiquePayload = null;
    if ($typeUser === 'fournisseur') {
        try {
            $b = $pdo->prepare("
                SELECT id, nom_boutique, type_boutique, description_boutique, actif
                FROM tbl_boutiques
                WHERE id_proprietaire = ?
                ORDER BY actif DESC, id DESC
                LIMIT 1
            ");
            $b->execute([(int)$user['cust_id']]);
            $row = $b->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $boutiquePayload = [
                    'boutique_id'      => (int)$row['id'],
                    'nom_boutique'     => (string)$row['nom_boutique'],
                    // type_boutique stocké en VARCHAR mais contient l'id numérique
                    'type_boutique_id' => (int)$row['type_boutique'],
                    'description_boutique' => (string)($row['description_boutique'] ?? ''),
                    'boutique_actif' => (int)($row['actif'] ?? 0) === 1,
                ];
            }
        } catch (Exception $e) {
            error_log('login boutique lookup error: ' . $e->getMessage());
        }
    }

    // Store minimum session payload compatible with existing PHP pages.
    $sessionCustomer = [
        'cust_id' => (int)$user['cust_id'],
        'cust_name' => $user['cust_name'] ?? '',
        'cust_email' => $user['cust_email'] ?? $email,
        'photo_profil' => $user['photo_profil'] ?? null,
        'photo' => $user['photo_profil'] ?? null,
        'type_user' => $typeUser,
        // Provide common aliases used in various scripts:
        'display_name' => $user['cust_name'] ?? '',
        'name' => $user['cust_name'] ?? '',
        'email' => $user['cust_email'] ?? $email,
    ];
    if ($typeUser === 'fournisseur' && $boutiquePayload) {
        $sessionCustomer = array_merge($sessionCustomer, $boutiquePayload);
    }
    $_SESSION['customer'] = $sessionCustomer;

    echo json_encode([
        'success' => true,
        'session_id' => session_id(),
        'user' => array_merge([
            'id' => (int)$user['cust_id'],
            'name' => $user['cust_name'] ?? '',
            'email' => $user['cust_email'] ?? $email,
            'photo' => $user['photo_profil'] ?? null,
            'type_user' => $typeUser,
        ], $boutiquePayload ?? []),
    ]);
    exit;
} catch (Exception $e) {
    error_log('ajax_login_customer error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    exit;
}
