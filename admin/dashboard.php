<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin(); // Only admins can access

$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .admin-stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            text-align: center;
        }
        
        .admin-stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin: 0 auto 1rem;
        }
        
        .stat-icon-users {
            background: var(--gradient-primary);
        }
        
        .stat-icon-reports {
            background: linear-gradient(135deg, var(--secondary) 0%, #a855f7 100%);
        }
        
        .stat-icon-counselors {
            background: linear-gradient(135deg, var(--success) 0%, #34d399 100%);
        }
        
        .stat-icon-pending {
            background: linear-gradient(135deg, var(--warning) 0%, #fbbf24 100%);
        }
        
        .admin-content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 992px) {
            .admin-content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .action-btn {
            padding: 1rem;
            background: white;
            border: 2px solid var(--primary);
            border-radius: 10px;
            color: var(--primary);
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        
        .action-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .recent-users-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .recent-users-table th,
        .recent-users-table td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .recent-users-table th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
        }
        
        .recent-users-table tr:hover {
            background: var(--light);
        }
        
        .role-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .role-user {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .role-counselor {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .role-admin {
            background: rgba(139, 92, 246, 0.1);
            color: var(--secondary);
        }
        
        .status-active {
            color: var(--success);
            font-weight: 500;
        }
        
        .status-inactive {
            color: var(--danger);
            font-weight: 500;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-submitted {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .status-review {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }
        
        .status-resolved {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container navbar-container">
            <a href="../index.php" class="logo">
                <div class="logo-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <span class="logo-text">SCDPS - Samburu TVC Edition Admin</span>
            </a>
            
            <div class="nav-links" id="navLinks">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="reports.php" class="nav-link">Reports</a>
                <a href="users.php" class="nav-link">Users</a>
                <a href="counselors.php" class="nav-link">Counselors</a>
                <a href="analytics.php" class="nav-link">Analytics</a>
                <a href="settings.php" class="nav-link">Settings</a>
            </div>
            
            <div class="nav-actions" id="userMenu">
                <div class="user-menu">
                    <div class="user-avatar" id="userAvatar">
                        <?php
                        $initials = substr($user['first_name'] ?? '', 0, 1) . substr($user['last_name'] ?? '', 0, 1);
                        echo strtoupper($initials);
                        ?>
                    </div>
                    <div class="user-info" style="margin-right: 1rem;">
                        <div style="font-weight: 600;"><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></div>
                        <div style="font-size: 0.8rem; color: var(--primary);">Administrator</div>
                    </div>
                    <button id="logoutBtn" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </div>
            </div>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <section class="dashboard-header">
        <div class="container">
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome, <?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? 'Admin')); ?>!</h1>
                    <p>System Administration Dashboard</p>
                </div>
                <div class="dashboard-actions">
                    <a href="reports.php" class="btn-action btn-primary">
                        <i class="fas fa-file-alt"></i> Manage Reports
                    </a>
                    <a href="users.php" class="btn-action btn-secondary">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                </div>
            </div>
            
            <!-- Admin Stats -->
            <?php
            // Get statistics with null safety
            $total_users = $db->query("SELECT COUNT(*) as count FROM users")->fetch()['count'] ?? 0;
            $total_reports = $db->query("SELECT COUNT(*) as count FROM reports")->fetch()['count'] ?? 0;
            $total_counselors = $db->query("SELECT COUNT(*) as count FROM users WHERE role IN ('counselor', 'admin')")->fetch()['count'] ?? 0;
            $pending_reports = $db->query("SELECT COUNT(*) as count FROM reports WHERE status IN ('submitted', 'under_review')")->fetch()['count'] ?? 0;
            ?>
            
            <div class="admin-stats">
                <div class="admin-stat-card">
                    <div class="admin-stat-icon stat-icon-users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_users; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="admin-stat-card">
                    <div class="admin-stat-icon stat-icon-reports">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_reports; ?></h3>
                        <p>Total Reports</p>
                    </div>
                </div>
                
                <div class="admin-stat-card">
                    <div class="admin-stat-icon stat-icon-counselors">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_counselors; ?></h3>
                        <p>Counselors & Admins</p>
                    </div>
                </div>
                
                <div class="admin-stat-card">
                    <div class="admin-stat-icon stat-icon-pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $pending_reports; ?></h3>
                        <p>Pending Reports</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Admin Content -->
    <section class="dashboard-content">
        <div class="container">
            <div class="admin-content-grid">
                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h2>
                    </div>
                    
                    <div class="quick-actions">
                        <a href="add-user.php" class="action-btn">
                            <i class="fas fa-user-plus"></i>
                            Add User
                        </a>
                        
                        <a href="add-counselor.php" class="action-btn">
                            <i class="fas fa-user-md"></i>
                            Add Counselor
                        </a>
                        
                        <a href="assign-reports.php" class="action-btn">
                            <i class="fas fa-tasks"></i>
                            Assign Reports
                        </a>
                        
                        <a href="../counselor/dashboard.php" class="action-btn">
                            <i class="fas fa-briefcase-medical"></i>
                            Counselor Portal
                        </a>
                        
                        <a href="system-logs.php" class="action-btn">
                            <i class="fas fa-clipboard-list"></i>
                            View Logs
                        </a>
                        
                        <a href="backup.php" class="action-btn">
                            <i class="fas fa-database"></i>
                            Backup
                        </a>
                        
                        <a href="settings.php" class="action-btn">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a>
                    </div>
                </div>
                
                <!-- Recent Users -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h2 class="card-title">
                            <i class="fas fa-history"></i> Recent Users
                        </h2>
                        <a href="users.php" class="card-action">View All →</a>
                    </div>
                    
                    <table class="recent-users-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recent_users = $db->query("SELECT first_name, last_name, email, role, is_active 
                                                        FROM users 
                                                        ORDER BY created_at DESC 
                                                        LIMIT 5")->fetchAll();
                            
                            foreach ($recent_users as $user_row):
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars(($user_row['first_name'] ?? '') . ' ' . ($user_row['last_name'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($user_row['email'] ?? ''); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $user_row['role'] ?? 'user'; ?>">
                                        <?php echo ucfirst($user_row['role'] ?? 'user'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user_row['is_active'] ?? false): ?>
                                        <span class="status-active">Active</span>
                                    <?php else: ?>
                                        <span class="status-inactive">Inactive</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Recent Reports -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-flag"></i> Recent Reports
                    </h2>
                    <a href="reports.php" class="card-action">View All →</a>
                </div>
                
                <table class="recent-users-table">
                    <thead>
                        <tr>
                            <th>Report ID</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $recent_reports = $db->query("SELECT r.id, r.report_id, r.incident_type, r.status, r.created_at 
                                                      FROM reports r 
                                                      ORDER BY r.created_at DESC 
                                                      LIMIT 5")->fetchAll();
                        
                        foreach ($recent_reports as $report):
                            // Status class - FIXED THE NULL ERROR HERE
                            $status = $report['status'] ?? 'submitted';
                            $status_class = '';
                            $status_text = ucfirst($status);
                            
                            switch ($status) {
                                case 'submitted':
                                case 'pending':
                                    $status_class = 'status-submitted';
                                    break;
                                case 'under_review':
                                case 'in_progress':
                                    $status_class = 'status-review';
                                    break;
                                case 'resolved':
                                case 'closed':
                                    $status_class = 'status-resolved';
                                    break;
                                default:
                                    $status_class = 'status-submitted';
                            }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($report['report_id'] ?? 'N/A'); ?></td>
                            <td>
                                <?php 
                                $incident_type = $report['incident_type'] ?? 'other';
                                $incident_types = [
                                    'harassment' => 'Online Harassment',
                                    'sextortion' => 'Sextortion',
                                    'stalking' => 'Cyberstalking',
                                    'bullying' => 'Cyberbullying',
                                    'doxing' => 'Doxing',
                                    'impersonation' => 'Impersonation',
                                    'hate_speech' => 'Hate Speech',
                                    'threats' => 'Threats',
                                    'other' => 'Other'
                                ];
                                echo htmlspecialchars($incident_types[$incident_type] ?? ucwords(str_replace('_', ' ', $incident_type)));
                                ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($report['created_at'] ?? 'now')); ?></td>
                            <td>
                                <a href="report-details.php?id=<?php echo $report['id'] ?? ''; ?>" 
                                   class="view-report" 
                                   style="color: var(--primary); text-decoration: none; font-weight: 500;">
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container footer-container">
            <div class="footer-top">
                <div>
                    <div class="footer-logo">
                        <div class="footer-logo-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <span class="footer-logo-text">SCDPS - Samburu TVC Edition Admin Panel</span>
                    </div>
                    <p class="footer-description">Administrative interface for SafeCampus Digital Protection Suite</p>
                </div>
                
                <div>
                    <h3 class="footer-title">Admin Links</h3>
                    <ul class="footer-links">
                        <li><a href="dashboard.php" class="footer-link">Dashboard</a></li>
                        <li><a href="reports.php" class="footer-link">Report Management</a></li>
                        <li><a href="users.php" class="footer-link">User Management</a></li>
                        <li><a href="analytics.php" class="footer-link">Analytics</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="footer-title">System</h3>
                    <ul class="footer-links">
                        <li><a href="system-logs.php" class="footer-link">System Logs</a></li>
                        <li><a href="backup.php" class="footer-link">Backup & Restore</a></li>
                        <li><a href="settings.php" class="footer-link">System Settings</a></li>
                        <li><a href="../help.php" class="footer-link">Help & Support</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="footer-title">Contact</h3>
                    <ul class="footer-links">
                        <li><a href="mailto:admin@scdps.edu" class="footer-link">admin@scdps.edu</a></li>
                        <li><a href="tel:1-800-555-ADMIN" class="footer-link">Admin Line: 1-800-555-ADMIN</a></li>
                        <li><a href="../help.php" class="footer-link">Technical Support</a></li>
                        <li><a href="../help.php" class="footer-link">Emergency Contacts</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> SafeCampus Digital Protection Suite. Admin Panel v1.0 | 
                   <span style="color: var(--success);">
                       <i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle;"></i> 
                       System Status: Operational
                   </span>
                </p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');
        
        if (mobileMenuBtn && navLinks) {
            mobileMenuBtn.addEventListener('click', () => {
                navLinks.classList.toggle('active');
                mobileMenuBtn.innerHTML = navLinks.classList.contains('active') 
                    ? '<i class="fas fa-times"></i>' 
                    : '<i class="fas fa-bars"></i>';
            });
        }
        
        // Logout functionality
        document.getElementById('logoutBtn').addEventListener('click', function() {
            if (confirm('Are you sure you want to log out?')) {
                fetch('../api/logout.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        localStorage.clear();
                        window.location.href = '../login.php';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    localStorage.clear();
                    window.location.href = '../login.php';
                });
            }
        });
        
        // Initialize user avatar color
        document.addEventListener('DOMContentLoaded', function() {
            const avatar = document.getElementById('userAvatar');
            if (avatar) {
                avatar.style.background = 'var(--secondary)';
            }
        });
    </script>
</body>
</html>