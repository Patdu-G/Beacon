<?php
/**
 * The Alerts tab feed (Figma R-07 / RS-12), built from alerts and incidents.
 * GET → {items: [{id, kind, title, meta, at, target: {screen, id}}]}
 */
require __DIR__ . '/_bootstrap.php';
require_method('GET');
$user = api_user('resident', 'responder');
$items = [];

foreach (db()->query('SELECT * FROM alerts ORDER BY issued_at DESC LIMIT 10')->fetchAll() as $a) {
    $items[] = ['id' => 'alert-' . $a['id'], 'kind' => $a['kind'] === 'advisory' ? 'advisory' : 'alert', 'icon' => $a['kind'],
                'title' => $a['title'], 'meta' => 'Barangay Wawa', 'at' => iso($a['issued_at']), 'target' => ['screen' => 'alert', 'id' => $a['id']]];
}

if ($user['role'] === 'resident') {
    $st = db()->prepare(INCIDENT_SELECT . ' WHERE i.reporter_id = ? ORDER BY i.reported_at DESC LIMIT 10');
    $st->execute([$user['id']]);
    foreach ($st->fetchAll() as $i) {
        $t = ['screen' => 'report', 'id' => $i['id']];
        $items[] = ['id' => $i['id'] . '-received', 'kind' => 'received', 'icon' => 'check', 'title' => 'Barangay Wawa received your report', 'meta' => '#' . $i['id'], 'at' => iso($i['reported_at']), 'target' => $t];
        if ($i['responded_at']) $items[] = ['id' => $i['id'] . '-responding', 'kind' => 'responding', 'icon' => 'reports', 'title' => 'Report #' . $i['id'] . ' is now Responding', 'meta' => $i['responder_name'] . ' is on the way', 'at' => iso($i['responded_at']), 'target' => $t];
        if ($i['resolved_at']) $items[] = ['id' => $i['id'] . '-resolved', 'kind' => 'resolved', 'icon' => 'check', 'title' => 'Report #' . $i['id'] . ' was resolved', 'meta' => $incidentTypes[$i['type']]['label'], 'at' => iso($i['resolved_at']), 'target' => $t];
    }
} else {
    foreach (db()->query(INCIDENT_SELECT . " WHERE i.status = 'received' ORDER BY i.reported_at DESC")->fetchAll() as $i) {
        $items[] = ['id' => $i['id'] . '-new', 'kind' => 'new-incident', 'icon' => $i['type'], 'title' => 'New ' . strtolower($incidentTypes[$i['type']]['label']) . ' alert · ' . $i['purok'], 'meta' => $i['reporter_name'], 'at' => iso($i['reported_at']), 'target' => ['screen' => 'incident', 'id' => $i['id']]];
    }
    $st = db()->prepare(INCIDENT_SELECT . " WHERE i.responder_id = ? AND i.status = 'resolved' ORDER BY i.resolved_at DESC LIMIT 5");
    $st->execute([$user['id']]);
    foreach ($st->fetchAll() as $i) {
        $items[] = ['id' => $i['id'] . '-done', 'kind' => 'resolved', 'icon' => 'check', 'title' => 'You resolved #' . $i['id'] . ' · ' . $incidentTypes[$i['type']]['label'], 'meta' => $i['purok'], 'at' => iso($i['resolved_at']), 'target' => ['screen' => 'incident', 'id' => $i['id']]];
    }
}

usort($items, fn($a, $b) => strcmp($b['at'], $a['at']));
json_out(['items' => array_slice($items, 0, 30)]);
