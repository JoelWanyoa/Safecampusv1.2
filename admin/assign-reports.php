<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Get unassigned reports
$unassigned_reports = $db->query("
    SELECT r.*, u.first_name, u.last_name, u.email
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.assigned_to IS NULL 
    AND r.status IN ('submitted', 'under_review')
    ORDER BY r.priority DESC, r.created_at ASC
")->fetchAll();

// Get available counselors
$counselors = $db->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM reports r WHERE r.assigned_to = u.id AND r.status NOT IN ('resolved', 'closed')) as current_cases
    FROM users u
    WHERE u.role IN ('counselor', 'admin') 
    AND u.is_active = 1
    ORDER BY u.specialization, current_cases ASC
")->fetchAll();

// Handle report assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_report'])) {
    $report_id = $_POST['report_id'];
    $counselor_id = $_POST['counselor_id'];
    $assignment_notes = $_POST['assignment_notes'] ?? '';
    
    try {
        $db->beginTransaction();
        
        // Update report assignment
        $stmt = $db->prepare("
            UPDATE reports 
            SET assigned_to = ?, status = 'in_progress', assignment_notes = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$counselor_id, $assignment_notes, $report_id]);
        
        // Add to counselor_assignments table
        $stmt2 = $db->prepare("
            INSERT INTO counselor_assignments (report_id, counselor_id, assigned_by, status) 
            VALUES (?, ?, ?, 'active')
        ");
        $stmt2->execute([$report_id, $counselor_id, $user['id']]);
        
        // Log the action
        $stmt3 = $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
        $stmt3->execute([$user['id'], 'report_assigned', "Report ID: $report_id assigned to counselor ID: $counselor_id"]);
        
        $db->commit();
        
        $_SESSION['success'] = "Report assigned successfully!";
        header("Location: assign-reports.php?assigned=1");
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Failed to assign report: " . $e->getMessage();
    }
}

// Handle bulk assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_assign'])) {
    $report_ids = $_POST['report_ids'] ?? [];
    $counselor_id = $_POST['bulk_counselor_id'];
    
    if (!empty($report_ids) && $counselor_id) {
        try {
            $db->beginTransaction();
            
            $success_count = 0;
            $failed_reports = [];
            
            foreach ($report_ids as $report_id) {
                // Check if report exists and is still unassigned
                $check_stmt = $db->prepare("SELECT id FROM reports WHERE id = ? AND assigned_to IS NULL AND status IN ('submitted', 'under_review')");
                $check_stmt->execute([$report_id]);
                
                if ($check_stmt->fetch()) {
                    // Update report assignment
                    $update_stmt = $db->prepare("
                        UPDATE reports 
                        SET assigned_to = ?, status = 'in_progress', updated_at = NOW() 
                        WHERE id = ?
                    ");
                    $update_result = $update_stmt->execute([$counselor_id, $report_id]);
                    
                    if ($update_result) {
                        // Add to counselor_assignments table
                        $assign_stmt = $db->prepare("
                            INSERT INTO counselor_assignments (report_id, counselor_id, assigned_by, status) 
                            VALUES (?, ?, ?, 'active')
                        ");
                        $assign_stmt->execute([$report_id, $counselor_id, $user['id']]);
                        
                        $success_count++;
                    } else {
                        $failed_reports[] = $report_id;
                    }
                } else {
                    $failed_reports[] = $report_id;
                }
            }
            
            // Log the bulk action
            if ($success_count > 0) {
                $log_stmt = $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)");
                $log_stmt->execute([
                    $user['id'], 
                    'bulk_report_assignment', 
                    "$success_count reports assigned to counselor ID: $counselor_id"
                ]);
            }
            
            $db->commit();
            
            if ($success_count > 0) {
                $message = "$success_count report(s) assigned successfully!";
                if (!empty($failed_reports)) {
                    $message .= " Failed to assign " . count($failed_reports) . " report(s).";
                }
                $_SESSION['success'] = $message;
            } else {
                $_SESSION['error'] = "Failed to assign any reports. They may have already been assigned or don't exist.";
            }
            
            header("Location: assign-reports.php");
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $_SESSION['error'] = "Bulk assignment failed: " . $e->getMessage();
            header("Location: assign-reports.php");
            exit();
        }
    } else {
        $_SESSION['error'] = "Please select reports and a counselor for bulk assignment.";
        header("Location: assign-reports.php");
        exit();
    }
}

