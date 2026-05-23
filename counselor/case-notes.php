<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
$user_id = $user['id'];

// Get assigned reports for dropdown
$reports_query = "SELECT r.id, r.report_id, r.incident_type 
                  FROM reports r
                  INNER JOIN counselor_assignments ca ON r.id = ca.report_id
                  WHERE ca.counselor_id = :user_id
                  AND ca.status = 'active'
                  ORDER BY r.report_id DESC";
$reports_stmt = $db->prepare($reports_query);
$reports_stmt->bindParam(':user_id', $user_id);
$reports_stmt->execute();
$assigned_reports = $reports_stmt->fetchAll();

// Handle note submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_note'])) {
        $report_id = $_POST['report_id'];
        $note_type = $_POST['note_type'];
        $content = $_POST['content'];
        $is_internal = isset($_POST['is_internal']) ? 1 : 0;
        
        $stmt = $db->prepare("
            INSERT INTO report_comments (report_id, user_id, comment, is_internal, is_system_note) 
            VALUES (?, ?, ?, ?, 0)
        ");
        
        if ($stmt->execute([$report_id, $user_id, $content, $is_internal])) {
            $_SESSION['success'] = "Case note added successfully!";
            header("Location: case-notes.php?report_id=" . $report_id);
            exit();
        }
    }
    
    if (isset($_POST['update_status'])) {
        $report_id = $_POST['report_id'];
        $status = $_POST['status'];
        $resolution_notes = $_POST['resolution_notes'] ?? '';
        
        $stmt = $db->prepare("
            UPDATE reports 
            SET status = ?, resolution_notes = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        
        if ($stmt->execute([$status, $resolution_notes, $report_id])) {
            $_SESSION['success'] = "Report status updated successfully!";
            header("Location: case-notes.php?report_id=" . $report_id);
            exit();
        }
    }
}

// Get selected report details
$selected_report_id = $_GET['report_id'] ?? ($assigned_reports[0]['id'] ?? null);
$selected_report = null;
$case_notes = [];

