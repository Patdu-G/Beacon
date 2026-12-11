<?php
require __DIR__ . '/includes/auth.php';

$icons  = 'assets/img/icons/';
$puroks = ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5', 'Purok 6'];
$genders = ['Male', 'Female', 'Prefer not to say'];

// Already signed in → straight to their home page (dashboard for staff, resident home for residents)
if (current_user() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . home_for(current_user()));
    exit;
}

// ---------- POST: log in / register (redirects back with a flash) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $flash  = ['tab' => $action === 'register' ? 'signup' : 'login', 'errors' => [], 'old' => []];

    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        $flash['errors']['form'] = 'Your session expired. Please try again.';
    } elseif ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        [$user, $error] = attempt_login($email, (string) ($_POST['password'] ?? ''));
        if ($user) {
            header('Location: ' . home_for(current_user()));
            exit;
        }
        $flash['errors']['form'] = $error;
        $flash['old'] = ['email' => $email];
    } elseif ($action === 'register') {
        $in = [
            'first_name'  => trim($_POST['first_name'] ?? ''),
            'last_name'   => trim($_POST['last_name'] ?? ''),
            'middle_name' => trim($_POST['middle_name'] ?? ''),
            'gender'      => $_POST['gender'] ?? '',
            'mobile'      => preg_replace('/\D/', '', $_POST['mobile'] ?? ''),
            'email'       => strtolower(trim($_POST['email'] ?? '')),
            'purok'       => $_POST['purok'] ?? '',
        ];
        $pw  = (string) ($_POST['password'] ?? '');
        $pw2 = (string) ($_POST['password_confirm'] ?? '');
        $e   = [];

        if ($in['first_name'] === '') $e['first_name'] = 'Enter your first name.';
        if ($in['last_name'] === '')  $e['last_name']  = 'Enter your last name.';
        if (!in_array($in['gender'], $genders, true)) $e['gender'] = 'Select your gender.';
        if (!preg_match('/^9\d{9}$/', $in['mobile'])) $e['mobile'] = 'Enter a 10-digit mobile number starting with 9.';
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email address.';
        if (!in_array($in['purok'], $puroks, true)) $e['purok'] = 'Select your purok.';
        if (strlen($pw) < 8 || strlen($pw) > 12 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw) || !preg_match('/[^A-Za-z\d]/', $pw)) {
            $e['password'] = 'Use 8–12 characters with letters, numbers and a symbol.';
        }
        if ($pw !== $pw2) $e['password_confirm'] = 'Passwords don’t match.';

        $users = users_all();
        $taken = isset(demo_accounts()[$in['email']]) || array_filter($users, fn($u) => ($u['email'] ?? '') === $in['email']);
        if (!isset($e['email']) && $taken) $e['email'] = 'An account with this email already exists.';

        if ($e) {
            $flash['errors'] = $e;
            $flash['old'] = $in;
        } else {
            $id = max(array_keys($users)) + 1;
            $name = $in['first_name'] . ($in['middle_name'] !== '' ? ' ' . mb_substr($in['middle_name'], 0, 1) . '.' : '') . ' ' . $in['last_name'];
            $users[$id] = [
                'id' => $id, 'name' => $name, 'contact' => '0' . $in['mobile'], 'role' => 'resident',
                'position' => $in['purok'], 'account' => 'pending', 'last_active' => '—',
                'email' => $in['email'], 'password' => password_hash($pw, PASSWORD_DEFAULT), 'gender' => $in['gender'],
            ];
            users_save($users);
            $flash = ['tab' => 'login', 'errors' => [], 'old' => ['email' => $in['email']],
                      'success' => 'Account created! The barangay will verify it before you can sign in.'];
        }
    }

    $_SESSION['bcn_auth_flash'] = $flash;
    header('Location: login.php' . ($flash['tab'] === 'signup' ? '?tab=signup' : ''));
    exit;
}

// ---------- GET ----------
$flash  = $_SESSION['bcn_auth_flash'] ?? [];
unset($_SESSION['bcn_auth_flash']);
$errors = $flash['errors'] ?? [];
$old    = $flash['old'] ?? [];
$tab    = ($flash['tab'] ?? $_GET['tab'] ?? 'login') === 'signup' ? 'signup' : 'login';

$v   = fn($k) => e($old[$k] ?? '');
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
</head>
<body class="bcn-auth" data-tab="<?= $tab ?>">

<!-- Brand panel -->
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
    <p class="bcn-auth-sub">Report emergencies in seconds, follow their status live and get verified alerts from your barangay officials.</p>
    <ul class="bcn-auth-features">
      <li><span class="bcn-auth-tile"><img src="<?= $icons ?>feature-bolt.svg" width="18" height="18" alt=""></span>One-tap SOS with your live location</li>
      <li><span class="bcn-auth-tile"><img src="<?= $icons ?>feature-map.svg" width="18" height="18" alt=""></span>Live incident map and status tracking</li>
      <li><span class="bcn-auth-tile"><img src="<?= $icons ?>feature-megaphone.svg" width="18" height="18" alt=""></span>SMS alerts and the barangay hall alarm</li>
    </ul>
  </div>

  <p class="bcn-auth-footer">BARANGAY EMERGENCY ALERT &amp; COMMUNITY OCCURRENCE NOTIFICATION</p>
