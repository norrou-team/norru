<?php
// send_expo_push.php
// Envoie une notification push Expo à un utilisateur

require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$user_id = $_POST['user_id'] ?? null;
$title = $_POST['title'] ?? '';
$body = $_POST['body'] ?? '';
$data = $_POST['data'] ?? '';

if (!$user_id || !$title || !$body) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Paramètres manquants']);
    exit;
}

// Récupérer le token Expo push
$stmt = $pdo->prepare('SELECT token FROM push_tokens WHERE user_id = ?');
$stmt->execute([$user_id]);
$row = $stmt->fetch();
if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Token non trouvé']);
    exit;
}
$token = $row['token'];

// Envoi via l’API Expo
$expoUrl = 'https://exp.host/--/api/v2/push/send';
$payload = [
    'to' => $token,
    'title' => $title,
    'body' => $body,
    'data' => $data ? json_decode($data, true) : new stdClass(),
];

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($payload),
        'timeout' => 5,
    ],
];
$context  = stream_context_create($options);
$result = file_get_contents($expoUrl, false, $context);

if ($result === FALSE) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erreur envoi Expo']);
    exit;
}

echo json_encode(['success' => true, 'expo_response' => json_decode($result, true)]);
