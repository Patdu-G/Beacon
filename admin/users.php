<?php
require __DIR__ . '/../includes/auth.php';

$activePage = 'users';
$icons = '../assets/img/icons/';

// Users & Roles is admin-only (the database checks this again in every procedure)
$currentUser = require_admin();
$adminId = $currentUser['id'];
$tab = in_array($_GET['tab'] ?? '', ['resident', 'official', 'responder', 'admin', 'pending'], true) ? $_GET['tab'] : 'all';
$here = 'users.php' . ($tab === 'all' ? '' : '?tab=' . $tab);

// ---------- Actions (POST → redirect → GET) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $name   = trim($_POST['name'] ?? 'The user');
    $flash  = null;
    try {
        if (!csrf_ok()) throw new UserError('Your session expired. Please try again.');

        if ($action === 'verify') {
            db_call('verify_user', ['p_admin_id' => $adminId, 'p_user_id' => $id]);
            $flash = ['success', "$name is now verified."];
        } elseif ($action === 'reject') {
            db_call('reject_user', ['p_admin_id' => $adminId, 'p_user_id' => $id]);
            $flash = ['secondary', "$name’s account was rejected and removed."];
        } elseif ($action === 'role' && isset($roles[$_POST['role'] ?? ''])) {
            // Assign role (official / responder / admin) or Remove access (back to resident)
            if (!$id) throw new UserError('Choose a resident from the list.');
            $who = db_row('get_user', ['p_user_id' => $id]);
            if (!$who) throw new UserError('No user has ID ' . $id . '.');
            // At most 2 admins (the database checks this too)
            if ($_POST['role'] === 'admin' && (int) db_row('count_users')['admins'] >= 2) {
                throw new UserError('There can be at most 2 admins. Remove access from an admin first.');
            }
            if ($_POST['role'] !== 'resident' && $who['role'] !== 'resident') {
                throw new UserError($who['full_name'] . ' is already ' . $roles[$who['role']] . '. Remove their access first to give them a different role.');
            }
            db_call('set_user_role', ['p_admin_id' => $adminId, 'p_user_id' => $id, 'p_role' => $_POST['role']]);
            $flash = $_POST['role'] === 'resident'
                ? ['success', $who['full_name'] . '’s access was removed. They are a resident again. The change was logged.']
                : ['success', $who['full_name'] . ' is now ' . $roles[$_POST['role']] . '. The change was logged.'];
        } elseif ($action === 'save' && $id) {
            // Edit anyone's details (new accounts always sign up as residents)
            [$val, $e] = read_person_form($_POST);
            $val += ['id' => $id, 'position' => trim($_POST['position'] ?? ''),
                     'email' => strtolower(trim($_POST['email'] ?? '')), 'role' => $_POST['role'] ?? ''];
            if ($e) {
                $_SESSION['bcn_user_form'] = ['val' => $val, 'errors' => $e];
                throw new UserError('Please fix the highlighted fields.');
            }
            db_call('update_user', ['p_actor_id' => $adminId, 'p_user_id' => $id] + person_args($val) + ['p_position' => $val['position']]);
            $flash = ['success', 'Saved changes to ' . $val['first_name'] . ' ' . $val['last_name'] . '.'];
        }
    } catch (UserError $ex) {
        $flash = ['danger', $ex->getMessage()];
        if ($action === 'save' && !isset($_SESSION['bcn_user_form'])) $_SESSION['bcn_user_form'] = ['val' => $val ?? [], 'errors' => []];
    }
    $_SESSION['bcn_flash'] = $flash;
    header('Location: ' . $here);
    exit;
}

$flash = $_SESSION['bcn_flash'] ?? null;
$form  = $_SESSION['bcn_user_form'] ?? null;   // re-open the form after an error
unset($_SESSION['bcn_flash'], $_SESSION['bcn_user_form']);

// ---------- Listing ----------
$counts = db_row('count_users');
$tabs = [
    'all'       => ['All users',  $counts['all_users']],
    'resident'  => ['Residents',  $counts['residents']],
    'official'  => ['Officials',  $counts['officials']],
    'responder' => ['Responders', $counts['responders']],
    'admin'     => ['Admins',     $counts['admins']],
    'pending'   => ['Pending',    $counts['pending']],
];
$pendingCount = (int) $counts['pending'];

