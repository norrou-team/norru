<?php
// tools/backfill_device_type.php
// Usage: php tools/backfill_device_type.php BOUTIQUE_ID [days_back]
// Example: php tools/backfill_device_type.php 123 1  (backfill today & yesterday)

if (php_sapi_name() !== 'cli') {
    echo "This script must be run from CLI.\n";
    exit(1);
}

$bd = $argv[1] ?? null;
$days = isset($argv[2]) ? (int)$argv[2] : 1; // backfill N days (0 => today only)
if (!$bd) {
  echo "Usage: php backfill_device_type.php BOUTIQUE_ID [days_back]\n";
  exit(1);
}
$boutique_id = (int)$bd;
$days_back = max(0, $days);

$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

function detect_device_type($ua) {
    if (!$ua) return 'other';
    $u = strtolower($ua);
    if (stripos($u,'ipad') !== false) return 'tablet';
    if (stripos($u,'android') !== false && stripos($u,'mobile') === false) return 'tablet';
    if (stripos($u,'mobile') !== false) return 'mobile';
    if (stripos($u,'iphone') !== false) return 'mobile';
    if (stripos($u,'windows phone') !== false) return 'mobile';
    if (stripos($u,'tablet') !== false) return 'tablet';
    if (stripos($u,'mozilla')!==false || stripos($u,'chrome')!==false || stripos($u,'safari')!==false || stripos($u,'firefox')!==false || stripos($u,'edge')!==false) return 'desktop';
    return 'other';
}

$dates = [];
for ($i = 0; $i <= $days_back; $i++) {
  $dates[] = date('Y-m-d', strtotime("-{$i} days"));
}

echo "Backfilling device_type for boutique={$boutique_id} on dates: " . implode(',', $dates) . "\n";

// Process in batches to avoid locking too long
$batchSize = 1000;
foreach ($dates as $day) {
  echo "Processing day: {$day}\n";
  // Count rows needing update (device_type NULL or empty)
  $countStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at)=? AND (device_type IS NULL OR device_type='')");
  $countStmt->execute([$boutique_id, $day]);
  $total = (int)$countStmt->fetchColumn();
  echo "Rows to update: {$total}\n";
  $offset = 0;
  while ($offset < $total) {
    $sel = $pdo->prepare("SELECT id, user_agent FROM tbl_analytics_events WHERE boutique_id = ? AND DATE(created_at)=? AND (device_type IS NULL OR device_type='') ORDER BY id ASC LIMIT ? OFFSET ?");
    $sel->execute([$boutique_id, $day, $batchSize, $offset]);
    $rows = $sel->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) break;
    $pdo->beginTransaction();
    try {
      $upd = $pdo->prepare("UPDATE tbl_analytics_events SET device_type = ? WHERE id = ?");
      foreach ($rows as $r) {
        $dt = detect_device_type($r['user_agent'] ?? '');
        $upd->execute([$dt, $r['id']]);
      }
      $pdo->commit();
      echo "Updated batch offset={$offset} size=".count($rows)."\n";
    } catch (Exception $e) {
      $pdo->rollBack();
      echo "Batch failed: " . $e->getMessage() . "\n";
      break;
    }
    $offset += count($rows);
  }
}
echo "Backfill complete.\n";
