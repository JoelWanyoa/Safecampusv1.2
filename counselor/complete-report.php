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
    SELECT r.*, ca.id as assignment_id 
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resolution_notes = trim($_POST['resolution_notes']);
    $resolution_summary = trim($_POST['resolution_summary']);
    $follow_up_needed = isset($_POST['follow_up_needed']) ? 1 : 0;
    $follow_up_details = $follow_up_needed ? trim($_POST['follow_up_details']) : null;
    $recommendations = trim($_POST['recommendations']);
    
    // Validate required fields
    if (empty($resolution_summary)) {
        $error = "Resolution summary is required.";
    } else {
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Update report status and resolution details
            $stmt = $db->prepare("
                UPDATE reports 
                SET status = 'resolved', 
                    resolution_notes = ?,
                    resolution_date = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$resolution_notes, $report_id]);
            
            // Update counselor assignment status
            if ($report['assignment_id']) {
                $assign_stmt = $db->prepare("
                    UPDATE counselor_assignments 
                    SET status = 'completed', 
                        completed_at = NOW()
                    WHERE id = ?
                ");
                $assign_stmt->execute([$report['assignment_id']]);
            }
            
            // Add to report updates
            $update_stmt = $db->prepare("
                INSERT INTO report_updates (report_id, update_type, description, updated_by) 
                VALUES (?, 'Report Resolved', ?, ?)
            ");
            $description = "Report marked as resolved. " . substr($resolution_summary, 0, 200);
            $update_stmt->execute([$report_id, $description, $user_id]);
            
            // Add resolution comment
            $comment = "**Resolution Summary:**\n" . $resolution_summary;
            if ($resolution_notes) {
                $comment .= "\n\n**Detailed Notes:**\n" . $resolution_notes;
            }
            if ($recommendations) {
                $comment .= "\n\n**Recommendations:**\n" . $recommendations;
            }
            if ($follow_up_needed && $follow_up_details) {
                $comment .= "\n\n**Follow-up Needed:**\n" . $follow_up_details;
            }
            
            $comment_stmt = $db->prepare("
                INSERT INTO report_comments (report_id, user_id, comment, is_internal) 
                VALUES (?, ?, ?, 0)
            ");
            $comment_stmt->execute([$report_id, $user_id, $comment]);
            
            // Log activity
            logActivity($db, $user_id, 'report_resolved', 'Marked report as resolved', 'report', $report_id);
            
            // Create notification for user if not anonymous
            if ($report['user_id'] && $report['anonymity_level'] !== 'anonymous') {
                $notification_stmt = $db->prepare("
                    INSERT INTO notifications (user_id, title, message, type, related_id) 
                    VALUES (?, ?, ?, 'report', ?)
                ");
                $title = "Report Resolved: " . $report['report_id'];
                $message = "Your report has been resolved by your counselor. You can view the resolution details in your report.";
                $notification_stmt->execute([$report['user_id'], $title, $message, $report_id]);
            }
            
            // Commit transaction
            $db->commit();
            
            $_SESSION['success'] = "Report marked as resolved successfully!";
            header("Location: my-reports.php");
            exit();
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to complete report: " . $e->getMessage();
        }
    }
}

// Status options for resolution
$status_options = [
    'resolved' => ['label' => 'Resolved', 'color' => '#10b981', 'icon' => 'fa-check-circle', 'description' => 'Case has been successfully resolved'],
    'closed' => ['label' => 'Closed', 'color' => '#6b7280', 'icon' => 'fa-lock', 'description' => 'Case has been closed without further action']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Report | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .completion-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .completion-header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: var(--radius);
            color: white;
        }
        
        .completion-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .completion-steps {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .completion-step {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
            min-width: 200px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .step-content h4 {
            margin: 0 0 0.25rem 0;
            color: var(--dark);
        }
        
        .step-content p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .completion-form {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .form-section:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .section-title {
            color: var(--primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .toggle-group {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        
        .toggle-label {
            font-weight: 500;
            color: var(--dark);
        }
        
        .toggle-description {
            font-size: 0.9rem;
            color: var(--gray);
            margin-top: 0.25rem;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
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
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--success);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        .hidden-section {
            display: none;
            animation: fadeIn 0.5s ease-out;
        }
        
        .hidden-section.visible {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .warning-box {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .warning-icon {
            color: #d97706;
            font-size: 1.5rem;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .btn-cancel {
            background: #f3f4f6;
            color: var(--dark);
            border: 1px solid #d1d5db;
        }
        
        .btn-cancel:hover {
            background: #e5e7eb;
        }
        
        .report-info-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .report-info-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .report-id {
            font-family: monospace;
            font-weight: 600;
            color: var(--primary);
            font-size: 1.2rem;
        }
        
        .incident-type {
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.9rem;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .info-item {
            font-size: 0.9rem;
        }
        
        .info-label {
            color: var(--gray);
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            color: var(--dark);
            font-weight: 500;
        }
        
        .character-count {
            font-size: 0.85rem;
            color: var(--gray);
            text-align: right;
            margin-top: 0.25rem;
        }
        
        .character-count.warning {
            color: #ef4444;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Content -->
    <section class="dashboard-content">
        <div class="container">
            <div class="completion-container">
                <!-- Header -->
                <div class="completion-header">
                    <div class="completion-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h1>Complete Report</h1>
                    <p>Mark this case as resolved and provide resolution details</p>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Completion Steps -->
                <div class="completion-steps">
                    <div class="completion-step">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h4>Review Case</h4>
                            <p>Ensure all issues are addressed</p>
                        </div>
                    </div>
                    
                    <div class="completion-step">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h4>Document Resolution</h4>
                            <p>Provide detailed resolution summary</p>
                        </div>
                    </div>
                    
                    <div class="completion-step">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h4>Submit Completion</h4>
                            <p>Finalize and mark as resolved</p>
                        </div>
                    </div>
                </div>
                
                <!-- Report Information -->
                <div class="report-info-box">
                    <div class="report-info-header">
                        <div class="report-id"><?php echo htmlspecialchars($report['report_id']); ?></div>
                        <div class="incident-type"><?php echo htmlspecialchars($report['incident_type']); ?></div>
                    </div>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Submitted</div>
                            <div class="info-value"><?php echo date('M j, Y', strtotime($report['created_at'])); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Anonymity</div>
                            <div class="info-value"><?php echo ucfirst($report['anonymity_level']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Priority</div>
                            <div class="info-value"><?php echo ucfirst($report['priority']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Current Status</div>
                            <div class="info-value"><?php echo ucfirst($report['status']); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Warning -->
                <div class="warning-box">
                    <div class="warning-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <h4 style="margin: 0 0 0.5rem 0; color: #92400e;">Important Notice</h4>
                        <p style="margin: 0; color: #92400e;">
                            Once marked as resolved, this report will be moved to the completed cases section. 
                            Make sure all necessary actions have been taken and documentation is complete.
                        </p>
                    </div>
                </div>
                
                <!-- Completion Form -->
                <form method="POST" class="completion-form">
                    <!-- Resolution Summary -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-file-alt"></i> Resolution Summary
                        </h3>
                        
                        <div class="form-group">
                            <label for="resolution_summary">Summary of Resolution *</label>
                            <textarea id="resolution_summary" name="resolution_summary" 
                                      class="form-control" rows="4" 
                                      placeholder="Provide a clear summary of how this case was resolved..." 
                                      required></textarea>
                            <div class="character-count" id="summaryCount">0/500 characters</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="resolution_notes">Detailed Resolution Notes (Optional)</label>
                            <textarea id="resolution_notes" name="resolution_notes" 
                                      class="form-control" rows="6" 
                                      placeholder="Include any detailed notes, interventions, or actions taken..."></textarea>
                            <div class="character-count" id="notesCount">0/2000 characters</div>
                        </div>
                    </div>
                    
                    <!-- Follow-up -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-calendar-check"></i> Follow-up & Recommendations
                        </h3>
                        
                        <!-- Follow-up Toggle -->
                        <div class="toggle-group">
                            <div>
                                <div class="toggle-label">Follow-up Required</div>
                                <div class="toggle-description">
                                    Does this case require any follow-up actions or monitoring?
                                </div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="followUpToggle" name="follow_up_needed" value="1">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <!-- Follow-up Details (Hidden by default) -->
                        <div class="hidden-section" id="followUpSection">
                            <div class="form-group">
                                <label for="follow_up_details">Follow-up Details *</label>
                                <textarea id="follow_up_details" name="follow_up_details" 
                                          class="form-control" rows="4" 
                                          placeholder="Describe what follow-up is needed, by whom, and by when..."></textarea>
                                <div class="character-count" id="followUpCount">0/1000 characters</div>
                            </div>
                        </div>
                        
                        <!-- Recommendations -->
                        <div class="form-group">
                            <label for="recommendations">Recommendations for Prevention (Optional)</label>
                            <textarea id="recommendations" name="recommendations" 
                                      class="form-control" rows="4" 
                                      placeholder="Any recommendations for preventing similar incidents in the future..."></textarea>
                            <div class="character-count" id="recommendationsCount">0/1000 characters</div>
                        </div>
                    </div>
                    
                    <!-- Final Status -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-flag-checkered"></i> Final Status
                        </h3>
                        
                        <div class="status-options">
                            <?php foreach ($status_options as $key => $option): ?>
                            <div style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: <?php echo $option['color']; ?>10; border-radius: 8px; margin-bottom: 1rem; border: 2px solid <?php echo $key === 'resolved' ? $option['color'] : 'transparent'; ?>;">
                                <div style="color: <?php echo $option['color']; ?>; font-size: 1.5rem;">
                                    <i class="fas <?php echo $option['icon']; ?>"></i>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 600; color: <?php echo $option['color']; ?>;">
                                        <?php echo $option['label']; ?>
                                    </div>
                                    <div style="font-size: 0.9rem; color: var(--gray);">
                                        <?php echo $option['description']; ?>
                                    </div>
                                </div>
                                <div>
                                    <input type="radio" name="final_status" value="<?php echo $key; ?>" 
                                           id="status_<?php echo $key; ?>" 
                                           <?php echo $key === 'resolved' ? 'checked' : ''; ?>
                                           style="transform: scale(1.2);">
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="review-report.php?id=<?php echo $report_id; ?>" class="btn btn-cancel">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-success" onclick="return confirmCompletion()">
                            <i class="fas fa-check-circle"></i> Mark as Resolved
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        // Character counters
        function setupCharacterCounter(textareaId, counterId, maxLength) {
            const textarea = document.getElementById(textareaId);
            const counter = document.getElementById(counterId);
            
            textarea.addEventListener('input', function() {
                const length = this.value.length;
                counter.textContent = `${length}/${maxLength} characters`;
                
                if (length > maxLength * 0.9) {
                    counter.classList.add('warning');
                } else {
                    counter.classList.remove('warning');
                }
                
                if (length > maxLength) {
                    this.value = this.value.substring(0, maxLength);
                    counter.textContent = `${maxLength}/${maxLength} characters`;
                }
            });
            
            // Trigger once to initialize
            textarea.dispatchEvent(new Event('input'));
        }
        
        // Setup character counters
        setupCharacterCounter('resolution_summary', 'summaryCount', 500);
        setupCharacterCounter('resolution_notes', 'notesCount', 2000);
        setupCharacterCounter('follow_up_details', 'followUpCount', 1000);
        setupCharacterCounter('recommendations', 'recommendationsCount', 1000);
        
        // Follow-up toggle
        const followUpToggle = document.getElementById('followUpToggle');
        const followUpSection = document.getElementById('followUpSection');
        const followUpTextarea = document.getElementById('follow_up_details');
        
        followUpToggle.addEventListener('change', function() {
            if (this.checked) {
                followUpSection.classList.add('visible');
                followUpTextarea.required = true;
            } else {
                followUpSection.classList.remove('visible');
                followUpTextarea.required = false;
                followUpTextarea.value = '';
            }
        });
        
        // Auto-expand textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
            
            // Trigger once to set initial height
            setTimeout(() => {
                textarea.dispatchEvent(new Event('input'));
            }, 100);
        });
        
        // Confirmation before submission
        function confirmCompletion() {
            const summary = document.getElementById('resolution_summary').value.trim();
            
            if (!summary) {
                alert('Please provide a resolution summary before completing the report.');
                return false;
            }
            
            if (summary.length < 20) {
                alert('Resolution summary should be at least 20 characters long.');
                return false;
            }
            
            const confirmationMessage = 
                "⚠️ **Important:** This action cannot be undone.\n\n" +
                "The report will be marked as resolved and moved to completed cases.\n\n" +
                "Are you sure you want to mark this report as resolved?";
            
            return confirm(confirmationMessage);
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const summary = document.getElementById('resolution_summary').value.trim();
            const followUpChecked = document.getElementById('followUpToggle').checked;
            const followUpDetails = document.getElementById('follow_up_details').value.trim();
            
            if (!summary) {
                e.preventDefault();
                alert('Resolution summary is required.');
                document.getElementById('resolution_summary').focus();
                return false;
            }
            
            if (summary.length < 20) {
                e.preventDefault();
                alert('Resolution summary should be at least 20 characters long.');
                document.getElementById('resolution_summary').focus();
                return false;
            }
            
            if (followUpChecked && !followUpDetails) {
                e.preventDefault();
                alert('Please provide follow-up details when follow-up is required.');
                document.getElementById('follow_up_details').focus();
                return false;
            }
        });
        
        // Auto-save form data
        let formAutoSaveTimer;
        document.querySelectorAll('textarea, input').forEach(element => {
            element.addEventListener('input', function() {
                clearTimeout(formAutoSaveTimer);
                formAutoSaveTimer = setTimeout(saveFormData, 2000);
            });
        });
        
        function saveFormData() {
            const formData = {
                resolution_summary: document.getElementById('resolution_summary').value,
                resolution_notes: document.getElementById('resolution_notes').value,
                follow_up_needed: document.getElementById('followUpToggle').checked,
                follow_up_details: document.getElementById('follow_up_details').value,
                recommendations: document.getElementById('recommendations').value,
                timestamp: new Date().toISOString()
            };
            
            localStorage.setItem('report_completion_draft_' + <?php echo $report_id; ?>, JSON.stringify(formData));
        }
        
        // Load saved form data
        document.addEventListener('DOMContentLoaded', function() {
            const savedData = localStorage.getItem('report_completion_draft_' + <?php echo $report_id; ?>);
            
            if (savedData) {
                try {
                    const data = JSON.parse(savedData);
                    
                    if (confirm('Found saved draft data. Would you like to restore it?')) {
                        document.getElementById('resolution_summary').value = data.resolution_summary || '';
                        document.getElementById('resolution_notes').value = data.resolution_notes || '';
                        document.getElementById('followUpToggle').checked = data.follow_up_needed || false;
                        document.getElementById('follow_up_details').value = data.follow_up_details || '';
                        document.getElementById('recommendations').value = data.recommendations || '';
                        
                        // Trigger change events
                        document.getElementById('followUpToggle').dispatchEvent(new Event('change'));
                        document.querySelectorAll('textarea').forEach(textarea => {
                            textarea.dispatchEvent(new Event('input'));
                        });
                    }
                } catch (e) {
                    console.error('Failed to restore draft:', e);
                }
            }
            
            // Clear draft on successful submission
            document.querySelector('form').addEventListener('submit', function() {
                localStorage.removeItem('report_completion_draft_' + <?php echo $report_id; ?>);
            });
        });
    </script>
</body>
</html>