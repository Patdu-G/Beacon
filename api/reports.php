<?php
require __DIR__ . '/_bootstrap.php';
$method = Api::allow('GET', 'POST');
$user = ApiAuth::user('resident');
$me = (int) $user['user_id'];

if ($method === 'POST') {
    $in = Api::input();
    $type = (string) ($in['type'] ?? '');
    if (!isset(Presenter::TYPES[$type])) Api::fail(422, 'Choose fire, medical, crime or disaster.', ['type' => 'Choose a type.']);

    $lat = filter_var($in['lat'] ?? '', FILTER_VALIDATE_FLOAT);
    $lng = filter_var($in['lng'] ?? '', FILTER_VALIDATE_FLOAT);
    $acc = filter_var($in['accuracy'] ?? '', FILTER_VALIDATE_INT);
    $hasGps = $lat !== false && $lng !== false;

    $photo = !empty($in['photo_base64'])
        ? save_photo_base64((string) $in['photo_base64'])
        : save_photo($_FILES['photo'] ?? null);
    $result = db_call('create_report', [
        'p_user_id'        => $me,
        'p_incident_type'  => $type,
        'p_latitude'       => $hasGps ? round($lat, 7) : $user['home_latitude'],
        'p_longitude'      => $hasGps ? round($lng, 7) : $user['home_longitude'],
        'p_gps_accuracy_m' => $hasGps && $acc !== false ? max(0, $acc) : null,
        'p_purok_id'       => null,
        'p_description'    => mb_substr(trim((string) ($in['note'] ?? '')), 0, 500),
        'p_photo'          => $photo,
    ]);
    $id = (int) $result['p_report_id'];

    Push::send([], strtoupper(Presenter::TYPES[$type]) . ' ALERT', 'Reported by ' . $user['full_name'], ['incidentId' => Presenter::code($id), 'kind' => 'new-incident'], true);
    Api::json(['report' => Presenter::report(db_row('get_report', ['p_report_id' => $id]))], 201);
}

$statuses = ['all' => null, 'active' => 'open', 'resolved' => 'resolved'];
$filter = array_key_exists($_GET['filter'] ?? '', $statuses) ? $_GET['filter'] : 'all';
$rows = db_rows('search_reports', ['p_status' => $statuses[$filter], 'p_user_id' => $me, 'p_limit' => 100]);
$count = fn(?string $status) => (int) db_value('count_reports', ['p_status' => $status, 'p_user_id' => $me]);

Api::json([
    'reports' => array_map([Presenter::class, 'report'], $rows),
    'counts' => ['all' => $count(null), 'active' => $count('open'), 'resolved' => $count('resolved')],
]);
