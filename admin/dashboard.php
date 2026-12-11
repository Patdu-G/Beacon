<?php
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'dashboard';
$icons = '../assets/img/icons/';
$today = date('l, F j, Y · g:i A');

// Everything here comes from two database functions
$c    = db_row('get_dashboard_counts');
$live = db_rows('get_live_reports');   // open reports + those resolved today, newest first

// The banner shows the newest report that nobody has accepted yet (repeats are joined to their main report)
$newest = current(array_filter($live, fn($r) => $r['status'] === 'received' && !$r['main_report_id'])) ?: null;
$hallAlarmRinging = $c['received'] > 0;

// "This month" compared with the same days of last month
$change = $c['last_month_same_days'] > 0
    ? round(($c['this_month'] - $c['last_month_same_days']) / $c['last_month_same_days'] * 100)
    : null;
$stats = [
    ['label' => 'New · Received', 'dot' => 'var(--status-received-dot)', 'value' => $c['received'],       'note' => 'Waiting for a responder'],
    ['label' => 'Responding',     'dot' => 'var(--brand-gold)',          'value' => $c['responding'],     'note' => 'Responders on the way'],
    ['label' => 'Resolved today', 'dot' => 'var(--status-resolved-dot)', 'value' => $c['resolved_today'], 'note' => 'Avg. response ' . fmt_minutes($c['avg_response_today_min'])],
    ['label' => 'This month',     'dot' => 'var(--brand-red)',           'value' => $c['this_month'],
     'note' => $change === null ? 'No reports last month' : ($change < 0 ? '↓ ' : '↑ ') . abs($change) . '% vs ' . date('F', strtotime('first day of last month'))],
];

// Map pins: open reports only (main reports; repeats are the same place)
$pins = [];
foreach ($live as $r) {
    if ($r['status'] === 'resolved' || $r['main_report_id']) continue;
    $pins[] = [
        'id' => $r['report_id'], 'type' => $r['incident_type'], 'status' => $r['status'],
        'lat' => (float) $r['latitude'], 'lng' => (float) $r['longitude'],
        'title' => $incidentTypes[$r['incident_type']]['label'] . ' · ' . $r['purok_name'],
        'meta'  => $r['reporter_name'] . ' · ' . time_ago($r['created_at']),
        'href'  => 'incident-report.php?id=' . $r['report_id'],
    ];
}
$selectedId = $newest['report_id'] ?? ($pins[0]['id'] ?? null);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Live Dashboard · BEACON</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/beacon.css" rel="stylesheet">
  <?= map_assets('../') ?>
  <?= live_assets('../') ?>
</head>
<body class="bcn-app">

<?php require __DIR__ . '/../includes/sidebar.php'; ?>

