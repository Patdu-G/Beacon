<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/PasswordReset.php';

$icons = 'assets/img/icons/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $flash = ['old' => ['email' => $email]];
    $waitUntil = $_SESSION['bcn_reset_wait'] ?? 0;

    if (!csrf_ok()) {
        $flash['error'] = 'Your session expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $flash['error'] = 'Enter a valid email address.';
    } elseif (!Mailer::configured()) {
        $flash['error'] = 'Password reset by email isn’t set up yet. Please contact the Barangay Wawa hall.';
    } elseif ($waitUntil > time()) {
        $flash['error'] = 'Please wait ' . ($waitUntil - time()) . ' seconds before asking for another link.';
    } else {
        try {
            PasswordReset::sendLink($email);
            $_SESSION['bcn_reset_wait'] = time() + 60;
            $flash = ['sent' => $email];
        } catch (Throwable $ex) {
            error_log('[BEACON reset] ' . $ex->getMessage());
            $flash['error'] = 'We couldn’t send the email right now. Please try again in a few minutes.';
        }
    }

    $_SESSION['bcn_reset_flash'] = $flash;
    header('Location: forgot-password.php');
    exit;
}

$flash = $_SESSION['bcn_reset_flash'] ?? [];
unset($_SESSION['bcn_reset_flash']);
$pageTitle = 'Forgot password';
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
      <div class="bcn-auth-heading">
        <h2 class="bcn-h1">Forgot your password?</h2>
        <p class="bcn-body text-secondary-bcn mb-0">Enter the email you use for BEACON. We’ll send you a link to choose a new password.</p>
      </div>

<?php if (!empty($flash['sent'])): ?>
      <div class="bcn-auth-alert is-success">If <?= e($flash['sent']) ?> has a BEACON account, we sent a reset link to it. The link works for <?= PasswordReset::MINUTES ?> minutes. Check your spam folder too.</div>
<?php elseif (!empty($flash['error'])): ?>
      <div class="bcn-auth-alert is-error"><?= e($flash['error']) ?></div>
<?php endif; ?>

      <form method="post" action="forgot-password.php" class="bcn-auth-fields" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="bcn-field">
          <label class="bcn-field-label" for="resetEmail">Email</label>
          <div class="bcn-box">
            <img src="<?= $icons ?>auth-mail.svg" width="18" height="18" alt="">
            <input type="email" id="resetEmail" name="email" value="<?= e($flash['old']['email'] ?? '') ?>" placeholder="you@example.com" autocomplete="username" required>
          </div>
        </div>
        <button type="submit" class="bcn-btn-red w-100 bcn-auth-submit">Send reset link <img src="<?= $icons ?>arrow-right-white.svg" width="18" height="18" alt=""></button>
      </form>
      <p class="bcn-auth-switch">Remembered it? <a href="login.php">Back to log in</a></p>
    </section>
  </div>
</main>

</body>
</html>
