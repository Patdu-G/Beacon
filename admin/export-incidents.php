<?php
// CSV export of Incident History, using the same filters as the table.
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
require_login();

$filters = history_filters($_GET);
$rows    = filter_incidents(incident_history(), $filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="beacon-incidents-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (· and — characters)
fputcsv($out, ['ID', 'Type', 'Location', 'Reported by', 'Date reported', 'Responder', 'Resolved', 'Status']);
foreach ($rows as $r) {
    fputcsv($out, [
        '#' . $r['id'],
        $incidentTypes[$r['type']]['label'],
        $r['purok'],
        $r['reporter'],
        $r['reported_at'],
        $r['responder'] ?? '',
        $r['resolved_at'] ?? '',
        ucfirst($r['status']),
    ]);
}
fclose($out);
