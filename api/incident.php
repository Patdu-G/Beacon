<?php
/** GET ?id=BCN-0142 → {incident}. Residents can open only their own reports. */
require __DIR__ . '/_bootstrap.php';
require_method('GET');
$user = api_user();
$incident = find_incident((string) ($_GET['id'] ?? ''));
if (!$incident || !can_view_incident($user, $incident)) fail(404, 'Report not found.');
json_out(['incident' => incident_out($incident)]);
