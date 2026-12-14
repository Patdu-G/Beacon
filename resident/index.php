<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'home';
$me = ['p_user_id' => $currentUser['id']];

$liveAlert = current(array_filter(db_rows('get_alerts', $me), fn($a) => $a['status'] !== 'resolved')) ?: null;
$latest    = db_row('search_reports', $me + ['p_limit' => 1]);

$flash = $_SESSION['bcn_res_flash'] ?? [];
unset($_SESSION['bcn_res_flash']);
$sent = isset($flash['sent']) ? db_row('get_report', ['p_report_id' => $flash['sent']] + $me) : null;
$sentDetails = $sent ? [
  'Report ID' => '#' . e($sent['report_code']),
  'Type'      => e($incidentTypes[$sent['incident_type']]['label']),
  'Location'  => e($sent['purok_name']) . ', Brgy. Wawa',
  'Sent'      => e(fmt_full($sent['created_at'])),
  'Status'    => '<span class="bcn-badge is-received"><span class="bcn-badge-dot"></span><span class="bcn-badge-text">RECEIVED</span></span>',
] : [];

$home = $currentUser['home_latitude'] !== null ? [(float) $currentUser['home_latitude'], (float) $currentUser['home_longitude']] : null;
$radius = 500;
$incidentPins = array_map(fn($i) => [
  'id' => (int) $i['report_id'],
  'type' => $i['incident_type'],
  'lat' => (float) $i['latitude'],
  'lng' => (float) $i['longitude'],
  'title' => $incidentTypes[$i['incident_type']]['label'] . ' · ' . $i['purok_name'] . ($i['is_mine'] ? ' (your report)' : ''),
  'meta' => trim(($i['distance_m'] !== null ? distance_label($i['distance_m']) . ' · ' : '') . time_ago($i['created_at'])),
  'status' => $i['status'],
  'href' => $i['is_mine'] ? 'report.php?id=' . $i['report_id'] : null,
], db_rows('get_active_incidents', $me));
?>
<!doctype html>
<html lang="en">

<head>
  <?php $pageTitle = 'Home';
  require __DIR__ . '/../includes/resident-head.php'; ?>
</head>

