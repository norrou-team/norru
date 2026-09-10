<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/style/admin/inc/config.php';

if (!isset($pdo) || !$pdo instanceof PDO) {
    fwrite(STDERR, "Connexion PDO indisponible.\n");
    exit(1);
}

$conversationColumns = $pdo->query('SHOW COLUMNS FROM tbl_conversations');
$conversationSchema = $conversationColumns ? $conversationColumns->fetchAll(PDO::FETCH_ASSOC) : [];
$convIdSchema = null;
foreach ($conversationSchema as $column) {
    if (($column['Field'] ?? '') === 'conv_id') $convIdSchema = $column;
}

// Some legacy installations created conv_id without PRIMARY KEY/AUTO_INCREMENT,
// producing many rows with conv_id=0. Rebuild only that broken shape.
if ($convIdSchema && ($convIdSchema['Key'] ?? '') !== 'PRI') {
    $sourceRows = $pdo->query('SELECT * FROM tbl_conversations ORDER BY last_update DESC');
    $groups = [];
    foreach ($sourceRows ? $sourceRows->fetchAll(PDO::FETCH_ASSOC) : [] as $row) {
        $custId = (int)($row['cust_id'] ?? 0);
        $boutiqueId = (int)($row['boutique_id'] ?? 0);
        if ($custId <= 0 || $boutiqueId <= 0) continue;
        $key = $custId . ':' . $boutiqueId;
        if (!isset($groups[$key])) $groups[$key] = $row;
    }

    $maxConversationId = (int)($pdo->query('SELECT GREATEST(COALESCE(MAX(conv_id),0), (SELECT COALESCE(MAX(conv_id),0) FROM tbl_messages)) FROM tbl_conversations')->fetchColumn() ?: 0);
    $pdo->beginTransaction();
    try {
        $rebuilt = [];
        foreach ($groups as $row) {
            $custId = (int)$row['cust_id'];
            $boutiqueId = (int)$row['boutique_id'];
            $ownerStmt = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
            $ownerStmt->execute([$boutiqueId]);
            $ownerId = (int)($ownerStmt->fetchColumn() ?: 0);
            $newId = ++$maxConversationId;
            if ($ownerId > 0) {
                $move = $pdo->prepare('UPDATE tbl_messages SET conv_id = ? WHERE (sender_id = ? AND (receiver_id = ? OR receiver_id = ?)) OR ((sender_id = ? OR sender_id = ?) AND receiver_id = ?)');
                $move->execute([$newId, $custId, $ownerId, $boutiqueId, $ownerId, $boutiqueId, $custId]);
            }
            $row['conv_id'] = $newId;
            $rebuilt[] = $row;
        }

        $pdo->exec('DELETE FROM tbl_conversations');
        $insert = $pdo->prepare('INSERT INTO tbl_conversations (conv_id, cust_id, boutique_id, last_message, last_update, status, archived_by_cust, archived_by_vendor) VALUES (?,?,?,?,?,?,?,?)');
        foreach ($rebuilt as $row) {
            $insert->execute([
                (int)$row['conv_id'], (int)$row['cust_id'], (int)$row['boutique_id'],
                $row['last_message'] ?? null, $row['last_update'] ?? date('Y-m-d H:i:s'),
                $row['status'] ?? 'active', (int)($row['archived_by_cust'] ?? 0), (int)($row['archived_by_vendor'] ?? 0),
            ]);
        }
        $pdo->commit();
        $pdo->exec('ALTER TABLE tbl_conversations MODIFY conv_id INT NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (conv_id)');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

// Merge legacy duplicate conversations before enforcing the canonical key.
for ($pass = 0; $pass < 10; $pass++) {
    $duplicates = $pdo->query("SELECT cust_id, boutique_id, GROUP_CONCAT(conv_id ORDER BY last_update DESC, conv_id DESC) ids
        FROM tbl_conversations WHERE cust_id > 0 AND boutique_id > 0
        GROUP BY cust_id, boutique_id HAVING COUNT(*) > 1");
    $rows = $duplicates ? $duplicates->fetchAll(PDO::FETCH_ASSOC) : [];
    if (!$rows) break;
    foreach ($rows as $duplicate) {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)$duplicate['ids']))));
        $keep = array_shift($ids);
        if (!$keep) continue;
        foreach ($ids as $oldId) {
            $pdo->prepare('UPDATE tbl_messages SET conv_id = ? WHERE conv_id = ?')->execute([$keep, $oldId]);
            $pdo->prepare('DELETE FROM tbl_conversations WHERE conv_id = ?')->execute([$oldId]);
        }
    }
}

$remaining = $pdo->query("SELECT cust_id, boutique_id, COUNT(*) total, MIN(conv_id) min_conv_id, MAX(conv_id) max_conv_id FROM tbl_conversations GROUP BY cust_id, boutique_id HAVING total > 1");
$remainingRows = $remaining ? $remaining->fetchAll(PDO::FETCH_ASSOC) : [];
if ($remainingRows) {
    fwrite(STDERR, 'Doublons conversations restants: ' . json_encode($remainingRows) . PHP_EOL);
    exit(1);
}

$migration = dirname(__DIR__, 3) . '/sql/2026_06_12_affiliation_messaging_upgrade.sql';
$sql = file_get_contents($migration);
if (!is_string($sql) || trim($sql) === '') {
    fwrite(STDERR, "Migration introuvable: $migration\n");
    exit(1);
}

$sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
$statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
foreach ($statements as $statement) {
    $statement = trim($statement);
    if ($statement === '') continue;
    $pdo->exec($statement);
}

echo "Migration NOURU 2026-06-12 appliquee.\n";
