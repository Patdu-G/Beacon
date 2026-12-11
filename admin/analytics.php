<?php
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'analytics';
$icons = '../assets/img/icons/';

// ---------- Filters (one row, scope every number on the page) ----------
$filters = history_filters($_GET);
$filters['q'] = '';
$filters['status'] = 'all';
$presets = date_presets();
$rows = filter_incidents(incident_history(), $filters);

$minutes = fn(?string $a, ?string $b) => ($a && $b) ? (strtotime($b) - strtotime($a)) / 60 : null;
$avg = fn(array $xs) => $xs ? array_sum($xs) / count($xs) : null;
function fmt_minutes(?float $m): string
{
    if ($m === null) return '—';
    if ($m < 60) return round($m) . ' min';
    $h = intdiv((int) round($m), 60);
    return $h . ' hr ' . ((int) round($m) % 60) . ' min';
}

// ---------- Stat tiles ----------
$total     = count($rows);
$resolved  = array_values(array_filter($rows, fn($r) => $r['status'] === 'resolved'));
$open      = $total - count($resolved);
$respTimes = array_values(array_filter(array_map(fn($r) => $minutes($r['reported_at'], $r['responded_at']), $rows), fn($x) => $x !== null));
$fixTimes  = array_values(array_filter(array_map(fn($r) => $minutes($r['reported_at'], $r['resolved_at']), $rows), fn($x) => $x !== null));

$tiles = [
    ['Incidents',            (string) $total, $open . ' open · ' . count($resolved) . ' resolved'],
    ['Avg. response time',   fmt_minutes($avg($respTimes)), 'From report to responder on the way'],
    ['Avg. time to resolve', fmt_minutes($avg($fixTimes)), 'From report to marked resolved'],
    ['Resolution rate',      $total ? round(count($resolved) / $total * 100) . '%' : '—', count($resolved) . ' of ' . $total . ' incidents closed'],
];

// ---------- Incidents over time (per day; per hour when the range is one day) ----------
[, $from, $to] = $presets[$filters['date']];
if (!$from) $from = $rows ? min(array_map(fn($r) => substr($r['reported_at'], 0, 10), $rows)) : $to;
$overTime = [];
if ($from === $to) {
    for ($h = 0; $h < 24; $h++) $overTime[sprintf('%02d', $h)] = ['label' => date('g A', mktime($h, 0)), 'value' => 0];
    foreach ($rows as $r) $overTime[substr($r['reported_at'], 11, 2)]['value']++;
    $overTimeTitle = 'Incidents per hour';
} else {
    for ($d = strtotime($from); $d <= strtotime($to); $d += 86400) {
        $overTime[date('Y-m-d', $d)] = ['label' => date('M j', $d), 'value' => 0];
    }
    foreach ($rows as $r) {
        $k = substr($r['reported_at'], 0, 10);
        if (isset($overTime[$k])) $overTime[$k]['value']++;
    }
    $overTimeTitle = 'Incidents per day';
}

// ---------- By type ----------
$byType = [];
foreach ($incidentTypes as $key => $t) {
    $n = count(array_filter($rows, fn($r) => $r['type'] === $key));
    $byType[] = ['key' => $key, 'label' => $t['label'], 'value' => $n, 'color' => "var(--type-$key)", 'icon' => $icons . "type-$key.svg"];
}

// ---------- By purok ----------
$byPurok = [];
foreach ($puroks as $p) $byPurok[] = ['label' => $p, 'value' => count(array_filter($rows, fn($r) => $r['purok'] === $p))];

// ---------- By time of day (4-hour blocks, ordered) ----------
$blocks = ['12 AM' => '12–4 AM', '4 AM' => '4–8 AM', '8 AM' => '8 AM–12 PM', '12 PM' => '12–4 PM', '4 PM' => '4–8 PM', '8 PM' => '8 PM–12 AM'];
$byHour = [];
foreach ($blocks as $short => $full) $byHour[] = ['label' => $short, 'full' => $full, 'value' => 0];
foreach ($rows as $r) $byHour[intdiv((int) substr($r['reported_at'], 11, 2), 4)]['value']++;

