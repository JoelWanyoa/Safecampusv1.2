<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
$user_id = $user['id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $specialization = $_POST['specialization'];
    $qualifications = $_POST['qualifications'];
    $max_cases = $_POST['max_cases'];
    $department = $_POST['department'];
    $bio = $_POST['bio'];
    
    // Check if email already exists (excluding current user)
    $check_stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $check_stmt->execute([$email, $user_id]);
    
    if ($check_stmt->rowCount() > 0) {
        $error = "Email already registered by another user.";
    } else {
        $stmt = $db->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?, phone = ?, 
                specialization = ?, qualifications = ?, max_cases = ?, 
                department = ?, bio = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        
        if ($stmt->execute([$first_name, $last_name, $email, $phone, 
                           $specialization, $qualifications, $max_cases, 
                           $department, $bio, $user_id])) {
            $_SESSION['success'] = "Profile updated successfully!";
            header("Location: profile.php");
            exit();
        } else {
            $error = "Failed to update profile. Please try again.";
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $password_error = "New passwords do not match.";
    } elseif (strlen($new_password) < 8) {
        $password_error = "Password must be at least 8 characters long.";
    } else {
        // Verify current password
        $check_stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $check_stmt->execute([$user_id]);
        $user_data = $check_stmt->fetch();
        
        if (password_verify($current_password, $user_data['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            
            if ($update_stmt->execute([$hashed_password, $user_id])) {
                $_SESSION['success'] = "Password changed successfully!";
                header("Location: profile.php");
                exit();
            } else {
                $password_error = "Failed to change password. Please try again.";
            }
        } else {
            $password_error = "Current password is incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 992px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }
        
        .profile-sidebar {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            margin: 0 auto 1rem;
        }
        
        .profile-stats {
            margin-top: 1.5rem;
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .profile-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .availability-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }
        
        .availability-available { background: var(--success); }
        .availability-busy { background: var(--warning); }
        .availability-offline { background: var(--gray); }
        
        .specialization-tag {
            display: inline-block;
            background: rgba(13, 148, 136, 0.1);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Content -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                <p>Manage your counselor profile and settings</p>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-container">
                <!-- Sidebar -->
                <div class="profile-sidebar">
                    <div class="profile-avatar">
                        <?php
                        $initials = substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1);
                        echo strtoupper($initials);
                        ?>
                    </div>
                    
                    <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                    <p style="color: var(--primary); margin: 0.5rem 0;">
                        <?php echo $user['role'] == 'admin' ? 'Administrator' : 'Counselor'; ?>
                    </p>
                    
                    <?php if ($user['department']): ?>
                        <p style="margin: 0.25rem 0; font-size: 0.9rem;">
                            <i class="fas fa-building"></i> <?php echo htmlspecialchars($user['department']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($user['email']): ?>
                        <p style="margin: 0.25rem 0; font-size: 0.9rem;">
                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($user['phone']): ?>
                        <p style="margin: 0.25rem 0; font-size: 0.9rem;">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <!-- Availability -->
                    <div style="margin-top: 1rem; padding: 0.75rem; background: #f8f9fa; border-radius: 8px;">
                        <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                            <span class="availability-indicator availability-available"></span>
                            <strong>Available for new cases</strong>
                        </div>
                        <p style="margin: 0.5rem 0 0; font-size: 0.85rem;">
                            Current load: 3/10 cases
                        </p>
                    </div>
                    
                    <!-- Stats -->
                    <div class="profile-stats">
                        <div class="stat-item">
                            <span>Member Since</span>
                            <strong><?php echo date('M Y', strtotime($user['created_at'])); ?></strong>
                        </div>
                        <div class="stat-item">
                            <span>Last Login</span>
                            <strong><?php echo $user['last_login'] ? date('M d, g:i A', strtotime($user['last_login'])) : 'Never'; ?></strong>
                        </div>
                        <div class="stat-item">
                            <span>Account Status</span>
                            <strong style="color: var(--success);">Active</strong>
                        </div>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="profile-main">
                    <!-- Profile Information -->
                    <div class="profile-section">
                        <h3 style="margin-bottom: 1.5rem;">
                            <i class="fas fa-id-card"></i> Profile Information
                        </h3>
                        
                        <form method="POST">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" name="first_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" name="last_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Email Address *</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>Specialization *</label>
                                <input type="text" name="specialization" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['specialization'] ?? ''); ?>" 
                                       placeholder="e.g., Trauma Counseling, Cyberbullying Support">
                            </div>
                            
                            <div class="form-group">
                                <label>Qualifications</label>
                                <textarea name="qualifications" class="form-control" rows="3" 
                                          placeholder="List your professional qualifications, certifications, and training..."><?php echo htmlspecialchars($user['qualifications'] ?? ''); ?></textarea>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label>Maximum Cases</label>
                                    <input type="number" name="max_cases" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['max_cases'] ?? 10); ?>" min="1" max="20">
                                    <small style="color: var(--gray);">Maximum number of cases you can handle simultaneously</small>
                                </div>
                                
                                <div class="form-group">
                                    <label>Department</label>
                                    <input type="text" name="department" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Professional Bio</label>
                                <textarea name="bio" class="form-control" rows="4" 
                                          placeholder="Write a brief professional bio that may be shared with clients..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="profile-section">
                        <h3 style="margin-bottom: 1.5rem;">
                            <i class="fas fa-lock"></i> Change Password
                        </h3>
                        
                        <?php if (isset($password_error)): ?>
                            <div class="alert alert-error" style="margin-bottom: 1rem;">
                                <?php echo $password_error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label>Current Password *</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>New Password *</label>
                                <input type="password" name="new_password" class="form-control" required>
                                <small style="color: var(--gray);">Must be at least 8 characters long</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Confirm New Password *</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="change_password" class="btn btn-warning">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Account Settings -->
                    <div class="profile-section">
                        <h3 style="margin-bottom: 1.5rem;">
                            <i class="fas fa-cog"></i> Account Settings
                        </h3>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div>
                                <h4>Notification Preferences</h4>
                                <div style="margin-top: 0.5rem;">
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <input type="checkbox" checked>
                                        <span>New case assignments</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <input type="checkbox" checked>
                                        <span>Case updates and comments</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <input type="checkbox">
                                        <span>System announcements</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div>
                                <h4>Privacy Settings</h4>
                                <div style="margin-top: 0.5rem;">
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <input type="checkbox" checked>
                                        <span>Show profile to clients</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <input type="checkbox" checked>
                                        <span>Allow email contact</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                                        <input type="checkbox">
                                        <span>Appear in counselor directory</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                            <button onclick="exportData()" class="btn btn-secondary">
                                <i class="fas fa-download"></i> Export My Data
                            </button>
                            <button onclick="requestDeletion()" class="btn btn-danger" style="margin-left: 1rem;">
                                <i class="fas fa-trash"></i> Request Account Deletion
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        function exportData() {
            if (confirm('This will generate a downloadable file containing all your data. Continue?')) {
                // In a real implementation, this would generate and download a data export
                alert('Data export feature coming soon!');
            }
        }
        
        function requestDeletion() {
            if (confirm('Are you sure you want to request account deletion? This action cannot be undone.')) {
                // In a real implementation, this would submit a deletion request
                alert('Account deletion request submitted. An administrator will review your request.');
            }
        }
    </script>
</body>
</html>