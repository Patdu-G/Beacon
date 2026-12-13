<?php
require __DIR__ . '/_bootstrap.php';
$method = Api::allow('GET', 'POST');
$user = ApiAuth::user('resident', 'responder');
$me = (int) $user['user_id'];
$prefs = null;

if ($method === 'POST') {
    $in = Api::input();
    $errors = [];
    $args = [
        'p_actor_id' => $me, 'p_user_id' => $me,
        'p_first_name' => $user['first_name'], 'p_middle_name' => $user['middle_name'], 'p_last_name' => $user['last_name'],
        'p_gender' => $user['gender'], 'p_birth_date' => $user['birth_date'], 'p_mobile_no' => $user['mobile_no'],
        'p_purok_id' => (int) $user['purok_id'], 'p_street' => $user['street'], 'p_house_no' => (int) $user['house_no'],
        'p_emergency_contact_name' => null, 'p_emergency_contact_no' => null,
    ];

    if (array_key_exists('name', $in) && trim((string) $in['name']) !== $user['full_name']) {
        $words = preg_split('/\s+/', trim((string) $in['name']), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_values(array_filter($words, fn($w) => !preg_match('/^[A-Za-z]\.$/', $w)));
        if (count($words) < 2 || mb_strlen(implode(' ', $words)) > 150) {
            $errors['name'] = 'Enter your first and last name.';
        } else {
            $args['p_last_name'] = array_pop($words);
            $args['p_first_name'] = implode(' ', $words);
        }
    }
    if (array_key_exists('contact', $in)) {
        $mobile = mobile_for_db((string) $in['contact']);
        if (!preg_match('/^\+639\d{9}$/', $mobile)) $errors['contact'] = 'Enter a valid mobile number (09XX XXX XXXX).';
        else $args['p_mobile_no'] = $mobile;
    }
    if (array_key_exists('purok', $in) && $user['role'] === 'resident') {
        $purok = array_search((string) $in['purok'], array_column(puroks(), 'name', 'purok_id'), true);
        if ($purok === false) $errors['purok'] = 'Select your purok.';
        else $args['p_purok_id'] = (int) $purok;
    }
    if (array_key_exists('address', $in)) {
        $address = trim((string) $in['address']);
        if (!preg_match('/^(\d{1,3})\b\s*(.*)$/s', $address, $m) || (int) $m[1] < 1) {
            $errors['address'] = 'Start with your house number (up to 3 digits), then the street.';
        } elseif (mb_strlen($m[2]) > 150) {
            $errors['address'] = 'Keep the street under 150 characters.';
        } else {
            $args['p_house_no'] = (int) $m[1];
            $args['p_street'] = trim($m[2], " ,") ?: null;
        }
    }
    if (array_key_exists('emergencyName', $in)) {
        $name = trim((string) $in['emergencyName']);
        if (mb_strlen($name) > 150) $errors['emergencyName'] = 'Keep it under 150 characters.';
        elseif ($name !== '') $args['p_emergency_contact_name'] = $name;
    }
    if (array_key_exists('emergencyContact', $in) && trim((string) $in['emergencyContact']) !== '') {
        $mobile = mobile_for_db((string) $in['emergencyContact']);
        if (!preg_match('/^\+639\d{9}$/', $mobile)) $errors['emergencyContact'] = 'Enter a valid mobile number (09XX XXX XXXX).';
        else $args['p_emergency_contact_no'] = $mobile;
    }
    if (isset($in['prefs']) && is_array($in['prefs'])) {
        $prefs = array_map('boolval', array_intersect_key($in['prefs'], ['sms' => 1, 'push' => 1, 'advisories' => 1]));
    }
    if ($errors) Api::fail(422, 'Please fix the highlighted fields.', $errors);

    $profileKeys = ['name', 'contact', 'purok', 'address', 'emergencyName', 'emergencyContact'];
    if (array_intersect($profileKeys, array_keys($in))) db_call('update_user', $args);
    if (array_key_exists('onDuty', $in) && $user['role'] === 'responder') {
        db_call('set_duty', ['p_responder_id' => $me, 'p_on_duty' => (bool) $in['onDuty']]);
    }
    $user = ApiAuth::refresh();
}

$out = ['user' => Presenter::user($user)];
if ($prefs) $out['user']['prefs'] = $prefs + $out['user']['prefs'];

if ($user['role'] === 'responder') {
    $mine = array_values(array_filter(
        db_rows('responder_summary', ['p_from' => date('Y-m-01')]),
        fn($r) => $r['responder_name'] === $user['full_name']
    ));
    $active = array_filter(db_rows('get_live_reports'), fn($r) => (int) $r['responder_id'] === $me && $r['status'] === 'responding');
    $out['stats'] = [
        'respondedThisMonth' => (int) ($mine[0]['handled'] ?? 0),
        'avgResponseMin' => isset($mine[0]['avg_response_min']) ? (int) round((float) $mine[0]['avg_response_min']) : null,
        'active' => count($active),
    ];
}
Api::json($out);
