<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$projectRoot = dirname($root);
$envPaths = [$root . '/.env', $projectRoot . '/.env'];
foreach ($envPaths as $envPath) {
    if (!is_file($envPath)) continue;
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        if (getenv(trim($key)) === false) putenv(trim($key) . '=' . trim($value, " \t\n\r\0\x0B\"'"));
    }
}

$configPath = dirname($root, 2) . '/style/admin/inc/config.php';
require $configPath;

$dbName = getenv('DB_NAME') ?: 'kimrah';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS');
if ($dbPass === false) $dbPass = '';
$dbHost = getenv('DB_HOST') ?: 'localhost';
$charset = getenv('DB_CHARSET') ?: 'utf8mb4';

$options = getopt('', ['file:', 'database:', 'drop-existing']);
$sqlFile = isset($options['file']) ? (string)$options['file'] : '';
$targetDb = isset($options['database']) ? (string)$options['database'] : ($dbName . '_restore_test');
$dropExisting = array_key_exists('drop-existing', $options);

if ($sqlFile === '' || !is_file($sqlFile)) {
    fwrite(STDERR, "Backup SQL introuvable. Utilisez --file=CHEMIN_DUMP.sql\n");
    exit(2);
}

$serverDsn = sprintf('mysql:host=%s;charset=%s', $dbHost, $charset);
$serverPdo = new PDO($serverDsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if ($dropExisting) {
    $serverPdo->exec('DROP DATABASE IF EXISTS `' . str_replace('`', '``', $targetDb) . '`');
}
$serverPdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $targetDb) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

$candidates = [
    getenv('MYSQL_BIN') ?: '',
    'mysql',
    'C:/xampp/mysql/bin/mysql.exe',
];

$mysqlBin = '';
foreach ($candidates as $candidate) {
    if ($candidate === '') continue;
    if (stripos($candidate, 'mysql') !== false && is_file($candidate)) {
        $mysqlBin = $candidate;
        break;
    }
    if (stripos($candidate, 'mysql') !== false && stripos($candidate, '.exe') === false) {
        $probe = @shell_exec('where ' . escapeshellarg($candidate) . ' 2>NUL');
        if (is_string($probe) && trim($probe) !== '') {
            $mysqlBin = trim(strtok($probe, PHP_EOL));
            break;
        }
    }
}

if ($mysqlBin === '') {
    fwrite(STDERR, "Client mysql introuvable. Definissez MYSQL_BIN dans .env.\n");
    exit(2);
}

$command = escapeshellarg($mysqlBin)
    . ' --host=' . escapeshellarg((string)$dbHost)
    . ' --user=' . escapeshellarg((string)$dbUser);
if ($dbPass !== '') {
    $command .= ' --password=' . escapeshellarg((string)$dbPass);
}
$command .= ' ' . escapeshellarg($targetDb);

$descriptorSpec = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$process = proc_open($command, $descriptorSpec, $pipes, $root);
if (!is_resource($process)) {
    fwrite(STDERR, "Impossible de lancer mysql pour restaurer le dump.\n");
    exit(1);
}

$handle = fopen($sqlFile, 'rb');
if (!is_resource($handle)) {
    proc_terminate($process);
    fwrite(STDERR, "Impossible d'ouvrir le dump SQL.\n");
    exit(1);
}

while (!feof($handle)) {
    $chunk = fread($handle, 1024 * 1024);
    if ($chunk === false) break;
    fwrite($pipes[0], $chunk);
}
fclose($handle);
fclose($pipes[0]);

$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);

$code = proc_close($process);
if ($code !== 0) {
    fwrite(STDERR, trim($stderr !== '' ? $stderr : $stdout) . PHP_EOL);
    exit($code);
}

$checkPdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=%s', $dbHost, $targetDb, $charset),
    $dbUser,
    $dbPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$tableCount = (int)($checkPdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn() ?: 0);

echo json_encode([
    'success' => true,
    'database' => $targetDb,
    'sql_file' => $sqlFile,
    'table_count' => $tableCount,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;