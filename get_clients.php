<?php
session_start();
include("style/admin/inc/config.php");

$id_session = $_SESSION['customer']['cust_id'] ?? 0;
if (!$id_session) {
    echo json_encode([]);
    exit;
}

// Récupérer le dernier message par boutique pour le client connecté
$sql = "
SELECT 
    m.msg_id,
    m.message,
    m.sender_id,
    m.receiver_id,
    m.created_at,
    b.id AS boutique_id,
    b.nom_boutique,
    (
        SELECT COUNT(*) 
        FROM tbl_messages AS unread 
        WHERE unread.sender_id = b.id 
          AND unread.receiver_id = :id_session 
          AND unread.vus = 0
          -- ✅ Empêche d'afficher le compteur si c’est moi l’expéditeur
          AND :id_session != unread.sender_id
    ) AS unread_count
FROM tbl_messages m
INNER JOIN (
    SELECT 
        CASE 
            WHEN sender_id = :id_session THEN receiver_id 
            ELSE sender_id 
        END AS boutique_id,
        MAX(msg_id) AS last_msg_id
    FROM tbl_messages
    WHERE sender_id = :id_session OR receiver_id = :id_session
    GROUP BY boutique_id
) AS lm ON m.msg_id = lm.last_msg_id
JOIN tbl_boutiques b ON b.id = lm.boutique_id
ORDER BY m.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id_session' => $id_session]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Préparer le résultat JSON
$result = [];
foreach ($messages as $msg) {
    $isMe = ($msg['sender_id'] == $id_session);
    $subtitle = $isMe ? "Vous: " . $msg['message'] : $msg['message'];

    $result[] = [
        'boutique_id'   => $msg['boutique_id'],
        'nom_boutique'  => $msg['nom_boutique'],
        'last_message'  => $subtitle,
        'created_at'    => $msg['created_at'],
        'unread_count'  => (int)$msg['unread_count']
    ];
}

echo json_encode($result);
