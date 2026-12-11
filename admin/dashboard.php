<?php
require __DIR__ . '/../includes/data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_login();

$activePage = 'dashboard';
$icons = '../assets/img/icons/';
$today = date('l, F j, Y · g:i A');

$pinned = array_values(array_filter($incidents, fn($i) => $i['status'] !== 'resolved' && isset($i['x'])));
$selectedId = $latestAlert['incidentId'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Live Dashboard · BEACON</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/beacon.css" rel="stylesheet">
</head>
<body class="bcn-app">

<?php require __DIR__ . '/../includes/sidebar.php'; ?>

<main class="bcn-main">

  <!-- Topbar -->
  <header class="bcn-topbar">
    <button class="bcn-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#bcnSidebar" aria-controls="bcnSidebar" aria-label="Open menu">
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3 5h14M3 10h14M3 15h14" stroke="#1F1F1F" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <div class="bcn-title">
      <h1 class="bcn-h1">Live Dashboard</h1>
      <p class="bcn-body text-secondary-bcn mb-0"><span id="bcnClock"><?= e($today) ?></span> · <?= e($barangay) ?></p>
    </div>
    <label class="bcn-search">
      <img src="<?= $icons ?>search.svg" width="18" height="18" alt="">
      <input type="search" id="bcnSearch" placeholder="Search incidents, residents…" aria-label="Search incidents and residents">
    </label>
    <div class="bcn-alarm-chip<?= $hallAlarmRinging ? '' : ' is-silenced' ?>" id="bcnAlarmChip"
         title="<?= $hallAlarmRinging ? 'Rings until a responder accepts the incident' : 'Every incident has a responder' ?>">
      <span class="bcn-dot-10"></span>
      <span id="bcnAlarmText"><?= $hallAlarmRinging ? 'Hall alarm ringing' : 'Hall alarm off' ?></span>
    </div>
    <button class="bcn-icon-btn" type="button" aria-label="Notifications">
      <img src="<?= $icons ?>bell.svg" width="20" height="20" alt="">
    </button>
  </header>

  <!-- New alert banner -->
  <section class="bcn-alert" id="bcnAlert" role="alert">
    <div class="bcn-alert-icon">
      <img src="<?= $icons ?>alert-flame.svg" width="22" height="22" alt="">
    </div>
    <div class="bcn-alert-text">
      <p class="bcn-h3 text-white mb-0"><?= e($latestAlert['title']) ?></p>
      <p class="bcn-body mb-0" style="color: var(--brand-gold-soft)"><?= e($latestAlert['detail']) ?></p>
    </div>
    <?php if ($hallAlarmRinging): ?>
      <!-- No silence button: the alarm stops only when a responder accepts the incident -->
      <div class="bcn-alert-status" title="The hall alarm stops when a responder accepts the incident">
        <span class="bcn-dot-10"></span>
        Waiting for a responder
      </div>
    <?php endif; ?>
    <a href="incident-history.php?id=<?= e($latestAlert['incidentId']) ?>" class="bcn-btn-gold" data-incident="<?= e($latestAlert['incidentId']) ?>" id="bcnViewIncident">View incident</a>
  </section>

  <!-- Stats -->
  <section class="row g-3 bcn-stats">
    <?php foreach ($stats as $s): ?>
      <div class="col-6 col-xl-3">
        <div class="bcn-card bcn-stat">
          <div class="d-flex align-items-center gap-2">
            <span class="bcn-dot-10" style="background: <?= $s['dot'] ?>"></span>
            <span class="bcn-body-strong text-secondary-bcn"><?= e($s['label']) ?></span>
          </div>
          <p class="bcn-stat-value mb-0"><?= e($s['value']) ?></p>
          <p class="bcn-caption text-secondary-bcn mb-0"><?= e($s['note']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Map + Live feed -->
  <section class="bcn-content">

    <div class="bcn-card bcn-map-card">
      <div class="bcn-map-header">
        <h2 class="bcn-h3 flex-grow-1 mb-0">Incident map · Brgy. Wawa</h2>
        <?php foreach ($incidentTypes as $key => $t): ?>
          <span class="bcn-legend"><span class="bcn-dot-10 bg-type-<?= $key ?>"></span><?= e($t['label']) ?></span>
        <?php endforeach; ?>
      </div>

      <div class="bcn-map" id="bcnMap">
        <div class="bcn-map-base">
          <img class="bcn-map-layer" src="<?= $icons ?>map-water-park.svg" width="760" height="532" alt="">
          <?php
          // [left, top, width, height] in map-base pixels (from the Figma Map/Base component)
          $blocks = [[38,38,171,114],[238,38,133,114],[399,38,105,114],[38,181,171,105],[238,181,133,105],[399,181,105,105],[532,181,190,105],[38,314,171,67],[238,314,133,76],[399,314,105,86],[532,314,190,76]];
          $roads  = [[0,160,760,13],[0,296,760,10],[217,0,13,532],[380,0,10,494],[513,0,11,494],[0,19,760,6]];
          foreach ($blocks as [$l,$t,$w,$h]) echo "<div class=\"bcn-map-block\" style=\"left:{$l}px;top:{$t}px;width:{$w}px;height:{$h}px\"></div>";
          foreach ($roads as [$l,$t,$w,$h])  echo "<div class=\"bcn-map-road\" style=\"left:{$l}px;top:{$t}px;width:{$w}px;height:{$h}px\"></div>";
          ?>
          <img class="bcn-map-layer" src="<?= $icons ?>map-boundary.svg" width="760" height="532" alt="">
          <?php foreach ([['PUROK 1',57,57],['PUROK 2',257,57],['PUROK 3',57,200],['PUROK 4',257,200],['PUROK 5',551,200],['PUROK 6',257,328],['PARK',570,95]] as [$label,$l,$t]): ?>
            <span class="bcn-map-label" style="left:<?= $l ?>px;top:<?= $t ?>px"><?= $label ?></span>
          <?php endforeach; ?>
          <div class="bcn-hall-marker" style="left:408px;top:104px">
            <span class="bcn-hall-icon"><img src="<?= $icons ?>home.svg" width="13" height="13" alt=""></span>
            Brgy. Hall
          </div>
        </div>

        <span class="bcn-pulse" id="bcnPulse"></span>

        <?php foreach ($pinned as $i): ?>
          <button type="button" class="bcn-pin<?= $i['id'] === $selectedId ? ' is-selected' : '' ?>"
                  style="left:<?= (int) $i['x'] ?>px;top:<?= (int) $i['y'] ?>px"
                  data-incident="<?= e($i['id']) ?>"
                  aria-label="<?= e($incidentTypes[$i['type']]['label'] . ' in ' . $i['purok']) ?>">
            <img src="<?= $icons ?>pin-<?= $i['type'] ?>.svg" class="bcn-pin-shape" alt="">
            <img src="<?= $icons ?>pin-icon-<?= $i['type'] ?>.svg" class="bcn-pin-icon" alt="">
          </button>
        <?php endforeach; ?>

        <div class="bcn-card bcn-map-popover" id="bcnPopover">
          <p class="bcn-body-strong mb-0" id="bcnPopTitle"></p>
          <p class="bcn-caption text-secondary-bcn mb-0" id="bcnPopMeta"></p>
          <span class="bcn-badge" id="bcnPopBadge"><span class="bcn-badge-dot"></span><span class="bcn-badge-text"></span></span>
        </div>
      </div>
    </div>

    <div class="bcn-card bcn-feed">
      <div class="bcn-feed-header">
        <h2 class="bcn-h3 flex-grow-1 mb-0">Live incidents</h2>
        <span class="bcn-live"><span class="bcn-dot-8"></span>Real-time</span>
      </div>

      <div class="bcn-feed-list" id="bcnFeed">
        <?php foreach ($incidents as $i):
            $type = $incidentTypes[$i['type']]; ?>
          <button type="button"
                  class="bcn-feed-item<?= $i['id'] === $selectedId ? ' is-active' : '' ?>"
                  data-incident="<?= e($i['id']) ?>"
                  data-type="<?= e($i['type']) ?>"
                  data-type-label="<?= e($type['label']) ?>"
                  data-purok="<?= e($i['purok']) ?>"
                  data-reporter="<?= e($i['reporter']) ?>"
                  data-time="<?= e($i['time']) ?>"
                  data-status="<?= e($i['status']) ?>"
                  <?= isset($i['x']) && $i['status'] !== 'resolved' ? 'data-x="' . (int) $i['x'] . '" data-y="' . (int) $i['y'] . '"' : '' ?>>
            <span class="bcn-feed-type" style="--type-bg: <?= $type['iconBg'] ?>">
              <img src="<?= $icons ?>feed-<?= $i['type'] ?>.svg" width="20" height="20" alt="">
            </span>
            <span class="bcn-feed-info">
              <span class="bcn-body-strong"><?= e($type['label']) ?></span>
              <span class="bcn-caption text-secondary-bcn"><?= e($i['purok'] . ' · ' . $i['reporter']) ?></span>
              <span class="bcn-caption text-secondary-bcn"><?= e($i['time']) ?></span>
            </span>
            <span class="bcn-badge is-<?= e($i['status']) ?>">
              <span class="bcn-badge-dot"></span><span class="bcn-badge-text"><?= e($statusLabels[$i['status']]) ?></span>
            </span>
          </button>
        <?php endforeach; ?>
        <p class="bcn-feed-empty bcn-caption text-secondary-bcn d-none" id="bcnFeedEmpty">No incidents match your search.</p>
      </div>

      <a href="incident-history.php" class="bcn-feed-footer">View all in Incident History →</a>
    </div>

  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/dashboard.js"></script>
</body>
</html>