$perPage = 8;
$total   = (int) $tabs[$tab][1];
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$visible = db_rows('search_users', ['p_tab' => $tab, 'p_limit' => $perPage, 'p_offset' => ($page - 1) * $perPage]);

// Residents who can be given a role (Assign role picker)
$residentList = db_rows('search_users', ['p_tab' => 'resident', 'p_limit' => 5000, 'p_offset' => 0]);
$staffRoles = ['official' => 'Barangay official', 'responder' => 'Responder', 'admin' => 'Admin'];

$roleChip = [
    'admin'     => 'is-admin',
    'official'  => 'is-official',
    'responder' => 'is-responder',
    'resident'  => 'is-resident',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Users &amp; Roles · BEACON</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/beacon.css" rel="stylesheet">
</head>
<body class="bcn-app">

<?php require __DIR__ . '/../includes/sidebar.php'; ?>

<main class="bcn-main">

  <header class="bcn-topbar">
    <button class="bcn-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#bcnSidebar" aria-controls="bcnSidebar" aria-label="Open menu">
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3 5h14M3 10h14M3 15h14" stroke="#1F1F1F" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <div class="bcn-title">
      <h1 class="bcn-h1">Users &amp; Roles</h1>
      <p class="bcn-body text-secondary-bcn mb-0">Verify new residents and control who can access the dashboard. Only admins can change roles.</p>
    </div>
    <button type="button" class="bcn-btn-red" data-bs-toggle="modal" data-bs-target="#bcnRoleModal">+ Add official / responder</button>
  </header>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash[0]) ?> alert-dismissible fade show bcn-flash mb-0" role="alert">
      <?= e($flash[1]) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <?php if ($pendingCount > 0): ?>
    <div class="bcn-callout">
      <img src="<?= $icons ?>users-gold.svg" width="20" height="20" alt="">
      <p class="mb-0 flex-grow-1"><?= $pendingCount ?> new resident account<?= $pendingCount === 1 ? ' is' : 's are' ?> waiting for verification. Verified accounts help prevent false reports.</p>
      <a href="users.php?tab=pending" class="bcn-callout-link">Review now →</a>
    </div>
  <?php endif; ?>

  <nav class="bcn-tabs" aria-label="Filter users">
    <?php foreach ($tabs as $key => [$label, $count]): ?>
      <a href="users.php<?= $key === 'all' ? '' : '?tab=' . $key ?>" class="bcn-tab<?= $tab === $key ? ' active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
        <?= e($label) ?> (<?= number_format($count) ?>)
      </a>
    <?php endforeach; ?>
  </nav>

  <section class="bcn-table-card">
    <div class="bcn-table-scroll">
      <table class="bcn-table bcn-table-users">
        <colgroup>
          <col style="width:22%"><col style="width:12%"><col style="width:10%"><col style="width:9%">
          <col style="width:14%"><col style="width:10%"><col style="width:11%"><col style="width:12%">
        </colgroup>
        <thead>
          <tr>
            <th>NAME</th><th>CONTACT NUMBER</th><th>ROLE</th><th>POSITION</th>
            <th>ACCOUNT</th><th>LAST ACTIVE</th><th>ACCESS</th><th>ACTION</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($visible as $u): $isSelf = $u['user_id'] === $adminId; $hidden = '<input type="hidden" name="csrf" value="' . csrf_token() . '"><input type="hidden" name="id" value="' . $u['user_id'] . '"><input type="hidden" name="name" value="' . e($u['full_name']) . '">'; ?>
            <tr>
              <td>
                <span class="d-flex align-items-center gap-10">
                  <span class="bcn-avatar-sm"><?= e(initials($u['full_name'])) ?></span>
                  <span class="d-flex flex-column" style="min-width:0">
                    <span class="bcn-body-strong text-truncate"><?= e($u['full_name']) ?></span>
                    <span class="bcn-caption text-secondary-bcn text-truncate" title="<?= e($u['email']) ?>"><?= e($u['email']) ?></span>
                  </span>
                </span>
              </td>
              <td><?= e(format_mobile($u['mobile_no'])) ?></td>
              <td><span class="bcn-role <?= $roleChip[$u['role']] ?>"><?= e($roles[$u['role']]) ?></span></td>
              <td><?= e($u['position'] ?: '—') ?></td>
              <td>
                <span class="d-inline-flex align-items-center gap-6">
                  <span class="bcn-dot-8 <?= $u['account_status'] === 'pending' ? 'is-pending' : '' ?>"></span>
                  <?= $u['account_status'] === 'pending' ? 'Pending verification' : 'Verified' ?>
                </span>
              </td>
              <td><?= e($u['last_active_at'] ? time_ago($u['last_active_at']) : 'Never') ?></td>
              <td>
                  <?php if ($u['role'] !== 'resident' && !$isSelf): ?>
                    <form method="post" action="<?= e($here) ?>">
                      <?= $hidden ?>
                      <input type="hidden" name="role" value="resident">
                      <button type="submit" name="action" value="role" class="bcn-link-muted" data-confirm="Remove <?= e($u['full_name']) ?>’s <?= e($roles[$u['role']]) ?> access? They will become a resident again.">Remove access</button>
                    </form>
                  <?php endif; ?>
              </td>
              <td>
                <?php if ($u['account_status'] === 'pending'): ?>
                  <form method="post" action="<?= e($here) ?>" class="d-inline-flex align-items-center gap-10">
                    <?= $hidden ?>
                    <button type="submit" name="action" value="reject" class="bcn-link-muted" data-confirm="Reject and remove <?= e($u['full_name']) ?>’s account?">Reject</button>
                    <button type="submit" name="action" value="verify" class="bcn-btn-verify">
                      <img src="<?= $icons ?>check-white-14.svg" width="14" height="14" alt="">Verify
                    </button>
                  </form>
                <?php else: ?>
                  <button type="button" class="bcn-link-red" data-bs-toggle="modal" data-bs-target="#bcnUserModal" data-mode="edit"
                          data-user="<?= e(json_encode(['id' => $u['user_id']] + array_intersect_key($u, array_flip(['first_name', 'middle_name', 'last_name', 'gender', 'birth_date', 'mobile_no', 'purok_id', 'street', 'house_no', 'email', 'role', 'position'])))) ?>">Edit</button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$visible): ?>
            <tr><td colspan="8" class="text-center text-secondary-bcn py-5">No users in this list.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <footer class="bcn-table-footer">
      <p class="bcn-body text-secondary-bcn mb-0 flex-grow-1">
        Showing <?= count($visible) ?> of <?= number_format($total) ?> users · Role changes are logged for accountability.
      </p>
      <?php if ($pages > 1): ?>
        <nav class="bcn-pager" aria-label="Pages">
          <?php $base = 'users.php?' . ($tab === 'all' ? '' : 'tab=' . $tab . '&'); ?>
          <?php if ($page > 1): ?><a href="<?= $base ?>page=<?= $page - 1 ?>">← Prev</a><?php endif; ?>
          <?php for ($p = 1; $p <= $pages; $p++): ?>
            <a href="<?= $base ?>page=<?= $p ?>"<?= $p === $page ? ' class="active" aria-current="page"' : '' ?>><?= $p ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?><a href="<?= $base ?>page=<?= $page + 1 ?>">Next →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    </footer>
  </section>
