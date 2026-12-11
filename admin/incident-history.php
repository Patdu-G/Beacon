<?php
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'history';
$icons = '../assets/img/icons/';

$filters = history_filters($_GET);
$args    = filter_args($filters);
$presets = date_presets();

// The database does the searching, filtering and counting; we only ask for one page
$perPage = 9;
$total   = (int) db_value('count_reports', $args);
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset  = ($page - 1) * $perPage;
$visible = db_rows('search_reports', $args + ['p_limit' => $perPage, 'p_offset' => $offset]);

[, $monthFrom, $monthTo] = $presets['month'];
$monthCount = (int) db_value('count_reports', ['p_from' => $monthFrom, 'p_to' => $monthTo]);

$history_url = fn(array $override = []) => 'incident-history.php' . filter_query($filters, $override);
$printLimit  = 200;   // printing more than this at once is too heavy for a browser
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
      <p class="bcn-body text-secondary-bcn mb-0">Every report from submission to resolution. <?= number_format($monthCount) ?> reports this month.</p>
    </div>
    <div class="dropdown">
      <button type="button" class="bcn-btn-outline-red" data-bs-toggle="dropdown" aria-expanded="false">Export report (PDF/CSV)</button>
      <?php $qs = filter_query($filters); ?>
      <ul class="dropdown-menu dropdown-menu-end bcn-dropdown">
        <li><a class="dropdown-item" href="incident-report.php?all=1<?= e($qs ? '&' . ltrim($qs, '?') : '') ?>&print=1" target="_blank">Print reports (PDF) · <?= $total > $printLimit ? 'first ' . $printLimit . ' of ' . number_format($total) : $total ?></a></li>
        <li><a class="dropdown-item" href="export-incidents.php<?= e($qs) ?>">Download CSV</a></li>
      </ul>
    </div>
  </header>

  <!-- Filters (GET form; JS submits on change) -->
  <form class="bcn-filters" method="get" action="incident-history.php" id="bcnFilters">
    <label class="bcn-search bcn-w-260">
      <img src="<?= $icons ?>search.svg" width="18" height="18" alt="">
      <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search by ID, resident, responder or purok" aria-label="Search by ID, resident, responder or purok">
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
        <?php foreach (puroks() as $id => $p): ?>
          <option value="<?= $id ?>"<?= $filters['purok'] === $id ? ' selected' : '' ?>><?= e($p['name']) ?></option>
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

    <?php if (filter_query($filters) !== ''): ?>
      <a href="incident-history.php" class="bcn-link-muted">Clear filters</a>
    <?php endif; ?>
    <noscript><button type="submit" class="bcn-btn-outline-red">Apply</button></noscript>
  </form>

  <!-- Table -->
  <section class="bcn-table-card">
    <div class="bcn-table-scroll">
      <table class="bcn-table">
        <colgroup>
          <col style="width:112px"><col style="width:115px"><col style="width:100px"><col style="width:150px">
          <col style="width:150px"><col style="width:125px"><col style="width:95px"><col style="width:133px"><col>
        </colgroup>
        <thead>
          <tr>
            <th>ID</th><th>TYPE</th><th>LOCATION</th><th>REPORTED BY</th>
            <th>DATE REPORTED</th><th>RESPONDER</th><th>RESOLVED</th><th>STATUS</th><th><span class="visually-hidden">Report</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($visible as $r): ?>
            <tr class="bcn-row-link" data-href="incident-report.php?id=<?= $r['report_id'] ?>">
              <td class="bcn-id"><a href="incident-report.php?id=<?= $r['report_id'] ?>">#<?= e($r['report_code']) ?></a></td>
              <td><span class="d-inline-flex align-items-center gap-2"><img src="<?= $icons ?>type-<?= $r['incident_type'] ?>.svg" width="18" height="18" alt=""><?= e($incidentTypes[$r['incident_type']]['label']) ?></span></td>
              <td><?= e($r['purok_name']) ?></td>
              <td><?= e($r['reporter_name']) ?></td>
              <td><?= e(fmt_reported($r['created_at'])) ?></td>
              <td><?= e($r['responder_name'] ?? '—') ?></td>
              <td><?= $r['resolved_at'] ? e(fmt_reported($r['resolved_at'])) : '—' ?></td>
              <td><span class="bcn-badge is-<?= $r['status'] ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= $statusLabels[$r['status']] ?></span></span></td>
              <td class="text-end">
                <a class="bcn-row-download" href="incident-report.php?id=<?= $r['report_id'] ?>&amp;print=1" target="_blank" title="Download report #<?= e($r['report_code']) ?> as PDF">
                  <img src="<?= $icons ?>download-red.svg" width="16" height="16" alt="">Download
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$visible): ?>
            <tr><td colspan="9" class="text-center text-secondary-bcn py-5">No reports match these filters.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <footer class="bcn-table-footer">
      <p class="bcn-body text-secondary-bcn mb-0 flex-grow-1">
        <?= $total ? 'Showing ' . number_format($offset + 1) . '–' . number_format($offset + count($visible)) . ' of ' . number_format($total) . ' reports' : 'No reports' ?>
      </p>
      <?php if ($pages > 1): ?>
        <nav class="bcn-pager" aria-label="Pages">
          <?php if ($page > 1): ?>
            <a href="<?= e($history_url(['page' => $page - 1])) ?>">← Prev</a>
          <?php endif; ?>
          <?php foreach (page_numbers($page, $pages) as $p): ?>
            <?php if ($p === null): ?><span aria-hidden="true">…</span>
            <?php else: ?><a href="<?= e($history_url(['page' => $p])) ?>"<?= $p === $page ? ' class="active" aria-current="page"' : '' ?>><?= number_format($p) ?></a><?php endif; ?>
          <?php endforeach; ?>
          <?php if ($page < $pages): ?>
            <a href="<?= e($history_url(['page' => $page + 1])) ?>">Next →</a>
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

    // Whole row opens the incident report (links/buttons inside keep their own behavior)
    document.querySelectorAll('tr[data-href]').forEach(tr => tr.addEventListener('click', ev => {
      if (ev.target.closest('a, button')) return;
      if (ev.ctrlKey || ev.metaKey) window.open(tr.dataset.href, '_blank');
      else location.href = tr.dataset.href;
    }));
  })();
</script>
</body>
</html>
