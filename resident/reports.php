<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'reports';
$pageTitle = 'My Reports';

$filters = [
    'all'      => ['label' => 'All',      'status' => null],
    'active'   => ['label' => 'Active',   'status' => 'open'],
    'resolved' => ['label' => 'Resolved', 'status' => 'resolved'],
];
$filter = isset($filters[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';
$mine   = ['p_user_id' => $currentUser['id']];
$counts = array_map(fn($f) => (int) db_value('count_reports', $mine + ['p_status' => $f['status']]), $filters);

$perPage = 10;
$total   = $counts[$filter];
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset  = ($page - 1) * $perPage;
$shown   = db_rows('search_reports', $mine + ['p_status' => $filters[$filter]['status'], 'p_limit' => $perPage, 'p_offset' => $offset]);

$reportsUrl = fn(string $f, int $p = 1) => 'reports.php' . (($q = http_build_query(array_filter(['filter' => $f === 'all' ? null : $f, 'page' => $p > 1 ? $p : null]))) ? '?' . $q : '');
$pageUrl    = fn(int $p) => $reportsUrl($filter, $p);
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
      <?php foreach ($filters as $key => $f): ?>
        <a href="<?= e($reportsUrl($key)) ?>" class="bcn-res-filter-tab<?= $key === $filter ? ' active' : '' ?>"<?= $key === $filter ? ' aria-current="page"' : '' ?>><?= e($f['label']) ?> (<?= $counts[$key] ?>)</a>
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
    <?php else: ?>
      <footer class="bcn-table-footer bcn-res-list-foot">
        <p class="bcn-body text-secondary-bcn mb-0 flex-grow-1">Showing <?= $offset + 1 ?>–<?= $offset + count($shown) ?> of <?= $total ?> reports</p>
        <?php require __DIR__ . '/../includes/pager.php'; ?>
      </footer>
    <?php endif; ?>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/resident.js"></script>
</body>
</html>
