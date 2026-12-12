<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'reports';
$pageTitle = 'My Reports';

// Tab => the status the database filters by ('open' = received or responding)
$filters = [
    'all'      => ['label' => 'All',      'status' => null],
    'active'   => ['label' => 'Active',   'status' => 'open'],
    'resolved' => ['label' => 'Resolved', 'status' => 'resolved'],
];
$filter = isset($filters[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';
$mine  = ['p_user_id' => $currentUser['id']];
$shown = db_rows('search_reports', $mine + ['p_status' => $filters[$filter]['status'], 'p_limit' => 50]);
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/../includes/resident-head.php'; ?>
</head>
<body class="bcn-res">

<?php require __DIR__ . '/../includes/resident-header.php'; ?>

<main class="bcn-res-main">
  <div class="bcn-res-page-head">
    <div class="d-flex flex-column gap-1">
      <h1 class="bcn-res-h1">My Reports</h1>
      <p class="bcn-res-lead mb-0">Every emergency you’ve reported to Barangay Wawa.</p>
    </div>
    <nav class="bcn-res-filter" aria-label="Filter reports">
      <?php foreach ($filters as $key => $f):
          $count = db_value('count_reports', $mine + ['p_status' => $f['status']]); ?>
        <a href="reports.php<?= $key === 'all' ? '' : '?filter=' . $key ?>" class="bcn-res-filter-tab<?= $key === $filter ? ' active' : '' ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>><?= e($f['label']) ?> (<?= $count ?>)</a>
      <?php endforeach; ?>
    </nav>
  </div>

  <section class="bcn-card bcn-res-list">
    <div class="bcn-res-list-head" aria-hidden="true">
      <span>REPORT</span><span>REPORT ID</span><span>DATE SENT</span><span>STATUS</span><span></span>
    </div>
    <?php foreach ($shown as $r): ?>
      <a href="report.php?id=<?= $r['report_id'] ?>" class="bcn-res-row">
        <span class="bcn-res-row-report">
          <span class="bcn-res-type is-<?= e($r['incident_type']) ?>"><?= icon('type-' . $r['incident_type'], 22) ?></span>
          <span class="d-flex flex-column min-w-0">
            <span class="bcn-body-strong"><?= e($incidentTypes[$r['incident_type']]['label']) ?></span>
            <span class="bcn-caption text-secondary-bcn text-truncate"><?= e($r['purok_name']) ?></span>
          </span>
        </span>
        <span class="bcn-body-strong col-id">#<?= e($r['report_code']) ?></span>
        <span class="bcn-body text-secondary-bcn col-date"><?= e(fmt_full($r['created_at'])) ?></span>
        <span><span class="bcn-badge is-<?= e($r['status']) ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$r['status']]) ?></span></span></span>
        <span class="col-arrow text-secondary-bcn"><?= icon('chevron-right', 20) ?></span>
      </a>
    <?php endforeach; ?>
    <?php if (!$shown): ?>
      <p class="bcn-res-list-empty">No <?= $filter === 'all' ? '' : e(strtolower($filters[$filter]['label'])) . ' ' ?>reports yet.</p>
    <?php endif; ?>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/resident.js"></script>
</body>
</html>
