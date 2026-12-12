<?php
/**
 * GET  → the signed-in user (+ responder stats).
 * POST → update profile. Body (any of): name, contact, purok, address, emergencyName, emergencyContact,
 *        prefs {sms, push, advisories}, onDuty (responders).
 */
require __DIR__ . '/_bootstrap.php';
$method = require_method('GET', 'POST');
$user = api_user('resident', 'responder');
$puroks = array_keys($purokPoints);

if ($method === 'POST') {
    $in = input();
    $set = [];
    $errors = [];
    $mobile = fn($v) => preg_replace('/\D/', '', (string) $v);
    $okMobile = fn($d) => preg_match('/^(0?9\d{9}|639\d{9})$/', $d);
    $normal = fn($d) => '0' . substr($d, -10);

    if (array_key_exists('name', $in)) {
        $v = trim((string) $in['name']);
        if ($v === '' || mb_strlen($v) > 80) $errors['name'] = 'Enter your full name.'; else $set['name'] = $v;
    }
    if (array_key_exists('contact', $in)) {
        $d = $mobile($in['contact']);
        if (!$okMobile($d)) $errors['contact'] = 'Enter a valid mobile number (09XX XXX XXXX).'; else $set['contact'] = $normal($d);
    }
    if (array_key_exists('purok', $in) && $user['role'] === 'resident') {
        if (!in_array($in['purok'], $puroks, true)) $errors['purok'] = 'Select your purok.'; else $set['purok'] = $in['purok'];
    }
    foreach (['address' => 120, 'emergencyName' => 80] as $k => $max) {
        if (array_key_exists($k, $in)) {
            $v = trim((string) $in[$k]);
            if (mb_strlen($v) > $max) $errors[$k] = "Keep it under $max characters."; else $set[$k === 'address' ? 'address' : 'emergency_name'] = $v;
        }
    }
    if (array_key_exists('emergencyContact', $in)) {
        $d = $mobile($in['emergencyContact']);
        if ($d !== '' && !$okMobile($d)) $errors['emergencyContact'] = 'Enter a valid mobile number (09XX XXX XXXX).';
        else $set['emergency_contact'] = $d === '' ? '' : $normal($d);
    }
    if (isset($in['prefs']) && is_array($in['prefs'])) {
        $p = json_decode($user['prefs'] ?? '', true) ?: [];
        foreach (['sms', 'push', 'advisories'] as $k) if (array_key_exists($k, $in['prefs'])) $p[$k] = (bool) $in['prefs'][$k];
        $set['prefs'] = json_encode($p);
    }
    if (array_key_exists('onDuty', $in) && $user['role'] === 'responder') {
        $on = (bool) $in['onDuty'];
        $set['on_duty'] = $on ? 1 : 0;
        if ($on && !$user['on_duty']) $set['duty_since'] = date('Y-m-d H:i:s');
        if (!$on) $set['duty_since'] = null;
    }
    if ($errors) fail(422, 'Please fix the highlighted fields.', $errors);

    if ($set) {
        $cols = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($set)));
        db()->prepare("UPDATE users SET $cols WHERE id = ?")->execute([...array_values($set), $user['id']]);
    }
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$user['id']]);
    $user = $st->fetch();
}

$out = ['user' => user_out($user)];
if ($user['role'] === 'responder') {
    $st = db()->prepare("SELECT
        SUM(responded_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS month_count,
        ROUND(AVG(CASE WHEN responded_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, reported_at, responded_at) END) / 60) AS avg_min,
        SUM(status = 'responding') AS active
        FROM incidents WHERE responder_id = ?");
    $st->execute([$user['id']]);
    $s = $st->fetch();
    $out['stats'] = ['respondedThisMonth' => (int) $s['month_count'], 'avgResponseMin' => $s['avg_min'] !== null ? (int) $s['avg_min'] : null, 'active' => (int) $s['active']];
}
json_out($out);
