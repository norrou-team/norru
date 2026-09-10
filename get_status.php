<?php
include("style/admin/inc/config.php");

$type = $_GET['type'] ?? '';  // 'client' ou 'boutique'
$id   = (int)($_GET['id'] ?? 0);

if (!$id || !in_array($type, ['client', 'boutique'])) {
    echo json_encode(['status' => 'unknown']);
    exit;
}

$table = $type === 'client' ? 'tbl_customer' : 'tbl_boutiques';
$stmt = $pdo->prepare("SELECT last_activity FROM $table WHERE " . ($type === 'client' ? 'cust_id' : 'id') . " = ?");
$stmt->execute([$id]);
$last_activity = $stmt->fetchColumn();

if (!$last_activity) {
    echo json_encode(['status' => 'offline']);
    exit;
}

$last_time = strtotime($last_activity);
$is_online = (time() - $last_time) < 60; // considéré en ligne s'il a bougé dans la dernière minute

echo json_encode(['status' => $is_online ? 'online' : 'offline']);
