<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin(); // Only counselors and admins can access

$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser($db);
$user_id = $user['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Counselor Dashboard | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .counselor-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .counselor-stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            text-align: center;
        }
        
        .counselor-stat-icon {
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
        
        .stat-icon-assigned {
            background: linear-gradient(135deg, var(--primary) 0%, #14b8a6 100%);
        }
        
        .stat-icon-inprogress {
            background: linear-gradient(135deg, var(--warning) 0%, #fbbf24 100%);
        }
        
        .stat-icon-completed {
            background: linear-gradient(135deg, var(--success) 0%, #34d399 100%);
        }
        
        .stat-icon-total {
            background: linear-gradient(135deg, var(--secondary) 0%, #a855f7 100%);
        }
        
        .assigned-reports {
            margin-top: 2rem;
        }
        
        .report-action-btn {
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            margin-right: 0.5rem;
        }
        
        .btn-review {
            background: var(--warning);
            color: white;
        }
        
        .btn-view {
            background: var(--primary);
            color: white;
        }
        
        .btn-complete {
            background: var(--success);
            color: white;
        }
        
        .specialization-badge {
            background: rgba(13, 148, 136, 0.1);
            color: var(--primary);
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            margin-top: 0.5rem;
        }
        
        .counselor-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .action-card {
            flex: 1;
            min-width: 200px;
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            text-align: center;
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            margin: 0 auto 1rem;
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
                <span class="logo-text">SCDPS - Samburu TVC Edition Counselor</span>
            </a>
            
            <div class="nav-links" id="navLinks">
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="my-reports.php" class="nav-link">My Reports</a>
                <a href="available-reports.php" class="nav-link">Available Reports</a>
                <a href="calendar.php" class="nav-link">Calendar</a>
                <a href="resources.php" class="nav-link">Resources</a>
                <a href="profile.php" class="nav-link">Profile</a>
            </div>
            
            <div class="nav-actions" id="userMenu">
                <div class="user-menu">
                    <div class="user-avatar" id="userAvatar">
                        <?php
                        $initials = substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1);
                        echo strtoupper($initials);
                        ?>
                    </div>
                    <div class="user-info" style="margin-right: 1rem;">
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                        <div style="font-size: 0.8rem; color: var(--primary);">
                            <?php echo $user['role'] == 'admin' ? 'Administrator' : 'Counselor'; ?>
                            <?php if ($user['specialization']): ?>
                                <br><small><?php echo htmlspecialchars($user['specialization']); ?></small>
                            <?php endif; ?>
                        </div>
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
                    <h1>Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
                    <p>Counselor Support Dashboard</p>
                    <?php if ($user['specialization']): ?>
                        <div class="specialization-badge">
                            <i class="fas fa-certificate"></i> <?php echo htmlspecialchars($user['specialization']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="dashboard-actions">
                    <a href="available-reports.php" class="btn-action btn-primary">
                        <i class="fas fa-tasks"></i> Take New Case
                    </a>
                    <a href="calendar.php" class="btn-action btn-secondary">
                        <i class="fas fa-calendar-alt"></i> View Schedule
                    </a>
                </div>
            </div>
            
            <!-- Counselor Stats -->
            <?php
            // Get counselor-specific statistics - UPDATED to use counselor_assignments table
            $assigned_query = "SELECT COUNT(*) as count 
                              FROM counselor_assignments 
                              WHERE counselor_id = :user_id AND status = 'active'";
            $assigned_stmt = $db->prepare($assigned_query);
            $assigned_stmt->bindParam(':user_id', $user_id);
            $assigned_stmt->execute();
            $assigned_count = $assigned_stmt->fetch()['count'];
            
            // Get in-progress reports from the reports table
            $inprogress_query = "SELECT COUNT(*) as count 
                                FROM reports r
                                INNER JOIN counselor_assignments ca ON r.id = ca.report_id
                                WHERE ca.counselor_id = :user_id 
                                AND r.status IN ('in_progress', 'under_review')
                                AND ca.status = 'active'";
            $inprogress_stmt = $db->prepare($inprogress_query);
            $inprogress_stmt->bindParam(':user_id', $user_id);
            $inprogress_stmt->execute();
            $inprogress_count = $inprogress_stmt->fetch()['count'];
            
            $completed_query = "SELECT COUNT(*) as count 
                               FROM counselor_assignments 
                               WHERE counselor_id = :user_id AND status = 'completed'";
            $completed_stmt = $db->prepare($completed_query);
            $completed_stmt->bindParam(':user_id', $user_id);
            $completed_stmt->execute();
            $completed_count = $completed_stmt->fetch()['count'];
            
            $total_assigned = $assigned_count + $inprogress_count + $completed_count;
            ?>
            
            <div class="counselor-stats">
                <div class="counselor-stat-card">
                    <div class="counselor-stat-icon stat-icon-assigned">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $assigned_count; ?></h3>
                        <p>Assigned Cases</p>
                    </div>
                </div>
                
                <div class="counselor-stat-card">
                    <div class="counselor-stat-icon stat-icon-inprogress">
                        <i class="fas fa-spinner"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $inprogress_count; ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>
                
                <div class="counselor-stat-card">
                    <div class="counselor-stat-icon stat-icon-completed">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $completed_count; ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
                
                <div class="counselor-stat-card">
                    <div class="counselor-stat-icon stat-icon-total">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_assigned; ?></h3>
                        <p>Total Cases</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Counselor Content -->
    <section class="dashboard-content">
        <div class="container">
            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </h2>
                </div>
                
                <div class="counselor-actions">
                    <div class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h4>Review Cases</h4>
                        <p>Review assigned reports and provide support</p>
                        <a href="my-reports.php" class="btn btn-primary" style="margin-top: 1rem;">
                            View Cases
                        </a>
                    </div>
                    
                    <div class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h4>Schedule Session</h4>
                        <p>Schedule counseling sessions with users</p>
                        <a href="calendar.php?action=add" class="btn btn-secondary" style="margin-top: 1rem;">
                            Schedule Now
                        </a>
                    </div>
                    
                    <div class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-file-medical"></i>
                        </div>
                        <h4>Case Notes</h4>
                        <p>Update case notes and progress reports</p>
                        <a href="case-notes.php" class="btn btn-primary" style="margin-top: 1rem;">
                            Update Notes
                        </a>
                    </div>
                    
                    <div class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-life-ring"></i>
                        </div>
                        <h4>Support Resources</h4>
                        <p>Access counseling resources and guides</p>
                        <a href="resources.php" class="btn btn-secondary" style="margin-top: 1rem;">
                            View Resources
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Assigned Reports -->
            <div class="dashboard-card assigned-reports">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-tasks"></i> Recently Assigned Reports
                    </h2>
                    <a href="my-reports.php" class="card-action">View All →</a>
                </div>
                
                <div class="reports-list">
                    <?php
                    // UPDATED: Using counselor_assignments table instead of report_assignments
                    $assigned_reports_query = "SELECT r.id, r.report_id, r.incident_type, r.status, 
                                                      r.priority, r.created_at, r.assignment_notes,
                                                      ca.assigned_at, ca.assignment_reason,
                                                      u.first_name, u.last_name, u.email
                                               FROM reports r
                                               INNER JOIN counselor_assignments ca ON r.id = ca.report_id
                                               LEFT JOIN users u ON r.user_id = u.id
                                               WHERE ca.counselor_id = :user_id
                                               AND ca.status = 'active'
                                               ORDER BY r.priority DESC, ca.assigned_at DESC
                                               LIMIT 5";
                    
                    $assigned_reports_stmt = $db->prepare($assigned_reports_query);
                    $assigned_reports_stmt->bindParam(':user_id', $user_id);
                    $assigned_reports_stmt->execute();
                    
                    if ($assigned_reports_stmt->rowCount() > 0):
                        while ($report = $assigned_reports_stmt->fetch(PDO::FETCH_ASSOC)):
                            $status_class = '';
                            switch ($report['status']) {
                                case 'submitted':
                                case 'under_review':
                                    $status_class = 'status-submitted';
                                    break;
                                case 'in_progress':
                                    $status_class = 'status-review';
                                    break;
                                case 'resolved':
                                case 'closed':
                                    $status_class = 'status-resolved';
                                    break;
                            }
                            
                            $priority_class = '';
                            switch (strtolower($report['priority'])) {
                                case 'high':
                                case 'urgent':
                                    $priority_class = 'priority-high';
                                    break;
                                case 'medium':
                                    $priority_class = 'priority-medium';
                                    break;
                                case 'low':
                                    $priority_class = 'priority-low';
                                    break;
                            }
                            
                            // Get reporter name
                            $reporter_name = $report['first_name'] ? 
                                $report['first_name'] . ' ' . $report['last_name'] : 
                                ($report['email'] ?: 'Anonymous');
                    ?>
                    <div class="report-item">
                        <div class="report-header">
                            <span class="report-id">#<?php echo htmlspecialchars($report['report_id']); ?></span>
                            <span class="report-date">Assigned: <?php echo date('M d, Y', strtotime($report['assigned_at'])); ?></span>
                            <span class="report-priority <?php echo $priority_class; ?>">
                                <?php echo ucfirst($report['priority']); ?>
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <div>
                                <span class="report-type"><?php echo htmlspecialchars($report['incident_type']); ?></span>
                                <p style="margin: 0.5rem 0 0; font-size: 0.9rem; color: var(--gray);">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($reporter_name); ?>
                                </p>
                            </div>
                            <div class="report-status">
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo ucfirst($report['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($report['assignment_notes'] || $report['assignment_reason']): ?>
                            <div style="margin-top: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 4px;">
                                <?php if ($report['assignment_reason']): ?>
                                    <p style="margin: 0; font-size: 0.85rem;"><strong>Reason:</strong> <?php echo htmlspecialchars($report['assignment_reason']); ?></p>
                                <?php endif; ?>
                                <?php if ($report['assignment_notes']): ?>
                                    <p style="margin: 0.25rem 0 0; font-size: 0.85rem;"><strong>Notes:</strong> <?php echo htmlspecialchars($report['assignment_notes']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                            <a href="report-details.php?id=<?php echo $report['id']; ?>" 
                               class="report-action-btn btn-view" target="_blank">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <a href="review-report.php?id=<?php echo $report['id']; ?>" 
                               class="report-action-btn btn-review">
                                <i class="fas fa-edit"></i> Review Case
                            </a>
                            <a href="complete-report.php?id=<?php echo $report['id']; ?>" 
                               class="report-action-btn btn-complete">
                                <i class="fas fa-check"></i> Mark Complete
                            </a>
                        </div>
                    </div>
                    <?php
                        endwhile;
                    else:
                    ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h4>No Assigned Reports</h4>
                        <p>You don't have any assigned reports yet.</p>
                        <a href="available-reports.php" class="btn btn-primary" style="margin-top: 1rem;">
                            <i class="fas fa-search"></i> Find Available Reports
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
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
                        <span class="footer-logo-text">SCDPS - Samburu TVC Edition Counselor Portal</span>
                    </div>
                    <p class="footer-description">Counselor interface for SafeCampus Digital Protection Suite</p>
                </div>
                
                <div>
                    <h3 class="footer-title">Counselor Links</h3>
                    <ul class="footer-links">
                        <li><a href="dashboard.php" class="footer-link">Dashboard</a></li>
                        <li><a href="my-reports.php" class="footer-link">My Reports</a></li>
                        <li><a href="available-reports.php" class="footer-link">Available Reports</a></li>
                        <li><a href="resources.php" class="footer-link">Counseling Resources</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="footer-title">Support</h3>
                    <ul class="footer-links">
                        <li><a href="calendar.php" class="footer-link">Schedule Sessions</a></li>
                        <li><a href="case-notes.php" class="footer-link">Case Management</a></li>
                        <li><a href="profile.php" class="footer-link">My Profile</a></li>
                        <li><a href="../help.php" class="footer-link">Help & Training</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="footer-title">Emergency</h3>
                    <ul class="footer-links">
                        <li><a href="tel:1-800-555-EMER" class="footer-link">Emergency Line: 1-800-555-EMER</a></li>
                        <li><a href="../help.php" class="footer-link">Campus Security</a></li>
                        <li><a href="mailto:counselor-support@scdps.edu" class="footer-link">Counselor Support</a></li>
                        <li><a href="../help.php" class="footer-link">Urgent Cases</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2023 SafeCampus Digital Protection Suite. Counselor Portal v1.0 | 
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