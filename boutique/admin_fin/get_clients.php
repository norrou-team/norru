<?php
session_start();
include("style/admin/inc/config.php");

// Boutique admin: require GET 'id' (no session fallback in this admin context)
$boutique_id = 0;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $boutique_id = (int) $_GET['id'];
} else {
    // No id provided — cannot proceed in admin context
    echo json_encode([]);
    exit;
}

// We want the list of clients who have messaged this boutique.
// For each client, return the last message (any direction) and the unread count
// (messages from client -> boutique where vus = 0).
$sql = "
SELECT
    m.msg_id,
    m.message,
    m.sender_id,
    m.receiver_id,
    m.created_at,
    c.cust_id AS client_id,
    c.cust_name,
    c.photo_profil,
    (
        SELECT COUNT(*)
        FROM tbl_messages AS unread
        WHERE unread.sender_id = c.cust_id
          AND unread.receiver_id = :boutique_id
          AND unread.vus = 0
    ) AS unread_count
FROM tbl_messages m
INNER JOIN (
    SELECT
        CASE WHEN sender_id = :boutique_id THEN receiver_id ELSE sender_id END AS client_id,
        MAX(msg_id) AS last_msg_id
    FROM tbl_messages
    WHERE sender_id = :boutique_id OR receiver_id = :boutique_id
    GROUP BY client_id
) AS lm ON m.msg_id = lm.last_msg_id
JOIN tbl_customer c ON c.cust_id = lm.client_id
ORDER BY m.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['boutique_id' => $boutique_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare JSON result
$result = [];
foreach ($messages as $msg) {
    $isFromClient = ($msg['sender_id'] == $msg['client_id']);
    $subtitle = $isFromClient ? $msg['message'] : "Boutique: " . $msg['message'];
    // Compute a human-friendly relative time in French
    $timeAgo = '';
    try {
        $dt = new DateTime($msg['created_at']);
        $now = new DateTime();
        $diff = $now->getTimestamp() - $dt->getTimestamp();

        if ($diff < 60) {
            $timeAgo = "à l'instant";
        } elseif ($diff < 120) {
            $timeAgo = 'il y a 1 minute';
        } elseif ($diff < 3600) {
            $timeAgo = 'il y a ' . floor($diff/60) . ' minutes';
        } elseif ($diff < 7200) {
            $timeAgo = 'il y a 1 heure';
        } elseif ($diff < 86400) {
            $timeAgo = 'il y a ' . floor($diff/3600) . ' heures';
        } elseif ($diff < 172800) {
            // yesterday with time
            $timeAgo = 'hier à ' . $dt->format('H:i');
        } elseif ($diff < 604800) {
            $timeAgo = 'il y a ' . floor($diff/86400) . ' jours';
        } else {
            // If within this year, show day + month, else full date
            $months = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
            $day = $dt->format('j');
            $month = $months[(int)$dt->format('n') - 1];
            if ($dt->format('Y') == $now->format('Y')) {
                $timeAgo = $day . ' ' . $month;
            } else {
                $timeAgo = $day . ' ' . $month . ' ' . $dt->format('Y');
            }
        }
    } catch (Exception $e) {
        $timeAgo = $msg['created_at'];
    }

    $result[] = [
        'client_id'   => $msg['client_id'],
        'client_name' => $msg['cust_name'],
        'photo'       => $msg['photo_profil'] ?? null,
        'last_message'=> $subtitle,
        'created_at'  => $msg['created_at'],
        'time_ago'    => $timeAgo,
        'unread_count'=> (int)$msg['unread_count']
    ];
}

echo json_encode($result);
