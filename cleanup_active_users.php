<?php
require_once __DIR__ . '/style/admin/inc/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

try {
	$stmt = $pdo->prepare("DELETE FROM tbl_active_users WHERE last_seen < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
	$stmt->execute();
	$deleted = $stmt->rowCount();

	echo json_encode([
		'status' => 'ok',
		'deleted' => $deleted
	]);
} catch (Exception $e) {
	$logLine = date('c') . " CLEANUP_ACTIVE_USERS_ERROR " . $e->getMessage() . "\n";
	@file_put_contents(__DIR__ . '/style/admin/inc/analytics_debug.log', $logLine, FILE_APPEND);
	error_log($logLine);
	http_response_code(500);
	echo json_encode([
		'status' => 'error',
		'message' => 'cleanup_failed'
	]);
}

exit;
