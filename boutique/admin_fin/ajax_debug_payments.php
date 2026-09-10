<?php
header('Content-Type: application/json; charset=utf-8');
// Lightweight debug endpoint to return recent rows from tbl_payment_boutique
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';
try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'DB connect error: ' . $e->getMessage()]);
    exit;
}
try {
    $b = isset($_GET['boutique']) ? trim($_GET['boutique']) : (isset($_GET['boutique_id']) ? trim($_GET['boutique_id']) : (isset($_GET['id']) ? trim($_GET['id']) : ''));
    if ($b === '') {
        echo json_encode(['success' => false, 'error' => 'missing boutique parameter (use boutique, boutique_id or id)']);
        exit;
    }
    if (ctype_digit((string)$b)) {
        // numeric: treat as boutique id -> join to tbl_boutiques to get nom_boutique
        $stmt = $pdo->prepare("SELECT p.id, p.nom_boutique, p.payment_date, p.`date`, p.paid_amount, p.payment_status, p.shipping_status FROM tbl_payment_boutique p JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique WHERE b.id = ? ORDER BY p.`date` DESC LIMIT 20");
        $stmt->execute([(int)$b]);
    } else {
        // treat as nom_boutique
        $stmt = $pdo->prepare("SELECT id, nom_boutique, payment_date, `date`, paid_amount, payment_status, shipping_status FROM tbl_payment_boutique WHERE nom_boutique = ? ORDER BY `date` DESC LIMIT 20");
        $stmt->execute([$b]);
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'rows' => $rows]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
exit;
