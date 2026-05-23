<?php
// This file should be included in pages that require authentication
// It checks if the user is logged in and redirects if not

if (!isset($_SESSION['user_id'])) {
    // Store the current URL for redirecting back after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Redirect to login page
    header("Location: login.php");
    exit();
}

// Get user information if needed
if (!isset($user)) {
    require_once 'config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if user is active
    if (!$user || $user['is_active'] != 1) {
        session_destroy();
        header("Location: login.php?error=account_inactive");
        exit();
    }
    
    // Update last login time (once per session)
    if (!isset($_SESSION['last_login_updated'])) {
        $update_stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $update_stmt->execute([$_SESSION['user_id']]);
        $_SESSION['last_login_updated'] = true;
    }
}

// Check for specific role requirements
if (isset($require_admin) && $require_admin === true && $user['role'] !== 'admin') {
    header("Location: dashboard.php?error=access_denied");
    exit();
}

if (isset($require_counselor) && $require_counselor === true && !in_array($user['role'], ['counselor', 'admin'])) {
    header("Location: dashboard.php?error=access_denied");
    exit();
}

// Check session timeout (30 minutes)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: login.php?error=session_expired");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Set user initials for avatar
if (!isset($_SESSION['user_initials'])) {
    $initials = substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1);
    $_SESSION['user_initials'] = strtoupper($initials);
}

// Set user name for display
if (!isset($_SESSION['user_name'])) {
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
}
?>