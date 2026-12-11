<?php
/**
 * One printable incident report. Expects: $r (a row of report_details), $incidentTypes, $statusLabels,
 * $outcomes, $currentUser, $icons, $root (path from the page to the project root, e.g. '../').
 */
$type     = $incidentTypes[$r['incident_type']];
$photoUrl = fn(?string $file) => $file && is_file(__DIR__ . '/../uploads/incidents/' . basename($file))
    ? $root . 'uploads/incidents/' . rawurlencode(basename($file)) : null;
$residentPhoto  = $photoUrl($r['photo']);
$responderPhoto = $photoUrl($r['resolution_photo']);
$timeline = [
    ['Reported by ' . $r['reporter_name'], $r['created_at']],
    [$r['responder_name'] ? $r['responder_name'] . ' accepted and is on the way' . ($r['eta_minutes'] ? ' (about ' . $r['eta_minutes'] . ' min)' : '') : 'Waiting for a responder to accept', $r['responded_at']],
    ['Responder arrived', $r['arrived_at']],
    ['Marked resolved', $r['resolved_at']],
];
?>
<article class="bcn-report" id="report-<?= $r['report_id'] ?>">
  <header class="bcn-report-head">
    <div class="bcn-report-brand">
      <img src="<?= $icons ?>brand-mark.svg" width="40" height="40" alt="">
      <div>
        <strong>BEACON</strong>
        <span>Barangay Wawa · Tanauan City, Batangas</span>
      </div>
    </div>
    <div class="bcn-report-id">
      <span class="bcn-report-kicker">INCIDENT REPORT</span>
      <strong>#<?= e($r['report_code']) ?></strong>
    </div>
  </header>

  <div class="bcn-report-title">
    <div>
      <h2><img src="<?= $icons ?>type-<?= $r['incident_type'] ?>.svg" width="22" height="22" alt=""><?= e($type['label']) ?> · <?= e($r['purok_name']) ?></h2>
      <p><img src="<?= $icons ?>map-pin-gray.svg" width="16" height="16" alt="">Barangay Wawa · <?= e(round($r['latitude'], 5) . ', ' . round($r['longitude'], 5)) ?><?= $r['gps_accuracy_m'] ? ' (GPS ±' . (int) $r['gps_accuracy_m'] . ' m)' : ' (pin placed by resident)' ?></p>
      <?php if ($r['main_report_code']): ?>
        <p>Same emergency as <a href="incident-report.php?id=<?= $r['main_report_id'] ?>">#<?= e($r['main_report_code']) ?></a>, so it follows that report’s responder and status.</p>
      <?php elseif ($r['repeat_count'] > 0): ?>
        <p><?= (int) $r['repeat_count'] ?> other report<?= $r['repeat_count'] > 1 ? 's were' : ' was' ?> joined to this one (same emergency).</p>
      <?php endif; ?>
    </div>
    <span class="bcn-badge is-<?= $r['status'] ?>"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= $statusLabels[$r['status']] ?></span></span>
  </div>

  <dl class="bcn-report-grid">
    <div><dt>Reported by</dt><dd><?= e($r['reporter_name']) ?></dd></div>
    <div><dt>Contact number</dt><dd><?= e(format_mobile($r['reporter_mobile'])) ?></dd></div>
    <div><dt>Date reported</dt><dd><?= e(fmt_full($r['created_at'])) ?></dd></div>
    <div><dt>Responder</dt><dd><?= e($r['responder_name'] ? $r['responder_name'] . ($r['responder_position'] ? ' · ' . $r['responder_position'] : '') : '—') ?></dd></div>
    <div><dt>Response time</dt><dd><?= e(fmt_minutes(minutes_between($r['created_at'], $r['responded_at']))) ?></dd></div>
    <div><dt>Time to resolve</dt><dd><?= e(fmt_minutes(minutes_between($r['created_at'], $r['resolved_at']))) ?></dd></div>
  </dl>

  <div class="bcn-report-cols">
    <section class="bcn-report-section">
      <h3>Resident’s report</h3>
      <p class="bcn-report-quote"><?= $r['description'] ? e($r['description']) : 'No note added.' ?></p>

      <h3>Timeline</h3>
      <ol class="bcn-report-timeline">
        <?php foreach ($timeline as [$label, $at]): ?>
          <li class="<?= $at ? 'is-done' : '' ?>">
            <span class="bcn-report-step"><?= e($label) ?></span>
            <span class="bcn-report-time"><?= $at ? e(fmt_full($at)) : 'Pending' ?></span>
          </li>
        <?php endforeach; ?>
      </ol>

      <?php if ($r['outcome']): ?>
        <h3>Responder’s notes</h3>
        <p class="mb-1"><strong><?= e($outcomes[$r['outcome']]) ?></strong> · <?= $r['anyone_hurt'] ? 'Someone was hurt' : 'No one was hurt' ?></p>
        <p class="mb-0"><?= e($r['resolution_note']) ?></p>
      <?php endif; ?>
    </section>

    <section class="bcn-report-section">
      <h3>Photo from resident</h3>
      <?php if ($residentPhoto): ?>
        <a href="<?= e($residentPhoto) ?>" target="_blank" class="bcn-report-photo" title="Open full size">
          <img src="<?= e($residentPhoto) ?>" alt="Photo attached by <?= e($r['reporter_name']) ?> for report <?= e($r['report_code']) ?>">
        </a>
      <?php else: ?>
        <div class="bcn-report-photo is-empty">
          <img src="<?= $icons ?>image-off-gray.svg" width="28" height="28" alt="">
          <span>No photo attached</span>
        </div>
      <?php endif; ?>

      <?php if ($responderPhoto): ?>
        <h3>Photo from responder</h3>
        <a href="<?= e($responderPhoto) ?>" target="_blank" class="bcn-report-photo" title="Open full size">
          <img src="<?= e($responderPhoto) ?>" alt="Photo from the responder for report <?= e($r['report_code']) ?>">
        </a>
      <?php endif; ?>
    </section>
  </div>

  <footer class="bcn-report-foot">
    <div class="bcn-report-sign">
      <span class="bcn-report-line"></span>
      <strong><?= e($currentUser['name']) ?></strong>
      <span>Prepared by · <?= e($currentUser['role']) ?></span>
    </div>
    <div class="bcn-report-sign">
      <span class="bcn-report-line"></span>
      <strong>&nbsp;</strong>
      <span>Noted by · Barangay Captain</span>
    </div>
    <p class="bcn-report-generated">Generated by BEACON on <?= date('F j, Y · g:i A') ?></p>
  </footer>
</article>
