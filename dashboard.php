<?php
require_once 'includes/session.php';
require_once 'config/database.php';


// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Redirect based on role
if (isset($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit();
    } elseif ($_SESSION['user_role'] === 'counselor') {
        header("Location: counselor/dashboard.php");
        exit();
    }
}

// Only regular users should continue to this page
$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser($db);

if (!$user) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Include auth check -->
    <?php include 'includes/auth_check.php'; ?>
    
    <!-- Include dashboard navbar -->
    <?php include 'includes/dashboard-navbar.php'; ?>

    <!-- Dashboard Header -->
    <section class="dashboard-header">
        <div class="container">
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($user['first_name'] ?? 'User'); ?>!</h1>
                    <p>Here's your personal safety dashboard</p>
                </div>
                <div class="dashboard-actions">
                    <a href="detection.php" class="btn-action btn-primary">
                        <i class="fas fa-robot"></i> Analyze Content
                    </a>
                    <a href="report.php" class="btn-action btn-secondary">
                        <i class="fas fa-flag"></i> Make a Report
                    </a>
                </div>
            </div>
            
            <!-- Dashboard Stats -->
            <?php
            // Get user statistics
            $reports_count = 0;
            $resolved_count = 0;
            $pending_count = 0;
            
            if (isset($user['id'])) {
                $reports_query = "SELECT COUNT(*) as total_reports FROM reports WHERE user_id = :user_id";
                $reports_stmt = $db->prepare($reports_query);
                $reports_stmt->bindParam(":user_id", $user['id']);
                $reports_stmt->execute();
                $reports_count = $reports_stmt->fetch(PDO::FETCH_ASSOC)['total_reports'] ?? 0;
                
                $resolved_query = "SELECT COUNT(*) as resolved_reports FROM reports WHERE user_id = :user_id AND status = 'resolved'";
                $resolved_stmt = $db->prepare($resolved_query);
                $resolved_stmt->bindParam(":user_id", $user['id']);
                $resolved_stmt->execute();
                $resolved_count = $resolved_stmt->fetch(PDO::FETCH_ASSOC)['resolved_reports'] ?? 0;
                
                $pending_query = "SELECT COUNT(*) as pending_reports FROM reports WHERE user_id = :user_id AND status IN ('submitted', 'under_review')";
                $pending_stmt = $db->prepare($pending_query);
                $pending_stmt->bindParam(":user_id", $user['id']);
                $pending_stmt->execute();
                $pending_count = $pending_stmt->fetch(PDO::FETCH_ASSOC)['pending_reports'] ?? 0;
            }
            ?>
            
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon reports">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $reports_count; ?></h3>
                        <p>Total Reports</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon safety">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $resolved_count; ?></h3>
                        <p>Resolved Cases</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon support">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $pending_count; ?></h3>
                        <p>Pending Review</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon detections">
                        <i class="fas fa-robot"></i>
                    </div>
                    <div class="stat-info">
                        <h3>∞</h3>
                        <p>AI Detections</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Dashboard Content -->
    <section class="dashboard-content">
        <div class="container">
            <!-- Recent Reports -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-history"></i> Recent Reports
                    </h2>
                    <a href="reports.php" class="card-action">View All →</a>
                </div>
                
                <div class="reports-list">
                    <?php
                    if (isset($user['id'])) {
                        // Fixed query with correct column names
                        $recent_query = "SELECT id, report_id, incident_type, incident_description, 
                                        status, created_at 
                                        FROM reports 
                                        WHERE user_id = :user_id 
                                        ORDER BY created_at DESC LIMIT 3";
                        $recent_stmt = $db->prepare($recent_query);
                        $recent_stmt->bindParam(":user_id", $user['id']);
                        $recent_stmt->execute();
                        
                        if ($recent_stmt->rowCount() > 0) {
                            while ($report = $recent_stmt->fetch(PDO::FETCH_ASSOC)) {
                                // Determine status class
                                $status_class = '';
                                $status_text = 'Submitted';
                                
                                if (isset($report['status'])) {
                                    switch ($report['status']) {
                                        case 'submitted':
                                        case 'pending':
                                            $status_class = 'status-submitted';
                                            $status_text = 'Submitted';
                                            break;
                                        case 'under_review':
                                        case 'reviewed':
                                            $status_class = 'status-review';
                                            $status_text = 'Under Review';
                                            break;
                                        case 'in_progress':
                                            $status_class = 'status-review';
                                            $status_text = 'In Progress';
                                            break;
                                        case 'resolved':
                                            $status_class = 'status-resolved';
                                            $status_text = 'Resolved';
                                            break;
                                        case 'closed':
                                            $status_class = 'status-resolved';
                                            $status_text = 'Closed';
                                            break;
                                        default:
                                            $status_class = 'status-submitted';
                                            $status_text = ucfirst($report['status'] ?? 'Submitted');
                                    }
                                }
                                
                                // Format incident type for display - FIXED THE NULL ERROR HERE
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
                                
                                $incident_type = $report['incident_type'] ?? 'other';
                                $incident_type_display = isset($incident_types[$incident_type]) 
                                    ? $incident_types[$incident_type] 
                                    : ucwords(str_replace('_', ' ', $incident_type));
                                
                                // Safely handle description
                                $description = htmlspecialchars($report['incident_description'] ?? 'No description provided');
                                $short_description = strlen($description) > 100 
                                    ? substr($description, 0, 100) . '...' 
                                    : $description;
                                ?>
                                <div class="report-item">
                                    <div class="report-header">
                                        <span class="report-id">#<?php echo htmlspecialchars($report['report_id'] ?? 'N/A'); ?></span>
                                        <span class="report-date"><?php echo date('M d, Y', strtotime($report['created_at'] ?? 'now')); ?></span>
                                    </div>
                                    <span class="report-type"><?php echo $incident_type_display; ?></span>
                                    <p><?php echo $short_description; ?></p>
                                    <div class="report-status">
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                        <a href="report-details.php?id=<?php echo $report['id']; ?>" class="view-report">View Details →</a>
                                    </div>
                                </div>
                                <?php
                            }
                        } else {
                            echo '<p style="color: var(--gray); text-align: center; padding: 2rem;">No reports yet. <a href="report.php">Create your first report</a></p>';
                        }
                    } else {
                        echo '<p style="color: var(--gray); text-align: center; padding: 2rem;">Please log in to view your reports.</p>';
                    }
                    ?>
                </div>
            </div>
            
            <!-- Scheduled Meetings -->
            <div class="dashboard-card" style="margin-top: 2rem;">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-calendar-alt"></i> Scheduled Meetings
                    </h2>
                </div>
                
                <div class="meetings-list" style="padding: 1.5rem;">
                    <?php
                    if (isset($user['email'])) {
                        $appointments_query = "SELECT a.*, u.first_name as counselor_first_name, u.last_name as counselor_last_name 
                                        FROM appointments a 
                                        LEFT JOIN users u ON a.counselor_id = u.id 
                                        LEFT JOIN reports r ON a.report_id = r.id
                                        WHERE a.client_email = :email 
                                        AND a.status IN ('scheduled', 'confirmed') 
                                        AND (r.id IS NULL OR r.status NOT IN ('resolved', 'closed'))
                                        ORDER BY a.appointment_date ASC, a.start_time ASC LIMIT 3";
                        $appointments_stmt = $db->prepare($appointments_query);
                        $appointments_stmt->bindParam(":email", $user['email']);
                        $appointments_stmt->execute();
                        
                        if ($appointments_stmt->rowCount() > 0) {
                            while ($appointment = $appointments_stmt->fetch(PDO::FETCH_ASSOC)) {
                                ?>
                                <div class="report-item" style="margin-bottom: 1rem; border-bottom: 1px solid #eee; padding-bottom: 1rem;">
                                    <div class="report-header">
                                        <span class="report-id" style="font-weight: 600; color: var(--text-dark);"><?php echo htmlspecialchars($appointment['title']); ?></span>
                                        <span class="report-date" style="color: var(--text-muted); font-size: 0.9rem;"><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></span>
                                    </div>
                                    <p style="margin: 0.5rem 0; font-size: 0.95rem;">
                                        <strong>Time:</strong> <?php echo date('h:i A', strtotime($appointment['start_time'])) . ' - ' . date('h:i A', strtotime($appointment['end_time'])); ?><br>
                                        <strong>Counselor:</strong> <?php echo htmlspecialchars($appointment['counselor_first_name'] . ' ' . $appointment['counselor_last_name']); ?><br>
                                        <strong>Location:</strong> <?php echo htmlspecialchars($appointment['location']); ?>
                                        <?php if (!empty($appointment['meeting_link'])): ?>
                                            <br><strong>Virtual Link:</strong> <a href="<?php echo htmlspecialchars($appointment['meeting_link']); ?>" target="_blank" style="color: var(--primary); text-decoration: underline; font-weight: 500; display: inline-block; margin-top: 0.5rem; word-break: break-all;"><?php echo htmlspecialchars($appointment['meeting_link']); ?> <i class="fas fa-external-link-alt" style="font-size: 0.8rem;"></i></a>
                                        <?php endif; ?>
                                    </p>
                                    <div class="report-status" style="margin-top: 0.5rem;">
                                        <span class="status-badge status-review">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <?php
                            }
                        } else {
                            echo '<p style="color: var(--gray); text-align: center; padding: 2rem;">No scheduled meetings.</p>';
                        }
                    } else {
                        echo '<p style="color: var(--gray); text-align: center; padding: 2rem;">Please log in to view your meetings.</p>';
                    }
                    ?>
                </div>
            </div>
            
            <!-- Safety Resources -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-life-ring"></i> Quick Safety Resources
                    </h2>
                    <a href="resources.php" class="card-action">More Resources →</a>
                </div>
                
                <div class="resources-list">
                    <a href="help.php#emergency" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="resource-info">
                            <h4>Emergency Contacts</h4>
                            <p>Immediate help when you need it most</p>
                        </div>
                    </a>
                    
                    <a href="resources.php#safety-plan" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                        <div class="resource-info">
                            <h4>Safety Planning Guide</h4>
                            <p>Create a personalized safety plan</p>
                        </div>
                    </a>
                    
                    <a href="resources.php#digital-safety" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div class="resource-info">
                            <h4>Digital Safety Tips</h4>
                            <p>Protect your online presence</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Help Section -->
    <section class="quick-help">
        <div class="container">
            <div class="quick-help-card">
                <div class="quick-help-content">
                    <div class="quick-help-text">
                        <h3>Need Immediate Assistance?</h3>
                        <p>Our support team is available 24/7 to help you with any concerns or questions.</p>
                    </div>
                    <a href="help.php" class="btn-help">
                        <i class="fas fa-headset"></i> Get Live Help
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <!-- Include dashboard footer -->
    <?php include 'includes/dashboard-footer.php'; ?>

    <script>
        // Logout functionality
        document.getElementById('logoutBtn').addEventListener('click', function() {
            if (confirm('Are you sure you want to log out?')) {
                // Send logout request to PHP
                fetch('api/logout.php', {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Clear local storage
                        localStorage.removeItem('user');
                        localStorage.removeItem('token');
                        localStorage.removeItem('isLoggedIn');
                        localStorage.removeItem('user_reports');
                        // Redirect to login page
                        window.location.href = 'login.php';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Fallback: just redirect
                    localStorage.removeItem('user');
                    localStorage.removeItem('token');
                    localStorage.removeItem('isLoggedIn');
                    localStorage.removeItem('user_reports');
                    window.location.href = 'login.php';
                });
            }
        });
        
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
        
        // Initialize user avatar color
        document.addEventListener('DOMContentLoaded', function() {
            const avatar = document.getElementById('userAvatar');
            if (avatar) {
                // Generate consistent color based on user initials
                const colors = [
                    'var(--primary)',
                    'var(--secondary)',
                    'var(--success)',
                    'var(--warning)'
                ];
                const initials = avatar.textContent.trim();
                const hash = Array.from(initials).reduce((acc, char) => acc + char.charCodeAt(0), 0);
                const colorIndex = hash % colors.length;
                avatar.style.background = colors[colorIndex];
            }
        });
    </script>
</body>
</html>