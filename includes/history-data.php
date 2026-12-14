<?php

require_once __DIR__ . '/data.php';

function date_presets(): array
{
    $today = date('Y-m-d');
    $range = fn($from) => date('M j', strtotime($from)) . ' – ' . date('M j, Y', strtotime($today));
    $monthStart = date('Y-m-01');
    $weekStart  = date('Y-m-d', strtotime('-6 days'));
    return [
        'month' => [$range($monthStart), $monthStart, $today],
        'week'  => [$range($weekStart), $weekStart, $today],
        'today' => [date('M j, Y'), $today, $today],
        'all'   => ['All time', null, $today],
    ];
}

function history_filters(array $src): array
{
    global $incidentTypes, $statusLabels;
    return [
        'q'      => mb_substr(trim((string) ($src['q'] ?? $src['id'] ?? '')), 0, 60),
        'type'   => isset($incidentTypes[$src['type'] ?? '']) ? $src['type'] : 'all',
        'status' => isset($statusLabels[$src['status'] ?? '']) ? $src['status'] : 'all',
        'purok'  => isset(puroks()[(int) ($src['purok'] ?? 0)]) ? (int) $src['purok'] : 'all',
        'date'   => isset(date_presets()[$src['date'] ?? '']) ? $src['date'] : 'month',
    ];
}

function filter_args(array $f): array
{
    [, $from, $to] = date_presets()[$f['date']];
    $or = fn($v) => ($v === 'all' || $v === '') ? null : $v;
    return [
        'p_search'   => $or($f['q']),
        'p_type'     => $or($f['type']),
        'p_status'   => $or($f['status']),
        'p_purok_id' => $or($f['purok']),
        'p_from'     => $from,
        'p_to'       => $to,
    ];
}

function filter_query(array $f, array $override = []): string
{
    $p = array_filter(array_merge($f, $override),
        fn($v, $k) => !($v === 'all' || $v === '' || ($k === 'date' && $v === 'month') || ($k === 'page' && (int) $v <= 1)),
        ARRAY_FILTER_USE_BOTH);
    return $p ? '?' . http_build_query($p) : '';
}

function fmt_reported(string $dt): string { return date('M j, g:i A', strtotime($dt)); }

function filter_selects(array $wanted): array
{
    global $incidentTypes, $statusLabels;
    $defs = [
        'type'   => ['label' => 'Type',   'aria' => 'Incident type', 'width' => 'bcn-w-170', 'all' => 'All types',
                     'options' => array_map(fn($t) => $t['label'], $incidentTypes)],
        'status' => ['label' => 'Status', 'aria' => 'Status',        'width' => 'bcn-w-180', 'all' => 'All statuses',
                     'options' => array_map(fn($l) => ucfirst(strtolower($l)), $statusLabels)],
        'purok'  => ['label' => 'Purok',  'aria' => 'Purok',         'width' => 'bcn-w-180', 'all' => 'All puroks',
                     'options' => array_map(fn($p) => $p['name'], puroks())],
        'date'   => ['label' => 'Date',   'aria' => 'Date range',    'width' => 'bcn-w-230', 'all' => null,
                     'options' => array_map(fn($p) => $p[0], date_presets())],
    ];
    $selects = [];
    foreach ($wanted as $key => $name) {
        $label = is_string($key) ? $name : null;
        $name  = is_string($key) ? $key : $name;
        $selects[$name] = $defs[$name] + ['name' => $name];
        if ($label) $selects[$name]['label'] = $selects[$name]['aria'] = $label;
    }
    return $selects;
}