// Display session messages
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Reports | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .assign-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 992px) {
            .assign-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .unassigned-reports {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .report-list {
            max-height: 500px;
            overflow-y: auto;
            margin-top: 1rem;
        }
        
        .report-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: var(--light);
            transition: all 0.3s ease;
        }
        
        .report-item:hover {
            border-color: var(--primary);
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.1);
        }
        
        .report-item.selected {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.05);
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.5rem;
        }
        
        .report-id {
            font-weight: 600;
            color: var(--dark);
        }
        
        .report-priority {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .priority-high { background: #fee2e2; color: #991b1b; }
        .priority-medium { background: #fef3c7; color: #92400e; }
        .priority-low { background: #d1fae5; color: #065f46; }
        
        .report-details {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 0.5rem;
        }
        
        .report-type {
            font-weight: 500;
            color: var(--dark);
        }
        
        .bulk-actions {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .bulk-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        @media (max-width: 768px) {
            .bulk-form {
                grid-template-columns: 1fr;
            }
        }
        
        .counselor-selection {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .counselor-list {
            margin-top: 1rem;
        }
        
        .counselor-item {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .counselor-item:hover {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.05);
        }
        
        .counselor-item.selected {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.1);
        }
        
        .counselor-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .counselor-name {
            font-weight: 600;
            color: var(--dark);
        }
        
        .counselor-stats {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
        }
        
        .stat {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .stat-value {
            font-weight: 700;
            font-size: 1.2rem;
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        .assignment-form {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-top: 1.5rem;
            display: none;
        }
        
        .assignment-form.active {
            display: block;
        }
        
        .btn-assign {
            background: var(--success);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            width: 100%;
        }
        
        .btn-bulk-assign {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-select {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            padding: 0.5rem;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .checkbox-select:hover {
            background: #f9fafb;
            border-color: var(--primary);
        }
        
        .checkbox-select input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .checkbox-select label {
            cursor: pointer;
            margin: 0;
            flex: 1;
            font-size: 0.9rem;
        }
        
        .bulk-select-all {
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: #f9fafb;
            border-radius: 4px;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            font-weight: 500;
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
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .btn-cancel {
            background: #f3f4f6;
            color: var(--dark);
            border: 1px solid #d1d5db;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            flex: 1;
        }
        
        .btn-cancel:hover {
            background: #e5e7eb;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Assign Reports -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-tasks"></i> Assign Reports</h1>
                <p>Assign unassigned reports to counselors</p>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['assigned'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Report assigned successfully!
            </div>
            <?php endif; ?>
            
            <!-- Bulk Assignment -->
            <div class="bulk-actions">
                <h3><i class="fas fa-users"></i> Bulk Assignment</h3>
                <form method="POST" class="bulk-form" id="bulkForm">
                    <div>
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">
                            Select Reports (<?php echo count($unassigned_reports); ?> available):
                        </label>
                        
                        <?php if (empty($unassigned_reports)): ?>
                        <div style="padding: 1rem; background: #f9fafb; border-radius: 4px; color: var(--gray);">
                            <i class="fas fa-info-circle"></i> No unassigned reports available.
                        </div>
                        <?php else: ?>
                        <div class="bulk-select-all">
                            <input type="checkbox" id="selectAllReports">
                            <label for="selectAllReports" style="margin: 0; font-weight: 500;">
                                Select All Reports
                            </label>
                        </div>
                        
                        <div class="report-list" style="max-height: 200px;">
                            <?php foreach ($unassigned_reports as $report): ?>
                            <div class="checkbox-select">
                                <input type="checkbox" 
                                       name="report_ids[]" 
                                       value="<?php echo $report['id']; ?>"
                                       id="bulk_<?php echo $report['id']; ?>"
                                       class="report-checkbox">
                                <label for="bulk_<?php echo $report['id']; ?>">
                                    <span style="font-weight: 500; color: var(--dark);">
                                        <?php echo htmlspecialchars($report['report_id']); ?>
                                    </span>
                                    - <?php echo htmlspecialchars($report['incident_type']); ?>
                                    <br>
                                    <small style="color: var(--gray);">
                                        Submitted by: <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name'] ?? 'Anonymous User'); ?>
                                        | <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                                    </small>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <label for="bulk_counselor_id" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">
                            Assign to Counselor:
                        </label>
                        <select name="bulk_counselor_id" id="bulk_counselor_id" class="form-control" required>
                            <option value="">Select Counselor</option>
                            <?php foreach ($counselors as $counselor): 
                                $load_percentage = min(100, ($counselor['current_cases'] / ($counselor['max_cases'] ?: 10)) * 100);
                                $available_capacity = ($counselor['max_cases'] ?: 10) - $counselor['current_cases'];
                            ?>
                            <option value="<?php echo $counselor['id']; ?>"
                                    data-load="<?php echo $load_percentage; ?>"
                                    data-available="<?php echo $available_capacity; ?>">
                                <?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?>
                                (<?php echo $available_capacity; ?> available slots)
                                - <?php echo round($load_percentage); ?>% load
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--gray);" id="counselorInfo"></div>
                    </div>
                    
                    <div>
                        <button type="submit" 
                                name="bulk_assign" 
                                class="btn-bulk-assign"
                                <?php echo empty($unassigned_reports) ? 'disabled' : ''; ?>>
                            <i class="fas fa-user-plus"></i> Bulk Assign
                            <span id="selectedCount">(0 selected)</span>
                        </button>
                        <div style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--gray);">
                            Select reports and a counselor to enable
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="assign-grid">
                <!-- Unassigned Reports -->
                <div class="unassigned-reports">
                    <h3><i class="fas fa-inbox"></i> Unassigned Reports (<?php echo count($unassigned_reports); ?>)</h3>
                    <?php if (empty($unassigned_reports)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <i class="fas fa-check-circle" style="font-size: 3rem; color: #d1fae5; margin-bottom: 1rem;"></i>
                        <p style="font-size: 1.1rem; margin-bottom: 0.5rem;">All reports have been assigned!</p>
                        <p>No unassigned reports at the moment.</p>
                    </div>
                    <?php else: ?>
                    <div class="report-list">
                        <?php foreach ($unassigned_reports as $report): 
                            $priority_class = 'priority-' . strtolower($report['priority']);
                            $priority_text = ucfirst($report['priority']);
                        ?>
                        <div class="report-item" id="report-<?php echo $report['id']; ?>">
                            <div class="report-header">
                                <div class="report-id"><?php echo htmlspecialchars($report['report_id']); ?></div>
                                <div class="report-priority <?php echo $priority_class; ?>">
                                    <?php echo $priority_text; ?>
                                </div>
                            </div>
                            
                            <div class="report-details">
                                <div class="report-type"><?php echo htmlspecialchars($report['incident_type']); ?></div>
                                <div>
                                    <i class="fas fa-user"></i> 
                                    <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name'] ?? 'Anonymous User'); ?>
                                </div>
                                <div>
                                    <i class="far fa-calendar"></i> 
                                    <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                                <button type="button" 
                                        onclick="selectReport(<?php echo $report['id']; ?>, '<?php echo addslashes($report['report_id']); ?>', '<?php echo addslashes($report['incident_type']); ?>')"
                                        class="btn btn-small btn-primary">
                                    <i class="fas fa-user-plus"></i> Assign
                                </button>
                                <a href="../report-details.php?id=<?php echo $report['id']; ?>" 
                                   class="btn btn-small btn-secondary" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Counselors -->
                <div class="counselor-selection">
                    <h3><i class="fas fa-user-shield"></i> Available Counselors (<?php echo count($counselors); ?>)</h3>
                    <?php if (empty($counselors)): ?>
                    <div style="text-align: center; padding: 2rem; color: var(--gray);">
                        <i class="fas fa-user-slash" style="font-size: 3rem; color: #f3f4f6; margin-bottom: 1rem;"></i>
                        <p style="font-size: 1.1rem; margin-bottom: 0.5rem;">No counselors available</p>
                        <p>All counselors are at full capacity or inactive.</p>
                    </div>
                    <?php else: ?>
                    <div class="counselor-list">
                        <?php foreach ($counselors as $counselor): 
                            $load_percentage = min(100, ($counselor['current_cases'] / ($counselor['max_cases'] ?: 10)) * 100);
                            $available_capacity = ($counselor['max_cases'] ?: 10) - $counselor['current_cases'];
                            
                            // Determine load color
                            $load_color = '#10b981'; // Green
                            if ($load_percentage > 70) $load_color = '#f59e0b'; // Yellow
                            if ($load_percentage > 85) $load_color = '#ef4444'; // Red
                        ?>
                        <div class="counselor-item" 
                             id="counselor-<?php echo $counselor['id']; ?>"
                             onclick="selectCounselor(<?php echo $counselor['id']; ?>, '<?php echo addslashes($counselor['first_name'] . ' ' . $counselor['last_name']); ?>')">
                            <div class="counselor-info">
                                <div>
                                    <div class="counselor-name">
                                        <?php echo htmlspecialchars($counselor['first_name'] . ' ' . $counselor['last_name']); ?>
                                    </div>
                                    <div style="font-size: 0.875rem; color: var(--gray);">
                                        <i class="fas fa-graduation-cap"></i> 
                                        <?php echo htmlspecialchars($counselor['specialization'] ?? 'General Counselor'); ?>
                                    </div>
                                </div>
                                
                                <div class="counselor-stats">
                                    <div class="stat">
                                        <div class="stat-value" style="color: <?php echo $load_color; ?>;">
                                            <?php echo $counselor['current_cases']; ?>
                                        </div>
                                        <div class="stat-label">Active</div>
                                    </div>
                                    <div class="stat">
                                        <div class="stat-value"><?php echo $available_capacity; ?></div>
                                        <div class="stat-label">Available</div>
                                    </div>
                                    <div class="stat">
                                        <div class="stat-value"><?php echo round($load_percentage); ?>%</div>
                                        <div class="stat-label">Load</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="progress-bar" style="margin-top: 0.5rem; background: #e5e7eb;">
                                <div class="progress-fill" style="width: <?php echo $load_percentage; ?>%; background: <?php echo $load_color; ?>;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Assignment Form -->
            <div class="assignment-form" id="assignmentForm">
                <form method="POST" action="">
                    <input type="hidden" name="report_id" id="selectedReportId">
                    <input type="hidden" name="counselor_id" id="selectedCounselorId">
                    
                    <h3><i class="fas fa-paper-plane"></i> Assign Report</h3>
                    <div class="form-group">
                        <div style="margin-bottom: 1rem; padding: 1rem; background: #f9fafb; border-radius: 4px;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                <i class="fas fa-file-alt" style="color: var(--primary);"></i>
                                <span style="font-weight: 500;">Report:</span>
                                <span id="selectedReportInfo" style="font-weight: 600;"></span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-user-shield" style="color: var(--primary);"></i>
                                <span style="font-weight: 500;">Counselor:</span>
                                <span id="selectedCounselorInfo" style="font-weight: 600;"></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="assignment_notes" style="font-weight: 500;">
                            <i class="fas fa-sticky-note"></i> Assignment Notes (Optional)
                        </label>
                        <textarea name="assignment_notes" id="assignment_notes" 
                                  class="form-control" rows="3"
                                  placeholder="Add any specific instructions for the counselor..."></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="assign_report" class="btn-assign">
                            <i class="fas fa-check"></i> Confirm Assignment
                        </button>
                        <button type="button" onclick="resetSelection()" class="btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        let selectedReportId = null;
        let selectedCounselorId = null;
        let selectedReportsCount = 0;
        
        // Single report selection
        function selectReport(reportId, reportCode, reportType) {
            selectedReportId = reportId;
            
            // Update UI
            document.querySelectorAll('.report-item').forEach(item => {
                item.classList.remove('selected');
            });
            document.getElementById(`report-${reportId}`).classList.add('selected');
            
            // Update assignment form
            document.getElementById('selectedReportId').value = reportId;
            document.getElementById('selectedReportInfo').textContent = `${reportCode} - ${reportType}`;
            
            if (selectedCounselorId) {
                showAssignmentForm();
            }
        }
        
        // Single counselor selection
        function selectCounselor(counselorId, counselorName) {
            selectedCounselorId = counselorId;
            
            // Update UI
            document.querySelectorAll('.counselor-item').forEach(item => {
                item.classList.remove('selected');
            });
            document.getElementById(`counselor-${counselorId}`).classList.add('selected');
            
            // Update assignment form
            document.getElementById('selectedCounselorId').value = counselorId;
            document.getElementById('selectedCounselorInfo').textContent = counselorName;
            
            if (selectedReportId) {
                showAssignmentForm();
            }
        }
        
        function showAssignmentForm() {
            document.getElementById('assignmentForm').classList.add('active');
            window.scrollTo({
                top: document.getElementById('assignmentForm').offsetTop - 20,
                behavior: 'smooth'
            });
        }
        
        function resetSelection() {
            selectedReportId = null;
            selectedCounselorId = null;
            
            document.querySelectorAll('.report-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            document.querySelectorAll('.counselor-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            document.getElementById('assignmentForm').classList.remove('active');
        }
        
        // Bulk assignment functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Select all reports checkbox
            const selectAllCheckbox = document.getElementById('selectAllReports');
            const reportCheckboxes = document.querySelectorAll('.report-checkbox');
            const bulkCounselorSelect = document.getElementById('bulk_counselor_id');
            const bulkAssignButton = document.querySelector('[name="bulk_assign"]');
            const selectedCountSpan = document.getElementById('selectedCount');
            const counselorInfoDiv = document.getElementById('counselorInfo');
            
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', function() {
                    reportCheckboxes.forEach(checkbox => {
                        checkbox.checked = this.checked;
                    });
                    updateSelectedCount();
                    updateBulkButtonState();
                });
            }
            
            // Update selected count when checkboxes change
            reportCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateSelectedCount();
                    updateBulkButtonState();
                    
                    // Update select all checkbox state
                    if (selectAllCheckbox) {
                        const allChecked = [...reportCheckboxes].every(cb => cb.checked);
                        const someChecked = [...reportCheckboxes].some(cb => cb.checked);
                        selectAllCheckbox.checked = allChecked;
                        selectAllCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            });
            
            // Update counselor info when selection changes
            if (bulkCounselorSelect) {
                bulkCounselorSelect.addEventListener('change', function() {
                    updateBulkButtonState();
                    updateCounselorInfo();
                });
            }
            
            // Update selected count
            function updateSelectedCount() {
                const selected = document.querySelectorAll('.report-checkbox:checked').length;
                selectedReportsCount = selected;
                if (selectedCountSpan) {
                    selectedCountSpan.textContent = `(${selected} selected)`;
                }
            }
            
            // Update counselor info display
            function updateCounselorInfo() {
                if (!bulkCounselorSelect || !counselorInfoDiv) return;
                
                const selectedOption = bulkCounselorSelect.options[bulkCounselorSelect.selectedIndex];
                if (selectedOption.value) {
                    const load = selectedOption.getAttribute('data-load');
                    const available = selectedOption.getAttribute('data-available');
                    
                    let message = '';
                    if (available < selectedReportsCount) {
                        message = `<span style="color: #ef4444;"><i class="fas fa-exclamation-triangle"></i> Warning: Counselor has only ${available} available slots for ${selectedReportsCount} reports</span>`;
                    } else if (parseFloat(load) > 85) {
                        message = `<span style="color: #f59e0b;"><i class="fas fa-exclamation-circle"></i> High workload: ${load}% load</span>`;
                    } else {
                        message = `<span style="color: #10b981;"><i class="fas fa-check-circle"></i> Suitable: ${available} slots available, ${load}% load</span>`;
                    }
                    
                    counselorInfoDiv.innerHTML = message;
                } else {
                    counselorInfoDiv.innerHTML = '';
                }
            }
            
            // Update bulk assign button state
            function updateBulkButtonState() {
                const hasSelectedReports = selectedReportsCount > 0;
                const hasSelectedCounselor = bulkCounselorSelect && bulkCounselorSelect.value;
                
                if (bulkAssignButton) {
                    bulkAssignButton.disabled = !(hasSelectedReports && hasSelectedCounselor);
                    bulkAssignButton.title = hasSelectedReports && hasSelectedCounselor 
                        ? `Assign ${selectedReportsCount} report(s) to selected counselor`
                        : 'Please select reports and a counselor';
                }
            }
            
            // Prevent form submission if no reports selected
            const bulkForm = document.getElementById('bulkForm');
            if (bulkForm) {
                bulkForm.addEventListener('submit', function(e) {
                    const hasSelectedReports = selectedReportsCount > 0;
                    const hasSelectedCounselor = bulkCounselorSelect && bulkCounselorSelect.value;
                    
                    if (!hasSelectedReports || !hasSelectedCounselor) {
                        e.preventDefault();
                        alert('Please select at least one report and a counselor for bulk assignment.');
                        return false;
                    }
                    
                    // Confirm bulk assignment
                    if (selectedReportsCount > 5) {
                        const confirmed = confirm(`Are you sure you want to assign ${selectedReportsCount} reports to the selected counselor?`);
                        if (!confirmed) {
                            e.preventDefault();
                            return false;
                        }
                    }
                    
                    return true;
                });
            }
            
            // Initialize counts
            updateSelectedCount();
            updateBulkButtonState();
        });
    </script>
</body>
</html>