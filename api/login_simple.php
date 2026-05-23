<?php
// Simple alternative login that redirects directly
session_start();
include_once '../config/database.php';
include_once '../models/User.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $user = new User($db);
    $user->email = $_POST['email'];
    
    if ($user->emailExists()) {
        if (password_verify($_POST['password'], $user->password)) {
            // Start session
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->first_name . ' ' . $user->last_name;
            $_SESSION['user_email'] = $user->email;
            $_SESSION['user_role'] = $user->role ?? 'user';
            $_SESSION['last_activity'] = time();
            
            // Redirect based on role
            if (isset($user->role)) {
                if ($user->role === 'admin') {
                    header("Location: ../admin/dashboard.php");
                    exit();
                } elseif ($user->role === 'counselor') {
                    header("Location: ../counselor/dashboard.php");
                    exit();
                }
            }
            
            // Default redirect for regular users
            header("Location: ../dashboard.php");
            exit();
        }
    }
    
    // If login fails
    header("Location: ../login.php?error=1");
    exit();
}

header("Location: ../login.php");
exit();
?>