<body class="bcn-res" <?= $sent ? ' data-report-sent' : '' ?>>

  <?php require __DIR__ . '/../includes/resident-header.php'; ?>

  <main class="bcn-res-main">
    <h1 class="visually-hidden">Home</h1>

    <?php if ($liveAlert): ?>
      <section class="bcn-res-alert" role="alert">
        <div class="bcn-res-alert-ring"><span class="bcn-res-alert-disc"><?= icon('type-' . $liveAlert['incident_type'], 30) ?></span></div>
        <div class="bcn-res-alert-text">
          <div class="bcn-res-alert-eyebrow">
            <span class="bcn-res-live"><span class="bcn-res-live-dot"></span>LIVE ALERT</span>
            <span><?= e($barangay . ' · ' . time_ago($liveAlert['created_at'])) ?></span>
          </div>
          <h2 class="bcn-res-alert-title"><?= e($incidentTypes[$liveAlert['incident_type']]['label'] . ' reported near your home') ?></h2>
          <p class="bcn-res-alert-body"><?= e($liveAlert['purok_name'] . ' · ' . distance_label($liveAlert['distance_m']) . '. Stay safe and keep the road clear for responders.') ?></p>
        </div>
        <div class="bcn-res-alert-actions">
          <div class="bcn-alert-status"><span class="bcn-dot-10"></span><?= $liveAlert['status'] === 'responding' ? 'Responder on the way' : 'Waiting for a responder' ?></div>
          <a href="alert.php?id=<?= $liveAlert['report_id'] ?>" class="bcn-btn-gold">View alert</a>
        </div>
      </section>
    <?php endif; ?>

    <?php if (!empty($flash['error'])): ?>
      <div class="bcn-auth-alert is-error mb-0" role="alert"><?= e($flash['error']) ?></div>
    <?php endif; ?>

    <div class="bcn-res-grid">
      <section class="bcn-card bcn-res-emergency" aria-labelledby="sosTitle">
        <div class="d-flex flex-column gap-6">
          <h2 class="bcn-res-h2" id="sosTitle">What is your emergency?</h2>
          <p class="bcn-body text-secondary-bcn mb-0">Click a button, check the pin on the map, and confirm. The barangay gets your report right away.</p>
        </div>
        <div class="bcn-sos-grid">
          <?php foreach ($sosTypes as $key => $t): ?>
            <button type="button" class="bcn-sos is-<?= $key ?>" data-sos="<?= $key ?>"
              data-title="<?= e($t['title']) ?>" data-placeholder="<?= e($t['placeholder']) ?>" data-label="<?= e($t['label']) ?>"
              data-bs-toggle="modal" data-bs-target="#bcnSosModal">
              <span class="bcn-sos-icon"><?= icon('type-' . $key, 34) ?></span>
              <span class="bcn-sos-label"><?= e(strtoupper($t['label'])) ?></span>
              <span class="bcn-sos-sub"><?= e($t['local']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </section>

      <aside class="bcn-res-side">
        <?php if ($latest): ?>
          <a href="report.php?id=<?= $latest['report_id'] ?>" class="bcn-card bcn-res-latest">
            <span class="bcn-res-type is-<?= e($latest['incident_type']) ?>"><?= icon('type-' . $latest['incident_type'], 22) ?></span>
            <span class="bcn-res-latest-info">
              <span class="bcn-caption text-secondary-bcn">Your latest report</span>
              <span class="bcn-body-strong"><?= e($incidentTypes[$latest['incident_type']]['label'] . ' · ' . $latest['purok_name']) ?></span>
              <span class="bcn-caption text-secondary-bcn">Sent <?= e(time_ago($latest['created_at'])) ?></span>
            </span>
            <span class="bcn-badge is-<?= e($latest['status']) ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$latest['status']]) ?></span></span>
          </a>
        <?php endif; ?>

        <section class="bcn-card bcn-res-location">
          <div>
            <h2 class="bcn-h3 mb-0">Your home area</h2>
            <p class="bcn-caption text-secondary-bcn mb-0">You get alerts for emergencies inside the circle (<?= $radius ?> m). <?= $incidentPins ? count($incidentPins) . ' open ' . (count($incidentPins) === 1 ? 'emergency' : 'emergencies') . ' in the barangay shown on the map.' : 'No open emergencies right now.' ?></p>
          </div>
          <?= $home ? map_tag('bcnHomeMap', ['home' => $home, 'circle' => ['lat' => $home[0], 'lng' => $home[1], 'r' => $radius], 'pins' => $incidentPins, 'fit' => true]) : map_tag('bcnHomeMap', ['pins' => $incidentPins, 'fit' => true]) ?>
          <p class="bcn-res-address"><?= icon('map-pin-gray', 18) ?><?= e($currentUser['house_no'] . ', ' . $currentUser['purok'] . ', Brgy. Wawa') ?></p>
          <?php if (!$home): ?><a href="profile.php" class="bcn-link-red">Pin your home to get nearby alerts</a><?php endif; ?>
        </section>
      </aside>
    </div>
  </main>

  <div class="modal fade" id="bcnSosModal" tabindex="-1" aria-labelledby="bcnSosTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered bcn-res-dialog">
      <form class="modal-content bcn-res-modal" method="post" action="send-report.php" enctype="multipart/form-data" id="bcnSosForm" data-type="fire">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="type" value="fire" id="bcnSosType">
        <input type="hidden" name="lat" id="bcnLat">
        <input type="hidden" name="lng" id="bcnLng">
        <input type="hidden" name="accuracy" id="bcnAcc">

        <span class="bcn-res-modal-icon" id="bcnSosIcon">
          <?php foreach ($sosTypes as $key => $t): ?>
            <span data-icon="<?= $key ?>" <?= $key === 'fire' ? '' : ' hidden' ?>><?= icon('type-' . $key, 34) ?></span>
          <?php endforeach; ?>
        </span>
        <div class="d-flex flex-column gap-2">
          <h2 class="bcn-res-modal-title" id="bcnSosTitle">Report a fire?</h2>
          <p class="bcn-res-modal-text">Your report and location go straight to Barangay Wawa officials. The hall alarm rings until a responder answers.</p>
        </div>

        <div class="bcn-field">
          <span class="bcn-field-label">Where is the emergency? <span class="bcn-opt" id="bcnGpsText">Finding your location…</span></span>
          <?= map_tag('bcnSosMap', ['pick' => ['lat' => 'bcnLat', 'lng' => 'bcnLng', 'acc' => 'bcnAcc', 'purok' => 'bcnPurok'], 'start' => $home, 'puroks' => true, 'height' => 200]) ?>
        </div>

        <div class="bcn-field">
          <label class="bcn-field-label" for="bcnPurok">Purok</label>
          <div class="bcn-box is-select bcn-res-box">
            <select id="bcnPurok" name="purok_id">
              <?php foreach (puroks() as $id => $p): ?><option value="<?= $id ?>" <?= $id === (int) $currentUser['purok_id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="bcn-field">
          <label class="bcn-field-label" for="bcnNote">Add a short note <span class="bcn-opt">(optional)</span></label>
          <div class="bcn-box bcn-res-box"><input id="bcnNote" name="note" maxlength="500" autocomplete="off" placeholder="e.g. Smoke coming from a house near the basketball court"></div>
        </div>

        <label class="bcn-btn-outline-red bcn-res-photo" for="bcnPhoto">
          <?= icon('camera', 20) ?><span id="bcnPhotoLabel">Add a photo (optional)</span>
          <input type="file" id="bcnPhoto" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" hidden>
        </label>
        <button type="button" class="bcn-link-muted align-self-center" id="bcnPhotoRemove" hidden>Remove photo</button>
        <p class="bcn-field-error" id="bcnPhotoError" hidden>Choose a JPG, PNG or WebP photo up to 5 MB.</p>

        <div class="bcn-res-modal-actions">
          <button type="button" class="bcn-res-btn-ghost" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="bcn-btn-red" id="bcnSosSubmit">Yes, send report</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($sent): ?>
    <div class="modal fade" id="bcnSentModal" tabindex="-1" aria-labelledby="bcnSentTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered bcn-res-dialog">
        <div class="modal-content bcn-res-modal">
          <span class="bcn-res-modal-icon is-resolved"><?= icon('check', 34) ?></span>
          <div class="d-flex flex-column gap-2">
            <h2 class="bcn-res-modal-title" id="bcnSentTitle">Report sent</h2>
            <p class="bcn-res-modal-text">Barangay Wawa received your <?= e(strtolower($incidentTypes[$sent['incident_type']]['label'])) ?> report and the hall alarm is ringing. A responder will be assigned shortly. Keep your phone nearby.</p>
          </div>
          <dl class="bcn-res-details">
            <?php foreach ($sentDetails as $label => $html): ?>
              <div>
                <dt><?= e($label) ?></dt>
                <dd><?= $html ?></dd>
              </div>
            <?php endforeach; ?>
          </dl>
          <div class="bcn-res-modal-actions">
            <button type="button" class="bcn-btn-outline-red" data-bs-dismiss="modal">Back to home</button>
            <a href="report.php?id=<?= $sent['report_id'] ?>" class="bcn-btn-red">Track my report</a>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/resident.js"></script>
</body>

</html>