<?php
// Entry point: signed-in staff go to the dashboard, everyone else to the login page.
require __DIR__ . '/includes/auth.php';

header('Location: ' . (current_user() ? 'admin/dashboard.php' : 'login.php'));
exit;
