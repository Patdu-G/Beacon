<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('POST');

$in = Api::input();
$email = strtolower(trim((string) ($in['email'] ?? '')));
$password = (string) ($in['password'] ?? '');
if ($email === '' || $password === '') Api::fail(422, 'Enter your email and password.');

$account = db_row('get_login', ['p_email' => $email]);
if (!$account || !password_verify($password, $account['password_hash'])) {
    usleep(300000);
    Api::fail(401, 'Incorrect email or password.');
}
if ($account['account_status'] !== 'verified') {
    Api::fail(403, 'Your account is waiting for verification by the barangay. Please check back later.');
}
if (!in_array($account['role'], ['resident', 'responder'], true)) {
    Api::fail(403, 'This app is for residents and responders. Officials use the web dashboard.');
}

$userId = (int) $account['user_id'];
db_call('record_activity', ['p_user_id' => $userId]);
Api::json(['token' => ApiToken::issue($userId), 'user' => Presenter::user(db_row('get_user', ['p_user_id' => $userId]))]);
