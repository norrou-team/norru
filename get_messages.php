<?php
// Affiche les erreurs PHP pour debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include("style/admin/inc/config.php");

// ID boutique depuis GET ou session
// Accept multiple aliases; also support admin pattern: ?id=<boutique_id>&send=<client_id>
$store_id = 0;
if (isset($_GET['store_id'])) {
    $store_id = (int)$_GET['store_id'];
} elseif (isset($_GET['boutique_id'])) {
    $store_id = (int)$_GET['boutique_id'];
} elseif (isset($_GET['id']) && isset($_GET['send'])) {
    // Admin call pattern: id is the boutique, send is client
    $store_id = (int)$_GET['id'];
}

// ID client depuis GET (accept multiple aliases). Prefer explicit 'send' or 'client_id'.
$client_id = 0;
if (isset($_GET['send'])) {
    $client_id = (int)$_GET['send'];
} elseif (isset($_GET['client_id'])) {
    $client_id = (int)$_GET['client_id'];
} elseif (isset($_GET['cust_id'])) {
    $client_id = (int)$_GET['cust_id'];
} elseif (isset($_GET['id']) && !isset($_GET['send']) && !isset($_GET['store_id']) && !isset($_GET['boutique_id'])) {
    // If 'id' is the only identifier provided, treat it as the client id (legacy behavior)
    $client_id = (int)$_GET['id'];
}

// If store_id not provided, try session (useful for boutique admin)
if (!$store_id) {
    $store_id = $_SESSION['customer']['cust_id'] ?? 0; // fallback: customer
    // also consider boutique session key if exists
    if (empty($store_id) && isset($_SESSION['boutique']['boutique_id'])) {
        $store_id = (int)$_SESSION['boutique']['boutique_id'];
    }
}

if (!$store_id || !$client_id) {
    echo json_encode([]);
    exit;
}

// On récupère les messages entre le client et la boutique (les deux sens)

$stmt = $pdo->prepare("
    SELECT m.*, 
           c.photo_profil AS client_avatar,
           c.cust_name AS client_name
    FROM tbl_messages m
    LEFT JOIN tbl_customer c ON c.cust_id = m.sender_id
    WHERE (m.sender_id = :client AND m.receiver_id = :store)
       OR (m.sender_id = :store AND m.receiver_id = :client)
    ORDER BY m.created_at ASC
");
$stmt->execute([
    'store' => $store_id,
    'client' => $client_id
]);


$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtrer les messages supprimés pour l'utilisateur courant
// On filtre les messages supprimés pour l'utilisateur courant
$user_id = $_SESSION['customer']['cust_id'] ?? ($_SESSION['admin'] ?? 0);
if ($user_id) {
    $messages = array_filter($messages, function($m) use ($user_id) {
        if (empty($m['deleted_for'])) return true;
        $deleted = $m['deleted_for'];
        // Essaye JSON
        $arr = json_decode($deleted, true);
        if (is_array($arr)) {
            return !in_array($user_id, $arr);
        }
        // Sinon, essaie CSV (ex: "12,15,18")
        $arr = array_map('trim', explode(',', $deleted));
        return !in_array($user_id, $arr);
    });
    $messages = array_values($messages); // réindexe
}

// If debug flag provided, return diagnostic info to help troubleshooting
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
    $out = [
        'ok' => true,
        'received' => [
            'store_id' => $store_id,
            'client_id' => $client_id,
            'raw_get' => $_GET
        ],
        'count' => count($messages),
        'messages' => $messages
    ];
    header('Content-Type: application/json');
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// Si pas de message, on renvoie un message informatif
if (empty($messages)) {
    $messages[] = [
        'msg_id' => 0,
        'sender_id' => 0,
        'receiver_id' => 0,
        'message' => 'Pas encore de message pour ce contact.',
        'created_at' => date('Y-m-d H:i:s'),
        'client_avatar' => 'default-avatar.png',
        'client_name' => 'Aucun'
    ];
}

echo json_encode($messages);
