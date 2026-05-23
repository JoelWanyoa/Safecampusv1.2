<?php
require_once '../includes/session.php';
require_once '../config/database.php';
require_once '../models/User.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user = new User($db);
    
    $new_user->first_name = $_POST['first_name'];
    $new_user->last_name = $_POST['last_name'];
    $new_user->email = $_POST['email'];
    $new_user->password = $_POST['password'];
    $new_user->role = $_POST['role'];
    $new_user->specialization = $_POST['specialization'] ?? '';
    $new_user->qualifications = $_POST['qualifications'] ?? '';
    
    // Check if email exists
    if ($new_user->emailExists()) {
        $error = 'Email already registered.';
    } else {
        if ($new_user->create()) {
            $success = 'User created successfully!';
            $_POST = []; // Clear form
        } else {
            $error = 'Failed to create user.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Counselor/Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <h1>Create Counselor/Admin Account</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required minlength="8">
            </div>
            
            <div class="form-group">
                <label>Role *</label>
                <select name="role" required>
                    <option value="counselor">Counselor</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Specialization</label>
                <input type="text" name="specialization" placeholder="e.g., Trauma Counseling, Cyberbullying">
            </div>
            
            <div class="form-group">
                <label>Qualifications</label>
                <textarea name="qualifications" placeholder="Educational background, certifications, etc."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Create Account</button>
        </form>
    </div>
</body>
</html>