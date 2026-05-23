<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database and user model
include_once '../config/database.php';
include_once '../models/User.php';

// Create database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(503);
    echo json_encode(array(
        "success" => false,
        "message" => "Database connection failed."
    ));
    exit();
}

$user = new User($db);

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the raw POST data
    $input = file_get_contents('php://input');
    
    // Try to decode as JSON first
    $data = json_decode($input, true);
    
    // If not JSON, use $_POST (for FormData)
    if (json_last_error() !== JSON_ERROR_NONE || $data === null) {
        $data = $_POST;
    }
    
    // Log received data for debugging
    error_log("Login attempt - Method: " . $_SERVER['REQUEST_METHOD']);
    error_log("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'not set'));
    error_log("POST data: " . print_r($_POST, true));
    error_log("php://input: " . $input);
    
    // Validate required fields
    if (!isset($data['email']) || !isset($data['password']) || 
        empty($data['email']) || empty($data['password'])) {
        http_response_code(400);
        echo json_encode(array(
            "success" => false,
            "message" => "Email and password are required."
        ));
        exit();
    }
    
    // Set email to check
    $user->email = trim($data['email']);
    
    // Check if email exists
    if ($user->emailExists()) {
        // Check if account is active
        if (property_exists($user, 'is_active') && $user->is_active != 1) {
            http_response_code(403);
            echo json_encode(array(
                "success" => false,
                "message" => "Account is inactive. Please contact support."
            ));
            exit();
        }
        
        // Verify password
        if (password_verify($data['password'], $user->password)) {
            // Update last login
            $user->updateLastLogin();
            
            // Start session
            session_start();
            
            // Store user info in session
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->first_name . ' ' . $user->last_name;
            $_SESSION['user_email'] = $user->email;
            $_SESSION['user_role'] = $user->role ?? 'user';
            $_SESSION['last_activity'] = time();
            
            // Determine redirect URL based on role
            $redirect_url = 'dashboard.php'; // Default
            
            if (isset($user->role)) {
                if ($user->role === 'admin') {
                    $redirect_url = 'admin/dashboard.php';
                } elseif ($user->role === 'counselor') {
                    $redirect_url = 'counselor/dashboard.php';
                }
            }
            
            // Create response
            $response = array(
                "success" => true,
                "message" => "Login successful.",
                "user" => array(
                    "id" => $user->id,
                    "name" => $user->first_name . ' ' . $user->last_name,
                    "email" => $user->email,
                    "role" => $user->role ?? 'user',
                    "specialization" => $user->specialization ?? '',
                    "student_id" => $user->student_id ?? ''
                ),
                "redirect" => $redirect_url
            );
            
            http_response_code(200);
            echo json_encode($response);
            
        } else {
            http_response_code(401);
            echo json_encode(array(
                "success" => false,
                "message" => "Invalid password."
            ));
        }
    } else {
        http_response_code(404);
        echo json_encode(array(
            "success" => false, 
            "message" => "Email not found."
        ));
    }
} else {
    http_response_code(405);
    echo json_encode(array(
        "success" => false,
        "message" => "Method not allowed."
    ));
}
?>