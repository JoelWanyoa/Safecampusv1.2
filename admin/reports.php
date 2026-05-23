<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$where = [];
$params = [];

if ($status_filter && $status_filter !== 'all') {
    $where[] = "r.status = ?";
    $params[] = $status_filter;
}

if ($type_filter && $type_filter !== 'all') {
    $where[] = "r.incident_type = ?";
    $params[] = $type_filter;
}

if ($priority_filter && $priority_filter !== 'all') {
    $where[] = "r.`priority` = ?";
    $params[] = $priority_filter;
}

if ($date_from) {
    $where[] = "DATE(r.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where[] = "DATE(r.created_at) <= ?";
    $params[] = $date_to;
}

if ($search_query) {
    $where[] = "(r.report_id LIKE ? OR r.incident_description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_term = "%" . $search_query . "%";
    $params = array_merge($params, array_fill(0, 5, $search_term));
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM reports r 
              LEFT JOIN users u ON r.user_id = u.id 
              $where_sql";
$stmt = $db->prepare($count_sql);
$stmt->execute($params);
$total_reports = $stmt->fetch()['total'];
$total_pages = ceil($total_reports / $limit);

// Get reports
$reports_sql = "SELECT r.*, u.first_name, u.last_name, u.email, u.phone,
                c.first_name as counselor_first, c.last_name as counselor_last,
                c.email as counselor_email
                FROM reports r
                LEFT JOIN users u ON r.user_id = u.id
                LEFT JOIN users c ON r.assigned_to = c.id
                $where_sql
                ORDER BY 
                    CASE r.`priority` 
                        WHEN 'high' THEN 1
                        WHEN 'medium' THEN 2
                        WHEN 'low' THEN 3
                        ELSE 4
                    END,
                    r.created_at DESC
                LIMIT ? OFFSET ?";


$stmt = executeQueryWithLimit($db, $reports_sql, $params, $limit, $offset);
$reports = $stmt->fetchAll();

// Get unique incident types for filter
$types = $db->query("SELECT DISTINCT incident_type FROM reports WHERE incident_type IS NOT NULL ORDER BY incident_type")->fetchAll();

// Get counts for dashboard stats
$stats_sql = "
    SELECT 
        COUNT(*) as `total`,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as `submitted`,
        SUM(CASE WHEN status = 'under_review' THEN 1 ELSE 0 END) as `under_review`,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as `in_progress`,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as `resolved`,
        SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as `closed`,
        SUM(CASE WHEN `priority` = 'high' THEN 1 ELSE 0 END) as `high_priority`,
        SUM(CASE WHEN `priority` = 'medium' THEN 1 ELSE 0 END) as `medium_priority`,
        SUM(CASE WHEN `priority` = 'low' THEN 1 ELSE 0 END) as `low_priority`
    FROM reports
";
$stats_stmt = $db->query($stats_sql);
$stats = $stats_stmt->fetch();

// Get recent activity
$activity_sql = "SELECT * FROM report_activity_log ORDER BY created_at DESC LIMIT 10";
$activities = $db->query($activity_sql)->fetchAll();

// Update report status via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $report_id = $_POST['report_id'];
    $new_status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    
    // Check if user is admin or assigned to this report
    $check_sql = "SELECT assigned_to FROM reports WHERE id = ?";
    $check_stmt = $db->prepare($check_sql);
    $check_stmt->execute([$report_id]);
    $report = $check_stmt->fetch();
    
    // Update report status
    $stmt = $db->prepare("UPDATE reports SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $report_id]);
    
    // Log the action
    $log_sql = "INSERT INTO report_activity_log (report_id, user_id, action, details) VALUES (?, ?, ?, ?)";
    $log_stmt = $db->prepare($log_sql);
    $log_stmt->execute([
        $report_id,
        $user['id'],
        'status_update',
        "Status changed to: " . ucfirst(str_replace('_', ' ', $new_status)) . ($notes ? "\nNotes: " . $notes : "")
    ]);
    
    // If AJAX request, return JSON
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        exit();
    } else {
        // Redirect with success message
        header("Location: reports.php?updated=1&updated_id=" . $report_id);
        exit();
    }
}

// Bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_reports = $_POST['selected_reports'] ?? [];
    
    if (!empty($selected_reports)) {
        $placeholders = implode(',', array_fill(0, count($selected_reports), '?'));
        
        switch($bulk_action) {
            case 'assign':
                $assigned_to = $_POST['assigned_to'] ?? null;
                if ($assigned_to) {
                    $stmt = $db->prepare("UPDATE reports SET assigned_to = ?, updated_at = NOW() WHERE id IN ($placeholders)");
                    $params = array_merge([$assigned_to], $selected_reports);
                    $stmt->execute($params);
                    
                    // Log bulk assignment
                    foreach($selected_reports as $report_id) {
                        $db->prepare("INSERT INTO report_activity_log (report_id, user_id, action, details) VALUES (?, ?, ?, ?)")
                            ->execute([$report_id, $user['id'], 'bulk_assignment', "Bulk assigned to user ID: $assigned_to"]);
                    }
                    
                    $bulk_success = count($selected_reports) . " reports assigned successfully";
                }
                break;
                
            case 'update_status':
                $new_status = $_POST['bulk_status'] ?? '';
                if ($new_status) {
                    $stmt = $db->prepare("UPDATE reports SET status = ?, updated_at = NOW() WHERE id IN ($placeholders)");
                    $params = array_merge([$new_status], $selected_reports);
                    $stmt->execute($params);
                    
                    // Log bulk status update
                    foreach($selected_reports as $report_id) {
                        $db->prepare("INSERT INTO report_activity_log (report_id, user_id, action, details) VALUES (?, ?, ?, ?)")
                            ->execute([$report_id, $user['id'], 'bulk_status_update', "Bulk status changed to: " . ucfirst(str_replace('_', ' ', $new_status))]);
                    }
                    
                    $bulk_success = count($selected_reports) . " reports status updated successfully";
                }
                break;
                
            case 'delete':
                // Soft delete - update status to archived
                $stmt = $db->prepare("UPDATE reports SET status = 'archived', updated_at = NOW() WHERE id IN ($placeholders)");
                $stmt->execute($selected_reports);
                
                // Log bulk deletion
                foreach($selected_reports as $report_id) {
                    $db->prepare("INSERT INTO report_activity_log (report_id, user_id, action, details) VALUES (?, ?, ?, ?)")
                        ->execute([$report_id, $user['id'], 'bulk_archive', "Report archived via bulk action"]);
                }
                
                $bulk_success = count($selected_reports) . " reports archived successfully";
                break;
                
            case 'export':
                // Handle export separately
                break;
        }
        
        if (isset($bulk_success)) {
            header("Location: reports.php?bulk_success=" . urlencode($bulk_success));
            exit();
        }
    }
}

