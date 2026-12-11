<?php
/**
 * BEACON — sign-in helpers.
 * Accounts live in the session user store (includes/users-data.php) until the database exists.
 * TODO: replace demo_accounts() and the session store with a users table + password_hash().
 */

require_once __DIR__ . '/users-data.php';

/**
 * DEV BYPASS — while true, opening any admin page signs you in as the admin (Liza Bautista).
 * The login page still works normally, so you can keep testing it.
 * Set to false to use the real login page. Never leave this on when the site is deployed.
 */
const BEACON_DEV_BYPASS = true;

/** Demo staff logins (all share one password). Linked to user IDs in users_seed(). */
const BEACON_DEMO_PASSWORD = 'Beacon@2026';
function demo_accounts(): array
{
    return [
        'admin@beacon.ph'     => 1, // Liza Bautista — Admin
        'captain@beacon.ph'   => 2, // Kap. Maria Santos — Official
        'responder@beacon.ph' => 4, // Pedro Reyes — Responder
    ];
}

/** Returns [user, error]. */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    $users = users_all();
    $user  = null;

    if (isset(demo_accounts()[$email]) && hash_equals(BEACON_DEMO_PASSWORD, $password)) {
        $user = $users[demo_accounts()[$email]] ?? null;
    } else {
        foreach ($users as $u) {
            if (($u['email'] ?? '') === $email && isset($u['password']) && password_verify($password, $u['password'])) {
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
    if ($user['role'] === 'resident') {
        return [null, 'Resident accounts use the BEACON mobile app. The web dashboard is for barangay staff.'];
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
    if (!$u || $u['role'] === 'resident' || $u['account'] !== 'verified') return null;

    $labels = ['admin' => 'System Admin'];
    return [
        'id'       => $u['id'],
        'name'     => $u['name'],
        'role'     => $labels[$u['role']] ?? $u['position'],
        'roleKey'  => $u['role'],
        'initials' => initials($u['name']),
    ];
}

/** Send visitors who are not signed in to the login page. Returns the current user. */
function require_login(): array
{
    if (BEACON_DEV_BYPASS && !current_user()) {
        $_SESSION['bcn_uid'] = 1; // sign in as the admin automatically
    }
    $user = current_user();
    if (!$user) {
        header('Location: ../login.php');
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