// ---------- Responders ----------
$resp = [];
foreach ($rows as $r) {
    if (!$r['responder']) continue;
    $resp[$r['responder']]['handled'] = ($resp[$r['responder']]['handled'] ?? 0) + 1;
    if ($m = $minutes($r['reported_at'], $r['responded_at'])) $resp[$r['responder']]['resp'][] = $m;
    if ($m = $minutes($r['reported_at'], $r['resolved_at']))  $resp[$r['responder']]['fix'][]  = $m;
}
uasort($resp, fn($a, $b) => $b['handled'] <=> $a['handled']);

$chartData = ['overTime' => array_values($overTime), 'byPurok' => $byPurok, 'byHour' => $byHour];

function analytics_url(array $f, array $o = []): string
{
    $p = array_filter(array_merge(['type' => $f['type'], 'purok' => $f['purok'], 'date' => $f['date']], $o), fn($v, $k) => !($v === 'all' || ($k === 'date' && $v === 'month')), ARRAY_FILTER_USE_BOTH);
    return $p ? '?' . http_build_query($p) : '';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Analytics · BEACON</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/beacon.css" rel="stylesheet">
</head>
<body class="bcn-app">

<?php require __DIR__ . '/../includes/sidebar.php'; ?>

<main class="bcn-main">

  <header class="bcn-topbar">
    <button class="bcn-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#bcnSidebar" aria-controls="bcnSidebar" aria-label="Open menu">
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3 5h14M3 10h14M3 15h14" stroke="#1F1F1F" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <div class="bcn-title">
      <h1 class="bcn-h1">Analytics</h1>
      <p class="bcn-body text-secondary-bcn mb-0">How emergencies in Barangay Wawa trend, and how fast the team responds.</p>
    </div>
    <a class="bcn-btn-outline-red" href="export-incidents.php<?= e(analytics_url($filters)) ?>">Download CSV</a>
  </header>

  <!-- Filters: one row, scopes everything below -->
  <form class="bcn-filters" method="get" action="analytics.php" id="bcnFilters">
    <label class="bcn-select bcn-w-230">
      <span class="bcn-select-label">Period:</span>
      <select name="date" aria-label="Period">
        <?php foreach ($presets as $key => [$label]): ?>
          <option value="<?= $key ?>"<?= $filters['date'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="bcn-select bcn-w-170">
      <span class="bcn-select-label">Type:</span>
      <select name="type" aria-label="Incident type">
        <option value="all">All types</option>
        <?php foreach ($incidentTypes as $key => $t): ?>
          <option value="<?= $key ?>"<?= $filters['type'] === $key ? ' selected' : '' ?>><?= e($t['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="bcn-select bcn-w-180">
      <span class="bcn-select-label">Purok:</span>
      <select name="purok" aria-label="Purok">
        <option value="all">All puroks</option>
        <?php foreach ($puroks as $p): ?>
          <option value="<?= e($p) ?>"<?= $filters['purok'] === $p ? ' selected' : '' ?>><?= e($p) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php if (analytics_url($filters) !== ''): ?>
      <a href="analytics.php" class="bcn-link-muted">Clear filters</a>
    <?php endif; ?>
    <noscript><button type="submit" class="bcn-btn-outline-red">Apply</button></noscript>
  </form>

  <!-- Stat tiles -->
  <section class="row g-3 bcn-stats">
    <?php foreach ($tiles as [$label, $value, $note]): ?>
      <div class="col-6 col-xl-3">
        <div class="bcn-card bcn-stat">
          <span class="bcn-body-strong text-secondary-bcn"><?= e($label) ?></span>
          <p class="bcn-stat-value mb-0"><?= e($value) ?></p>
          <p class="bcn-caption text-secondary-bcn mb-0"><?= e($note) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Row 1: over time + by type -->
  <section class="bcn-an-grid is-wide-left">
    <article class="bcn-card bcn-an-card" data-chart="overTime" data-kind="columns" data-unit="incidents">
      <header class="bcn-an-head">
        <h2 class="bcn-h3 mb-0"><?= e($overTimeTitle) ?></h2>
        <div class="bcn-an-toggle" role="group" aria-label="View">
          <button type="button" class="active" data-view="chart">Chart</button><button type="button" data-view="table">Table</button>
        </div>
      </header>
      <div class="bcn-an-body"></div>
    </article>

    <article class="bcn-card bcn-an-card" data-kind="static">
      <header class="bcn-an-head">
        <h2 class="bcn-h3 mb-0">By type</h2>
        <div class="bcn-an-toggle" role="group" aria-label="View">
          <button type="button" class="active" data-view="chart">Chart</button><button type="button" data-view="table">Table</button>
        </div>
      </header>
      <div class="bcn-an-body">
        <?php $maxType = max(1, max(array_column($byType, 'value'))); ?>
        <ul class="bcn-hbars" data-view-pane="chart">
          <?php foreach ($byType as $t): $share = $total ? round($t['value'] / $total * 100) : 0; ?>
            <li tabindex="0" data-tip="<?= e($t['label']) ?>" data-tip-value="<?= $t['value'] ?> incidents · <?= $share ?>%">
              <span class="bcn-hbar-label"><img src="<?= $t['icon'] ?>" width="18" height="18" alt=""><?= e($t['label']) ?></span>
              <span class="bcn-hbar-track"><span class="bcn-hbar-fill" style="width: <?= $t['value'] / $maxType * 100 ?>%; background: <?= $t['color'] ?>"></span></span>
              <span class="bcn-hbar-value"><?= $t['value'] ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <table class="bcn-an-table" data-view-pane="table" hidden>
          <thead><tr><th>Type</th><th class="text-end">Incidents</th><th class="text-end">Share</th></tr></thead>
          <tbody>
            <?php foreach ($byType as $t): ?>
              <tr><td><?= e($t['label']) ?></td><td class="text-end"><?= $t['value'] ?></td><td class="text-end"><?= $total ? round($t['value'] / $total * 100) : 0 ?>%</td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </article>
  </section>

  <!-- Row 2: by purok + time of day + responders -->
  <section class="bcn-an-grid is-thirds">
    <article class="bcn-card bcn-an-card" data-chart="byPurok" data-kind="hbars" data-unit="incidents">
      <header class="bcn-an-head">
        <h2 class="bcn-h3 mb-0">By purok</h2>
        <div class="bcn-an-toggle" role="group" aria-label="View">
          <button type="button" class="active" data-view="chart">Chart</button><button type="button" data-view="table">Table</button>
        </div>
      </header>
      <div class="bcn-an-body"></div>
    </article>

    <article class="bcn-card bcn-an-card" data-chart="byHour" data-kind="columns" data-unit="incidents">
      <header class="bcn-an-head">
        <h2 class="bcn-h3 mb-0">By time of day</h2>
        <div class="bcn-an-toggle" role="group" aria-label="View">
          <button type="button" class="active" data-view="chart">Chart</button><button type="button" data-view="table">Table</button>
        </div>
      </header>
      <div class="bcn-an-body"></div>
    </article>

    <article class="bcn-card bcn-an-card">
      <header class="bcn-an-head">
        <h2 class="bcn-h3 mb-0">Responders</h2>
        <span class="bcn-caption text-secondary-bcn">Average times</span>
      </header>
      <div class="bcn-an-body">
        <table class="bcn-an-table is-responders">
          <thead><tr><th>Responder</th><th class="text-end">Handled</th><th class="text-end">Response</th><th class="text-end">Resolve</th></tr></thead>
          <tbody>
            <?php foreach ($resp as $name => $r): ?>
              <tr>
                <td><span class="d-flex align-items-center gap-2"><span class="bcn-avatar-sm is-xs"><?= e(initials($name)) ?></span><?= e($name) ?></span></td>
                <td class="text-end"><?= $r['handled'] ?></td>
                <td class="text-end"><?= e(fmt_minutes($avg($r['resp'] ?? []))) ?></td>
                <td class="text-end"><?= e(fmt_minutes($avg($r['fix'] ?? []))) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$resp): ?><tr><td colspan="4" class="text-secondary-bcn">No responses in this period.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </article>
  </section>
</main>

<div class="bcn-tooltip" id="bcnTip" role="tooltip" hidden><strong></strong><span></span></div>

<script id="bcnChartData" type="application/json"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/analytics.js"></script>
</body>
</html>
