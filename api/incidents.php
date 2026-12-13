<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('GET');
ApiAuth::user('responder');

$statuses = ['all' => 'open', 'new' => 'received', 'responding' => 'responding', 'resolved' => 'resolved'];
$filter = isset($statuses[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';

$rows = db_rows('search_reports', ['p_status' => $statuses[$filter], 'p_limit' => $filter === 'resolved' ? 30 : 100]);
$rows = array_values(array_filter($rows, fn($r) => $r['main_report_id'] === null));
if ($filter === 'all') {
    usort($rows, fn($a, $b) => [$a['status'] !== 'received', $b['created_at']] <=> [$b['status'] !== 'received', $a['created_at']]);
}

$c = db_row('get_dashboard_counts');
Api::json([
    'incidents' => array_map([Presenter::class, 'report'], $rows),
    'counts' => [
        'all' => (int) $c['received'] + (int) $c['responding'], 'new' => (int) $c['received'],
        'responding' => (int) $c['responding'], 'resolvedToday' => (int) $c['resolved_today'],
    ],
]);
