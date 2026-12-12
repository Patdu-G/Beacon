<?php
/**
 * BEACON — log in, log out, and who may open which page.
 * Accounts are in the database; the password is checked here with password_verify().
 */

require_once __DIR__ . '/data.php';

/** Returns an error message, or null when the person is now logged in. */
function attempt_login(string $email, string $password): ?string
{
    $account = db_row('get_login', ['p_email' => $email]);
    if (!$account || !password_verify($password, $account['password_hash'])) {
        return 'Incorrect email or password.';
    }
    // Accounts waiting for verification can still log in (and report emergencies);
    // the resident pages show a note until the barangay verifies them.
    session_regenerate_id(true);
    $_SESSION['bcn_uid'] = (int) $account['user_id'];
    return null;
}

function logout(): void
{
    unset($_SESSION['bcn_uid']);
    session_regenerate_id(true);
}

/**
 * The logged-in person, or null. Every column of user_details, plus:
 *   id, name, initials, roleKey ('admin', ...), role (label shown under the name),
 *   purok (purok name) and contact (0917 123 4567).
 */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;

    $id = (int) ($_SESSION['bcn_uid'] ?? 0);
    $row = $id ? db_row('get_user', ['p_user_id' => $id]) : null;
    if (!$row) {
        unset($_SESSION['bcn_uid']);
        return $user = null;
    }
    db_call('record_activity', ['p_user_id' => $id]);

    $labels = ['admin' => 'System Admin', 'official' => 'Official', 'responder' => 'Responder'];
    return $user = array_merge($row, [
        'id'       => $id,
        'name'     => $row['full_name'],
        'initials' => initials($row['full_name']),
        'roleKey'  => $row['role'],
        'role'     => $row['role'] === 'resident' ? 'Resident · ' . $row['purok_name']
                    : ($row['position'] ?: $labels[$row['role']]),
        'purok'    => $row['purok_name'],
        'contact'  => format_mobile($row['mobile_no']),
    ]);
}

/** Where a person lands after logging in (path from the site root). */
function home_for(array $user): string
{
    return $user['roleKey'] === 'resident' ? 'resident/index.php' : 'admin/dashboard.php';
}

/** Staff pages (admin/). Visitors go to the login page; residents go to their own pages. */
function require_login(): array
{
    $user = current_user();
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

/** Resident pages (resident/). Visitors go to the login page; staff go to the dashboard. */
function require_resident(): array
{
    $user = current_user();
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
