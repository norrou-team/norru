<?php
declare(strict_types=1);

function nf_load_local_env(): void {
    $paths = [dirname(__DIR__) . '/.env', dirname(__FILE__, 4) . '/.env'];
    foreach ($paths as $path) {
        if (!is_file($path) || !is_readable($path)) continue;
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($value !== '' && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) $value = substr($value, 1, -1);
            if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
        }
    }
}

nf_load_local_env();

function nf_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nf_input(): array {
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
    return array_merge($_POST ?: [], is_array($json) ? $json : []);
}

function nf_s($value): string {
    return trim((string)($value ?? ''));
}

function nf_money($value): float {
    return round((float)str_replace(',', '.', (string)($value ?? 0)), 2);
}

function nf_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_GET['session_id'] ?? $_POST['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

function nf_start_session(): void {
    $sid = nf_session_id_from_request();
    if ($sid && session_status() === PHP_SESSION_NONE) session_id($sid);
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function nf_customer(): array {
    $customer = $_SESSION['customer'] ?? null;
    return is_array($customer) ? $customer : [];
}

function nf_customer_id(bool $required = true): int {
    $customer = nf_customer();
    $id = (int)($customer['cust_id'] ?? $customer['id'] ?? $customer['customer_id'] ?? 0);
    if ($required && $id <= 0) nf_json(['success' => false, 'error' => 'Session requise.'], 401);
    return $id;
}

function nf_customer_type(): string {
    return strtolower(nf_s(nf_customer()['type_user'] ?? 'client'));
}

function nf_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    require_once __DIR__ . '/_schema_cache.php';
    $known = nouru_schema_has_table($pdo, $table);
    if ($known !== null) return $cache[$table] = $known;
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function nf_require_schema(PDO $pdo): void {
    if (!nf_table_exists($pdo, 'nouru_affiliate_profiles') || !nf_table_exists($pdo, 'nouru_wallets')) {
        nf_json([
            'success' => false,
            'error' => 'Migration affiliation/wallet requise.',
            'migration' => '/sql/2026_06_11_nouru_affiliation_wallet.sql',
        ], 503);
    }
    nf_ensure_commerce_runtime_schema($pdo);
}

function nf_table_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    require_once __DIR__ . '/_schema_cache.php';
    $known = nouru_schema_has_column($pdo, $table, $column);
    if ($known !== null) return $cache[$key] = $known;
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function nf_commerce_schema_ready(PDO $pdo): bool {
    $tables = [
        'nouru_order_reservations',
        'nouru_coupon_reservations',
        'nouru_payment_invoices',
        'nouru_loyalty_point_reservations',
        'nouru_payment_intents',
        'nouru_payment_webhook_events',
    ];
    foreach ($tables as $table) {
        if (!nf_table_exists($pdo, $table)) return false;
    }
    return nf_table_column_exists($pdo, 'nouru_payment_intents', 'last_webhook_event_id')
        && nf_table_column_exists($pdo, 'nouru_payment_intents', 'last_status_at')
        && nf_table_column_exists($pdo, 'nouru_payment_intents', 'checkout_snapshot_json');
}
function nf_ensure_commerce_runtime_schema(PDO $pdo): void {
    if (nf_commerce_schema_ready($pdo)) return;
    nf_json([
        'success' => false,
        'error' => 'Migration commerce requise.',
        'migration' => '/api_php/migrations/2026_07_07_commerce_guardrails.sql',
    ], 503);
}

function nf_coupon_usage_customer_column(PDO $pdo): string {
    if (nf_table_column_exists($pdo, 'tbl_coupon_usage', 'customer_id')) return 'customer_id';
    if (nf_table_column_exists($pdo, 'tbl_coupon_usage', 'cust_id')) return 'cust_id';
    return '';
}

function nf_coupon_counter_column(PDO $pdo): string {
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'used_count')) return 'used_count';
    if (nf_table_column_exists($pdo, 'tbl_coupons', 'uses_count')) return 'uses_count';
    return '';
}

function nf_loyalty_points_table(PDO $pdo): string {
    if (nf_table_exists($pdo, 'tbl_loyalty_points')) return 'tbl_loyalty_points';
    if (nf_table_exists($pdo, 'tbl_customer_points')) return 'tbl_customer_points';
    return '';
}

function nf_loyalty_customer_column(PDO $pdo, string $table): string {
    if ($table === '') return '';
    if (nf_table_column_exists($pdo, $table, 'customer_id')) return 'customer_id';
    if (nf_table_column_exists($pdo, $table, 'cust_id')) return 'cust_id';
    return '';
}

function nf_loyalty_boutique_column(PDO $pdo, string $table): string {
    if ($table === '') return '';
    if (nf_table_column_exists($pdo, $table, 'boutique_id')) return 'boutique_id';
    if (nf_table_column_exists($pdo, $table, 'shop_id')) return 'shop_id';
    return '';
}

function nf_loyalty_balance_column(PDO $pdo, string $table): string {
    if ($table === '') return '';
    if (nf_table_column_exists($pdo, $table, 'points_balance')) return 'points_balance';
    if (nf_table_column_exists($pdo, $table, 'total_points')) return 'total_points';
    if (nf_table_column_exists($pdo, $table, 'points')) return 'points';
    return '';
}

