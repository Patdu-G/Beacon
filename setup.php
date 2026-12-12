<?php
/**
 * BEACON — create the MySQL database and fill it with the sample data.
 * Open http://localhost/Beacon/setup.php and press the button.
 * Works only from this computer (localhost). Running it again RESETS all data.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('setup.php only runs on localhost.');
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/users-data.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/history-data.php';
require_once __DIR__ . '/includes/resident-data.php';

const DEMO_LOGINS = [1 => 'admin@beacon.ph', 2 => 'captain@beacon.ph', 4 => 'responder@beacon.ph', 6 => 'resident@beacon.ph'];

function seed_database(): array
{
    global $alerts;
    $server = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $server->exec('USE `' . DB_NAME . '`');
    $server->exec("SET time_zone = '+08:00'");

    // Schema: run each statement in database/schema.sql
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/database/schema.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $server->exec($stmt);
    }

    $pdo = $server;
    $pdo->beginTransaction();

    // ---------- Users (same 64 accounts as Users & Roles) ----------
    $hash = password_hash(BEACON_DEMO_PASSWORD, PASSWORD_DEFAULT);
    $insUser = $pdo->prepare('INSERT INTO users (id, name, email, password_hash, contact, role, position, purok, address, emergency_name, emergency_contact, prefs, on_duty, duty_since, account)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $byName = [];
    $prefs = json_encode(['sms' => true, 'push' => true, 'advisories' => false]);
    foreach (users_seed() as $u) {
        $isRes = $u['role'] === 'resident';
        $email = DEMO_LOGINS[$u['id']] ?? null;
        $extra = $u['id'] === 6 ? ['Blk 4 Lot 12, Rizal St.', 'Maria Dela Cruz (wife)', '09187654321'] : ['', '', ''];
        $onDuty = $u['role'] === 'responder' && in_array($u['name'], ['Pedro Reyes', 'Rico Valdez'], true);
        $insUser->execute([
            $u['id'], $u['name'], $email, $email ? $hash : null, $u['contact'], $u['role'],
            $isRes ? '' : $u['position'], $isRes ? $u['position'] : null,
            $extra[0], $extra[1], $extra[2], $prefs,
            $onDuty ? 1 : 0, $onDuty ? '2026-12-11 08:00:00' : null, $u['account'],
        ]);
        $byName[$u['name']] = $u['id'];
    }

    // ---------- Incidents (Incident History, moved 2 days later so the newest is Dec 11) ----------
    $shift = fn(?string $t) => $t ? date('Y-m-d H:i:s', strtotime($t . ' +2 days')) : null;
    $insInc = $pdo->prepare('INSERT INTO incidents (id, type, status, purok, landmark, reporter_id, reporter_name, reporter_contact, responder_id, note, photo,
                               outcome, injuries, resolution_note, reported_at, responded_at, arrived_at, resolved_at)
                             VALUES (:id, :type, :status, :purok, :landmark, :reporter_id, :reporter_name, :reporter_contact, :responder_id, :note, :photo,
                               :outcome, :injuries, :resolution_note, :reported_at, :responded_at, :arrived_at, :resolved_at)
                             ON DUPLICATE KEY UPDATE type = VALUES(type), status = VALUES(status), purok = VALUES(purok), landmark = VALUES(landmark),
                               reporter_id = VALUES(reporter_id), reporter_name = VALUES(reporter_name), reporter_contact = VALUES(reporter_contact),
                               responder_id = VALUES(responder_id), note = VALUES(note), photo = VALUES(photo), outcome = VALUES(outcome),
                               injuries = VALUES(injuries), resolution_note = VALUES(resolution_note), reported_at = VALUES(reported_at),
                               responded_at = VALUES(responded_at), arrived_at = VALUES(arrived_at), resolved_at = VALUES(resolved_at)');
    $count = 0;
    foreach (incident_history() as $r) {
        $resolved = $r['status'] === 'resolved';
        $responded = $shift($r['responded_at']);
        $insInc->execute([
            'id' => $r['id'], 'type' => $r['type'], 'status' => $r['status'], 'purok' => $r['purok'],
            'landmark' => preg_replace('/,\s*Purok \d$/', '', (string) $r['landmark']),
            'reporter_id' => $byName[$r['reporter']] ?? null, 'reporter_name' => $r['reporter'], 'reporter_contact' => $r['contact'],
            'responder_id' => $r['responder'] ? ($byName[$r['responder']] ?? null) : null,
            'note' => (string) $r['description'], 'photo' => $r['photo'] ? basename($r['photo']) : null,
            'outcome' => $resolved ? 'resolved_on_site' : null, 'injuries' => $resolved ? 0 : null, 'resolution_note' => $resolved ? $r['notes'] : null,
            'reported_at' => $shift($r['reported_at']), 'responded_at' => $responded,
            'arrived_at' => $resolved && $responded ? date('Y-m-d H:i:s', strtotime($responded . ' +3 minutes')) : null,
            'resolved_at' => $shift($r['resolved_at']),
        ]);
        $count++;
    }

    // ---------- Juan Dela Cruz's own reports (resident web sample data) ----------
    $juan = $byName['Juan Dela Cruz'];
    $juanContact = '09177774521';
    foreach (resident_reports_seed() as $r) {
        $day = substr($r['sent_at'], 0, 10);
        $at  = fn(int $i) => isset($r['timeline'][$i]) ? date('Y-m-d H:i:s', strtotime($day . ' ' . $r['timeline'][$i][1])) : null;
        if ($r['id'] === 'BCN-0142') {
            // Keep it waiting for a responder (matches the dashboard and responder RS-01), with Juan's note and photo
            $pdo->prepare('UPDATE incidents SET reporter_id = ?, reporter_contact = ?, landmark = ?, note = ?, photo = ? WHERE id = ?')
                ->execute([$juan, $juanContact, $r['landmark'], $r['note'], $r['photo'], $r['id']]);
            continue;
        }
        $resolved = $r['status'] === 'resolved';
        $insInc->execute([
            'id' => $r['id'], 'type' => $r['type'], 'status' => $r['status'], 'purok' => $r['purok'], 'landmark' => $r['landmark'],
            'reporter_id' => $juan, 'reporter_name' => 'Juan Dela Cruz', 'reporter_contact' => $juanContact,
            'responder_id' => $byName[$r['responder']['name']] ?? null,
            'note' => $r['note'], 'photo' => $r['photo'],
            'outcome' => $resolved ? ($r['type'] === 'crime' ? 'turned_over' : 'resolved_on_site') : null,
            'injuries' => $resolved ? 0 : null, 'resolution_note' => $resolved ? end($r['timeline'])[2] : null,
            'reported_at' => $r['sent_at'] . ':00', 'responded_at' => $at(2),
            'arrived_at' => $resolved && $at(2) ? date('Y-m-d H:i:s', strtotime($at(2) . ' +5 minutes')) : null,
            'resolved_at' => $resolved ? $at(3) : null,
        ]);
        $count++;
    }

    // ---------- Alerts ----------
    $insAlert = $pdo->prepare('INSERT INTO alerts (id, kind, title, body, summary, status_text, is_live, incident_id, area_label, area_purok, steps, updates, issued_at)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($alerts as $a) {
        $isFire = $a['id'] === 'fire-purok3';
        $insAlert->execute([
            $a['id'], $a['kind'], $a['title'], $a['body'], $a['summary'],
            $isFire ? null : $a['status'], $a['live'] ? 1 : 0, $isFire ? 'BCN-0142' : null,
            $a['area']['label'], $isFire ? 'Purok 3' : null,
            json_encode($a['steps'], JSON_UNESCAPED_UNICODE), json_encode($a['updates'], JSON_UNESCAPED_UNICODE),
            $a['issued'] . ':00',
        ]);
    }

    $pdo->commit();
    return [
        'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'incidents' => (int) $pdo->query('SELECT COUNT(*) FROM incidents')->fetchColumn(),
        'alerts' => (int) $pdo->query('SELECT COUNT(*) FROM alerts')->fetchColumn(),
    ];
}

// ---------- Page ----------
$result = null;
$error  = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    try {
        $result = seed_database();
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$exists = false;
try {
    $check = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $exists = (bool) $check->query("SHOW TABLES LIKE 'incidents'")->fetchColumn();
} catch (Throwable $e) {
    if (!$error && !str_contains($e->getMessage(), 'Unknown database')) $error = $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Database setup · BEACON</title>
  <style>
    body { font: 15px/1.5 system-ui, sans-serif; max-width: 640px; margin: 48px auto; padding: 0 20px; color: #1f1f1f; }
    h1 { font-size: 24px; }
    .box { padding: 14px 16px; border-radius: 10px; margin: 16px 0; }
    .ok { background: #e7f6ec; color: #15803d; } .err { background: #fdecee; color: #c8102e; } .warn { background: #fff4cc; color: #7a5a00; }
    button { padding: 12px 20px; border: 0; border-radius: 10px; background: #c8102e; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
    code { background: #f3f0ec; padding: 2px 6px; border-radius: 4px; }
  </style>
</head>
<body>
  <h1>BEACON database setup</h1>
  <p>Creates the <code><?= htmlspecialchars(DB_NAME) ?></code> database in MySQL and fills it with the sample users, incidents and alerts.</p>

  <?php if ($result): ?>
    <div class="box ok" id="setup-result">Done. <?= $result['users'] ?> users, <?= $result['incidents'] ?> incidents and <?= $result['alerts'] ?> alerts were added.</div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="box err" id="setup-error"><strong>Couldn’t set up the database:</strong> <?= htmlspecialchars($error) ?><br>
      Check that <strong>MySQL</strong> is started in the XAMPP Control Panel and that the login in <code>includes/config.php</code> is right.</div>
  <?php endif; ?>

  <?php if ($exists && !$result): ?>
    <div class="box warn">The database already exists. Running setup again <strong>deletes all data</strong> (reports, accounts, changes) and puts the sample data back.</div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="confirm" value="yes">
    <button type="submit"><?= $exists ? 'Reset database to sample data' : 'Create database' ?></button>
  </form>
  <p>Demo logins (password <code><?= BEACON_DEMO_PASSWORD ?></code>): admin@beacon.ph · captain@beacon.ph · responder@beacon.ph · resident@beacon.ph</p>
</body>
</html>
