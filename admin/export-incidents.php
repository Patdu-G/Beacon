<?php
// CSV export of Incident History, using the same filters as the table.
// Reads 5,000 reports at a time so even a million rows never fill the server's memory.
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
require_login();

$args = filter_args(history_filters($_GET));
set_time_limit(0);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="beacon-reports-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (· and — characters)
fputcsv($out, ['ID', 'Type', 'Purok', 'Reported by', 'Date reported', 'Same as', 'Responder',
               'Accepted', 'Arrived', 'Resolved', 'Outcome', 'Anyone hurt', 'Status']);

$time  = fn(?string $t) => $t ? date('Y-m-d H:i', strtotime($t)) : '';
$batch = 5000;
for ($offset = 0; ; $offset += $batch) {
    $rows = db_rows('search_reports', $args + ['p_limit' => $batch, 'p_offset' => $offset]);
    foreach ($rows as $r) {
        fputcsv($out, [
            '#' . $r['report_code'],
            $incidentTypes[$r['incident_type']]['label'],
            $r['purok_name'],
            $r['reporter_name'],
            $time($r['created_at']),
            $r['main_report_code'] ? '#' . $r['main_report_code'] : '',
            $r['responder_name'] ?? '',
            $time($r['responded_at']),
            $time($r['arrived_at']),
            $time($r['resolved_at']),
            $outcomes[$r['outcome']] ?? '',
            $r['anyone_hurt'] === null ? '' : ($r['anyone_hurt'] ? 'Yes' : 'No'),
            ucfirst($r['status']),
        ]);
    }
    if (count($rows) < $batch) break;
    flush();
}
fclose($out);
