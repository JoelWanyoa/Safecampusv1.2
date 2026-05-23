<?php
// assign-report.php
require_once 'includes/session.php';
require_once 'config/database.php';

// Initialize database
$database = new Database();
$db = $database->getConnection();

// Check if user is admin or counselor
requireCounselorOrAdmin();

// Get report ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: reports.php");
    exit();
}

$report_id = intval($_GET['id']);

// Get report details
$stmt = $db->prepare("
    SELECT r.*, 
           u.first_name, u.last_name, u.email as reporter_email,
           ca.counselor_id, ca.assigned_at,
           cu.first_name as counselor_first_name, cu.last_name as counselor_last_name
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN counselor_assignments ca ON r.id = ca.report_id AND ca.status = 'active'
    LEFT JOIN users cu ON ca.counselor_id = cu.id
    WHERE r.id = ?
");

$stmt->execute([$report_id]);
$report = $stmt->fetch();

// Check if report exists
if (!$report) {
    header("Location: reports.php?error=Report not found");
    exit();
}

// Get all counselors
$counselors_stmt = $db->prepare("
    SELECT id, first_name, last_name, email, specialization, 
           (SELECT COUNT(*) FROM counselor_assignments 
            WHERE counselor_id = users.id AND status = 'active') as active_assignments
    FROM users 
    WHERE role = 'counselor' 
    ORDER BY first_name, last_name
");
$counselors_stmt->execute();
$counselors = $counselors_stmt->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCsrfToken($_POST['csrf_token'])) {
        header("Location: assign-report.php?id=$report_id&error=Invalid CSRF token");
        exit();
    }
    
    $action = sanitizeInput($_POST['action']);
    $counselor_id = isset($_POST['counselor_id']) ? intval($_POST['counselor_id']) : null;
    $assignment_note = sanitizeInput($_POST['assignment_note']);
    
    try {
        $db->beginTransaction();
        
        if ($action === 'assign') {
            if (!$counselor_id) {
                throw new Exception("Please select a counselor to assign");
            }
            
            // First, deactivate any existing active assignment
            $deactivate_stmt = $db->prepare("
                UPDATE counselor_assignments 
                SET status = 'inactive', updated_at = NOW() 
                WHERE report_id = ? AND status = 'active'
            ");
            $deactivate_stmt->execute([$report_id]);
            
            // Create new assignment
            $assign_stmt = $db->prepare("
                INSERT INTO counselor_assignments 
                (report_id, counselor_id, assigned_by, assignment_note, status, created_at) 
                VALUES (?, ?, ?, ?, 'active', NOW())
            ");
            $assign_stmt->execute([$report_id, $counselor_id, getCurrentUserId(), $assignment_note]);
            
            // Update report status if needed
            if ($report['status'] === 'submitted') {
                $update_stmt = $db->prepare("
                    UPDATE reports 
                    SET status = 'in_review', updated_at = NOW() 
                    WHERE id = ?
                ");
                $update_stmt->execute([$report_id]);
                
                // Log status change
                $history_stmt = $db->prepare("
                    INSERT INTO report_updates 
                    (report_id, user_id, update_note, old_status, new_status, updated_at) 
                    VALUES (?, ?, ?, ?, 'in_review', NOW())
                ");
                $history_stmt->execute([$report_id, getCurrentUserId(), "Report assigned for review. $assignment_note", $report['status']]);
            } else {
                // Log assignment without status change
                $history_stmt = $db->prepare("
                    INSERT INTO report_updates 
                    (report_id, user_id, update_note, updated_at) 
                    VALUES (?, ?, ?, NOW())
                ");
                $history_stmt->execute([$report_id, getCurrentUserId(), "Report reassigned. $assignment_note"]);
            }
            
            $action_message = "Report assigned successfully";
            
        } elseif ($action === 'unassign') {
            // Deactivate current assignment
            $unassign_stmt = $db->prepare("
                UPDATE counselor_assignments 
                SET status = 'inactive', updated_at = NOW() 
                WHERE report_id = ? AND status = 'active'
            ");
            $unassign_stmt->execute([$report_id]);
            
            // Log unassignment
            $history_stmt = $db->prepare("
                INSERT INTO report_updates 
                (report_id, user_id, update_note, updated_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $history_stmt->execute([$report_id, getCurrentUserId(), "Report unassigned. $assignment_note"]);
            
            $action_message = "Report unassigned successfully";
        }
        
        // Log activity
        logActivity($db, getCurrentUserId(), 'report_assignment', 
                   "$action report #{$report_id}", 'report', $report_id);
        
        $db->commit();
        
        // Redirect with success message
        header("Location: view-report.php?id=$report_id&success=" . urlencode($action_message));
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        header("Location: assign-report.php?id=$report_id&error=" . urlencode($e->getMessage()));
        exit();
    }
}

// Get current user
$current_user = getCurrentUser($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Report | SafeCampus Digital Protection Suite</title>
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
        
        .assign-report-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .report-card {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border-left: 5px solid var(--primary);
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .report-id {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
        }
        
        .report-status {
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            background: #dbeafe;
            color: #1e40af;
        }
        
        .report-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .detail-item {
            margin-bottom: 0.75rem;
        }
        
        .detail-label {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 0.25rem;
        }
        
        .detail-value {
            font-weight: 600;
            color: var(--dark);
        }
        
        .current-assignment {
            background: linear-gradient(135deg, #f0f9ff 0%, #f0f9ff 100%);
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .current-assignment h3 {
            color: var(--primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .assignment-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .counselor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .counselor-details {
            flex: 1;
        }
        
        .counselor-name {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }
        
        .counselor-email {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .assignment-date {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .assignment-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .form-container {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            color: var(--dark);
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.1);
        }
        
        .textarea-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .counselors-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        
        .counselor-option {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .counselor-option:last-child {
            border-bottom: none;
        }
        
        .counselor-option:hover {
            background: var(--light);
        }
        
        .counselor-option.selected {
            background: rgba(13, 148, 136, 0.1);
            border-left: 3px solid var(--primary);
        }
        
        .counselor-avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            flex-shrink: 0;
        }
        
        .counselor-info {
            flex: 1;
        }
        
        .counselor-workload {
            font-size: 0.85rem;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .workload-high { color: var(--danger); }
        .workload-medium { color: var(--warning); }
        .workload-low { color: var(--success); }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .radio-option:hover {
            border-color: var(--primary);
        }
        
        .radio-option.selected {
            background: rgba(13, 148, 136, 0.05);
            border-color: var(--primary);
        }
        
        .radio-input {
            margin: 0;
        }
        
        .radio-content {
            flex: 1;
        }
        
        .radio-title {
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: var(--dark);
        }
        
        .radio-description {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-family: inherit;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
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
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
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
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        @media (max-width: 768px) {
            .assign-report-container {
                padding: 1rem;
            }
            
            .report-card, .form-container {
                padding: 1.5rem;
            }
            
            .report-header {
                flex-direction: column;
            }
            
            .assignment-info {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/dashboard-navbar.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">Assign Report</h1>
            <p class="page-subtitle">Assign a counselor to report #<?php echo htmlspecialchars($report['report_id'] ?? $report['id']); ?></p>
        </div>
    </section>

    <div class="assign-report-container">
        <!-- Display error/success messages -->
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Report Information -->
        <div class="report-card">
            <div class="report-header">
                <div>
                    <h1 class="report-id"><?php echo htmlspecialchars($report['report_id'] ?? 'REPORT-' . $report['id']); ?></h1>
                    <p style="color: var(--gray); margin-top: 0.5rem;">
                        Submitted on <?php echo date('F j, Y', strtotime($report['created_at'])); ?>
                    </p>
                </div>
                
                <div>
                    <span class="report-status">
                        <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                    </span>
                </div>
            </div>
            
            <div class="report-details">
                <div class="detail-item">
                    <div class="detail-label">Incident Type</div>
                    <div class="detail-value">
                        <?php echo ucwords(str_replace('_', ' ', $report['incident_type'])); ?>
                    </div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Priority</div>
                    <div class="detail-value">
                        <span style="background: #e2e8f0; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                            <?php echo ucfirst($report['priority']); ?> Priority
                        </span>
                    </div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Reporter</div>
                    <div class="detail-value">
                        <?php if ($report['anonymity'] === 'anonymous'): ?>
                            Anonymous
                        <?php else: ?>
                            <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">Support Requested</div>
                    <div class="detail-value">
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
            
            <!-- Current Assignment (if any) -->
            <?php if ($report['counselor_id']): ?>
            <div class="current-assignment">
                <h3>
                    <i class="fas fa-user-check"></i> Currently Assigned To
                </h3>
                
                <div class="assignment-info">
                    <div class="counselor-avatar">
                        <?php 
                        $initials = substr($report['counselor_first_name'], 0, 1) . substr($report['counselor_last_name'], 0, 1);
                        echo strtoupper($initials);
                        ?>
                    </div>
                    
                    <div class="counselor-details">
                        <div class="counselor-name">
                            <?php echo htmlspecialchars($report['counselor_first_name'] . ' ' . $report['counselor_last_name']); ?>
                        </div>
                        <div class="counselor-email">
                            <?php echo htmlspecialchars($report['counselor_email']); ?>
                        </div>
                    </div>
                    
                    <div class="assignment-date">
                        Assigned on <?php echo date('M j, Y', strtotime($report['assigned_at'])); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Assignment Form -->
        <form method="POST" class="form-container">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            
            <!-- Action Selection -->
            <div class="form-group">
                <label class="form-label">Select Action</label>
                
                <div class="radio-option <?php echo !$report['counselor_id'] ? 'selected' : ''; ?>" 
                     onclick="selectAction('assign')">
                    <input type="radio" name="action" value="assign" 
                           class="radio-input" 
                           id="action_assign"
                           <?php echo !$report['counselor_id'] ? 'checked' : ''; ?>>
                    <div class="radio-content">
                        <div class="radio-title">
                            <?php echo $report['counselor_id'] ? 'Reassign Report' : 'Assign Report'; ?>
                        </div>
                        <div class="radio-description">
                            Select a counselor to handle this report
                        </div>
                    </div>
                </div>
                
                <?php if ($report['counselor_id']): ?>
                <div class="radio-option" onclick="selectAction('unassign')">
                    <input type="radio" name="action" value="unassign" 
                           class="radio-input" 
                           id="action_unassign">
                    <div class="radio-content">
                        <div class="radio-title">Unassign Report</div>
                        <div class="radio-description">
                            Remove current assignment without assigning to another counselor
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Counselor Selection (for assign action) -->
            <div id="counselorSelection" class="form-group" style="<?php echo $report['counselor_id'] ? 'display: none;' : ''; ?>">
                <label class="form-label">Select Counselor</label>
                
                <?php if (empty($counselors)): ?>
                    <div style="padding: 2rem; text-align: center; color: var(--gray); border: 2px dashed #e2e8f0; border-radius: 12px;">
                        <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <p>No counselors available. Please add counselors in the admin panel.</p>
                        <a href="admin/counselors.php" class="btn btn-primary" style="margin-top: 1rem;">
                            <i class="fas fa-user-plus"></i> Manage Counselors
                        </a>
                    </div>
                <?php else: ?>
                    <div class="counselors-list">
                        <?php foreach ($counselors as $counselor): ?>
                            <?php
                            $workload = intval($counselor['active_assignments']);
                            $workload_class = 'workload-low';
                            if ($workload > 10) $workload_class = 'workload-high';
                            elseif ($workload > 5) $workload_class = 'workload-medium';
                            
                            $initials = substr($counselor['first_name'], 0, 1) . substr($counselor['last_name'], 0, 1);
                            ?>
                            
                            <div class="counselor-option <?php echo ($counselor['id'] == $report['counselor_id']) ? 'selected' : ''; ?>"
                                 onclick="selectCounselor(<?php echo $counselor['id']; ?>)">
                                <div class="counselor-avatar-small">
                                    <?php echo strtoupper($initials); ?>
                                </div>
                                
                                <div class="counselor-info">
                                    <div style="font-weight: 600; margin-bottom: 0.25rem;">
                                        <?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?>
                                    </div>
                                    
                                    <div style="font-size: 0.9rem; color: var(--gray); margin-bottom: 0.25rem;">
                                        <?php echo htmlspecialchars($counselor['email']); ?>
                                    </div>
                                    
                                    <div class="counselor-workload <?php echo $workload_class; ?>">
                                        <i class="fas fa-briefcase"></i>
                                        <?php echo $workload; ?> active assignments
                                        <?php if ($counselor['specialization']): ?>
                                            • Specializes in: <?php echo htmlspecialchars($counselor['specialization']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <input type="radio" name="counselor_id" 
                                       value="<?php echo $counselor['id']; ?>"
                                       class="radio-input"
                                       <?php echo ($counselor['id'] == $report['counselor_id']) ? 'checked' : ''; ?>
                                       style="display: none;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="margin-top: 1rem; font-size: 0.9rem; color: var(--gray);">
                        <i class="fas fa-info-circle"></i>
                        Counselors are sorted by name. Workload indicators help balance assignments.
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Assignment Note -->
            <div class="form-group">
                <label class="form-label">Assignment Note</label>
                <textarea name="assignment_note" class="form-control textarea-control" 
                          placeholder="Add any notes or instructions for the assigned counselor..."></textarea>
                <div style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--gray);">
                    This note will be visible to the assigned counselor and added to the report history.
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-user-shield"></i>
                    <span id="submitText">
                        <?php echo $report['counselor_id'] ? 'Reassign Report' : 'Assign Report'; ?>
                    </span>
                </button>
                
                <a href="view-report.php?id=<?php echo $report_id; ?>" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                
                <a href="reports.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </form>
    </div>

    <!-- Footer -->
    <?php include 'includes/dashboard-footer.php'; ?>
    
    <script>
        // Handle action selection
        function selectAction(action) {
            const assignRadio = document.getElementById('action_assign');
            const unassignRadio = document.getElementById('action_unassign');
            const counselorSelection = document.getElementById('counselorSelection');
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            
            if (action === 'assign') {
                assignRadio.checked = true;
                counselorSelection.style.display = 'block';
                submitText.textContent = '<?php echo $report["counselor_id"] ? "Reassign Report" : "Assign Report"; ?>';
                submitBtn.innerHTML = '<i class="fas fa-user-shield"></i> ' + submitText.textContent;
            } else if (action === 'unassign') {
                unassignRadio.checked = true;
                counselorSelection.style.display = 'none';
                submitText.textContent = 'Unassign Report';
                submitBtn.innerHTML = '<i class="fas fa-user-minus"></i> ' + submitText.textContent;
            }
            
            // Update radio option styles
            document.querySelectorAll('.radio-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            const selectedOption = document.querySelector(`.radio-option input[value="${action}"]`).closest('.radio-option');
            selectedOption.classList.add('selected');
        }
        
        // Handle counselor selection
        function selectCounselor(counselorId) {
            // Update radio button
            document.querySelector(`input[name="counselor_id"][value="${counselorId}"]`).checked = true;
            
            // Update visual selection
            document.querySelectorAll('.counselor-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            const selectedOption = document.querySelector(`input[name="counselor_id"][value="${counselorId}"]`).closest('.counselor-option');
            selectedOption.classList.add('selected');
        }
        
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                const action = document.querySelector('input[name="action"]:checked').value;
                const counselorId = document.querySelector('input[name="counselor_id"]:checked');
                const assignmentNote = document.querySelector('textarea[name="assignment_note"]');
                
                let errors = [];
                
                if (action === 'assign') {
                    if (!counselorId) {
                        errors.push('Please select a counselor to assign');
                    }
                    
                    if (!assignmentNote.value.trim()) {
                        errors.push('Please provide an assignment note');
                    }
                }
                
                if (errors.length > 0) {
                    e.preventDefault();
                    alert('Please fix the following errors:\n\n• ' + errors.join('\n• '));
                }
            });
            
            // Auto-select current counselor if exists
            <?php if ($report['counselor_id']): ?>
                selectCounselor(<?php echo $report['counselor_id']; ?>);
            <?php endif; ?>
        });
    </script>
</body>
</html>