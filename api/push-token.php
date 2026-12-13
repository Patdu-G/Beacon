<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('POST');
ApiAuth::user();
$token = (string) (Api::input()['token'] ?? '');
if (!preg_match('/^Expo(nent)?PushToken\[[^\]]+\]$/', $token)) Api::fail(422, 'Not an Expo push token.');
Api::json(['ok' => true, 'saved' => Push::enabled()]);
