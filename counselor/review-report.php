<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
$user_id = $user['id'];

// Get report ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my-reports.php?error=invalid_report");
    exit();
}

$report_id = $_GET['id'];

// Check if user is assigned to this report
$check_stmt = $db->prepare("
    SELECT r.*, ca.status as assignment_status 
    FROM reports r
    LEFT JOIN counselor_assignments ca ON r.id = ca.report_id AND ca.counselor_id = ?
    WHERE r.id = ? AND (ca.status = 'active' OR ? IN ('admin'))
");
$check_stmt->execute([$user_id, $report_id, $user['role']]);
$report = $check_stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) {
    header("Location: my-reports.php?error=not_assigned");
    exit();
}

// Get existing comments
$comments_stmt = $db->prepare("
    SELECT rc.*, u.first_name, u.last_name, u.role 
    FROM report_comments rc
    LEFT JOIN users u ON rc.user_id = u.id
    WHERE rc.report_id = ? 
    AND (rc.is_internal = FALSE OR ? IN ('counselor', 'admin'))
    ORDER BY rc.created_at DESC
");
$comments_stmt->execute([$report_id, $user['role']]);
$comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_comment'])) {
        $comment = trim($_POST['comment']);
        $is_internal = isset($_POST['is_internal']) ? 1 : 0;
        
        if (!empty($comment)) {
            $stmt = $db->prepare("
                INSERT INTO report_comments (report_id, user_id, comment, is_internal) 
                VALUES (?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$report_id, $user_id, $comment, $is_internal])) {
                // Log activity
                logActivity($db, $user_id, 'comment_added', 'Added comment to report', 'report', $report_id);
                
                // Add to report updates
                $update_stmt = $db->prepare("
                    INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                    VALUES (?, 'Comment Added', ?, ?)
                ");
                $update_stmt->execute([$report_id, substr($comment, 0, 100) . '...', $user_id]);
                
                $_SESSION['success'] = "Comment added successfully!";
                header("Location: review-report.php?id=" . $report_id);
                exit();
            }
        }
    }
    
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['status'];
        $status_notes = trim($_POST['status_notes']);
        
        // Update report status
        $stmt = $db->prepare("
            UPDATE reports 
            SET status = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        
        if ($stmt->execute([$new_status, $report_id])) {
            // Add to report updates
            $update_stmt = $db->prepare("
                INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                VALUES (?, 'Status Updated', ?, ?)
            ");
            $description = "Status changed from {$report['status']} to {$new_status}";
            if ($status_notes) {
                $description .= ". Notes: " . substr($status_notes, 0, 200);
            }
            $update_stmt->execute([$report_id, $description, $user_id]);
            
            // Log activity
            logActivity($db, $user_id, 'status_updated', "Changed report status to {$new_status}", 'report', $report_id);
            
            $_SESSION['success'] = "Report status updated successfully!";
            header("Location: review-report.php?id=" . $report_id);
            exit();
        }
    }
    
    if (isset($_POST['add_assignment_note'])) {
        $assignment_notes = trim($_POST['assignment_notes']);
        
        if (!empty($assignment_notes)) {
            $stmt = $db->prepare("
                UPDATE reports 
                SET assignment_notes = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$assignment_notes, $report_id])) {
                // Add to report updates
                $update_stmt = $db->prepare("
                    INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                    VALUES (?, 'Assignment Note Added', ?, ?)
                ");
                $update_stmt->execute([$report_id, substr($assignment_notes, 0, 100) . '...', $user_id]);
                
                // Log activity
                logActivity($db, $user_id, 'assignment_note_added', 'Added assignment notes', 'report', $report_id);
                
                $_SESSION['success'] = "Assignment notes added successfully!";
                header("Location: review-report.php?id=" . $report_id);
                exit();
            }
        }
    }
}

// Status options
$status_options = [
    'submitted' => ['label' => 'Submitted', 'color' => '#f59e0b', 'icon' => 'fa-paper-plane'],
    'under_review' => ['label' => 'Under Review', 'color' => '#3b82f6', 'icon' => 'fa-search'],
    'in_progress' => ['label' => 'In Progress', 'color' => '#8b5cf6', 'icon' => 'fa-cog'],
    'resolved' => ['label' => 'Resolved', 'color' => '#10b981', 'icon' => 'fa-check-circle'],
    'closed' => ['label' => 'Closed', 'color' => '#6b7280', 'icon' => 'fa-lock'],
    'escalated' => ['label' => 'Escalated', 'color' => '#ef4444', 'icon' => 'fa-exclamation-triangle']
];

