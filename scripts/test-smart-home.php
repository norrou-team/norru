<?php
declare(strict_types=1);

$sessionPath = __DIR__ . '/.sessions';
if (!is_dir($sessionPath)) mkdir($sessionPath, 0775, true);
session_save_path($sessionPath);
session_id('nouru-smart-home-test-20260615');
session_start();

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';
require_once dirname(__DIR__) . '/api_php/_recommendation_engine.php';

function expect_true(bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}

$anonymous = shr_home_payload($pdo, 0, '', 6, ['country' => 'CD', 'city' => 'Kinshasa'], true);
expect_true(($anonymous['success'] ?? false) === true, 'anonymous payload');
expect_true(($anonymous['model'] ?? '') === 'hybrid-v2', 'model version');
expect_true(($anonymous['profile']['level'] ?? '') === 'anonymous', 'anonymous profile level');
expect_true(isset($anonymous['sections']['recommended'], $anonymous['sections']['national_trending']), 'required sections');

$customerId = (int)$pdo->query('SELECT cust_id FROM tbl_customer ORDER BY cust_id ASC LIMIT 1')->fetchColumn();
if ($customerId > 0) {
    $connected = shr_home_payload($pdo, $customerId, '', 6, [], true);
    expect_true(in_array($connected['profile']['level'] ?? '', ['new', 'active'], true), 'connected profile level');
    $st = $pdo->prepare('SELECT COUNT(*) FROM nouru_user_interest_profiles WHERE cust_id = ?');
    $st->execute([$customerId]);
    expect_true((int)$st->fetchColumn() === 1, 'interest profile persisted');
}

echo "Smart home tests passed: anonymous, connected profile, sections, persistence.\n";
