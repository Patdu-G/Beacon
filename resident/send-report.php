<?php
/**
 * Receives an emergency report from the confirm modal on Home (Figma RW-02)
 * and sends the resident back to Home, which shows "Report sent" (RW-03).
 * TODO: insert into the incidents table and notify officials / sound the hall alarm.
 */
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$type = $_POST['type'] ?? '';
if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '') || !isset($sosTypes[$type])) {
    $_SESSION['bcn_res_flash'] = ['error' => 'Your report wasn’t sent. Please try again.'];
    header('Location: index.php');
    exit;
}

$note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 200);

// Browser GPS (optional): keep only values inside the Philippines' rough bounds
$lat = filter_var($_POST['lat'] ?? '', FILTER_VALIDATE_FLOAT);
$lng = filter_var($_POST['lng'] ?? '', FILTER_VALIDATE_FLOAT);
$acc = filter_var($_POST['accuracy'] ?? '', FILTER_VALIDATE_INT);
$gps = ($lat !== false && $lng !== false && $lat > 4 && $lat < 22 && $lng > 116 && $lng < 127)
    ? ['lat' => round($lat, 6), 'lng' => round($lng, 6), 'accuracy' => $acc !== false ? $acc : null]
    : null;

// Next ID after the highest one in the resident's reports and the dashboard's incidents
$reports = resident_reports();
$nums = array_map(fn($id) => (int) substr($id, 4), array_merge(array_keys($reports), array_column($incidents, 'id')));
$id = sprintf('BCN-%04d', max($nums) + 1);

// Optional photo: JPG, PNG or WebP up to 5 MB, saved as uploads/incidents/<ID>.<ext>
$photo = null;
$file = $_FILES['photo'] ?? null;
if ($file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 5 * 1024 * 1024) {
    $info = @getimagesize($file['tmp_name']);
    $exts = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info && isset($exts[$info[2]])) {
        $dir = __DIR__ . '/../uploads/incidents/';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = $id . '.' . $exts[$info[2]];
        if (move_uploaded_file($file['tmp_name'], $dir . $name)) $photo = $name;
    }
}

$time = date('g:i A');
$report = [
    'id' => $id, 'type' => $type, 'purok' => $currentUser['purok'], 'landmark' => null,
    'sent_at' => date('Y-m-d H:i:s'), 'status' => 'received',
    'note' => $note, 'photo' => $photo, 'gps' => $gps, 'responder' => null,
    'timeline' => [
        ['Report sent', $time, $gps ? 'Your GPS location was shared' : 'Your purok was shared'],
        ['Received by Barangay Wawa', $time, 'Hall alarm turned on'],
    ],
];
resident_reports_save([$id => $report] + $reports);

$_SESSION['bcn_res_flash'] = ['sent' => $id];
header('Location: index.php');
exit;
