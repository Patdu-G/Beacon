<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/PasswordReset.php';

$icons = 'assets/img/icons/';
$token = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
$user  = $token !== '' ? PasswordReset::userFor($token) : null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $pw = (string) ($_POST['password'] ?? '');
    if (!csrf_ok()) $errors['form'] = 'Your session expired. Please try again.';
    if ($problem = password_problem($pw)) $errors['password'] = $problem;
    if ($pw !== (string) ($_POST['password_confirm'] ?? '')) $errors['password_confirm'] = 'Passwords don’t match.';

    if (!$errors) {
        PasswordReset::reset($user, $pw);
        logout();
        $_SESSION['bcn_auth_flash'] = [
            'tab' => 'login', 'errors' => [], 'old' => ['email' => $user['email']],
            'success' => 'Your password was changed. Log in with your new password.',
        ];
        header('Location: login.php');
        exit;
    }
}

$err = fn($k) => isset($errors[$k]) ? '<p class="bcn-field-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$pageTitle = 'Reset password';
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/includes/auth-head.php'; ?>
</head>
<body class="bcn-auth">

<?php require __DIR__ . '/includes/auth-brand.php'; ?>

<main class="bcn-auth-side">
  <div class="bcn-auth-form">
    <section class="bcn-auth-panel">
<?php if (!$user): ?>
      <div class="bcn-auth-heading">
        <h2 class="bcn-h1">This link has expired</h2>
        <p class="bcn-body text-secondary-bcn mb-0">Reset links work for <?= PasswordReset::MINUTES ?> minutes and only once. Ask for a new one to continue.</p>
      </div>
      <a href="forgot-password.php" class="bcn-btn-red w-100 bcn-auth-submit">Send a new link <img src="<?= $icons ?>arrow-right-white.svg" width="18" height="18" alt=""></a>
      <p class="bcn-auth-switch"><a href="login.php">Back to log in</a></p>
<?php else: ?>
      <div class="bcn-auth-heading">
        <h2 class="bcn-h1">Choose a new password</h2>
        <p class="bcn-body text-secondary-bcn mb-0">For <?= e($user['email']) ?></p>
      </div>

<?php if ($errors): ?>
      <div class="bcn-auth-alert is-error"><?= e($errors['form'] ?? 'Please fix the highlighted fields.') ?></div>
<?php endif; ?>

      <form method="post" action="reset-password.php" class="bcn-auth-fields" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="t" value="<?= e($token) ?>">
        <div class="bcn-field">
          <label class="bcn-field-label" for="signupPassword">New password</label>
          <div class="bcn-box<?= $inv('password') ?>">
            <img src="<?= $icons ?>auth-lock.svg" width="18" height="18" alt="">
            <input type="password" id="signupPassword" name="password" autocomplete="new-password" required>
            <button type="button" class="bcn-eye" data-toggle-password="signupPassword" aria-label="Show password"><img src="<?= $icons ?>auth-eye.svg" width="18" height="18" alt=""></button>
          </div>
        </div>
        <div class="bcn-field">
          <label class="bcn-field-label" for="passwordConfirm">Confirm new password</label>
          <div class="bcn-box<?= $inv('password_confirm') ?>">
            <img src="<?= $icons ?>auth-lock.svg" width="18" height="18" alt="">
            <input type="password" id="passwordConfirm" name="password_confirm" autocomplete="new-password" required>
          </div>
          <?= $err('password_confirm') ?>
        </div>
        <div class="bcn-meter" aria-hidden="true"><span id="bcnMeterBar"></span></div>
        <p class="bcn-caption mb-0<?= isset($errors['password']) ? ' text-danger' : ' text-secondary-bcn' ?>" id="bcnPwHint"><?= e($errors['password'] ?? 'At least 8 characters with letters, numbers and a symbol') ?></p>
        <button type="submit" class="bcn-btn-red w-100 bcn-auth-submit">Save new password <img src="<?= $icons ?>arrow-right-white.svg" width="18" height="18" alt=""></button>
      </form>
      <p class="bcn-auth-switch"><a href="login.php">Back to log in</a></p>
<?php endif; ?>
    </section>
  </div>
</main>

<script src="assets/js/forms.js"></script>
<script src="assets/js/auth.js"></script>
</body>
</html>
