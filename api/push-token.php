<?php
/** POST {token, platform} — remembers this phone's Expo push token for the signed-in user. */
require __DIR__ . '/_bootstrap.php';
require_method('POST');
$user = api_user();
$token = (string) (input()['token'] ?? '');
if (!preg_match('/^Expo(nent)?PushToken\[[^\]]+\]$/', $token)) fail(422, 'Not an Expo push token.');
db()->prepare('INSERT INTO push_tokens (token, user_id, platform) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform)')
    ->execute([$token, $user['id'], substr((string) (input()['platform'] ?? ''), 0, 10)]);
json_out(['ok' => true]);
