<?php
require __DIR__ . '/../includes/history-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'history';
$icons = '../assets/img/icons/';
$root  = '../';
$me    = $currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['report_id'] ?? 0);
    try {
        if (!csrf_ok()) throw new UserError('Your session expired. Please try again.');
        switch ($_POST['action'] ?? '') {
            case 'link':
                db_call('link_repeat_report', ['p_staff_id' => $me, 'p_report_id' => $id, 'p_main_report_id' => (int) $_POST['main_report_id']]);
                $msg = 'Joined to the earlier report. Its responder and status now apply to this one too.';
                break;
            case 'accept':
                $etaH = trim($_POST['eta_hours'] ?? '');
                $etaM = trim($_POST['eta_mins'] ?? '');
                if ($etaH !== '' && !preg_match('/^\d{1,2}$/', $etaH) || $etaM !== '' && !preg_match('/^\d{1,2}$/', $etaM) || (int) $etaH > 23 || (int) $etaM > 59) {
                    throw new UserError('Enter the arrival time as 0–23 hours and 0–59 minutes.');
                }
                $eta = ($etaH === '' && $etaM === '') ? null : (int) $etaH * 60 + (int) $etaM;
                db_call('accept_report', ['p_responder_id' => $me, 'p_report_id' => $id, 'p_eta_minutes' => $eta]);
                $msg = 'You accepted this report. The resident was told you are on the way.';
                break;
            case 'arrived':
                db_call('mark_arrived', ['p_responder_id' => $me, 'p_report_id' => $id]);
                $msg = 'Marked as arrived.';
                break;
            case 'resolve':
                $photo = save_photo($_FILES['resolution_photo'] ?? null);
                $hurt  = $_POST['anyone_hurt'] ?? '';
                db_call('resolve_report', [
                    'p_responder_id'     => $me,
                    'p_report_id'        => $id,
                    'p_outcome'          => $_POST['outcome'] ?? '',
                    'p_anyone_hurt'      => $hurt === '' ? null : $hurt === 'yes',
                    'p_resolution_note'  => trim($_POST['resolution_note'] ?? ''),
                    'p_resolution_photo' => $photo,
                ]);
                $msg = 'Report resolved. Thank you.';
                break;
            default:
                throw new UserError('Unknown action.');
        }
        $_SESSION['bcn_report_flash'] = ['success' => $msg];
    } catch (UserError $ex) {
        if (!empty($photo)) @unlink(__DIR__ . '/../uploads/incidents/' . $photo);
        $_SESSION['bcn_report_flash'] = ['error' => $ex->getMessage()];
    }
    header('Location: incident-report.php?id=' . $id);
    exit;
}