if ($selected_report_id) {
    // Get report details
    $report_stmt = $db->prepare("
        SELECT r.*, u.first_name, u.last_name, u.email
        FROM reports r
        LEFT JOIN users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $report_stmt->execute([$selected_report_id]);
    $selected_report = $report_stmt->fetch();
    
    // Get case notes
    $notes_stmt = $db->prepare("
        SELECT rc.*, u.first_name, u.last_name, u.role
        FROM report_comments rc
        LEFT JOIN users u ON rc.user_id = u.id
        WHERE rc.report_id = ?
        ORDER BY rc.created_at DESC
    ");
    $notes_stmt->execute([$selected_report_id]);
    $case_notes = $notes_stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Notes | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .case-container {
            display: grid;
            grid-template-columns: 800px 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 992px) {
            .case-container {
                grid-template-columns: 1fr;
            }
        }
        
        .case-sidebar {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .case-main {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .report-selector {
            margin-bottom: 1.5rem;
        }
        
        .case-info {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .note-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: white;
        }
        
        .note-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .note-author {
            font-weight: 600;
            color: var(--primary);
        }
        
        .note-date {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .note-type {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
        }
        
        .type-internal { background: #fef3c7; color: #92400e; }
        .type-client { background: #dbeafe; color: #1e40af; }
        .type-system { background: #f3f4f6; color: #6b7280; }
        
        .note-content {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #f1f5f9;
        }
        
        .note-form {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .internal-note {
            border-left: 4px solid #fbbf24;
            background: #fffbeb;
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
                <h1><i class="fas fa-file-medical"></i> Case Notes</h1>
                <p>Document case progress and add notes</p>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (count($assigned_reports) > 0): ?>
            <div class="case-container">
                <!-- Sidebar -->
                <div class="case-sidebar">
                    <h3 style="margin-bottom: 1rem;">Select Case</h3>
                    
                    <div class="report-selector">
                        <form method="GET">
                            <select name="report_id" class="form-control" onchange="this.form.submit()">
                                <?php foreach ($assigned_reports as $report): ?>
                                <option value="<?php echo $report['id']; ?>" 
                                        <?php echo $selected_report_id == $report['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($report['report_id']); ?> - 
                                    <?php echo htmlspecialchars($report['incident_type']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    
                    <?php if ($selected_report): ?>
                    <div class="case-info">
                        <h4>Case Information</h4>
                        <p><strong>Report ID:</strong> <?php echo htmlspecialchars($selected_report['report_id']); ?></p>
                        <p><strong>Incident Type:</strong> <?php echo htmlspecialchars($selected_report['incident_type']); ?></p>
                        <p><strong>Status:</strong> 
                            <span class="status-badge status-<?php echo str_replace('_', '-', $selected_report['status']); ?>">
                                <?php echo ucfirst($selected_report['status']); ?>
                            </span>
                        </p>
                        <p><strong>Priority:</strong> 
                            <span class="priority-badge priority-<?php echo strtolower($selected_report['priority']); ?>">
                                <?php echo ucfirst($selected_report['priority']); ?>
                            </span>
                        </p>
                        <p><strong>Reporter:</strong> 
                            <?php 
                            echo $selected_report['first_name'] ? 
                                htmlspecialchars($selected_report['first_name'] . ' ' . $selected_report['last_name']) : 
                                ($selected_report['email'] ?: 'Anonymous');
                            ?>
                        </p>
                        <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($selected_report['created_at'])); ?></p>
                        
                        <div style="margin-top: 1.5rem;">
                            <a href="report-details.php?id=<?php echo $selected_report['id']; ?>" 
                               class="btn btn-primary" target="_blank" style="width: 100%;">
                                <i class="fas fa-external-link-alt"></i> View Full Report
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Main Content -->
                <div class="case-main">
                    <?php if ($selected_report): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3>Case Notes & Documentation</h3>
                        <div>
                            <button onclick="showStatusModal()" class="btn btn-warning">
                                <i class="fas fa-sync"></i> Update Status
                            </button>
                        </div>
                    </div>
                    
                    <!-- Status Update Modal (Hidden by default) -->
                    <div id="statusModal" style="display: none; margin-bottom: 1.5rem; padding: 1.5rem; background: #fef3c7; border-radius: 8px; border: 1px solid #fbbf24;">
                        <h4><i class="fas fa-sync"></i> Update Case Status</h4>
                        <form method="POST">
                            <input type="hidden" name="report_id" value="<?php echo $selected_report['id']; ?>">
                            
                            <div class="form-group">
                                <label>New Status</label>
                                <select name="status" class="form-control" required>
                                    <option value="in_progress" <?php echo $selected_report['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="under_review" <?php echo $selected_report['status'] == 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                    <option value="resolved" <?php echo $selected_report['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="closed" <?php echo $selected_report['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Resolution Notes</label>
                                <textarea name="resolution_notes" class="form-control" rows="3" 
                                          placeholder="Describe the resolution or current status..."></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="update_status" class="btn btn-success">
                                    <i class="fas fa-check"></i> Update Status
                                </button>
                                <button type="button" onclick="hideStatusModal()" class="btn">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Existing Notes -->
                    <?php if (count($case_notes) > 0): ?>
                    <div style="margin-bottom: 2rem;">
                        <h4>Previous Notes</h4>
                        <?php foreach ($case_notes as $note): ?>
                        <div class="note-item <?php echo $note['is_internal'] ? 'internal-note' : ''; ?>">
                            <div class="note-header">
                                <div>
                                    <span class="note-author">
                                        <?php echo $note['first_name'] ? htmlspecialchars($note['first_name'] . ' ' . $note['last_name']) : 'System'; ?>
                                        <?php if ($note['role']): ?>
                                            <small>(<?php echo ucfirst($note['role']); ?>)</small>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($note['is_internal']): ?>
                                        <span class="note-type type-internal">Internal Note</span>
                                    <?php else: ?>
                                        <span class="note-type type-client">Client Communication</span>
                                    <?php endif; ?>
                                </div>
                                <div class="note-date">
                                    <?php echo date('M d, Y g:i A', strtotime($note['created_at'])); ?>
                                </div>
                            </div>
                            <div class="note-content">
                                <?php echo nl2br(htmlspecialchars($note['comment'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray); margin-bottom: 2rem;">
                        <i class="fas fa-sticky-note" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h4>No Case Notes Yet</h4>
                        <p>Add your first note to start documenting this case.</p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Add New Note Form -->
                    <div class="note-form">
                        <h4><i class="fas fa-plus-circle"></i> Add New Note</h4>
                        <form method="POST">
                            <input type="hidden" name="report_id" value="<?php echo $selected_report['id']; ?>">
                            
                            <div class="form-group">
                                <label>Note Type</label>
                                <select name="note_type" class="form-control">
                                    <option value="progress">Progress Update</option>
                                    <option value="communication">Client Communication</option>
                                    <option value="assessment">Case Assessment</option>
                                    <option value="recommendation">Recommendation</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Note Content *</label>
                                <textarea name="content" class="form-control" rows="4" required 
                                          placeholder="Document your observations, communications, or progress..."></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="checkbox" name="is_internal" value="1">
                                    <span>This is an internal note (not visible to client)</span>
                                </label>
                            </div>
                            
                            <button type="submit" name="add_note" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Note
                            </button>
                        </form>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 3rem; color: var(--gray);">
                        <i class="fas fa-folder-open" style="font-size: 4rem; margin-bottom: 1rem;"></i>
                        <h3>Select a Case</h3>
                        <p>Choose a case from the sidebar to view and add notes.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 3rem; background: white; border-radius: var(--radius); box-shadow: var(--shadow);">
                <i class="fas fa-folder-open" style="font-size: 4rem; color: var(--gray); margin-bottom: 1rem;"></i>
                <h3>No Assigned Cases</h3>
                <p>You don't have any assigned cases yet. Take on cases to start documenting notes.</p>
                <a href="available-reports.php" class="btn btn-primary" style="margin-top: 1rem;">
                    <i class="fas fa-search"></i> Find Available Reports
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        function showStatusModal() {
            document.getElementById('statusModal').style.display = 'block';
        }
        
        function hideStatusModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
    </script>
</body>
</html>