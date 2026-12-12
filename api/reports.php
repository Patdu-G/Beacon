<?php
/**
 * Residents' own reports.
 * GET  ?filter=all|active|resolved → {reports, counts}
 * POST multipart: type, note?, lat?, lng?, accuracy?, landmark?, photo? → {report}   (Figma R-02 → R-03)
 */
require __DIR__ . '/_bootstrap.php';
$method = require_method('GET', 'POST');
$user = api_user('resident');

if ($method === 'POST') {
    $in = input();
    $type = (string) ($in['type'] ?? '');
    if (!isset($incidentTypes[$type])) fail(422, 'Choose fire, medical, crime or disaster.', ['type' => 'Choose a type.']);
    $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 200);
    $landmark = mb_substr(trim((string) ($in['landmark'] ?? '')), 0, 120) ?: null;
    $lat = filter_var($in['lat'] ?? '', FILTER_VALIDATE_FLOAT);
    $lng = filter_var($in['lng'] ?? '', FILTER_VALIDATE_FLOAT);
    $acc = filter_var($in['accuracy'] ?? '', FILTER_VALIDATE_INT);
    $hasGps = $lat !== false && $lng !== false && $lat > 4 && $lat < 22 && $lng > 116 && $lng < 127;

    // Next ID (retry if two reports arrive at the same moment)
    for ($try = 0; ; $try++) {
        $n = (int) db()->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id, 5) AS UNSIGNED)), 0) FROM incidents")->fetchColumn() + 1;
        $id = sprintf('BCN-%04d', $n);
        try {
            db()->prepare('INSERT INTO incidents (id, type, status, purok, landmark, reporter_id, reporter_name, reporter_contact, note, lat, lng, accuracy_m, reported_at)
                           VALUES (?, ?, "received", ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())')
                ->execute([$id, $type, $user['purok'] ?: 'Purok 1', $landmark, $user['id'], $user['name'], $user['contact'], $note,
                           $hasGps ? round($lat, 6) : null, $hasGps ? round($lng, 6) : null, $hasGps && $acc !== false ? $acc : null]);
            break;
        } catch (PDOException $e) {
            if ($try >= 3 || $e->getCode() !== '23000') throw $e;
        }
    }

    $photo = save_photo($_FILES['photo'] ?? null, $id);
    if ($photo) db()->prepare('UPDATE incidents SET photo = ? WHERE id = ?')->execute([$photo, $id]);

    // Alert on-duty responders and officials (the hall alarm rings until a responder accepts)
    $label = $incidentTypes[$type]['label'];
    $staff = db()->query("SELECT id FROM users WHERE account = 'verified' AND ((role = 'responder' AND on_duty = 1) OR role IN ('official', 'admin'))")->fetchAll(PDO::FETCH_COLUMN);
    push_to($staff, strtoupper($label) . ' ALERT · ' . ($user['purok'] ?: 'Brgy. Wawa'), 'Reported by ' . $user['name'] . ($note ? ' · “' . mb_substr($note, 0, 60) . '”' : ''), ['incidentId' => $id, 'kind' => 'new-incident'], true);

    json_out(['report' => incident_out(find_incident($id))], 201);
}

// GET
$filter = $_GET['filter'] ?? 'all';
$where = ['all' => '', 'active' => " AND i.status <> 'resolved'", 'resolved' => " AND i.status = 'resolved'"][$filter] ?? '';
$st = db()->prepare(INCIDENT_SELECT . " WHERE i.reporter_id = ?$where ORDER BY i.reported_at DESC");
$st->execute([$user['id']]);
$reports = array_map('incident_out', $st->fetchAll());

$c = db()->prepare("SELECT COUNT(*) AS all_n, SUM(status <> 'resolved') AS active_n, SUM(status = 'resolved') AS resolved_n FROM incidents WHERE reporter_id = ?");
$c->execute([$user['id']]);
$c = $c->fetch();
json_out(['reports' => $reports, 'counts' => ['all' => (int) $c['all_n'], 'active' => (int) $c['active_n'], 'resolved' => (int) $c['resolved_n']]]);
