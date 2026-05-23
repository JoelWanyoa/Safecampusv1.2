<?php
// reports.php - View Submitted Reports
session_start();

// Include database configuration
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user details
$user = null;
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Check if user is admin or counselor
$is_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
$is_counselor = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'counselor';
$is_student = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';

// Debug: Check user role
error_log("User Role: " . $_SESSION['user_role'] ?? 'none');
error_log("Is Admin: " . ($is_admin ? 'Yes' : 'No'));
error_log("Is Counselor: " . ($is_counselor ? 'Yes' : 'No'));

// Determine what reports to show
if ($is_admin || $is_counselor) {
    // Admin/Counselor can see all reports
    // Fixed query with correct table structure
    $reports_query = "SELECT r.*, 
                      u.first_name, u.last_name, u.email, u.phone, u.student_id,
                      ca.counselor_id, ca.assigned_at,
                      cu.first_name as counselor_first_name, cu.last_name as counselor_last_name
                     FROM reports r 
                     LEFT JOIN users u ON r.user_id = u.id 
                     LEFT JOIN counselor_assignments ca ON r.id = ca.report_id AND ca.status = 'active'
                     LEFT JOIN users cu ON ca.counselor_id = cu.id
                     ORDER BY r.created_at DESC";
    $reports_stmt = $db->prepare($reports_query);
    $reports_stmt->execute();
    error_log("Admin/Counselor query executed. Row count: " . $reports_stmt->rowCount());
} else {
    // Regular users can only see their own reports
    $reports_query = "SELECT r.* FROM reports r WHERE r.user_id = ? ORDER BY r.created_at DESC";
    $reports_stmt = $db->prepare($reports_query);
    $reports_stmt->execute([$_SESSION['user_id']]);
    error_log("Student query executed. Row count: " . $reports_stmt->rowCount());
}

$reports = $reports_stmt->fetchAll();

