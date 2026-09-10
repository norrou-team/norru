<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS tbl_vendor_auto_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    boutique_id INT NOT NULL,
    vendor_id INT NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    message TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_vendor_auto_reply_boutique (boutique_id),
    KEY idx_vendor_auto_reply_vendor (vendor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$duplicates = $pdo->query("
    SELECT cust_id, boutique_id, GROUP_CONCAT(conv_id ORDER BY last_update DESC, conv_id DESC) AS ids
    FROM tbl_conversations
    WHERE cust_id > 0 AND boutique_id > 0
    GROUP BY cust_id, boutique_id
    HAVING COUNT(*) > 1
")->fetchAll(PDO::FETCH_ASSOC) ?: [];

$merged = 0;
$pdo->beginTransaction();
try {
    foreach ($duplicates as $duplicate) {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)($duplicate['ids'] ?? '')))));
        if (count($ids) < 2) continue;
        $keep = array_shift($ids);
        foreach ($ids as $obsoleteId) {
            $pdo->prepare('UPDATE tbl_messages SET conv_id = ? WHERE conv_id = ?')->execute([$keep, $obsoleteId]);
            $pdo->prepare('DELETE FROM tbl_conversations WHERE conv_id = ?')->execute([$obsoleteId]);
            $merged++;
        }
        $last = $pdo->prepare('SELECT message, created_at FROM tbl_messages WHERE conv_id = ? ORDER BY created_at DESC, msg_id DESC LIMIT 1');
        $last->execute([$keep]);
        $message = $last->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($message) {
            $pdo->prepare('UPDATE tbl_conversations SET last_message = ?, last_update = ? WHERE conv_id = ?')
                ->execute([(string)$message['message'], (string)$message['created_at'], $keep]);
        }
    }

    $index = $pdo->query("SHOW INDEX FROM tbl_conversations WHERE Key_name = 'uniq_customer_boutique'");
    if (!$index || !$index->fetchColumn()) {
        $pdo->exec('ALTER TABLE tbl_conversations ADD UNIQUE KEY uniq_customer_boutique (cust_id, boutique_id)');
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Conversation integrity migration failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

echo json_encode([
    'success' => true,
    'merged_conversations' => $merged,
    'unique_index' => 'uniq_customer_boutique',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;