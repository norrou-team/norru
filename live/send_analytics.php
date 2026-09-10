<?php
// Simple analytics endpoint (stub) — append events to a log file.
// Note: in production, use a proper analytics pipeline/db.

header('Content-Type: application/json');

$payload = file_get_contents('php://input');
if(!$payload){ echo json_encode(['success'=>false,'error'=>'no_payload']); exit; }

$data = json_decode($payload, true);
if(!$data){ echo json_encode(['success'=>false,'error'=>'invalid_json']); exit; }

$logLine = json_encode([ 'ts'=>date('c'), 'remote'=>\$_SERVER['REMOTE_ADDR'] ?? 'cli', 'payload'=>$data ]) . PHP_EOL;
file_put_contents(__DIR__ . '/analytics.log', $logLine, FILE_APPEND | LOCK_EX);

echo json_encode(['success'=>true]);
