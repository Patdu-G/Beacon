<?php
/**
 * Receives an emergency report from the pop-up on Home and saves it with
 * the create_report procedure. The database then notifies the barangay
 * and the neighbours within 500 m (trigger trg_reports_notify_new).
 */
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

try {
    if (!csrf_ok() || !isset($sosTypes[$_POST['type'] ?? ''])) {
        throw new UserError('Your report wasn’t sent. Please try again.');
    }
    $photo = save_photo($_FILES['photo'] ?? null);
    $num = fn($k) => is_numeric($_POST[$k] ?? null) ? $_POST[$k] : null;

    $out = db_call('create_report', [
        'p_user_id'        => $currentUser['id'],
        'p_incident_type'  => $_POST['type'],
        'p_latitude'       => $num('lat'),
        'p_longitude'      => $num('lng'),
        'p_gps_accuracy_m' => $num('accuracy') === null ? null : (int) round($num('accuracy')),
        'p_purok_id'       => $num('purok_id'),
        'p_description'    => trim((string) ($_POST['note'] ?? '')),
        'p_photo'          => $photo,
    ]);
    $_SESSION['bcn_res_flash'] = ['sent' => (int) $out['p_report_id']];
} catch (UserError $ex) {
    if (!empty($photo)) @unlink(__DIR__ . '/../uploads/incidents/' . $photo);
    $_SESSION['bcn_res_flash'] = ['error' => $ex->getMessage()];
}
header('Location: index.php');
exit;
