<?php
require __DIR__ . '/../includes/users-data.php';

$activePage = 'users';
$icons = '../assets/img/icons/';

// Users & Roles is admin-only. Until login exists, act as the system admin.
// TODO: read the signed-in user from the session and redirect non-admins.
$currentUser = ['id' => 1, 'name' => 'Liza Bautista', 'role' => 'System Admin', 'initials' => 'LB'];

// ---------- Actions (POST → redirect → GET) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $users  = users_all();
    $id     = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $flash  = null;

    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        $flash = ['danger', 'Your session expired. Please try again.'];
    } elseif ($action === 'verify' && isset($users[$id])) {
        $users[$id]['account'] = 'verified';
        $flash = ['success', $users[$id]['name'] . ' is now verified.'];
    } elseif ($action === 'reject' && isset($users[$id])) {
        $flash = ['secondary', $users[$id]['name'] . '’s account was rejected and removed.'];
        unset($users[$id]);
    } elseif ($action === 'role' && isset($users[$id], $roles[$_POST['role'] ?? ''])) {
        if ($id === $currentUser['id']) {
            $flash = ['warning', 'You can’t change your own role.'];
        } else {
            $users[$id]['role'] = $_POST['role'];
            $flash = ['success', $users[$id]['name'] . ' is now ' . $roles[$_POST['role']] . '.'];
        }
    } elseif ($action === 'save') {
        $name     = trim($_POST['name'] ?? '');
        $contact  = preg_replace('/\D/', '', $_POST['contact'] ?? '');
        $role     = $_POST['role'] ?? '';
        $position = trim($_POST['position'] ?? '');
        if ($id === $currentUser['id'] && isset($users[$id])) $role = $users[$id]['role']; // own role is locked
        if ($name === '' || strlen($contact) !== 11 || !isset($roles[$role]) || $position === '') {
            $flash = ['danger', 'Please fill in every field. Contact number must be 11 digits (e.g. 09171234567).'];
        } elseif ($id && isset($users[$id])) {
            $users[$id] = array_merge($users[$id], compact('name', 'contact', 'role', 'position'));
            $flash = ['success', 'Saved changes to ' . $name . '.'];
        } else {
            $newId = $users ? max(array_keys($users)) + 1 : 1;
            // New officials/responders are added by the admin, so they start verified
            $users[$newId] = ['id' => $newId, 'name' => $name, 'contact' => $contact, 'role' => $role, 'position' => $position, 'account' => 'verified', 'last_active' => '—'];
            $flash = ['success', $name . ' was added as ' . $roles[$role] . '.'];
        }
    }

    users_save($users);
    $_SESSION['bcn_flash'] = $flash;
    header('Location: users.php' . (isset($_GET['tab']) ? '?tab=' . urlencode($_GET['tab']) : ''));
    exit;
}

if (isset($_GET['reset'])) {               // users.php?reset — restore the sample data
    unset($_SESSION['bcn_users']);
    header('Location: users.php');
    exit;
}

$flash = $_SESSION['bcn_flash'] ?? null;
unset($_SESSION['bcn_flash']);

// ---------- Listing ----------
$users = users_all();
$tabs = [
    'all'       => ['All users',  fn($u) => true],
    'resident'  => ['Residents',  fn($u) => $u['role'] === 'resident'],
    'official'  => ['Officials',  fn($u) => $u['role'] === 'official'],
    'responder' => ['Responders', fn($u) => $u['role'] === 'responder'],
    'admin'     => ['Admins',     fn($u) => $u['role'] === 'admin'],
    'pending'   => ['Pending',    fn($u) => $u['account'] === 'pending'],
];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'all';

$list = array_values(array_filter($users, $tabs[$tab][1]));
$pendingCount = count(array_filter($users, $tabs['pending'][1]));

