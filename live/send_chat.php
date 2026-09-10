<?php
// Désactiver les warnings pour le prod (utile en local aussi)
ini_set('display_errors', 0);
error_reporting(0);

// Connexion DB
include("../style/admin/inc/config.php");
include("../style/admin/inc/functions.php");
include("../style/admin/inc/CSRF_Protect.php");

// Forcer le type JSON
header('Content-Type: application/json');

// Lire le JSON envoyé
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

// Vérification des données
if (!$data || !isset($data['live_id'], $data['message'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Données JSON invalides ou manquantes'
    ]);
    exit;
}

$live_id = intval($data['live_id']);
$cust_id = isset($data['cust_id']) ? intval($data['cust_id']) : null;
$message = trim($data['message']);

// Vérifier que le live_id et le message sont valides
if ($live_id <= 0 || $message === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Live ID ou message invalide'
    ]);
    exit;
}

// Insérer le chat dans la base
try {
    $stmt = $pdo->prepare("INSERT INTO tbl_live_chat (live_id, cust_id, message) VALUES (?, ?, ?)");
    $success = $stmt->execute([$live_id, $cust_id, $message]);

    echo json_encode([
        'success' => $success
    ]);
} catch (Exception $e) {
    // En cas d'erreur SQL
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur: '.$e->getMessage()
    ]);
}
