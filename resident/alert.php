<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'home';

$pending = $currentUser['account_status'] !== 'verified';
$alerts = $pending ? [] : array_column(db_rows('get_alerts', ['p_user_id' => $currentUser['id']]), null, 'report_id');
$alert  = $alerts[(int) ($_GET['id'] ?? 0)] ?? reset($alerts) ?: null;
if (!$alert && !$pending) http_response_code(404);

if ($alert) {
    $type  = $incidentTypes[$alert['incident_type']]['label'];
    $over  = $alert['status'] === 'resolved';
    $state = $over ? 'Resolved' : ($alert['status'] === 'responding' ? 'Responder on the way' : 'Waiting for a responder');

    $updates = array_filter([
        [$alert['created_at'],   "$type reported in " . $alert['purok_name']],
        [$alert['responded_at'], ($alert['responder_name'] ?? 'A responder') . ' is on the way'],
        [$alert['arrived_at'],   'The responder arrived at the scene'],
        [$alert['resolved_at'],  'The emergency is over' . (isset($outcomes[$alert['outcome']]) ? ' · ' . $outcomes[$alert['outcome']] : '')],
    ], fn($u) => $u[0] !== null);

    $home = [(float) $currentUser['home_latitude'], (float) $currentUser['home_longitude']];
    $map  = [
        'pins'   => [['type' => $alert['incident_type'], 'lat' => (float) $alert['latitude'], 'lng' => (float) $alert['longitude']]],
        'home'   => $home,
        'circle' => ['lat' => $home[0], 'lng' => $home[1], 'r' => 500],
        'fit'    => true,
        'height' => 220,
    ];
}
$pageTitle = $alert ? "$type alert" : ($pending ? 'Alerts' : 'Alert not found');
$others = array_filter($alerts, fn($a) => $alert && $a['report_id'] !== $alert['report_id']);
$hotlines = array_merge([['name' => 'National Emergency Hotline', 'phone_no' => '911']], db_rows('get_hotlines'));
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

  <?php if ($pending): ?>
    <div class="bcn-res-grid is-detail">
      <section class="bcn-card bcn-res-card">
        <h1 class="bcn-res-h2">Alerts start once you’re verified</h1>
        <p class="bcn-body text-secondary-bcn mb-0">The barangay is still checking your account. Once it’s verified, you’ll get alerts here about emergencies within 500 m of your home.</p>
        <p class="bcn-body text-secondary-bcn mb-0">You can already report an emergency from the <a href="index.php" class="bcn-link-red">home page</a>. To speed up verification, visit the Barangay Wawa hall with a valid ID.</p>
      </section>
      <aside class="d-flex flex-column gap-4">
        <?php require __DIR__ . '/../includes/hotlines-card.php'; ?>
      </aside>
    </div>
  <?php elseif (!$alert): ?>
    <section class="bcn-card bcn-res-card">
      <h1 class="bcn-res-h2">No alerts</h1>
      <p class="bcn-body text-secondary-bcn mb-0">There are no emergencies near your home. <a href="index.php" class="bcn-link-red">Go back home</a>.</p>
    </section>
  <?php else: ?>

  <section class="bcn-res-alert<?= $over ? ' is-advisory' : '' ?>">
    <div class="bcn-res-alert-ring"><span class="bcn-res-alert-disc"><?= icon('type-' . $alert['incident_type'], 30) ?></span></div>
    <div class="bcn-res-alert-text">
      <div class="bcn-res-alert-eyebrow">
        <span class="bcn-res-live"><?php if (!$over): ?><span class="bcn-res-live-dot"></span>LIVE ALERT<?php else: ?>ENDED<?php endif; ?></span>
        <span><?= e($barangay) ?> · <?= e(fmt_full($alert['created_at'])) ?></span>
      </div>
      <h1 class="bcn-res-alert-title"><?= e("$type reported near your home") ?></h1>
      <p class="bcn-res-alert-body"><?= e($alert['purok_name'] . ' · ' . distance_label($alert['distance_m'])) ?></p>
    </div>
    <div class="bcn-res-alert-actions">
      <div class="bcn-alert-status"><span class="bcn-dot-10"></span><?= e($state) ?></div>
    </div>
  </section>

  <div class="bcn-res-grid is-detail">
    <div class="d-flex flex-column gap-4">
      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">What you should do</h2>
        <ol class="bcn-res-todo">
          <?php foreach ($safetySteps[$alert['incident_type']] as $i => $step): ?>
            <li><span class="bcn-res-todo-num"><?= $i + 1 ?></span><span class="bcn-res-todo-text"><?= e($step) ?></span></li>
          <?php endforeach; ?>
        </ol>
      </section>

      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Updates</h2>
        <ul class="bcn-res-updates">
          <?php foreach (array_reverse($updates) as [$when, $text]): ?>
            <li><span class="bcn-res-update-time"><?= e(fmt_time($when)) ?></span><span class="bcn-body"><?= e($text) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <aside class="d-flex flex-column gap-4">
      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Where it is</h2>
        <?= map_tag('bcnAlertMap', $map) ?>
        <p class="bcn-caption text-secondary-bcn mb-0">The blue dot is your home. The circle shows the 500 m area where you get alerts.</p>
      </section>

      <?php require __DIR__ . '/../includes/hotlines-card.php'; ?>

      <?php if ($others): ?>
        <section class="bcn-card bcn-res-card">
          <h2 class="bcn-h3 mb-0">Other alerts</h2>
          <?php foreach ($others as $o): ?>
            <a href="alert.php?id=<?= $o['report_id'] ?>" class="bcn-res-other">
              <span class="bcn-res-notif-icon tone-<?= e($o['incident_type']) ?>"><?= icon('type-' . $o['incident_type'], 20) ?></span>
              <span class="d-flex flex-column min-w-0">
                <span class="bcn-body-strong"><?= e($incidentTypes[$o['incident_type']]['label'] . ' · ' . $o['purok_name']) ?></span>
                <span class="bcn-caption text-secondary-bcn"><?= e(time_ago($o['created_at']) . ' · ' . $statusLabels[$o['status']]) ?></span>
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