$all = isset($_GET['all']);
$printLimit = 200;
if ($all) {
    $filters = history_filters($_GET);
    $reports = db_rows('search_reports', filter_args($filters) + ['p_limit' => $printLimit]);
    $backUrl = 'incident-history.php' . filter_query($filters);
} else {
    $one = db_row('get_report', ['p_report_id' => (int) ($_GET['id'] ?? 0)]);
    if (!$one) {
        http_response_code(404);
        exit('Report not found. <a href="incident-history.php">Back to Incident History</a>');
    }
    $reports = [$one];
    $backUrl = 'incident-history.php';
    $similar = $one['status'] === 'received' && !$one['main_report_id']
        ? db_rows('find_similar_reports', ['p_report_id' => $one['report_id']]) : [];
}
$flash = $_SESSION['bcn_report_flash'] ?? [];
unset($_SESSION['bcn_report_flash']);
$autoPrint = isset($_GET['print']);
$title = $all ? 'Incident reports (' . count($reports) . ')' : 'Incident report #' . $reports[0]['report_code'];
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
        <?= $all ? 'The reports in your current Incident History list (up to ' . $printLimit . '), one per page when printed.' : 'Submitted by the resident through the BEACON app.' ?>
      </p>
    </div>
    <button type="button" class="bcn-btn-red" onclick="window.print()">
      <img src="<?= $icons ?>printer-white.svg" width="18" height="18" alt="" class="me-2"><?= $all ? 'Print all' : 'Download / print' ?>
    </button>
  </header>

  <?php if (!empty($flash)): ?>
    <div class="bcn-auth-alert <?= isset($flash['error']) ? 'is-error' : 'is-success' ?> bcn-no-print" role="status"><?= e($flash['error'] ?? $flash['success']) ?></div>
  <?php endif; ?>

  <?php if (!$all): $r = $reports[0]; $hidden = '<input type="hidden" name="csrf" value="' . csrf_token() . '"><input type="hidden" name="report_id" value="' . $r['report_id'] . '">'; ?>
    <?php if ($similar): ?>
      <section class="bcn-card bcn-action-card bcn-no-print">
        <h2 class="bcn-h3 mb-0">Same emergency as an earlier report?</h2>
        <p class="bcn-body text-secondary-bcn mb-0">These were reported nearby (within 300 m) in the last 2 hours. If it is the same emergency, join this report to it so only one responder goes.</p>
        <?php foreach ($similar as $s): ?>
          <form method="post" class="bcn-action-row">
            <?= $hidden ?><input type="hidden" name="action" value="link"><input type="hidden" name="main_report_id" value="<?= $s['report_id'] ?>">
            <span class="flex-grow-1"><strong>#<?= e($s['report_code']) ?></strong> · <?= e($s['reporter_name'] . ' · ' . time_ago($s['created_at']) . ' · ' . $statusLabels[$s['status']]) ?></span>
            <button type="submit" class="bcn-btn-outline-red">Yes, same emergency</button>
          </form>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php if ($currentUser['roleKey'] === 'responder' && !$r['main_report_id']): ?>
      <section class="bcn-card bcn-action-card bcn-no-print">
        <?php if ($r['status'] === 'received'): ?>
          <h2 class="bcn-h3 mb-0">Respond to this report</h2>
          <form method="post" class="bcn-action-row">
            <?= $hidden ?><input type="hidden" name="action" value="accept">
            <label class="bcn-field-label" for="eta">Arriving in about</label>
            <div class="bcn-box bcn-w-80"><input id="eta" name="eta_hours" inputmode="numeric" maxlength="2" pattern="[0-9]{1,2}" placeholder="0" aria-label="Hours" data-digits></div>
            <span class="bcn-body">hr</span>
            <div class="bcn-box bcn-w-80"><input id="etaMins" name="eta_mins" inputmode="numeric" maxlength="2" pattern="[0-9]{1,2}" placeholder="15" aria-label="Minutes" data-digits></div>
            <span class="bcn-body">min</span>
            <button type="submit" class="bcn-btn-red">Accept · I’m on my way</button>
          </form>
        <?php elseif ($r['status'] === 'responding' && $r['responder_id'] === $me): ?>
          <h2 class="bcn-h3 mb-0">You are handling this report</h2>
          <?php if (!$r['arrived_at']): ?>
            <form method="post" class="bcn-action-row">
              <?= $hidden ?><input type="hidden" name="action" value="arrived">
              <button type="submit" class="bcn-btn-outline-red">I’ve arrived at the scene</button>
            </form>
          <?php endif; ?>
          <form method="post" enctype="multipart/form-data" class="d-flex flex-column gap-3">
            <?= $hidden ?><input type="hidden" name="action" value="resolve">
            <div class="bcn-auth-row">
              <div class="bcn-field">
                <label class="bcn-field-label" for="outcome">Outcome</label>
                <div class="bcn-box is-select"><select id="outcome" name="outcome" required>
                  <option value="">Select</option>
                  <?php foreach ($outcomes as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?>
                </select></div>
              </div>
              <div class="bcn-field">
                <label class="bcn-field-label" for="hurt">Was anyone hurt?</label>
                <div class="bcn-box is-select"><select id="hurt" name="anyone_hurt" required>
                  <option value="">Select</option><option value="no">No</option><option value="yes">Yes</option>
                </select></div>
              </div>
            </div>
            <div class="bcn-field">
              <label class="bcn-field-label" for="note">What happened</label>
              <div class="bcn-box"><textarea id="note" name="resolution_note" rows="3" maxlength="1000" required placeholder="e.g. Kitchen fire put out with an extinguisher. No damage to nearby houses."></textarea></div>
            </div>
            <div class="bcn-field">
              <label class="bcn-field-label" for="rphoto">Photo <span class="bcn-opt">(optional)</span></label>
              <input type="file" id="rphoto" name="resolution_photo" accept="image/jpeg,image/png,image/webp">
            </div>
            <button type="submit" class="bcn-btn-red align-self-start">Mark as resolved</button>
          </form>
        <?php elseif ($r['status'] === 'responding'): ?>
          <p class="bcn-body text-secondary-bcn mb-0"><?= e($r['responder_name']) ?> is handling this report.</p>
        <?php else: ?>
          <p class="bcn-body text-secondary-bcn mb-0">This report is resolved.</p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>

  <div class="bcn-report-stack">
    <?php foreach ($reports as $r) require __DIR__ . '/../includes/incident-report.php'; ?>
    <?php if (!$reports): ?>
      <p class="text-secondary-bcn">No reports match these filters.</p>
    <?php endif; ?>
  </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/forms.js"></script>
<?php if ($autoPrint): ?>
<script>
  addEventListener('load', () => setTimeout(() => window.print(), 300));
</script>
<?php endif; ?>
</body>
</html>
