<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'reports';
$pageTitle = 'My Reports';
$reports = resident_reports();

$filters = [
    'all'      => ['label' => 'All',      'match' => fn($r) => true],
    'active'   => ['label' => 'Active',   'match' => fn($r) => $r['status'] !== 'resolved'],
    'resolved' => ['label' => 'Resolved', 'match' => fn($r) => $r['status'] === 'resolved'],
];
$filter = isset($filters[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';
$shown = array_filter($reports, $filters[$filter]['match']);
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
          $count = count(array_filter($reports, $f['match'])); ?>
        <a href="reports.php<?= $key === 'all' ? '' : '?filter=' . $key ?>" class="bcn-res-filter-tab<?= $key === $filter ? ' active' : '' ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>><?= e($f['label']) ?> (<?= $count ?>)</a>
      <?php endforeach; ?>
    </nav>
  </div>

  <section class="bcn-card bcn-res-list">
    <div class="bcn-res-list-head" aria-hidden="true">
      <span>REPORT</span><span>REPORT ID</span><span>DATE SENT</span><span>STATUS</span><span></span>
    </div>
    <?php foreach ($shown as $r): ?>
      <a href="report.php?id=<?= e($r['id']) ?>" class="bcn-res-row">
        <span class="bcn-res-row-report">
          <span class="bcn-res-type is-<?= e($r['type']) ?>"><?= icon('type-' . $r['type'], 22) ?></span>
          <span class="d-flex flex-column min-w-0">
            <span class="bcn-body-strong"><?= e($incidentTypes[$r['type']]['label']) ?></span>
            <span class="bcn-caption text-secondary-bcn text-truncate"><?= e($r['purok'] . ($r['landmark'] ? ' · ' . $r['landmark'] : '')) ?></span>
          </span>
        </span>
        <span class="bcn-body-strong col-id">#<?= e($r['id']) ?></span>
        <span class="bcn-body text-secondary-bcn col-date"><?= e(sent_label($r['sent_at'])) ?></span>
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
