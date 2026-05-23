<?php
// view-report.php - COMPACT VERSION
require_once 'includes/session.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
requireLogin();

// Get report ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: reports.php");
    exit();
}
$report_id = intval($_GET['id']);

// Get report details
$stmt = $db->prepare("
    SELECT r.*, 
           u.first_name, u.last_name, u.email as reporter_email,
           u.phone as reporter_phone, u.student_id as reporter_student_id,
           ca.counselor_id, ca.assigned_at,
           cu.first_name as counselor_first_name, cu.last_name as counselor_last_name,
           cu.email as counselor_email
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN counselor_assignments ca ON r.id = ca.report_id AND ca.status = 'active'
    LEFT JOIN users cu ON ca.counselor_id = cu.id
    WHERE r.id = ?
");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    header("Location: reports.php?error=not_found");
    exit();
}

// Permissions
$current_user_id = getCurrentUserId();
$is_student = isRegularUser();
$is_counselor = isCounselorOrAdmin();
$is_admin = isAdmin();
$is_owner = ($report['user_id'] == $current_user_id);

$can_view = false;
if ($is_admin || $is_counselor || $is_owner) {
    $can_view = true;
} elseif ($report['contact_email'] == $_SESSION['user_email']) {
    $can_view = true;
}

if (!$can_view) {
    header("Location: reports.php?error=unauthorized");
    exit();
}

// Get attachments
$attachments_stmt = $db->prepare("SELECT * FROM report_attachments WHERE report_id = ? ORDER BY uploaded_at DESC");
$attachments_stmt->execute([$report_id]);
$attachments = $attachments_stmt->fetchAll();

