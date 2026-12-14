<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'profile';
$pageTitle  = 'Profile';
$uid = $currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $flash = ['errors' => [], 'old' => []];

    if (!csrf_ok()) {
        $flash['errors']['form'] = 'Your session expired. Please try again.';
    } elseif ($action === 'details') {
        [$val, $e] = read_person_form($_POST);
        $val['emergency_contact_name'] = trim($_POST['emergency_contact_name'] ?? '');
        $val['emergency_contact_no']   = mobile_for_db($_POST['emergency_contact_no'] ?? '');
        if ($val['emergency_contact_no'] !== '' && !preg_match('/^\+639\d{9}$/', $val['emergency_contact_no'])) {
            $e['emergency_contact_no'] = 'Enter a 10-digit mobile number starting with 9.';
        }
        if (!$e) {
            try {
                db_call('update_user', ['p_actor_id' => $uid, 'p_user_id' => $uid] + person_args($val) + [
                    'p_emergency_contact_name' => $val['emergency_contact_name'],
                    'p_emergency_contact_no'   => $val['emergency_contact_no'],
                ]);
                $flash['success'] = 'Changes saved.';
            } catch (UserError $ex) {
                $e['form'] = $ex->getMessage();
            }
        }
        if ($e) {
            $flash['errors'] = $e;
            $flash['old'] = $val;
        }
    } elseif ($action === 'password') {
        $pw = (string) ($_POST['password'] ?? '');
        $e = [];
        $account = db_row('get_login', ['p_email' => $currentUser['email']]);
        if (!password_verify((string) ($_POST['current'] ?? ''), $account['password_hash'])) $e['current'] = 'That’s not your current password.';
        if ($problem = password_problem($pw)) $e['password'] = $problem;
        if ($pw !== (string) ($_POST['password_confirm'] ?? '')) $e['password_confirm'] = 'Passwords don’t match.';
        if ($e) {
            $flash['errors'] = $e;
            $flash['open'] = 'password';
        } else {
            db_call('change_password', ['p_user_id' => $uid, 'p_password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);
            $flash['success'] = 'Password changed. Use your new password next time you log in.';
        }
    }

    $_SESSION['bcn_profile_flash'] = $flash;
    header('Location: profile.php');
    exit;
}

$flash  = $_SESSION['bcn_profile_flash'] ?? [];
unset($_SESSION['bcn_profile_flash']);
$errors = $flash['errors'] ?? [];
$val    = ($flash['old'] ?? []) ?: $currentUser;

$err = fn($k) => isset($errors[$k]) ? '<p class="bcn-field-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$home = $val['home_latitude'] !== null ? [(float) $val['home_latitude'], (float) $val['home_longitude']] : null;
?>
<!doctype html>
<html lang="en">
<head>
<?php require __DIR__ . '/../includes/resident-head.php'; ?>
</head>
<body class="bcn-res"<?= ($flash['open'] ?? '') === 'password' ? ' data-open-password' : '' ?>>

<?php require __DIR__ . '/../includes/resident-header.php'; ?>

<main class="bcn-res-main">
  <div class="d-flex flex-column gap-1">
    <h1 class="bcn-res-h1">Profile</h1>
    <p class="bcn-res-lead mb-0">Keep your details up to date so responders can find and contact you.</p>
  </div>

  <?php if (!empty($flash['success'])): ?>
    <div class="bcn-auth-alert is-success" role="status"><?= e($flash['success']) ?></div>
  <?php elseif (isset($errors['form'])): ?>
    <div class="bcn-auth-alert is-error" role="alert"><?= e($errors['form']) ?></div>
  <?php elseif ($errors && ($flash['open'] ?? '') !== 'password'): ?>
    <div class="bcn-auth-alert is-error" role="alert">Please fix the highlighted fields.</div>
  <?php endif; ?>

  <div class="bcn-res-grid is-profile">
    <aside class="d-flex flex-column gap-4">
      <section class="bcn-card bcn-res-card bcn-res-id">
        <span class="bcn-res-id-avatar"><?= e($currentUser['initials']) ?></span>
        <h2 class="bcn-h3 mb-0"><?= e($currentUser['name']) ?></h2>
        <p class="bcn-body text-secondary-bcn mb-0">Resident · <?= e($currentUser['purok']) ?>, Brgy. Wawa</p>
        <?php if ($currentUser['account_status'] === 'verified'): ?>
          <span class="bcn-res-verified"><?= icon('check', 14) ?>Verified resident</span>
        <?php else: ?>
          <span class="bcn-res-verified is-pending" title="The barangay is still checking your account"><?= icon('nav-clock', 14) ?>Pending verification</span>
        <?php endif; ?>
        <p class="bcn-caption text-secondary-bcn mb-0"><?= e($currentUser['email']) ?></p>
      </section>

      <section class="bcn-card bcn-res-account">
        <button type="button" class="bcn-res-account-item" data-bs-toggle="modal" data-bs-target="#bcnPasswordModal">
          <?= icon('auth-lock', 20) ?><span>Change password</span><?= icon('chevron-right', 18) ?>
        </button>
        <a href="../logout.php" class="bcn-res-account-item is-danger"><?= icon('logout', 20) ?><span>Log out</span></a>
      </section>
    </aside>

    <div class="d-flex flex-column gap-4">
      <form method="post" action="profile.php" class="bcn-card bcn-res-card" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="details">
        <h2 class="bcn-h3 mb-0">Personal information</h2>

        <?php $prefix = 'p'; require __DIR__ . '/../includes/person-fields.php'; ?>

        <div class="bcn-field">
          <span class="bcn-field-label">Your home on the map</span>
          <p class="bcn-caption text-secondary-bcn mb-0">You get alerts for emergencies within 500 m of this pin. Only barangay staff can see it.</p>
          <?= map_tag('pHome', ['pick' => ['lat' => 'pLat', 'lng' => 'pLng'], 'start' => $home, 'puroks' => true, 'height' => 220]) ?>
          <input type="hidden" name="home_latitude" id="pLat" value="<?= e($val['home_latitude'] ?? '') ?>">
          <input type="hidden" name="home_longitude" id="pLng" value="<?= e($val['home_longitude'] ?? '') ?>">
          <button type="button" class="bcn-link-red align-self-start" data-locate="pHome">Use my current location</button>
        </div>

        <h2 class="bcn-h3 mb-0">Emergency contact <span class="bcn-opt">(optional)</span></h2>
        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="pEName">Name and relationship</label>
            <div class="bcn-box"><input id="pEName" name="emergency_contact_name" class="bcn-upper" value="<?= e($val['emergency_contact_name'] ?? '') ?>" maxlength="150" placeholder="e.g. Maria Dela Cruz (mother)"></div>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="pEContact">Mobile number</label>
            <div class="bcn-box has-prefix<?= $inv('emergency_contact_no') ?>"><span class="bcn-prefix">+63</span><input id="pEContact" name="emergency_contact_no" value="<?= e(substr(str_replace(' ', '', format_mobile($val['emergency_contact_no'] ?? '')), 1)) ?>" inputmode="numeric" maxlength="12" placeholder="912 345 6789" data-mobile></div>
            <?= $err('emergency_contact_no') ?>
          </div>
        </div>

        <div class="bcn-res-form-actions">
          <a href="profile.php" class="bcn-res-btn-ghost">Cancel</a>
          <button type="submit" class="bcn-btn-red">Save changes</button>
        </div>
      </form>
    </div>
  </div>
</main>

<div class="modal fade" id="bcnPasswordModal" tabindex="-1" aria-labelledby="bcnPasswordTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered bcn-res-dialog">
    <form method="post" action="profile.php" class="modal-content bcn-res-modal" novalidate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="password">
      <span class="bcn-res-modal-icon is-lock"><?= icon('auth-lock', 30) ?></span>
      <div class="d-flex flex-column gap-2">
        <h2 class="bcn-res-modal-title" id="bcnPasswordTitle">Change password</h2>
        <p class="bcn-res-modal-text">Use at least 8 characters with letters, numbers and a symbol.</p>
      </div>
      <div class="bcn-field">
        <label class="bcn-field-label" for="pwCurrent">Current password</label>
        <div class="bcn-box<?= $inv('current') ?>"><input type="password" id="pwCurrent" name="current" autocomplete="current-password" required></div>
        <?= $err('current') ?>
      </div>
      <div class="bcn-field">
        <label class="bcn-field-label" for="pwNew">New password</label>
        <div class="bcn-box<?= $inv('password') ?>"><input type="password" id="pwNew" name="password" autocomplete="new-password" required></div>
        <?= $err('password') ?>
      </div>
      <div class="bcn-field">
        <label class="bcn-field-label" for="pwConfirm">Confirm new password</label>
        <div class="bcn-box<?= $inv('password_confirm') ?>"><input type="password" id="pwConfirm" name="password_confirm" autocomplete="new-password" required></div>
        <?= $err('password_confirm') ?>
      </div>
      <div class="bcn-res-modal-actions">
        <button type="button" class="bcn-res-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="bcn-btn-red">Change password</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/forms.js"></script>
<script src="../assets/js/resident.js"></script>
</body>
</html>
