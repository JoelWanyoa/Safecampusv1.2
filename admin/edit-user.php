<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Get user ID from URL
$edit_user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$edit_user_id) {
    header("Location: users.php");
    exit();
}

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$edit_user_id]);
$edit_user = $stmt->fetch();

if (!$edit_user) {
    header("Location: users.php?error=user_not_found");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Check if email is being changed and if it already exists
    if ($email !== $edit_user['email']) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $edit_user_id]);
        if ($stmt->fetch()) {
            $errors[] = "Email already exists";
        }
    }
    
    // Update user
    $stmt = $db->prepare("
        UPDATE users 
        SET first_name = ?, last_name = ?, email = ?, role = ?, is_active = ?, updated_at = NOW()
        WHERE id = ?
    ");
    
    if ($stmt->execute([$first_name, $last_name, $email, $role, $is_active, $edit_user_id])) {
        // Log the action
        $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
            ->execute([$user['id'], 'user_updated', "User ID: $edit_user_id updated"]);
        
        header("Location: users.php?updated=1");
        exit();
    } else {
        $errors[] = "Failed to update user";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .edit-user-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .user-avatar-large {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--gradient-primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-user-edit"></i> Edit User</h1>
                <p>Update user information</p>
            </div>
            
            <div class="edit-user-container">
                <div class="form-card">
                    <div class="user-avatar-large">
                        <?php 
                        $initials = substr($edit_user['first_name'], 0, 1) . substr($edit_user['last_name'], 0, 1);
                        echo strtoupper($initials);
                        ?>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" 
                                       value="<?php echo htmlspecialchars($edit_user['first_name']); ?>"
                                       class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" 
                                       value="<?php echo htmlspecialchars($edit_user['last_name']); ?>"
                                       class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($edit_user['email']); ?>"
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select id="role" name="role" class="form-control" required>
                                <option value="student" <?php echo $edit_user['role'] === 'student' ? 'selected' : ''; ?>>Student</option>
                                <option value="faculty" <?php echo $edit_user['role'] === 'faculty' ? 'selected' : ''; ?>>Faculty</option>
                                <option value="counselor" <?php echo $edit_user['role'] === 'counselor' ? 'selected' : ''; ?>>Counselor</option>
                                <option value="admin" <?php echo $edit_user['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                            </select>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="is_active" name="is_active" value="1" 
                                   <?php echo $edit_user['is_active'] ? 'checked' : ''; ?>>
                            <label for="is_active">Account is active</label>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <a href="users.php" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>