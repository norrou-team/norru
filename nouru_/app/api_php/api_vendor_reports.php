<?php
declare(strict_types=1);

require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('vendor_reports', 60, 60);
require_once __DIR__ . '/_commerce_finance.php';
nf_start_session();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function vr_s($v): string { return trim((string)($v ?? '')); }
function vr_json(array $payload, int $status = 200): void { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function vr_customer_id(): int { return (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0); }
function vr_role(): string { return strtolower(vr_s($_SESSION['customer']['type_user'] ?? 'client')); }
function vr_boutique(PDO $pdo, int $ownerId, int $requestedId = 0): ?array {
    $sql = 'SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ?';
    $params = [$ownerId];
    if ($requestedId > 0) { $sql .= ' AND id = ?'; $params[] = $requestedId; }
    $sql .= ' ORDER BY actif DESC, id DESC LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
function vr_output_csv(array $rows, string $filename): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    if (!$out) exit;
    if ($rows) fputcsv($out, array_keys($rows[0]), ';');
    foreach ($rows as $row) fputcsv($out, $row, ';');
    fclose($out);
    exit;
}
function vr_output_pdf(array $lines, string $filename): void {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo nf_simple_pdf($lines);
    exit;
}

try {
    $custId = vr_customer_id();
    if ($custId <= 0) vr_json(['success' => false, 'error' => 'Session requise.'], 401);
    if (!in_array(vr_role(), ['fournisseur', 'admin'], true)) vr_json(['success' => false, 'error' => 'Permission fournisseur requise.'], 403);
    $boutique = vr_role() === 'admin' && (int)($_GET['boutique_id'] ?? 0) > 0
        ? (function() use ($pdo) { $st = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1'); $st->execute([(int)($_GET['boutique_id'] ?? 0)]); return $st->fetch(PDO::FETCH_ASSOC) ?: null; })()
        : vr_boutique($pdo, $custId, (int)($_GET['boutique_id'] ?? 0));
    if (!$boutique) vr_json(['success' => true, 'boutique' => null, 'metrics' => [], 'orders' => []]);
    $shopName = vr_s($boutique['nom_boutique'] ?? '');
    $action = strtolower(vr_s($_GET['action'] ?? 'metrics'));
    $ordersSt = $pdo->prepare('SELECT payment_id, customer_name, customer_email, paid_amount, currency, payment_status, shipping_status, shipping_amount, payment_date FROM tbl_payment_boutique WHERE nom_boutique = ? ORDER BY payment_date DESC LIMIT 500');
    $ordersSt->execute([$shopName]);
    $orders = $ordersSt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    if ($action === 'export_csv') vr_output_csv($orders, 'nouru-commandes-' . (int)$boutique['id'] . '.csv');
    if ($action === 'export_pdf') {
        $lines = ['NOURU - Rapport commandes', 'Boutique: ' . $shopName, 'Date: ' . date('Y-m-d H:i:s'), ''];
        foreach (array_slice($orders, 0, 60) as $order) {
            $lines[] = sprintf('%s | %s | %s %s | %s', vr_s($order['payment_id'] ?? ''), vr_s($order['customer_name'] ?? ''), number_format((float)($order['paid_amount'] ?? 0), 2, '.', ' '), vr_s($order['currency'] ?? 'CDF'), vr_s($order['payment_status'] ?? ''));
        }
        vr_output_pdf($lines, 'nouru-commandes-' . (int)$boutique['id'] . '.pdf');
    }

    $paidOrders = array_values(array_filter($orders, static fn($o) => in_array(strtolower(vr_s($o['payment_status'] ?? '')), ['payé','payee','paid','completed'], true)));
    $revenue = array_sum(array_map(static fn($o) => (float)($o['paid_amount'] ?? 0), $paidOrders));
    $avgOrder = count($paidOrders) > 0 ? round($revenue / count($paidOrders), 2) : 0;
    $views = 0; $carts = 0;
    try {
        $ev = $pdo->prepare("SELECT event_type, COUNT(*) c FROM analytics_events WHERE boutique_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY event_type");
        $ev->execute([(int)$boutique['id']]);
        foreach ($ev->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            if (in_array($row['event_type'], ['product_view','shop_view'], true)) $views += (int)$row['c'];
            if ($row['event_type'] === 'add_to_cart') $carts += (int)$row['c'];
        }
    } catch (Throwable $e) {}
    $conversion = $views > 0 ? round((count($paidOrders) / $views) * 100, 2) : 0;
    vr_json(['success' => true, 'boutique' => $boutique, 'metrics' => [
        'orders_total' => count($orders),
        'orders_paid' => count($paidOrders),
        'revenue' => round($revenue, 2),
        'average_order_value' => $avgOrder,
        'conversion_rate' => $conversion,
        'cart_events' => $carts,
        'views' => $views,
    ], 'orders' => array_slice($orders, 0, 80)]);
} catch (Throwable $e) {
    error_log('api_vendor_reports: ' . $e->getMessage());
    vr_json(['success' => false, 'error' => nouru_public_error($e, 'server_error')], 500);
}
