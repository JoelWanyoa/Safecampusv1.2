<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Include database and user model
include_once '../config/database.php';
include_once '../models/User.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);

// Get posted data
$data = json_decode(file_get_contents("php://input"));

// Validate required fields
if(
    !empty($data->first_name) &&
    !empty($data->last_name) &&
    !empty($data->email) &&
    !empty($data->password) &&
    !empty($data->confirm_password)
) {
    // Check if passwords match
    if($data->password !== $data->confirm_password) {
        http_response_code(400);
        echo json_encode(array("message" => "Passwords do not match."));
        exit;
    }

    // Check password strength
    if(strlen($data->password) < 8) {
        http_response_code(400);
        echo json_encode(array("message" => "Password must be at least 8 characters long."));
        exit;
    }

    // Set user properties
    $user->first_name = $data->first_name;
    $user->last_name = $data->last_name;
    $user->email = $data->email;
    $user->student_id = $data->student_id ?? null;
    $user->password = $data->password;

    // Check if email already exists
    if($user->emailExists()) {
        http_response_code(400);
        echo json_encode(array("message" => "Email already registered."));
        exit;
    }

    // Create the user
    if($user->create()) {
        http_response_code(201);
        echo json_encode(array(
            "message" => "User created successfully.",
            "success" => true,
            "redirect" => "dashboard.php"
        ));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to create user."));
    }
} else {
    http_response_code(400);
    echo json_encode(array("message" => "Incomplete data."));
}
?>