<?php
// Entry point: staff go to the dashboard, residents to their home page, everyone else to the login page.
require __DIR__ . '/includes/auth.php';

$user = current_user();
header('Location: ' . ($user ? home_for($user) : 'login.php'));
exit;
