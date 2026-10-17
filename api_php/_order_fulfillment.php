<?php
/**
 * Traitement des commandes (fulfillment) — partagé entre l'espace fournisseur et le profil client.
 *
 * Cycle standard par boutique (tbl_payment_boutique) :
 *   payée → en préparation → expédiée (ou prête au retrait) → livrée (ou retirée)
 * Chaque transition :
 *   - est validée (pas de saut ni de retour en arrière),
 *   - est historisée dans nouru_order_status_history (date, transporteur, n° de suivi, note),
 *   - notifie le client (table notification + e-mail),
 *   - est publiée en temps réel (si le bus est disponible).
 * La facture (une par boutique, numérotation continue FAC-AAAA-000001) est émise
 * automatiquement à l'expédition, ou à la demande du vendeur.
 */

if (!function_exists('of_s')) {

function of_s($value): string { return trim((string)($value ?? '')); }

function of_table_exists(PDO $pdo, string $table): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_table($pdo, (string)$table);
    if ($__known !== null) return $__known;
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function of_column_exists(PDO $pdo, string $table, string $column): bool {
    // Structure lue depuis le cache (_schema_cache.php) : plus de SHOW … à chaque requête.
    require_once __DIR__ . '/_schema_cache.php';
    $__known = nouru_schema_has_column($pdo, (string)$table, (string)$column);
    if ($__known !== null) return $__known;
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function of_ensure_schema(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_order_status_history (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            payment_id VARCHAR(64) NOT NULL,
            boutique_id INT NOT NULL DEFAULT 0,
            nom_boutique VARCHAR(190) NOT NULL DEFAULT '',
            status_code VARCHAR(32) NOT NULL,
            label VARCHAR(190) NOT NULL,
            note VARCHAR(500) NULL,
            carrier VARCHAR(120) NULL,
            tracking_number VARCHAR(120) NULL,
            actor_id INT NOT NULL DEFAULT 0,
            actor_role VARCHAR(20) NOT NULL DEFAULT 'system',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_payment (payment_id),
            KEY idx_boutique (boutique_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_order_invoices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            invoice_number VARCHAR(40) NOT NULL,
            payment_id VARCHAR(64) NOT NULL,
            boutique_id INT NOT NULL DEFAULT 0,
            nom_boutique VARCHAR(190) NOT NULL DEFAULT '',
            customer_id INT NOT NULL DEFAULT 0,
            currency VARCHAR(8) NOT NULL DEFAULT 'CDF',
            subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
            shipping_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            payload_json MEDIUMTEXT NULL,
            issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_invoice_number (invoice_number),
            UNIQUE KEY uq_payment_shop (payment_id, nom_boutique),
            KEY idx_customer (customer_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {
        error_log('order fulfillment schema: ' . $e->getMessage());
    }
}

function of_norm(string $value): string {
    $v = strtolower(trim($value));
    $v = str_replace(['é', 'è', 'ê', 'É', 'Ã©', 'ã©', 'Ã¨'], 'e', $v);
    return preg_replace('/[^a-z_ ]/', '', $v) ?? $v;
}

function of_is_paid(string $status): bool {
    return (bool)preg_match('/^(pay|paid|complet|success|valid|confirm)/', of_norm($status));
}

function of_is_cancelled(string $status): bool {
    return (bool)preg_match('/(annul|cancel|fail|echou|chou|expir|refund|rembours)/', of_norm($status));
}

/** -1 annulée, 0 à préparer, 1 en préparation, 2 expédiée / prête, 3 livrée / retirée */
function of_stage(string $status): int {
    $s = of_norm($status);
    if ($s === '') return 0;
    if (preg_match('/(annul|cancel|retourn|refund|rembours)/', $s)) return -1;
    if (preg_match('/^(livr|deliver|complet|termin|recup|retir|collected|picked)|retrait confirm/', $s)) return 3;
    if (preg_match('/(exped|ship|route|transit|dispatch|cours de livraison|ready_for_pickup|pret au retrait|disponible)/', $s)) return 2;
    if (preg_match('/(prep|process|ready|pret|en cours|accept)/', $s)) return 1;
    return 0;
}

function of_is_pickup(string $deliveryType): bool {
    return in_array(strtoupper(of_s($deliveryType)), ['STORE_PICKUP', 'VENDOR_PICKUP', 'RETRAIT_VENDEUR'], true);
}

function of_status_label(int $stage, bool $pickup): string {
    switch ($stage) {
        case 1: return 'En préparation';
        case 2: return $pickup ? 'Prête au retrait' : 'Expédiée';
        case 3: return $pickup ? 'Retirée' : 'Livrée';
        case -1: return 'Annulée';
        default: return 'À préparer';
    }
}

function of_money(float $amount, string $currency): string {
    $cur = strtoupper($currency ?: 'CDF');
    if ($cur === 'USD') return number_format($amount, 2, ',', ' ') . ' $';
    if ($cur === 'EUR') return number_format($amount, 2, ',', ' ') . ' €';
    return number_format($amount, 0, ',', ' ') . ' FC';
}

function of_shop_row(PDO $pdo, string $paymentId, string $shopName): ?array {
    if (!of_table_exists($pdo, 'tbl_payment_boutique')) return null;
    $st = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE payment_id = ? AND nom_boutique = ? LIMIT 1');
    $st->execute([$paymentId, $shopName]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function of_order_row(PDO $pdo, string $paymentId): ?array {
    $st = $pdo->prepare('SELECT * FROM tbl_payment WHERE payment_id = ? LIMIT 1');
    $st->execute([$paymentId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function of_record_event(PDO $pdo, string $paymentId, int $boutiqueId, string $shopName, string $code, string $label, array $extra = []): void {
    of_ensure_schema($pdo);
    try {
        $pdo->prepare('INSERT INTO nouru_order_status_history (payment_id, boutique_id, nom_boutique, status_code, label, note, carrier, tracking_number, actor_id, actor_role) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $paymentId, $boutiqueId, $shopName, $code, $label,
                of_s($extra['note'] ?? '') ?: null,
                of_s($extra['carrier'] ?? '') ?: null,
                of_s($extra['tracking_number'] ?? '') ?: null,
                (int)($extra['actor_id'] ?? 0),
                of_s($extra['actor_role'] ?? 'vendor') ?: 'vendor',
            ]);
    } catch (Throwable $e) {
        error_log('order history: ' . $e->getMessage());
    }
}

function of_history(PDO $pdo, string $paymentId): array {
    if (!of_table_exists($pdo, 'nouru_order_status_history')) return [];
    try {
        $st = $pdo->prepare('SELECT * FROM nouru_order_status_history WHERE payment_id = ? ORDER BY created_at ASC, id ASC');
        $st->execute([$paymentId]);
        return array_map(static fn($r) => [
            'code' => of_s($r['status_code'] ?? ''),
            'label' => of_s($r['label'] ?? ''),
            'boutique_id' => (int)($r['boutique_id'] ?? 0),
            'boutique' => of_s($r['nom_boutique'] ?? ''),
            'note' => of_s($r['note'] ?? ''),
            'carrier' => of_s($r['carrier'] ?? ''),
            'tracking_number' => of_s($r['tracking_number'] ?? ''),
            'date' => of_s($r['created_at'] ?? ''),
        ], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

function of_notify_customer(PDO $pdo, int $customerId, int $boutiqueId, string $message, string $email = '', string $subject = '', string $html = '', array $attachments = []): void {
    // id_boutique = 0 : la notification est personnelle (le vendeur ne la voit pas dans son flux boutique)
    $boutiqueId = 0;
    if ($customerId > 0 && of_table_exists($pdo, 'notification')) {
        try {
            $cols = array_fill_keys(array_map(static fn($r) => (string)$r['Field'], $pdo->query('SHOW COLUMNS FROM notification')->fetchAll(PDO::FETCH_ASSOC) ?: []), true);
            $insertCols = [];
            $insertVals = [];
            $params = [];
            foreach ([['id_follower', $customerId], ['id_boutique', $boutiqueId], ['id_product', null], ['notification', $message], ['vues', 0], ['date_du_suiveur', 'NOW()']] as [$col, $value]) {
                if (!isset($cols[$col])) continue;
                $insertCols[] = $col;
                if ($value === 'NOW()') { $insertVals[] = 'NOW()'; } else { $insertVals[] = '?'; $params[] = $value; }
            }
            if ($insertCols) {
                $pdo->prepare('INSERT INTO notification (' . implode(',', $insertCols) . ') VALUES (' . implode(',', $insertVals) . ')')->execute($params);
            }
        } catch (Throwable $e) {
            error_log('order notification: ' . $e->getMessage());
        }
    }
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $body = $html !== '' ? $html : of_mail_layout($subject !== '' ? $subject : 'Votre commande', $message);
        of_send_mail($email, $subject !== '' ? $subject : 'Votre commande Nourú', $body, $attachments);
    }
}

/** Notification personnelle à un utilisateur (vendeur ou client), sans e-mail. */
function of_notify_user(PDO $pdo, int $userId, string $message): void {
    of_notify_customer($pdo, $userId, 0, $message);
}

function of_mail_layout(string $title, string $message, string $ctaLabel = '', string $ctaUrl = ''): string {
    $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $cta = ($ctaLabel !== '' && $ctaUrl !== '')
        ? '<p style="margin:24px 0 0"><a href="' . $e($ctaUrl) . '" style="background:#141414;color:#fff;text-decoration:none;padding:12px 20px;border-radius:10px;font-weight:700;display:inline-block">' . $e($ctaLabel) . '</a></p>'
        : '';
    return '<!doctype html><html lang="fr"><body style="margin:0;background:#F1F0ED;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#141414">'
        . '<div style="max-width:560px;margin:0 auto;padding:24px 16px"><div style="background:#fff;border-radius:16px;overflow:hidden">'
        . '<div style="background:#141414;color:#fff;padding:18px 22px;font-size:18px;font-weight:800">Nourú<span style="color:#C8441A">.</span></div>'
        . '<div style="padding:22px"><h1 style="font-size:18px;margin:0 0 10px">' . $e($title) . '</h1><p style="font-size:14px;line-height:1.55;margin:0">' . nl2br($e($message)) . '</p>' . $cta . '</div>'
        . '</div><p style="color:#6B6B6B;font-size:11px;text-align:center;margin-top:14px">Vous recevez cet e-mail suite à votre commande sur Nourú.</p></div></body></html>';
}

/** E-mail HTML avec pièces jointes (PDF). $attachments = [['name' => 'x.pdf', 'content' => bytes, 'type' => 'application/pdf']] */
function of_send_mail(string $to, string $subject, string $html, array $attachments = []): bool {
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = of_s(getenv('NOURU_MAIL_FROM')) ?: of_s(getenv('NOURU_SMTP_USERNAME')) ?: 'noreply@nouru.local';
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = "From: =?UTF-8?B?" . base64_encode('Nourú') . "?= <$from>\r\nMIME-Version: 1.0\r\n";
    if (!$attachments) {
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        try { return @mail($to, $encodedSubject, $html, $headers); } catch (Throwable $e) { return false; }
    }
    $boundary = 'nouru_' . bin2hex(random_bytes(8));
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";
    $body = "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html));
    foreach ($attachments as $att) {
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)($att['name'] ?? 'document.pdf'));
        $body .= "--$boundary\r\nContent-Type: " . ($att['type'] ?? 'application/pdf') . "; name=\"$name\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$name\"\r\n\r\n" . chunk_split(base64_encode((string)($att['content'] ?? '')));
    }
    $body .= "--$boundary--";
    try { return @mail($to, $encodedSubject, $body, $headers); } catch (Throwable $e) { return false; }
}

function of_publish(string $paymentId, array $payload): void {
    if (function_exists('nf_realtime_publish')) {
        try { nf_realtime_publish('order:status', ['payment_id' => $paymentId] + $payload, ['order:' . $paymentId]); } catch (Throwable $e) {}
    }
}

function of_eta_label(bool $pickup): string {
    if ($pickup) return '';
    $from = date('d/m', time() + 86400);
    $to = date('d/m', time() + 3 * 86400);
    return "Livraison estimée entre le $from et le $to.";
}

// ─── Factures ────────────────────────────────────────────────────────────────

function of_next_invoice_number(PDO $pdo): string {
    $year = date('Y');
    $st = $pdo->prepare("SELECT invoice_number FROM nouru_order_invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1");
    $st->execute(['FAC-' . $year . '-%']);
    $last = (string)($st->fetchColumn() ?: '');
    $n = $last !== '' ? ((int)substr($last, -6)) + 1 : 1;
    return sprintf('FAC-%s-%06d', $year, $n);
}

function of_find_invoice(PDO $pdo, string $paymentId, string $shopName): ?array {
    if (!of_table_exists($pdo, 'nouru_order_invoices')) return null;
    $st = $pdo->prepare('SELECT * FROM nouru_order_invoices WHERE payment_id = ? AND nom_boutique = ? LIMIT 1');
    $st->execute([$paymentId, $shopName]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    return $row ? of_invoice_payload($row) : null;
}

function of_invoices_for_order(PDO $pdo, string $paymentId): array {
    if (!of_table_exists($pdo, 'nouru_order_invoices')) return [];
    $st = $pdo->prepare('SELECT * FROM nouru_order_invoices WHERE payment_id = ? ORDER BY id ASC');
    $st->execute([$paymentId]);
    return array_map(static fn($r) => [
        'number' => of_s($r['invoice_number']),
        'boutique_id' => (int)$r['boutique_id'],
        'boutique' => of_s($r['nom_boutique']),
        'total' => (float)$r['total_amount'],
        'currency' => of_s($r['currency']),
        'issued_at' => of_s($r['issued_at']),
    ], $st->fetchAll(PDO::FETCH_ASSOC) ?: []);
}

function of_invoice_payload(array $row): array {
    $data = json_decode((string)($row['payload_json'] ?? ''), true);
    $data = is_array($data) ? $data : [];
    $data['number'] = of_s($row['invoice_number']);
    $data['issued_at'] = of_s($row['issued_at']);
    $data['html'] = of_invoice_html($data);
    $data['pdf_url'] = of_invoice_pdf_url($data['number']);
    return $data;
}

function of_find_invoice_by_number(PDO $pdo, string $number): ?array {
    if (!of_table_exists($pdo, 'nouru_order_invoices')) return null;
    $st = $pdo->prepare('SELECT * FROM nouru_order_invoices WHERE invoice_number = ? LIMIT 1');
    $st->execute([$number]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    return $row ? of_invoice_payload($row) + ['customer_id' => (int)$row['customer_id']] : null;
}

// ─── Personnalisation boutique ───────────────────────────────────────────────

function of_seller_profile(PDO $pdo, int $boutiqueId, string $shopName): array {
    $seller = ['boutique_id' => $boutiqueId, 'name' => $shopName, 'address' => '', 'phone' => '', 'email' => '', 'legal' => [], 'logo_file' => '', 'owner_id' => 0];
    if (!of_table_exists($pdo, 'tbl_boutiques')) return $seller;
    try {
        $b = $pdo->prepare($boutiqueId > 0 ? 'SELECT * FROM tbl_boutiques WHERE id = ? LIMIT 1' : 'SELECT * FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
        $b->execute([$boutiqueId > 0 ? $boutiqueId : $shopName]);
        $br = $b->fetch(PDO::FETCH_ASSOC) ?: [];
        if (!$br) return $seller;
        $seller['boutique_id'] = (int)($br['id'] ?? $boutiqueId);
        $seller['owner_id'] = (int)($br['id_proprietaire'] ?? 0);
        $seller['name'] = of_s($br['nom_boutique'] ?? '') ?: $shopName;
        $seller['address'] = trim(implode(', ', array_values(array_unique(array_filter([
            of_s($br['adresse_boutique'] ?? $br['adresse'] ?? $br['address'] ?? ''),
            of_s($br['commune'] ?? ''),
            of_s($br['ville'] ?? $br['city'] ?? ''),
            of_s($br['pays'] ?? $br['country'] ?? ''),
        ])))));
        $seller['phone'] = of_s($br['numero_telephone'] ?? '') ?: of_s($br['telephone'] ?? $br['phone'] ?? $br['boutique_phone'] ?? '');
        $seller['email'] = of_s($br['email'] ?? $br['email_boutique'] ?? '');
        foreach (['rccm' => 'RCCM', 'id_nat' => 'Id. Nat.', 'idnat' => 'Id. Nat.', 'nif' => 'NIF', 'numero_impot' => 'N° impôt', 'tva' => 'TVA'] as $col => $label) {
            $v = of_s($br[$col] ?? '');
            if ($v !== '') $seller['legal'][] = "$label : $v";
        }
        // Logo (tbl_settings.logo, dossier boutique)
        if (of_table_exists($pdo, 'tbl_settings')) {
            $s = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique = ? LIMIT 1');
            $s->execute([$seller['name']]);
            $sr = $s->fetch(PDO::FETCH_ASSOC) ?: [];
            $logo = of_s($sr['logo'] ?? '');
            if ($logo !== '' && !preg_match('#^https?:#i', $logo)) {
                $root = dirname(__DIR__, 3);
                foreach ([
                    $root . '/boutique/admin_fin/assets/uploads/logo/' . $seller['name'] . '/' . $logo,
                    $root . '/boutique/admin_fin/assets/uploads/' . $logo,
                    $root . '/' . ltrim($logo, '/'),
                ] as $candidate) {
                    if (is_file($candidate)) { $seller['logo_file'] = $candidate; break; }
                }
            }
            if ($seller['email'] === '') $seller['email'] = of_s($sr['contact_email'] ?? $sr['email'] ?? '');
            if ($seller['phone'] === '') $seller['phone'] = of_s($sr['contact_phone'] ?? $sr['phone'] ?? '');
            if ($seller['address'] === '') $seller['address'] = of_s($sr['contact_address'] ?? $sr['address'] ?? '');
        }
    } catch (Throwable $e) {}
    return $seller;
}

function of_product_photo_file(string $file): string {
    if ($file === '' || preg_match('#^https?:#i', $file)) return '';
    $root = dirname(__DIR__, 3);
    foreach ([
        $root . '/boutique/admin_fin/assets/uploads/' . $file,
        $root . '/assets/uploads/' . $file,
        $root . '/' . ltrim($file, '/'),
    ] as $candidate) {
        if (is_file($candidate)) return $candidate;
    }
    return '';
}

// ─── PDF ─────────────────────────────────────────────────────────────────────
function of_storage_dir(): string {
    $dir = dirname(__DIR__) . '/storage/invoices';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    return $dir;
}

function of_secret(): string {
    $env = of_s(getenv('NOURU_APP_SECRET'));
    if ($env !== '') return $env;
    $file = dirname(__DIR__) . '/storage/.invoice_key';
    if (is_file($file)) return (string)file_get_contents($file);
    $key = bin2hex(random_bytes(32));
    @mkdir(dirname($file), 0775, true);
    @file_put_contents($file, $key);
    return $key;
}

function of_invoice_token(string $number): string {
    return substr(hash_hmac('sha256', 'invoice|' . $number, of_secret()), 0, 32);
}

function of_public_base(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(dirname($script), '/');
    if (substr($dir, -8) !== '/api_php') $dir = '/nouru_/app/api_php';
    return $scheme . '://' . $host . $dir;
}

function of_invoice_pdf_url(string $number): string {
    if ($number === '') return '';
    return of_public_base() . '/api_invoice_pdf.php?n=' . rawurlencode($number) . '&t=' . of_invoice_token($number);
}

/** Retourne le PDF (génère et met en cache dans storage/invoices). */
function of_invoice_pdf_bytes(array $inv): string {
    $number = of_s($inv['number'] ?? '');
    if ($number === '') return '';
    $path = of_storage_dir() . '/' . preg_replace('/[^A-Za-z0-9_-]/', '_', $number) . '.pdf';
    if (is_file($path) && filesize($path) > 0) return (string)file_get_contents($path);
    try {
        $pdf = of_render_invoice_pdf($inv);
        @file_put_contents($path, $pdf);
        return $pdf;
    } catch (Throwable $e) {
        error_log('invoice pdf: ' . $e->getMessage());
        return '';
    }
}

function of_pdf_text(string $s): string {
    $s = str_replace(['’', '‘', '“', '”', '–', '—', '…', '·', ' ', '€'], ["'", "'", '"', '"', '-', '-', '...', '-', ' ', 'EUR'], $s);
    $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
    $s = $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '?', $s);
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], (string)$s);
}

function of_pdf_width(string $s, float $size, bool $bold = false): float {
    static $w = null;
    if ($w === null) {
        $w = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    }
    $total = 0;
    $len = strlen($s);
    for ($i = 0; $i < $len; $i++) {
        $c = ord($s[$i]);
        $total += ($c >= 32 && $c <= 126) ? $w[$c - 32] : 556;
    }
    return $total * $size / 1000 * ($bold ? 1.07 : 1.0);
}

function of_pdf_wrap(string $text, float $size, float $maxWidth, bool $bold = false): array {
    $words = preg_split('/\s+/', trim($text)) ?: [];
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $try = $line === '' ? $word : $line . ' ' . $word;
        if ($line !== '' && of_pdf_width(of_pdf_text($try), $size, $bold) > $maxWidth) {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $try;
        }
    }
    if ($line !== '') $lines[] = $line;
    return $lines ?: [''];
}

/** Image logo → JPEG (DCTDecode). Retourne [bytes, width, height, colorspace] ou null. */
function of_pdf_logo(string $file): ?array {
    if ($file === '' || !is_file($file)) return null;
    $info = @getimagesize($file);
    if (!$info) return null;
    if (($info[2] ?? 0) === IMAGETYPE_JPEG) {
        $cs = (($info['channels'] ?? 3) === 1) ? '/DeviceGray' : ((($info['channels'] ?? 3) === 4) ? '/DeviceCMYK' : '/DeviceRGB');
        return [(string)file_get_contents($file), (int)$info[0], (int)$info[1], $cs];
    }
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) return null;
    $src = @imagecreatefromstring((string)file_get_contents($file));
    if (!$src) return null;
    $w = imagesx($src);
    $h = imagesy($src);
    $dst = imagecreatetruecolor($w, $h);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
    ob_start();
    imagejpeg($dst, null, 88);
    $bytes = (string)ob_get_clean();
    imagedestroy($src);
    imagedestroy($dst);
    return $bytes !== '' ? [$bytes, $w, $h, '/DeviceRGB'] : null;
}

/** Facture A4 personnalisée par boutique (logo, coordonnées, mentions légales). */
function of_render_invoice_pdf(array $inv): string {
    $W = 595.28; $H = 841.89; $M = 40;
    $cur = (string)($inv['currency'] ?? 'CDF');
    $seller = $inv['seller'] ?? [];
    $buyer = $inv['buyer'] ?? [];
    $logo = of_pdf_logo((string)($seller['logo_file'] ?? ''));
    $pages = [];
    $ops = '';
    $y = 0.0;

    $rgb = static fn(string $hex): string => sprintf('%.3f %.3f %.3f', hexdec(substr($hex, 1, 2)) / 255, hexdec(substr($hex, 3, 2)) / 255, hexdec(substr($hex, 5, 2)) / 255);
    $text = static function (float $x, float $yy, string $s, float $size = 10, bool $bold = false, string $color = '#141414', string $align = 'left') use ($rgb): string {
        $t = of_pdf_text($s);
        if ($align === 'right') $x -= of_pdf_width($t, $size, $bold);
        if ($align === 'center') $x -= of_pdf_width($t, $size, $bold) / 2;
        return 'BT ' . $rgb($color) . ' rg /' . ($bold ? 'F2' : 'F1') . ' ' . $size . ' Tf ' . sprintf('%.2f %.2f', $x, $yy) . ' Td (' . $t . ") Tj ET\n";
    };
    $rect = static fn(float $x, float $yy, float $w, float $h, string $color): string => $rgb($color) . ' rg ' . sprintf('%.2f %.2f %.2f %.2f', $x, $yy, $w, $h) . " re f\n";
    $line = static fn(float $x1, float $y1, float $x2, float $y2, string $color, float $width = 0.6): string => $rgb($color) . ' RG ' . $width . ' w ' . sprintf('%.2f %.2f m %.2f %.2f l S', $x1, $y1, $x2, $y2) . "\n";

    $issued = !empty($inv['issued_at']) ? date('d/m/Y', strtotime((string)$inv['issued_at'])) : date('d/m/Y');
    $orderDate = !empty($inv['order_date']) ? date('d/m/Y', strtotime((string)$inv['order_date'])) : '';
    $number = (string)($inv['number'] ?? '');

    $header = function () use (&$ops, &$y, $W, $H, $M, $rect, $text, $line, $seller, $logo, $number, $issued) {
        $ops .= $rect(0, $H - 110, $W, 110, '#141414');
        $ops .= $rect(0, $H - 114, $W, 4, '#C8441A');
        $x = $M;
        if ($logo) {
            $box = 62;
            $ratio = min($box / max(1, $logo[1]), $box / max(1, $logo[2]));
            $lw = $logo[1] * $ratio; $lh = $logo[2] * $ratio;
            $ops .= $rect($M - 4, $H - 24 - $box - 4, $box + 8, $box + 8, '#FFFFFF');
            $ops .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q\n", $lw, $lh, $M + ($box - $lw) / 2, $H - 24 - $box + ($box - $lh) / 2);
            $x = $M + $box + 18;
        }
        $ops .= $text($x, $H - 48, (string)($seller['name'] ?? 'Boutique'), 18, true, '#FFFFFF');
        $yy = $H - 64;
        foreach (array_filter([(string)($seller['address'] ?? ''), trim(implode('   ', array_filter([(string)($seller['phone'] ?? ''), (string)($seller['email'] ?? '')])))]) as $l) {
            $ops .= $text($x, $yy, mb_strimwidth($l, 0, 70, '...'), 8.5, false, '#D6D3CC');
            $yy -= 12;
        }
        $ops .= $text($W - $M, $H - 48, 'FACTURE', 18, true, '#FFFFFF', 'right');
        $ops .= $text($W - $M, $H - 64, $number, 10, true, '#C8441A', 'right');
        $ops .= $text($W - $M, $H - 78, 'Émise le ' . $issued, 8.5, false, '#D6D3CC', 'right');
        $y = $H - 140;
    };
    $newPage = function () use (&$pages, &$ops, $header) {
        if ($ops !== '') $pages[] = $ops;
        $ops = '';
        $header();
    };
    $tableHead = function () use (&$ops, &$y, $W, $M, $rect, $text) {
        $ops .= $rect($M, $y - 20, $W - 2 * $M, 22, '#F1F0ED');
        $ops .= $text($M + 8, $y - 13, 'ARTICLE', 8, true, '#6B6B6B');
        $ops .= $text($W - $M - 200, $y - 13, 'QTÉ', 8, true, '#6B6B6B', 'right');
        $ops .= $text($W - $M - 100, $y - 13, 'PRIX UNIT.', 8, true, '#6B6B6B', 'right');
        $ops .= $text($W - $M - 8, $y - 13, 'TOTAL', 8, true, '#6B6B6B', 'right');
        $y -= 30;
    };

    $newPage();

    // Parties
    $colW = ($W - 2 * $M - 20) / 2;
    $ops .= $text($M, $y, 'FACTURÉ À', 8, true, '#6B6B6B');
    $ops .= $text($M + $colW + 20, $y, 'DÉTAILS DE LA COMMANDE', 8, true, '#6B6B6B');
    $yl = $y - 16;
    $ops .= $text($M, $yl, (string)($buyer['name'] ?? 'Client'), 11, true);
    $yl -= 14;
    if (!empty($buyer['email'])) { $ops .= $text($M, $yl, (string)$buyer['email'], 9, false, '#3A3A3A'); $yl -= 12; }
    foreach (of_pdf_wrap((string)($buyer['address'] ?? ''), 9, $colW) as $l) { if ($l === '') continue; $ops .= $text($M, $yl, $l, 9, false, '#3A3A3A'); $yl -= 12; }
    $yr = $y - 16;
    foreach ([
        ['Commande', '#' . (string)($inv['payment_id'] ?? '')],
        ['Date de commande', $orderDate],
        ['Paiement', (string)($inv['payment_method'] ?? '')],
        ['Statut', !empty($inv['paid']) ? 'Payée' : 'À régler à réception'],
    ] as [$k, $v]) {
        if ($v === '') continue;
        $ops .= $text($M + $colW + 20, $yr, $k, 9, false, '#6B6B6B');
        $ops .= $text($W - $M, $yr, $v, 9, true, '#141414', 'right');
        $yr -= 14;
    }
    $y = min($yl, $yr) - 18;

    // Articles
    $tableHead();
    $thumbs = [];
    foreach (($inv['items'] ?? []) as $it) {
        $thumb = !empty($it['photo_file']) ? of_pdf_logo((string)$it['photo_file']) : null;
        $tx0 = $M + 8;
        if ($thumb) { $thumbs[] = $thumb; $tx0 = $M + 56; }
        $nameLines = of_pdf_wrap((string)($it['name'] ?? 'Article'), 9.5, $W - 2 * $M - 230 - ($thumb ? 48 : 0), true);
        $rowH = max($thumb ? 46 : 0, 14 * count($nameLines) + (!empty($it['options']) ? 12 : 0) + 8);
        if ($y - $rowH < 190) { $newPage(); $tableHead(); }
        if ($thumb) {
            // Vignette produit 40×40 (cadrée, fond clair)
            $box = 40;
            $ratio = min($box / max(1, $thumb[1]), $box / max(1, $thumb[2]));
            $tw = $thumb[1] * $ratio; $th = $thumb[2] * $ratio;
            $ops .= $rect($M + 8, $y - $box + 10, $box, $box, '#F1F0ED');
            $ops .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im%d Do Q\n", $tw, $th, $M + 8 + ($box - $tw) / 2, $y - $box + 10 + ($box - $th) / 2, count($thumbs) + 1);
        }
        $yy = $y;
        foreach ($nameLines as $i => $l) { $ops .= $text($tx0, $yy, $l, 9.5, true); $yy -= 14; }
        if (!empty($it['options'])) { $ops .= $text($tx0, $yy + 2, (string)$it['options'], 8, false, '#6B6B6B'); }
        $ops .= $text($W - $M - 200, $y, (string)(int)($it['qty'] ?? 1), 9.5, false, '#141414', 'right');
        $ops .= $text($W - $M - 100, $y, of_money((float)($it['unit_price'] ?? 0), $cur), 9.5, false, '#141414', 'right');
        $ops .= $text($W - $M - 8, $y, of_money((float)($it['total'] ?? 0), $cur), 9.5, true, '#141414', 'right');
        $y -= $rowH;
        $ops .= $line($M, $y + 6, $W - $M, $y + 6, '#E5E3DE');
        $y -= 6;
    }

    // Totaux
    if ($y < 210) $newPage();
    $tx = $W - $M - 220;
    $y -= 6;
    $discount = (float)($inv['discount_amount'] ?? 0);
    foreach (array_filter([
        ['Sous-total', of_money((float)($inv['subtotal'] ?? 0), $cur)],
        ['Livraison', (float)($inv['shipping_amount'] ?? 0) > 0 ? of_money((float)$inv['shipping_amount'], $cur) : 'Offerte'],
        $discount > 0 ? ['Remise', '- ' . of_money($discount, $cur)] : null,
    ]) as [$k, $v]) {
        $ops .= $text($tx, $y, $k, 9.5, false, '#6B6B6B');
        $ops .= $text($W - $M - 8, $y, $v, 9.5, false, '#141414', 'right');
        $y -= 16;
    }
    $y -= 6;
    $ops .= $rect($tx - 10, $y - 12, $W - $M - $tx + 10, 28, '#141414');
    $ops .= $text($tx, $y - 2, 'TOTAL', 11, true, '#FFFFFF');
    $ops .= $text($W - $M - 8, $y - 2, of_money((float)($inv['total'] ?? 0), $cur), 12, true, '#FFFFFF', 'right');
    $y -= 40;
    $ops .= $text($M, $y + 28, !empty($inv['paid']) ? 'PAYÉE' . (!empty($inv['payment_reference']) ? '  -  Réf. ' . $inv['payment_reference'] : '') : 'PAIEMENT À RÉCEPTION', 9, true, !empty($inv['paid']) ? '#15803D' : '#C8441A');

    // Pied de page
    $fy = 70;
    $ops .= $line($M, $fy + 22, $W - $M, $fy + 22, '#E5E3DE');
    $legal = (array)($seller['legal'] ?? []);
    if ($legal) { $ops .= $text($M, $fy + 8, implode('   ', $legal), 8, false, '#3A3A3A'); $fy -= 12; }
    $ops .= $text($M, $fy, 'Merci pour votre achat chez ' . (string)($seller['name'] ?? '') . '. Conservez cette facture pour tout retour ou réclamation.', 8, false, '#6B6B6B');
    $ops .= $text($M, $fy - 12, 'Facture émise via Nourú pour le compte du vendeur.', 8, false, '#6B6B6B');
    $pages[] = $ops;

    // Assemblage PDF
    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    $next = 5;
    // Images : Im1 = logo boutique (si présent), Im2… = photos des articles
    $xobjects = [];
    $allImages = array_merge([$logo], $thumbs);
    foreach ($allImages as $idx => $img) {
        if (!$img) continue;
        $objects[$next] = "<< /Type /XObject /Subtype /Image /Width {$img[1]} /Height {$img[2]} /ColorSpace {$img[3]} /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($img[0]) . " >>\nstream\n" . $img[0] . "\nendstream";
        $xobjects[] = '/Im' . ($idx + 1) . " {$next} 0 R";
        $next++;
    }
    $imgRef = $xobjects ? ' /XObject << ' . implode(' ', $xobjects) . ' >>' : '';
    $kids = [];
    $total = count($pages);
    foreach ($pages as $i => $content) {
        $content .= $text($W - $M, 30, 'Page ' . ($i + 1) . '/' . $total, 8, false, '#6B6B6B', 'right');
        $contentId = $next++;
        $pageId = $next++;
        $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $W $H] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>$imgRef >> /Contents $contentId 0 R >>";
        $kids[] = "$pageId 0 R";
    }
    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
    ksort($objects);
    $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $id => $body) {
        $offsets[$id] = strlen($out);
        $out .= "$id 0 obj\n$body\nendobj\n";
    }
    $xref = strlen($out);
    $max = max(array_keys($objects));
    $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= $max; $i++) {
        $out .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
    }
    $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    return $out;
}

function of_issue_invoice(PDO $pdo, string $paymentId, string $shopName, int $boutiqueId = 0): ?array {
    of_ensure_schema($pdo);
    $existing = of_find_invoice($pdo, $paymentId, $shopName);
    if ($existing) return $existing;

    $order = of_order_row($pdo, $paymentId);
    if (!$order) return null;
    $shop = of_shop_row($pdo, $paymentId, $shopName) ?: [];
    $currency = of_s($shop['currency'] ?? $order['currency'] ?? '') ?: 'CDF';

    $items = [];
    $subtotal = 0.0;
    try {
        $withPhoto = of_table_exists($pdo, 'tbl_product') && of_column_exists($pdo, 'tbl_product', 'p_featured_photo');
        $li = $pdo->prepare($withPhoto
            ? 'SELECT o.product_id, o.product_name, o.size, o.color, o.quantity, o.unit_price, p.p_featured_photo FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? AND o.nom_boutique = ? ORDER BY o.id ASC'
            : 'SELECT product_id, product_name, size, color, quantity, unit_price FROM tbl_order WHERE payment_id = ? AND nom_boutique = ? ORDER BY id ASC');
        $li->execute([$paymentId, $shopName]);
        foreach ($li->fetchAll(PDO::FETCH_ASSOC) ?: [] as $line) {
            $qty = max(1, (int)($line['quantity'] ?? 1));
            $unit = (float)($line['unit_price'] ?? 0);
            $subtotal += $qty * $unit;
            $items[] = [
                'product_id' => (int)($line['product_id'] ?? 0),
                'photo_file' => of_product_photo_file(of_s($line['p_featured_photo'] ?? '')),
                'name' => of_s($line['product_name'] ?? 'Article'),
                'options' => trim(implode(' · ', array_filter([of_s($line['size'] ?? ''), of_s($line['color'] ?? '')]))),
                'qty' => $qty,
                'unit_price' => round($unit, 2),
                'total' => round($qty * $unit, 2),
            ];
        }
    } catch (Throwable $e) {}

    $shipping = (float)($shop['shipping_amount'] ?? 0);
    $total = isset($shop['paid_amount']) ? (float)$shop['paid_amount'] : $subtotal + $shipping;
    $discount = max(0, round($subtotal + $shipping - $total, 2));

    $seller = of_seller_profile($pdo, $boutiqueId, $shopName);
    $boutiqueId = (int)($seller['boutique_id'] ?? $boutiqueId);

    $pickup = of_is_pickup(of_s($order['delivery_type'] ?? ''));
    $payload = [
        'payment_id' => $paymentId,
        'order_date' => of_s($order['payment_date'] ?? ''),
        'seller' => $seller,
        'buyer' => [
            'name' => of_s($order['customer_name'] ?? ''),
            'email' => of_s($order['customer_email'] ?? ''),
            'address' => $pickup
                ? 'Retrait en boutique'
                : trim(implode(', ', array_filter([of_s($order['shipping_address'] ?? ''), of_s($order['shipping_commune'] ?? ''), of_s($order['shipping_city'] ?? ''), of_s($order['shipping_country'] ?? '')]))),
        ],
        'items' => $items,
        'currency' => $currency,
        'subtotal' => round($subtotal, 2),
        'shipping_amount' => round($shipping, 2),
        'discount_amount' => $discount,
        'total' => round($total, 2),
        'payment_method' => of_s($shop['payment_method'] ?? $order['payment_method'] ?? ''),
        'payment_reference' => of_s($shop['txnid'] ?? $order['txnid'] ?? ''),
        'paid' => of_is_paid(of_s($shop['payment_status'] ?? $order['payment_status'] ?? '')),
    ];

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $number = of_next_invoice_number($pdo);
        try {
            $pdo->prepare('INSERT INTO nouru_order_invoices (invoice_number, payment_id, boutique_id, nom_boutique, customer_id, currency, subtotal, shipping_amount, discount_amount, total_amount, payload_json) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$number, $paymentId, $boutiqueId, $shopName, (int)($order['customer_id'] ?? 0), $currency, $payload['subtotal'], $payload['shipping_amount'], $discount, $payload['total'], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            $invoice = of_find_invoice($pdo, $paymentId, $shopName);
            if ($invoice) {
                of_record_event($pdo, $paymentId, $boutiqueId, $shopName, 'invoiced', 'Facture émise', ['note' => $number, 'actor_role' => 'system']);
                $pdf = of_invoice_pdf_bytes($invoice);
                $url = of_invoice_pdf_url($number);
                $message = "Facture $number disponible (PDF) · Commande #$paymentId · $shopName · " . of_money($payload['total'], $currency) . '.';
                $mailHtml = of_mail_layout(
                    "Votre facture $number",
                    "Bonjour " . ($payload['buyer']['name'] ?: '') . ",\n\nVeuillez trouver ci-joint la facture de $shopName pour votre commande #$paymentId, d'un montant de " . of_money($payload['total'], $currency) . ".\n\nMerci pour votre confiance.",
                    'Télécharger la facture (PDF)',
                    $url
                );
                of_notify_customer($pdo, (int)($order['customer_id'] ?? 0), $boutiqueId, $message, $payload['buyer']['email'], "Votre facture $number · $shopName", $mailHtml,
                    $pdf !== '' ? [['name' => "$number.pdf", 'content' => $pdf, 'type' => 'application/pdf']] : []);
            }
            return $invoice;
        } catch (Throwable $e) {
            $dup = of_find_invoice($pdo, $paymentId, $shopName);
            if ($dup) return $dup;
            // collision de numéro : nouvel essai
        }
    }
    return null;
}

function of_invoice_html(array $inv): string {
    $e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $cur = (string)($inv['currency'] ?? 'CDF');
    $rows = '';
    foreach (($inv['items'] ?? []) as $it) {
        $rows .= '<tr><td>' . $e($it['name'] ?? '') . (!empty($it['options']) ? '<div class="opt">' . $e($it['options']) . '</div>' : '') . '</td>'
            . '<td class="c">' . (int)($it['qty'] ?? 1) . '</td>'
            . '<td class="r">' . $e(of_money((float)($it['unit_price'] ?? 0), $cur)) . '</td>'
            . '<td class="r">' . $e(of_money((float)($it['total'] ?? 0), $cur)) . '</td></tr>';
    }
    $seller = $inv['seller'] ?? [];
    $buyer = $inv['buyer'] ?? [];
    $issued = !empty($inv['issued_at']) ? date('d/m/Y', strtotime((string)$inv['issued_at'])) : date('d/m/Y');
    $orderDate = !empty($inv['order_date']) ? date('d/m/Y', strtotime((string)$inv['order_date'])) : '';
    $discount = (float)($inv['discount_amount'] ?? 0);
    $paid = !empty($inv['paid']);
    return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<style>*{box-sizing:border-box}body{margin:0;padding:22px;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#141414;background:#fff;font-size:13px;line-height:1.45}'
        . '.top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:2px solid #141414;padding-bottom:14px}'
        . '.brand{font-size:20px;font-weight:800;letter-spacing:-.3px}.muted{color:#6B6B6B}.title{text-align:right}.title b{font-size:18px;display:block}'
        . '.parties{display:flex;gap:16px;margin:18px 0}.party{flex:1;background:#F1F0ED;border-radius:10px;padding:12px}.party h4{margin:0 0 4px;font-size:11px;text-transform:uppercase;letter-spacing:.6px;color:#6B6B6B}'
        . 'table{width:100%;border-collapse:collapse}th{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#6B6B6B;text-align:left;border-bottom:1px solid #E5E3DE;padding:8px 4px}'
        . 'td{border-bottom:1px solid #E5E3DE;padding:9px 4px;vertical-align:top}.c{text-align:center}.r{text-align:right;white-space:nowrap}.opt{color:#6B6B6B;font-size:11px}'
        . '.tot{margin-left:auto;width:min(100%,280px);margin-top:12px}.tot div{display:flex;justify-content:space-between;padding:4px 0}.tot .grand{border-top:2px solid #141414;margin-top:6px;padding-top:8px;font-size:16px;font-weight:800}'
        . '.stamp{display:inline-block;margin-top:14px;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;' . ($paid ? 'background:#E8F5EC;color:#15803D' : 'background:#F1F0ED;color:#6B6B6B') . '}'
        . '.foot{margin-top:22px;color:#6B6B6B;font-size:11px;border-top:1px solid #E5E3DE;padding-top:10px}</style></head><body>'
        . '<div class="top"><div><div class="brand">' . $e($seller['name'] ?? 'Boutique') . '</div><div class="muted">' . $e($seller['address'] ?? '') . '</div><div class="muted">' . $e(trim(($seller['phone'] ?? '') . ' ' . ($seller['email'] ?? ''))) . '</div></div>'
        . '<div class="title"><b>FACTURE</b><div>' . $e($inv['number'] ?? '') . '</div><div class="muted">Émise le ' . $e($issued) . '</div></div></div>'
        . '<div class="parties"><div class="party"><h4>Facturé à</h4><div><b>' . $e($buyer['name'] ?? '') . '</b></div><div>' . $e($buyer['email'] ?? '') . '</div><div class="muted">' . $e($buyer['address'] ?? '') . '</div></div>'
        . '<div class="party"><h4>Commande</h4><div><b>#' . $e($inv['payment_id'] ?? '') . '</b></div><div class="muted">' . ($orderDate !== '' ? 'Passée le ' . $e($orderDate) : '') . '</div><div class="muted">' . $e($inv['payment_method'] ?? '') . '</div></div></div>'
        . '<table><thead><tr><th>Article</th><th class="c">Qté</th><th class="r">Prix unit.</th><th class="r">Total</th></tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<div class="tot"><div><span class="muted">Sous-total</span><span>' . $e(of_money((float)($inv['subtotal'] ?? 0), $cur)) . '</span></div>'
        . '<div><span class="muted">Livraison</span><span>' . $e((float)($inv['shipping_amount'] ?? 0) > 0 ? of_money((float)$inv['shipping_amount'], $cur) : 'Offerte') . '</span></div>'
        . ($discount > 0 ? '<div><span class="muted">Remise</span><span>− ' . $e(of_money($discount, $cur)) . '</span></div>' : '')
        . '<div class="grand"><span>Total</span><span>' . $e(of_money((float)($inv['total'] ?? 0), $cur)) . '</span></div></div>'
        . '<div class="stamp">' . ($paid ? 'Payée' . (!empty($inv['payment_reference']) ? ' · réf. ' . $e($inv['payment_reference']) : '') : 'Paiement à réception') . '</div>'
        . '<div class="foot">Facture émise via Nourú pour le compte du vendeur. Conservez ce document pour toute réclamation ou retour.</div>'
        . '</body></html>';
}

// ─── Transitions ─────────────────────────────────────────────────────────────

/**
 * Applique une étape vendeur : prepare | ship | deliver | invoice.
 * Retourne ['success' => bool, 'error' => ?, 'status' => label, 'stage' => int, 'invoice' => ?]
 */
/**
 * Condition SQL qui désigne la ligne d'UNE boutique dans une commande. L'id n'est pas fiable (souvent 0 :
 * « WHERE id = ? » modifiait alors toutes les commandes d'un coup).
 */
function of_shop_row_where(array $shopRow): array {
    return ['payment_id = ? AND nom_boutique = ?', [of_s($shopRow['payment_id'] ?? ''), of_s($shopRow['nom_boutique'] ?? '')]];
}

function of_apply_step(PDO $pdo, array $shopRow, string $step, array $input, int $actorId): array {
    of_ensure_schema($pdo);
    $paymentId = of_s($shopRow['payment_id'] ?? '');
    $shopName = of_s($shopRow['nom_boutique'] ?? '');
    $boutiqueId = (int)($shopRow['boutique_id'] ?? 0);
    $order = of_order_row($pdo, $paymentId) ?: [];
    $pickup = of_is_pickup(of_s($shopRow['delivery_type'] ?? $order['delivery_type'] ?? ''));
    $stage = of_stage(of_s($shopRow['shipping_status'] ?? ''));
    $paymentStatus = of_s($shopRow['payment_status'] ?? $order['payment_status'] ?? '');
    $paid = of_is_paid($paymentStatus);
    $method = of_norm(of_s($shopRow['payment_method'] ?? $order['payment_method'] ?? ''));
    $cod = (bool)preg_match('/(livraison|cod|cash|especes)/', $method);
    $customerId = (int)($order['customer_id'] ?? $shopRow['customer_id'] ?? 0);
    $email = of_s($order['customer_email'] ?? '');

    if ($stage === -1 || of_is_cancelled($paymentStatus)) return ['success' => false, 'error' => 'Cette commande est annulée : aucune action n\'est possible.'];

    if ($step === 'invoice') {
        if (!$paid && !$cod) return ['success' => false, 'error' => 'La facture est émise une fois le paiement confirmé.'];
        $invoice = of_issue_invoice($pdo, $paymentId, $shopName, $boutiqueId);
        if (!$invoice) return ['success' => false, 'error' => 'Facture impossible à générer pour le moment.'];
        of_publish($paymentId, ['boutique' => $shopName, 'invoice' => $invoice['number']]);
        return ['success' => true, 'status' => of_status_label($stage, $pickup), 'stage' => $stage, 'invoice' => $invoice];
    }

    $targets = ['prepare' => 1, 'ship' => 2, 'deliver' => 3];
    if (!isset($targets[$step])) return ['success' => false, 'error' => 'Action inconnue.'];
    $target = $targets[$step];

    if (!$paid && !$cod) return ['success' => false, 'error' => 'Le paiement n\'est pas encore confirmé. Attendez la confirmation avant de traiter la commande.'];
    if ($stage >= $target) return ['success' => false, 'error' => 'Cette étape est déjà validée (' . of_status_label($stage, $pickup) . ').'];
    if ($target === 3 && $stage < 2) return ['success' => false, 'error' => $pickup ? 'Marquez d\'abord la commande comme prête au retrait.' : 'Expédiez d\'abord la commande avant de confirmer la livraison.'];

    $label = of_status_label($target, $pickup);
    $carrier = mb_substr(of_s($input['carrier'] ?? ''), 0, 120);
    $tracking = mb_substr(of_s($input['tracking_number'] ?? ''), 0, 120);
    $note = mb_substr(of_s($input['note'] ?? ''), 0, 500);

    $values = ['shipping_status' => $label];
    if ($tracking !== '') $values['tracking_number'] = $tracking;
    if ($target === 3 && $cod && !$paid) $values['payment_status'] = 'Payé';
    $sets = [];
    $params = [];
    foreach ($values as $col => $val) {
        if (of_column_exists($pdo, 'tbl_payment_boutique', $col)) { $sets[] = "`$col` = ?"; $params[] = $val; }
    }
    if ($sets) {
        [$where, $whereParams] = of_shop_row_where($shopRow);
        $pdo->prepare('UPDATE tbl_payment_boutique SET ' . implode(', ', $sets) . ' WHERE ' . $where)->execute(array_merge($params, $whereParams));
    }
    // Commande globale : statut le moins avancé de toutes les boutiques
    try {
        $all = $pdo->prepare('SELECT nom_boutique, shipping_status FROM tbl_payment_boutique WHERE payment_id = ?');
        $all->execute([$paymentId]);
        $stages = [];
        foreach ($all->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $stages[] = (string)$r['nom_boutique'] === $shopName ? $target : of_stage(of_s($r['shipping_status'] ?? ''));
        }
        $active = array_filter($stages, static fn($v) => $v >= 0);
        if ($active && of_column_exists($pdo, 'tbl_payment', 'shipping_status')) {
            $pdo->prepare('UPDATE tbl_payment SET shipping_status = ? WHERE payment_id = ?')->execute([of_status_label(min($active), $pickup), $paymentId]);
        }
    } catch (Throwable $e) {}

    of_record_event($pdo, $paymentId, $boutiqueId, $shopName, $step === 'prepare' ? 'preparing' : ($step === 'ship' ? 'shipped' : 'delivered'), $label, [
        'note' => $note, 'carrier' => $carrier, 'tracking_number' => $tracking, 'actor_id' => $actorId, 'actor_role' => 'vendor',
    ]);

    // Messages client
    if ($step === 'prepare') {
        $message = "Commande #$paymentId · $shopName prépare votre commande. Vous serez prévenu dès " . ($pickup ? 'qu\'elle sera prête au retrait.' : 'son expédition.');
        $subject = "Votre commande #$paymentId est en préparation";
    } elseif ($step === 'ship') {
        if ($pickup) {
            $message = "Commande #$paymentId · Vos articles sont prêts au retrait chez $shopName. Présentez votre QR Code en boutique.";
            $subject = "Votre commande #$paymentId est prête au retrait";
        } else {
            $message = "Commande #$paymentId · Votre colis a été expédié par $shopName"
                . ($carrier !== '' ? " via $carrier" : '')
                . ($tracking !== '' ? " (n° de suivi $tracking)" : '') . '. ' . of_eta_label(false);
            $subject = "Votre commande #$paymentId a été expédiée";
        }
    } else {
        $message = "Commande #$paymentId · $shopName indique avoir " . ($pickup ? 'remis vos articles.' : 'livré votre colis.') . ' Confirmez la réception depuis le suivi de commande pour clôturer la commande et donner votre avis.';
        $subject = "Votre commande #$paymentId a été " . ($pickup ? 'remise' : 'livrée') . ' : confirmez la réception';
    }
    if ($note !== '') $message .= ' Message de la boutique : ' . $note;
    of_notify_customer($pdo, $customerId, $boutiqueId, $message, $email, $subject);

    // Facture automatique à l'expédition (norme) et au plus tard à la livraison
    $invoice = null;
    if ($target >= 2) $invoice = of_issue_invoice($pdo, $paymentId, $shopName, $boutiqueId);

    of_publish($paymentId, ['boutique' => $shopName, 'shipping_status' => $label, 'stage' => $target]);
    return ['success' => true, 'status' => $label, 'stage' => $target, 'invoice' => $invoice];
}

// ─── Réception client, retrait QR et avis vérifiés ───────────────────────────

/** Boutiques dont le client a confirmé la réception (ou retrait validé par QR). */
function of_received_shops(array $history): array {
    $out = [];
    foreach ($history as $h) if (($h['code'] ?? '') === 'received') $out[(string)($h['boutique'] ?? '')] = (string)($h['date'] ?? '');
    return $out;
}

function of_shop_owner_id(PDO $pdo, int $boutiqueId, string $shopName): int {
    if (!of_table_exists($pdo, 'tbl_boutiques')) return 0;
    try {
        $st = $pdo->prepare($boutiqueId > 0 ? 'SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1' : 'SELECT id_proprietaire FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1');
        $st->execute([$boutiqueId > 0 ? $boutiqueId : $shopName]);
        return (int)($st->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/** Articles que le client peut noter : achat vérifié + réception confirmée. */
function of_reviewable_items(PDO $pdo, string $paymentId, int $customerId, string $base = ''): array {
    $received = of_received_shops(of_history($pdo, $paymentId));
    if (!$received) return [];
    $hasRating = of_table_exists($pdo, 'tbl_rating');
    $photo = of_table_exists($pdo, 'tbl_product') && of_column_exists($pdo, 'tbl_product', 'p_featured_photo');
    $st = $pdo->prepare($photo
        ? 'SELECT o.product_id, o.product_name, o.nom_boutique, p.p_featured_photo FROM tbl_order o LEFT JOIN tbl_product p ON p.p_id = o.product_id WHERE o.payment_id = ? ORDER BY o.id ASC'
        : 'SELECT product_id, product_name, nom_boutique FROM tbl_order WHERE payment_id = ? ORDER BY id ASC');
    $st->execute([$paymentId]);
    $items = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
        $pid = (int)($r['product_id'] ?? 0);
        if ($pid <= 0 || isset($items[$pid]) || !array_key_exists((string)($r['nom_boutique'] ?? ''), $received)) continue;
        $review = null;
        if ($hasRating) {
            $rv = $pdo->prepare('SELECT rt_id, rating, comment FROM tbl_rating WHERE p_id = ? AND cust_id = ? ORDER BY rt_id DESC LIMIT 1');
            $rv->execute([$pid, $customerId]);
            $review = $rv->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $file = of_s($r['p_featured_photo'] ?? '');
        $items[$pid] = [
            'product_id' => $pid,
            'name' => of_s($r['product_name'] ?? 'Article'),
            'boutique' => of_s($r['nom_boutique'] ?? ''),
            'photo' => $file !== '' ? (preg_match('#^https?:#i', $file) ? $file : rtrim($base, '/') . '/boutique/admin_fin/assets/uploads/' . rawurlencode($file)) : '',
            'reviewed' => (bool)$review,
            'rating' => $review ? (int)$review['rating'] : 0,
            'comment' => $review ? of_s($review['comment'] ?? '') : '',
        ];
    }
    return array_values($items);
}

function of_invite_review(PDO $pdo, string $paymentId, int $customerId, string $email = ''): void {
    $names = array_map(static fn($i) => $i['name'], array_filter(of_reviewable_items($pdo, $paymentId, $customerId), static fn($i) => !$i['reviewed']));
    if (!$names) return;
    $list = implode(', ', array_slice($names, 0, 3)) . (count($names) > 3 ? '…' : '');
    $message = "Donnez votre avis · Commande #$paymentId · Comment trouvez-vous $list ? Votre avis vérifié aide les autres clients.";
    of_notify_customer($pdo, $customerId, 0, $message, $email, 'Votre avis sur votre achat', of_mail_layout('Votre avis compte', "Merci pour votre achat. Notez $list depuis votre suivi de commande Nourú : votre avis sera publié avec la mention « Achat vérifié »."));
}

/** Clôture côté boutique : livrée / retirée + réception confirmée + facture + invitation à donner un avis. */
function of_mark_received(PDO $pdo, array $shopRow, int $actorId, string $actorRole, string $note = ''): void {
    $paymentId = of_s($shopRow['payment_id'] ?? '');
    $shopName = of_s($shopRow['nom_boutique'] ?? '');
    $boutiqueId = (int)($shopRow['boutique_id'] ?? 0);
    $order = of_order_row($pdo, $paymentId) ?: [];
    $pickup = of_is_pickup(of_s($shopRow['delivery_type'] ?? $order['delivery_type'] ?? ''));
    $label = of_status_label(3, $pickup);
    $sets = ['shipping_status' => $label];
    if (!of_is_paid(of_s($shopRow['payment_status'] ?? ''))) $sets['payment_status'] = 'Payé';
    $cols = [];
    $params = [];
    foreach ($sets as $col => $val) if (of_column_exists($pdo, 'tbl_payment_boutique', $col)) { $cols[] = "`$col` = ?"; $params[] = $val; }
    if ($cols && $paymentId !== '' && $shopName !== '') {
        [$where, $whereParams] = of_shop_row_where($shopRow);
        $pdo->prepare('UPDATE tbl_payment_boutique SET ' . implode(', ', $cols) . ' WHERE ' . $where)->execute(array_merge($params, $whereParams));
    }
    if (of_stage(of_s($shopRow['shipping_status'] ?? '')) < 3) {
        of_record_event($pdo, $paymentId, $boutiqueId, $shopName, 'delivered', $label, ['actor_id' => $actorId, 'actor_role' => $actorRole]);
    }
    of_record_event($pdo, $paymentId, $boutiqueId, $shopName, 'received', $pickup ? 'Retrait validé en boutique' : 'Réception confirmée par le client', ['note' => $note, 'actor_id' => $actorId, 'actor_role' => $actorRole]);
    try {
        $all = $pdo->prepare('SELECT shipping_status FROM tbl_payment_boutique WHERE payment_id = ?');
        $all->execute([$paymentId]);
        $stages = array_map(static fn($s) => of_stage((string)$s), $all->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $active = array_filter($stages, static fn($v) => $v >= 0);
        if ($active && min($active) === 3 && of_column_exists($pdo, 'tbl_payment', 'shipping_status')) {
            $pdo->prepare('UPDATE tbl_payment SET shipping_status = ? WHERE payment_id = ?')->execute([$label, $paymentId]);
        }
    } catch (Throwable $e) {}
    if (function_exists('nf_settle_commissions') && function_exists('nf_table_exists') && nf_table_exists($pdo, 'nouru_affiliate_commissions')) {
        try { nf_settle_commissions($pdo, $paymentId); } catch (Throwable $e) {}
    }
    of_issue_invoice($pdo, $paymentId, $shopName, $boutiqueId);
    of_publish($paymentId, ['boutique' => $shopName, 'shipping_status' => $label, 'stage' => 3, 'received' => true]);
}

/** Le client confirme la réception (commande expédiée ou livrée). */
function of_confirm_receipt(PDO $pdo, string $paymentId, int $customerId, string $note = ''): array {
    of_ensure_schema($pdo);
    $order = of_order_row($pdo, $paymentId);
    if (!$order || (int)($order['customer_id'] ?? 0) !== $customerId) return ['success' => false, 'error' => 'Commande introuvable.'];
    if (of_is_pickup(of_s($order['delivery_type'] ?? ''))) return ['success' => false, 'error' => 'Pour un retrait en boutique, la réception est validée au scan de votre QR Code.'];
    $received = of_received_shops(of_history($pdo, $paymentId));
    $st = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE payment_id = ?');
    $st->execute([$paymentId]);
    $done = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $name = of_s($row['nom_boutique'] ?? '');
        if (array_key_exists($name, $received) || of_stage(of_s($row['shipping_status'] ?? '')) < 2) continue;
        of_mark_received($pdo, $row, $customerId, 'customer', $note);
        $done[] = $name;
        $owner = of_shop_owner_id($pdo, (int)($row['boutique_id'] ?? 0), $name);
        if ($owner > 0) of_notify_user($pdo, $owner, "Commande #$paymentId · Le client a confirmé la réception. Commande clôturée.");
    }
    if (!$done) {
        return ['success' => false, 'error' => $received ? 'La réception est déjà confirmée.' : 'Votre commande n\'a pas encore été expédiée.'];
    }
    of_notify_customer($pdo, $customerId, 0, "Commande #$paymentId · Merci, la réception est confirmée. Votre commande est clôturée.");
    of_invite_review($pdo, $paymentId, $customerId, of_s($order['customer_email'] ?? ''));
    return ['success' => true, 'shops' => $done];
}

/** Après validation du QR / code de retrait par le vendeur. */
function of_after_pickup_confirmed(PDO $pdo, string $paymentId, int $boutiqueId, int $actorId): void {
    of_ensure_schema($pdo);
    try {
        $st = $pdo->prepare('SELECT * FROM tbl_payment_boutique WHERE payment_id = ? AND (boutique_id = ? OR nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1)) LIMIT 1');
        $st->execute([$paymentId, $boutiqueId, $boutiqueId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return;
        if (empty($row['boutique_id'])) $row['boutique_id'] = $boutiqueId;
        if (array_key_exists(of_s($row['nom_boutique'] ?? ''), of_received_shops(of_history($pdo, $paymentId)))) return;
        $row['shipping_status'] = of_s($row['shipping_status'] ?? '') === 'Retrait confirme' ? 'Prête au retrait' : ($row['shipping_status'] ?? '');
        of_mark_received($pdo, $row, $actorId, 'vendor');
        $order = of_order_row($pdo, $paymentId) ?: [];
        $customerId = (int)($order['customer_id'] ?? 0);
        $shop = of_s($row['nom_boutique'] ?? '');
        of_notify_customer($pdo, $customerId, 0, "Commande #$paymentId · Retrait validé chez $shop. Merci pour votre achat !", of_s($order['customer_email'] ?? ''), "Retrait confirmé · Commande #$paymentId");
        of_invite_review($pdo, $paymentId, $customerId);
    } catch (Throwable $e) {
        error_log('pickup fulfillment: ' . $e->getMessage());
    }
}

/** Dépôt d'avis réservé aux achats vérifiés et réceptionnés. */
function of_submit_review(PDO $pdo, int $customerId, string $paymentId, int $productId, int $rating, string $comment): array {
    if (!of_table_exists($pdo, 'tbl_rating')) return ['success' => false, 'error' => 'Avis indisponibles pour le moment.'];
    $order = of_order_row($pdo, $paymentId);
    if (!$order || (int)($order['customer_id'] ?? 0) !== $customerId) return ['success' => false, 'error' => 'Commande introuvable.'];
    $item = null;
    foreach (of_reviewable_items($pdo, $paymentId, $customerId) as $it) if ((int)$it['product_id'] === $productId) $item = $it;
    if (!$item) return ['success' => false, 'error' => 'Vous pourrez donner votre avis après avoir confirmé la réception de cet article.'];
    $rating = max(1, min(5, $rating));
    $comment = mb_substr(trim(strip_tags($comment)), 0, 1000);
    $existing = $pdo->prepare('SELECT rt_id FROM tbl_rating WHERE p_id = ? AND cust_id = ? ORDER BY rt_id DESC LIMIT 1');
    $existing->execute([$productId, $customerId]);
    $rtId = (int)($existing->fetchColumn() ?: 0);
    if ($rtId > 0) {
        $pdo->prepare('UPDATE tbl_rating SET rating = ?, comment = ? WHERE rt_id = ? AND cust_id = ?')->execute([$rating, $comment, $rtId, $customerId]);
    } else {
        $pdo->prepare("INSERT INTO tbl_rating (p_id, cust_id, rating, comment, images, date_post) VALUES (?,?,?,?,'[]',NOW())")->execute([$productId, $customerId, $rating, $comment]);
    }
    $owner = of_shop_owner_id($pdo, 0, (string)$item['boutique']);
    if ($owner > 0) of_notify_user($pdo, $owner, "Nouvel avis vérifié · {$item['name']} : $rating/5" . ($comment !== '' ? ' · « ' . mb_strimwidth($comment, 0, 80, '…') . ' »' : ''));
    return ['success' => true, 'updated' => $rtId > 0];
}
// ─── Annulation par le client ───────────────────────────────────────────────

/** Le client peut annuler tant qu'aucune boutique n'a commencé la préparation. */
function of_can_cancel(PDO $pdo, string $paymentId): bool {
    $order = of_order_row($pdo, $paymentId);
    if (!$order || of_is_cancelled(of_s($order['payment_status'] ?? '')) || of_stage(of_s($order['shipping_status'] ?? '')) === -1) return false;
    if (!of_table_exists($pdo, 'tbl_payment_boutique')) return of_stage(of_s($order['shipping_status'] ?? '')) === 0;
    $st = $pdo->prepare('SELECT shipping_status FROM tbl_payment_boutique WHERE payment_id = ?');
    $st->execute([$paymentId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) ?: [] as $status) {
        if (of_stage((string)$status) !== 0) return false;
    }
    return true;
}

function of_cancel_order(PDO $pdo, string $paymentId, int $customerId, string $reason = ''): array {
    of_ensure_schema($pdo);
    $order = of_order_row($pdo, $paymentId);
    if (!$order || (int)($order['customer_id'] ?? 0) !== $customerId) return ['success' => false, 'error' => 'Commande introuvable.'];
    if (!of_can_cancel($pdo, $paymentId)) {
        return ['success' => false, 'error' => 'La boutique a déjà commencé à préparer cette commande. Contactez-la depuis la messagerie pour demander une annulation.'];
    }
    $reason = mb_substr(trim(strip_tags($reason)), 0, 300);
    $paid = of_is_paid(of_s($order['payment_status'] ?? ''));
    $method = of_norm(of_s($order['payment_method'] ?? ''));
    $isWallet = strpos($method, 'wallet') !== false;
    $currency = of_s($order['currency'] ?? '') ?: 'CDF';
    $total = (float)($order['paid_amount'] ?? 0);
    $refund = 'none';

    $owns = !$pdo->inTransaction();
    if ($owns) $pdo->beginTransaction();
    try {
        if (function_exists('nf_release_checkout_resources')) {
            nf_release_checkout_resources($pdo, $paymentId, 'Commande annulée par le client.', true, false);
        }
        if (function_exists('nf_reverse_commissions') && of_table_exists($pdo, 'nouru_affiliate_commissions')) {
            nf_reverse_commissions($pdo, $paymentId, 'Commande annulée par le client.');
        }
        if ($paid && $isWallet && function_exists('nf_wallet_post') && $total > 0) {
            nf_wallet_post($pdo, $customerId, $currency, 'order_refund', 'available', $total, 0, 'payment', $paymentId, 'order:refund:' . $paymentId, 'Remboursement commande ' . $paymentId);
            $refund = 'wallet';
        } elseif ($paid) {
            $refund = 'pending';
        }
        $paymentStatus = $refund === 'wallet' ? 'Remboursé' : ($refund === 'pending' ? 'Remboursement en cours' : 'Annulé');
        $pdo->prepare('UPDATE tbl_payment SET payment_status = ?, shipping_status = ? WHERE payment_id = ? AND customer_id = ?')
            ->execute([$paymentStatus, 'Annulée', $paymentId, $customerId]);
        if (of_table_exists($pdo, 'tbl_payment_boutique')) {
            $pdo->prepare('UPDATE tbl_payment_boutique SET payment_status = ?, shipping_status = ? WHERE payment_id = ?')
                ->execute([$paymentStatus, 'Annulée', $paymentId]);
        }
        if (of_table_exists($pdo, 'nouru_store_pickups')) {
            $pdo->prepare("UPDATE nouru_store_pickups SET status = 'cancelled' WHERE payment_id = ? AND status NOT IN ('confirmed','completed')")->execute([$paymentId]);
        }
        if (of_table_exists($pdo, 'nouru_payment_intents')) {
            $pdo->prepare("UPDATE nouru_payment_intents SET status = 'cancelled', last_status_at = NOW() WHERE payment_id = ? AND status IN ('created','pending')")->execute([$paymentId]);
        }
        if ($owns) $pdo->commit();
    } catch (Throwable $e) {
        if ($owns && $pdo->inTransaction()) $pdo->rollBack();
        error_log('cancel order: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Annulation impossible pour le moment. Réessayez dans un instant.'];
    }

    // Historique + notifications boutique(s) et client
    $shops = [];
    if (of_table_exists($pdo, 'tbl_payment_boutique')) {
        $st = $pdo->prepare('SELECT boutique_id, nom_boutique FROM tbl_payment_boutique WHERE payment_id = ?');
        $st->execute([$paymentId]);
        $shops = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    foreach ($shops as $sh) {
        $name = of_s($sh['nom_boutique'] ?? '');
        of_record_event($pdo, $paymentId, (int)($sh['boutique_id'] ?? 0), $name, 'cancelled', 'Annulée par le client', ['note' => $reason, 'actor_id' => $customerId, 'actor_role' => 'customer']);
        $owner = of_shop_owner_id($pdo, (int)($sh['boutique_id'] ?? 0), $name);
        if ($owner > 0) of_notify_user($pdo, $owner, "Commande #$paymentId · Annulée par le client avant préparation." . ($reason !== '' ? " Motif : $reason" : '') . ' Le stock a été libéré.');
    }
    $refundText = $refund === 'wallet'
        ? ' Le montant de ' . of_money($total, $currency) . ' a été recrédité sur votre Wallet Nourú.'
        : ($refund === 'pending' ? ' Votre remboursement de ' . of_money($total, $currency) . ' est en cours de traitement.' : '');
    of_notify_customer($pdo, $customerId, 0, "Commande #$paymentId · Annulation confirmée." . $refundText, of_s($order['customer_email'] ?? ''), "Annulation de votre commande #$paymentId");
    of_publish($paymentId, ['shipping_status' => 'Annulée', 'stage' => -1, 'cancelled' => true]);
    return ['success' => true, 'refund' => $refund, 'message' => 'Commande annulée.' . $refundText];
}
}
