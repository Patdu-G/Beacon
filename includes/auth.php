<?php
/**
 * BEACON — sign-in helpers.
 * Accounts live in the session user store (includes/users-data.php) until the database exists.
 * TODO: replace demo_accounts() and the session store with a users table + password_hash().
 */

require_once __DIR__ . '/users-data.php';

/**
 * DEV BYPASS — while true, opening any admin page signs you in as the admin (Liza Bautista)
 * and opening any resident page signs you in as Juan Dela Cruz.
 * The login page still works normally, so you can keep testing it.
 * Set to false to use the real login page. Never leave this on when the site is deployed.
 */
const BEACON_DEV_BYPASS = true;

/** Demo staff logins (all share one password). Linked to user IDs in users_seed(). */
const BEACON_DEMO_PASSWORD = 'Beacon@2026';

/** Resident the dev bypass signs in as on resident pages (Juan Dela Cruz). */
const BEACON_DEV_RESIDENT_ID = 6;
function demo_accounts(): array
{
    return [
        'admin@beacon.ph'     => 1, // Liza Bautista — Admin
        'captain@beacon.ph'   => 2, // Kap. Maria Santos — Official
        'responder@beacon.ph' => 4, // Pedro Reyes — Responder
        'resident@beacon.ph'  => 6, // Juan Dela Cruz — Resident (Purok 3)
    ];
}

/** Demo accounts use BEACON_DEMO_PASSWORD until their password is changed (e.g. on the resident Profile page). */
function password_matches(array $user, string $password): bool
{
    if (isset($user['password'])) {
        return password_verify($password, $user['password']);
    }
    return in_array($user['id'], demo_accounts(), true) && hash_equals(BEACON_DEMO_PASSWORD, $password);
}

/** Returns [user, error]. */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    $users = users_all();
    $user  = null;

    if (isset(demo_accounts()[$email])) {
        $u = $users[demo_accounts()[$email]] ?? null;
        if ($u && password_matches($u, $password)) $user = $u;
    } else {
        foreach ($users as $u) {
            if (($u['email'] ?? '') === $email && isset($u['password']) && password_matches($u, $password)) {
                $user = $u;
                break;
            }
        }
    }

    if (!$user) {
        return [null, 'Incorrect email or password.'];
    }
    if ($user['account'] === 'pending') {
        return [null, 'Your account is waiting for verification by the barangay. Please check back later.'];
    }

    session_regenerate_id(true);
    $_SESSION['bcn_uid'] = $user['id'];
    return [$user, null];
}

function current_user(): ?array
{
    $id = $_SESSION['bcn_uid'] ?? null;
    if (!$id) return null;
    $u = users_all()[$id] ?? null;
    if (!$u || $u['account'] !== 'verified') return null;

    $labels = ['admin' => 'System Admin', 'resident' => 'Resident · ' . $u['position']];
    return [
        'id'       => $u['id'],
        'name'     => $u['name'],
        'role'     => $labels[$u['role']] ?? $u['position'],
        'roleKey'  => $u['role'],
        'initials' => initials($u['name']),
        'purok'    => $u['role'] === 'resident' ? $u['position'] : null,
        'contact'  => $u['contact'],
        'email'    => $u['email'] ?? null,
    ];
}

/** Where a signed-in user lands (path from the site root). */
function home_for(array $user): string
{
    return $user['roleKey'] === 'resident' ? 'resident/index.php' : 'admin/dashboard.php';
}

/** Staff pages (admin/): visitors go to the login page, residents go to their own pages. */
function require_login(): array
{
    $user = current_user();
    if (BEACON_DEV_BYPASS && (!$user || $user['roleKey'] === 'resident')) {
        $_SESSION['bcn_uid'] = 1; // sign in as the admin automatically
        $user = current_user();
    }
    if (!$user) {
        header('Location: ../login.php');
        exit;
    }
    if ($user['roleKey'] === 'resident') {
        header('Location: ../resident/index.php');
        exit;
    }
    return $user;
}

/** Resident pages (resident/): visitors go to the login page, staff go to the dashboard. */
function require_resident(): array
{
    $user = current_user();
    if (BEACON_DEV_BYPASS && (!$user || $user['roleKey'] !== 'resident')) {
        $_SESSION['bcn_uid'] = BEACON_DEV_RESIDENT_ID; // sign in as Juan Dela Cruz automatically
        $user = current_user();
    }
    if (!$user) {
        header('Location: ../login.php');
        exit;
    }
    if ($user['roleKey'] !== 'resident') {
        header('Location: ../admin/dashboard.php');
        exit;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['roleKey'] !== 'admin') {
        http_response_code(403);
        exit('Only admins can open Users & Roles. <a href="dashboard.php">Back to dashboard</a>');
    }
    return $user;
}
