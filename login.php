<?php
require __DIR__ . '/includes/auth.php';

$icons = 'assets/img/icons/';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($me = current_user())) {
    header('Location: ' . home_for($me));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $flash  = ['tab' => $action === 'register' ? 'signup' : 'login', 'errors' => [], 'old' => []];

    if (!csrf_ok()) {
        $flash['errors']['form'] = 'Your session expired. Please try again.';
    } elseif ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $error = attempt_login($email, (string) ($_POST['password'] ?? ''));
        if (!$error) {
            header('Location: ' . home_for(current_user()));
            exit;
        }
        $flash['errors']['form'] = $error;
        $flash['old'] = ['email' => $email];
    } elseif ($action === 'register') {
        [$val, $e] = read_person_form($_POST);
        $val['email'] = strtolower(trim($_POST['email'] ?? ''));
        $pw = (string) ($_POST['password'] ?? '');

        if (!filter_var($val['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email address.';
        if ($val['home_latitude'] === null) $e['home'] = 'Place your home on the map.';
        if ($problem = password_problem($pw)) $e['password'] = $problem;
        if ($pw !== (string) ($_POST['password_confirm'] ?? '')) $e['password_confirm'] = 'Passwords don’t match.';

        if (!$e) {
            try {
                db_call('create_user', ['p_actor_id' => null] + person_args($val) + [
                    'p_email' => $val['email'], 'p_password_hash' => password_hash($pw, PASSWORD_DEFAULT),
                ]);
                $flash = ['tab' => 'login', 'errors' => [], 'old' => ['email' => $val['email']],
                          'success' => 'Account created! The barangay will verify it before you can log in.'];
            } catch (UserError $ex) {
                $e['form'] = $ex->getMessage();
            }
        }
        if ($e) {
            $flash['errors'] = $e;
            $flash['old'] = $val;
        }
    }

    $_SESSION['bcn_auth_flash'] = $flash;
    header('Location: login.php' . ($flash['tab'] === 'signup' ? '?tab=signup' : ''));
    exit;
}

$flash  = $_SESSION['bcn_auth_flash'] ?? [];
unset($_SESSION['bcn_auth_flash']);
$errors = $flash['errors'] ?? [];
$old    = $flash['old'] ?? [];
$tab    = ($flash['tab'] ?? $_GET['tab'] ?? 'login') === 'signup' ? 'signup' : 'login';

$err = fn($k) => isset($errors[$k]) ? '<p class="bcn-field-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $tab === 'signup' ? 'Sign up' : 'Log in' ?> · BEACON</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/beacon.css" rel="stylesheet">
  <?= map_assets('') ?>
</head>
<body class="bcn-auth" data-tab="<?= $tab ?>">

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
      <li><span class="bcn-auth-tile"><img src="<?= $icons ?>feature-bolt.svg" width="18" height="18" alt=""></span>One-tap SOS with your live location</li>
      <li><span class="bcn-auth-tile"><img src="<?= $icons ?>feature-map.svg" width="18" height="18" alt=""></span>Live incident map and status tracking</li>
      <li><span class="bcn-auth-tile"><img src="<?= $icons ?>feature-megaphone.svg" width="18" height="18" alt=""></span>Alerts within 500 m of your home and the barangay hall alarm</li>
    </ul>
  </div>

  <p class="bcn-auth-footer">BARANGAY EMERGENCY ALERT &amp; COMMUNITY OCCURRENCE NOTIFICATION</p>
</aside>

<main class="bcn-auth-side">
  <div class="bcn-auth-form">

    <div class="bcn-auth-tabs" role="tablist">
      <a href="login.php" role="tab" data-tab-link="login" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>">Log in</a>
      <a href="login.php?tab=signup" role="tab" data-tab-link="signup" aria-selected="<?= $tab === 'signup' ? 'true' : 'false' ?>">Sign up</a>
    </div>

    <section class="bcn-auth-panel" data-panel="login"<?= $tab === 'login' ? '' : ' hidden' ?>>
      <div class="bcn-auth-heading">
        <h2 class="bcn-h1">Welcome back</h2>
        <p class="bcn-body text-secondary-bcn mb-0">Log in to report emergencies and follow updates.</p>
      </div>

      <?php if (!empty($flash['success'])): ?>
        <div class="bcn-auth-alert is-success"><?= e($flash['success']) ?></div>
      <?php elseif ($tab === 'login' && isset($errors['form'])): ?>
        <div class="bcn-auth-alert is-error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" class="bcn-auth-fields" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="login">
        <div class="bcn-field">
          <label class="bcn-field-label" for="loginEmail">Email</label>
          <div class="bcn-box">
            <img src="<?= $icons ?>auth-mail.svg" width="18" height="18" alt="">
            <input type="email" id="loginEmail" name="email" value="<?= $tab === 'login' ? e($old['email'] ?? '') : '' ?>" placeholder="you@example.com" autocomplete="username" required>
          </div>
        </div>
        <div class="bcn-field">
          <label class="bcn-field-label" for="loginPassword">Password</label>
          <div class="bcn-box">
            <img src="<?= $icons ?>auth-lock.svg" width="18" height="18" alt="">
            <input type="password" id="loginPassword" name="password" autocomplete="current-password" required>
            <button type="button" class="bcn-eye" data-toggle-password="loginPassword" aria-label="Show password"><img src="<?= $icons ?>auth-eye.svg" width="18" height="18" alt=""></button>
          </div>
        </div>
        <button type="submit" class="bcn-btn-red w-100 bcn-auth-submit">Log in <img src="<?= $icons ?>arrow-right-white.svg" width="18" height="18" alt=""></button>
      </form>
      <p class="bcn-auth-switch">New to BEACON? <a href="login.php?tab=signup" data-tab-link="signup">Create an account</a></p>
    </section>

    <section class="bcn-auth-panel" data-panel="signup"<?= $tab === 'signup' ? '' : ' hidden' ?>>
      <div class="bcn-auth-heading is-compact">
        <h2 class="bcn-h1">Create your account</h2>
        <p class="bcn-body text-secondary-bcn mb-0">Register as a resident of Barangay Wawa, Tanauan City, Batangas.</p>
      </div>

      <?php if ($tab === 'signup' && $errors): ?>
        <div class="bcn-auth-alert is-error"><?= e($errors['form'] ?? 'Please fix the highlighted fields.') ?></div>
      <?php endif; ?>

      <form method="post" action="login.php?tab=signup" class="bcn-auth-fields is-compact" id="bcnSignup" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="register">

        <?php $val = $tab === 'signup' ? $old : []; $prefix = 'su'; require __DIR__ . '/includes/person-fields.php'; ?>

        <div class="bcn-field">
          <label class="bcn-field-label" for="suEmail">Email <span class="bcn-req">*</span></label>
          <div class="bcn-box<?= $inv('email') ?>"><input type="email" id="suEmail" name="email" value="<?= e($val['email'] ?? '') ?>" placeholder="you@example.com" autocomplete="email" required></div>
          <?= $err('email') ?>
        </div>

        <div class="bcn-field">
          <span class="bcn-field-label">Your home on the map <span class="bcn-req">*</span></span>
          <p class="bcn-caption text-secondary-bcn mb-0">Use your GPS location, then drag the pin (or tap the map) to put it exactly on your house. We alert you about emergencies within 500 m of it. Only barangay staff can see it.</p>
          <?= map_tag('suHome', [
              'pick'   => ['lat' => 'suLat', 'lng' => 'suLng', 'purok' => 'suPurok', 'status' => 'suHomeStatus'],
              'start'  => !empty($val['home_latitude']) ? [(float) $val['home_latitude'], (float) $val['home_longitude']] : null,
              'puroks' => true,
              'height' => 200,
          ]) ?>
          <input type="hidden" name="home_latitude" id="suLat" value="<?= e($val['home_latitude'] ?? '') ?>">
          <input type="hidden" name="home_longitude" id="suLng" value="<?= e($val['home_longitude'] ?? '') ?>">
          <p class="bcn-caption text-secondary-bcn mb-0" id="suHomeStatus" aria-live="polite"><?= !empty($val['home_latitude']) ? 'Pin set. Drag it to adjust.' : 'Pin not placed yet.' ?></p>
          <button type="button" class="bcn-link-red align-self-start" data-locate="suHome">Use my current location</button>
          <?= $err('home') ?>
        </div>

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="signupPassword">Password <span class="bcn-req">*</span></label>
            <div class="bcn-box<?= $inv('password') ?>">
              <input type="password" id="signupPassword" name="password" autocomplete="new-password" maxlength="12" required>
              <button type="button" class="bcn-eye" data-toggle-password="signupPassword" aria-label="Show password"><img src="<?= $icons ?>auth-eye.svg" width="18" height="18" alt=""></button>
            </div>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="passwordConfirm">Confirm password <span class="bcn-req">*</span></label>
            <div class="bcn-box<?= $inv('password_confirm') ?>"><input type="password" id="passwordConfirm" name="password_confirm" autocomplete="new-password" maxlength="12" required></div>
            <?= $err('password_confirm') ?>
          </div>
        </div>

        <div class="bcn-meter" aria-hidden="true"><span id="bcnMeterBar"></span></div>
        <p class="bcn-caption mb-0<?= isset($errors['password']) ? ' text-danger' : ' text-secondary-bcn' ?>" id="bcnPwHint"><?= e($errors['password'] ?? '8–12 characters with letters, numbers and a symbol') ?></p>

        <button type="submit" class="bcn-btn-red w-100 bcn-auth-submit">Create account <img src="<?= $icons ?>arrow-right-white.svg" width="18" height="18" alt=""></button>
      </form>
      <p class="bcn-auth-switch">Already registered? <a href="login.php" data-tab-link="login">Log in</a></p>
    </section>

  </div>
</main>

<script src="assets/js/forms.js"></script>
<script src="assets/js/auth.js"></script>
</body>
</html>