<main class="bcn-main">

  <!-- Topbar -->
  <header class="bcn-topbar">
    <button class="bcn-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#bcnSidebar" aria-controls="bcnSidebar" aria-label="Open menu">
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3 5h14M3 10h14M3 15h14" stroke="#1F1F1F" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <div class="bcn-title">
      <h1 class="bcn-h1">Live Dashboard</h1>
      <p class="bcn-body text-secondary-bcn mb-0"><span id="bcnClock"><?= e($today) ?></span> · <?= e($barangay) ?></p>
    </div>
    <form class="bcn-search" action="incident-history.php" role="search">
      <img src="<?= $icons ?>search.svg" width="18" height="18" alt="">
      <input type="search" id="bcnSearch" name="q" placeholder="Search reports, residents…" aria-label="Search reports and residents">
    </form>
    <div class="bcn-alarm-chip<?= $hallAlarmRinging ? '' : ' is-silenced' ?>" id="bcnAlarmChip"
         title="<?= $hallAlarmRinging ? 'Rings until a responder accepts the incident' : 'Every incident has a responder' ?>">
      <span class="bcn-dot-10"></span>
      <span id="bcnAlarmText"><?= $hallAlarmRinging ? 'Hall alarm ringing' : 'Hall alarm off' ?></span>
    </div>
  </header>

  <?php if ($newest): ?>
  <!-- Newest report waiting for a responder -->
  <section class="bcn-alert" id="bcnAlert" role="alert">
    <div class="bcn-alert-icon">
      <img src="<?= $icons ?>alert-flame.svg" width="22" height="22" alt="">
    </div>
    <div class="bcn-alert-text">
      <p class="bcn-h3 text-white mb-0"><?= e('NEW ' . strtoupper($incidentTypes[$newest['incident_type']]['label']) . ' ALERT · ' . $newest['purok_name']) ?></p>
      <p class="bcn-body mb-0" style="color: var(--brand-gold-soft)"><?= e('Reported by ' . $newest['reporter_name'] . ' · ' . time_ago($newest['created_at']) . ' · #' . $newest['report_code']) ?></p>
    </div>
    <!-- No silence button: the alarm stops only when a responder accepts the report -->
    <div class="bcn-alert-status" title="The hall alarm stops when a responder accepts the report">
      <span class="bcn-dot-10"></span>
      Waiting for a responder
    </div>
    <a href="incident-report.php?id=<?= $newest['report_id'] ?>" class="bcn-btn-gold" id="bcnViewIncident">View report</a>
  </section>
  <?php endif; ?>

  <!-- Stats -->
  <section class="row g-3 bcn-stats">
    <?php foreach ($stats as $s): ?>
      <div class="col-6 col-xl-3">
        <div class="bcn-card bcn-stat">
          <div class="d-flex align-items-center gap-2">
            <span class="bcn-dot-10" style="background: <?= $s['dot'] ?>"></span>
            <span class="bcn-body-strong text-secondary-bcn"><?= e($s['label']) ?></span>
          </div>
          <p class="bcn-stat-value mb-0"><?= e($s['value']) ?></p>
          <p class="bcn-caption text-secondary-bcn mb-0"><?= e($s['note']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Map + Live feed -->
  <section class="bcn-content">

    <div class="bcn-card bcn-map-card">
      <div class="bcn-map-header">
        <h2 class="bcn-h3 flex-grow-1 mb-0">Incident map · Brgy. Wawa</h2>
        <?php foreach ($incidentTypes as $key => $t): ?>
          <span class="bcn-legend"><span class="bcn-dot-10 bg-type-<?= $key ?>"></span><?= e($t['label']) ?></span>
        <?php endforeach; ?>
      </div>

      <?= map_tag('bcnMap', ['pins' => $pins, 'fit' => true, 'puroks' => !$pins, 'height' => 460]) ?>
    </div>

    <div class="bcn-card bcn-feed">
      <div class="bcn-feed-header">
        <h2 class="bcn-h3 flex-grow-1 mb-0">Live incidents</h2>
        <span class="bcn-live"><span class="bcn-dot-8"></span>Real-time</span>
      </div>

      <div class="bcn-feed-list" id="bcnFeed">
        <?php foreach ($live as $r):
            $type = $incidentTypes[$r['incident_type']]; ?>
          <a href="incident-report.php?id=<?= $r['report_id'] ?>"
             class="bcn-feed-item<?= $r['report_id'] === $selectedId ? ' is-active' : '' ?>"
             data-report="<?= $r['report_id'] ?>"
             data-pin="<?= $r['main_report_id'] ?: $r['report_id'] ?>">
            <span class="bcn-feed-type" style="--type-bg: <?= $type['iconBg'] ?>">
              <img src="<?= $icons ?>feed-<?= $r['incident_type'] ?>.svg" width="20" height="20" alt="">
            </span>
            <span class="bcn-feed-info">
              <span class="bcn-body-strong"><?= e($type['label'] . ' · #' . $r['report_code']) ?></span>
              <span class="bcn-caption text-secondary-bcn"><?= e($r['purok_name'] . ' · ' . $r['reporter_name']) ?></span>
              <span class="bcn-caption text-secondary-bcn"><?= e(time_ago($r['created_at']) . ($r['main_report_code'] ? ' · same as #' . $r['main_report_code'] : '')) ?></span>
            </span>
            <span class="bcn-badge is-<?= e($r['status']) ?>">
              <span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$r['status']]) ?></span>
            </span>
          </a>
        <?php endforeach; ?>
        <?php if (!$live): ?><p class="bcn-feed-empty bcn-caption text-secondary-bcn">No reports today. All quiet.</p><?php endif; ?>
      </div>

      <a href="incident-history.php" class="bcn-feed-footer">View all in Incident History →</a>
    </div>

  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
</body>
</html>