// Get counselors for assignment dropdown
$counselors_sql = "SELECT id, first_name, last_name, email FROM users WHERE role IN ('counselor', 'admin') AND status = 'active' ORDER BY first_name";
$counselors = $db->query($counselors_sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Management | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.total { border-top: 4px solid var(--primary); }
        .stat-card.submitted { border-top: 4px solid #3b82f6; }
        .stat-card.review { border-top: 4px solid #f59e0b; }
        .stat-card.progress { border-top: 4px solid #8b5cf6; }
        .stat-card.resolved { border-top: 4px solid #10b981; }
        .stat-card.closed { border-top: 4px solid #6b7280; }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin: 0.5rem 0;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .priority-high { background: #fee2e2; color: #dc2626; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-low { background: #d1fae5; color: #065f46; }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-submitted { background: #dbeafe; color: #1e40af; }
        .status-review { background: #fef3c7; color: #92400e; }
        .status-progress { background: #e0e7ff; color: #4f46e5; }
        .status-resolved { background: #d1fae5; color: #065f46; }
        .status-closed { background: #f3f4f6; color: #374151; }
        .status-archived { background: #f5f5f5; color: #737373; }
        
        .filters-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-weight: 500;
            color: var(--dark);
            font-size: 0.9rem;
        }
        
        .filter-select, .filter-input {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-family: inherit;
        }
        
        .filter-actions {
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-filter {
            padding: 0.5rem 1.5rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .btn-reset {
            padding: 0.5rem 1.5rem;
            background: white;
            color: var(--dark);
            border: 1px solid #d1d5db;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .search-box {
            flex: 1;
            max-width: 400px;
        }
        
        .search-input {
            width: 100%;
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-family: inherit;
        }
        
        .reports-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .reports-table th,
        .reports-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .reports-table th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
            position: sticky;
            top: 0;
        }
        
        .reports-table tr:hover {
            background: #f9fafb;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 0.35rem 0.75rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .btn-view { background: var(--primary); color: white; }
        .btn-edit { background: var(--warning); color: white; }
        .btn-assign { background: var(--secondary); color: white; }
        .btn-notes { background: #8b5cf6; color: white; }
        .btn-delete { background: var(--danger); color: white; }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s ease;
        }
        
        .page-link:hover,
        .page-link.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .export-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .btn-export {
            padding: 0.5rem 1.5rem;
            background: var(--success);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .bulk-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .bulk-select {
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: white;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        
        .dashboard-header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .dashboard-header h1 {
            margin-bottom: 0.5rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
        }
        
        .btn-refresh {
            padding: 0.5rem 1rem;
            background: white;
            color: var(--dark);
            border: 1px solid #d1d5db;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recent-activity {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-top: 2rem;
            box-shadow: var(--shadow);
        }
        
        .activity-item {
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            color: var(--primary);
            font-size: 0.9rem;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .activity-time {
            font-size: 0.8rem;
            color: var(--gray);
        }
        
        .report-id {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary);
            background: rgba(13, 148, 136, 0.1);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .reporter-info {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
        
        .quick-stats {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .quick-stat {
            background: var(--light);
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.85rem;
        }
        
        .quick-stat.high { color: var(--danger); font-weight: 600; }
        .quick-stat.medium { color: var(--warning); font-weight: 600; }
        .quick-stat.low { color: var(--success); font-weight: 600; }
        
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .bulk-actions {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Reports Management -->
    <section class="dashboard-content">
        <div class="container">
            <!-- Success Messages -->
            <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Report status updated successfully!
                <?php if (isset($_GET['updated_id'])): ?>
                <span class="report-id">ID: <?php echo htmlspecialchars($_GET['updated_id']); ?></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['bulk_success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars(urldecode($_GET['bulk_success'])); ?>
            </div>
            <?php endif; ?>
            
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <div>
                    <h1><i class="fas fa-flag"></i> Report Management</h1>
                    <p>Total <?php echo $total_reports; ?> reports • <?php echo $stats['high_priority'] ?? 0; ?> high priority • <?php echo $stats['in_progress'] ?? 0; ?> in progress</p>
                </div>
                <div class="header-actions">
                    <a href="reports.php" class="btn-refresh">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </a>
                    <a href="new-report.php" class="btn-export">
                        <i class="fas fa-plus"></i> New Report
                    </a>
                </div>
            </div>
            
            <!-- Stats Dashboard -->
            <div class="dashboard-stats">
                <div class="stat-card total">
                    <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
                <div class="stat-card submitted">
                    <div class="stat-number"><?php echo $stats['submitted'] ?? 0; ?></div>
                    <div class="stat-label">Submitted</div>
                </div>
                <div class="stat-card review">
                    <div class="stat-number"><?php echo $stats['under_review'] ?? 0; ?></div>
                    <div class="stat-label">Under Review</div>
                </div>
                <div class="stat-card progress">
                    <div class="stat-number"><?php echo $stats['in_progress'] ?? 0; ?></div>
                    <div class="stat-label">In Progress</div>
                </div>
                <div class="stat-card resolved">
                    <div class="stat-number"><?php echo $stats['resolved'] ?? 0; ?></div>
                    <div class="stat-label">Resolved</div>
                </div>
                <div class="stat-card closed">
                    <div class="stat-number"><?php echo $stats['closed'] ?? 0; ?></div>
                    <div class="stat-label">Closed</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters-section">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="status">Status</label>
                            <select name="status" id="status" class="filter-select">
                                <option value="all">All Statuses</option>
                                <option value="submitted" <?php echo $status_filter === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                                <option value="under_review" <?php echo $status_filter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                <option value="archived" <?php echo $status_filter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="type">Incident Type</label>
                            <select name="type" id="type" class="filter-select">
                                <option value="all">All Types</option>
                                <?php foreach ($types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type['incident_type']); ?>"
                                    <?php echo $type_filter === $type['incident_type'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type['incident_type']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="priority">Priority</label>
                            <select name="priority" id="priority" class="filter-select">
                                <option value="all">All Priorities</option>
                                <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                                <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_from">Date From</label>
                            <input type="date" name="date_from" id="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>" 
                                   class="filter-input">
                        </div>
                        
                        <div class="filter-group">
                            <label for="date_to">Date To</label>
                            <input type="date" name="date_to" id="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>" 
                                   class="filter-input">
                        </div>
                    </div>
                    
                    <div class="filter-actions">
                        <div class="search-box">
                            <input type="text" name="search" id="search" 
                                   placeholder="Search reports, reporters..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>"
                                   class="search-input">
                        </div>
                        <div>
                            <a href="reports.php" class="btn-reset">Reset</a>
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Bulk Actions & Export -->
            <div class="export-section">
                <div class="bulk-actions">
                    <form method="POST" action="" id="bulkForm">
                        <input type="hidden" name="bulk_action" id="bulkAction">
                        <div style="display: flex; gap: 0.5rem;">
                            <select id="bulkSelect" class="bulk-select" onchange="handleBulkAction()">
                                <option value="">Bulk Actions</option>
                                <option value="update_status">Update Status</option>
                                <option value="assign">Assign to Counselor</option>
                                <option value="export">Export Selected</option>
                                <option value="delete">Archive Selected</option>
                            </select>
                            <button type="button" class="btn-filter" onclick="submitBulkAction()" style="display: none;" id="bulkSubmit">
                                Apply
                            </button>
                        </div>
                        <div id="bulkOptions" style="display: none; margin-top: 0.5rem;">
                            <!-- Dynamic options will appear here -->
                        </div>
                        <input type="hidden" name="selected_reports[]" id="selectedReports">
                    </form>
                </div>
                <div>
                    <a href="export-reports.php?<?php echo http_build_query($_GET); ?>" 
                       class="btn-export" target="_blank">
                        <i class="fas fa-download"></i> Export All to CSV
                    </a>
                </div>
            </div>
            
            <!-- Reports Table -->
            <div class="dashboard-card">
                <?php if (empty($reports)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No reports found</h3>
                    <p>No reports match your current filters. Try adjusting your search criteria.</p>
                </div>
                <?php else: ?>
                <table class="reports-table">
                    <thead>
                        <tr>
                            <th style="width: 30px;">
                                <input type="checkbox" id="selectAll">
                            </th>
                            <th>Report ID</th>
                            <th>Incident Type</th>
                            <th>Reporter</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reports as $report): 
                        // Safely handle status (might be null)
                        $status_value = $report['status'] ?? '';
                        $status_class = 'status-' . str_replace('_', '-', $status_value);
                        
                        // Safely handle priority (might be null)
                        $priority_value = $report['priority'] ?? 'medium';
                        $priority_class = 'priority-' . strtolower($priority_value);
                    ?>
                        <tr>
                            <td>
                                <input type="checkbox" class="report-checkbox" value="<?php echo $report['id']; ?>">
                            </td>
                            <td>
                                <span class="report-id"><?php echo htmlspecialchars($report['report_id'] ?? 'N/A'); ?></span>
                            </td>
                            <td>
                                <?php 
                                $incident_type = $report['incident_type'] ?? null;
                                if ($incident_type) {
                                    echo htmlspecialchars(ucfirst(str_replace('_', ' ', $incident_type)));
                                } else {
                                    echo '<span style="color: var(--gray); font-style: italic;">Not specified</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <div>
                                    <?php 
                                    $reporter_name = trim(($report['first_name'] ?? '') . ' ' . ($report['last_name'] ?? ''));
                                    if ($reporter_name): 
                                    ?>
                                        <?php echo htmlspecialchars($reporter_name); ?>
                                        <?php if ($report['anonymous'] ?? 0): ?>
                                            <span class="status-badge" style="background: #f3f4f6; color: #6b7280; font-size: 0.7rem; padding: 0.15rem 0.4rem;">
                                                <i class="fas fa-user-secret"></i> Anonymous
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-style: italic;">Anonymous</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($report['email']): ?>
                                <div class="reporter-info">
                                    <?php echo htmlspecialchars($report['email']); ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="priority-badge <?php echo $priority_class; ?>">
                                    <?php echo htmlspecialchars(ucfirst($report['priority'] ?? 'Medium')); ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="status-form" data-report-id="<?php echo $report['id']; ?>">
                                    <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                    <select name="status" class="status-select" 
                                            onchange="updateStatus(this, <?php echo $report['id']; ?>)">
                                        <option value="submitted" <?php echo ($report['status'] ?? '') === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                                        <option value="under_review" <?php echo ($report['status'] ?? '') === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                        <option value="in_progress" <?php echo ($report['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="resolved" <?php echo ($report['status'] ?? '') === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                        <option value="closed" <?php echo ($report['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                        <option value="archived" <?php echo ($report['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archived</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td>
                                <?php if ($report['counselor_first']): ?>
                                    <div>
                                        <?php echo htmlspecialchars($report['counselor_first'] . ' ' . $report['counselor_last']); ?>
                                    </div>
                                    <div class="reporter-info">
                                        <?php echo htmlspecialchars($report['counselor_email'] ?? ''); ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--gray); font-style: italic;">Not Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo date('M d, Y', strtotime($report['created_at'])); ?><br>
                                <small style="color: var(--gray);"><?php echo date('g:i A', strtotime($report['created_at'])); ?></small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="../report-details.php?id=<?php echo $report['id']; ?>" 
                                       class="action-btn btn-view" target="_blank" title="View Details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="../counselor/report-details.php?id=<?php echo $report['id']; ?>" 
                                       class="action-btn" style="background: var(--warning); color: white;" title="Handle Case">
                                        <i class="fas fa-briefcase-medical"></i> Handle
                                    </a>
                                    <a href="edit-report.php?id=<?php echo $report['id']; ?>" 
                                       class="action-btn btn-edit" title="Edit Report">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="assign-reports.php?id=<?php echo $report['id']; ?>" 
                                       class="action-btn btn-assign" title="Assign Counselor">
                                        <i class="fas fa-user-plus"></i> Assign
                                    </a>
                                    <button class="action-btn btn-notes" onclick="showNotesModal(<?php echo $report['id']; ?>)" title="Add Notes">
                                        <i class="fas fa-sticky-note"></i> Notes
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                       class="page-link">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                       class="page-link">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                    
                    <div style="margin-left: 1rem; font-size: 0.9rem; color: var(--gray);">
                        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Quick Stats -->
                <div class="quick-stats">
                    <div class="quick-stat high">
                        <i class="fas fa-exclamation-circle"></i> 
                        <?php 
                        $high_count = array_reduce($reports, function($carry, $report) {
                            return $carry + (($report['priority'] ?? '') === 'high' ? 1 : 0);
                        }, 0);
                        
                        echo $high_count; ?> High Priority
                    </div>
                    <div class="quick-stat medium">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <?php 
                        $medium_count = array_reduce($reports, function($carry, $report) {
                            return $carry + (($report['priority'] ?? '') === 'medium' ? 1 : 0);
                        }, 0);
                        
                        echo $medium_count; ?> Medium Priority
                    </div>
                    <div class="quick-stat low">
                        <i class="fas fa-check-circle"></i> 
                        <?php 
                        $low_count = array_reduce($reports, function($carry, $report) {
                            return $carry + (($report['priority'] ?? '') === 'low' ? 1 : 0);
                        }, 0);

                        echo $low_count; ?> Low Priority
                    </div>
                </div>
                
                <?php endif; ?>
            </div>
            
            <!-- Recent Activity -->
            <div class="recent-activity">
                <h3><i class="fas fa-history"></i> Recent Activity</h3>
                <?php if (empty($activities)): ?>
                    <p style="color: var(--gray); text-align: center; padding: 1rem;">No recent activity</p>
                <?php else: ?>
                    <?php foreach ($activities as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">
                                <?php 
                                $action = ucfirst(str_replace('_', ' ', $activity['action']));
                                echo $action . " - Report ID: " . ($activity['report_id'] ?? 'N/A');
                                ?>
                            </div>
                            <div class="activity-time">
                                <?php echo date('M d, Y g:i A', strtotime($activity['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Notes Modal -->
    <div class="modal-overlay" id="notesModal" style="display: none;">
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-sticky-note"></i> Add Notes</h3>
                <button class="modal-close" onclick="closeNotesModal()">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="notesReportId">
                <div class="form-group">
                    <label for="notesText">Notes</label>
                    <textarea id="notesText" rows="4" placeholder="Enter notes about this report..." class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeNotesModal()">Cancel</button>
                <button class="btn btn-primary" onclick="saveNotes()">Save Notes</button>
            </div>
        </div>
    </div>

    <!-- Toast Notification Container -->
    <div id="toastContainer"></div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Toast Notification System
        function showNotification(type, title, message, duration = 5000) {
            const toastContainer = document.getElementById('toastContainer');
            
            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            toast.innerHTML = `
                <div class="toast-icon">
                    ${type === 'success' ? '<i class="fas fa-check-circle"></i>' : 
                      type === 'error' ? '<i class="fas fa-exclamation-circle"></i>' : 
                      '<i class="fas fa-info-circle"></i>'}
                </div>
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            toastContainer.appendChild(toast);
            
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.classList.remove('show');
                    setTimeout(() => {
                        if (toast.parentElement) {
                            toast.remove();
                        }
                    }, 300);
                }
            }, duration);
        }

        // Select All functionality
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.report-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        // Bulk Actions
        function handleBulkAction() {
            const bulkSelect = document.getElementById('bulkSelect');
            const bulkOptions = document.getElementById('bulkOptions');
            const bulkSubmit = document.getElementById('bulkSubmit');
            const selectedAction = bulkSelect.value;
            
            bulkOptions.innerHTML = '';
            bulkSubmit.style.display = 'none';
            
            if (!selectedAction) return;
            
            let optionsHtml = '';
            switch(selectedAction) {
                case 'update_status':
                    optionsHtml = `
                        <select name="bulk_status" class="bulk-select" style="width: 200px;">
                            <option value="">Select Status</option>
                            <option value="submitted">Submitted</option>
                            <option value="under_review">Under Review</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                            <option value="archived">Archived</option>
                        </select>
                    `;
                    break;
                    
                case 'assign':
                    optionsHtml = `
                        <select name="assigned_to" class="bulk-select" style="width: 250px;">
                            <option value="">Select Counselor</option>
                            <?php foreach ($counselors as $counselor): ?>
                            <option value="<?php echo $counselor['id']; ?>">
                                <?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    `;
                    break;
                    
                case 'export':
                    optionsHtml = '<span style="color: var(--gray);">Selected reports will be exported as CSV</span>';
                    break;
                    
                case 'delete':
                    optionsHtml = '<span style="color: var(--danger);">Selected reports will be archived</span>';
                    break;
            }
            
            bulkOptions.innerHTML = optionsHtml;
            bulkOptions.style.display = 'block';
            bulkSubmit.style.display = 'inline-block';
        }

        function submitBulkAction() {
            const selectedReports = [];
            document.querySelectorAll('.report-checkbox:checked').forEach(checkbox => {
                selectedReports.push(checkbox.value);
            });
            
            if (selectedReports.length === 0) {
                showNotification('error', 'No Reports Selected', 'Please select at least one report to perform bulk action.');
                return;
            }
            
            const bulkForm = document.getElementById('bulkForm');
            const selectedReportsInput = document.getElementById('selectedReports');
            selectedReportsInput.value = JSON.stringify(selectedReports);
            bulkForm.submit();
        }

        // Status Update with AJAX
        function updateStatus(selectElement, reportId) {
            const status = selectElement.value;
            const form = selectElement.closest('form');
            
            // Show loading state
            const originalValue = selectElement.value;
            selectElement.style.cursor = 'wait';
            selectElement.disabled = true;
            
            // Create notes prompt
            const notes = prompt('Add notes about this status change (optional):');
            
            // Prepare form data
            const formData = new FormData(form);
            if (notes !== null) {
                formData.append('notes', notes);
            }
            
            // Send AJAX request
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', 'Status Updated', 
                        `Report status updated to ${status.replace('_', ' ')} successfully.`);
                    
                    // Update status badge color
                    const row = selectElement.closest('tr');
                    const statusCell = row.querySelector('td:nth-child(6)');
                    statusCell.innerHTML = `
                        <span class="status-badge status-${status.replace('_', '-')}">
                            ${status.replace('_', ' ').toUpperCase()}
                        </span>
                    `;
                } else {
                    showNotification('error', 'Update Failed', data.message || 'Failed to update status.');
                    selectElement.value = originalValue;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('error', 'Network Error', 'Failed to update status. Please try again.');
                selectElement.value = originalValue;
            })
            .finally(() => {
                selectElement.style.cursor = '';
                selectElement.disabled = false;
            });
        }

        // Notes Modal
        function showNotesModal(reportId) {
            document.getElementById('notesReportId').value = reportId;
            document.getElementById('notesModal').style.display = 'flex';
        }

        function closeNotesModal() {
            document.getElementById('notesModal').style.display = 'none';
            document.getElementById('notesText').value = '';
        }

        function saveNotes() {
            const reportId = document.getElementById('notesReportId').value;
            const notes = document.getElementById('notesText').value;
            
            if (!notes.trim()) {
                showNotification('error', 'Validation Error', 'Please enter notes before saving.');
                return;
            }
            
            // Send AJAX request to save notes
            fetch('api/save_notes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    report_id: reportId,
                    notes: notes,
                    user_id: <?php echo $user['id']; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('success', 'Notes Saved', 'Notes have been saved successfully.');
                    closeNotesModal();
                } else {
                    showNotification('error', 'Save Failed', data.message || 'Failed to save notes.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('error', 'Network Error', 'Failed to save notes. Please try again.');
            });
        }

        // Auto-refresh page every 5 minutes if there are high priority reports
        <?php if ($stats['high_priority'] > 0): ?>
        setInterval(() => {
            showNotification('info', 'Auto-refresh', 'Page refreshed to show latest reports.', 3000);
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }, 300000); // 5 minutes
        <?php endif; ?>

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            // Ctrl+F to focus search
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('search').focus();
            }
            
            // Ctrl+A to select all
            if (e.ctrlKey && e.key === 'a') {
                e.preventDefault();
                document.getElementById('selectAll').click();
            }
            
            // Escape to close modal
            if (e.key === 'Escape') {
                closeNotesModal();
            }
        });

        // Show welcome notification
        window.addEventListener('load', () => {
            setTimeout(() => {
                <?php if ($total_reports > 0): ?>
                showNotification('info', 'Welcome Admin', 
                    `You have ${<?php echo $total_reports; ?>} reports to manage. ${<?php echo $stats['high_priority'] ?? 0; ?>} require urgent attention.`, 6000);
                <?php endif; ?>
            }, 1000);
        });
    </script>
</body>
</html>