// Debug: Check reports count
error_log("Total reports found: " . count($reports));
if (empty($reports)) {
    error_log("No reports found in database");
} else {
    error_log("First report data: " . print_r($reports[0], true));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #0d9488;
            --primary-dark: #0f766e;
            --secondary: #7c3aed;
            --secondary-dark: #6d28d9;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --gray-light: #f1f5f9;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.1);
            --radius: 16px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', 'Poppins', sans-serif;
            background-color: #f8fafc;
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Page Header */
        .page-header {
            padding: 3rem 0 2rem;
            text-align: center;
            background: linear-gradient(135deg, #f0f9ff 0%, #fdf4ff 100%);
            margin-bottom: 2rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--primary);
        }
        
        .page-subtitle {
            font-size: 1.1rem;
            color: var(--gray);
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Reports Container */
        .reports-container {
            padding: 1rem 0 3rem;
        }
        
        /* Stats Overview */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }
        
        .stat-icon.total {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
        }
        
        .stat-icon.pending {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
            color: white;
        }
        
        .stat-icon.in-progress {
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
        }
        
        .stat-icon.resolved {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: white;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        /* Reports Header */
        .reports-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        /* Reports Table */
        .reports-table-container {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        
        .reports-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .reports-table th {
            background: #f8fafc;
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .reports-table td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        
        .reports-table tr:last-child td {
            border-bottom: none;
        }
        
        .reports-table tr:hover {
            background: #f8fafc;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .status-submitted { background: #dbeafe; color: #1e40af; }
        .status-under_review { background: #fef3c7; color: #92400e; }
        .status-in_review { background: #fef3c7; color: #92400e; }
        .status-in_progress { background: #fce7f3; color: #9d174d; }
        .status-action_taken { background: #d1fae5; color: #065f46; }
        .status-resolved { background: #d1fae5; color: #065f46; }
        .status-closed { background: #e5e7eb; color: #374151; }
        
        /* Priority Badges */
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .priority-urgent { background: #fee2e2; color: #991b1b; }
        .priority-high { background: #fef3c7; color: #92400e; }
        .priority-medium { background: #dbeafe; color: #1e40af; }
        .priority-low { background: #d1fae5; color: #065f46; }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            border: 1px solid #e2e8f0;
            background: white;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .btn:hover {
            border-color: var(--primary);
            background: #f0f9ff;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-secondary {
            background: white;
            color: var(--dark);
            border: 1px solid #e2e8f0;
        }
        
        .btn-secondary:hover {
            background: var(--light);
            border-color: var(--primary);
        }
        
        .btn-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .btn-danger:hover {
            background: #fecaca;
        }
        
        .btn-small {
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-icon {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }
        
        .empty-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }
        
        .empty-description {
            color: var(--gray);
            margin-bottom: 1.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Filters */
        .filters-container {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        .filter-select, .filter-input {
            padding: 0.75rem;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.875rem;
            color: var(--dark);
            background: white;
        }
        
        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .reports-table {
                display: block;
                overflow-x: auto;
            }
            
            .reports-table th,
            .reports-table td {
                min-width: 120px;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Loading */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 3rem;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #e2e8f0;
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Debug Info (remove in production) */
        .debug-info {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            font-family: monospace;
            font-size: 0.875rem;
            display: none; /* Hide in production */
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/dashboard-navbar.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">
                <?php echo $is_admin || $is_counselor ? 'All Reports' : 'My Reports'; ?>
            </h1>
            <p class="page-subtitle">
                <?php echo $is_admin || $is_counselor ? 
                    'Manage and monitor all submitted reports' : 
                    'Track and manage your submitted reports'; ?>
            </p>
            
            <?php if ($is_admin || $is_counselor): ?>
                <div style="text-align: center; margin-top: 1rem;">
                    <span style="background: var(--secondary); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem; font-weight: 500;">
                        <i class="fas fa-user-shield"></i> <?php echo $is_admin ? 'Administrator' : 'Counselor'; ?> View
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="container">
        <!-- Debug Info (remove in production) -->
        <div class="debug-info">
            <strong>Debug Info:</strong><br>
            User Role: <?php echo $_SESSION['user_role'] ?? 'none'; ?><br>
            User ID: <?php echo $_SESSION['user_id'] ?? 'none'; ?><br>
            Total Reports: <?php echo count($reports); ?><br>
            Is Admin: <?php echo $is_admin ? 'Yes' : 'No'; ?><br>
            Is Counselor: <?php echo $is_counselor ? 'Yes' : 'No'; ?>
        </div>

        <!-- Stats Overview -->
        <?php if (!empty($reports)): ?>
        <div class="stats-overview">
            <?php
            // Calculate statistics
            $total_reports = count($reports);
            $pending_reports = 0;
            $in_progress_reports = 0;
            $resolved_reports = 0;
            
            foreach ($reports as $report) {
                switch (strtolower($report['status'] ?? 'submitted')) {
                    case 'submitted':
                        $pending_reports++;
                        break;
                    case 'under_review':
                    case 'in_review':
                    case 'in_progress':
                    case 'action_taken':
                        $in_progress_reports++;
                        break;
                    case 'resolved':
                    case 'closed':
                        $resolved_reports++;
                        break;
                }
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-number"><?php echo $total_reports; ?></div>
                <div class="stat-label">Total Reports</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $pending_reports; ?></div>
                <div class="stat-label">Pending Review</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon in-progress">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <div class="stat-number"><?php echo $in_progress_reports; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon resolved">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $resolved_reports; ?></div>
                <div class="stat-label">Resolved</div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Reports Header -->
        <div class="reports-header">
            <h2 style="font-size: 1.5rem; font-weight: 600;">
                <?php echo $is_admin || $is_counselor ? 'All Reports' : 'Your Reports'; ?>
                <?php if (!empty($reports)): ?>
                    <span style="color: var(--gray); font-size: 1rem;">(<?php echo count($reports); ?>)</span>
                <?php endif; ?>
            </h2>
            
            <div class="header-actions">
                <?php if ($is_admin || $is_counselor): ?>
                    <a href="report.php" class="btn btn-secondary">
                        <i class="fas fa-plus"></i> New Report
                    </a>
                    <button class="btn btn-secondary" onclick="exportReports()">
                        <i class="fas fa-download"></i> Export
                    </button>
                    <button class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                <?php else: ?>
                    <a href="report.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Report
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-container">
            <div class="filters-grid">
                <div class="filter-group">
                    <label class="filter-label">Status</label>
                    <select class="filter-select" id="filterStatus">
                        <option value="">All Statuses</option>
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="in_progress">In Progress</option>
                        <option value="action_taken">Action Taken</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Priority</label>
                    <select class="filter-select" id="filterPriority">
                        <option value="">All Priorities</option>
                        <option value="urgent">Urgent</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Incident Type</label>
                    <select class="filter-select" id="filterType">
                        <option value="">All Types</option>
                        <option value="harassment">Online Harassment</option>
                        <option value="sextortion">Sextortion</option>
                        <option value="stalking">Cyberstalking</option>
                        <option value="bullying">Cyberbullying</option>
                        <option value="doxing">Doxing</option>
                        <option value="impersonation">Impersonation</option>
                        <option value="hate_speech">Hate Speech</option>
                        <option value="threats">Threats</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <?php if ($is_admin || $is_counselor): ?>
                <div class="filter-group">
                    <label class="filter-label">Reporter</label>
                    <input type="text" class="filter-input" id="filterReporter" placeholder="Search reporter...">
                </div>
                <?php endif; ?>
                
                <div class="filter-group">
                    <label class="filter-label">Sort By</label>
                    <select class="filter-select" id="sortBy">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="priority">Priority</option>
                    </select>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                <button class="btn btn-primary" id="applyFilters">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <button class="btn btn-secondary" id="resetFilters">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>
        </div>

        <!-- Reports Table -->
        <div class="reports-container">
            <?php if (empty($reports)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <h3 class="empty-title">No Reports Found</h3>
                    <p class="empty-description">
                        <?php if ($is_admin || $is_counselor): ?>
                            No reports have been submitted yet. When users submit reports, they will appear here.
                        <?php else: ?>
                            You haven't submitted any reports yet. Submit your first report to get support.
                        <?php endif; ?>
                    </p>
                    <a href="report.php" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-flag"></i> Submit New Report
                    </a>
                </div>
            <?php else: ?>
                <div class="reports-table-container">
                    <table class="reports-table">
                        <thead>
                            <tr>
                                <th>Report ID</th>
                                <th>Incident</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Date</th>
                                <?php if ($is_admin || $is_counselor): ?>
                                    <th>Reporter</th>
                                    <th>Assigned To</th>
                                <?php endif; ?>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="reportsTableBody">
                            <?php foreach ($reports as $report): ?>
                                <?php
                                // Format data
                                $status = $report['status'] ?? 'submitted';
                                $status_text = ucwords(str_replace('_', ' ', $status));
                                $status_class = 'status-' . str_replace(' ', '_', strtolower($status));
                                
                                $priority = $report['priority'] ?? 'medium';
                                $priority_text = ucfirst($priority);
                                $priority_class = 'priority-' . $priority;
                                
                                $date = date('M d, Y', strtotime($report['created_at'] ?? 'now'));
                                $time = date('g:i A', strtotime($report['created_at'] ?? 'now'));
                                
                                $incident_type = ucwords(str_replace('_', ' ', $report['incident_type'] ?? 'Incident'));
                                
                                // Get reporter info
                                $reporter_name = '';
                                if ($is_admin || $is_counselor) {
                                    if ($report['anonymity_level'] === 'anonymous') {
                                        $reporter_name = 'Anonymous';
                                    } else {
                                        $reporter_name = ($report['first_name'] ?? '') . ' ' . ($report['last_name'] ?? '');
                                        $reporter_name = trim($reporter_name) ?: 'User';
                                    }
                                }
                                
                                // Get assigned counselor
                                $assigned_to = '';
                                if ($is_admin || $is_counselor) {
                                    if (!empty($report['counselor_first_name'])) {
                                        $assigned_to = $report['counselor_first_name'] . ' ' . $report['counselor_last_name'];
                                    } else {
                                        $assigned_to = 'Not assigned';
                                    }
                                }
                                ?>
                                
                                <tr data-status="<?php echo $status; ?>"
                                    data-type="<?php echo $report['incident_type'] ?? ''; ?>"
                                    data-priority="<?php echo $priority; ?>"
                                    data-reporter="<?php echo htmlspecialchars($reporter_name); ?>">
                                    
                                    <td>
                                        <strong style="font-family: monospace;">
                                            <?php echo $report['report_id'] ?? 'REPORT-' . $report['id']; ?>
                                        </strong>
                                    </td>
                                    
                                    <td>
                                        <div style="font-weight: 500;"><?php echo $incident_type; ?></div>
                                        <div style="font-size: 0.875rem; color: var(--gray);">
                                            <?php 
                                            $location = $report['location'] ?? '';
                                            echo $location ? htmlspecialchars($location) : 'No location';
                                            ?>
                                        </div>
                                    </td>
                                    
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <i class="fas fa-circle"></i>
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <span class="priority-badge <?php echo $priority_class; ?>">
                                            <?php echo $priority_text; ?>
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <div style="font-weight: 500;"><?php echo $date; ?></div>
                                        <div style="font-size: 0.875rem; color: var(--gray);"><?php echo $time; ?></div>
                                    </td>
                                    
                                    <?php if ($is_admin || $is_counselor): ?>
                                        <td>
                                            <div style="font-weight: 500;"><?php echo $reporter_name; ?></div>
                                            <div style="font-size: 0.875rem; color: var(--gray);">
                                                <?php echo $report['anonymity_level'] === 'anonymous' ? 'Anonymous' : 'Identified'; ?>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div style="font-weight: 500;"><?php echo $assigned_to; ?></div>
                                            <?php if ($report['assigned_at']): ?>
                                                <div style="font-size: 0.875rem; color: var(--gray);">
                                                    <?php echo date('M d', strtotime($report['assigned_at'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view-report.php?id=<?php echo $report['id']; ?>" 
                                               class="btn btn-small" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if ($report['user_id'] == $_SESSION['user_id'] || $is_admin || $is_counselor): ?>
                                                <a href="update-report.php?id=<?php echo $report['id']; ?>" 
                                                   class="btn btn-small btn-secondary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($is_admin || $is_counselor): ?>
                                                <a href="assign-report.php?id=<?php echo $report['id']; ?>" 
                                                   class="btn btn-small btn-secondary" title="Assign Counselor">
                                                    <i class="fas fa-user-shield"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/dashboard-footer.php'; ?>

    <script>
        // Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const filterStatus = document.getElementById('filterStatus');
            const filterPriority = document.getElementById('filterPriority');
            const filterType = document.getElementById('filterType');
            const filterReporter = document.getElementById('filterReporter');
            const sortBy = document.getElementById('sortBy');
            const applyFilters = document.getElementById('applyFilters');
            const resetFilters = document.getElementById('resetFilters');
            const reportsTableBody = document.getElementById('reportsTableBody');
            
            if (!reportsTableBody) return;
            
            const reportRows = reportsTableBody.querySelectorAll('tr');
            
            function filterReports() {
                const statusValue = filterStatus.value;
                const priorityValue = filterPriority.value;
                const typeValue = filterType.value;
                const reporterValue = filterReporter ? filterReporter.value.toLowerCase() : '';
                const sortValue = sortBy.value;
                
                let visibleRows = [];
                let totalVisible = 0;
                
                reportRows.forEach(row => {
                    const rowStatus = row.dataset.status;
                    const rowType = row.dataset.type;
                    const rowPriority = row.dataset.priority;
                    const rowReporter = row.dataset.reporter.toLowerCase();
                    
                    // Apply filters
                    let isVisible = true;
                    
                    if (statusValue && rowStatus !== statusValue) {
                        isVisible = false;
                    }
                    
                    if (priorityValue && rowPriority !== priorityValue) {
                        isVisible = false;
                    }
                    
                    if (typeValue && rowType !== typeValue) {
                        isVisible = false;
                    }
                    
                    if (reporterValue && !rowReporter.includes(reporterValue)) {
                        isVisible = false;
                    }
                    
                    // Show/hide row
                    if (isVisible) {
                        row.style.display = '';
                        visibleRows.push({
                            element: row,
                            date: row.cells[4]?.textContent || '',
                            priority: rowPriority
                        });
                        totalVisible++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                // Apply sorting
                if (sortValue === 'newest') {
                    // Already sorted by newest (default)
                } else if (sortValue === 'oldest') {
                    // Reverse order for oldest
                    visibleRows.reverse().forEach(item => {
                        reportsTableBody.appendChild(item.element);
                    });
                } else if (sortValue === 'priority') {
                    // Sort by priority: urgent > high > medium > low
                    const priorityOrder = { urgent: 1, high: 2, medium: 3, low: 4 };
                    const sortedRows = visibleRows.sort((a, b) => priorityOrder[a.priority] - priorityOrder[b.priority]);
                    
                    sortedRows.forEach(item => {
                        reportsTableBody.appendChild(item.element);
                    });
                }
                
                // Update count in header
                const headerCount = document.querySelector('.reports-header h2 span');
                if (headerCount) {
                    headerCount.textContent = `(${totalVisible})`;
                }
            }
            
            function resetAllFilters() {
                filterStatus.value = '';
                filterPriority.value = '';
                filterType.value = '';
                if (filterReporter) filterReporter.value = '';
                sortBy.value = 'newest';
                
                reportRows.forEach(row => {
                    row.style.display = '';
                });
                
                // Reset count in header
                const headerCount = document.querySelector('.reports-header h2 span');
                if (headerCount) {
                    headerCount.textContent = '(<?php echo count($reports); ?>)';
                }
            }
            
            // Event listeners
            if (applyFilters) {
                applyFilters.addEventListener('click', filterReports);
            }
            
            if (resetFilters) {
                resetFilters.addEventListener('click', resetAllFilters);
            }
            
            // Enter key in reporter search
            if (filterReporter) {
                filterReporter.addEventListener('keyup', function(e) {
                    if (e.key === 'Enter') {
                        filterReports();
                    }
                });
            }
            
            // Auto-filter when changing sort
            if (sortBy) {
                sortBy.addEventListener('change', filterReports);
            }
            
            // Show success message if redirected from new report submission
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('submitted')) {
                showNotification('success', 'Report Submitted', 
                    'Your report has been submitted successfully. You can track its status here.');
                
                // Clean URL
                const cleanUrl = window.location.pathname;
                window.history.replaceState({}, document.title, cleanUrl);
            }
            
            if (urlParams.has('updated')) {
                showNotification('success', 'Report Updated', 
                    'Report has been updated successfully.');
                
                // Clean URL
                const cleanUrl = window.location.pathname;
                window.history.replaceState({}, document.title, cleanUrl);
            }
        });
        
        // Export functionality
        function exportReports(format = 'csv') {
            alert(`Exporting reports as ${format.toUpperCase()}...\n\nIn a real application, this would generate and download a file.`);
        }
        
        // Notification system
        function showNotification(type, title, message, duration = 5000) {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                border-radius: 8px;
                padding: 15px 20px;
                min-width: 300px;
                max-width: 400px;
                box-shadow: 0 5px 20px rgba(0,0,0,0.15);
                display: flex;
                align-items: center;
                gap: 12px;
                z-index: 9999;
                transform: translateX(120%);
                transition: transform 0.3s ease;
                border-left: 4px solid ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#0d9488'};
            `;
            
            notification.innerHTML = `
                <div style="font-size: 1.5rem; color: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#0d9488'}">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 600; margin-bottom: 4px;">${title}</div>
                    <div style="font-size: 0.875rem; color: #64748b;">${message}</div>
                </div>
                <button onclick="this.parentElement.style.transform='translateX(120%)'; setTimeout(()=>this.parentElement.remove(),300)" 
                        style="background: none; border: none; font-size: 1rem; color: #94a3b8; cursor: pointer; padding: 4px;">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            document.body.appendChild(notification);
            
            // Show with animation
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 10);
            
            // Auto-remove
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.transform = 'translateX(120%)';
                    setTimeout(() => notification.remove(), 300);
                }
            }, duration);
        }
    </script>
</body>
</html>