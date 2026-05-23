<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
$user_id = $user['id'];

// Get filter parameters
$status = $_GET['status'] ?? 'all';
$priority = $_GET['priority'] ?? 'all';
$date_range = $_GET['date_range'] ?? 'all';

// Base query
$query = "SELECT r.id, r.report_id, r.incident_type, r.status, r.priority, 
                 r.created_at, r.assigned_to, r.assignment_notes,
                 ca.assigned_at, ca.assignment_reason,
                 u.first_name, u.last_name, u.email,
                 (SELECT COUNT(*) FROM report_comments rc WHERE rc.report_id = r.id AND rc.is_system_note = 0) as comment_count
          FROM reports r
          INNER JOIN counselor_assignments ca ON r.id = ca.report_id
          LEFT JOIN users u ON r.user_id = u.id
          WHERE ca.counselor_id = :user_id";

// Apply filters
if ($status !== 'all') {
    $query .= " AND r.status = :status";
}
if ($priority !== 'all') {
    $query .= " AND r.priority = :priority";
}
if ($date_range !== 'all') {
    $date_filter = '';
    switch ($date_range) {
        case 'today':
            $date_filter = "DATE(ca.assigned_at) = CURDATE()";
            break;
        case 'week':
            $date_filter = "ca.assigned_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $date_filter = "ca.assigned_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            break;
    }
    if ($date_filter) {
        $query .= " AND " . $date_filter;
    }
}

$query .= " ORDER BY r.priority DESC, ca.assigned_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
if ($status !== 'all') {
    $stmt->bindParam(':status', $status);
}
if ($priority !== 'all') {
    $stmt->bindParam(':priority', $priority);
}
$stmt->execute();
$reports = $stmt->fetchAll();

// Statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN r.status IN ('submitted', 'under_review') THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN r.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN r.status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as completed
    FROM reports r
    INNER JOIN counselor_assignments ca ON r.id = ca.report_id
    WHERE ca.counselor_id = :user_id";

$stats_stmt = $db->prepare($stats_query);
$stats_stmt->bindParam(':user_id', $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
            width: 100%;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1rem;
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .filters {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .report-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-action-small {
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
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
                <h1><i class="fas fa-tasks"></i> My Reports</h1>
                <p>Manage your assigned cases</p>
            </div>
            
            <!-- Statistics -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--primary);"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Cases</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--warning);"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--secondary);"><?php echo $stats['in_progress']; ?></div>
                    <div class="stat-label">In Progress</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--success);"><?php echo $stats['completed']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filters">
                <form method="GET" class="filter-form">
                    <div>
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="submitted" <?php echo $status === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                            <option value="under_review" <?php echo $status === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                            <option value="in_progress" <?php echo $status === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo $status === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Priority</label>
                        <select name="priority" class="form-control">
                            <option value="all" <?php echo $priority === 'all' ? 'selected' : ''; ?>>All Priorities</option>
                            <option value="low" <?php echo $priority === 'low' ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo $priority === 'medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo $priority === 'high' ? 'selected' : ''; ?>>High</option>
                            <option value="urgent" <?php echo $priority === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                    
                    <div>
                        <label>Date Range</label>
                        <select name="date_range" class="form-control">
                            <option value="all" <?php echo $date_range === 'all' ? 'selected' : ''; ?>>All Time</option>
                            <option value="today" <?php echo $date_range === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="week" <?php echo $date_range === 'week' ? 'selected' : ''; ?>>Last 7 Days</option>
                            <option value="month" <?php echo $date_range === 'month' ? 'selected' : ''; ?>>Last 30 Days</option>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="my-reports.php" class="btn">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Reports List -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-list"></i> Cases List
                    </h2>
                    <div>
                        <span class="badge"><?php echo count($reports); ?> reports</span>
                    </div>
                </div>
                
                <?php if (count($reports) > 0): ?>
                <div class="reports-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Report ID</th>
                                <th>Incident Type</th>
                                <th>Reporter</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Assigned Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): 
                                $reporter_name = $report['first_name'] ? 
                                    $report['first_name'] . ' ' . $report['last_name'] : 
                                    ($report['email'] ?: 'Anonymous');
                                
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
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($report['report_id']); ?></strong>
                                    <?php if ($report['comment_count'] > 0): ?>
                                        <br>
                                        <small style="color: var(--primary);">
                                            <i class="fas fa-comment"></i> <?php echo $report['comment_count']; ?> comments
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($report['incident_type']); ?></td>
                                <td><?php echo htmlspecialchars($reporter_name); ?></td>
                                <td>
                                    <span class="priority-badge <?php echo $priority_class; ?>">
                                        <?php echo ucfirst($report['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo ucfirst($report['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($report['assigned_at'])); ?></td>
                                <td>
                                    <div class="report-actions">
                                        <a href="report-details.php?id=<?php echo $report['id']; ?>" 
                                           class="btn-action-small btn-primary" target="_blank">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="review-report.php?id=<?php echo $report['id']; ?>" 
                                           class="btn-action-small btn-warning">
                                            <i class="fas fa-edit"></i> Review
                                        </a>
                                        <a href="update-status.php?id=<?php echo $report['id']; ?>" 
                                           class="btn-action-small btn-secondary">
                                            <i class="fas fa-sync"></i> Update
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: var(--gray); margin-bottom: 1rem;"></i>
                    <h3>No Reports Found</h3>
                    <p>No reports match your current filters.</p>
                    <a href="available-reports.php" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-search"></i> Find Available Reports
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>