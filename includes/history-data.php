<?php
/**
 * BEACON — incident history (sample data + filtering).
 * Replace incident_history() with a SELECT from the incidents table later;
 * filter_incidents() maps directly onto WHERE clauses.
 */

require_once __DIR__ . '/data.php';

$puroks = ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5', 'Purok 6'];

function incident_history(): array
{
    // Rows shown in the Figma design (newest first)
    $rows = [
        ['BCN-0142', 'fire',     'Purok 3', 'Juan Dela Cruz', '2026-12-09 16:32', null,          null,               'received'],
        ['BCN-0141', 'medical',  'Purok 5', 'Ana Villanueva', '2026-12-09 16:30', null,          null,               'received'],
        ['BCN-0140', 'crime',    'Purok 1', 'Jose Mercado',   '2026-12-09 16:21', 'Pedro Reyes', null,               'responding'],
        ['BCN-0139', 'disaster', 'Purok 6', 'Ramon Garcia',   '2026-12-09 14:10', 'Rico Valdez', '2026-12-09 14:58', 'resolved'],
        ['BCN-0138', 'medical',  'Purok 2', 'Carmela Aquino', '2026-12-09 11:42', 'Pedro Reyes', '2026-12-09 12:05', 'resolved'],
        ['BCN-0137', 'fire',     'Purok 4', 'Rosa Mendoza',   '2026-12-08 19:15', 'Rico Valdez', '2026-12-08 20:02', 'resolved'],
        ['BCN-0136', 'crime',    'Purok 3', 'Elena Ramos',    '2026-12-08 10:03', 'Pedro Reyes', '2026-12-08 10:40', 'resolved'],
        ['BCN-0135', 'medical',  'Purok 1', 'Lito Castillo',  '2026-12-07 21:55', 'Rico Valdez', '2026-12-07 22:12', 'resolved'],
        ['BCN-0134', 'disaster', 'Purok 5', 'Nena Flores',    '2026-12-07 15:20', 'Pedro Reyes', '2026-12-07 17:45', 'resolved'],
    ];

    // Older sample rows so pagination has something to page through (38 total)
    $reporters  = ['Mario Santos', 'Liza Reyes', 'Ben Aquino', 'Grace Tolentino', 'Arnel Bautista', 'Joy Mendoza', 'Ramil Cruz', 'Cora Villanueva', 'Dante Ramos', 'Lorna Garcia'];
    $responders = ['Pedro Reyes', 'Rico Valdez', 'Allan Dizon', 'Mark Salazar'];
    $types      = ['medical', 'fire', 'crime', 'medical', 'disaster', 'crime'];
    $time       = strtotime('2026-12-07 11:40');
    for ($n = 133; $n >= 105; $n--) {
        $i        = 133 - $n;
        $time    -= (2 + ($i * 7) % 5) * 3600 + ($i * 13 % 60) * 60;
        $reported = date('Y-m-d H:i', $time);
        $resolved = date('Y-m-d H:i', $time + (15 + ($i * 11) % 50) * 60);
        $rows[]   = [sprintf('BCN-%04d', $n), $types[$i % 6], 'Purok ' . (1 + ($i * 5) % 6), $reporters[$i % 10], $reported, $responders[$i % 4], $resolved, 'resolved'];
    }

    return array_map(function ($r) {
        $d = report_details($r[0], $r[1], $r[2]);
        return [
            'id' => $r[0], 'type' => $r[1], 'purok' => $r[2], 'reporter' => $r[3],
            'reported_at' => $r[4], 'responder' => $r[5], 'resolved_at' => $r[6], 'status' => $r[7],
            // when a responder accepted it (sample: 2–9 minutes after the report)
            'responded_at' => $r[5] ? date('Y-m-d H:i', strtotime($r[4]) + (2 + crc32($r[0]) % 8) * 60) : null,
            'description' => $d['description'],
            'landmark'    => $d['landmark'],
            'contact'     => '09' . str_pad((string) (crc32($r[3]) % 1000000000), 9, '0', STR_PAD_LEFT),
            // photo the resident attached (optional) — path relative to the project root
            'photo'       => $d['photo'],
            'notes'       => $r[7] === 'resolved' ? $d['notes'] : null,
        ];
    }, $rows);
}

/**
 * What the resident wrote, where, and the photo they attached (sample content).
 * TODO: these come from the reports table + uploads/incidents/ once the resident app saves them.
 */
