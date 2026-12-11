<?php
/**
 * Resident top bar (Figma RW-01 header). Set $activePage before including:
 * 'home' | 'reports' | 'profile'
 * Needs $currentUser. The bell shows the latest notifications from the database.
 */
$activePage = $activePage ?? 'home';
$navItems = [
    ['key' => 'home',    'label' => 'Home',       'href' => 'index.php',   'icon' => 'home'],
    ['key' => 'reports', 'label' => 'My Reports', 'href' => 'reports.php', 'icon' => 'nav-reports'],
    ['key' => 'profile', 'label' => 'Profile',    'href' => 'profile.php', 'icon' => 'user'],
];
// Notifications from the database, turned into what the bell shows
$rows = db_rows('get_notifications', ['p_user_id' => $currentUser['id'], 'p_limit' => 8]);
$unread = (int) ($rows[0]['unread_count'] ?? 0);
$notifications = array_map(function ($n) use ($incidentTypes) {
    $code = $n['report_code'];
    $type = $incidentTypes[$n['incident_type']]['label'];
    return [
        'unread' => $n['read_at'] === null,
        'when'   => $n['created_at'],
        'href'   => ($n['type'] === 'nearby' ? 'alert.php?id=' : 'report.php?id=') . $n['report_id'],
    ] + match ($n['type']) {
        'nearby'     => ['icon' => 'type-' . $n['incident_type'], 'tone' => $n['incident_type'],
                          'title' => "$type alert near you", 'meta' => $n['purok_name'] . ' · ' . distance_label($n['distance_m'])],
        'received'   => ['icon' => 'check', 'tone' => 'resolved',
                          'title' => 'Barangay Wawa received your report', 'meta' => "#$code · $type"],
        'responding' => ['icon' => 'nav-reports', 'tone' => 'gold',
                          'title' => "Report #$code is now Responding", 'meta' => ($n['responder_name'] ?? 'A responder') . ' is on the way'],
        default      => ['icon' => 'check', 'tone' => 'resolved',
                          'title' => "Report #$code was resolved", 'meta' => $type],
    };
}, $rows);
?>
<header class="bcn-res-header">
  <div class="bcn-res-bar">
    <a href="index.php" class="bcn-brand bcn-res-brand">
      <img src="../assets/img/icons/brand-mark.svg" width="44" height="44" alt="">
      <span class="bcn-wordmark">
        <span class="bcn-wordmark-title">BEACON</span>
        <span class="bcn-wordmark-sub">Barangay Wawa · Tanauan City</span>
      </span>
    </a>

    <nav class="bcn-res-nav" aria-label="Main navigation">
      <?php foreach ($navItems as $item): $isActive = $item['key'] === $activePage; ?>
        <a href="<?= e($item['href']) ?>" class="bcn-res-link<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
          <?= icon($item['icon'], 20) ?><span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="bcn-res-actions">
      <!-- Notifications (RW-07) -->
      <div class="dropdown">
        <button class="bcn-res-bell" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                aria-label="Notifications<?= $unread ? " ($unread new)" : '' ?>">
          <?= icon('bell', 20) ?>
          <?php if ($unread): ?><span class="bcn-res-bell-dot" id="bcnBellDot"></span><?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end bcn-res-panel">
          <div class="bcn-res-panel-head">
            <span class="bcn-h3 mb-0">Notifications</span>
            <?php if ($unread): ?><span class="bcn-res-count" id="bcnUnreadCount"><?= $unread ?> new</span><?php endif; ?>
            <?php if ($unread): ?><button type="button" class="bcn-link-red ms-auto" id="bcnMarkRead" data-url="../notifications-read.php" data-csrf="<?= csrf_token() ?>">Mark all as read</button><?php endif; ?>
          </div>
          <?php foreach ($notifications as $n): ?>
            <a href="<?= e($n['href']) ?>" class="bcn-res-notif<?= $n['unread'] ? ' is-unread' : '' ?>">
              <span class="bcn-res-notif-icon tone-<?= e($n['tone']) ?>"><?= icon($n['icon'], 20) ?></span>
              <span class="bcn-res-notif-text">
                <span class="bcn-body-strong"><?= e($n['title']) ?></span>
                <span class="bcn-caption text-secondary-bcn"><?= e($n['meta'] . ' · ' . time_ago($n['when'])) ?></span>
              </span>
              <?php if ($n['unread']): ?><span class="bcn-res-unread" aria-label="Unread"></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
          <?php if (!$notifications): ?><p class="bcn-caption text-secondary-bcn px-3 py-3 mb-0">No notifications yet.</p><?php endif; ?>
        </div>
      </div>

      <!-- User menu (RW-09) -->
      <div class="dropdown">
        <button class="bcn-res-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="bcn-avatar"><?= e($currentUser['initials']) ?></span>
          <span class="bcn-res-user-text">
            <span class="bcn-res-user-name"><?= e($currentUser['name']) ?></span>
            <span class="bcn-res-user-role"><?= e($currentUser['role']) ?></span>
          </span>
        </button>
        <div class="dropdown-menu dropdown-menu-end bcn-res-menu">
          <div class="bcn-res-menu-head">
            <span class="bcn-avatar"><?= e($currentUser['initials']) ?></span>
            <span class="d-flex flex-column">
              <span class="bcn-body-strong"><?= e($currentUser['name']) ?></span>
              <span class="bcn-caption text-secondary-bcn"><?= e($currentUser['contact']) ?></span>
            </span>
          </div>
          <a href="profile.php" class="bcn-res-menu-item"><?= icon('user', 20) ?>My profile</a>
          <a href="reports.php" class="bcn-res-menu-item"><?= icon('nav-reports', 20) ?>My reports</a>
          <div class="bcn-res-menu-divider"></div>
          <a href="../logout.php" class="bcn-res-menu-item is-danger"><?= icon('logout', 20) ?>Log out</a>
        </div>
      </div>
    </div>
  </div>
</header>
<?php if ($currentUser['account_status'] === 'pending'): ?>
  <div class="bcn-res-pending" role="status">Your account is waiting for verification by the barangay. You can already report emergencies. Alerts about emergencies near your home start once you are verified.</div>
<?php endif; ?>
