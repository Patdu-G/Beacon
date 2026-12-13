<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('POST');
$user = ApiAuth::user();
$in = Api::input();
$pw = (string) ($in['password'] ?? '');

$errors = [];
$account = db_row('get_login', ['p_email' => $user['email']]);
if (!$account || !password_verify((string) ($in['current'] ?? ''), $account['password_hash'])) {
    $errors['current'] = 'That’s not your current password.';
}
if ($problem = password_problem($pw)) $errors['password'] = $problem;
if ($pw !== (string) ($in['confirm'] ?? '')) $errors['confirm'] = 'Passwords don’t match.';
if ($errors) Api::fail(422, 'Please fix the highlighted fields.', $errors);

db_call('change_password', ['p_user_id' => (int) $user['user_id'], 'p_password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);
Api::json(['ok' => true]);
