<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('GET');
$user = ApiAuth::user();

$rows = $user['role'] === 'resident' ? db_rows('get_alerts', ['p_user_id' => (int) $user['user_id']]) : [];
$alerts = array_map([Presenter::class, 'alert'], $rows);

if (isset($_GET['id'])) {
    $id = Presenter::code(Api::reportId((string) $_GET['id']));
    foreach ($alerts as $a) {
        if ($a['id'] === $id) {
            Api::json(['alert' => $a, 'hotlines' => array_map([Presenter::class, 'hotline'], db_rows('get_hotlines'))]);
        }
    }
    Api::fail(404, 'This alert may have expired.');
}

usort($alerts, fn($a, $b) => [$b['live'], $b['issuedAt']] <=> [$a['live'], $a['issuedAt']]);
Api::json(['alerts' => $alerts]);
