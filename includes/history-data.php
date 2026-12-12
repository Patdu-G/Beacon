<?php
/**
 * BEACON — the filters shared by Incident History, Analytics, the CSV export and printing.
 * The filtering itself happens in the database (search_reports, count_reports, report_summary...).
 */

require_once __DIR__ . '/data.php';

/** Date-range choices: key => [label, from (Y-m-d) or null, to (Y-m-d)] */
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

/** Reads the filters from the address bar ($_GET); anything unknown becomes 'all'. */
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

/** The filters as database arguments ('all' and '' become NULL = no filter). */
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

/** Address-bar values for links that keep the current filters (defaults left out). */
function filter_query(array $f, array $override = []): string
{
    $p = array_filter(array_merge($f, $override),
        fn($v, $k) => !($v === 'all' || $v === '' || ($k === 'date' && $v === 'month') || ($k === 'page' && (int) $v <= 1)),
        ARRAY_FILTER_USE_BOTH);
    return $p ? '?' . http_build_query($p) : '';
}

/** Page links: 1 … 4 5 [6] 7 8 … 120 (stays short even with a million reports) */
function page_numbers(int $page, int $pages): array
{
    $show = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages],
        fn($p) => $p >= 1 && $p <= $pages));
    sort($show);
    $out = [];
    foreach ($show as $i => $p) {
        if ($i > 0 && $p - $show[$i - 1] > 1) $out[] = null;   // null = "…"
        $out[] = $p;
    }
    return $out;
}

function fmt_reported(string $dt): string { return date('M j, g:i A', strtotime($dt)); }
