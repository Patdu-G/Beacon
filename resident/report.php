<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'reports';
$reports = resident_reports();
$report  = $reports[$_GET['id'] ?? ''] ?? null;

if (!$report) {
    http_response_code(404);
}

if ($report) {
    $type = $incidentTypes[$report['type']]['label'];
    $done = count($report['timeline']);

    // Step states: done / now (in progress) / todo
    $steps = [];
    foreach ($reportSteps as $i => [$label, $waiting]) {
        if ($i < $done) {
            [$title, $time, $text] = $report['timeline'][$i];
            $isCurrent = $report['status'] === 'responding' && $i === $done - 1;
            $steps[] = ['state' => $isCurrent ? 'now' : 'done', 'title' => $title, 'text' => "$time · $text"];
        } else {
            $steps[] = ['state' => 'todo', 'title' => $label, 'text' => $waiting];
        }
    }

    // Responder's phone number from the users list
    $responderPhone = null;
    if ($report['responder']) {
        foreach (users_all() as $u) {
            if ($u['name'] === $report['responder']['name']) { $responderPhone = $u['contact']; break; }
        }
    }

    $place = $report['purok'] . ($report['landmark'] ? ', ' . $report['landmark'] : ', Brgy. Wawa');
    $point = $purokPoints[$report['purok']] ?? [190, 250];
}
$pageTitle = $report ? 'Report #' . $report['id'] : 'Report not found';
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
    <span class="bcn-res-type is-lg is-<?= e($report['type']) ?>"><?= icon('type-' . $report['type'], 28) ?></span>
    <div class="d-flex flex-column gap-1 min-w-0">
      <div class="d-flex align-items-center flex-wrap gap-3">
        <h1 class="bcn-res-h1"><?= e($type . ' · ' . $report['purok']) ?></h1>
        <span class="bcn-badge is-<?= e($report['status']) ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$report['status']]) ?></span></span>
      </div>
      <p class="bcn-body text-secondary-bcn mb-0">Report #<?= e($report['id']) ?> · Sent <?= e(sent_label($report['sent_at'])) ?></p>
    </div>
  </div>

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
          <p class="bcn-body mb-0"><?= $report['note'] !== '' ? e($report['note']) : '<span class="text-secondary-bcn">No note added</span>' ?></p>
        </div>
        <?php if ($report['photo'] && is_file(__DIR__ . '/../uploads/incidents/' . $report['photo'])): ?>
          <a href="../uploads/incidents/<?= e($report['photo']) ?>" target="_blank" rel="noopener" class="bcn-res-photo-thumb">
            <img src="../uploads/incidents/<?= e($report['photo']) ?>" alt="Photo you attached to report <?= e($report['id']) ?>">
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
        <?php if ($report['responder']): ?>
          <div class="bcn-res-person">
            <span class="bcn-res-person-avatar"><?= e(initials($report['responder']['name'])) ?></span>
            <span class="d-flex flex-column">
              <span class="bcn-body-strong"><?= e($report['responder']['name']) ?></span>
              <span class="bcn-caption text-secondary-bcn"><?= e($report['responder']['role'] . ' · ' . $report['responder']['eta']) ?></span>
            </span>
          </div>
          <?php if ($responderPhone && $report['status'] !== 'resolved'): ?>
            <a href="tel:<?= e($responderPhone) ?>" class="bcn-btn-outline-red w-100 gap-2"><?= icon('phone', 18) ?>Call responder</a>
          <?php endif; ?>
        <?php else: ?>
          <p class="bcn-body text-secondary-bcn mb-0">No responder yet. The hall alarm keeps ringing at the barangay hall until a responder accepts your report.</p>
        <?php endif; ?>
      </section>

      <!-- Map -->
      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Reported location</h2>
        <?php $mapCenter = $point; $mapPins = [['type' => $report['type'], 'x' => $point[0], 'y' => $point[1]]]; $mapHeight = 240; require __DIR__ . '/../includes/resident-map.php'; ?>
        <p class="bcn-res-address"><?= icon('map-pin-gray', 18) ?><?= e($place) ?></p>
        <?php if (!empty($report['gps'])): ?>
          <p class="bcn-caption text-secondary-bcn mb-0">GPS <?= e($report['gps']['lat'] . ', ' . $report['gps']['lng']) ?><?= $report['gps']['accuracy'] ? ' · ±' . (int) $report['gps']['accuracy'] . ' m' : '' ?></p>
        <?php endif; ?>
      </section>
    </aside>
  </div>
  <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/resident.js"></script>
</body>
</html>
