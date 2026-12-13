<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('GET');
$user = ApiAuth::user();

$id = Api::reportId((string) ($_GET['id'] ?? ''));
$report = $id ? db_row('get_report', [
    'p_report_id' => $id,
    'p_user_id'   => $user['role'] === 'resident' ? (int) $user['user_id'] : null,
]) : null;
if (!$report) Api::fail(404, 'Report not found.');
Api::json(['incident' => Presenter::report($report)]);
