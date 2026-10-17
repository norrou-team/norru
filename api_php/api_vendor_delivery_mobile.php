<?php
require_once __DIR__ . '/_security_bootstrap.php'; // compression gzip des réponses
/**
 * Dedicated mobile delivery API entrypoint.
 *
 * It intentionally delegates to api_vendor_admin_mobile.php so the legacy
 * delivery business rules stay in one place while the mobile app can migrate
 * to a clean delivery-specific endpoint.
 */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && empty($_GET['section'])) {
    $_GET['section'] = 'delivery';
}

require_once __DIR__ . '/api_vendor_admin_mobile.php';
