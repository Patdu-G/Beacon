<?php
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'history';
$icons = '../assets/img/icons/';

$all      = incident_history();
$filters  = history_filters($_GET);
$rows     = filter_incidents($all, $filters);
$presets  = date_presets();

$monthCount = count(filter_incidents($all, ['q' => '', 'type' => 'all', 'status' => 'all', 'purok' => 'all', 'date' => 'month']));

// Pagination
$perPage = 9;
$total   = count($rows);
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset  = ($page - 1) * $perPage;
$visible = array_slice($rows, $offset, $perPage);

/** Build a URL that keeps the current filters and overrides some keys. */
function history_url(array $filters, array $override = []): string
{
    $params = array_merge($filters, $override);
    $params = array_filter($params, fn($v, $k) => !($v === 'all' || $v === '' || ($k === 'date' && $v === 'month') || ($k === 'page' && (int) $v <= 1)), ARRAY_FILTER_USE_BOTH);
    return 'incident-history.php' . ($params ? '?' . http_build_query($params) : '');
}

$highlight = strtoupper(ltrim((string) ($_GET['id'] ?? ''), '#'));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Incident History · BEACON</title>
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
      <h1 class="bcn-h1">Incident History</h1>
      <p class="bcn-body text-secondary-bcn mb-0">Every report from submission to resolution. <?= $monthCount ?> incidents this month.</p>
    </div>
    <div class="dropdown">
      <button type="button" class="bcn-btn-outline-red" data-bs-toggle="dropdown" aria-expanded="false">Export report (PDF/CSV)</button>
      <ul class="dropdown-menu dropdown-menu-end bcn-dropdown">
        <li><a class="dropdown-item" href="export-incidents.php<?= e(substr(history_url($filters), strlen('incident-history.php'))) ?>">Download CSV</a></li>
        <li><button type="button" class="dropdown-item" onclick="window.print()">Print / save as PDF</button></li>
      </ul>
    </div>
  </header>

  <!-- Filters (GET form; JS submits on change) -->
  <form class="bcn-filters" method="get" action="incident-history.php" id="bcnFilters">
    <label class="bcn-search bcn-w-260">
      <img src="<?= $icons ?>search.svg" width="18" height="18" alt="">
      <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search by ID, resident or purok" aria-label="Search by ID, resident or purok">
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
      <span class="bcn-select-label">Status:</span>
      <select name="status" aria-label="Status">
        <option value="all">All statuses</option>
        <?php foreach ($statusLabels as $key => $label): ?>
          <option value="<?= $key ?>"<?= $filters['status'] === $key ? ' selected' : '' ?>><?= e(ucfirst(strtolower($label))) ?></option>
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

    <label class="bcn-select bcn-w-230">
      <span class="bcn-select-label">Date:</span>
      <select name="date" aria-label="Date range">
        <?php foreach ($presets as $key => [$label]): ?>
          <option value="<?= $key ?>"<?= $filters['date'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <?php if (history_url($filters) !== 'incident-history.php'): ?>
      <a href="incident-history.php" class="bcn-link-muted">Clear filters</a>
    <?php endif; ?>
    <noscript><button type="submit" class="bcn-btn-outline-red">Apply</button></noscript>
  </form>

  <!-- Table -->
  <section class="bcn-table-card">
    <div class="bcn-table-scroll">
      <table class="bcn-table">
        <colgroup>
          <col style="width:120px"><col style="width:120px"><col style="width:110px"><col style="width:160px">
          <col style="width:160px"><col style="width:140px"><col style="width:100px"><col>
        </colgroup>
        <thead>
          <tr>
            <th>ID</th><th>TYPE</th><th>LOCATION</th><th>REPORTED BY</th>
            <th>DATE REPORTED</th><th>RESPONDER</th><th>RESOLVED</th><th>STATUS</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($visible as $r): ?>
            <tr<?= $highlight === $r['id'] ? ' class="is-highlight"' : '' ?>>
              <td class="bcn-id">#<?= e($r['id']) ?></td>
              <td><span class="d-inline-flex align-items-center gap-2"><img src="<?= $icons ?>type-<?= $r['type'] ?>.svg" width="18" height="18" alt=""><?= e($incidentTypes[$r['type']]['label']) ?></span></td>
              <td><?= e($r['purok']) ?></td>
              <td><?= e($r['reporter']) ?></td>
              <td><?= e(fmt_reported($r['reported_at'])) ?></td>
              <td><?= e($r['responder'] ?? '—') ?></td>
              <td><?= e(fmt_resolved($r['resolved_at'])) ?></td>
              <td><span class="bcn-badge is-<?= $r['status'] ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= $statusLabels[$r['status']] ?></span></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$visible): ?>
            <tr><td colspan="8" class="text-center text-secondary-bcn py-5">No incidents match these filters.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <footer class="bcn-table-footer">
      <p class="bcn-body text-secondary-bcn mb-0 flex-grow-1">
        <?= $total ? 'Showing ' . ($offset + 1) . '–' . ($offset + count($visible)) . ' of ' . $total . ' incidents' : 'No incidents' ?>
      </p>
      <?php if ($pages > 1): ?>
        <nav class="bcn-pager" aria-label="Pages">
          <?php if ($page > 1): ?>
            <a href="<?= e(history_url($filters, ['page' => $page - 1])) ?>">← Prev</a>
          <?php endif; ?>
          <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="<?= e(history_url($filters, ['page' => $p])) ?>"<?= $p === $page ? ' class="active" aria-current="page"' : '' ?>><?= $p ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
            <a href="<?= e(history_url($filters, ['page' => $page + 1])) ?>">Next →</a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    </footer>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Submit filters on change; search submits after a short pause
  (() => {
    const form = document.getElementById('bcnFilters');
    form.querySelectorAll('select').forEach(s => s.addEventListener('change', () => form.submit()));
    const q = form.querySelector('input[name="q"]');
    let t;
    q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => form.submit(), 500); });
    // keep the cursor in the search box after reload
    if (q.value) { q.focus(); q.setSelectionRange(q.value.length, q.value.length); }
  })();
</script>
</body>
</html>
