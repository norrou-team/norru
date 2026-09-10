<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('returns_refunds', 80, 60);
require_once __DIR__ . '/_commerce_finance.php';
nf_start_session();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function rr_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}
function rr_s($v): string { return trim((string)($v ?? '')); }
function rr_json(array $payload, int $status = 200): void { http_response_code($status); echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function rr_user_type(): string { return strtolower(rr_s($_SESSION['customer']['type_user'] ?? 'client')); }
function rr_customer_id(): int { return (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0); }
function rr_vendor_boutique(PDO $pdo, int $ownerId, int $boutiqueId = 0): ?array {
    $sql = 'SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ?';
    $params = [$ownerId];
    if ($boutiqueId > 0) { $sql .= ' AND id = ?'; $params[] = $boutiqueId; }
    $sql .= ' ORDER BY actif DESC, id DESC LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

try {
    nf_require_schema($pdo);
    $custId = rr_customer_id();
    if ($custId <= 0) rr_json(['success' => false, 'error' => 'Session requise.'], 401);
    $input = rr_input();
    $action = strtolower(rr_s($input['action'] ?? $_GET['action'] ?? 'list'));
    $role = rr_user_type();

    if ($action === 'create') {
        $paymentId = rr_s($input['payment_id'] ?? '');
        $productId = (int)($input['product_id'] ?? 0);
        $type = strtolower(rr_s($input['request_type'] ?? 'return')) === 'refund' ? 'refund' : 'return';
        if ($paymentId === '') rr_json(['success' => false, 'error' => 'Commande requise.'], 422);
        $order = $pdo->prepare('SELECT o.id, o.product_id, o.quantity, o.unit_price, p.nom_boutique, b.id AS boutique_id FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique WHERE o.payment_id = ? AND o.user_id = ?' . ($productId > 0 ? ' AND o.product_id = ?' : '') . ' ORDER BY o.id ASC LIMIT 1');
        $params = [$paymentId, $custId];
        if ($productId > 0) $params[] = $productId;
        $order->execute($params);
        $row = $order->fetch(PDO::FETCH_ASSOC);
        if (!$row) rr_json(['success' => false, 'error' => 'Article introuvable pour cette commande.'], 404);
        $amount = round((float)$row['unit_price'] * max(1, (int)$row['quantity']), 2);
        $st = $pdo->prepare("INSERT INTO nouru_return_requests (payment_id, customer_id, boutique_id, order_line_id, product_id, request_type, status, amount, currency, reason, evidence_json) VALUES (?,?,?,?,?,?, 'requested', ?, ?, ?, ?)");
        $st->execute([$paymentId, $custId, (int)($row['boutique_id'] ?? 0) ?: null, (int)$row['id'], (int)$row['product_id'], $type, $amount, rr_s($input['currency'] ?? 'CDF') ?: 'CDF', rr_s($input['reason'] ?? ''), isset($input['evidence']) ? json_encode($input['evidence'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]);
        nf_audit($pdo, $custId, 'return.create', 'return_request', (string)$pdo->lastInsertId(), ['payment_id' => $paymentId, 'type' => $type]);
        rr_json(['success' => true, 'request_id' => (int)$pdo->lastInsertId()]);
    }

    if ($action === 'update') {
        if (!in_array($role, ['fournisseur', 'admin'], true)) rr_json(['success' => false, 'error' => 'Permission fournisseur requise.'], 403);
        $id = (int)($input['request_id'] ?? $input['id'] ?? 0);
        $status = strtolower(rr_s($input['status'] ?? 'review'));
        if (!in_array($status, ['review','approved','rejected','completed','cancelled'], true)) $status = 'review';
        $st = $pdo->prepare('SELECT * FROM nouru_return_requests WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $request = $st->fetch(PDO::FETCH_ASSOC);
        if (!$request) rr_json(['success' => false, 'error' => 'Demande introuvable.'], 404);
        if ($role !== 'admin') {
            $shop = rr_vendor_boutique($pdo, $custId, (int)($request['boutique_id'] ?? 0));
            if (!$shop) rr_json(['success' => false, 'error' => 'Demande hors boutique.'], 403);
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE nouru_return_requests SET status = ?, decision_note = ?, decided_at = CASE WHEN ? IN (\'approved\',\'rejected\',\'cancelled\') THEN NOW() ELSE decided_at END, completed_at = CASE WHEN ? = \'completed\' THEN NOW() ELSE completed_at END WHERE id = ?')
            ->execute([$status, rr_s($input['decision_note'] ?? ''), $status, $status, $id]);
        if ($status === 'completed') {
            $paymentId = rr_s($request['payment_id'] ?? '');
            $restock = in_array(strtolower(rr_s($input['restock'] ?? '1')), ['1','true','yes','on'], true);
            if ($restock) nf_release_checkout_resources($pdo, $paymentId, 'Retour/remboursement valide.', true, false);
            nf_reverse_commissions($pdo, $paymentId, 'Retour/remboursement valide.');
            $pdo->prepare("UPDATE tbl_payment SET refund_status = 'completed', return_status = 'completed' WHERE payment_id = ?")->execute([$paymentId]);
            $pdo->prepare("UPDATE tbl_payment_boutique SET refund_status = 'completed', return_status = 'completed' WHERE payment_id = ?")->execute([$paymentId]);
        }
        $pdo->commit();
        nf_audit($pdo, $custId, 'return.update', 'return_request', (string)$id, ['status' => $status]);
        rr_json(['success' => true, 'status' => $status]);
    }

    $params = [];
    if (in_array($role, ['fournisseur', 'admin'], true)) {
        $sql = 'SELECT r.*, c.cust_name, c.cust_email, p.p_name AS product_name FROM nouru_return_requests r LEFT JOIN tbl_customer c ON c.cust_id = r.customer_id LEFT JOIN tbl_product p ON p.p_id = r.product_id';
        if ($role !== 'admin') {
            $shop = rr_vendor_boutique($pdo, $custId, (int)($_GET['boutique_id'] ?? 0));
            if (!$shop) rr_json(['success' => true, 'requests' => []]);
            $sql .= ' WHERE r.boutique_id = ?';
            $params[] = (int)$shop['id'];
        }
    } else {
        $sql = 'SELECT r.*, p.p_name AS product_name FROM nouru_return_requests r LEFT JOIN tbl_product p ON p.p_id = r.product_id WHERE r.customer_id = ?';
        $params[] = $custId;
    }
    $sql .= ' ORDER BY r.requested_at DESC LIMIT 100';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    rr_json(['success' => true, 'requests' => $st->fetchAll(PDO::FETCH_ASSOC) ?: []]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('api_returns_refunds: ' . $e->getMessage());
    rr_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
