<?php
/**
 * Téléchargement d'une facture PDF via lien signé (?n=FAC-2026-000001&t=<jeton>).
 * Le jeton HMAC est propre à chaque facture : le lien peut être ouvert depuis l'app, le navigateur ou l'e-mail.
 */
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';
require_once __DIR__ . '/_order_fulfillment.php';

$number = trim((string)($_GET['n'] ?? ''));
$token = trim((string)($_GET['t'] ?? ''));

if ($number === '' || !preg_match('/^FAC-\d{4}-\d{6}$/', $number) || $token === '' || !hash_equals(of_invoice_token($number), $token)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Lien de facture invalide ou expiré.';
    exit;
}

$invoice = of_find_invoice_by_number($pdo, $number);
if (!$invoice) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Facture introuvable.';
    exit;
}

$pdf = of_invoice_pdf_bytes($invoice);
if ($pdf === '') {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Facture momentanément indisponible.';
    exit;
}

header('Content-Type: application/pdf');
header('Content-Disposition: ' . (isset($_GET['download']) ? 'attachment' : 'inline') . '; filename="' . $number . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, max-age=3600');
echo $pdf;
