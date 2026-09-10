<?php
// ajax_apply_points.php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/style/admin/inc/config.php';
require_once __DIR__ . '/includes/LoyaltyManager.php';

// buffer
if (ob_get_level()) ob_end_clean();
ob_start();

$customerId = $_SESSION['customer']['cust_id'] ?? null;
$boutiqueId = isset($_POST['boutique_id']) && $_POST['boutique_id'] !== '' ? (int)$_POST['boutique_id'] : null;
$pointsToUse = isset($_POST['points']) ? (int)$_POST['points'] : 0;
$subtotal = floatval($_POST['subtotal'] ?? 0);

if (!$customerId) { echo json_encode(['success'=>false,'error'=>'Utilisateur non connecté']); exit; }
if ($pointsToUse <= 0) { echo json_encode(['success'=>false,'error'=>'Points invalides']); exit; }

try {
    $lMgr = new LoyaltyManager($pdo);
    $current = $lMgr->getPoints($customerId, $boutiqueId);
    if ($pointsToUse > $current) {
        echo json_encode(['success'=>false,'error'=>'Pas assez de points']); exit;
    }

    $conversion = $lMgr->getConversionRate();
    $deduction = round($pointsToUse * $conversion, 2);

    if ($subtotal > 0 && $deduction > $subtotal) {
        $deduction = $subtotal;
        $pointsToUse = (int) floor($deduction / $conversion);
    }

    $_SESSION['applied_points_preview'] = [
        'points_used' => $pointsToUse,
        'deduction' => $deduction,
        'boutique_id' => $boutiqueId
    ];

    echo json_encode([
        'success'=>true,
        'points_used'=>$pointsToUse,
        'deduction'=>number_format($deduction,2,'.',''),
        'new_balance'=>$current - $pointsToUse,
        'meta' => ['conversion_rate' => $conversion, 'boutique_id' => $boutiqueId]
    ]);
    exit;

} catch (Exception $e){
        // Log full error for server logs
        error_log('ajax_apply_points error: ' . $e->getMessage() . " in " . $e->getFile() . ':' . $e->getLine());
        // Return error message to client for debugging (remove or sanitize in production)
        ob_end_clean();
        http_response_code(500);
        echo json_encode(['success'=>false,'error'=>'Erreur serveur: ' . $e->getMessage()]);
        exit;
}