</aside>

<!-- Forms -->
<main class="bcn-auth-side">
  <div class="bcn-auth-form">

    <div class="bcn-auth-tabs" role="tablist">
      <a href="login.php" role="tab" data-tab-link="login" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>">Log in</a>
      <a href="login.php?tab=signup" role="tab" data-tab-link="signup" aria-selected="<?= $tab === 'signup' ? 'true' : 'false' ?>">Sign up</a>
    </div>

    <!-- ===== Log in ===== -->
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
            <input type="email" id="loginEmail" name="email" value="<?= $v('email') ?>" placeholder="you@example.com" autocomplete="username" required>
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

    <!-- ===== Sign up ===== -->
    <section class="bcn-auth-panel" data-panel="signup"<?= $tab === 'signup' ? '' : ' hidden' ?>>
      <div class="bcn-auth-heading is-compact">
        <h2 class="bcn-h1">Create your account</h2>
        <p class="bcn-body text-secondary-bcn mb-0">Register as a resident of Barangay Wawa.</p>
      </div>

      <?php if ($tab === 'signup' && isset($errors['form'])): ?>
        <div class="bcn-auth-alert is-error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php?tab=signup" class="bcn-auth-fields is-compact" id="bcnSignup" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="register">

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="firstName">First name <span class="bcn-req">*</span></label>
            <div class="bcn-box<?= $inv('first_name') ?>"><input id="firstName" name="first_name" value="<?= $v('first_name') ?>" autocomplete="given-name" maxlength="50" required></div>
            <?= $err('first_name') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="lastName">Last name <span class="bcn-req">*</span></label>
            <div class="bcn-box<?= $inv('last_name') ?>"><input id="lastName" name="last_name" value="<?= $v('last_name') ?>" autocomplete="family-name" maxlength="50" required></div>
            <?= $err('last_name') ?>
          </div>
        </div>

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="middleName">Middle name <span class="bcn-opt">(optional)</span></label>
            <div class="bcn-box"><input id="middleName" name="middle_name" value="<?= $v('middle_name') ?>" autocomplete="additional-name" maxlength="50"></div>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="gender">Gender <span class="bcn-req">*</span></label>
            <div class="bcn-box is-select<?= $inv('gender') ?>">
              <select id="gender" name="gender" required>
                <option value="">Select</option>
                <?php foreach ($genders as $g): ?><option<?= ($old['gender'] ?? '') === $g ? ' selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
              </select>
            </div>
            <?= $err('gender') ?>
          </div>
        </div>

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="mobile">Mobile number <span class="bcn-req">*</span></label>
            <div class="bcn-box has-prefix<?= $inv('mobile') ?>">
              <span class="bcn-prefix">+63</span>
              <input id="mobile" name="mobile" value="<?= $v('mobile') ?>" inputmode="numeric" autocomplete="tel-national" placeholder="912 345 6789" maxlength="12" required>
            </div>
            <?= $err('mobile') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="signupEmail">Email <span class="bcn-req">*</span></label>
            <div class="bcn-box<?= $inv('email') ?>"><input type="email" id="signupEmail" name="email" value="<?= $tab === 'signup' ? $v('email') : '' ?>" placeholder="you@example.com" autocomplete="email" required></div>
            <?= $err('email') ?>
          </div>
        </div>

        <!-- BEACON serves Barangay Wawa only, so the address is fixed -->
        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="province">Province <span class="bcn-req">*</span></label>
            <div class="bcn-box is-disabled"><input id="province" value="Batangas" disabled></div>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="city">City / Town <span class="bcn-req">*</span></label>
            <div class="bcn-box is-disabled"><input id="city" value="Tanauan City" disabled></div>
          </div>
        </div>

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="barangay">Barangay <span class="bcn-req">*</span></label>
            <div class="bcn-box is-disabled"><input id="barangay" value="Wawa" disabled></div>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="purok">Purok <span class="bcn-req">*</span></label>
            <div class="bcn-box is-select<?= $inv('purok') ?>">
              <select id="purok" name="purok" required>
                <option value="">Select purok</option>
                <?php foreach ($puroks as $p): ?><option<?= ($old['purok'] ?? '') === $p ? ' selected' : '' ?>><?= $p ?></option><?php endforeach; ?>
              </select>
            </div>
            <?= $err('purok') ?>
          </div>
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

<script src="assets/js/auth.js"></script>
</body>
</html>
