<?php
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Check if admin already exists
$check = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch();

if ($check['count'] == 0) {
    // Create admin account
    $password_hash = password_hash('Admin123!', PASSWORD_BCRYPT);
    
    $query = "INSERT INTO users 
              (first_name, last_name, email, password, role, is_active, specialization) 
              VALUES 
              ('System', 'Administrator', 'admin@scdps.edu', :password, 'admin', 1, 'System Administration')";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':password', $password_hash);
    
    if ($stmt->execute()) {
        echo "Admin account created successfully!<br>";
        echo "Email: admin@scdps.edu<br>";
        echo "Password: Admin123!<br>";
        echo "<strong>Please change this password immediately after first login.</strong>";
    } else {
        echo "Failed to create admin account.";
    }
} else {
    echo "Admin account already exists.";
}
?>