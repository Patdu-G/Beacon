<?php
require __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');
$me = current_user();
echo json_encode(['marker' => $me ? db_value('get_change_marker', ['p_user_id' => $me['id']]) : null]);
