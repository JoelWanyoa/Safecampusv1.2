<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Get system settings
$settings = $db->query("SELECT * FROM system_settings")->fetchAll();
$settings_array = [];
foreach ($settings as $setting) {
    $settings_array[$setting['setting_key']] = $setting['setting_value'];
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $db->prepare("
                INSERT INTO system_settings (setting_key, setting_value, updated_at) 
                VALUES (?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()
            ");
            $stmt->execute([$key, $value, $value]);
        }
        
        // Log the action
        $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
            ->execute([$user['id'], 'settings_update', 'System settings updated']);
        
        $success = "Settings updated successfully!";
        // Refresh settings
        header("Location: settings.php?success=1");
        exit();
    }
    
    if (isset($_POST['test_email'])) {
        $to = $_POST['test_email_address'];
        $subject = "SCDPS - Samburu TVC Edition System Test Email";
        $message = "This is a test email from the SafeCampus Digital Protection Suite.\n\n";
        $message .= "If you're receiving this, email configuration is working correctly.";
        $headers = "From: noreply@scdps.edu\r\n";
        
        if (mail($to, $subject, $message, $headers)) {
            $email_test_result = "Test email sent successfully to $to";
            $email_test_success = true;
        } else {
            $email_test_result = "Failed to send test email";
            $email_test_success = false;
        }
    }
    
    if (isset($_POST['clear_cache'])) {
        // Clear cache logic here
        $cache_dir = '../cache/';
        if (is_dir($cache_dir)) {
            array_map('unlink', glob("$cache_dir/*.*"));
        }
        $cache_result = "Cache cleared successfully";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .settings-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .tab-button {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            font-weight: 500;
            color: var(--gray);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .tab-button:hover {
            color: var(--primary);
        }
        
        .tab-button.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .settings-form {
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-group .help-text {
            font-size: 0.875rem;
            color: var(--gray);
            margin-top: 0.25rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-family: inherit;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .form-section {
            margin-bottom: 2.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .form-section h3 {
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .test-email-form {
            background: var(--light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        
        .test-email-form .form-group {
            margin-bottom: 1rem;
        }
        
        .btn-test-email {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .btn-clear-cache {
            background: var(--warning);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .system-info {
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }
        
        .info-item {
            padding: 1rem;
            background: var(--light);
            border-radius: 8px;
        }
        
        .info-label {
            font-size: 0.875rem;
            color: var(--gray);
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- System Settings -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-cog"></i> System Settings</h1>
                <p>Configure system preferences and settings</p>
            </div>
            
            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                Settings updated successfully!
            </div>
            <?php endif; ?>
            
            <!-- Settings Tabs -->
            <div class="settings-tabs">
                <button class="tab-button active" data-tab="general">General</button>
                <button class="tab-button" data-tab="email">Email</button>
                <button class="tab-button" data-tab="security">Security</button>
                <button class="tab-button" data-tab="system">System Info</button>
            </div>
            
            <!-- General Settings -->
            <div class="tab-content active" id="general-tab">
                <form method="POST" class="settings-form">
                    <div class="form-section">
                        <h3>General Settings</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="site_name">Site Name</label>
                                <input type="text" id="site_name" name="settings[site_name]" 
                                       value="<?php echo htmlspecialchars($settings_array['site_name'] ?? 'SCDPS - Samburu TVC Edition'); ?>"
                                       class="form-control">
                                <div class="help-text">Display name of the application</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="timezone">Timezone</label>
                                <select id="timezone" name="settings[timezone]" class="form-control">
                                    <?php
                                    $timezones = [
                                        'America/New_York' => 'Eastern Time',
                                        'America/Chicago' => 'Central Time',
                                        'America/Denver' => 'Mountain Time',
                                        'America/Los_Angeles' => 'Pacific Time',
                                        'UTC' => 'UTC'
                                    ];
                                    foreach ($timezones as $tz => $label):
                                    ?>
                                    <option value="<?php echo $tz; ?>" 
                                        <?php echo ($settings_array['timezone'] ?? 'UTC') === $tz ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="date_format">Date Format</label>
                                <select id="date_format" name="settings[date_format]" class="form-control">
                                    <option value="Y-m-d" <?php echo ($settings_array['date_format'] ?? 'Y-m-d') === 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                                    <option value="m/d/Y" <?php echo ($settings_array['date_format'] ?? 'Y-m-d') === 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                                    <option value="d/m/Y" <?php echo ($settings_array['date_format'] ?? 'Y-m-d') === 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="items_per_page">Items Per Page</label>
                                <input type="number" id="items_per_page" name="settings[items_per_page]" 
                                       value="<?php echo htmlspecialchars($settings_array['items_per_page'] ?? '20'); ?>"
                                       min="5" max="100" class="form-control">
                                <div class="help-text">Number of items to show per page in lists</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Report Settings</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="auto_assign">Auto-Assign Reports</label>
                                <select id="auto_assign" name="settings[auto_assign]" class="form-control">
                                    <option value="1" <?php echo ($settings_array['auto_assign'] ?? '0') === '1' ? 'selected' : ''; ?>>Enabled</option>
                                    <option value="0" <?php echo ($settings_array['auto_assign'] ?? '0') === '0' ? 'selected' : ''; ?>>Disabled</option>
                                </select>
                                <div class="help-text">Automatically assign new reports to available counselors</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="default_priority">Default Priority</label>
                                <select id="default_priority" name="settings[default_priority]" class="form-control">
                                    <option value="low" <?php echo ($settings_array['default_priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option>
                                    <option value="medium" <?php echo ($settings_array['default_priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="high" <?php echo ($settings_array['default_priority'] ?? 'medium') === 'high' ? 'selected' : ''; ?>>High</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="auto_close_days">Auto-close Days</label>
                                <input type="number" id="auto_close_days" name="settings[auto_close_days]" 
                                       value="<?php echo htmlspecialchars($settings_array['auto_close_days'] ?? '30'); ?>"
                                       min="1" max="365" class="form-control">
                                <div class="help-text">Automatically close resolved reports after X days</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Notification Settings</h3>
                        <div class="form-grid">
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="email_notifications" name="settings[email_notifications]" 
                                       value="1" <?php echo ($settings_array['email_notifications'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <label for="email_notifications">Enable Email Notifications</label>
                            </div>
                            
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="new_report_notify" name="settings[new_report_notify]" 
                                       value="1" <?php echo ($settings_array['new_report_notify'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <label for="new_report_notify">Notify on New Reports</label>
                            </div>
                            
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="status_change_notify" name="settings[status_change_notify]" 
                                       value="1" <?php echo ($settings_array['status_change_notify'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <label for="status_change_notify">Notify on Status Changes</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_settings" class="btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Email Settings -->
            <div class="tab-content" id="email-tab">
                <form method="POST" class="settings-form">
                    <div class="form-section">
                        <h3>Email Configuration</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="smtp_host">SMTP Host</label>
                                <input type="text" id="smtp_host" name="settings[smtp_host]" 
                                       value="<?php echo htmlspecialchars($settings_array['smtp_host'] ?? 'smtp.gmail.com'); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_port">SMTP Port</label>
                                <input type="number" id="smtp_port" name="settings[smtp_port]" 
                                       value="<?php echo htmlspecialchars($settings_array['smtp_port'] ?? '587'); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_username">SMTP Username</label>
                                <input type="text" id="smtp_username" name="settings[smtp_username]" 
                                       value="<?php echo htmlspecialchars($settings_array['smtp_username'] ?? ''); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_password">SMTP Password</label>
                                <input type="password" id="smtp_password" name="settings[smtp_password]" 
                                       value="<?php echo htmlspecialchars($settings_array['smtp_password'] ?? ''); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="smtp_encryption">Encryption</label>
                                <select id="smtp_encryption" name="settings[smtp_encryption]" class="form-control">
                                    <option value="tls" <?php echo ($settings_array['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                    <option value="ssl" <?php echo ($settings_array['smtp_encryption'] ?? 'tls') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                    <option value="none" <?php echo ($settings_array['smtp_encryption'] ?? 'tls') === 'none' ? 'selected' : ''; ?>>None</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="from_email">From Email</label>
                                <input type="email" id="from_email" name="settings[from_email]" 
                                       value="<?php echo htmlspecialchars($settings_array['from_email'] ?? 'noreply@scdps.edu'); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="from_name">From Name</label>
                                <input type="text" id="from_name" name="settings[from_name]" 
                                       value="<?php echo htmlspecialchars($settings_array['from_name'] ?? 'SCDPS - Samburu TVC Edition System'); ?>"
                                       class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Email Templates</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="welcome_email_subject">Welcome Email Subject</label>
                                <input type="text" id="welcome_email_subject" name="settings[welcome_email_subject]" 
                                       value="<?php echo htmlspecialchars($settings_array['welcome_email_subject'] ?? 'Welcome to SCDPS - Samburu TVC Edition'); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="report_submitted_subject">Report Submitted Subject</label>
                                <input type="text" id="report_submitted_subject" name="settings[report_submitted_subject]" 
                                       value="<?php echo htmlspecialchars($settings_array['report_submitted_subject'] ?? 'Your Report Has Been Submitted'); ?>"
                                       class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="report_status_subject">Status Update Subject</label>
                                <input type="text" id="report_status_subject" name="settings[report_status_subject]" 
                                       value="<?php echo htmlspecialchars($settings_array['report_status_subject'] ?? 'Report Status Update'); ?>"
                                       class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Test Email Form -->
                    <div class="test-email-form">
                        <h4>Test Email Configuration</h4>
                        <div class="form-group">
                            <label for="test_email_address">Test Email Address</label>
                            <input type="email" id="test_email_address" name="test_email_address" 
                                   placeholder="Enter email to send test to" class="form-control">
                        </div>
                        <button type="submit" name="test_email" class="btn-test-email">
                            <i class="fas fa-paper-plane"></i> Send Test Email
                        </button>
                        
                        <?php if (isset($email_test_result)): ?>
                        <div class="alert <?php echo $email_test_success ? 'alert-success' : 'alert-error'; ?>" style="margin-top: 1rem;">
                            <?php echo $email_test_result; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-actions" style="margin-top: 2rem;">
                        <button type="submit" name="update_settings" class="btn-primary">
                            <i class="fas fa-save"></i> Save Email Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Security Settings -->
            <div class="tab-content" id="security-tab">
                <form method="POST" class="settings-form">
                    <div class="form-section">
                        <h3>Security Settings</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="login_attempts">Max Login Attempts</label>
                                <input type="number" id="login_attempts" name="settings[login_attempts]" 
                                       value="<?php echo htmlspecialchars($settings_array['login_attempts'] ?? '5'); ?>"
                                       min="1" max="20" class="form-control">
                                <div class="help-text">Maximum failed login attempts before lockout</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="lockout_duration">Lockout Duration (minutes)</label>
                                <input type="number" id="lockout_duration" name="settings[lockout_duration]" 
                                       value="<?php echo htmlspecialchars($settings_array['lockout_duration'] ?? '15'); ?>"
                                       min="1" max="1440" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="session_timeout">Session Timeout (minutes)</label>
                                <input type="number" id="session_timeout" name="settings[session_timeout]" 
                                       value="<?php echo htmlspecialchars($settings_array['session_timeout'] ?? '30'); ?>"
                                       min="5" max="480" class="form-control">
                                <div class="help-text">Inactive session timeout duration</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="password_expiry">Password Expiry (days)</label>
                                <input type="number" id="password_expiry" name="settings[password_expiry]" 
                                       value="<?php echo htmlspecialchars($settings_array['password_expiry'] ?? '90'); ?>"
                                       min="0" max="365" class="form-control">
                                <div class="help-text">0 = never expire</div>
                            </div>
                            
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="require_strong_password" name="settings[require_strong_password]" 
                                       value="1" <?php echo ($settings_array['require_strong_password'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <label for="require_strong_password">Require Strong Passwords</label>
                            </div>
                            
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="two_factor_auth" name="settings[two_factor_auth]" 
                                       value="1" <?php echo ($settings_array['two_factor_auth'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                <label for="two_factor_auth">Enable Two-Factor Authentication</label>
                            </div>
                            
                            <div class="form-group checkbox-group">
                                <input type="checkbox" id="https_required" name="settings[https_required]" 
                                       value="1" <?php echo ($settings_array['https_required'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                <label for="https_required">Require HTTPS</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>IP Security</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="allowed_ips">Allowed IPs (comma-separated)</label>
                                <textarea id="allowed_ips" name="settings[allowed_ips]" 
                                          class="form-control" rows="3"><?php echo htmlspecialchars($settings_array['allowed_ips'] ?? ''); ?></textarea>
                                <div class="help-text">Leave empty to allow all IPs</div>
                            </div>
                            
                            <div class="form-group">
                                <label for="blocked_ips">Blocked IPs (comma-separated)</label>
                                <textarea id="blocked_ips" name="settings[blocked_ips]" 
                                          class="form-control" rows="3"><?php echo htmlspecialchars($settings_array['blocked_ips'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_settings" class="btn-primary">
                            <i class="fas fa-save"></i> Save Security Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- System Information -->
            <div class="tab-content" id="system-tab">
                <div class="system-info">
                    <h3>System Information</h3>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">PHP Version</div>
                            <div class="info-value"><?php echo phpversion(); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Database Version</div>
                            <div class="info-value">
                                <?php echo $db->query("SELECT VERSION() as version")->fetch()['version']; ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Server Software</div>
                            <div class="info-value"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Server OS</div>
                            <div class="info-value"><?php echo php_uname('s') . ' ' . php_uname('r'); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Memory Limit</div>
                            <div class="info-value"><?php echo ini_get('memory_limit'); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Upload Max Filesize</div>
                            <div class="info-value"><?php echo ini_get('upload_max_filesize'); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Max Execution Time</div>
                            <div class="info-value"><?php echo ini_get('max_execution_time'); ?>s</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Database Size</div>
                            <div class="info-value">
                                <?php
                                $size = $db->query("
                                    SELECT SUM(data_length + index_length) / 1024 / 1024 as size
                                    FROM information_schema.TABLES 
                                    WHERE table_schema = DATABASE()
                                ")->fetch()['size'];
                                echo round($size, 2) . ' MB';
                                ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions" style="margin-top: 2rem;">
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="clear_cache" class="btn-clear-cache">
                                <i class="fas fa-broom"></i> Clear Cache
                            </button>
                        </form>
                        
                        <?php if (isset($cache_result)): ?>
                        <div class="alert alert-success" style="display: inline-block; margin-left: 1rem;">
                            <?php echo $cache_result; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Tab functionality
        document.querySelectorAll('.tab-button').forEach(button => {
            button.addEventListener('click', () => {
                // Remove active class from all tabs
                document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked tab
                button.classList.add('active');
                const tabId = button.getAttribute('data-tab');
                document.getElementById(`${tabId}-tab`).classList.add('active');
            });
        });
        
        // Confirm before clearing cache
        const clearCacheBtn = document.querySelector('button[name="clear_cache"]');
        if (clearCacheBtn) {
            clearCacheBtn.addEventListener('click', function(e) {
                if (!confirm('Are you sure you want to clear the cache?')) {
                    e.preventDefault();
                }
            });
        }
    </script>
</body>
</html>