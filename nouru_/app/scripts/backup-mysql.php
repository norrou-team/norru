<?php
declare(strict_types=1);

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
if (!is_file($configPath)) {
    fwrite(STDERR, "Configuration DB introuvable: $configPath\n");
    exit(2);
}
require $configPath;

$dbName = defined('DB_NAME') ? DB_NAME : (getenv('DB_NAME') ?: 'kimrah');
$dbUser = defined('DB_USER') ? DB_USER : (getenv('DB_USER') ?: 'root');
$dbPass = defined('DB_PASS') ? DB_PASS : (getenv('DB_PASS') ?: '');
$dbHost = defined('DB_HOST') ? DB_HOST : (getenv('DB_HOST') ?: 'localhost');

$backupDir = $root . '/backups/mysql';
if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true) && !is_dir($backupDir)) {
    fwrite(STDERR, "Impossible de creer le dossier backup: $backupDir\n");
    exit(2);
}
$outFile = $backupDir . '/nouru-' . date('Ymd-His') . '.sql';
$candidates = [
    getenv('MYSQLDUMP_BIN') ?: '',
    'mysqldump',
    'C:/xampp/mysql/bin/mysqldump.exe',
];
$bin = '';
foreach ($candidates as $candidate) {
    if ($candidate === '') continue;
    if (stripos($candidate, 'mysqldump') === false || is_file($candidate)) {
        $bin = $candidate;
        break;
    }
    $probe = @shell_exec('where ' . escapeshellarg($candidate) . ' 2>NUL');
    if (is_string($probe) && trim($probe) !== '') {
        $bin = trim(strtok($probe, PHP_EOL));
        break;
    }
}
if ($bin === '') {
    fwrite(STDERR, "mysqldump introuvable. Definissez MYSQLDUMP_BIN dans .env.\n");
    exit(2);
}

$args = [
    escapeshellarg($bin),
    '--single-transaction',
    '--quick',
    '--routines',
    '--triggers',
    '-h' . escapeshellarg((string)$dbHost),
    '-u' . escapeshellarg((string)$dbUser),
];
if ((string)$dbPass !== '') $args[] = '-p' . escapeshellarg((string)$dbPass);
$args[] = escapeshellarg((string)$dbName);
$cmd = implode(' ', $args) . ' > ' . escapeshellarg($outFile);
exec($cmd, $lines, $code);
if ($code !== 0 || !is_file($outFile) || filesize($outFile) <= 0) {
    @unlink($outFile);
    fwrite(STDERR, "Backup MySQL echoue. Code: $code\n");
    exit(1);
}
echo json_encode(['success' => true, 'file' => $outFile, 'bytes' => filesize($outFile)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;