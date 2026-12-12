<?php
/** POST {email, password} → {token, user}. Residents, responders and staff all use this. */
require __DIR__ . '/_bootstrap.php';
require_method('POST');

$email = strtolower(trim((string) (input()['email'] ?? '')));
$password = (string) (input()['password'] ?? '');
if ($email === '' || $password === '') fail(422, 'Enter your email and password.');

$st = db()->prepare('SELECT * FROM users WHERE email = ?');
$st->execute([$email]);
$user = $st->fetch();

if (!$user || !$user['password_hash'] || !password_verify($password, $user['password_hash'])) {
    usleep(300000); // slow down password guessing a little
    fail(401, 'Incorrect email or password.');
}
if ($user['account'] === 'pending')  fail(403, 'Your account is waiting for verification by the barangay. Please check back later.');
if ($user['account'] === 'rejected') fail(403, 'Your account was not approved. Please visit the barangay hall.');
if (!in_array($user['role'], ['resident', 'responder'], true)) fail(403, 'This app is for residents and responders. Officials use the web dashboard.');

$token = bin2hex(random_bytes(32));
db()->prepare('INSERT INTO api_tokens (token_hash, user_id, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? DAY))')
    ->execute([hash('sha256', $token), $user['id'], API_TOKEN_DAYS]);

json_out(['token' => $token, 'user' => user_out($user)]);