</main>

<!-- Edit a user's details. Everyone signs up as a resident; roles are given with "+ Add official / responder". -->
<?php
  $val    = $form['val'] ?? [];
  $errors = $form['errors'] ?? [];
  $editing = !empty($val['id']);
  $inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
  $err = fn($k) => isset($errors[$k]) ? '<p class="bcn-field-error">' . e($errors[$k]) . '</p>' : '';
?>
<div class="modal fade" id="bcnUserModal" tabindex="-1" aria-labelledby="bcnUserModalTitle" aria-hidden="true"<?= $form ? ' data-reopen' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <form class="modal-content bcn-modal" method="post" action="<?= e($here) ?>" novalidate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= e($val['id'] ?? '') ?>">
      <div class="modal-header border-0 pb-0">
        <h2 class="bcn-h3 mb-0" id="bcnUserModalTitle">Edit user</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body d-flex flex-column gap-3">
        <?php $prefix = 'u'; require __DIR__ . '/../includes/person-fields.php'; ?>

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="uEmail">Email (used to log in)</label>
            <div class="bcn-box<?= $inv('email') ?>"><input type="email" id="uEmail" name="email" value="<?= e($val['email'] ?? '') ?>" autocomplete="off" readonly></div>
            <?= $err('email') ?>
          </div>
        </div>

        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="uPosition">Position <span class="bcn-opt">(staff only)</span></label>
            <div class="bcn-box"><input id="uPosition" name="position" class="bcn-upper" value="<?= e($val['position'] ?? '') ?>" maxlength="100" placeholder="e.g. Kagawad, BPAT / Tanod"></div>
          </div>
        </div>
        <p class="bcn-caption text-secondary-bcn mb-0">To give someone a role, use “+ Add official / responder”. To take it away, use “Remove access”. Every change is logged.</p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="bcn-link-muted me-2" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="bcn-btn-red" id="bcnUserSubmit">Save changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Add official / responder: give a resident the official, responder or admin role -->
