<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('GET');
$user = ApiAuth::user('resident', 'responder');

$rows = db_rows('get_notifications', ['p_user_id' => (int) $user['user_id'], 'p_limit' => 30]);
$items = array_values(array_filter(array_map(fn($n) => Presenter::notification($n, $user['role']), $rows)));
Api::json(['items' => $items, 'unread' => (int) ($rows[0]['unread_count'] ?? 0)]);
