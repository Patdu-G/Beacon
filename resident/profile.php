<?php
require __DIR__ . '/../includes/resident-data.php';
require __DIR__ . '/../includes/auth.php';
$currentUser = require_resident();

$activePage = 'profile';
$pageTitle  = 'Profile';
$puroks = ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5', 'Purok 6'];
$uid = $currentUser['id'];

// ---------- POST: save details / notification settings / password (redirects back with a flash) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $flash = ['errors' => [], 'old' => []];
    $users = users_all();
    $profile = resident_profile($uid);
    $mobile = fn($v) => preg_replace('/\D/', '', (string) $v);

    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        $flash['errors']['form'] = 'Your session expired. Please try again.';
    } elseif ($action === 'details') {
        $in = [
            'name'              => trim($_POST['name'] ?? ''),
            'mobile'            => $mobile($_POST['mobile'] ?? ''),
            'purok'             => $_POST['purok'] ?? '',
            'address'           => trim($_POST['address'] ?? ''),
            'emergency_name'    => trim($_POST['emergency_name'] ?? ''),
            'emergency_contact' => $mobile($_POST['emergency_contact'] ?? ''),
        ];
        $e = [];
        if ($in['name'] === '' || mb_strlen($in['name']) > 80) $e['name'] = 'Enter your full name.';
        if (!preg_match('/^9\d{9}$/', $in['mobile'])) $e['mobile'] = 'Enter a 10-digit mobile number starting with 9.';
        if (!in_array($in['purok'], $puroks, true)) $e['purok'] = 'Select your purok.';
        if (mb_strlen($in['address']) > 120) $e['address'] = 'Keep the address under 120 characters.';
        if (mb_strlen($in['emergency_name']) > 80) $e['emergency_name'] = 'Keep the name under 80 characters.';
        if ($in['emergency_contact'] !== '' && !preg_match('/^9\d{9}$/', $in['emergency_contact'])) $e['emergency_contact'] = 'Enter a 10-digit mobile number starting with 9.';

        if ($e) {
            $flash['errors'] = $e;
            $flash['old'] = $in;
        } else {
            $users[$uid]['name']     = $in['name'];
            $users[$uid]['contact']  = '0' . $in['mobile'];
            $users[$uid]['position'] = $in['purok']; // residents' "position" is their purok (shown in Users & Roles)
            users_save($users);
            $profile['address']           = $in['address'];
            $profile['emergency_name']    = $in['emergency_name'];
            $profile['emergency_contact'] = $in['emergency_contact'] !== '' ? '0' . $in['emergency_contact'] : '';
            resident_profile_save($uid, $profile);
            $flash['success'] = 'Changes saved.';
        }
    } elseif ($action === 'prefs') {
        foreach (['sms', 'browser', 'advisories'] as $k) $profile['prefs'][$k] = isset($_POST[$k]);
        resident_profile_save($uid, $profile);
        $flash['success'] = 'Notification settings saved.';
    } elseif ($action === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $pw  = (string) ($_POST['password'] ?? '');
        $pw2 = (string) ($_POST['password_confirm'] ?? '');
        $e = [];
        if (!password_matches($users[$uid], $cur)) $e['current'] = 'That’s not your current password.';
        if (strlen($pw) < 8 || strlen($pw) > 12 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw) || !preg_match('/[^A-Za-z\d]/', $pw)) {
            $e['password'] = 'Use 8–12 characters with letters, numbers and a symbol.';
        }
        if ($pw !== $pw2) $e['password_confirm'] = 'Passwords don’t match.';
        if ($e) {
            $flash['errors'] = $e;
            $flash['open'] = 'password';
        } else {
            $users[$uid]['password'] = password_hash($pw, PASSWORD_DEFAULT);
            users_save($users);
            $flash['success'] = 'Password changed. Use your new password next time you log in.';
        }
    }

    $_SESSION['bcn_profile_flash'] = $flash;
    header('Location: profile.php');
    exit;
}

// ---------- GET ----------
$flash  = $_SESSION['bcn_profile_flash'] ?? [];
unset($_SESSION['bcn_profile_flash']);
$errors = $flash['errors'] ?? [];
$profile = resident_profile($uid);
$user = users_all()[$uid];
$email = $currentUser['email'] ?? (array_search($uid, demo_accounts(), true) ?: null);