<div class="modal fade" id="bcnRoleModal" tabindex="-1" aria-labelledby="bcnRoleModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content bcn-modal" method="post" action="<?= e($here) ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="role">
      <div class="modal-header border-0 pb-0">
        <h2 class="bcn-h3 mb-0" id="bcnRoleModalTitle">Add official / responder</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body d-flex flex-column gap-3">
        <div class="bcn-field">
          <label class="bcn-field-label" for="rName">Name <span class="bcn-req">*</span></label>
          <div class="bcn-box"><input id="rName" name="name" list="rResidents" autocomplete="off" placeholder="Start typing a resident’s name" required></div>
          <datalist id="rResidents">
            <?php foreach ($residentList as $r): ?><option value="<?= e($r['full_name']) ?>" data-id="<?= $r['user_id'] ?>"><?= e($r['email']) ?> · ID <?= $r['user_id'] ?></option><?php endforeach; ?>
          </datalist>
        </div>
        <div class="bcn-auth-row">
          <div class="bcn-field">
            <label class="bcn-field-label" for="rId">ID <span class="bcn-req">*</span></label>
            <div class="bcn-box"><input id="rId" name="id" inputmode="numeric" pattern="[0-9]+" placeholder="Fills in from the name" required></div>
          </div>
          <div class="bcn-field">
            <label class="bcn-field-label" for="rRole">Role <span class="bcn-req">*</span></label>
            <div class="bcn-box is-select"><select id="rRole" name="role" required>
              <option value="">Select</option>
              <?php foreach ($staffRoles as $k => $label): ?><option value="<?= $k ?>"><?= $label ?></option><?php endforeach; ?>
            </select></div>
          </div>
        </div>
        <p class="bcn-caption text-secondary-bcn mb-0">Only residents can be given a role. Everyone signs up as a resident first. Every change is logged.</p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="bcn-link-muted me-2" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="bcn-btn-red">Assign role</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/forms.js"></script>
<script>
  (() => {
    const modal = document.getElementById('bcnUserModal');
    const form = modal.querySelector('form');

    // "Add" empties the form; "Edit" fills it from the row (field names match the database columns)
    modal.addEventListener('show.bs.modal', ev => {
      const btn = ev.relatedTarget;
      if (!btn) return;                       // re-opened after an error: keep what was typed
      const u = JSON.parse(btn.dataset.user);
      form.reset();
      form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
      form.querySelectorAll('.bcn-field-error').forEach(el => el.remove());
      Array.from(form.elements).forEach(el => {
        if (!el.name || ['csrf', 'action'].includes(el.name)) return;
        let v = u[el.name] ?? '';
        if (el.name === 'mobile_no' && v) v = v.replace(/^\+63/, '').replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
        el.value = v;
      });
    });
    if (modal.hasAttribute('data-reopen')) bootstrap.Modal.getOrCreateInstance(modal).show();

    // Add official / responder: picking a name fills the ID, typing an ID fills the name
    const rName = document.getElementById('rName'), rId = document.getElementById('rId');
    const residents = Array.from(document.querySelectorAll('#rResidents option')).map(o => ({ name: o.value, id: o.dataset.id }));
    rName.addEventListener('input', () => {
      const hits = residents.filter(r => r.name.toLowerCase() === rName.value.trim().toLowerCase());
      rId.value = hits.length === 1 ? hits[0].id : '';
    });
    rId.addEventListener('input', () => {
      const hit = residents.find(r => r.id === rId.value.trim());
      if (hit) rName.value = hit.name;
    });
    document.getElementById('bcnRoleModal').addEventListener('show.bs.modal', ev => ev.target.querySelector('form').reset());

    // Ask before rejecting an account or removing access
    document.querySelectorAll('[data-confirm]').forEach(btn => btn.addEventListener('click', ev => {
      if (!confirm(btn.dataset.confirm)) ev.preventDefault();
    }));
  })();
</script>
</body>
</html>
