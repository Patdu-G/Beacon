<?php
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'history';
$icons = '../assets/img/icons/';
$root  = '../';

// ?id=BCN-0142 → one report · ?all=1 (+ the Incident History filters) → every report in that list
$all = isset($_GET['all']);
if ($all) {
    $filters = history_filters($_GET);
    $reports = filter_incidents(incident_history(), $filters);
    $backUrl = 'incident-history.php' . (($q = http_build_query(array_diff_key($_GET, ['all' => 1, 'print' => 1]))) ? '?' . $q : '');
} else {
    $one = find_incident((string) ($_GET['id'] ?? ''));
    if (!$one) {
        http_response_code(404);
        exit('Incident not found. <a href="incident-history.php">Back to Incident History</a>');
    }
    $reports = [$one];
    $backUrl = 'incident-history.php';
}
$autoPrint = isset($_GET['print']);
$title = $all ? 'Incident reports (' . count($reports) . ')' : 'Incident report #' . $reports[0]['id'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · BEACON</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/beacon.css" rel="stylesheet">
</head>
<body class="bcn-app">

<?php require __DIR__ . '/../includes/sidebar.php'; ?>

<main class="bcn-main">
  <header class="bcn-topbar bcn-no-print">
    <a href="<?= e($backUrl) ?>" class="bcn-icon-btn" aria-label="Back to Incident History" title="Back to Incident History">
      <img src="<?= $icons ?>arrow-left.svg" width="18" height="18" alt="">
    </a>
    <div class="bcn-title">
      <h1 class="bcn-h1"><?= e($title) ?></h1>
      <p class="bcn-body text-secondary-bcn mb-0">
        <?= $all ? 'Every report in your current Incident History list, one per page when printed.' : 'Submitted by the resident through the BEACON app.' ?>
      </p>
    </div>
    <button type="button" class="bcn-btn-red" onclick="window.print()">
      <img src="<?= $icons ?>printer-white.svg" width="18" height="18" alt="" class="me-2"><?= $all ? 'Print all' : 'Download / print' ?>
    </button>
  </header>

  <div class="bcn-report-stack">
    <?php foreach ($reports as $r) require __DIR__ . '/../includes/incident-report.php'; ?>
    <?php if (!$reports): ?>
      <p class="text-secondary-bcn">No incidents match these filters.</p>
    <?php endif; ?>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($autoPrint): ?>
<script>
  // Opened from a Download / Export button: wait for photos, then open the print dialog (Save as PDF)
  addEventListener('load', () => setTimeout(() => window.print(), 300));
</script>
<?php endif; ?>
</body>
</html>
