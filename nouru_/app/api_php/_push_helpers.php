<?php

if (!function_exists('send_expo_push_to_user')) {
    function send_expo_push_to_user(PDO $pdo, int $userId, string $title, string $body, array $data = []): bool
    {
        if ($userId <= 0 || trim($title) === '' || trim($body) === '') {
            return false;
        }

        try {
            $stmt = $pdo->prepare('SELECT token FROM push_tokens WHERE user_id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $token = trim((string)($stmt->fetchColumn() ?: ''));
            if ($token === '') {
                return false;
            }

            $payload = [
                'to' => $token,
                'title' => $title,
                'body' => $body,
                'data' => !empty($data) ? $data : new stdClass(),
                'sound' => 'default',
                'priority' => 'high',
            ];

            $options = [
                'http' => [
                    'header' => "Content-type: application/json\r\n",
                    'method' => 'POST',
                    'content' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'timeout' => 5,
                    'ignore_errors' => true,
                ],
            ];
            $context = stream_context_create($options);
            $result = @file_get_contents('https://exp.host/--/api/v2/push/send', false, $context);
            return $result !== false;
        } catch (Throwable $e) {
            return false;
        }
    }
}