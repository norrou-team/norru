<?php
// save_push_token.php
// Enregistre le token Expo push pour l'utilisateur connecté

require_once __DIR__ . '/config.php'; // Connexion DB, session, etc.

header('Content-Type: application/json');

// Authentification (ex: via session)
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$token = trim($input['token'] ?? '');
if (!$token) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Token manquant']);
    exit;
}

// Stockage en base (table: push_tokens)
// Table recommandée: push_tokens (user_id, token, updated_at)
$stmt = $pdo->prepare('INSERT INTO push_tokens (user_id, token, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE token=VALUES(token), updated_at=NOW()');
$stmt->execute([$user_id, $token]);

echo json_encode(['success' => true]);
