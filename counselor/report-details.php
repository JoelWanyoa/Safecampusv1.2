<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Check if user is logged in (admin or regular user)
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get report ID from URL
$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$report_id) {
    header('Location: ../dashboard.php');
    exit();
}

// Get current user
$current_user = getCurrentUser($db);
$is_admin = $current_user['role'] === 'admin' || $current_user['role'] === 'counselor';

// Fetch report details with user and counselor information
$sql = "SELECT r.*, 
               u.first_name as reporter_first, u.last_name as reporter_last, 
               u.email as reporter_email, u.phone as reporter_phone,
               c.first_name as counselor_first, c.last_name as counselor_last,
               c.email as counselor_email
        FROM reports r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN users c ON r.assigned_to = c.id
        WHERE r.id = ?";

$stmt = $db->prepare($sql);
$stmt->execute([$report_id]);
$report = $stmt->fetch();

// Check if report exists
if (!$report) {
    header('Location: ../dashboard.php?error=report_not_found');
    exit();
}

// Check permission - users can only view their own reports unless they're admin/counselor
if (!$is_admin && $report['user_id'] != $current_user['id']) {
    header('Location: ../dashboard.php?error=unauthorized');
    exit();
}

// Fetch evidence files if any
$evidence_sql = "SELECT * FROM report_evidence WHERE report_id = ? ORDER BY created_at DESC";
$evidence_stmt = $db->prepare($evidence_sql);
$evidence_stmt->execute([$report_id]);
$evidence_files = $evidence_stmt->fetchAll();

// Fetch appointments associated with this report
$appointments_sql = "SELECT a.*, u.first_name as counselor_first_name, u.last_name as counselor_last_name 
                     FROM appointments a 
                     LEFT JOIN users u ON a.counselor_id = u.id 
                     WHERE a.report_id = ? AND a.status IN ('scheduled', 'confirmed') 
                     ORDER BY a.appointment_date ASC, a.start_time ASC";
$appointments_stmt = $db->prepare($appointments_sql);
$appointments_stmt->execute([$report_id]);
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch activity log for this report
$activity_sql = "SELECT l.*, u.first_name, u.last_name 
                 FROM report_activity_log l
                 LEFT JOIN users u ON l.user_id = u.id
                 WHERE l.report_id = ?
                 ORDER BY l.created_at DESC";
$activity_stmt = $db->prepare($activity_sql);
$activity_stmt->execute([$report_id]);
$activities = $activity_stmt->fetchAll();

// Handle status update (for admin/counselor only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin) {
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['status'];
        $notes = $_POST['notes'] ?? '';
        
        // Update report status
        $update_sql = "UPDATE reports SET status = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = $db->prepare($update_sql);
        $update_stmt->execute([$new_status, $report_id]);
        
        // Log the activity
        $log_sql = "INSERT INTO report_activity_log (report_id, user_id, action, details) VALUES (?, ?, ?, ?)";
        $log_stmt = $db->prepare($log_sql);
        $log_stmt->execute([
            $report_id,
            $current_user['id'],
            'status_update',
            "Status changed to: $new_status" . ($notes ? "\nNotes: $notes" : "")
        ]);
        
        // Refresh report data
        $stmt->execute([$report_id]);
        $report = $stmt->fetch();
        
        $success_message = "Report status updated successfully!";
    }
    
    // Handle assignment update
    if (isset($_POST['assign_report']) && $current_user['role'] === 'admin') {
        $assigned_to = $_POST['assigned_to'] ?: null;
        
        // Update assignment
        $assign_sql = "UPDATE reports SET assigned_to = ?, updated_at = NOW() WHERE id = ?";
        $assign_stmt = $db->prepare($assign_sql);
        $assign_stmt->execute([$assigned_to, $report_id]);
        
        // Log the activity
        $log_sql = "INSERT INTO report_activity_log (report_id, user_id, action, details) VALUES (?, ?, ?, ?)";
        $log_stmt = $db->prepare($log_sql);
        
        if ($assigned_to) {
            $counselor_sql = "SELECT first_name, last_name FROM users WHERE id = ?";
            $counselor_stmt = $db->prepare($counselor_sql);
            $counselor_stmt->execute([$assigned_to]);
            $counselor = $counselor_stmt->fetch();
            
            $log_stmt->execute([
                $report_id,
                $current_user['id'],
                'assignment',
                "Report assigned to: {$counselor['first_name']} {$counselor['last_name']}"
            ]);
        } else {
            $log_stmt->execute([
                $report_id,
                $current_user['id'],
                'assignment',
                "Report unassigned"
            ]);
        }
        
        // Refresh report data
        $stmt->execute([$report_id]);
        $report = $stmt->fetch();
        
        $success_message = "Report assignment updated successfully!";
    }
}

