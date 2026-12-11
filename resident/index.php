<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'home';
$reports = resident_reports();
$latest  = reset($reports) ?: null;

// Set by send-report.php after a report goes out
$flash = $_SESSION['bcn_res_flash'] ?? [];
unset($_SESSION['bcn_res_flash']);
$sent = isset($flash['sent']) ? ($reports[$flash['sent']] ?? null) : null;
?>
<!doctype html>
<html lang="en">
<head>
<?php $pageTitle = 'Home'; require __DIR__ . '/../includes/resident-head.php'; ?>
</head>
<body class="bcn-res"<?= $sent ? ' data-report-sent' : '' ?>>

<?php require __DIR__ . '/../includes/resident-header.php'; ?>

<main class="bcn-res-main">
  <h1 class="visually-hidden">Home</h1>

  <?php if ($liveAlert): ?>
  <!-- Live alert from the barangay -->
  <section class="bcn-res-alert" role="alert">
    <div class="bcn-res-alert-ring"><span class="bcn-res-alert-disc"><?= icon('type-' . $liveAlert['kind'], 30) ?></span></div>
    <div class="bcn-res-alert-text">
      <div class="bcn-res-alert-eyebrow">
        <span class="bcn-res-live"><span class="bcn-res-live-dot"></span>LIVE ALERT</span>
        <span><?= e($barangay . ' · ' . time_ago($liveAlert['issued'])) ?></span>
      </div>
      <h2 class="bcn-res-alert-title"><?= e($liveAlert['title']) ?></h2>
      <p class="bcn-res-alert-body"><?= e($liveAlert['body']) ?></p>
    </div>
    <div class="bcn-res-alert-actions">
      <div class="bcn-alert-status"><span class="bcn-dot-10"></span><?= e($liveAlert['status']) ?></div>
      <a href="alert.php?id=<?= e($liveAlert['id']) ?>" class="bcn-btn-gold">View alert</a>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($flash['error'])): ?>
    <div class="bcn-auth-alert is-error mb-0" role="alert"><?= e($flash['error']) ?></div>
  <?php endif; ?>

  <div class="bcn-res-grid">
    <!-- Emergency buttons -->
    <section class="bcn-card bcn-res-emergency" aria-labelledby="sosTitle">
      <div class="d-flex flex-column gap-6">
        <h2 class="bcn-res-h2" id="sosTitle">What is your emergency?</h2>
        <p class="bcn-body text-secondary-bcn mb-0">Click a button and confirm. Your exact location is sent to the barangay automatically.</p>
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
        <a href="report.php?id=<?= e($latest['id']) ?>" class="bcn-card bcn-res-latest">
          <span class="bcn-res-type is-<?= e($latest['type']) ?>"><?= icon('type-' . $latest['type'], 22) ?></span>
          <span class="bcn-res-latest-info">
            <span class="bcn-caption text-secondary-bcn">Your latest report</span>
            <span class="bcn-body-strong"><?= e($incidentTypes[$latest['type']]['label'] . ' · ' . $latest['purok']) ?></span>
            <span class="bcn-caption text-secondary-bcn">Sent <?= e(time_ago($latest['sent_at'])) ?></span>
          </span>
          <span class="bcn-badge is-<?= e($latest['status']) ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$latest['status']]) ?></span></span>
        </a>
      <?php endif; ?>

      <section class="bcn-card bcn-res-location">
        <div>
          <h2 class="bcn-h3 mb-0">Your location</h2>
          <p class="bcn-caption text-secondary-bcn mb-0">Sent with every report you make</p>
        </div>
        <?php $mapCenter = [150, 230]; $mapYou = [150, 230]; $mapHeight = 268; require __DIR__ . '/../includes/resident-map.php'; ?>
        <p class="bcn-res-address"><?= icon('map-pin-gray', 18) ?><?= e($currentUser['purok'] . ', Brgy. Wawa') ?> · GPS on</p>
      </section>
    </aside>
  </div>
</main>

<!-- Confirm report (RW-02) — filled in by resident.js for the button that was clicked -->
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
          <span data-icon="<?= $key ?>"<?= $key === 'fire' ? '' : ' hidden' ?>><?= icon('type-' . $key, 34) ?></span>
        <?php endforeach; ?>
      </span>
      <div class="d-flex flex-column gap-2">
        <h2 class="bcn-res-modal-title" id="bcnSosTitle">Report a fire?</h2>
        <p class="bcn-res-modal-text">Your report and exact location go straight to Barangay Wawa officials. The hall alarm rings until a responder answers.</p>
      </div>

      <div class="bcn-res-loc">
        <?= icon('map-pin-gray', 22) ?>
        <span class="d-flex flex-column">
          <span class="bcn-caption text-secondary-bcn">Location to be sent</span>
          <span class="bcn-body-strong"><?= e($currentUser['purok']) ?>, Brgy. Wawa · <span id="bcnGpsText">Finding your location…</span></span>
        </span>
      </div>

      <div class="bcn-field">
        <label class="bcn-field-label" for="bcnNote">Add a short note <span class="bcn-opt">(optional)</span></label>
        <div class="bcn-box bcn-res-box"><input id="bcnNote" name="note" maxlength="200" autocomplete="off" placeholder="e.g. Smoke coming from a house near the basketball court"></div>
      </div>

      <label class="bcn-btn-outline-red bcn-res-photo" for="bcnPhoto">
        <?= icon('camera', 20) ?><span id="bcnPhotoLabel">Add a photo (optional)</span>
        <input type="file" id="bcnPhoto" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" hidden>
      </label>
      <p class="bcn-field-error" id="bcnPhotoError" hidden>Choose a JPG, PNG or WebP photo up to 5 MB.</p>

      <div class="bcn-res-modal-actions">
        <button type="button" class="bcn-res-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="bcn-btn-red" id="bcnSosSubmit">Yes, send report</button>
      </div>
    </form>
  </div>
</div>

<?php if ($sent): ?>
<!-- Report sent (RW-03) -->
<div class="modal fade" id="bcnSentModal" tabindex="-1" aria-labelledby="bcnSentTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered bcn-res-dialog">
    <div class="modal-content bcn-res-modal">
      <span class="bcn-res-modal-icon is-resolved"><?= icon('check', 34) ?></span>
      <div class="d-flex flex-column gap-2">
        <h2 class="bcn-res-modal-title" id="bcnSentTitle">Report sent</h2>
        <p class="bcn-res-modal-text">Barangay Wawa received your <?= e(strtolower($incidentTypes[$sent['type']]['label'])) ?> report and the hall alarm is ringing. A responder will be assigned shortly. Keep your phone nearby.</p>
      </div>
      <dl class="bcn-res-details">
        <div><dt>Report ID</dt><dd>#<?= e($sent['id']) ?></dd></div>
        <div><dt>Type</dt><dd><?= e($incidentTypes[$sent['type']]['label']) ?></dd></div>
        <div><dt>Location</dt><dd><?= e($sent['purok']) ?>, Brgy. Wawa</dd></div>
        <div><dt>Sent</dt><dd><?= e(sent_label($sent['sent_at'])) ?></dd></div>
        <div><dt>Status</dt><dd><span class="bcn-badge is-received"><span class="bcn-badge-dot"></span><span class="bcn-badge-text">RECEIVED</span></span></dd></div>
      </dl>
      <div class="bcn-res-modal-actions">
        <button type="button" class="bcn-btn-outline-red" data-bs-dismiss="modal">Back to home</button>
        <a href="report.php?id=<?= e($sent['id']) ?>" class="bcn-btn-red">Track my report</a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/resident.js"></script>
</body>
</html>
