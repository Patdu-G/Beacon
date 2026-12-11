<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'home';
$id    = $_GET['id'] ?? ($liveAlert['id'] ?? array_key_first($alerts));
$alert = $alerts[$id] ?? null;
if (!$alert) http_response_code(404);
$pageTitle = $alert ? $alert['title'] : 'Alert not found';
$others = array_filter($alerts, fn($a) => $a['id'] !== $id);
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/../includes/resident-head.php'; ?>
</head>
<body class="bcn-res">

<?php require __DIR__ . '/../includes/resident-header.php'; ?>

<main class="bcn-res-main">
  <a href="index.php" class="bcn-res-back"><?= icon('arrow-left', 18) ?>Back to home</a>

  <?php if (!$alert): ?>
    <section class="bcn-card bcn-res-card">
      <h1 class="bcn-res-h2">Alert not found</h1>
      <p class="bcn-body text-secondary-bcn mb-0">This alert may have expired. <a href="index.php" class="bcn-link-red">Go back home</a>.</p>
    </section>
  <?php else: $isFire = $alert['kind'] !== 'advisory'; ?>

  <!-- Alert hero -->
  <section class="bcn-res-alert<?= $isFire ? '' : ' is-advisory' ?>">
    <div class="bcn-res-alert-ring"><span class="bcn-res-alert-disc"><?= icon($isFire ? 'type-' . $alert['kind'] : 'feature-megaphone', 30) ?></span></div>
    <div class="bcn-res-alert-text">
      <div class="bcn-res-alert-eyebrow">
        <span class="bcn-res-live"><?php if ($alert['live']): ?><span class="bcn-res-live-dot"></span>LIVE ALERT<?php else: ?>ADVISORY<?php endif; ?></span>
        <span>Issued by <?= e($barangay) ?> · <?= e(sent_label($alert['issued'])) ?></span>
      </div>
      <h1 class="bcn-res-alert-title"><?= e($alert['title']) ?></h1>
      <p class="bcn-res-alert-body"><?= e($alert['summary']) ?></p>
    </div>
    <?php if ($alert['status']): ?>
      <div class="bcn-res-alert-actions">
        <div class="bcn-alert-status"><span class="bcn-dot-10"></span><?= e($alert['status']) ?></div>
      </div>
    <?php endif; ?>
  </section>

  <div class="bcn-res-grid is-detail">
    <div class="d-flex flex-column gap-4">
      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">What you should do</h2>
        <ol class="bcn-res-todo">
          <?php foreach ($alert['steps'] as $i => $step): ?>
            <li><span class="bcn-res-todo-num"><?= $i + 1 ?></span><span class="bcn-res-todo-text"><?= e($step) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </section>

      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Updates</h2>
        <ul class="bcn-res-updates">
          <?php foreach ($alert['updates'] as [$when, $text]): ?>
            <li><span class="bcn-res-update-time"><?= e(date('g:i A', strtotime($when))) ?></span><span class="bcn-body"><?= e($text) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <aside class="d-flex flex-column gap-4">
      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Affected area</h2>
        <?php
          $mapCenter = [$alert['area']['x'], $alert['area']['y']];
          $mapPins = $alert['area']['pin'] ? [['type' => $alert['area']['pin'], 'x' => $alert['area']['x'], 'y' => $alert['area']['y']]] : [];
          $mapHeight = 220;
          require __DIR__ . '/../includes/resident-map.php';
        ?>
        <p class="bcn-res-address"><?= icon('map-pin-gray', 18) ?><?= e($alert['area']['label']) ?></p>
      </section>

      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Emergency hotlines</h2>
        <ul class="bcn-res-hotlines">
          <?php foreach ($hotlines as $h): ?>
            <li>
              <span class="bcn-res-hotline-icon"><?= icon('phone', 18) ?></span>
              <span class="d-flex flex-column flex-grow-1 min-w-0">
                <span class="bcn-body-strong"><?= e($h['name']) ?></span>
                <span class="bcn-caption text-secondary-bcn"><?= e($h['number'] ? format_mobile($h['number']) . ' · ' . $h['note'] : $h['note']) ?></span>
              </span>
              <?php if ($h['number']): ?>
                <a href="tel:<?= e($h['number']) ?>" class="bcn-link-red">Call</a>
              <?php else: ?>
                <span class="bcn-caption text-secondary-bcn" title="Number not added yet">Soon</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>

      <?php if ($others): ?>
        <section class="bcn-card bcn-res-card">
          <h2 class="bcn-h3 mb-0">Other alerts</h2>
          <?php foreach ($others as $o): ?>
            <a href="alert.php?id=<?= e($o['id']) ?>" class="bcn-res-other">
              <span class="bcn-res-notif-icon tone-<?= $o['kind'] === 'advisory' ? 'medical' : e($o['kind']) ?>"><?= icon($o['kind'] === 'advisory' ? 'feature-megaphone' : 'type-' . $o['kind'], 20) ?></span>
              <span class="d-flex flex-column min-w-0">
                <span class="bcn-body-strong"><?= e($o['title']) ?></span>
                <span class="bcn-caption text-secondary-bcn"><?= e(time_ago($o['issued'])) ?></span>
              </span>
            </a>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>
    </aside>
  </div>
  <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/resident.js"></script>
</body>
</html>
