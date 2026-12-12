<?php
require __DIR__ . '/includes/auth.php';

$me = current_user();
if ($me && $_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    db_call('mark_notifications_read', ['p_user_id' => $me['id']]);
}
http_response_code(204);