// Fetch counselors for assignment dropdown
$counselors = [];
if ($is_admin) {
    $counselor_sql = "SELECT id, first_name, last_name, email FROM users WHERE role IN ('counselor', 'admin') AND status = 'active' ORDER BY first_name";
    $counselor_stmt = $db->query($counselor_sql);
    $counselors = $counselor_stmt->fetchAll();
}

// Function to get status badge class
function getStatusBadge($status) {
    if (!$status) {
        $status = 'submitted';
    }
    $classes = [
        'submitted' => 'status-submitted',
        'under_review' => 'status-review',
        'in_progress' => 'status-progress',
        'resolved' => 'status-resolved',
        'closed' => 'status-closed'
    ];
    return $classes[$status] ?? 'status-submitted';
}

// Function to get priority badge class
function getPriorityBadge($priority) {
    if (!$priority) {
        $priority = 'medium';
    }
    $classes = [
        'low' => 'priority-low',
        'medium' => 'priority-medium',
        'high' => 'priority-high'
    ];
    return $classes[$priority] ?? 'priority-medium';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Details #<?php echo htmlspecialchars($report['report_id'] ?? $report_id); ?> | SCDPS - Samburu TVC Edition</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .report-details-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .report-header {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .report-title h1 {
            margin: 0;
            font-size: 1.5rem;
            color: var(--dark);
        }
        
        .report-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .status-badge, .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-submitted { background: #e0f2fe; color: #0369a1; }
        .status-review { background: #fef3c7; color: #92400e; }
        .status-progress { background: #dbeafe; color: #1e40af; }
        .status-resolved { background: #d1fae5; color: #065f46; }
        .status-closed { background: #f3f4f6; color: #374151; }
        
        .priority-low { background: #d1fae5; color: #065f46; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-high { background: #fee2e2; color: #dc2626; }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .detail-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .detail-card h3 {
            margin-top: 0;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light);
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .info-group {
            margin-bottom: 1rem;
        }
        
        .info-label {
            font-weight: 500;
            color: var(--gray);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            color: var(--dark);
            font-size: 1rem;
        }
        
        .description-box {
            background: #f9fafb;
            padding: 1rem;
            border-radius: 6px;
            margin-top: 0.5rem;
            line-height: 1.6;
        }
        
        .actions-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .actions-section h3 {
            margin-top: 0;
            margin-bottom: 1rem;
        }
        
        .action-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .form-group label {
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .evidence-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .evidence-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .evidence-item {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 1rem;
            text-align: center;
            transition: transform 0.2s ease;
        }
        
        .evidence-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .evidence-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .evidence-name {
            font-size: 0.875rem;
            color: var(--dark);
            word-break: break-all;
        }
        
        .evidence-download {
            display: inline-block;
            margin-top: 0.5rem;
            color: var(--primary);
            font-size: 0.75rem;
            text-decoration: none;
        }
        
        .activity-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .activity-timeline {
            margin-top: 1rem;
            border-left: 2px solid var(--light);
            padding-left: 1.5rem;
        }
        
        .activity-item {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .activity-item::before {
            content: '';
            position: absolute;
            left: -1.65rem;
            top: 0.5rem;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--primary);
        }
        
        .activity-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .activity-user {
            font-weight: 500;
            color: var(--dark);
        }
        
        .activity-time {
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        .activity-action {
            color: var(--primary);
            font-weight: 500;
            margin-bottom: 0.25rem;
        }
        
        .activity-details {
            color: var(--dark);
            font-size: 0.875rem;
            line-height: 1.5;
        }
        
        .btn {
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: var(--light);
            color: var(--dark);
        }
        
        .btn-secondary:hover {
            background: #e5e7eb;
        }
        
        .form-select, .form-textarea {
            padding: 0.5rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-family: inherit;
            width: 100%;
        }
        
        .form-textarea {
            min-height: 80px;
            resize: vertical;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        @media (max-width: 768px) {
            .report-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .action-form {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php if ($is_admin): ?>
        <?php include 'includes/navbar.php'; ?>
    <?php else: ?>
        <?php include '../includes/user-navbar.php'; ?>
    <?php endif; ?>

    <div class="report-details-container">
        <!-- Back Link -->
        <a href="<?php echo $is_admin ? 'my-reports.php' : '../dashboard.php'; ?>" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Reports
        </a>
        
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>
        
        <!-- Report Header -->
        <div class="report-header">
            <div class="report-title">
                <h1>
                    <i class="fas fa-flag"></i>
                    Report #<?php echo htmlspecialchars($report['report_id'] ?? $report_id); ?>
                    - <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $report['incident_type']))); ?>
                </h1>
                <div class="report-meta">
                    <span>Submitted: <?php echo date('F j, Y \a\t g:i A', strtotime($report['created_at'])); ?></span>
                    <span class="status-badge <?php echo getStatusBadge($report['status']); ?>">
                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $report['status']))); ?>
                    </span>
                    <span class="priority-badge <?php echo getPriorityBadge($report['priority']); ?>">
                        <?php echo htmlspecialchars(ucfirst($report['priority'])); ?> Priority
                    </span>
                </div>
            </div>
            <div class="report-actions">
                <a href="../print-report.php?id=<?php echo $report_id; ?>" target="_blank" class="btn btn-secondary" style="margin-right: 5px;">
                    <i class="fas fa-print"></i> Print
                </a>
                <?php if ($is_admin): ?>
                <a href="edit-report.php?id=<?php echo $report_id; ?>" class="btn btn-secondary">
                    <i class="fas fa-edit"></i> Edit Report
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Main Details Grid -->
        <div class="details-grid">
            <!-- Incident Details -->
            <div class="detail-card">
                <h3><i class="fas fa-exclamation-triangle"></i> Incident Details</h3>
                <div class="info-group">
                    <div class="info-label">Incident Type</div>
                    <div class="info-value">
                        <?php 
                        $incident_type = $report['incident_type'] ?? 'Not specified';
                        echo htmlspecialchars(ucfirst(str_replace('_', ' ', $incident_type))); 
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Date & Time</div>
                    <div class="info-value">
                        <?php 
                        if (!empty($report['incident_date'])) {
                            echo date('F j, Y \a\t g:i A', strtotime($report['incident_date']));
                        } else {
                            echo 'Not specified';
                        }
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Location</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($report['location'] ?? 'Not specified'); ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Description</div>
                    <div class="description-box">
                        <?php 
                        $description = $report['description'] ?? 'No description provided.';
                        echo nl2br(htmlspecialchars($description)); 
                        ?>
                    </div>
                </div>
            </div>

            <!-- Reporter Information -->
            <div class="detail-card">
                <h3><i class="fas fa-user"></i> Reporter Information</h3>
                
                <!-- Check if report was submitted anonymously -->
                <?php 
                $is_anonymous = isset($report['anonymous']) ? (bool)$report['anonymous'] : false;
                $anonymous_report = $is_anonymous || empty($report['reporter_first']);
                
                if ($anonymous_report): ?>
                    <div class="info-group">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span style="color: var(--primary); font-weight: 500;">
                                <i class="fas fa-user-secret"></i> Anonymous Report
                            </span>
                        </div>
                    </div>
                    
                    <?php if (isset($report['reporter_first']) && !empty($report['reporter_first'])): ?>
                    <div class="info-group">
                        <div class="info-label">Name (for internal use only)</div>
                        <div class="info-value">
                            <?php echo htmlspecialchars($report['reporter_first'] . ' ' . ($report['reporter_last'] ?? '')); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Non-anonymous reporter info -->
                    <div class="info-group">
                        <div class="info-label">Name</div>
                        <div class="info-value">
                            <?php 
                            $first_name = $report['reporter_first'] ?? '';
                            $last_name = $report['reporter_last'] ?? '';
                            $full_name = trim($first_name . ' ' . $last_name);
                            
                            if (empty($full_name)) {
                                echo '<span style="color: var(--gray); font-style: italic;">Name not provided</span>';
                            } else {
                                echo htmlspecialchars($full_name);
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Email</div>
                        <div class="info-value">
                            <?php 
                            $email = $report['reporter_email'] ?? '';
                            if (empty($email)) {
                                echo '<span style="color: var(--gray); font-style: italic;">Email not provided</span>';
                            } else {
                                echo htmlspecialchars($email);
                            }
                            ?>
                        </div>
                    </div>
                    
                    <div class="info-group">
                        <div class="info-label">Phone</div>
                        <div class="info-value">
                            <?php 
                            $phone = $report['reporter_phone'] ?? '';
                            if (empty($phone)) {
                                echo '<span style="color: var(--gray); font-style: italic;">Phone not provided</span>';
                            } else {
                                echo htmlspecialchars($phone);
                            }
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Willing to Testify - always show if not anonymous -->
                <?php if (!$anonymous_report): ?>
                <div class="info-group">
                    <div class="info-label">Willing to Testify</div>
                    <div class="info-value">
                        <?php 
                        // Safely check willing_to_testify field
                        $willing_to_testify = 'No';
                        if (isset($report['willing_to_testify'])) {
                            if ($report['willing_to_testify'] == 1 || $report['willing_to_testify'] === true || strtolower($report['willing_to_testify']) == 'yes') {
                                $willing_to_testify = 'Yes';
                            }
                        }
                        echo $willing_to_testify;
                        ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Anonymous flag - only show if explicitly set to true -->
                <?php 
                if (isset($report['anonymous']) && $report['anonymous'] == 1):
                ?>
                <div class="info-group">
                    <div class="info-label">Report Type</div>
                    <div class="info-value">
                        <span style="color: var(--primary);">
                            <i class="fas fa-user-secret"></i> Submitted Anonymously
                        </span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            
            <!-- Assignment & Status -->
            <div class="detail-card">
                <h3><i class="fas fa-tasks"></i> Case Management</h3>
                <div class="info-group">
                    <div class="info-label">Assigned Counselor</div>
                    <div class="info-value">
                        <?php 
                        $counselor_first = $report['counselor_first'] ?? '';
                        $counselor_last = $report['counselor_last'] ?? '';
                        $counselor_email = $report['counselor_email'] ?? '';
                        
                        if ($counselor_first || $counselor_last): 
                        ?>
                            <?php echo htmlspecialchars(trim($counselor_first . ' ' . $counselor_last)); ?>
                            <?php if ($counselor_email): ?>
                                <br>
                                <small><?php echo htmlspecialchars($counselor_email); ?></small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: var(--gray);">Not assigned</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Last Updated</div>
                    <div class="info-value">
                        <?php 
                        if (!empty($report['updated_at'])) {
                            echo date('F j, Y \a\t g:i A', strtotime($report['updated_at']));
                        } else {
                            echo 'Never updated';
                        }
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Case Notes</div>
                    <div class="description-box">
                        <?php 
                        $internal_notes = $report['internal_notes'] ?? '';
                        echo $internal_notes ? nl2br(htmlspecialchars($internal_notes)) : 'No internal notes added.'; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Admin Actions Section -->
        <?php if ($is_admin): ?>
        <div class="actions-section">
            <h3><i class="fas fa-cog"></i> Manage Report</h3>
            
            <form method="POST" class="action-form">
                <div class="form-group">
                    <label for="status">Update Status</label>
                    <select name="status" id="status" class="form-select" required>
                        <option value="submitted" <?php echo ($report['status'] ?? '') === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                        <option value="under_review" <?php echo ($report['status'] ?? '') === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                        <option value="in_progress" <?php echo ($report['status'] ?? '') === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="resolved" <?php echo ($report['status'] ?? '') === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="closed" <?php echo ($report['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                
                <?php if ($current_user['role'] === 'admin'): ?>
                <div class="form-group">
                    <label for="assigned_to">Assign to Counselor</label>
                    <select name="assigned_to" id="assigned_to" class="form-select">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($counselors as $counselor): ?>
                            <?php if ($counselor['id'] != $current_user['id'] || $current_user['role'] === 'admin'): ?>
                            <option value="<?php echo $counselor['id']; ?>"
                                <?php echo ($report['assigned_to'] ?? 0) == $counselor['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?>
                            </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="notes">Update Notes (Optional)</label>
                    <textarea name="notes" id="notes" class="form-textarea" 
                            placeholder="Add notes about this update..."></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                    <?php if ($current_user['role'] === 'admin'): ?>
                    <button type="submit" name="assign_report" class="btn btn-secondary">
                        <i class="fas fa-user-plus"></i> Update Assignment
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Associated Meetings -->
        <?php if (count($appointments) > 0): ?>
        <div class="evidence-section">
            <h3><i class="fas fa-calendar-alt"></i> Associated Meetings</h3>
            
            <div style="display: grid; gap: 1rem; margin-top: 1rem;">
                <?php foreach ($appointments as $apt): ?>
                    <div style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                            <div style="font-weight: 600; color: var(--dark);"><?php echo htmlspecialchars($apt['title']); ?></div>
                            <span class="status-badge status-progress"><?php echo ucfirst($apt['status']); ?></span>
                        </div>
                        <div style="font-size: 0.9rem; color: var(--gray); display: grid; gap: 0.25rem;">
                            <div><i class="fas fa-clock" style="width: 20px;"></i> <?php echo date('F j, Y', strtotime($apt['appointment_date'])); ?> at <?php echo date('g:i A', strtotime($apt['start_time'])); ?></div>
                            <div><i class="fas fa-user-md" style="width: 20px;"></i> <?php echo htmlspecialchars($apt['counselor_first_name'] . ' ' . $apt['counselor_last_name']); ?></div>
                            <div><i class="fas fa-map-marker-alt" style="width: 20px;"></i> <?php echo htmlspecialchars($apt['location']); ?></div>
                            <?php if (!empty($apt['meeting_link'])): ?>
                                <div style="margin-top: 0.5rem;">
                                    <strong>Virtual Link:</strong> <a href="<?php echo htmlspecialchars($apt['meeting_link']); ?>" target="_blank" style="color: var(--primary); text-decoration: underline; font-weight: 500; word-break: break-all;"><?php echo htmlspecialchars($apt['meeting_link']); ?> <i class="fas fa-external-link-alt" style="font-size: 0.8rem;"></i></a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Evidence Section -->
        <?php if (!empty($evidence_files)): ?>
        <div class="evidence-section">
            <h3><i class="fas fa-paperclip"></i> Attached Evidence</h3>
            <div class="evidence-grid">
                <?php foreach ($evidence_files as $file): 
                    $file_ext = pathinfo($file['file_path'], PATHINFO_EXTENSION);
                    $icon_class = getFileIcon($file_ext);
                ?>
                <div class="evidence-item">
                    <div class="evidence-icon">
                        <i class="<?php echo $icon_class; ?>"></i>
                    </div>
                    <div class="evidence-name">
                        <?php echo htmlspecialchars($file['file_name']); ?>
                    </div>
                    <a href="../uploads/evidence/<?php echo basename($file['file_path']); ?>" 
                       download
                       class="evidence-download">
                        <i class="fas fa-download"></i> Download
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Activity Log -->
        <div class="activity-section">
            <h3><i class="fas fa-history"></i> Activity Log</h3>
            <div class="activity-timeline">
                <?php if (empty($activities)): ?>
                <p style="color: var(--gray); text-align: center; padding: 2rem;">
                    No activity recorded yet.
                </p>
                <?php else: ?>
                <?php foreach ($activities as $activity): ?>
                <div class="activity-item">
                    <div class="activity-header">
                        <div class="activity-user">
                            <?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?>
                        </div>
                        <div class="activity-time">
                            <?php echo date('M j, Y \a\t g:i A', strtotime($activity['created_at'])); ?>
                        </div>
                    </div>
                    <div class="activity-action">
                        <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $activity['action']))); ?>
                    </div>
                    <div class="activity-details">
                        <?php echo nl2br(htmlspecialchars($activity['details'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php if ($is_admin): ?>
        <?php include 'includes/footer.php'; ?>
    <?php else: ?>
        <?php include '../includes/footer.php'; ?>
    <?php endif; ?>

    <script>
        // Auto-expand textarea based on content
        document.querySelectorAll('.form-textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        });
        
        // Confirmation for status changes
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (this.querySelector('[name="update_status"]')) {
                    const statusSelect = this.querySelector('[name="status"]');
                    const currentStatus = '<?php echo $report["status"]; ?>';
                    
                    if (statusSelect && statusSelect.value !== currentStatus) {
                        if (!confirm('Are you sure you want to change the status?')) {
                            e.preventDefault();
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
<?php
// Helper function to get appropriate icon for file type
function getFileIcon($extension) {
    $ext = strtolower($extension);
    $icons = [
        'pdf' => 'fas fa-file-pdf',
        'doc' => 'fas fa-file-word',
        'docx' => 'fas fa-file-word',
        'jpg' => 'fas fa-file-image',
        'jpeg' => 'fas fa-file-image',
        'png' => 'fas fa-file-image',
        'gif' => 'fas fa-file-image',
        'mp4' => 'fas fa-file-video',
        'avi' => 'fas fa-file-video',
        'mov' => 'fas fa-file-video',
        'mp3' => 'fas fa-file-audio',
        'wav' => 'fas fa-file-audio',
        'txt' => 'fas fa-file-alt',
        'csv' => 'fas fa-file-csv',
        'xls' => 'fas fa-file-excel',
        'xlsx' => 'fas fa-file-excel'
    ];
    
    return $icons[$ext] ?? 'fas fa-file';
}
?>