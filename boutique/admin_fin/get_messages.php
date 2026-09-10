<?php
// Affiche les erreurs PHP pour debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include("style/admin/inc/config.php");

// ID boutique depuis GET ou session
$store_id = 0;
if (isset($_GET['store_id'])) $store_id = (int)$_GET['store_id'];
elseif (isset($_GET['boutique_id'])) $store_id = (int)$_GET['boutique_id'];
// allow admin pages to pass 'id' or 'send' as the client identifier
// ID client depuis GET (accept multiple aliases)
$client_id = 0;
if (isset($_GET['client_id'])) $client_id = (int)$_GET['client_id'];
elseif (isset($_GET['cust_id'])) $client_id = (int)$_GET['cust_id'];
elseif (isset($_GET['id'])) $client_id = (int)$_GET['id'];
elseif (isset($_GET['send'])) $client_id = (int)$_GET['send'];

// If store provided, nothing to do
if (!$store_id) {
    echo json_encode([]);
    exit;
}

// If a specific sender/client is provided, return only messages where
// receiver_id = store_id (boutique) AND sender_id = client_id. This is useful
// for admin views where the boutique wants to read messages sent TO the shop
// by a specific customer.
if ($client_id) {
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
} else {
    // No specific client: fall back to bilateral conversation listing (both directions)
    $stmt = $pdo->prepare("
    SELECT m.*, 
           c.photo_profil AS client_avatar,
           c.cust_name AS client_name
    FROM tbl_messages m
    LEFT JOIN tbl_customer c ON c.cust_id = m.sender_id
     WHERE m.receiver_id = :store OR m.sender_id = :store
     ORDER BY m.created_at ASC
     ");
    $stmt->execute(['store' => $store_id]);
    // Note: second branch returns messages where receiver is the store (all incoming),
    // or a safe no-op. Adjust as needed.
}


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
