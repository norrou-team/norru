<?php
require_once __DIR__ . '/_livekit_common.php';

$input = lk_input();
$event = lk_s($input['event'] ?? $input['type'] ?? '');
$room = lk_s($input['room']['name'] ?? $input['room'] ?? '');
$identity = lk_s($input['participant']['identity'] ?? $input['identity'] ?? '');

try {
    if ($room === '') lk_json(['success' => false, 'error' => 'room_required'], 422);
    lk_bootstrap($pdo);
    $st = $pdo->prepare('SELECT id FROM nouru_live_events WHERE stream_room = ? LIMIT 1');
    $st->execute([$room]);
    $liveId = (int)($st->fetchColumn() ?: 0);
    if ($liveId <= 0) lk_json(['success' => true, 'ignored' => true]);

    if (stripos($event, 'participant') !== false && stripos($event, 'joined') !== false && $identity !== '') {
        $key = hash('sha256', $room . ':' . $identity);
        $pdo->prepare("INSERT INTO nouru_live_viewers (live_id, session_key, user_id, last_seen) VALUES (?, ?, NULL, NOW()) ON DUPLICATE KEY UPDATE last_seen = NOW(), left_at = NULL")
            ->execute([$liveId, $key]);
    }

    if (stripos($event, 'participant') !== false && (stripos($event, 'left') !== false || stripos($event, 'disconnected') !== false) && $identity !== '') {
        $key = hash('sha256', $room . ':' . $identity);
        $pdo->prepare('UPDATE nouru_live_viewers SET left_at = NOW() WHERE live_id = ? AND session_key = ?')
            ->execute([$liveId, $key]);
    }

    if (stripos($event, 'room_finished') !== false || stripos($event, 'egress_ended') !== false) {
        $pdo->prepare("UPDATE nouru_live_events SET status = 'ended', ended_at = COALESCE(ended_at, NOW()), updated_at = NOW() WHERE id = ?")
            ->execute([$liveId]);
    }

    lk_json(['success' => true, 'live_id' => $liveId, 'event' => $event]);
} catch (Throwable $e) {
    error_log('livekit webhook error: ' . $e->getMessage());
    lk_json(['success' => false, 'error' => 'server_error'], 500);
}