$perPage = 8;
$total   = count($list);
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$visible = array_slice($list, ($page - 1) * $perPage, $perPage);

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
    <button type="button" class="bcn-btn-red" data-bs-toggle="modal" data-bs-target="#bcnUserModal" data-mode="add">+ Add official / responder</button>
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
    <?php foreach ($tabs as $key => [$label, $fn]): ?>
      <a href="users.php<?= $key === 'all' ? '' : '?tab=' . $key ?>" class="bcn-tab<?= $tab === $key ? ' active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
        <?= e($label) ?> (<?= count(array_filter($users, $fn)) ?>)
      </a>
    <?php endforeach; ?>
  </nav>

  <section class="bcn-table-card">
    <div class="bcn-table-scroll">
      <table class="bcn-table bcn-table-users">
        <colgroup>
          <col style="width:240px"><col style="width:130px"><col style="width:130px"><col style="width:180px">
          <col style="width:170px"><col style="width:100px"><col>
        </colgroup>
        <thead>
          <tr>
            <th>NAME</th><th>CONTACT NUMBER</th><th>ROLE</th><th>POSITION / PUROK</th>
            <th>ACCOUNT</th><th>LAST ACTIVE</th><th class="text-end">ACTION</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($visible as $u): $isSelf = $u['id'] === $currentUser['id']; ?>
            <tr>
              <td>
                <span class="d-flex align-items-center gap-10">
                  <span class="bcn-avatar-sm"><?= e(initials($u['name'])) ?></span>
                  <span class="bcn-body-strong"><?= e($u['name']) ?></span>
                </span>
              </td>
              <td><?= e(mask_contact($u['contact'])) ?></td>
              <td>
                <div class="dropdown">
                  <button type="button" class="bcn-role <?= $roleChip[$u['role']] ?>" data-bs-toggle="dropdown" aria-expanded="false"<?= $isSelf ? ' disabled title="You can’t change your own role"' : '' ?>>
                    <?= e($roles[$u['role']]) ?>
                    <img src="<?= $icons ?>chevron-down-<?= $u['role'] === 'resident' ? 'slate' : 'white' ?>.svg" width="14" height="14" alt="">
                  </button>
                  <ul class="dropdown-menu bcn-dropdown">
                    <li><h6 class="dropdown-header">Change role</h6></li>
                    <?php foreach ($roles as $rKey => $rLabel): ?>
                      <li>
                        <form method="post" action="users.php<?= $tab === 'all' ? '' : '?tab=' . $tab ?>">
                          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                          <input type="hidden" name="action" value="role">
                          <input type="hidden" name="id" value="<?= $u['id'] ?>">
                          <input type="hidden" name="role" value="<?= $rKey ?>">
                          <button type="submit" class="dropdown-item<?= $rKey === $u['role'] ? ' active' : '' ?>"><?= e($rLabel) ?></button>
                        </form>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </td>
              <td><?= e($u['position']) ?></td>
              <td>
                <span class="d-inline-flex align-items-center gap-6">
                  <span class="bcn-dot-8 <?= $u['account'] === 'pending' ? 'is-pending' : '' ?>"></span>
                  <?= $u['account'] === 'pending' ? 'Pending verification' : 'Verified' ?>
                </span>
              </td>
              <td><?= e($u['last_active']) ?></td>
              <td class="text-end">
                <?php if ($u['account'] === 'pending'): ?>
                  <form method="post" action="users.php<?= $tab === 'all' ? '' : '?tab=' . $tab ?>" class="d-inline-flex align-items-center gap-10">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button type="submit" name="action" value="reject" class="bcn-link-muted" onclick="return confirm('Reject <?= e(addslashes($u['name'])) ?>’s account?')">Reject</button>
                    <button type="submit" name="action" value="verify" class="bcn-btn-verify">
                      <img src="<?= $icons ?>check-white-14.svg" width="14" height="14" alt="">Verify
                    </button>
                  </form>
                <?php else: ?>
                  <button type="button" class="bcn-link-red" data-bs-toggle="modal" data-bs-target="#bcnUserModal" data-mode="edit"
                          data-user='<?= e(json_encode(['id' => $u['id'], 'name' => $u['name'], 'contact' => $u['contact'], 'role' => $u['role'], 'position' => $u['position'], 'self' => $isSelf])) ?>'>Edit</button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$visible): ?>
            <tr><td colspan="7" class="text-center text-secondary-bcn py-5">No users in this list.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <footer class="bcn-table-footer">
      <p class="bcn-body text-secondary-bcn mb-0 flex-grow-1">
        Showing <?= count($visible) ?> of <?= $total ?> users · Role changes are logged for accountability.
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

<!-- Add / edit user -->
<div class="modal fade" id="bcnUserModal" tabindex="-1" aria-labelledby="bcnUserModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content bcn-modal" method="post" action="users.php<?= $tab === 'all' ? '' : '?tab=' . $tab ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="">
      <div class="modal-header border-0 pb-0">
        <h2 class="bcn-h3 mb-0" id="bcnUserModalTitle">Add official / responder</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body d-flex flex-column gap-3">
        <div>
          <label class="bcn-field-label" for="fName">Full name</label>
          <input class="form-control bcn-input" id="fName" name="name" required maxlength="80" placeholder="e.g. Kgd. Antonio Cruz">
        </div>
        <div>
          <label class="bcn-field-label" for="fContact">Contact number</label>
          <input class="form-control bcn-input" id="fContact" name="contact" required inputmode="numeric" pattern="0\d{3}\s?\d{3}\s?\d{4}" placeholder="0917 123 4567">
        </div>
        <div class="row g-3">
          <div class="col-sm-5">
            <label class="bcn-field-label" for="fRole">Role</label>
            <select class="form-select bcn-input" id="fRole" name="role">
              <option value="official">Official</option>
              <option value="responder">Responder</option>
              <option value="admin">Admin</option>
              <option value="resident">Resident</option>
            </select>
          </div>
          <div class="col-sm-7">
            <label class="bcn-field-label" for="fPosition">Position / Purok</label>
            <input class="form-control bcn-input" id="fPosition" name="position" required maxlength="60" placeholder="e.g. BPAT / Tanod">
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="bcn-link-muted me-2" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="bcn-btn-red" id="bcnUserSubmit">Add user</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Fill the modal for "Add" or "Edit"
  document.getElementById('bcnUserModal').addEventListener('show.bs.modal', (ev) => {
    const btn = ev.relatedTarget;
    const form = ev.target.querySelector('form');
    const edit = btn && btn.dataset.mode === 'edit';
    const u = edit ? JSON.parse(btn.dataset.user) : { id: '', name: '', contact: '', role: 'official', position: '', self: false };
    const f = form.elements;
    f['id'].value = u.id;
    f['name'].value = u.name;
    f['contact'].value = u.contact;
    f['role'].value = u.role;
    f['role'].disabled = !!u.self;          // admins can't change their own role
    f['position'].value = u.position;
    document.getElementById('bcnUserModalTitle').textContent = edit ? 'Edit user' : 'Add official / responder';
    document.getElementById('bcnUserSubmit').textContent = edit ? 'Save changes' : 'Add user';
  });
</script>
</body>
</html>
