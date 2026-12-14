<?php
$icons = 'assets/img/icons/';
$features = [
    ['feature-bolt.svg',      'One-tap SOS with your live location'],
    ['feature-map.svg',       'Live incident map and status tracking'],
    ['feature-megaphone.svg', 'Alerts within 500 m of your home and the barangay hall alarm'],
];
?>
<aside class="bcn-auth-brand">
  <span class="bcn-auth-ring" aria-hidden="true"></span>
  <span class="bcn-auth-glow" aria-hidden="true"></span>

  <div class="bcn-brand bcn-auth-logo">
    <img src="<?= $icons ?>brand-mark.svg" width="44" height="44" alt="">
    <div class="bcn-wordmark">
      <span class="bcn-wordmark-title">BEACON</span>
      <span class="bcn-wordmark-sub">Barangay Wawa · Tanauan City</span>
    </div>
  </div>

  <div class="bcn-auth-message">
    <h1 class="bcn-auth-headline">Faster emergency response for Barangay Wawa.</h1>
    <p class="bcn-auth-sub">Report emergencies in seconds, follow their status live and get alerts about emergencies near your home.</p>
    <ul class="bcn-auth-features">
<?php foreach ($features as [$icon, $text]): ?>
      <li><span class="bcn-auth-tile"><img src="<?= $icons . $icon ?>" width="18" height="18" alt=""></span><?= e($text) ?></li>
<?php endforeach; ?>
    </ul>
  </div>

  <p class="bcn-auth-footer">BARANGAY EMERGENCY ALERT &amp; COMMUNITY OCCURRENCE NOTIFICATION</p>
</aside>
