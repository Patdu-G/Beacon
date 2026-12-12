<?php
/**
 * Responders' incident list (Figma RS-01 / RS-09).
 * GET ?filter=all|new|responding|resolved → {incidents, counts}
 * "all" = everything not resolved yet; "resolved" = the 30 most recent.
 */
require __DIR__ . '/_bootstrap.php';
require_method('GET');
$user = api_user('responder');

$filters = [
    'all'        => "i.status <> 'resolved'",
    'new'        => "i.status = 'received'",
    'responding' => "i.status = 'responding'",
    'resolved'   => "i.status = 'resolved'",
];
$filter = isset($filters[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';
$order = $filter === 'resolved' ? 'i.resolved_at DESC LIMIT 30' : "FIELD(i.status, 'received', 'responding'), i.reported_at DESC";
$rows = db()->query(INCIDENT_SELECT . " WHERE {$filters[$filter]} ORDER BY $order")->fetchAll();

$c = db()->query("SELECT SUM(status <> 'resolved') AS a, SUM(status = 'received') AS n, SUM(status = 'responding') AS r,
                  SUM(status = 'resolved' AND DATE(resolved_at) = CURDATE()) AS t FROM incidents")->fetch();
json_out([
    'incidents' => array_map('incident_out', $rows),
    'counts' => ['all' => (int) $c['a'], 'new' => (int) $c['n'], 'responding' => (int) $c['r'], 'resolvedToday' => (int) $c['t']],
]);