function report_details(string $id, string $type, string $purok): array
{
    $known = [
        'BCN-0142' => ['Smoke and flames coming from the back of a house near the basketball court. Neighbors are moving their kids out. No firetruck yet.', 'Near the basketball court', true],
        'BCN-0141' => ['My lola collapsed in the kitchen and is having trouble breathing. She is conscious but very weak.', 'House beside the sari-sari store', true],
        'BCN-0140' => ['Two men tried to force open the gate of our neighbor. They ran toward the highway when we shouted.', 'Corner of the chapel road', false],
        'BCN-0139' => ['Flooding along the creek after the rain. Water is knee-deep and rising near three houses.', 'Along the creek, behind the daycare', true],
        'BCN-0138' => ['A tricycle driver fell and has a deep cut on his leg. Bleeding is heavy.', 'Purok 2 waiting shed', false],
        'BCN-0137' => ['Electrical post sparking and the wires caught fire. Some of the cables already fell on the road.', 'Main road, near the water station', true],
        'BCN-0136' => ['Someone stole a motorcycle parked outside our house this morning. We have CCTV footage.', 'In front of the Ramos residence', false],
        'BCN-0135' => ['Child with high fever and seizures. Parents need transport to the hospital.', 'Back of the elementary school', true],
        'BCN-0134' => ['A big tree fell on the road after strong winds and is blocking the way. One house roof was hit.', 'Purok 5 entrance', true],
    ];
    $byType = [
        'fire'     => ['Grass fire spreading near the houses. We are trying to put it out with water.', 'Vacant lot', 'Fire put out with the help of BFP. No injuries reported.'],
        'medical'  => ['Elderly resident fell and cannot stand up. Needs help getting to the health center.', 'Near the health center', 'Patient brought to the health center by BHERT and assessed.'],
        'crime'    => ['Loud fight between neighbors, one of them is holding a bolo. Please send tanods.', 'Along the barangay road', 'Tanods responded and the parties were brought to the barangay hall for mediation.'],
        'disaster' => ['Part of the riverbank collapsed after the rain. Two houses are close to the edge.', 'Riverbank area', 'Area cordoned off and affected families relocated to the covered court.'],
    ];
    if (isset($known[$id])) {
        [$desc, $landmark, $photo] = $known[$id];
        $notes = $byType[$type][2];
    } else {
        [$desc, $landmark, $notes] = $byType[$type];
        $photo = crc32($id) % 3 === 0;          // about a third of residents attach a photo
    }
    return [
        'description' => $desc,
        'landmark'    => $landmark . ', ' . $purok,
        'photo'       => $photo ? 'uploads/incidents/' . $id . '.jpg' : null,
        'notes'       => $notes,
    ];
}

/** Date-range presets: key => [label, from (Y-m-d) or null, to (Y-m-d)] */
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

/** Read and sanitise the filter values from a request array ($_GET). */
function history_filters(array $src): array
{
    global $incidentTypes, $statusLabels, $puroks;
    $q = trim((string) ($src['q'] ?? $src['id'] ?? ''));
    $f = [
        'q'      => mb_substr($q, 0, 60),
        'type'   => array_key_exists($src['type'] ?? '', $incidentTypes) ? $src['type'] : 'all',
        'status' => array_key_exists($src['status'] ?? '', $statusLabels) ? $src['status'] : 'all',
        'purok'  => in_array($src['purok'] ?? '', $puroks, true) ? $src['purok'] : 'all',
        'date'   => array_key_exists($src['date'] ?? '', date_presets()) ? $src['date'] : 'month',
    ];
    return $f;
}

function filter_incidents(array $rows, array $f): array
{
    [, $from, $to] = date_presets()[$f['date']];
    $needle = strtolower(ltrim($f['q'], '#'));

    return array_values(array_filter($rows, function ($r) use ($f, $from, $to, $needle) {
        if ($f['type'] !== 'all' && $r['type'] !== $f['type']) return false;
        if ($f['status'] !== 'all' && $r['status'] !== $f['status']) return false;
        if ($f['purok'] !== 'all' && $r['purok'] !== $f['purok']) return false;
        $day = substr($r['reported_at'], 0, 10);
        if ($from && $day < $from) return false;
        if ($day > $to) return false;
        if ($needle !== '') {
            $hay = strtolower(implode(' ', [$r['id'], $r['reporter'], $r['purok'], $r['responder'] ?? '']));
            if (!str_contains($hay, $needle)) return false;
        }
        return true;
    }));
}

function fmt_reported(string $dt): string { return date('M j, g:i A', strtotime($dt)); }
function fmt_full(?string $dt): string { return $dt ? date('M j, Y · g:i A', strtotime($dt)) : '—'; }
function minutes_between(?string $a, ?string $b): ?int { return ($a && $b) ? (int) round((strtotime($b) - strtotime($a)) / 60) : null; }
function find_incident(string $id): ?array
{
    foreach (incident_history() as $r) if ($r['id'] === strtoupper(ltrim($id, '#'))) return $r;
    return null;
}
function fmt_resolved(?string $dt): string { return $dt ? date('g:i A', strtotime($dt)) : '—'; }
