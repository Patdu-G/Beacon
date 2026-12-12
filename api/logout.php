<?php
/** POST — ends this phone's session and stops its push notifications. Body: {pushToken?} */
require __DIR__ . '/_bootstrap.php';
require_method('POST');
$user = api_user();

db()->prepare('DELETE FROM api_tokens WHERE token_hash = ?')->execute([hash('sha256', bearer_token())]);
if (!empty(input()['pushToken'])) {
    db()->prepare('DELETE FROM push_tokens WHERE token = ? AND user_id = ?')->execute([input()['pushToken'], $user['id']]);
}
json_out(['ok' => true]);
