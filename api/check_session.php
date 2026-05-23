<?php
session_start();

// Handle CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$response = array(
    "logged_in" => false,
    "user" => null
);

if (isset($_SESSION['user_id'])) {
    // Check session timeout (30 minutes)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        // Session expired
        session_unset();
        session_destroy();
    } else {
        // Update last activity time
        $_SESSION['last_activity'] = time();
        
        $response["logged_in"] = true;
        $response["user"] = array(
            "id" => $_SESSION['user_id'],
            "name" => $_SESSION['user_name'] ?? '',
            "email" => $_SESSION['user_email'] ?? '',
            "student_id" => $_SESSION['user_student_id'] ?? ''
        );
    }
}

echo json_encode($response);
?>