// Get current status info
$current_status = $status_options[$report['status']] ?? $status_options['submitted'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Report | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .review-container {
            display: grid;
            grid-template-columns: 900px 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 992px) {
            .review-container {
                grid-template-columns: 1fr;
            }
        }
        
        .report-details-section {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .section-title {
            color: var(--primary);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--light);
        }
        
        .detail-group {
            margin-bottom: 1.5rem;
        }
        
        .detail-label {
            font-size: 0.85rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }
        
        .detail-value {
            font-size: 1rem;
            color: var(--dark);
            line-height: 1.5;
        }
        
        .description-box {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid var(--primary);
            margin: 1rem 0;
        }
        
        .action-sidebar {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            position: sticky;
            top: 20px;
        }
        
        .action-card {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .action-card:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .comments-section {
            margin-top: 2rem;
        }
        
        .comment-item {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e2e8f0;
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .comment-author {
            font-weight: 600;
            color: var(--primary);
        }
        
        .comment-date {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .comment-content {
            color: var(--dark);
            line-height: 1.6;
        }
        
        .internal-comment {
            border-left: 4px solid #fbbf24;
            background: #fffbeb;
        }
        
        .status-badge-review {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            color: white;
            margin-right: 1rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .btn-full {
            width: 100%;
        }
        
        .no-comments {
            text-align: center;
            padding: 2rem;
            color: var(--gray);
            background: var(--light);
            border-radius: 8px;
            border: 2px dashed #e2e8f0;
        }
        
        .priority-badge-review {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-left: 1rem;
        }
        
        .priority-high { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .priority-medium { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .priority-low { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .priority-urgent { 
            background: #fee2e2; 
            color: #991b1b; 
            border: 1px solid #fca5a5;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .toggle-switch {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .toggle-label {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--primary);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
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
                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h1><i class="fas fa-edit"></i> Review Report</h1>
                        <p>Review and manage assigned case details</p>
                    </div>
                    <div>
                        <a href="../report-details.php?id=<?php echo $report_id; ?>" class="btn btn-secondary" target="_blank">
                            <i class="fas fa-external-link-alt"></i> View Public Page
                        </a>
                        <a href="my-reports.php" class="btn" style="margin-left: 0.5rem;">
                            <i class="fas fa-arrow-left"></i> Back to My Reports
                        </a>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <?php 
                    $errors = [
                        'not_assigned' => 'You are not assigned to this report.',
                        'invalid_report' => 'Invalid report ID.'
                    ];
                    echo $errors[$_GET['error']] ?? 'An error occurred.';
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="review-container">
                <!-- Left Column: Report Details -->
                <div>
                    <!-- Report Header -->
                    <div class="report-details-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <h2 style="margin: 0;">
                                <?php echo htmlspecialchars($report['report_id']); ?>
                                <span class="priority-badge-review priority-<?php echo strtolower($report['priority']); ?>">
                                    <?php echo ucfirst($report['priority']); ?>
                                </span>
                            </h2>
                            <div class="status-badge-review" style="background: <?php echo $current_status['color']; ?>;">
                                <i class="fas <?php echo $current_status['icon']; ?>"></i>
                                <?php echo $current_status['label']; ?>
                            </div>
                        </div>
                        
                        <div style="color: var(--gray); margin-bottom: 1rem;">
                            <i class="fas fa-calendar"></i> 
                            Submitted on <?php echo date('F j, Y', strtotime($report['created_at'])); ?>
                            <?php if ($report['anonymity_level'] !== 'anonymous'): ?>
                                | <i class="fas fa-user"></i> 
                                <?php echo htmlspecialchars($report['contact_name'] ?? 'Anonymous'); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Incident Details -->
                    <div class="report-details-section">
                        <h3 class="section-title">
                            <i class="fas fa-exclamation-circle"></i> Incident Details
                        </h3>
                        
                        <div class="detail-group">
                            <div class="detail-label">Incident Type</div>
                            <div class="detail-value">
                                <?php echo htmlspecialchars($report['incident_type']); ?>
                            </div>
                        </div>
                        
                        <?php if ($report['incident_date']): ?>
                        <div class="detail-group">
                            <div class="detail-label">Incident Date</div>
                            <div class="detail-value">
                                <?php echo date('F j, Y', strtotime($report['incident_date'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="detail-group">
                            <div class="detail-label">Description</div>
                            <div class="description-box">
                                <?php echo nl2br(htmlspecialchars($report['incident_description'])); ?>
                            </div>
                        </div>
                        
                        <?php if ($report['impact_statement']): ?>
                        <div class="detail-group">
                            <div class="detail-label">Impact Statement</div>
                            <div class="description-box">
                                <?php echo nl2br(htmlspecialchars($report['impact_statement'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Assignment Notes -->
                    <div class="report-details-section">
                        <h3 class="section-title">
                            <i class="fas fa-sticky-note"></i> Assignment Notes
                        </h3>
                        
                        <?php if ($report['assignment_notes']): ?>
                            <div class="description-box">
                                <?php echo nl2br(htmlspecialchars($report['assignment_notes'])); ?>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--gray); text-align: center; padding: 2rem;">
                                <i class="fas fa-sticky-note"></i> No assignment notes yet
                            </p>
                        <?php endif; ?>
                        
                        <!-- Add Assignment Notes Form -->
                        <form method="POST" style="margin-top: 1rem;">
                            <div class="form-group">
                                <label for="assignment_notes">Add/Update Assignment Notes</label>
                                <textarea id="assignment_notes" name="assignment_notes" 
                                          class="form-control" rows="3" 
                                          placeholder="Add notes about this assignment..."></textarea>
                            </div>
                            <button type="submit" name="add_assignment_note" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Notes
                            </button>
                        </form>
                    </div>
                    
                    <!-- Comments Section -->
                    <div class="report-details-section comments-section">
                        <h3 class="section-title">
                            <i class="fas fa-comments"></i> Comments
                            <span style="font-size: 0.9rem; color: var(--gray); font-weight: normal;">
                                (<?php echo count($comments); ?>)
                            </span>
                        </h3>
                        
                        <?php if (count($comments) > 0): ?>
                            <?php foreach ($comments as $comment): ?>
                            <div class="comment-item <?php echo $comment['is_internal'] ? 'internal-comment' : ''; ?>">
                                <div class="comment-header">
                                    <div>
                                        <span class="comment-author">
                                            <?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>
                                            <?php if ($comment['role']): ?>
                                                <small style="color: var(--gray);">(<?php echo ucfirst($comment['role']); ?>)</small>
                                            <?php endif; ?>
                                            <?php if ($comment['is_internal']): ?>
                                                <span style="background: #fbbf24; color: #92400e; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; margin-left: 0.5rem;">
                                                    Internal
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="comment-date">
                                        <?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="comment-content">
                                    <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-comments">
                                <i class="fas fa-comment-slash" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                <p>No comments yet. Be the first to add one!</p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Add Comment Form -->
                        <form method="POST" style="margin-top: 2rem;">
                            <div class="form-group">
                                <label for="comment">Add Comment</label>
                                <textarea id="comment" name="comment" 
                                          class="form-control" rows="4" 
                                          placeholder="Add your comment here..." required></textarea>
                            </div>
                            
                            <div class="toggle-switch">
                                <label class="switch">
                                    <input type="checkbox" name="is_internal">
                                    <span class="slider"></span>
                                </label>
                                <span class="toggle-label">Mark as internal comment (visible only to counselors and admins)</span>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="add_comment" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Post Comment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Right Column: Actions -->
                <div class="action-sidebar">
                    <!-- Status Update -->
                    <div class="action-card">
                        <h3 style="margin-bottom: 1rem; color: var(--primary);">
                            <i class="fas fa-sync"></i> Update Status
                        </h3>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label for="status">New Status</label>
                                <select id="status" name="status" class="form-control" required>
                                    <?php foreach ($status_options as $key => $option): ?>
                                    <option value="<?php echo $key; ?>" 
                                            <?php echo $key == $report['status'] ? 'selected' : ''; ?>
                                            style="color: <?php echo $option['color']; ?>;">
                                        <?php echo $option['label']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="status_notes">Status Notes (Optional)</label>
                                <textarea id="status_notes" name="status_notes" 
                                          class="form-control" rows="3"
                                          placeholder="Add notes about this status change..."></textarea>
                            </div>
                            
                            <button type="submit" name="update_status" class="btn btn-success btn-full">
                                <i class="fas fa-check"></i> Update Status
                            </button>
                        </form>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="action-card">
                        <h3 style="margin-bottom: 1rem; color: var(--primary);">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h3>
                        
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <a href="complete-report.php?id=<?php echo $report_id; ?>" 
                               class="btn btn-success">
                                <i class="fas fa-check-circle"></i> Mark as Complete
                            </a>
                            
                            <a href="calendar.php?report_id=<?php echo $report_id; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-calendar-plus"></i> Schedule Session
                            </a>
                            
                            <?php if ($user['role'] === 'admin'): ?>
                            <a href="../admin/assign-reports.php?report_id=<?php echo $report_id; ?>" 
                               class="btn btn-warning">
                                <i class="fas fa-user-plus"></i> Reassign Report
                            </a>
                            <?php endif; ?>
                            
                            <button onclick="window.print()" class="btn btn-secondary">
                                <i class="fas fa-print"></i> Print Report
                            </button>
                        </div>
                    </div>
                    
                    <!-- Report Information -->
                    <div class="action-card">
                        <h3 style="margin-bottom: 1rem; color: var(--primary);">
                            <i class="fas fa-info-circle"></i> Report Info
                        </h3>
                        
                        <div style="font-size: 0.9rem;">
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #e2e8f0;">
                                <span style="color: var(--gray);">Anonymity:</span>
                                <span><?php echo ucfirst($report['anonymity_level']); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #e2e8f0;">
                                <span style="color: var(--gray);">Support Requested:</span>
                                <span><?php echo $report['support_needed'] ? ucfirst(str_replace('_', ' ', $report['support_needed'])) : 'None'; ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #e2e8f0;">
                                <span style="color: var(--gray);">Risk Level:</span>
                                <span><?php echo ucfirst($report['risk_level']); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #e2e8f0;">
                                <span style="color: var(--gray);">Last Updated:</span>
                                <span><?php echo date('M j, Y', strtotime($report['updated_at'])); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; padding: 0.5rem 0;">
                                <span style="color: var(--gray);">Assignment Status:</span>
                                <span><?php echo $report['assignment_status'] ? ucfirst($report['assignment_status']) : 'Not assigned'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Support Resources -->
                    <div class="action-card">
                        <h3 style="margin-bottom: 1rem; color: var(--primary);">
                            <i class="fas fa-life-ring"></i> Support Resources
                        </h3>
                        
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <a href="resources.php" class="btn-link">
                                <i class="fas fa-book"></i> Counseling Guidelines
                            </a>
                            <a href="resources.php#trauma-informed" class="btn-link">
                                <i class="fas fa-heart"></i> Trauma-Informed Care
                            </a>
                            <a href="resources.php#crisis" class="btn-link">
                                <i class="fas fa-exclamation-triangle"></i> Crisis Intervention
                            </a>
                            <a href="case-notes.php?report_id=<?php echo $report_id; ?>" class="btn-link">
                                <i class="fas fa-file-medical"></i> Case Notes
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Update status color preview
        document.getElementById('status').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const color = getComputedStyle(selectedOption).color;
            this.style.borderColor = color;
            this.style.boxShadow = `0 0 0 2px ${color}20`;
        });
        
        // Initialize status color
        document.addEventListener('DOMContentLoaded', function() {
            const statusSelect = document.getElementById('status');
            if (statusSelect) {
                const selectedOption = statusSelect.options[statusSelect.selectedIndex];
                const color = getComputedStyle(selectedOption).color;
                statusSelect.style.borderColor = color;
                statusSelect.style.boxShadow = `0 0 0 2px ${color}20`;
            }
        });
        
        // Auto-expand textareas based on content
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Trigger once to set initial height
            textarea.dispatchEvent(new Event('input'));
        });
        
        // Confirm before marking as complete
        document.querySelector('a[href*="complete-report.php"]')?.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to mark this report as complete? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>