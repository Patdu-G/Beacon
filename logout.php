<?php
require __DIR__ . '/includes/auth.php';

unset($_SESSION['bcn_uid']);
session_regenerate_id(true);
header('Location: login.php');
exit;
