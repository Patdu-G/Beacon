<?php
/**
 * Admin sidebar. Set $activePage before including:
 * 'dashboard' | 'history' | 'analytics' | 'reports' | 'users'
 */
$activePage = $activePage ?? 'dashboard';
$icons = '../assets/img/icons/';

$navGroups = [
    'MONITORING' => [
        ['key' => 'dashboard', 'label' => 'Live Dashboard',   'href' => 'dashboard.php',        'icon' => 'nav-dashboard'],
        ['key' => 'history',   'label' => 'Incident History', 'href' => 'incident-history.php', 'icon' => 'nav-clock'],
        ['key' => 'analytics', 'label' => 'Analytics',        'href' => 'analytics.php',        'icon' => 'nav-reports', 'tag' => 'Optional'],
        ['key' => 'reports',   'label' => 'Export Reports',   'href' => 'export-reports.php',   'icon' => 'nav-check',   'tag' => 'Optional'],
    ],
    'ADMINISTRATION' => [
        ['key' => 'users',     'label' => 'Users & Roles',    'href' => 'users.php',            'icon' => 'nav-users',   'tag' => 'Admin'],
    ],
];
?>
<aside class="bcn-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="bcnSidebar" aria-label="Main navigation">
  <div class="bcn-brand">
    <img src="<?= $icons ?>brand-mark.svg" width="44" height="44" alt="">
    <div class="bcn-wordmark">
      <span class="bcn-wordmark-title">BEACON</span>
      <span class="bcn-wordmark-sub">Barangay Wawa · Tanauan City</span>
    </div>
    <button type="button" class="btn-close btn-close-white ms-auto d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#bcnSidebar" aria-label="Close"></button>
  </div>

  <div class="bcn-spacer-18"></div>

  <?php foreach ($navGroups as $group => $items): ?>
    <p class="bcn-nav-group<?= $group === 'MONITORING' ? ' opacity-90' : '' ?>"><?= e($group) ?></p>
    <nav class="d-flex flex-column gap-6">
      <?php foreach ($items as $item):
          $isActive = $item['key'] === $activePage;
          // Active item uses the gold icon; others use white
          $icon = $item['icon'] . ($isActive
              ? ($item['icon'] === 'nav-dashboard' ? '' : '-gold')
              : ($item['icon'] === 'nav-dashboard' ? '-white' : ''));
      ?>
        <a href="<?= e($item['href']) ?>" class="bcn-nav-link<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
          <img src="<?= $icons . $icon ?>.svg" width="20" height="20" alt="">
          <span class="bcn-nav-label"><?= e($item['label']) ?></span>
          <?php if (!empty($item['tag'])): ?>
            <span class="bcn-nav-tag"><?= e($item['tag']) ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endforeach; ?>

  <div class="flex-grow-1"></div>

  <div class="bcn-user">
    <div class="bcn-avatar"><?= e($currentUser['initials']) ?></div>
    <div class="bcn-user-info">
      <span class="bcn-user-name"><?= e($currentUser['name']) ?></span>
      <span class="bcn-user-role"><?= e($currentUser['role']) ?></span>
    </div>
    <a href="../logout.php" class="bcn-logout" title="Log out" aria-label="Log out">
      <img src="<?= $icons ?>logout.svg" width="18" height="18" alt="">
    </a>
  </div>
</aside>