// Get updates
$updates_stmt = $db->prepare("
    SELECT ru.*, u.first_name, u.last_name, u.role 
    FROM report_updates ru
    LEFT JOIN users u ON ru.updated_by = u.id
    WHERE ru.report_id = ? ORDER BY ru.created_at DESC
");
$updates_stmt->execute([$report_id]);
$updates = $updates_stmt->fetchAll();

// Get comments
$comments_stmt = $db->prepare("
    SELECT rc.*, u.first_name, u.last_name, u.role 
    FROM report_comments rc
    LEFT JOIN users u ON rc.user_id = u.id
    WHERE rc.report_id = ? ORDER BY rc.created_at DESC
");
$comments_stmt->execute([$report_id]);
$comments = $comments_stmt->fetchAll();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && validateCsrfToken($_POST['csrf_token'])) {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'request_update' && $is_owner && $is_student) {
            $request_message = sanitizeInput($_POST['request_message'] ?? '');
            if (!empty($request_message)) {
                $stmt = $db->prepare("
                    INSERT INTO report_updates (report_id, update_type, description, updated_by, is_internal) 
                    VALUES (?, 'Student Update Request', ?, ?, 0)
                ");
                $stmt->execute([$report_id, $request_message, $current_user_id]);
                header("Location: view-report.php?id=$report_id&success=Update request sent");
                exit();
            }
        } elseif ($action === 'mark_resolved' && $is_owner && $is_student && !in_array($report['status'], ['closed', 'resolved'])) {
            $resolution_notes = sanitizeInput($_POST['resolution_notes'] ?? 'Marked as resolved by student');
            $stmt = $db->prepare("UPDATE reports SET status = 'resolved', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$report_id]);
            $stmt = $db->prepare("
                INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                VALUES (?, 'Status Updated', ?, ?)
            ");
            $stmt->execute([$report_id, "Student marked as resolved: $resolution_notes", $current_user_id]);
            header("Location: view-report.php?id=$report_id&success=Report marked as resolved");
            exit();
        } elseif ($action === 'add_comment' && ($is_owner || $is_counselor || $is_admin)) {
            $comment = sanitizeInput($_POST['comment'] ?? '');
            $is_internal = isset($_POST['is_internal']) ? 1 : 0;
            if (!empty($comment)) {
                $stmt = $db->prepare("
                    INSERT INTO report_comments (report_id, comment, user_id, is_internal) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$report_id, $comment, $current_user_id, $is_internal]);
                header("Location: view-report.php?id=$report_id&success=Comment added");
                exit();
            }
        }
    } catch (Exception $e) {
        header("Location: view-report.php?id=$report_id&error=" . urlencode($e->getMessage()));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report #<?php echo htmlspecialchars($report['report_id'] ?? $report_id); ?> | SafeCampus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --primary: #0d9488;
            --primary-light: #f0f9ff;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --gray-light: #f1f5f9;
            --border: #e2e8f0;
            --radius: 8px;
            --shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: #f8fafc; 
            color: var(--dark);
            line-height: 1.5;
        }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        
        /* Header */
        .header { 
            background: white; 
            border-bottom: 1px solid var(--border);
            padding: 1rem 0;
            position: sticky; 
            top: 0; 
            z-index: 100;
        }
        .header-content { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
        }
        .report-title { font-size: 1.25rem; font-weight: 700; }
        .report-subtitle { color: var(--gray); font-size: 0.875rem; }
        
        /* Status Badge */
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
        .status-in_progress { background: #fce7f3; color: #9d174d; }
        .status-resolved { background: #d1fae5; color: #065f46; }
        .status-closed { background: #e5e7eb; color: #374151; }
        
        /* Quick Actions */
        .quick-actions {
            background: white;
            border-bottom: 1px solid var(--border);
            padding: 0.75rem 0;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .btn {
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            border: 1px solid var(--border);
            background: white;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn:hover { border-color: var(--primary); background: var(--primary-light); }
        .btn-primary { background: var(--primary); color: white; border-color: var(--primary); }
        .btn-primary:hover { background: #0f766e; border-color: #0f766e; }
        .btn-danger { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .btn-danger:hover { background: #fecaca; }
        
        /* Main Layout */
        .main-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 1.5rem;
            padding: 1.5rem 0;
        }
        
        /* Sidebar */
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.25rem;
            box-shadow: var(--shadow);
        }
        
        .card-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .info-grid {
            display: grid;
            gap: 1rem;
        }
        
        .info-item {
            border-bottom: 1px solid var(--gray-light);
            padding-bottom: 0.75rem;
        }
        .info-item:last-child { border: none; }
        
        .info-label {
            font-size: 0.75rem;
            color: var(--gray);
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .badge {
            padding: 0.125rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            display: inline-block;
        }
        .priority-high { background: #fee2e2; color: #991b1b; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-low { background: #d1fae5; color: #065f46; }
        
        /* Main Content */
        .content {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .section {
            background: white;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .section-title {
            font-weight: 600;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .description {
            color: var(--dark);
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        /* Timeline */
        .timeline {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .timeline-item {
            display: flex;
            gap: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-light);
        }
        .timeline-item:last-child { border: none; padding-bottom: 0; }
        
        .timeline-date {
            min-width: 140px;
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        .timeline-content {
            flex: 1;
            font-size: 0.875rem;
        }
        
        .timeline-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.25rem;
        }
        
        .timeline-author {
            font-weight: 500;
            color: var(--dark);
        }
        
        .timeline-type {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        /* Attachments */
        .attachments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .attachment {
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
            text-decoration: none;
            color: inherit;
        }
        .attachment:hover { border-color: var(--primary); }
        
        .attachment-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-light);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 1.25rem;
        }
        
        .attachment-info {
            flex: 1;
            overflow: hidden;
        }
        
        .attachment-name {
            font-weight: 500;
            font-size: 0.875rem;
            margin-bottom: 0.125rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .attachment-size {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        /* Comments */
        .comments {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .comment {
            padding: 1rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            background: var(--light);
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .comment-author {
            font-weight: 500;
            font-size: 0.875rem;
        }
        
        .comment-date {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        .comment-content {
            font-size: 0.875rem;
            color: var(--dark);
        }
        
        /* Student Guide */
        .guide {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            border-radius: var(--radius);
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .guide-title {
            font-weight: 600;
            color: #92400e;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }
        
        .guide-steps {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .guide-step {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
        }
        
        .step-number {
            width: 24px;
            height: 24px;
            background: #92400e;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            flex-shrink: 0;
        }
        
        .step-content {
            font-size: 0.875rem;
            color: #92400e;
        }
        
        /* Modal */
        .modal {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            padding: 1rem;
        }
        
        .modal-content {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            max-width: 400px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .modal-title {
            font-weight: 600;
            font-size: 1.125rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray);
            cursor: pointer;
        }
        
        /* Form */
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 500; font-size: 0.875rem; }
        .form-control { 
            width: 100%; 
            padding: 0.75rem; 
            border: 1px solid var(--border); 
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.875rem;
        }
        .form-control:focus { outline: none; border-color: var(--primary); }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-grid { grid-template-columns: 1fr; }
            .header-content { flex-direction: column; align-items: flex-start; gap: 0.5rem; }
            .action-buttons { width: 100%; justify-content: space-between; }
            .attachments-grid { grid-template-columns: 1fr; }
        }
        
        @media (max-width: 480px) {
            .action-buttons { flex-direction: column; }
            .btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <?php include 'includes/dashboard-navbar.php' ?><br />
        <div class="container">
            <div class="header-content">
                <div>
                    <div class="report-title">
                        Report #<?php echo htmlspecialchars($report['report_id'] ?? $report_id); ?>
                        <span class="status-badge status-<?php echo str_replace(' ', '_', strtolower($report['status'])); ?>">
                            <i class="fas fa-circle"></i>
                            <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                        </span>
                    </div>
                    <div class="report-subtitle">
                        Submitted <?php echo date('M j, Y', strtotime($report['created_at'])); ?>
                        <?php if ($report['updated_at'] != $report['created_at']): ?>
                            • Updated <?php echo date('M j, Y', strtotime($report['updated_at'])); ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <a href="reports.php" class="btn">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <?php if (($is_owner && $is_student) || $is_counselor || $is_admin): ?>
    <div class="quick-actions">
        <div class="container">
            <div class="action-buttons">
                <?php if ($is_owner && $is_student && $report['status'] !== 'closed'): ?>
                    <?php if ($report['status'] !== 'resolved'): ?>
                        <button class="btn" onclick="openModal('requestUpdateModal')">
                            <i class="fas fa-question-circle"></i> Request Update
                        </button>
                        <button class="btn" onclick="openModal('markResolvedModal')">
                            <i class="fas fa-check-circle"></i> Mark Resolved
                        </button>
                    <?php endif; ?>
                    <a href="update-report.php?id=<?php echo $report_id; ?>" class="btn">
                        <i class="fas fa-edit"></i> Edit Report
                    </a>
                    <?php if ($report['status'] !== 'closed'): ?>
                        <button class="btn btn-danger" onclick="if(confirm('Delete this report?')) location.href='api/delete-report.php?id=<?php echo $report_id; ?>&csrf=<?php echo generateCsrfToken(); ?>'">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php if (($is_counselor || $is_admin) && !($is_owner && $is_student)): ?>
                    <a href="assign-report.php?id=<?php echo $report_id; ?>" class="btn">
                        <i class="fas fa-user-shield"></i> Assign
                    </a>
                    <a href="create-appointment.php?report_id=<?php echo $report_id; ?>" class="btn">
                        <i class="fas fa-calendar-plus"></i> Schedule
                    </a>
                    <?php if ($report['status'] !== 'closed' && $report['status'] !== 'resolved'): ?>
                        <button class="btn btn-primary" onclick="if(confirm('Mark as resolved?')) location.href='api/close-report.php?id=<?php echo $report_id; ?>&csrf=<?php echo generateCsrfToken(); ?>'">
                            <i class="fas fa-check"></i> Mark Resolved
                        </button>
                    <?php endif; ?>
                    <?php if ($is_admin && $report['status'] !== 'closed'): ?>
                        <button class="btn btn-danger" onclick="if(confirm('Close this report?')) location.href='api/close-report.php?id=<?php echo $report_id; ?>&action=close&csrf=<?php echo generateCsrfToken(); ?>'">
                            <i class="fas fa-lock"></i> Close
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                
                <button class="btn" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Main Content -->
    <div class="container">
        <div class="main-grid">
            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Report Info -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-info-circle"></i> Report Information
                    </div>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Incident Type</div>
                            <div class="info-value"><?php echo ucwords(str_replace('_', ' ', $report['incident_type'])); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Priority</div>
                            <div class="info-value">
                                <span class="badge priority-<?php echo strtolower($report['priority']); ?>">
                                    <?php echo ucfirst($report['priority']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Anonymity</div>
                            <div class="info-value"><?php echo ucfirst($report['anonymity_level']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Location</div>
                            <div class="info-value"><?php echo htmlspecialchars($report['location'] ?? 'Not specified'); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Incident Date</div>
                            <div class="info-value">
                                <?php echo $report['incident_date'] ? date('M j, Y', strtotime($report['incident_date'])) : 'Not specified'; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Support Needed</div>
                            <div class="info-value">
                                <?php 
                                $support_needed = $report['support_needed'];
                                if ($support_needed) {
                                    echo ucwords(str_replace('_', ' ', $support_needed));
                                } else {
                                    echo 'Not specified';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Reporter Info -->
                <?php if ($report['anonymity_level'] !== 'anonymous' || $is_admin || $is_counselor): ?>
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-user"></i> Reporter
                    </div>
                    <div class="info-grid">
                        <?php if ($report['anonymity_level'] === 'anonymous'): ?>
                            <div class="info-item">
                                <div class="info-label">Status</div>
                                <div class="info-value">Anonymous Report</div>
                            </div>
                        <?php elseif ($report['first_name'] && $report['last_name']): ?>
                            <div class="info-item">
                                <div class="info-label">Name</div>
                                <div class="info-value"><?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Email</div>
                                <div class="info-value"><?php echo htmlspecialchars($report['reporter_email'] ?? ''); ?></div>
                            </div>
                            <?php if ($report['reporter_phone']): ?>
                            <div class="info-item">
                                <div class="info-label">Phone</div>
                                <div class="info-value"><?php echo htmlspecialchars($report['reporter_phone']); ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if ($report['reporter_student_id']): ?>
                            <div class="info-item">
                                <div class="info-label">Student ID</div>
                                <div class="info-value"><?php echo htmlspecialchars($report['reporter_student_id']); ?></div>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="info-item">
                                <div class="info-label">Contact</div>
                                <div class="info-value"><?php echo htmlspecialchars($report['contact_name'] ?? 'Not provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Email</div>
                                <div class="info-value"><?php echo htmlspecialchars($report['contact_email'] ?? ''); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Counselor Info -->
                <?php if ($report['counselor_id'] && ($is_admin || $is_counselor || $is_owner)): ?>
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-user-shield"></i> Counselor
                    </div>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($report['counselor_first_name'] . ' ' . $report['counselor_last_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($report['counselor_email']); ?></div>
                        </div>
                        <?php if ($report['assigned_at']): ?>
                        <div class="info-item">
                            <div class="info-label">Assigned</div>
                            <div class="info-value"><?php echo date('M j, Y', strtotime($report['assigned_at'])); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Student Guide -->
                <?php if ($is_owner && $is_student): ?>
                <div class="guide">
                    <div class="guide-title">
                        <i class="fas fa-info-circle"></i> What to Expect
                    </div>
                    <div class="guide-steps">
                        <?php if ($report['status'] === 'submitted'): ?>
                            <div class="guide-step">
                                <div class="step-number">1</div>
                                <div class="step-content">Initial review (24-48 hours)</div>
                            </div>
                        <?php elseif ($report['status'] === 'under_review'): ?>
                            <div class="guide-step">
                                <div class="step-number">1</div>
                                <div class="step-content">Counselor assessment in progress</div>
                            </div>
                        <?php elseif ($report['status'] === 'in_progress'): ?>
                            <div class="guide-step">
                                <div class="step-number">1</div>
                                <div class="step-content">Active support ongoing</div>
                            </div>
                        <?php elseif ($report['status'] === 'resolved'): ?>
                            <div class="guide-step">
                                <div class="step-number">1</div>
                                <div class="step-content">Case resolved</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Main Content -->
            <div class="content">
                <!-- Incident Description -->
                <div class="section">
                    <div class="section-header">
                        <div class="section-title">
                            <i class="fas fa-align-left"></i> Description
                        </div>
                    </div>
                    <div class="description">
                        <?php echo nl2br(htmlspecialchars($report['incident_description'])); ?>
                    </div>
                    
                    <?php if ($report['impact_statement']): ?>
                    <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--gray-light);">
                        <div class="section-title" style="margin-bottom: 0.75rem; font-size: 0.875rem;">
                            <i class="fas fa-heart"></i> Impact Statement
                        </div>
                        <div class="description">
                            <?php echo nl2br(htmlspecialchars($report['impact_statement'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Attachments -->
                <?php if (!empty($attachments)): ?>
                <div class="section">
                    <div class="section-header">
                        <div class="section-title">
                            <i class="fas fa-paperclip"></i> Attachments
                            <span style="color: var(--gray); font-weight: normal;">(<?php echo count($attachments); ?>)</span>
                        </div>
                    </div>
                    <div class="attachments-grid">
                        <?php foreach ($attachments as $attachment): ?>
                        <a href="download-attachment.php?id=<?php echo $attachment['id']; ?>" class="attachment">
                            <div class="attachment-icon">
                                <?php 
                                $ext = strtolower(pathinfo($attachment['file_name'], PATHINFO_EXTENSION));
                                $icon = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'bmp']) ? 'fa-image' : 
                                       ($ext == 'pdf' ? 'fa-file-pdf' : 
                                       (in_array($ext, ['doc', 'docx']) ? 'fa-file-word' : 'fa-file'));
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="attachment-info">
                                <div class="attachment-name"><?php echo htmlspecialchars($attachment['file_name']); ?></div>
                                <div class="attachment-size">
                                    <?php 
                                    $size = $attachment['file_size'] ?? 0;
                                    echo $size < 1048576 ? round($size/1024, 1) . ' KB' : round($size/1048576, 1) . ' MB';
                                    ?>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Updates -->
                <div class="section">
                    <div class="section-header">
                        <div class="section-title">
                            <i class="fas fa-history"></i> Updates
                            <span style="color: var(--gray); font-weight: normal;">(<?php echo count($updates); ?>)</span>
                        </div>
                    </div>
                    
                    <?php if (!empty($updates)): ?>
                    <div class="timeline">
                        <?php foreach ($updates as $update): ?>
                        <?php if (!$update['is_internal'] || $is_admin || $is_counselor): ?>
                        <div class="timeline-item">
                            <div class="timeline-date">
                                <?php echo date('M j, g:i A', strtotime($update['created_at'])); ?>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-header">
                                    <div class="timeline-author">
                                        <?php 
                                        echo $update['first_name'] ? 
                                            htmlspecialchars($update['first_name'] . ' ' . $update['last_name']) : 'System';
                                        ?>
                                        <?php if ($update['role']): ?>
                                            <span style="color: var(--gray);">(<?php echo ucfirst($update['role']); ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="timeline-type">
                                        <?php echo htmlspecialchars($update['update_type']); ?>
                                    </div>
                                </div>
                                <div>
                                    <?php echo nl2br(htmlspecialchars($update['description'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <i class="fas fa-clock" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                        <p>No updates yet</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Comments -->
                <?php if (!empty($comments)): ?>
                <div class="section">
                    <div class="section-header">
                        <div class="section-title">
                            <i class="fas fa-comments"></i> Comments
                            <span style="color: var(--gray); font-weight: normal;">(<?php echo count($comments); ?>)</span>
                        </div>
                    </div>
                    <div class="comments">
                        <?php foreach ($comments as $comment): ?>
                        <?php if (!$comment['is_internal'] || $is_admin || $is_counselor || $comment['user_id'] == $current_user_id): ?>
                        <div class="comment">
                            <div class="comment-header">
                                <div class="comment-author">
                                    <?php 
                                    echo $comment['first_name'] ? 
                                        htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']) : 'Anonymous';
                                    ?>
                                </div>
                                <div class="comment-date">
                                    <?php echo date('M j, g:i A', strtotime($comment['created_at'])); ?>
                                </div>
                            </div>
                            <div class="comment-content">
                                <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Add Comment Form -->
                <?php if ($is_owner || $is_counselor || $is_admin): ?>
                <div class="section">
                    <div class="section-title" style="margin-bottom: 1rem;">
                        <i class="fas fa-comment-medical"></i> Add Comment
                    </div>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <input type="hidden" name="action" value="add_comment">
                        <div class="form-group">
                            <textarea name="comment" class="form-control" rows="3" placeholder="Enter your comment..." required></textarea>
                        </div>
                        <?php if ($is_counselor || $is_admin): ?>
                        <div style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" name="is_internal" id="is_internal" value="1">
                            <label for="is_internal" style="font-size: 0.875rem;">Mark as internal (counselors/admins only)</label>
                        </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Post Comment
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modals -->
    <?php if ($is_owner && $is_student): ?>
    <div id="requestUpdateModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Request Update</div>
                <button class="modal-close" onclick="closeModal('requestUpdateModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="request_update">
                <div class="form-group">
                    <label class="form-label">What would you like to know?</label>
                    <textarea name="request_message" class="form-control" rows="4" required></textarea>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Send Request</button>
                    <button type="button" class="btn" style="flex: 1;" onclick="closeModal('requestUpdateModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="markResolvedModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Mark as Resolved</div>
                <button class="modal-close" onclick="closeModal('markResolvedModal')">&times;</button>
            </div>
            <div style="background: #f0fdf4; border-radius: var(--radius); padding: 1rem; margin-bottom: 1rem; font-size: 0.875rem;">
                <i class="fas fa-info-circle"></i> Only mark as resolved if your issue is completely addressed.
            </div>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="mark_resolved">
                <div class="form-group">
                    <label class="form-label">Resolution Notes (Optional)</label>
                    <textarea name="resolution_notes" class="form-control" rows="3"></textarea>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Confirm</button>
                    <button type="button" class="btn" style="flex: 1;" onclick="closeModal('markResolvedModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        // Modal functions
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Close modal on overlay click
        window.onclick = function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }
        
        // Escape key to close modals
        document.onkeydown = function(e) {
            e = e || window.event;
            if (e.key === "Escape") {
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.style.display = 'none';
                });
                document.body.style.overflow = 'auto';
            }
        };
        
        // Show notifications
        <?php if (isset($_GET['success'])): ?>
        setTimeout(() => {
            alert('Success: <?php echo addslashes($_GET['success']); ?>');
        }, 100);
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
        setTimeout(() => {
            alert('Error: <?php echo addslashes($_GET['error']); ?>');
        }, 100);
        <?php endif; ?>
    </script>
</body>
</html>