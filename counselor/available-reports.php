<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Get available reports (unassigned or matching counselor specialization)
$query = "SELECT r.*, 
                 u.first_name, u.last_name, u.email,
                 TIMESTAMPDIFF(HOUR, r.created_at, NOW()) as hours_ago
          FROM reports r
          LEFT JOIN users u ON r.user_id = u.id
          LEFT JOIN counselor_assignments ca ON r.id = ca.report_id AND ca.status = 'active'
          WHERE ca.id IS NULL  -- Not already assigned
          AND r.status IN ('submitted', 'under_review')
          AND (r.assigned_to IS NULL OR r.assigned_to = 0)
          ORDER BY r.priority DESC, r.created_at ASC";

$reports = $db->query($query)->fetchAll();

// Handle report claim
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_report'])) {
    $report_id = $_POST['report_id'];
    
    // Check if report is still available
    $check_stmt = $db->prepare("SELECT * FROM reports WHERE id = ? AND (assigned_to IS NULL OR assigned_to = 0)");
    $check_stmt->execute([$report_id]);
    
    if ($check_stmt->rowCount() > 0) {
        // Update report assignment
        $update_stmt = $db->prepare("
            UPDATE reports 
            SET assigned_to = ?, status = 'in_progress', updated_at = NOW() 
            WHERE id = ?
        ");
        
        if ($update_stmt->execute([$user['id'], $report_id])) {
            // Add to counselor_assignments table
            $assignment_stmt = $db->prepare("
                INSERT INTO counselor_assignments (report_id, counselor_id, assigned_by, assignment_reason, status) 
                VALUES (?, ?, ?, 'Self-assigned', 'active')
            ");
            $assignment_stmt->execute([$report_id, $user['id'], $user['id']]);
            
            // Log the action
            $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
                ->execute([$user['id'], 'report_claimed', "Report ID: $report_id claimed by counselor"]);
            
            $_SESSION['success'] = "Report claimed successfully!";
            header("Location: available-reports.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Reports | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .urgency-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .urgency-critical {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            animation: pulse 2s infinite;
        }
        
        .urgency-high {
            background: #fed7aa;
            color: #9a3412;
            border: 1px solid #fdba74;
        }
        
        .urgency-medium {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        
        .urgency-low {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .report-match {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(34, 197, 94, 0.05) 100%);
            border: 1px solid rgba(34, 197, 94, 0.2);
        }
        
        .claim-form {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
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
                <h1><i class="fas fa-search"></i> Available Reports</h1>
                <p>Claim new cases to provide support</p>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="stats-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--primary);"><?php echo count($reports); ?></div>
                    <div class="stat-label">Available Reports</div>
                </div>
                <?php
                // Count by priority
                $priority_counts = [
                    'urgent' => 0,
                    'high' => 0,
                    'medium' => 0,
                    'low' => 0
                ];
                
                foreach ($reports as $report) {
                    $priority = strtolower($report['priority']);
                    if (isset($priority_counts[$priority])) {
                        $priority_counts[$priority]++;
                    } else {
                        $priority_counts[$priority] = 1;
                    }
                }
                ?>
                <div class="stat-card">
                    <div class="stat-value" style="color: #991b1b;"><?php echo $priority_counts['urgent'] + $priority_counts['high']; ?></div>
                    <div class="stat-label">Urgent/High Priority</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--warning);"><?php echo $priority_counts['medium']; ?></div>
                    <div class="stat-label">Medium Priority</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--success);"><?php echo $priority_counts['low']; ?></div>
                    <div class="stat-label">Low Priority</div>
                </div>
            </div>
            
            <!-- Reports Grid -->
            <?php if (count($reports) > 0): ?>
            <div class="reports-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem;">
                <?php foreach ($reports as $report): 
                    $hours_ago = $report['hours_ago'];
                    $urgency = '';
                    if ($hours_ago < 24) {
                        $urgency = 'low';
                    } elseif ($hours_ago < 48) {
                        $urgency = 'medium';
                    } elseif ($hours_ago < 72) {
                        $urgency = 'high';
                    } else {
                        $urgency = 'critical';
                    }
                    
                    $priority_class = '';
                    switch (strtolower($report['priority'])) {
                        case 'urgent': $priority_class = 'priority-high'; break;
                        case 'high': $priority_class = 'priority-high'; break;
                        case 'medium': $priority_class = 'priority-medium'; break;
                        case 'low': $priority_class = 'priority-low'; break;
                    }
                    
                    $reporter_name = $report['first_name'] ? 
                        $report['first_name'] . ' ' . $report['last_name'] : 
                        ($report['email'] ?: 'Anonymous');
                        
                    // Check if report matches counselor specialization
                    $specialization_match = false;
                    if ($user['specialization'] && strpos(strtolower($report['incident_type']), strtolower($user['specialization'])) !== false) {
                        $specialization_match = true;
                    }
                ?>
                <div class="report-item <?php echo $specialization_match ? 'report-match' : ''; ?>" style="background: white; padding: 1.5rem; border-radius: var(--radius); box-shadow: var(--shadow);">
                    <div class="report-header" style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div>
                            <strong style="font-size: 1.1rem;"><?php echo htmlspecialchars($report['report_id']); ?></strong>
                            <div style="margin-top: 0.25rem;">
                                <span class="priority-badge <?php echo $priority_class; ?>">
                                    <?php echo ucfirst($report['priority']); ?>
                                </span>
                                <span class="urgency-badge urgency-<?php echo $urgency; ?>">
                                    <i class="fas fa-clock"></i>
                                    <?php 
                                    if ($hours_ago < 1) echo 'Just now';
                                    elseif ($hours_ago < 24) echo $hours_ago . 'h ago';
                                    else echo floor($hours_ago / 24) . 'd ago';
                                    ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($specialization_match): ?>
                        <span style="background: var(--success); color: white; padding: 0.25rem 0.75rem; border-radius: 4px; font-size: 0.8rem;">
                            <i class="fas fa-star"></i> Matches your specialization
                        </span>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <div style="font-weight: 600; margin-bottom: 0.5rem;">
                            <?php echo htmlspecialchars($report['incident_type']); ?>
                        </div>
                        <p style="font-size: 0.9rem; color: var(--gray); margin: 0;">
                            <?php 
                            $description = $report['incident_description'];
                            if (strlen($description) > 150) {
                                echo htmlspecialchars(substr($description, 0, 150)) . '...';
                            } else {
                                echo htmlspecialchars($description);
                            }
                            ?>
                        </p>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; font-size: 0.9rem;">
                        <div>
                            <i class="fas fa-user" style="color: var(--primary);"></i>
                            <?php echo htmlspecialchars($reporter_name); ?>
                        </div>
                        <div>
                            <i class="fas fa-calendar" style="color: var(--gray);"></i>
                            <?php echo date('M d, Y', strtotime($report['created_at'])); ?>
                        </div>
                    </div>
                    
                    <form method="POST" class="claim-form">
                        <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                        <button type="submit" name="claim_report" class="btn btn-success" style="width: 100%;">
                            <i class="fas fa-hand-paper"></i> Claim This Case
                        </button>
                        <div style="text-align: center; margin-top: 0.5rem;">
                            <a href="../report-details.php?id=<?php echo $report['id']; ?>" 
                               class="btn-link" target="_blank" style="font-size: 0.85rem;">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state" style="text-align: center; padding: 3rem; background: white; border-radius: var(--radius); box-shadow: var(--shadow);">
                <i class="fas fa-check-circle" style="font-size: 4rem; color: var(--success); margin-bottom: 1rem;"></i>
                <h3>All Reports Are Assigned</h3>
                <p>Great work! There are currently no unassigned reports available.</p>
                <a href="my-reports.php" class="btn btn-primary" style="margin-top: 1rem;">
                    <i class="fas fa-tasks"></i> View Your Assigned Cases
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>