function nf_loyalty_program_points_per_currency(PDO $pdo, int $boutiqueId): float {
    if ($boutiqueId <= 0 || !nf_table_exists($pdo, 'tbl_loyalty_programs')) return 1.0;
    try {
        $activeWhere = nf_table_column_exists($pdo, 'tbl_loyalty_programs', 'is_active') ? ' AND is_active = 1' : '';
        $st = $pdo->prepare('SELECT points_per_currency, points_per_dollar FROM tbl_loyalty_programs WHERE boutique_id = ?' . $activeWhere . ' LIMIT 1');
        $st->execute([$boutiqueId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $value = nf_money($row['points_per_currency'] ?? $row['points_per_dollar'] ?? 1);
        return $value > 0 ? $value : 1.0;
    } catch (Throwable $e) {
        return 1.0;
    }
}

function nf_loyalty_points_balance(PDO $pdo, int $customerId, int $boutiqueId, bool $lock = false): int {
    $table = nf_loyalty_points_table($pdo);
    $customerCol = nf_loyalty_customer_column($pdo, $table);
    $boutiqueCol = nf_loyalty_boutique_column($pdo, $table);
    $balanceCol = nf_loyalty_balance_column($pdo, $table);
    if ($table === '' || $customerCol === '' || $boutiqueCol === '' || $balanceCol === '' || $customerId <= 0 || $boutiqueId <= 0) return 0;
    $sql = "SELECT `$balanceCol` FROM `$table` WHERE `$customerCol` = ? AND `$boutiqueCol` = ? LIMIT 1" . ($lock ? ' FOR UPDATE' : '');
    $st = $pdo->prepare($sql);
    $st->execute([$customerId, $boutiqueId]);
    $value = $st->fetchColumn();
    return max(0, (int)$value);
}

function nf_loyalty_preview(PDO $pdo, int $customerId, int $boutiqueId, float $subtotal, int $requestedPoints = 0): array {
    $available = nf_loyalty_points_balance($pdo, $customerId, $boutiqueId, false);
    $ppc = nf_loyalty_program_points_per_currency($pdo, $boutiqueId);
    $subtotal = max(0, nf_money($subtotal));
    if ($available <= 0 || $subtotal <= 0 || $ppc <= 0) {
        return [
            'available_points' => $available,
            'points_to_use' => 0,
            'discount_amount' => 0.0,
            'points_per_currency' => $ppc,
        ];
    }
    $maxUsable = (int)floor($subtotal * $ppc);
    $points = $requestedPoints > 0 ? min($requestedPoints, $available, $maxUsable) : min($available, $maxUsable);
    $discount = $points > 0 ? nf_money($points / $ppc) : 0.0;
    return [
        'available_points' => $available,
        'points_to_use' => $points,
        'discount_amount' => min($subtotal, $discount),
        'points_per_currency' => $ppc,
    ];
}

function nf_order_reservation_minutes(): int {
    $minutes = (int)nf_s(getenv('NOURU_ORDER_RESERVATION_MINUTES') ?: '30');
    return min(180, max(5, $minutes));
}

function nf_order_reservation_expiry(): string {
    return date('Y-m-d H:i:s', time() + (nf_order_reservation_minutes() * 60));
}

function nf_pdf_escape(string $value): string {
    return str_replace(['\\', '(', ')'], ['\\\\', '\(', '\)'], $value);
}

function nf_simple_pdf(array $lines): string {
    $content = "BT\n/F1 12 Tf\n14 TL\n50 790 Td\n";
    $first = true;
    foreach ($lines as $line) {
        $line = nf_pdf_escape($line);
        if ($first) {
            $content .= '(' . $line . ") Tj\n";
            $first = false;
        } else {
            $content .= "T*\n(" . $line . ") Tj\n";
        }
    }
    $content .= "ET";
    $objects = [];
    $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>";
    $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $objects[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[$index + 1] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string)$offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
    }
    $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
    return $pdf;
}

function nf_invoice_number(string $paymentId): string {
    return 'INV-' . date('Ymd') . '-' . preg_replace('/[^A-Z0-9]/i', '', strtoupper($paymentId));
}

function nf_generate_basic_invoice(PDO $pdo, string $paymentId): ?array {
    nf_ensure_commerce_runtime_schema($pdo);
    $paymentSt = $pdo->prepare('SELECT * FROM tbl_payment WHERE payment_id = ? LIMIT 1');
    $paymentSt->execute([$paymentId]);
    $payment = $paymentSt->fetch(PDO::FETCH_ASSOC);
    if (!$payment) return null;

    $invoiceNumber = nf_invoice_number($paymentId);
    $invoiceSt = $pdo->prepare('SELECT * FROM nouru_payment_invoices WHERE payment_id = ? LIMIT 1');
    $invoiceSt->execute([$paymentId]);
    $existing = $invoiceSt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($existing && nf_s($existing['pdf_path']) !== '' && is_file(dirname(__DIR__) . '/' . ltrim((string)$existing['pdf_path'], '/'))) {
        return $existing;
    }

    $itemsSt = $pdo->prepare('SELECT product_name, quantity, unit_price, nom_boutique FROM tbl_order WHERE payment_id = ? ORDER BY id ASC');
    $itemsSt->execute([$paymentId]);
    $items = $itemsSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $lines = [
        'NOURU - Facture',
        'Facture: ' . $invoiceNumber,
        'Commande: ' . $paymentId,
        'Date: ' . (string)($payment['payment_date'] ?? date('Y-m-d H:i:s')),
        'Client: ' . nf_s($payment['customer_name'] ?? ''),
        'Email: ' . nf_s($payment['customer_email'] ?? ''),
        'Adresse: ' . nf_s($payment['shipping_address'] ?? ''),
        ' ',
        'Produits',
    ];
    foreach ($items as $item) {
        $lines[] = sprintf(
            '- %s x%d @ %s',
            nf_s($item['product_name'] ?? 'Produit'),
            (int)($item['quantity'] ?? 0),
            number_format((float)($item['unit_price'] ?? 0), 2, '.', ' ')
        );
    }
    $lines[] = ' ';
    $lines[] = 'Total: ' . number_format((float)($payment['paid_amount'] ?? 0), 2, '.', ' ') . ' CDF';
    $lines[] = 'Statut paiement: ' . nf_s($payment['payment_status'] ?? 'En attente');

    $pdf = nf_simple_pdf($lines);
    $invoiceDir = dirname(__DIR__) . '/storage/invoices';
    if (!is_dir($invoiceDir)) mkdir($invoiceDir, 0775, true);
    $filename = $invoiceNumber . '.pdf';
    $path = $invoiceDir . '/' . $filename;
    file_put_contents($path, $pdf);
    $relativePath = 'storage/invoices/' . $filename;
    $payload = [
        'invoice_number' => $invoiceNumber,
        'payment_id' => $paymentId,
        'customer_name' => (string)($payment['customer_name'] ?? ''),
        'items_count' => count($items),
        'total' => (float)($payment['paid_amount'] ?? 0),
    ];

    if ($existing) {
        $pdo->prepare('UPDATE nouru_payment_invoices SET invoice_number = ?, total_amount = ?, currency = ?, pdf_path = ?, payload_json = ? WHERE id = ?')
            ->execute([$invoiceNumber, (float)($payment['paid_amount'] ?? 0), 'CDF', $relativePath, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $existing['id']]);
        $invoiceSt->execute([$paymentId]);
        return $invoiceSt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $pdo->prepare('INSERT INTO nouru_payment_invoices (payment_id, invoice_number, currency, total_amount, pdf_path, payload_json) VALUES (?,?,?,?,?,?)')
        ->execute([$paymentId, $invoiceNumber, 'CDF', (float)($payment['paid_amount'] ?? 0), $relativePath, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    $invoiceSt->execute([$paymentId]);
    return $invoiceSt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function nf_reserve_product_stock(PDO $pdo, string $paymentId, int $customerId, array $item, string $expiresAt, array $metadata = []): void {
    nf_ensure_commerce_runtime_schema($pdo);
    $productId = (int)($item['product_id'] ?? 0);
    $qty = max(1, (int)($item['quantity'] ?? 0));
    if ($productId <= 0 || $qty <= 0) throw new RuntimeException('invalid_reservation_item');

    $existingSt = $pdo->prepare("SELECT id, status FROM nouru_order_reservations WHERE payment_id = ? AND product_id = ? AND order_line_id <=> ? LIMIT 1 FOR UPDATE");
    $existingSt->execute([$paymentId, $productId, $item['order_line_id'] ?? null]);
    $existing = $existingSt->fetch(PDO::FETCH_ASSOC);
    if ($existing && in_array((string)$existing['status'], ['reserved', 'consumed'], true)) return;

    $productSt = $pdo->prepare('SELECT p_id, p_name, p_qty FROM tbl_product WHERE p_id = ? LIMIT 1 FOR UPDATE');
    $productSt->execute([$productId]);
    $product = $productSt->fetch(PDO::FETCH_ASSOC);
    if (!$product) throw new RuntimeException('Produit introuvable pour la reservation.');
    if ((int)$product['p_qty'] < $qty) {
        throw new RuntimeException('Stock insuffisant pour ' . nf_s($product['p_name'] ?? 'ce produit'));
    }
    $pdo->prepare('UPDATE tbl_product SET p_qty = p_qty - ? WHERE p_id = ?')->execute([$qty, $productId]);
    $pdo->prepare('INSERT INTO nouru_order_reservations (payment_id, customer_id, boutique_id, order_line_id, product_id, reserved_qty, unit_price, currency, expires_at, metadata_json) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $paymentId,
            $customerId,
            (int)($item['boutique_id'] ?? 0) ?: null,
            $item['order_line_id'] ?? null,
            $productId,
            $qty,
            nf_money($item['unit_price'] ?? 0),
            strtoupper(nf_s($item['currency'] ?? 'CDF')) ?: 'CDF',
            $expiresAt,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
}

function nf_consume_product_reservations(PDO $pdo, string $paymentId): int {
    nf_ensure_commerce_runtime_schema($pdo);
    $st = $pdo->prepare("SELECT id FROM nouru_order_reservations WHERE payment_id = ? AND status = 'reserved' FOR UPDATE");
    $st->execute([$paymentId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if ($rows) {
        $pdo->prepare("UPDATE nouru_order_reservations SET status = 'consumed', consumed_at = NOW() WHERE payment_id = ? AND status = 'reserved'")->execute([$paymentId]);
    }
    return count($rows);
}

function nf_release_product_reservations(PDO $pdo, string $paymentId, string $reason, bool $includeConsumed = false, bool $markExpired = false): int {
    nf_ensure_commerce_runtime_schema($pdo);
    $statuses = $includeConsumed ? ['reserved', 'consumed'] : ['reserved'];
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $st = $pdo->prepare("SELECT * FROM nouru_order_reservations WHERE payment_id = ? AND status IN ($placeholders) FOR UPDATE");
    $st->execute(array_merge([$paymentId], $statuses));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $pdo->prepare('UPDATE tbl_product SET p_qty = p_qty + ? WHERE p_id = ?')->execute([(int)$row['reserved_qty'], (int)$row['product_id']]);
        $newStatus = $markExpired ? 'expired' : 'released';
        $pdo->prepare("UPDATE nouru_order_reservations SET status = ?, release_reason = ?, released_at = NOW() WHERE id = ? AND status IN ($placeholders)")
            ->execute(array_merge([$newStatus, $reason, $row['id']], $statuses));
    }
    return count($rows);
}

function nf_reserve_coupon(PDO $pdo, string $paymentId, int $customerId, int $couponId, float $discountAmount, string $expiresAt, array $metadata = []): void {
    nf_ensure_commerce_runtime_schema($pdo);
    $existingSt = $pdo->prepare("SELECT id, status FROM nouru_coupon_reservations WHERE payment_id = ? AND coupon_id = ? LIMIT 1 FOR UPDATE");
    $existingSt->execute([$paymentId, $couponId]);
    $existing = $existingSt->fetch(PDO::FETCH_ASSOC);
    if ($existing && in_array((string)$existing['status'], ['reserved', 'consumed'], true)) return;

    $couponSt = $pdo->prepare('SELECT * FROM tbl_coupons WHERE id = ? LIMIT 1 FOR UPDATE');
    $couponSt->execute([$couponId]);
    $coupon = $couponSt->fetch(PDO::FETCH_ASSOC);
    if (!$coupon) throw new RuntimeException('Coupon introuvable.');

    $globalLimit = (int)($coupon['usage_limit'] ?? 0);
    $counterCol = nf_coupon_counter_column($pdo);
    $usedCount = $counterCol !== '' ? (int)($coupon[$counterCol] ?? 0) : 0;
    if ($globalLimit > 0 && $usedCount >= $globalLimit) throw new RuntimeException('Ce coupon a atteint sa limite globale.');

    $perUserLimit = (int)($coupon['per_user_limit'] ?? 0);
    if ($perUserLimit > 0) {
        $usageCol = nf_coupon_usage_customer_column($pdo);
        $realUsages = 0;
        if ($usageCol !== '') {
            $usageSt = $pdo->prepare("SELECT COUNT(*) FROM tbl_coupon_usage WHERE coupon_id = ? AND `$usageCol` = ?");
            $usageSt->execute([$couponId, $customerId]);
            $realUsages = (int)$usageSt->fetchColumn();
        }
        $reservedSt = $pdo->prepare("SELECT COUNT(*) FROM nouru_coupon_reservations WHERE coupon_id = ? AND customer_id = ? AND status = 'reserved' AND expires_at > NOW()");
        $reservedSt->execute([$couponId, $customerId]);
        $reserved = (int)$reservedSt->fetchColumn();
        if (($realUsages + $reserved) >= $perUserLimit) {
            throw new RuntimeException('Vous avez deja utilise ce coupon au maximum autorise.');
        }
    }

    if ($counterCol !== '') {
        $pdo->prepare("UPDATE tbl_coupons SET `$counterCol` = COALESCE(`$counterCol`, 0) + 1 WHERE id = ?")->execute([$couponId]);
    }
    $pdo->prepare('INSERT INTO nouru_coupon_reservations (payment_id, coupon_id, customer_id, discount_amount, expires_at, metadata_json) VALUES (?,?,?,?,?,?)')
        ->execute([
            $paymentId,
            $couponId,
            $customerId,
            nf_money($discountAmount),
            $expiresAt,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
}

function nf_consume_coupon_reservations(PDO $pdo, string $paymentId): int {
    nf_ensure_commerce_runtime_schema($pdo);
    $st = $pdo->prepare("SELECT * FROM nouru_coupon_reservations WHERE payment_id = ? AND status = 'reserved' FOR UPDATE");
    $st->execute([$paymentId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $usageCol = nf_coupon_usage_customer_column($pdo);
    foreach ($rows as $row) {
        if ($usageCol !== '') {
            $exists = $pdo->prepare("SELECT 1 FROM tbl_coupon_usage WHERE coupon_id = ? AND `$usageCol` = ? AND order_id = ? LIMIT 1");
            $exists->execute([(int)$row['coupon_id'], (int)$row['customer_id'], (int)$paymentId]);
            if (!$exists->fetchColumn()) {
                $pdo->prepare("INSERT INTO tbl_coupon_usage (coupon_id, `$usageCol`, order_id, discount_applied) VALUES (?,?,?,?)")
                    ->execute([(int)$row['coupon_id'], (int)$row['customer_id'], (int)$paymentId, (float)$row['discount_amount']]);
            }
        }
    }
    if ($rows) {
        $pdo->prepare("UPDATE nouru_coupon_reservations SET status = 'consumed', consumed_at = NOW() WHERE payment_id = ? AND status = 'reserved'")->execute([$paymentId]);
    }
    return count($rows);
}

function nf_reserve_loyalty_points(PDO $pdo, string $paymentId, int $customerId, int $boutiqueId, int $points, float $discountAmount, string $expiresAt, array $metadata = []): void {
    nf_ensure_commerce_runtime_schema($pdo);
    if ($customerId <= 0 || $boutiqueId <= 0 || $points <= 0) return;

    $existingSt = $pdo->prepare("SELECT id, status FROM nouru_loyalty_point_reservations WHERE payment_id = ? AND boutique_id = ? LIMIT 1 FOR UPDATE");
    $existingSt->execute([$paymentId, $boutiqueId]);
    $existing = $existingSt->fetch(PDO::FETCH_ASSOC);
    if ($existing && in_array((string)$existing['status'], ['reserved', 'consumed'], true)) return;

    $table = nf_loyalty_points_table($pdo);
    $customerCol = nf_loyalty_customer_column($pdo, $table);
    $boutiqueCol = nf_loyalty_boutique_column($pdo, $table);
    $balanceCol = nf_loyalty_balance_column($pdo, $table);
    if ($table === '' || $customerCol === '' || $boutiqueCol === '' || $balanceCol === '') {
        throw new RuntimeException('Programme de fidelite indisponible.');
    }

    $select = $pdo->prepare("SELECT * FROM `$table` WHERE `$customerCol` = ? AND `$boutiqueCol` = ? LIMIT 1 FOR UPDATE");
    $select->execute([$customerId, $boutiqueId]);
    $row = $select->fetch(PDO::FETCH_ASSOC);
    $balance = $row ? max(0, (int)($row[$balanceCol] ?? 0)) : 0;
    if ($balance < $points) {
        throw new RuntimeException('Points de fidelite insuffisants.');
    }

    $spentCol = nf_table_column_exists($pdo, $table, 'points_spent') ? 'points_spent' : '';
    $sql = "UPDATE `$table` SET `$balanceCol` = `$balanceCol` - ?";
    if ($spentCol !== '') $sql .= ", `$spentCol` = COALESCE(`$spentCol`,0) + ?";
    $sql .= " WHERE `$customerCol` = ? AND `$boutiqueCol` = ?";
    $params = $spentCol !== '' ? [$points, $points, $customerId, $boutiqueId] : [$points, $customerId, $boutiqueId];
    $pdo->prepare($sql)->execute($params);

    $pdo->prepare('INSERT INTO nouru_loyalty_point_reservations (payment_id, customer_id, boutique_id, reserved_points, discount_amount, expires_at, metadata_json) VALUES (?,?,?,?,?,?,?)')
        ->execute([
            $paymentId,
            $customerId,
            $boutiqueId,
            $points,
            nf_money($discountAmount),
            $expiresAt,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
}

function nf_consume_loyalty_point_reservations(PDO $pdo, string $paymentId): int {
    nf_ensure_commerce_runtime_schema($pdo);
    $st = $pdo->prepare("SELECT * FROM nouru_loyalty_point_reservations WHERE payment_id = ? AND status = 'reserved' FOR UPDATE");
    $st->execute([$paymentId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        if (nf_table_exists($pdo, 'tbl_loyalty_transactions')) {
            try {
                $pdo->prepare("INSERT INTO tbl_loyalty_transactions (customer_id,boutique_id,order_id,transaction_type,points,description,created_at) VALUES (?, ?, ?, 'spend', ?, ?, NOW())")
                    ->execute([(int)$row['customer_id'], (int)$row['boutique_id'], (int)$paymentId, (int)$row['reserved_points'], 'Points utilises commande ' . $paymentId]);
            } catch (Throwable $e) {
                error_log('loyalty consume transaction log: ' . $e->getMessage());
            }
        }
    }
    if ($rows) {
        $pdo->prepare("UPDATE nouru_loyalty_point_reservations SET status = 'consumed', consumed_at = NOW() WHERE payment_id = ? AND status = 'reserved'")->execute([$paymentId]);
    }
    return count($rows);
}

function nf_release_loyalty_point_reservations(PDO $pdo, string $paymentId, string $reason, bool $includeConsumed = false, bool $markExpired = false): int {
    nf_ensure_commerce_runtime_schema($pdo);
    $statuses = $includeConsumed ? ['reserved', 'consumed'] : ['reserved'];
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $st = $pdo->prepare("SELECT * FROM nouru_loyalty_point_reservations WHERE payment_id = ? AND status IN ($placeholders) FOR UPDATE");
    $st->execute(array_merge([$paymentId], $statuses));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $table = nf_loyalty_points_table($pdo);
        $customerCol = nf_loyalty_customer_column($pdo, $table);
        $boutiqueCol = nf_loyalty_boutique_column($pdo, $table);
        $balanceCol = nf_loyalty_balance_column($pdo, $table);
        $spentCol = nf_table_column_exists($pdo, $table, 'points_spent') ? 'points_spent' : '';
        if ($table !== '' && $customerCol !== '' && $boutiqueCol !== '' && $balanceCol !== '') {
            $sql = "UPDATE `$table` SET `$balanceCol` = COALESCE(`$balanceCol`,0) + ?";
            if ($spentCol !== '') $sql .= ", `$spentCol` = GREATEST(0, COALESCE(`$spentCol`,0) - ?)";
            $sql .= " WHERE `$customerCol` = ? AND `$boutiqueCol` = ?";
            $params = $spentCol !== '' ? [(int)$row['reserved_points'], (int)$row['reserved_points'], (int)$row['customer_id'], (int)$row['boutique_id']] : [(int)$row['reserved_points'], (int)$row['customer_id'], (int)$row['boutique_id']];
            $pdo->prepare($sql)->execute($params);
        }
        $newStatus = $markExpired ? 'expired' : 'released';
        $pdo->prepare("UPDATE nouru_loyalty_point_reservations SET status = ?, release_reason = ?, released_at = NOW() WHERE id = ? AND status IN ($placeholders)")
            ->execute(array_merge([$newStatus, $reason, $row['id']], $statuses));
    }
    return count($rows);
}

function nf_release_coupon_reservations(PDO $pdo, string $paymentId, string $reason, bool $includeConsumed = false, bool $markExpired = false): int {
    nf_ensure_commerce_runtime_schema($pdo);
    $statuses = $includeConsumed ? ['reserved', 'consumed'] : ['reserved'];
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $st = $pdo->prepare("SELECT * FROM nouru_coupon_reservations WHERE payment_id = ? AND status IN ($placeholders) FOR UPDATE");
    $st->execute(array_merge([$paymentId], $statuses));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $counterCol = nf_coupon_counter_column($pdo);
    $usageCol = nf_coupon_usage_customer_column($pdo);
    foreach ($rows as $row) {
        if ($counterCol !== '') {
            $pdo->prepare("UPDATE tbl_coupons SET `$counterCol` = GREATEST(0, COALESCE(`$counterCol`, 0) - 1) WHERE id = ?")->execute([(int)$row['coupon_id']]);
        }
        if ($usageCol !== '') {
            $pdo->prepare("DELETE FROM tbl_coupon_usage WHERE coupon_id = ? AND `$usageCol` = ? AND order_id = ?")
                ->execute([(int)$row['coupon_id'], (int)$row['customer_id'], (int)$paymentId]);
        }
        $newStatus = $markExpired ? 'expired' : 'released';
        $pdo->prepare("UPDATE nouru_coupon_reservations SET status = ?, release_reason = ?, released_at = NOW() WHERE id = ? AND status IN ($placeholders)")
            ->execute(array_merge([$newStatus, $reason, $row['id']], $statuses));
    }
    return count($rows);
}

function nf_finalize_checkout_resources(PDO $pdo, string $paymentId): array {
    $stock = nf_consume_product_reservations($pdo, $paymentId);
    $coupons = nf_consume_coupon_reservations($pdo, $paymentId);
    $loyalty = nf_consume_loyalty_point_reservations($pdo, $paymentId);
    $invoice = nf_generate_basic_invoice($pdo, $paymentId);
    return ['stock_reservations' => $stock, 'coupon_reservations' => $coupons, 'loyalty_reservations' => $loyalty, 'invoice' => $invoice];
}

function nf_release_checkout_resources(PDO $pdo, string $paymentId, string $reason, bool $includeConsumed = false, bool $markExpired = false): array {
    $stock = nf_release_product_reservations($pdo, $paymentId, $reason, $includeConsumed, $markExpired);
    $coupons = nf_release_coupon_reservations($pdo, $paymentId, $reason, $includeConsumed, $markExpired);
    $loyalty = nf_release_loyalty_point_reservations($pdo, $paymentId, $reason, $includeConsumed, $markExpired);
    return ['stock_reservations' => $stock, 'coupon_reservations' => $coupons, 'loyalty_reservations' => $loyalty];
}

function nf_expire_unpaid_orders(PDO $pdo): array {
    nf_ensure_commerce_runtime_schema($pdo);
    $st = $pdo->query("
        SELECT DISTINCT r.payment_id
        FROM nouru_order_reservations r
        LEFT JOIN tbl_payment p ON p.payment_id = r.payment_id
        WHERE r.status = 'reserved'
          AND r.expires_at <= NOW()
          AND (p.payment_status IS NULL OR p.payment_status NOT IN ('PayÃ©','Payee','Completed','TerminÃ©e','Terminee'))
    ");
    $paymentIds = array_values(array_filter(array_map('strval', $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [])));
    $result = ['expired_orders' => 0, 'released_stock' => 0, 'released_coupons' => 0, 'reversed_commissions' => 0];
    foreach ($paymentIds as $paymentId) {
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $released = nf_release_checkout_resources($pdo, $paymentId, 'Commande expiree non payee.', false, true);
            if (nf_table_exists($pdo, 'nouru_affiliate_commissions')) {
                $result['reversed_commissions'] += nf_reverse_commissions($pdo, $paymentId, 'Commande expiree non payee.');
            }
            $pdo->prepare("UPDATE tbl_payment SET payment_status = 'ExpirÃ©e', shipping_status = 'ExpirÃ©e' WHERE payment_id = ? AND payment_status NOT IN ('PayÃ©','Payee','Completed')")->execute([$paymentId]);
            $pdo->prepare("UPDATE tbl_payment_boutique SET payment_status = 'ExpirÃ©e', shipping_status = 'ExpirÃ©e' WHERE payment_id = ? AND payment_status NOT IN ('PayÃ©','Payee','Completed')")->execute([$paymentId]);
            if (nf_table_exists($pdo, 'nouru_payment_intents')) {
                $pdo->prepare("UPDATE nouru_payment_intents SET status = 'expired', last_status_at = NOW() WHERE payment_id = ? AND status IN ('created','pending')")->execute([$paymentId]);
            }
            if ($ownsTransaction) $pdo->commit();
            $result['expired_orders']++;
            $result['released_stock'] += (int)$released['stock_reservations'];
            $result['released_coupons'] += (int)$released['coupon_reservations'];
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    return $result;
}

function nf_ip_hash(): string {
    $ip = nf_s($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $first = trim(explode(',', $ip)[0] ?? 'unknown');
    return hash('sha256', $first . '|' . nf_s(getenv('NOURU_SECURITY_PEPPER') ?: 'nouru-local'));
}

function nf_session_key(): string {
    $sid = session_id();
    if ($sid === '') $sid = nf_s($_SERVER['HTTP_X_DEVICE_ID'] ?? 'anonymous');
    return substr(hash('sha256', $sid . '|' . nf_ip_hash()), 0, 128);
}

function nf_audit(PDO $pdo, ?int $actorId, string $action, string $entityType, ?string $entityId = null, array $details = []): void {
    try {
        $st = $pdo->prepare('INSERT INTO nouru_finance_audit_log (actor_cust_id, action, entity_type, entity_id, ip_hash, details_json) VALUES (?,?,?,?,?,?)');
        $st->execute([$actorId ?: null, $action, $entityType, $entityId, nf_ip_hash(), $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]);
    } catch (Throwable $e) {
        error_log('NOURU finance audit: ' . $e->getMessage());
    }
}

function nf_public_app_url(): string {
    $configured = rtrim(nf_s(getenv('NOURU_PUBLIC_APP_URL')), '/');
    if ($configured !== '') return $configured;
    return 'http://localhost:8081';
}

// ─── Affiliation : activation / désactivation par l'utilisateur ──────────────
// `user_disabled` est distinct de `status` : une suspension décidée par l'équipe ne peut pas être levée par le client.
function nf_affiliate_user_flag_ready(PDO $pdo): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        if (!nf_table_exists($pdo, 'nouru_affiliate_profiles')) return $ready = false;
        if (!nf_table_column_exists($pdo, 'nouru_affiliate_profiles', 'user_disabled')) {
            $pdo->exec('ALTER TABLE nouru_affiliate_profiles ADD COLUMN user_disabled TINYINT(1) NOT NULL DEFAULT 0');
        }
        return $ready = true;
    } catch (Throwable $e) {
        error_log('affiliate user flag: ' . $e->getMessage());
        return $ready = false;
    }
}

function nf_affiliate_user_enabled(?array $profile): bool {
    return $profile !== null && (int)($profile['user_disabled'] ?? 0) !== 1 && (string)($profile['status'] ?? 'active') === 'active';
}

function nf_set_affiliate_user_enabled(PDO $pdo, int $custId, bool $enabled): bool {
    if (!nf_affiliate_user_flag_ready($pdo)) return false;
    $pdo->prepare('UPDATE nouru_affiliate_profiles SET user_disabled = ? WHERE cust_id = ?')->execute([$enabled ? 0 : 1, $custId]);
    nf_audit($pdo, $custId, $enabled ? 'affiliate.enable' : 'affiliate.disable', 'affiliate_profile', (string)$custId);
    return true;
}

function nf_find_affiliate_by_code(PDO $pdo, string $code): ?array {
    $code = strtoupper(preg_replace('/[^A-Z0-9_-]/', '', $code));
    if ($code === '') return null;
    $notDisabled = nf_affiliate_user_flag_ready($pdo) ? ' AND user_disabled = 0' : '';
    $st = $pdo->prepare("SELECT * FROM nouru_affiliate_profiles WHERE affiliate_code = ? AND status = 'active'" . $notDisabled . " LIMIT 1");
    $st->execute([$code]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function nf_affiliate_profile(PDO $pdo, int $custId): ?array {
    $st = $pdo->prepare('SELECT * FROM nouru_affiliate_profiles WHERE cust_id = ? LIMIT 1');
    $st->execute([$custId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function nf_generate_affiliate_code(PDO $pdo, int $custId): string {
    for ($i = 0; $i < 10; $i++) {
        $code = 'AFF' . strtoupper(base_convert((string)$custId, 10, 36)) . strtoupper(bin2hex(random_bytes(2)));
        $st = $pdo->prepare('SELECT 1 FROM nouru_affiliate_profiles WHERE affiliate_code = ? LIMIT 1');
        $st->execute([$code]);
        if (!$st->fetchColumn()) return $code;
    }
    throw new RuntimeException('affiliate_code_generation_failed');
}

function nf_activate_affiliate(PDO $pdo, int $custId): array {
    $existing = nf_affiliate_profile($pdo, $custId);
    if ($existing) return $existing;
    $code = nf_generate_affiliate_code($pdo, $custId);
    $st = $pdo->prepare("INSERT INTO nouru_affiliate_profiles (cust_id, affiliate_code, level, status) VALUES (?, ?, 'affiliate', 'active')");
    $st->execute([$custId, $code]);
    nf_audit($pdo, $custId, 'affiliate.activate', 'affiliate_profile', (string)$pdo->lastInsertId());
    return nf_affiliate_profile($pdo, $custId) ?: [];
}

function nf_wallet(PDO $pdo, int $custId, string $currency = 'CDF', bool $lock = false): array {
    $currency = strtoupper(nf_s($currency) ?: 'CDF');
    $pdo->prepare('INSERT IGNORE INTO nouru_wallets (cust_id, currency) VALUES (?, ?)')->execute([$custId, $currency]);
    $sql = 'SELECT * FROM nouru_wallets WHERE cust_id = ? AND currency = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : '');
    $st = $pdo->prepare($sql);
    $st->execute([$custId, $currency]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new RuntimeException('wallet_unavailable');
    return $row;
}

// ─── Wallet : activation / désactivation par l'utilisateur ───────────────────
// Le drapeau `user_disabled` bloque seulement les débits décidés par le client (paiement, retrait).
// Les crédits (commissions, remboursements) restent possibles, contrairement au verrou `locked`.
function nf_wallet_user_flag_ready(PDO $pdo): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        if (!nf_table_exists($pdo, 'nouru_wallets')) return $ready = false;
        if (!nf_table_column_exists($pdo, 'nouru_wallets', 'user_disabled')) {
            $pdo->exec('ALTER TABLE nouru_wallets ADD COLUMN user_disabled TINYINT(1) NOT NULL DEFAULT 0');
        }
        return $ready = true;
    } catch (Throwable $e) {
        error_log('wallet user flag: ' . $e->getMessage());
        return $ready = false;
    }
}

function nf_wallet_user_enabled(PDO $pdo, int $custId): bool {
    if ($custId <= 0 || !nf_wallet_user_flag_ready($pdo)) return true;
    $st = $pdo->prepare('SELECT MAX(user_disabled) FROM nouru_wallets WHERE cust_id = ?');
    $st->execute([$custId]);
    return (int)($st->fetchColumn() ?: 0) !== 1;
}

function nf_set_wallet_user_enabled(PDO $pdo, int $custId, bool $enabled): bool {
    if (!nf_wallet_user_flag_ready($pdo)) return false;
    nf_wallet($pdo, $custId, 'CDF');
    $pdo->prepare('UPDATE nouru_wallets SET user_disabled = ? WHERE cust_id = ?')->execute([$enabled ? 0 : 1, $custId]);
    nf_audit($pdo, $custId, $enabled ? 'wallet.enable' : 'wallet.disable', 'wallet', (string)$custId);
    return true;
}
function nf_wallet_post(PDO $pdo, int $custId, string $currency, string $type, string $status, float $availableDelta, float $pendingDelta, string $referenceType, string $referenceId, string $idempotencyKey, string $description = '', array $metadata = []): array {
    $existing = $pdo->prepare('SELECT * FROM nouru_wallet_transactions WHERE idempotency_key = ? LIMIT 1');
    $existing->execute([$idempotencyKey]);
    $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
    if ($existingRow) return $existingRow;

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $wallet = nf_wallet($pdo, $custId, $currency, true);
        if ((int)$wallet['locked'] === 1) throw new RuntimeException('wallet_locked');
        $availableAfter = round((float)$wallet['available_balance'] + $availableDelta, 2);
        $pendingAfter = round((float)$wallet['pending_balance'] + $pendingDelta, 2);
        if ($availableAfter < -0.001 || $pendingAfter < -0.001) throw new RuntimeException('wallet_insufficient_balance');
        $lifetime = (float)$wallet['lifetime_credit'] + max(0, $availableDelta);
        $pdo->prepare('UPDATE nouru_wallets SET available_balance = ?, pending_balance = ?, lifetime_credit = ? WHERE id = ?')
            ->execute([$availableAfter, $pendingAfter, $lifetime, $wallet['id']]);
        $st = $pdo->prepare('INSERT INTO nouru_wallet_transactions (wallet_id, cust_id, transaction_type, status, available_delta, pending_delta, available_balance_after, pending_balance_after, currency, reference_type, reference_id, idempotency_key, description, metadata_json) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $wallet['id'], $custId, $type, $status, $availableDelta, $pendingDelta,
            $availableAfter, $pendingAfter, strtoupper($currency), $referenceType, $referenceId,
            $idempotencyKey, $description ?: null,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
        $id = (int)$pdo->lastInsertId();
        if ($ownsTransaction) $pdo->commit();
        return ['id' => $id, 'available_balance_after' => $availableAfter, 'pending_balance_after' => $pendingAfter];
    } catch (Throwable $e) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function nf_product_boutique(PDO $pdo, int $productId): ?array {
    $st = $pdo->prepare('SELECT p.p_id, p.p_name, p.p_current_price, b.id AS boutique_id, b.id_proprietaire, b.nom_boutique FROM tbl_product p LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique WHERE p.p_id = ? LIMIT 1');
    $st->execute([$productId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function nf_commission_config(PDO $pdo, int $affiliateCustId, int $boutiqueId, int $productId): array {
    $member = $pdo->prepare("SELECT role, status, commission_rate, custom_commission_rate FROM nouru_affiliate_shop_memberships WHERE affiliate_cust_id = ? AND boutique_id = ? LIMIT 1");
    $member->execute([$affiliateCustId, $boutiqueId]);
    $membership = $member->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$membership || ($membership['status'] ?? '') !== 'active') {
        return ['enabled' => false, 'type' => 'percent', 'value' => 0.0, 'role' => 'affiliate'];
    }

    $st = $pdo->prepare('SELECT commission_type, standard_commission, ambassador_commission, commission_rate, active FROM nouru_affiliate_product_rates WHERE boutique_id = ? AND product_id = ? LIMIT 1');
    $st->execute([$boutiqueId, $productId]);
    $product = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$product || (int)($product['active'] ?? 0) !== 1) {
        return ['enabled' => false, 'type' => 'percent', 'value' => 0.0, 'role' => (string)($membership['role'] ?? 'affiliate')];
    }

    $role = ($membership['role'] ?? '') === 'ambassador' ? 'ambassador' : 'affiliate';
    $type = ($product['commission_type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
    $productValue = $role === 'ambassador'
        ? (float)($product['ambassador_commission'] ?? $product['commission_rate'] ?? 0)
        : (float)($product['standard_commission'] ?? $product['commission_rate'] ?? 0);
    $customMemberRate = $membership['custom_commission_rate'] ?? null;
    $value = $customMemberRate !== null && (float)$customMemberRate > 0 ? (float)$customMemberRate : $productValue;
    if ($type === 'percent') $value = min(80, max(0, $value));
    else $value = max(0, $value);
    return ['enabled' => $value > 0, 'type' => $type, 'value' => $value, 'role' => $role];
}

function nf_commission_rate(PDO $pdo, int $affiliateCustId, int $boutiqueId, int $productId): float {
    $config = nf_commission_config($pdo, $affiliateCustId, $boutiqueId, $productId);
    return (float)($config['value'] ?? 0);
}

function nf_create_pending_commission(PDO $pdo, string $paymentId, int $buyerId, string $affiliateCode, int $boutiqueId, int $productId, ?int $orderId, float $orderAmount, string $currency = 'CDF', string $source = 'link', ?int $couponId = null): ?array {
    $affiliate = nf_find_affiliate_by_code($pdo, $affiliateCode);
    if (!$affiliate) return null;
    $affiliateCustId = (int)$affiliate['cust_id'];
    if ($affiliateCustId === $buyerId) return null;
    $owner = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
    $owner->execute([$boutiqueId]);
    if ((int)$owner->fetchColumn() === $affiliateCustId) return null;
    $commissionConfig = nf_commission_config($pdo, $affiliateCustId, $boutiqueId, $productId);
    // Code ambassadeur d'un live : le taux choisi par le vendeur pour ce live s'applique (plafonné à 30 %),
    // uniquement si le code appartient bien à cet ambassadeur et à cette boutique.
    if ($couponId && nf_table_exists($pdo, 'nouru_coupon_extensions')) {
        $ext = $pdo->prepare('SELECT e.affiliate_cust_id, e.live_id, e.affiliate_commission_rate, c.boutique_id FROM nouru_coupon_extensions e JOIN tbl_coupons c ON c.id = e.coupon_id WHERE e.coupon_id = ? LIMIT 1');
        $ext->execute([$couponId]);
        $liveCoupon = $ext->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($liveCoupon && (int)$liveCoupon['live_id'] > 0 && (int)$liveCoupon['affiliate_cust_id'] === $affiliateCustId
            && (int)$liveCoupon['boutique_id'] === $boutiqueId && (float)$liveCoupon['affiliate_commission_rate'] > 0) {
            $commissionConfig = ['enabled' => true, 'type' => 'percent', 'value' => min(30.0, (float)$liveCoupon['affiliate_commission_rate']), 'role' => 'ambassador'];
        }
    }
    if (!($commissionConfig['enabled'] ?? false)) return null;
    $rate = (float)($commissionConfig['value'] ?? 0);
    $commissionType = (string)($commissionConfig['type'] ?? 'percent');
    $amount = $commissionType === 'fixed'
        ? round(min($orderAmount, $rate), 2)
        : round($orderAmount * ($rate / 100), 2);
    if ($amount <= 0) return null;

    $pdo->prepare("INSERT IGNORE INTO nouru_affiliate_shop_memberships (affiliate_cust_id, boutique_id, role, status, commission_rate) VALUES (?,?,'affiliate','active',?)")
        ->execute([$affiliateCustId, $boutiqueId, $rate]);

    $st = $pdo->prepare("INSERT IGNORE INTO nouru_affiliate_commissions (affiliate_cust_id, boutique_id, product_id, order_id, payment_id, coupon_id, source, commission_type, commission_value, order_amount, commission_rate, commission_amount, currency, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')");
    $st->execute([$affiliateCustId, $boutiqueId, $productId ?: null, $orderId, $paymentId, $couponId, $source, $commissionType, $rate, $orderAmount, $rate, $amount, strtoupper($currency)]);
    if ($st->rowCount() === 0) return null;
    $commissionId = (int)$pdo->lastInsertId();
    nf_wallet_post($pdo, $affiliateCustId, $currency, 'affiliate_commission', 'pending', 0, $amount, 'affiliate_commission', (string)$commissionId, 'commission:pending:' . $commissionId, 'Commission en attente de livraison', ['payment_id' => $paymentId]);
    $pdo->prepare('UPDATE nouru_affiliate_profiles SET total_sales = total_sales + 1, total_revenue = total_revenue + ? WHERE cust_id = ?')->execute([$orderAmount, $affiliateCustId]);
    nf_audit($pdo, $buyerId, 'commission.pending', 'affiliate_commission', (string)$commissionId, ['affiliate_cust_id' => $affiliateCustId, 'amount' => $amount]);
    nf_realtime_publish('affiliate:commission_pending', ['commission_id' => $commissionId, 'payment_id' => $paymentId, 'amount' => $amount, 'currency' => strtoupper($currency)], ['user:' . $affiliateCustId, 'boutique:' . $boutiqueId]);
    nf_realtime_publish('wallet:updated', ['reason' => 'affiliate_commission_pending'], ['user:' . $affiliateCustId]);
    return ['id' => $commissionId, 'affiliate_cust_id' => $affiliateCustId, 'amount' => $amount, 'rate' => $rate];
}

function nf_settle_commissions(PDO $pdo, string $paymentId): int {
    $st = $pdo->prepare("SELECT * FROM nouru_affiliate_commissions WHERE payment_id = ? AND status = 'pending' FOR UPDATE");
    $st->execute([$paymentId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $amount = (float)$row['commission_amount'];
        nf_wallet_post($pdo, (int)$row['affiliate_cust_id'], (string)$row['currency'], 'affiliate_commission', 'available', $amount, -$amount, 'affiliate_commission', (string)$id, 'commission:settle:' . $id, 'Commission validee apres livraison', ['payment_id' => $paymentId]);
        $pdo->prepare("UPDATE nouru_affiliate_commissions SET status = 'available', available_at = NOW() WHERE id = ? AND status = 'pending'")->execute([$id]);
        nf_realtime_publish('wallet:updated', ['reason' => 'affiliate_commission_available', 'commission_id' => $id], ['user:' . (int)$row['affiliate_cust_id']]);
    }
    return count($rows);
}

function nf_reverse_commissions(PDO $pdo, string $paymentId, string $reason): int {
    $st = $pdo->prepare("SELECT * FROM nouru_affiliate_commissions WHERE payment_id = ? AND status IN ('pending','available') FOR UPDATE");
    $st->execute([$paymentId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $amount = (float)$row['commission_amount'];
        $availableDelta = $row['status'] === 'available' ? -$amount : 0;
        $pendingDelta = $row['status'] === 'pending' ? -$amount : 0;
        nf_wallet_post($pdo, (int)$row['affiliate_cust_id'], (string)$row['currency'], 'affiliate_commission', 'reversed', $availableDelta, $pendingDelta, 'affiliate_commission', (string)$id, 'commission:reverse:' . $id, 'Commission annulee', ['payment_id' => $paymentId, 'reason' => $reason]);
        $pdo->prepare("UPDATE nouru_affiliate_commissions SET status = 'reversed', reversed_at = NOW(), reversal_reason = ? WHERE id = ?")->execute([$reason, $id]);
    }
    return count($rows);
}

function nf_realtime_publish(string $event, array $payload, array $rooms): void {
    $url = nf_s(getenv('NOURU_REALTIME_PUBLISH_URL'));
    $secret = nf_s(getenv('NOURU_REALTIME_INTERNAL_SECRET'));
    if ($url === '' || $secret === '' || !function_exists('curl_init')) return;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT_MS => 1200,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Nouru-Realtime-Secret: ' . $secret],
        CURLOPT_POSTFIELDS => json_encode(['event' => $event, 'payload' => $payload, 'rooms' => $rooms], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    curl_exec($ch);
    curl_close($ch);
}

function nf_store_pickup_secret(): string {
    $secret = nf_s(getenv('NOURU_PICKUP_SECRET'));
    if ($secret === '') $secret = nf_s(getenv('NOURU_JWT_SECRET'));
    if ($secret === '') $secret = nf_s(getenv('NOURU_SECURITY_PEPPER'));
    return $secret !== '' ? $secret : 'nouru-local-pickup-secret-change-me';
}

function nf_store_pickup_hash(string $value): string {
    return hash_hmac('sha256', $value, nf_store_pickup_secret());
}

function nf_store_pickup_key(): string {
    return hash('sha256', nf_store_pickup_secret(), true);
}

function nf_store_pickup_encrypt(string $value): string {
    if ($value === '' || !function_exists('openssl_encrypt')) return $value;
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($value, 'AES-256-CBC', nf_store_pickup_key(), OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) return $value;
    return base64_encode($iv . $cipher);
}

function nf_store_pickup_decrypt(?string $cipherText): string {
    $cipherText = nf_s($cipherText);
    if ($cipherText === '' || !function_exists('openssl_decrypt')) return $cipherText;
    $raw = base64_decode($cipherText, true);
    if (!is_string($raw) || strlen($raw) <= 16) return '';
    $iv = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', nf_store_pickup_key(), OPENSSL_RAW_DATA, $iv);
    return is_string($plain) ? $plain : '';
}

function nf_store_pickup_code(): string {
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function nf_store_pickup_store(PDO $pdo, int $boutiqueId): array {
    if ($boutiqueId <= 0) return ['name' => 'Boutique NOURU', 'address' => '', 'phone' => ''];
    $cols = ['b.id', 'b.nom_boutique'];
    foreach (['adresse_boutique','adresse','address','telephone','phone','boutique_phone','ville','city','commune','country'] as $col) {
        if (nf_table_column_exists($pdo, 'tbl_boutiques', $col)) $cols[] = 'b.`' . $col . '`';
    }
    $st = $pdo->prepare('SELECT ' . implode(', ', $cols) . ' FROM tbl_boutiques b WHERE b.id = ? LIMIT 1');
    $st->execute([$boutiqueId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $addressParts = [];
    foreach (['adresse_boutique','adresse','address','commune','ville','city','country'] as $field) {
        $value = nf_s($row[$field] ?? '');
        if ($value !== '') $addressParts[] = $value;
    }
    return [
        'name' => nf_s($row['nom_boutique'] ?? '') ?: 'Boutique NOURU',
        'address' => implode(', ', array_values(array_unique($addressParts))),
        'phone' => nf_s($row['telephone'] ?? $row['phone'] ?? $row['boutique_phone'] ?? ''),
    ];
}

/**
 * Message affiché quand une boutique scanne le QR d'une AUTRE boutique : la commande ne peut être
 * remise que par la boutique où elle a été passée.
 */
function nf_wrong_shop_message(PDO $pdo, int $ownerBoutiqueId, string $kind = 'retrait'): string {
    $name = '';
    if ($ownerBoutiqueId > 0) {
        $st = $pdo->prepare('SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1');
        $st->execute([$ownerBoutiqueId]);
        $name = trim((string)($st->fetchColumn() ?: ''));
    }
    $what = $kind === 'livraison' ? 'Ce bon de remise' : 'Ce ticket de retrait';
    return $what . ' appartient à ' . ($name !== '' ? 'la boutique « ' . $name . ' »' : 'une autre boutique')
        . '. Seule cette boutique peut remettre la commande : invitez le client à s\'y adresser.';
}

function nf_store_pickup_payload(array $pickup, string $token = '', string $code = ''): array {
    $token = $token !== '' ? $token : nf_store_pickup_decrypt($pickup['token_cipher'] ?? '');
    $code = $code !== '' ? $code : nf_store_pickup_decrypt($pickup['code_cipher'] ?? '');
    $qrPayload = json_encode([
        'type' => 'NOURU_STORE_PICKUP',
        'payment_id' => (string)($pickup['payment_id'] ?? ''),
        'boutique_id' => (int)($pickup['boutique_id'] ?? 0),
        'public_id' => (string)($pickup['public_id'] ?? ''),
        'token' => $token,
        'expires_at' => (string)($pickup['expires_at'] ?? ''),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return [
        'id' => (int)($pickup['id'] ?? 0),
        'payment_id' => (string)($pickup['payment_id'] ?? ''),
        'boutique_id' => (int)($pickup['boutique_id'] ?? 0),
        'public_id' => (string)($pickup['public_id'] ?? ''),
        'status' => (string)($pickup['status'] ?? ''),
        'code' => $code,
        'qr_payload' => $qrPayload,
        'expires_at' => (string)($pickup['expires_at'] ?? ''),
        'ready_at' => (string)($pickup['ready_at'] ?? ''),
        'arrived_at' => (string)($pickup['arrived_at'] ?? ''),
        'confirmed_at' => (string)($pickup['confirmed_at'] ?? ''),
        'store' => [
            'name' => (string)($pickup['store_name'] ?? ''),
            'address' => (string)($pickup['store_address'] ?? ''),
            'phone' => (string)($pickup['store_phone'] ?? ''),
        ],
    ];
}

function nf_store_pickup_event(PDO $pdo, int $pickupId, string $paymentId, int $boutiqueId, ?int $actorId, string $eventType, array $details = []): void {
    if (!nf_table_exists($pdo, 'nouru_store_pickup_events')) return;
    $st = $pdo->prepare('INSERT INTO nouru_store_pickup_events (pickup_id, payment_id, boutique_id, actor_cust_id, event_type, details_json) VALUES (?,?,?,?,?,?)');
    $st->execute([$pickupId, $paymentId, $boutiqueId, $actorId ?: null, $eventType, $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]);
}

function nf_create_store_pickup(PDO $pdo, string $paymentId, int $customerId, int $boutiqueId, string $status = 'ready', array $meta = []): array {
    if (!nf_table_exists($pdo, 'nouru_store_pickups')) throw new RuntimeException('Migration retrait boutique requise.');
    $existingSt = $pdo->prepare('SELECT * FROM nouru_store_pickups WHERE payment_id = ? AND boutique_id = ? LIMIT 1 FOR UPDATE');
    $existingSt->execute([$paymentId, $boutiqueId]);
    $existing = $existingSt->fetch(PDO::FETCH_ASSOC);
    if ($existing) return nf_store_pickup_payload($existing);

    $token = bin2hex(random_bytes(24));
    $code = nf_store_pickup_code();
    $publicId = 'PU' . strtoupper(base_convert((string)time(), 10, 36)) . strtoupper(bin2hex(random_bytes(3)));
    $expiresAt = date('Y-m-d H:i:s', time() + (int)(getenv('NOURU_PICKUP_TTL_SECONDS') ?: 172800));
    $store = nf_store_pickup_store($pdo, $boutiqueId);
    $payload = [
        'payment_id' => $paymentId,
        'customer_id' => $customerId,
        'boutique_id' => $boutiqueId,
        'public_id' => $publicId,
        'created_from' => $meta['created_from'] ?? 'checkout',
    ];
    $readyAt = in_array($status, ['paid','ready'], true) ? date('Y-m-d H:i:s') : null;
    $st = $pdo->prepare('INSERT INTO nouru_store_pickups (payment_id, customer_id, boutique_id, status, public_id, token_hash, code_hash, token_cipher, code_cipher, expires_at, ready_at, store_name, store_address, store_phone, payload_json) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([
        $paymentId,
        $customerId,
        $boutiqueId,
        $status,
        $publicId,
        nf_store_pickup_hash($token),
        nf_store_pickup_hash($code),
        nf_store_pickup_encrypt($token),
        nf_store_pickup_encrypt($code),
        $expiresAt,
        $readyAt,
        $store['name'],
        $store['address'],
        $store['phone'],
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $id = (int)$pdo->lastInsertId();
    if (nf_table_column_exists($pdo, 'tbl_payment', 'delivery_type')) {
        $pdo->prepare("UPDATE tbl_payment SET delivery_type = IF(delivery_type = 'MIXED', 'MIXED', 'STORE_PICKUP'), pickup_status = ?, pickup_ready_at = COALESCE(pickup_ready_at, ?), pickup_boutique_id = COALESCE(pickup_boutique_id, ?), pickup_qr_public_id = COALESCE(pickup_qr_public_id, ?) WHERE payment_id = ?")
            ->execute([$status, $readyAt, $boutiqueId, $publicId, $paymentId]);
    }
    if (nf_table_exists($pdo, 'tbl_payment_boutique') && nf_table_column_exists($pdo, 'tbl_payment_boutique', 'delivery_type')) {
        $pdo->prepare("UPDATE tbl_payment_boutique SET delivery_type = 'STORE_PICKUP', pickup_status = ?, pickup_ready_at = COALESCE(pickup_ready_at, ?) WHERE payment_id = ? AND boutique_id = ?")
            ->execute([$status, $readyAt, $paymentId, $boutiqueId]);
    }
    nf_store_pickup_event($pdo, $id, $paymentId, $boutiqueId, $customerId, 'pickup.created', ['status' => $status]);
    $row = ['id' => $id, 'payment_id' => $paymentId, 'customer_id' => $customerId, 'boutique_id' => $boutiqueId, 'status' => $status, 'public_id' => $publicId, 'expires_at' => $expiresAt, 'ready_at' => $readyAt, 'store_name' => $store['name'], 'store_address' => $store['address'], 'store_phone' => $store['phone']];
    return nf_store_pickup_payload($row, $token, $code);
}

function nf_create_store_pickups_for_payment(PDO $pdo, string $paymentId, string $status = 'ready', array $meta = []): array {
    if (!nf_table_exists($pdo, 'nouru_store_pickups')) return [];
    $paymentSt = $pdo->prepare('SELECT customer_id, delivery_type FROM tbl_payment WHERE payment_id = ? LIMIT 1');
    $paymentSt->execute([$paymentId]);
    $payment = $paymentSt->fetch(PDO::FETCH_ASSOC) ?: [];
    $paymentType = strtoupper(nf_s($payment['delivery_type'] ?? 'HOME_DELIVERY'));
    if (!$payment || !in_array($paymentType, ['STORE_PICKUP', 'MIXED'], true)) return [];
    $customerId = (int)($payment['customer_id'] ?? 0);
    $shops = [];
    if (nf_table_exists($pdo, 'tbl_payment_boutique')) {
        // Panier mixte : seules les boutiques choisies en « retrait » reçoivent un ticket.
        $onlyPickup = $paymentType === 'MIXED' && nf_table_column_exists($pdo, 'tbl_payment_boutique', 'delivery_type') ? " AND delivery_type = 'STORE_PICKUP'" : '';
        $st = $pdo->prepare('SELECT DISTINCT boutique_id FROM tbl_payment_boutique WHERE payment_id = ? AND COALESCE(boutique_id,0) > 0' . $onlyPickup);
        $st->execute([$paymentId]);
        $shops = array_values(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []));
    }
    if (!$shops) {
        $st = $pdo->prepare('SELECT DISTINCT b.id FROM tbl_order o JOIN tbl_boutiques b ON b.nom_boutique = o.nom_boutique WHERE o.payment_id = ?');
        $st->execute([$paymentId]);
        $shops = array_values(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []));
    }
    $pickups = [];
    foreach (array_values(array_unique(array_filter($shops))) as $boutiqueId) {
        $pickups[] = nf_create_store_pickup($pdo, $paymentId, $customerId, (int)$boutiqueId, $status, $meta);
    }
    return $pickups;
}

function nf_validate_store_pickup(PDO $pdo, string $paymentId, int $boutiqueId, int $actorId, string $secret, string $mode = 'token'): array {
    if (!nf_table_exists($pdo, 'nouru_store_pickups')) return ['success' => false, 'error' => 'Migration retrait boutique requise.'];
    $ownsTx = !$pdo->inTransaction();
    if ($ownsTx) $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM nouru_store_pickups WHERE payment_id = ? AND boutique_id = ? LIMIT 1 FOR UPDATE');
        $st->execute([$paymentId, $boutiqueId]);
        $pickup = $st->fetch(PDO::FETCH_ASSOC);
        if (!$pickup) {
            if ($ownsTx) $pdo->rollBack();
            return ['success' => false, 'error' => 'Retrait introuvable pour cette boutique.'];
        }
        $status = (string)$pickup['status'];
        if (in_array($status, ['confirmed','completed'], true)) {
            if ($ownsTx) $pdo->commit();
            return ['success' => true, 'already_confirmed' => true, 'pickup' => nf_store_pickup_payload($pickup)];
        }
        if ($status === 'pending_payment') {
            if ($ownsTx) $pdo->commit();
            return ['success' => false, 'error' => 'Le paiement de cette commande n est pas encore confirme.'];
        }
        if (in_array($status, ['cancelled','expired'], true) || strtotime((string)$pickup['expires_at']) < time()) {
            $pdo->prepare("UPDATE nouru_store_pickups SET status = 'expired', updated_at = NOW() WHERE id = ? AND status NOT IN ('confirmed','completed','cancelled')")->execute([(int)$pickup['id']]);
            nf_store_pickup_event($pdo, (int)$pickup['id'], $paymentId, $boutiqueId, $actorId, 'pickup.expired');
            if ($ownsTx) $pdo->commit();
            return ['success' => false, 'error' => 'Ce code de retrait a expire.'];
        }
        if ((int)($pickup['attempts'] ?? 0) >= 8) {
            if ($ownsTx) $pdo->commit();
            return ['success' => false, 'error' => 'Trop de tentatives. Reessayez plus tard.'];
        }
        $secret = trim($secret);
        $expected = $mode === 'code' ? (string)$pickup['code_hash'] : (string)$pickup['token_hash'];
        $valid = $secret !== '' && hash_equals($expected, nf_store_pickup_hash($secret));
        if (!$valid) {
            $pdo->prepare('UPDATE nouru_store_pickups SET attempts = attempts + 1, last_attempt_at = NOW() WHERE id = ?')->execute([(int)$pickup['id']]);
            nf_store_pickup_event($pdo, (int)$pickup['id'], $paymentId, $boutiqueId, $actorId, 'pickup.invalid_attempt', ['mode' => $mode]);
            if ($ownsTx) $pdo->commit();
            return ['success' => false, 'error' => 'QR Code ou code de retrait invalide.'];
        }
        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE nouru_store_pickups SET status = 'confirmed', confirmed_at = ?, validated_by = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$now, $actorId, (int)$pickup['id']]);
        if (nf_table_column_exists($pdo, 'tbl_payment', 'pickup_status')) {
            $pdo->prepare("UPDATE tbl_payment SET pickup_status = 'confirmed', pickup_confirmed_at = ?, pickup_validated_by = ?, shipping_status = 'Retrait confirme' WHERE payment_id = ?")
                ->execute([$now, $actorId, $paymentId]);
        }
        if (nf_table_exists($pdo, 'tbl_payment_boutique') && nf_table_column_exists($pdo, 'tbl_payment_boutique', 'pickup_status')) {
            $pdo->prepare("UPDATE tbl_payment_boutique SET pickup_status = 'confirmed', pickup_confirmed_at = ?, pickup_validated_by = ?, shipping_status = 'Retrait confirme' WHERE payment_id = ? AND (boutique_id = ? OR (COALESCE(boutique_id, 0) = 0 AND nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1)))")
                ->execute([$now, $actorId, $paymentId, $boutiqueId, $boutiqueId]); // anciennes lignes sans boutique_id : par nom
        }
        nf_finalize_checkout_resources($pdo, $paymentId);
        if (nf_table_exists($pdo, 'nouru_affiliate_commissions')) nf_settle_commissions($pdo, $paymentId);
        nf_store_pickup_event($pdo, (int)$pickup['id'], $paymentId, $boutiqueId, $actorId, 'pickup.confirmed', ['mode' => $mode]);
        nf_audit($pdo, $actorId, 'store_pickup.confirm', 'payment', $paymentId, ['boutique_id' => $boutiqueId, 'mode' => $mode]);
        if ($ownsTx) $pdo->commit();
        nf_realtime_publish('pickup:confirmed', ['payment_id' => $paymentId, 'boutique_id' => $boutiqueId, 'status' => 'confirmed'], ['order:' . $paymentId, 'shop:' . $boutiqueId, 'user:' . (int)$pickup['customer_id']]);
        $pickup['status'] = 'confirmed';
        $pickup['confirmed_at'] = $now;
        return ['success' => true, 'pickup' => nf_store_pickup_payload($pickup)];
    } catch (Throwable $e) {
        if ($ownsTx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
function nf_dashboard(PDO $pdo, int $custId): array {
    nf_affiliate_user_flag_ready($pdo);
    $affiliate = nf_affiliate_profile($pdo, $custId);
    $walletsSt = $pdo->prepare('SELECT id, currency, available_balance, pending_balance, lifetime_credit, locked, updated_at FROM nouru_wallets WHERE cust_id = ? ORDER BY currency');
    $walletsSt->execute([$custId]);
    $wallets = $walletsSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $txSt = $pdo->prepare('SELECT id, transaction_type, status, available_delta, pending_delta, currency, description, reference_type, reference_id, created_at FROM nouru_wallet_transactions WHERE cust_id = ? ORDER BY id DESC LIMIT 40');
    $txSt->execute([$custId]);
    $transactions = $txSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $withdrawSt = $pdo->prepare('SELECT id, provider, phone, amount, fee_amount, currency, status, rejection_reason, created_at FROM nouru_wallet_withdrawals WHERE cust_id = ? ORDER BY id DESC LIMIT 20');
    $withdrawSt->execute([$custId]);
    $withdrawals = $withdrawSt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stats = ['clicks' => 0, 'sales' => 0, 'conversion_rate' => 0, 'pending_commissions' => 0, 'available_commissions' => 0];
    if ($affiliate) {
        $clickSt = $pdo->prepare('SELECT COUNT(*) FROM nouru_affiliate_clicks WHERE affiliate_cust_id = ?');
        $clickSt->execute([$custId]);
        $stats['clicks'] = (int)$clickSt->fetchColumn();
        $commissionSt = $pdo->prepare("SELECT COUNT(*) sales, COALESCE(SUM(CASE WHEN status='pending' THEN commission_amount ELSE 0 END),0) pending_amount, COALESCE(SUM(CASE WHEN status IN ('available','paid') THEN commission_amount ELSE 0 END),0) available_amount FROM nouru_affiliate_commissions WHERE affiliate_cust_id = ? AND status <> 'reversed'");
        $commissionSt->execute([$custId]);
        $commission = $commissionSt->fetch(PDO::FETCH_ASSOC) ?: [];
        $stats['sales'] = (int)($commission['sales'] ?? 0);
        $stats['pending_commissions'] = (float)($commission['pending_amount'] ?? 0);
        $stats['available_commissions'] = (float)($commission['available_amount'] ?? 0);
        $stats['conversion_rate'] = $stats['clicks'] > 0 ? round(($stats['sales'] / $stats['clicks']) * 100, 2) : 0;
    }

    $shopsSt = $pdo->prepare("SELECT m.boutique_id, m.role, m.status, COALESCE(m.custom_commission_rate,m.commission_rate) commission_rate,
            m.created_at joined_at, m.promoted_at, b.nom_boutique,
            COUNT(DISTINCT pp.product_id) products_promoted,
            COUNT(DISTINCT cm.id) sales,
            COALESCE(SUM(CASE WHEN cm.status <> 'reversed' THEN cm.commission_amount ELSE 0 END),0) gains
        FROM nouru_affiliate_shop_memberships m
        JOIN tbl_boutiques b ON b.id = m.boutique_id
        LEFT JOIN nouru_affiliate_promoted_products pp ON pp.affiliate_cust_id = m.affiliate_cust_id AND pp.boutique_id = m.boutique_id
        LEFT JOIN nouru_affiliate_commissions cm ON cm.affiliate_cust_id = m.affiliate_cust_id AND cm.boutique_id = m.boutique_id
        WHERE m.affiliate_cust_id = ?
        GROUP BY m.boutique_id, m.role, m.status, m.commission_rate, m.custom_commission_rate, m.created_at, m.promoted_at, b.nom_boutique
        ORDER BY m.updated_at DESC");
    $shopsSt->execute([$custId]);
    $affiliatedShops = $shopsSt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    return [
        'affiliate' => $affiliate ? array_merge($affiliate, [
            'share_url' => nf_public_app_url() . '/?ref=' . rawurlencode((string)$affiliate['affiliate_code']),
        ]) : null,
        'wallets' => $wallets,
        'wallet_enabled' => nf_wallet_user_enabled($pdo, $custId),
        'affiliate_enabled' => nf_affiliate_user_enabled($affiliate),
        'affiliate_suspended' => $affiliate !== null && (string)($affiliate['status'] ?? 'active') !== 'active',
        'transactions' => $transactions,
        'withdrawals' => $withdrawals,
        'stats' => $stats,
        'affiliated_shops' => $affiliatedShops,
    ];
}

if (!function_exists('nouru_live_stock_phrase')) {
/** Stock restant d'un produit du live, en clair pour les spectateurs (« plus que 2 en stock »). */
function nouru_live_stock_phrase(PDO $pdo, int $liveId, int $productId): string {
    if ($productId <= 0) return '';
    try {
        $st = $pdo->prepare('SELECT COALESCE(lp.stock_live, p.p_qty) FROM tbl_product p LEFT JOIN nouru_live_products lp ON lp.product_id = p.p_id AND lp.live_id = ? WHERE p.p_id = ? LIMIT 1');
        $st->execute([$liveId, $productId]);
        $v = $st->fetchColumn();
        if ($v === false || $v === null) return '';
        $n = max(0, (int)$v);
    } catch (Throwable $e) { return ''; }
    if ($n === 0) return ' · rupture de stock';
    if ($n === 1) return ' · dernière pièce !';
    return $n <= 10 ? ' · plus que ' . $n . ' en stock' : ' · ' . $n . ' en stock';
}
}
