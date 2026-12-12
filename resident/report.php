<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'reports';
// get_report with the resident's id returns the report only if they sent it
$report = db_row('get_report', ['p_report_id' => (int) ($_GET['id'] ?? 0), 'p_user_id' => $currentUser['id']]);

if (!$report) {
  http_response_code(404);
}

if ($report) {
  $type = $incidentTypes[$report['incident_type']]['label'];
  $responder = $report['responder_name'];

  // The four steps: done when its time is filled in, "now" while the responder is on the way
  $steps = [
    ['Report sent',          $report['created_at'],   'Your location was shared with the barangay', ''],
    ['Responder on the way', $report['responded_at'], $responder . ($report['eta_minutes'] ? ' · arriving in about ' . $report['eta_minutes'] . ' min' : ''), 'Waiting for a responder to accept'],
    ['Responder arrived',    $report['arrived_at'],   $responder . ' is at the scene', 'The responder marks this when they arrive'],
    ['Resolved',             $report['resolved_at'],  $outcomes[$report['outcome']] ?? '', 'The responder closes the report when it is over'],
  ];
  foreach ($steps as $i => [$title, $time, $doneText, $waitText]) {
    $isNow = $time && $report['status'] === 'responding' && empty($steps[$i + 1][1]);
    $steps[$i] = $time
      ? ['state' => $isNow ? 'now' : 'done', 'title' => $title, 'text' => fmt_time($time) . ($doneText ? " · $doneText" : '')]
      : ['state' => 'todo', 'title' => $title, 'text' => $waitText];
  }

  $pin = ['type' => $report['incident_type'], 'lat' => (float) $report['latitude'], 'lng' => (float) $report['longitude']];
  $map = ['pins' => [$pin], 'height' => 240];
  if ($report['gps_accuracy_m']) $map['circle'] = ['lat' => $pin['lat'], 'lng' => $pin['lng'], 'r' => (int) $report['gps_accuracy_m']];
}

$pageTitle = $report ? 'Report #' . $report['report_code'] : 'Report not found';
?>
<!doctype html>
<html lang="en">

<head>
  <?php require __DIR__ . '/../includes/resident-head.php'; ?>
</head>

<body class="bcn-res">

  <?php require __DIR__ . '/../includes/resident-header.php'; ?>

  <main class="bcn-res-main">
    <a href="reports.php" class="bcn-res-back"><?= icon('arrow-left', 18) ?>Back to My Reports</a>

    <?php if (!$report): ?>
      <section class="bcn-card bcn-res-card bcn-res-empty">
        <h1 class="bcn-res-h2">Report not found</h1>
        <p class="bcn-body text-secondary-bcn mb-0">This report doesn’t exist or isn’t yours.</p>
      </section>
    <?php else: ?>

      <div class="bcn-res-title-row">
        <span class="bcn-res-type is-lg is-<?= e($report['incident_type']) ?>"><?= icon('type-' . $report['incident_type'], 28) ?></span>
        <div class="d-flex flex-column gap-1 min-w-0">
          <div class="d-flex align-items-center flex-wrap gap-3">
            <h1 class="bcn-res-h1"><?= e($type . ' · ' . $report['purok_name']) ?></h1>
            <span class="bcn-badge is-<?= e($report['status']) ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$report['status']]) ?></span></span>
          </div>
          <p class="bcn-body text-secondary-bcn mb-0">Report #<?= e($report['report_code']) ?> · Sent <?= e(fmt_full($report['created_at'])) ?></p>
        </div>
      </div>

      <?php if ($report['main_report_code']): ?>
        <div class="bcn-auth-alert is-success">Someone else reported the same emergency first (#<?= e($report['main_report_code']) ?>). The barangay joined your report to it, so its status updates here too.</div>
      <?php endif; ?>

      <div class="bcn-res-grid is-detail">
        <div class="d-flex flex-column gap-4">
          <!-- Status timeline -->
          <section class="bcn-card bcn-res-card">
            <h2 class="bcn-h3 mb-0">Report status</h2>
            <ol class="bcn-res-steps">
              <?php foreach ($steps as $s): ?>
                <li class="bcn-res-step is-<?= $s['state'] ?>">
                  <span class="bcn-res-step-dot"><?php if ($s['state'] === 'done'): ?><?= icon('check', 14) ?><?php endif; ?></span>
                  <span class="d-flex flex-column">
                    <span class="bcn-body-strong"><?= e($s['title']) ?></span>
                    <span class="bcn-caption text-secondary-bcn"><?= e($s['text']) ?></span>
                  </span>
                </li>
              <?php endforeach; ?>
            </ol>
          </section>

          <!-- What the resident sent -->
          <section class="bcn-card bcn-res-card">
            <h2 class="bcn-h3 mb-0">What you sent</h2>
            <div class="bcn-res-note">
              <span class="bcn-caption text-secondary-bcn">Your note</span>
              <p class="bcn-body mb-0"><?= ($report['description'] ?? '') !== '' ? e($report['description']) : '<span class="text-secondary-bcn">No note added</span>' ?></p>
            </div>
            <?php if ($report['photo'] && is_file(__DIR__ . '/../uploads/incidents/' . $report['photo'])): ?>
              <a href="../uploads/incidents/<?= e($report['photo']) ?>" target="_blank" rel="noopener" class="bcn-res-photo-thumb">
                <img src="../uploads/incidents/<?= e($report['photo']) ?>" alt="Photo you attached to report <?= e($report['report_code']) ?>">
              </a>
            <?php else: ?>
              <p class="bcn-body mb-0"><span class="text-secondary-bcn">Photo:</span> <strong>None attached</strong></p>
            <?php endif; ?>
          </section>
        </div>

        <aside class="d-flex flex-column gap-4">
          <!-- Responder -->
          <section class="bcn-card bcn-res-card">
            <h2 class="bcn-h3 mb-0">Your responder</h2>
            <?php if ($responder): ?>
              <div class="bcn-res-person">
                <span class="bcn-res-person-avatar"><?= e(initials($responder)) ?></span>
                <span class="d-flex flex-column">
                  <span class="bcn-body-strong"><?= e($responder) ?></span>
                  <span class="bcn-caption text-secondary-bcn"><?= e($report['responder_position'] ?: 'Responder') ?></span>
                </span>
              </div>
              <?php if ($report['responder_mobile'] && $report['status'] !== 'resolved'): ?>
                <a href="tel:<?= e($report['responder_mobile']) ?>" class="bcn-btn-outline-red w-100 gap-2"><?= icon('phone', 18) ?>Call responder</a>
              <?php endif; ?>
            <?php else: ?>
              <p class="bcn-body text-secondary-bcn mb-0">No responder yet. The hall alarm keeps ringing at the barangay hall until a responder accepts your report.</p>
            <?php endif; ?>
          </section>

          <!-- Map -->
          <section class="bcn-card bcn-res-card">
            <h2 class="bcn-h3 mb-0">Reported location</h2>
            <?= map_tag('bcnReportMap', $map) ?>
            <p class="bcn-res-address"><?= icon('map-pin-gray', 18) ?><?= e($report['purok_name'] . ', Brgy. Wawa') ?></p>
            <p class="bcn-caption text-secondary-bcn mb-0"><?= $report['gps_accuracy_m'] ? 'From GPS · accurate to about ' . (int) $report['gps_accuracy_m'] . ' m (the circle)' : 'Pin placed by you' ?></p>
          </section>
        </aside>
      </div>
    <?php endif; ?>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/resident.js"></script>
</body>

</html>