<?php
// session-init.php
session_start();

// Set default session values if they don't exist
if (!isset($_SESSION['is_logged_in'])) {
    $_SESSION['is_logged_in'] = false;
}

if (!isset($_SESSION['user_role'])) {
    $_SESSION['user_role'] = 'guest';
}
?>