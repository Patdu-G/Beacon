<?php
/** POST {current, password, confirm} — 8–12 characters with letters, numbers and a symbol. */
require __DIR__ . '/_bootstrap.php';
require_method('POST');
$user = api_user();
$in = input();
$pw = (string) ($in['password'] ?? '');
$errors = [];
if (!$user['password_hash'] || !password_verify((string) ($in['current'] ?? ''), $user['password_hash'])) $errors['current'] = 'That’s not your current password.';
if (strlen($pw) < 8 || strlen($pw) > 12 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw) || !preg_match('/[^A-Za-z\d]/', $pw)) {
    $errors['password'] = 'Use 8–12 characters with letters, numbers and a symbol.';
}
if ($pw !== (string) ($in['confirm'] ?? '')) $errors['confirm'] = 'Passwords don’t match.';
if ($errors) fail(422, 'Please fix the highlighted fields.', $errors);

db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $user['id']]);
// Sign out other phones, keep this one
db()->prepare('DELETE FROM api_tokens WHERE user_id = ? AND token_hash <> ?')->execute([$user['id'], hash('sha256', bearer_token())]);
json_out(['ok' => true]);