$val = [
    'name'              => $flash['old']['name'] ?? $user['name'],
    'mobile'            => $flash['old']['mobile'] ?? substr(preg_replace('/\D/', '', $user['contact']), 1),
    'purok'             => $flash['old']['purok'] ?? $user['position'],
    'address'           => $flash['old']['address'] ?? $profile['address'],
    'emergency_name'    => $flash['old']['emergency_name'] ?? $profile['emergency_name'],
    'emergency_contact' => $flash['old']['emergency_contact'] ?? substr(preg_replace('/\D/', '', $profile['emergency_contact']), 1),
];
$err = fn($k) => isset($errors[$k]) ? '<p class="bcn-field-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$prefs = [
    'sms'        => ['SMS alerts',            'Text me about emergencies near my purok'],
    'browser'    => ['Browser notifications', 'Show alerts on this computer while BEACON is open'],
    'advisories' => ['Barangay advisories',   'Typhoon, flood and other announcements from Barangay Wawa'],
];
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
        <h2 class="bcn-h3 mb-0"><?= e($user['name']) ?></h2>
        <p class="bcn-body text-secondary-bcn mb-0">Resident · <?= e($user['position']) ?>, Brgy. Wawa</p>
        <span class="bcn-res-verified"><?= icon('check', 14) ?>Verified resident</span>
        <?php if ($email): ?><p class="bcn-caption text-secondary-bcn mb-0"><?= e($email) ?></p><?php endif; ?>
      </section>

      <section class="bcn-card bcn-res-account">
        <button type="button" class="bcn-res-account-item" data-bs-toggle="modal" data-bs-target="#bcnPasswordModal">
          <?= icon('auth-lock', 20) ?><span>Change password</span><?= icon('chevron-right', 18) ?>
        </button>
        <a href="../logout.php" class="bcn-res-account-item is-danger"><?= icon('logout', 20) ?><span>Log out</span></a>
      </section>
    </aside>

    <div class="d-flex flex-column gap-4">
      <!-- Personal information -->
      <form method="post" action="profile.php" class="bcn-card bcn-res-card" novalidate>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="details">
        <h2 class="bcn-h3 mb-0">Personal information</h2>

        <div class="bcn-res-fields">
          <div class="bcn-field">
            <label class="bcn-field-label" for="pName">Full name</label>
            <div class="bcn-box<?= $inv('name') ?>"><input id="pName" name="name" value="<?= e($val['name']) ?>" maxlength="80" autocomplete="name" required></div>
            <?= $err('name') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="pMobile">Mobile number</label>
            <div class="bcn-box has-prefix<?= $inv('mobile') ?>"><span class="bcn-prefix">+63</span><input id="pMobile" name="mobile" value="<?= e($val['mobile']) ?>" inputmode="numeric" maxlength="12" autocomplete="tel-national" placeholder="912 345 6789" required></div>
            <?= $err('mobile') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="pPurok">Purok</label>
            <div class="bcn-box is-select<?= $inv('purok') ?>">
              <select id="pPurok" name="purok" required>
                <?php foreach ($puroks as $p): ?><option<?= $val['purok'] === $p ? ' selected' : '' ?>><?= $p ?></option><?php endforeach; ?>
              </select>
            </div>
            <?= $err('purok') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="pAddress">Street address <span class="bcn-opt">(optional)</span></label>
            <div class="bcn-box<?= $inv('address') ?>"><input id="pAddress" name="address" value="<?= e($val['address']) ?>" maxlength="120" autocomplete="street-address" placeholder="House no., street"></div>
            <?= $err('address') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="pEName">Emergency contact <span class="bcn-opt">(optional)</span></label>
            <div class="bcn-box<?= $inv('emergency_name') ?>"><input id="pEName" name="emergency_name" value="<?= e($val['emergency_name']) ?>" maxlength="80" placeholder="Name and relationship"></div>
            <?= $err('emergency_name') ?>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="pEContact">Emergency contact number <span class="bcn-opt">(optional)</span></label>
            <div class="bcn-box has-prefix<?= $inv('emergency_contact') ?>"><span class="bcn-prefix">+63</span><input id="pEContact" name="emergency_contact" value="<?= e($val['emergency_contact']) ?>" inputmode="numeric" maxlength="12" placeholder="912 345 6789"></div>
            <?= $err('emergency_contact') ?>
          </div>
        </div>

        <div class="bcn-res-form-actions">
          <a href="profile.php" class="bcn-res-btn-ghost">Cancel</a>
          <button type="submit" class="bcn-btn-red">Save changes</button>
        </div>
      </form>

      <!-- Notification settings (saved as soon as a switch changes) -->
      <form method="post" action="profile.php" class="bcn-card bcn-res-card" id="bcnPrefsForm">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="prefs">
        <h2 class="bcn-h3 mb-0">Notifications</h2>
        <div class="bcn-res-prefs">
          <?php foreach ($prefs as $key => [$label, $hint]): ?>
            <label class="bcn-res-pref" for="pref-<?= $key ?>">
              <span class="d-flex flex-column">
                <span class="bcn-body-strong"><?= e($label) ?></span>
                <span class="bcn-caption text-secondary-bcn"><?= e($hint) ?></span>
              </span>
              <span class="form-check form-switch bcn-res-switch m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="pref-<?= $key ?>" name="<?= $key ?>"<?= $profile['prefs'][$key] ? ' checked' : '' ?>>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <noscript><button type="submit" class="bcn-btn-red align-self-end">Save settings</button></noscript>
      </form>
    </div>
  </div>
</main>

<!-- Change password -->
<div class="modal fade" id="bcnPasswordModal" tabindex="-1" aria-labelledby="bcnPasswordTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered bcn-res-dialog">
    <form method="post" action="profile.php" class="modal-content bcn-res-modal" novalidate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="password">
      <span class="bcn-res-modal-icon is-lock"><?= icon('auth-lock', 30) ?></span>
      <div class="d-flex flex-column gap-2">
        <h2 class="bcn-res-modal-title" id="bcnPasswordTitle">Change password</h2>
        <p class="bcn-res-modal-text">Use 8–12 characters with letters, numbers and a symbol.</p>
      </div>
      <div class="bcn-field">
        <label class="bcn-field-label" for="pwCurrent">Current password</label>
        <div class="bcn-box<?= $inv('current') ?>"><input type="password" id="pwCurrent" name="current" autocomplete="current-password" required></div>
        <?= $err('current') ?>
      </div>
      <div class="bcn-field">
        <label class="bcn-field-label" for="pwNew">New password</label>
        <div class="bcn-box<?= $inv('password') ?>"><input type="password" id="pwNew" name="password" maxlength="12" autocomplete="new-password" required></div>
        <?= $err('password') ?>
      </div>
      <div class="bcn-field">
        <label class="bcn-field-label" for="pwConfirm">Confirm new password</label>
        <div class="bcn-box<?= $inv('password_confirm') ?>"><input type="password" id="pwConfirm" name="password_confirm" maxlength="12" autocomplete="new-password" required></div>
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
<script src="../assets/js/resident.js"></script>
</body>
</html>
