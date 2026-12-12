<?php
/**
 * Alerts from the barangay.
 * GET          → {alerts}           newest first (live ones on top)
 * GET ?id=...  → {alert, hotlines}  (Figma R-06 / RW-06)
 */
require __DIR__ . '/_bootstrap.php';
require_method('GET');
api_user();

function alert_out(array $a): array
{
    $status = $a['status_text'];
    if ($a['incident_id']) { // live status follows the incident
        $s = db()->prepare('SELECT status FROM incidents WHERE id = ?');
        $s->execute([$a['incident_id']]);
        $status = ['received' => 'Waiting for a responder', 'responding' => 'Responders on the way', 'resolved' => 'Resolved'][$s->fetchColumn()] ?? $status;
    }
    return [
        'id' => $a['id'], 'kind' => $a['kind'], 'live' => (bool) $a['is_live'],
        'title' => $a['title'], 'body' => $a['body'], 'summary' => $a['summary'], 'status' => $status,
        'incidentId' => $a['incident_id'], 'area' => ['label' => $a['area_label'], 'purok' => $a['area_purok']],
        'steps' => json_decode($a['steps'], true) ?: [],
        'updates' => array_map(fn($u) => ['at' => iso($u[0]), 'text' => $u[1]], json_decode($a['updates'], true) ?: []),
        'issuedAt' => iso($a['issued_at']),
    ];
}

if (isset($_GET['id'])) {
    $st = db()->prepare('SELECT * FROM alerts WHERE id = ?');
    $st->execute([$_GET['id']]);
    $a = $st->fetch();
    if (!$a) fail(404, 'This alert may have expired.');
    json_out(['alert' => alert_out($a), 'hotlines' => $hotlines]);
}
json_out(['alerts' => array_map('alert_out', db()->query('SELECT * FROM alerts ORDER BY is_live DESC, issued_at DESC')->fetchAll())]);
