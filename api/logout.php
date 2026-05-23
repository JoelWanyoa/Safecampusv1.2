<?php
require_once '../includes/session.php';

if (isLoggedIn()) {
    logout();
    
    // Determine where to redirect after logout
    $redirect_url = '../login.php'; // Default to login page
    
    // Redirect immediately
    header('Location: ' . $redirect_url);
    exit();
} else {
    // If not logged in, redirect to home
    header('Location: ../index.php');
    exit();
}
?>