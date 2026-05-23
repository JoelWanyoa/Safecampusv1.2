<?php
require_once 'config/database.php';
require_once 'includes/session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get report ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$report_id = $_GET['id'];

// Database connection
$database = new Database();
$db = $database->getConnection();

// Get current user
$user = getCurrentUser($db);

if (!$user) {
    header("Location: login.php");
    exit();
}

// Get report details - updated query to include counselor info
$query = "SELECT r.*, 
          u.first_name as reporter_first_name,
          u.last_name as reporter_last_name,
          u.email as reporter_email,
          uc.first_name as counselor_first_name,
          uc.last_name as counselor_last_name,
          uc.email as counselor_email,
          uc.specialization as counselor_specialization,
          (SELECT COUNT(*) FROM report_attachments WHERE report_id = r.id) as file_count
          FROM reports r 
          LEFT JOIN users u ON r.user_id = u.id
          LEFT JOIN users uc ON r.assigned_to = uc.id
          WHERE r.id = :report_id AND (r.user_id = :user_id OR r.contact_email = :user_email)";

$stmt = $db->prepare($query);
$stmt->bindParam(':report_id', $report_id, PDO::PARAM_INT);
$stmt->bindParam(':user_id', $user['id'], PDO::PARAM_INT);
$stmt->bindParam(':user_email', $user['email'], PDO::PARAM_STR);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    // Report not found or user doesn't have access
    header("Location: dashboard.php");
    exit();
}

$report = $stmt->fetch(PDO::FETCH_ASSOC);

// Get files associated with this report
$files_query = "SELECT * FROM report_attachments WHERE report_id = :report_id ORDER BY uploaded_at DESC";
$files_stmt = $db->prepare($files_query);
$files_stmt->bindParam(':report_id', $report['id'], PDO::PARAM_INT);
$files_stmt->execute();
$files = $files_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get appointments associated with this report
$appointments_query = "SELECT a.*, u.first_name as counselor_first_name, u.last_name as counselor_last_name 
                       FROM appointments a 
                       LEFT JOIN users u ON a.counselor_id = u.id 
                       WHERE a.report_id = :report_id AND a.status IN ('scheduled', 'confirmed') 
                       ORDER BY a.appointment_date ASC, a.start_time ASC";
$appointments_stmt = $db->prepare($appointments_query);
$appointments_stmt->bindParam(':report_id', $report['id'], PDO::PARAM_INT);
$appointments_stmt->execute();
$appointments = $appointments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if rating exists
$rating_query = "SELECT * FROM counselor_ratings WHERE report_id = :report_id AND student_id = :user_id";
$rating_stmt = $db->prepare($rating_query);
$rating_stmt->bindParam(':report_id', $report['id'], PDO::PARAM_INT);
$rating_stmt->bindParam(':user_id', $user['id'], PDO::PARAM_INT);
$rating_stmt->execute();
$counselor_rating = $rating_stmt->fetch(PDO::FETCH_ASSOC);

// Get report timeline/updates - updated query to include user info
$timeline_query = "SELECT ru.*, 
                   u.first_name, u.last_name, u.role,
                   CASE 
                       WHEN u.role = 'counselor' THEN 'Counselor'
                       WHEN u.role = 'admin' THEN 'Administrator'
                       WHEN u.role = 'user' THEN 'User'
                       ELSE 'System'
                   END as user_type
                   FROM report_updates ru
                   LEFT JOIN users u ON ru.updated_by = u.id
                   WHERE ru.report_id = :report_id 
                   AND (ru.is_internal = FALSE OR :user_role IN ('counselor', 'admin'))
                   ORDER BY ru.created_at DESC";
$timeline_stmt = $db->prepare($timeline_query);
$timeline_stmt->bindParam(':report_id', $report['id'], PDO::PARAM_INT);
$timeline_stmt->bindParam(':user_role', $user['role'], PDO::PARAM_STR);
$timeline_stmt->execute();
$timeline = $timeline_stmt->fetchAll(PDO::FETCH_ASSOC);

// If no timeline entries exist, create an initial one
if (empty($timeline)) {
    $initial_update = [
        'update_type' => 'Report Created',
        'description' => 'Report submitted successfully via SafeLine247',
        'created_at' => $report['created_at'],
        'user_type' => 'System'
    ];
    $timeline[] = $initial_update;
}

// Get report comments for timeline
$comments_query = "SELECT rc.*, 
                   u.first_name, u.last_name, u.role,
                   'Comment' as update_type
                   FROM report_comments rc
                   LEFT JOIN users u ON rc.user_id = u.id
                   WHERE rc.report_id = :report_id 
                   AND rc.is_system_note = FALSE
                   AND (rc.is_internal = FALSE OR :user_role IN ('counselor', 'admin'))
                   ORDER BY rc.created_at DESC";
$comments_stmt = $db->prepare($comments_query);
$comments_stmt->bindParam(':report_id', $report['id'], PDO::PARAM_INT);
$comments_stmt->bindParam(':user_role', $user['role'], PDO::PARAM_STR);
$comments_stmt->execute();
$comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

// Merge comments into timeline
foreach ($comments as $comment) {
    $timeline[] = [
        'update_type' => 'Comment Added',
        'description' => $comment['comment'],
        'created_at' => $comment['created_at'],
        'first_name' => $comment['first_name'],
        'last_name' => $comment['last_name'],
        'role' => $comment['role'],
        'user_type' => $comment['role'] === 'counselor' ? 'Counselor' : ($comment['role'] === 'admin' ? 'Administrator' : 'User')
    ];
}

// Sort timeline by date (newest first)
usort($timeline, function ($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// Incident type mapping
$incident_types = [
    'harassment' => 'Online Harassment',
    'sextortion' => 'Sextortion / Non-consensual Image Sharing',
    'stalking' => 'Cyberstalking / Digital Surveillance',
    'bullying' => 'Cyberbullying',
    'doxing' => 'Doxing (Personal Information Exposure)',
    'impersonation' => 'Impersonation / Fake Profiles',
    'hate_speech' => 'Hate Speech / Discriminatory Content',
    'threats' => 'Threats of Violence',
    'other' => 'Other'
];

// Anonymity level mapping
$anonymity_levels = [
    'anonymous' => 'Completely Anonymous',
    'partial' => 'Partial Anonymity',
    'identified' => 'Identified Report'
];

// Support needed mapping
$support_options = [
    'counseling' => 'Counseling / Emotional Support',
    'security' => 'Security / Safety Planning',
    'legal' => 'Legal Advice / Reporting Assistance',
    'tech' => 'Technical Support',
    'academic' => 'Academic Accommodations',
    'just_report' => 'Just report, no support needed'
];

// Priority mapping
$priority_levels = [
    'low' => 'Low',
    'medium' => 'Medium',
    'high' => 'High',
    'urgent' => 'Urgent'
];

// Status mapping with colors and icons
$status_info = [
    'submitted' => ['label' => 'Submitted', 'color' => '#f59e0b', 'icon' => 'fa-paper-plane', 'description' => 'Report has been received and is awaiting review'],
    'under_review' => ['label' => 'Under Review', 'color' => '#3b82f6', 'icon' => 'fa-search', 'description' => 'Report is being assessed by the support team'],
    'in_progress' => ['label' => 'In Progress', 'color' => '#8b5cf6', 'icon' => 'fa-cog', 'description' => 'Support team is actively working on your case'],
    'resolved' => ['label' => 'Resolved', 'color' => '#10b981', 'icon' => 'fa-check-circle', 'description' => 'Case has been successfully resolved'],
    'closed' => ['label' => 'Closed', 'color' => '#6b7280', 'icon' => 'fa-lock', 'description' => 'Case has been closed'],
    'escalated' => ['label' => 'Escalated', 'color' => '#ef4444', 'icon' => 'fa-exclamation-triangle', 'description' => 'Case has been escalated for urgent attention']
];

// Get current status info
$current_status = $status_info[$report['status']] ?? $status_info['submitted'];

// Timeline update types mapping to icons and colors
$update_icons = [
    'Report Created' => ['icon' => 'fa-plus-circle', 'color' => '#10b981'],
    'Status Updated' => ['icon' => 'fa-sync', 'color' => '#3b82f6'],
    'Assigned to Counselor' => ['icon' => 'fa-user-md', 'color' => '#8b5cf6'],
    'Comment Added' => ['icon' => 'fa-comment', 'color' => '#f59e0b'],
    'File Uploaded' => ['icon' => 'fa-paperclip', 'color' => '#6b7280'],
    'Follow-up Scheduled' => ['icon' => 'fa-calendar-check', 'color' => '#ec4899'],
    'Case Note Added' => ['icon' => 'fa-sticky-note', 'color' => '#14b8a6'],
    'Priority Changed' => ['icon' => 'fa-flag', 'color' => '#ef4444']
];

// Function to get timeline icon
function getTimelineIcon($update_type)
{
    global $update_icons;

    foreach ($update_icons as $key => $value) {
        if (strpos($update_type, $key) !== false) {
            return $value;
        }
    }

    // Default icon
    return ['icon' => 'fa-circle', 'color' => '#6b7280'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Details | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .status-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .status-badge-large {
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .report-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .report-details-grid {
                grid-template-columns: 1fr;
            }
        }

        .detail-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
        }

        .detail-section {
            margin-bottom: 1.5rem;
        }

        .detail-section:last-child {
            margin-bottom: 0;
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

        .detail-value.multiline {
            white-space: pre-wrap;
            padding: 1rem;
            background: var(--light);
            border-radius: 8px;
            border-left: 4px solid var(--primary);
        }

        /* Enhanced Timeline Styles */
        .timeline-container {
            position: relative;
            margin-top: 2rem;
        }

        .timeline {
            position: relative;
            padding-left: 3rem;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
            opacity: 0.3;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            animation: fadeIn 0.5s ease-out;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
            border-bottom: none;
            padding-bottom: 0;
        }

        .timeline-icon {
            position: absolute;
            left: -3rem;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: white;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            border: 2px solid;
            z-index: 2;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .timeline-content {
            margin-left: 1rem;
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid #f1f5f9;
            transition: all 0.3s ease;
        }

        .timeline-content:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transform: translateY(-2px);
        }

        .timeline-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .timeline-date {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .timeline-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .timeline-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .timeline-description {
            color: var(--gray);
            font-size: 0.95rem;
            line-height: 1.6;
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 6px;
            border-left: 3px solid #e2e8f0;
        }

        .timeline-user {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.75rem;
            padding-top: 0.75rem;
            border-top: 1px solid #f1f5f9;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .user-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 500;
        }

        .user-badge-counselor {
            background: #dbeafe;
            color: #1e40af;
        }

        .user-badge-admin {
            background: #fef3c7;
            color: #92400e;
        }

        .user-badge-user {
            background: #dcfce7;
            color: #166534;
        }

        .user-badge-system {
            background: #f3f4f6;
            color: #6b7280;
        }

        .timeline-empty {
            text-align: center;
            padding: 3rem;
            color: var(--gray);
            background: var(--light);
            border-radius: 10px;
            border: 2px dashed #e2e8f0;
        }

        .timeline-empty i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .timeline-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .timeline-filter-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            background: white;
            color: var(--gray);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
        }

        .timeline-filter-btn.active,
        .timeline-filter-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .file-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .file-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .file-card:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow);
            transform: translateY(-2px);
        }

        .file-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .file-info {
            flex: 1;
        }

        .file-name {
            font-weight: 500;
            margin-bottom: 0.3rem;
            color: var(--dark);
            word-break: break-word;
        }

        .file-meta {
            font-size: 0.8rem;
            color: var(--gray);
            display: flex;
            gap: 1rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }

        .no-files,
        .no-timeline {
            text-align: center;
            padding: 2rem;
            color: var(--gray);
            background: var(--light);
            border-radius: 10px;
            border: 2px dashed #e2e8f0;
        }

        .page-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            background: white;
            color: var(--primary);
            border: 1.5px solid var(--primary);
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: var(--primary);
            color: white;
        }

        .report-id-display {
            background: var(--light);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-family: monospace;
            font-weight: 600;
            color: var(--primary);
        }

        .priority-badge {
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .priority-low {
            background: #dcfce7;
            color: #166534;
        }

        .priority-medium {
            background: #fef3c7;
            color: #92400e;
        }

        .priority-high {
            background: #fee2e2;
            color: #991b1b;
        }

        .priority-urgent {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }

            100% {
                opacity: 1;
            }
        }

        .counselor-info {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .counselor-info h4 {
            margin: 0 0 0.5rem 0;
            color: var(--primary);
        }

        .counselor-details {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .counselor-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--secondary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .star-rating input[type="radio"]:checked~label {
            color: #f59e0b !important;
        }

        .star-rating label:hover,
        .star-rating label:hover~label {
            color: #f59e0b !important;
        }
    </style>
</head>

<body>
    <!-- Include auth check -->
    <?php include 'includes/auth_check.php'; ?>

    <!-- Navbar -->
    <?php include 'includes/dashboard-navbar.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <div class="page-actions">
                <a href="dashboard.php" class="back-button">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <a href="print-report.php?id=<?php echo htmlspecialchars($report['id']); ?>" target="_blank"
                        class="back-button"
                        style="padding: 0.5rem 1rem; border: 1px solid #cbd5e0; background: white; color: #4a5568;">
                        <i class="fas fa-print"></i> Print Report
                    </a>
                    <div class="report-id-display">
                        <i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($report['report_id']); ?>
                    </div>
                </div>
            </div>

            <div class="status-header">
                <div class="status-badge-large"
                    style="background: <?php echo $current_status['color']; ?>; color: white;">
                    <i class="fas <?php echo $current_status['icon']; ?>"></i>
                    <?php echo $current_status['label']; ?>
                </div>
                <div>
                    <h1 class="page-title" style="margin-bottom: 0.5rem;">Report Details</h1>
                    <p class="page-subtitle" style="margin-bottom: 0.25rem;">
                        <i class="fas <?php echo $current_status['icon']; ?>" style="margin-right: 0.5rem;"></i>
                        <?php echo $current_status['description']; ?>
                    </p>
                    <p style="color: var(--gray); font-size: 0.9rem;">
                        Submitted on <?php echo date('F j, Y', strtotime($report['created_at'])); ?> at
                        <?php echo date('g:i A', strtotime($report['created_at'])); ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Report Details -->
    <section class="reporting-system">
        <div class="container">
            <div class="report-details-grid">
                <!-- Incident Details -->
                <div class="detail-card">
                    <h3 class="section-title">
                        <i class="fas fa-exclamation-circle"></i> Incident Details
                    </h3>

                    <div class="detail-section">
                        <div class="detail-label">Incident Type</div>
                        <div class="detail-value">
                            <?php echo isset($incident_types[$report['incident_type']])
                                ? $incident_types[$report['incident_type']]
                                : htmlspecialchars($report['incident_type']); ?>
                        </div>
                    </div>

                    <?php if ($report['incident_date']): ?>
                        <div class="detail-section">
                            <div class="detail-label">Incident Date</div>
                            <div class="detail-value">
                                <?php echo date('F j, Y', strtotime($report['incident_date'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="detail-section">
                        <div class="detail-label">Priority</div>
                        <div class="detail-value">
                            <span class="priority-badge priority-<?php echo strtolower($report['priority']); ?>">
                                <?php echo isset($priority_levels[$report['priority']])
                                    ? $priority_levels[$report['priority']]
                                    : ucfirst($report['priority']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="detail-section">
                        <div class="detail-label">Description</div>
                        <div class="detail-value multiline">
                            <?php echo nl2br(htmlspecialchars($report['incident_description'])); ?>
                        </div>
                    </div>

                    <?php if ($report['impact_statement']): ?>
                        <div class="detail-section">
                            <div class="detail-label">Impact Statement</div>
                            <div class="detail-value multiline">
                                <?php echo nl2br(htmlspecialchars($report['impact_statement'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Report Information -->
                <div class="detail-card">
                    <h3 class="section-title">
                        <i class="fas fa-info-circle"></i> Report Information
                    </h3>

                    <div class="detail-section">
                        <div class="detail-label">Anonymity Level</div>
                        <div class="detail-value">
                            <?php echo isset($anonymity_levels[$report['anonymity_level']])
                                ? $anonymity_levels[$report['anonymity_level']]
                                : htmlspecialchars($report['anonymity_level']); ?>
                        </div>
                    </div>

                    <?php if ($report['anonymity_level'] !== 'anonymous'): ?>
                        <?php if ($report['contact_name']): ?>
                            <div class="detail-section">
                                <div class="detail-label">Contact Name</div>
                                <div class="detail-value">
                                    <?php echo htmlspecialchars($report['contact_name']); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($report['contact_email']): ?>
                            <div class="detail-section">
                                <div class="detail-label">Contact Email</div>
                                <div class="detail-value">
                                    <a href="mailto:<?php echo htmlspecialchars($report['contact_email']); ?>">
                                        <?php echo htmlspecialchars($report['contact_email']); ?>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($report['support_needed']): ?>
                        <div class="detail-section">
                            <div class="detail-label">Support Requested</div>
                            <div class="detail-value">
                                <?php echo isset($support_options[$report['support_needed']])
                                    ? $support_options[$report['support_needed']]
                                    : htmlspecialchars($report['support_needed']); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($report['assigned_to'] && $report['counselor_first_name']): ?>
                        <div class="counselor-info">
                            <h4><i class="fas fa-user-md"></i> Assigned Counselor</h4>
                            <div class="counselor-details">
                                <div class="counselor-avatar">
                                    <?php
                                    $counselor_initials = substr($report['counselor_first_name'], 0, 1) . substr($report['counselor_last_name'], 0, 1);
                                    echo strtoupper($counselor_initials);
                                    ?>
                                </div>
                                <div>
                                    <div style="font-weight: 600;">
                                        <?php echo htmlspecialchars($report['counselor_first_name'] . ' ' . $report['counselor_last_name']); ?>
                                    </div>
                                    <div style="font-size: 0.9rem; color: var(--gray);">
                                        <?php echo htmlspecialchars($report['counselor_specialization'] ?? 'Counselor'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="detail-section">
                        <div class="detail-label">Last Updated</div>
                        <div class="detail-value">
                            <?php echo date('F j, Y g:i A', strtotime($report['updated_at'])); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Associated Meetings -->
            <?php if (count($appointments) > 0): ?>
                <div class="detail-card" style="margin-bottom: 2rem;">
                    <h3 class="section-title">
                        <i class="fas fa-calendar-alt"></i> Associated Meetings
                    </h3>

                    <div style="display: grid; gap: 1rem; margin-top: 1rem;">
                        <?php foreach ($appointments as $apt): ?>
                            <div style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem;">
                                <div
                                    style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                                    <div style="font-weight: 600; color: var(--dark);">
                                        <?php echo htmlspecialchars($apt['title']); ?>
                                    </div>
                                    <span class="status-badge status-progress"><?php echo ucfirst($apt['status']); ?></span>
                                </div>
                                <div style="font-size: 0.9rem; color: var(--gray); display: grid; gap: 0.25rem;">
                                    <div><i class="fas fa-clock" style="width: 20px;"></i>
                                        <?php echo date('F j, Y', strtotime($apt['appointment_date'])); ?> at
                                        <?php echo date('g:i A', strtotime($apt['start_time'])); ?>
                                    </div>
                                    <div><i class="fas fa-user-md" style="width: 20px;"></i>
                                        <?php echo htmlspecialchars($apt['counselor_first_name'] . ' ' . $apt['counselor_last_name']); ?>
                                    </div>
                                    <div><i class="fas fa-map-marker-alt" style="width: 20px;"></i>
                                        <?php echo htmlspecialchars($apt['location']); ?></div>
                                    <?php if (!empty($apt['meeting_link'])): ?>
                                        <div style="margin-top: 0.5rem;">
                                            <strong>Virtual Link:</strong> <a
                                                href="<?php echo htmlspecialchars($apt['meeting_link']); ?>" target="_blank"
                                                style="color: var(--primary); text-decoration: underline; font-weight: 500; word-break: break-all;"><?php echo htmlspecialchars($apt['meeting_link']); ?>
                                                <i class="fas fa-external-link-alt" style="font-size: 0.8rem;"></i></a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Attached Files -->
            <?php if (count($files) > 0): ?>
                <div class="detail-card" style="margin-bottom: 2rem;">
                    <h3 class="section-title">
                        <i class="fas fa-paperclip"></i> Attached Files
                        <span style="font-size: 0.9rem; color: var(--gray); font-weight: normal;">
                            (<?php echo count($files); ?> file<?php echo count($files) !== 1 ? 's' : ''; ?>)
                        </span>
                    </h3>

                    <div class="file-grid">
                        <?php foreach ($files as $file): ?>
                            <div class="file-card">
                                <div class="file-icon">
                                    <?php
                                    $icon = 'fa-file';
                                    if (strpos($file['file_type'], 'image/') === 0) {
                                        $icon = 'fa-image';
                                    } elseif ($file['file_type'] === 'application/pdf') {
                                        $icon = 'fa-file-pdf';
                                    } elseif (strpos($file['file_type'], 'word') !== false) {
                                        $icon = 'fa-file-word';
                                    }
                                    ?>
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div class="file-info">
                                    <div class="file-name"><?php echo htmlspecialchars($file['file_name']); ?></div>
                                    <div class="file-meta">
                                        <span><?php echo formatFileSize($file['file_size']); ?></span>
                                        <span><?php echo strtoupper(pathinfo($file['file_name'], PATHINFO_EXTENSION)); ?></span>
                                        <span><?php echo date('M d', strtotime($file['uploaded_at'])); ?></span>
                                    </div>
                                </div>
                                <?php if (file_exists($file['file_path'])): ?>
                                    <a href="<?php echo htmlspecialchars($file['file_path']); ?>" class="btn-safety" target="_blank"
                                        download="<?php echo htmlspecialchars($file['file_name']); ?>"
                                        style="text-decoration: none;">
                                        <i class="fas fa-download"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Report Timeline -->
            <div class="detail-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 class="section-title" style="margin: 0;">
                        <i class="fas fa-history"></i> Report Timeline
                    </h3>
                    <span style="font-size: 0.9rem; color: var(--gray);">
                        <?php echo count($timeline); ?> update<?php echo count($timeline) !== 1 ? 's' : ''; ?>
                    </span>
                </div>

                <?php if (count($timeline) > 0): ?>
                    <div class="timeline-filters" id="timelineFilters">
                        <button class="timeline-filter-btn active" data-filter="all">All Updates</button>
                        <button class="timeline-filter-btn" data-filter="status">Status Changes</button>
                        <button class="timeline-filter-btn" data-filter="comment">Comments</button>
                        <button class="timeline-filter-btn" data-filter="assignment">Assignments</button>
                    </div>

                    <div class="timeline-container">
                        <div class="timeline" id="timeline">
                            <?php foreach ($timeline as $update):
                                $timeline_icon = getTimelineIcon($update['update_type']);
                                $user_type = $update['user_type'] ?? 'System';
                                $user_badge_class = 'user-badge-' . strtolower($user_type);
                                ?>
                                <div class="timeline-item" data-type="<?php echo strtolower($update['update_type']); ?>"
                                    data-category="<?php echo $user_type; ?>">
                                    <div class="timeline-icon"
                                        style="border-color: <?php echo $timeline_icon['color']; ?>; background: <?php echo $timeline_icon['color']; ?>;">
                                        <i class="fas <?php echo $timeline_icon['icon']; ?>"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <div class="timeline-header">
                                            <div class="timeline-date">
                                                <i class="far fa-clock"></i>
                                                <?php echo date('F j, Y g:i A', strtotime($update['created_at'])); ?>
                                            </div>
                                            <span class="timeline-badge"
                                                style="background: <?php echo $timeline_icon['color']; ?>20; color: <?php echo $timeline_icon['color']; ?>;">
                                                <?php echo htmlspecialchars($update['update_type']); ?>
                                            </span>
                                        </div>

                                        <div class="timeline-title">
                                            <?php
                                            $title = $update['update_type'];
                                            if ($title === 'Status Updated') {
                                                echo '<i class="fas fa-exchange-alt"></i> Status Update';
                                            } elseif ($title === 'Comment Added') {
                                                echo '<i class="fas fa-comment"></i> New Comment';
                                            } elseif ($title === 'Assigned to Counselor') {
                                                echo '<i class="fas fa-user-md"></i> Counselor Assignment';
                                            } else {
                                                echo '<i class="fas fa-circle"></i> ' . $title;
                                            }
                                            ?>
                                        </div>

                                        <div class="timeline-description">
                                            <?php echo nl2br(htmlspecialchars($update['description'])); ?>
                                        </div>

                                        <?php if (isset($update['first_name']) || $user_type !== 'System'): ?>
                                            <div class="timeline-user">
                                                <i class="fas fa-user"></i>
                                                <?php if (isset($update['first_name'])): ?>
                                                    <span><?php echo htmlspecialchars($update['first_name'] . ' ' . $update['last_name']); ?></span>
                                                <?php endif; ?>
                                                <span class="user-badge <?php echo $user_badge_class; ?>">
                                                    <?php echo $user_type; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="timeline-empty">
                        <i class="fas fa-clock"></i>
                        <h4>No Timeline Updates Yet</h4>
                        <p>Your report is being processed. Timeline updates will appear here as your case progresses.</p>
                        <p style="font-size: 0.9rem; margin-top: 0.5rem;">
                            Check back later for updates or contact support if you need immediate assistance.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Counselor Feedback Section -->
            <?php if (($user['role'] === 'student' || $user['role'] === 'user') && in_array($report['status'], ['resolved', 'closed']) && $report['assigned_to']): ?>
                <div class="detail-card" style="margin-bottom: 2rem; border-left: 4px solid var(--warning);">
                    <h3 class="section-title">
                        <i class="fas fa-star" style="color: var(--warning);"></i> Counselor Feedback
                    </h3>

                    <?php if ($counselor_rating): ?>
                        <div style="background: #f8fafc; padding: 1.5rem; border-radius: 8px;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                                <strong>Your Rating:</strong>
                                <div style="color: var(--warning); font-size: 1.2rem;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star"
                                            style="<?php echo $i <= $counselor_rating['rating'] ? 'color: #f59e0b;' : 'color: #cbd5e1;'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php if (!empty($counselor_rating['feedback'])): ?>
                                <div style="font-style: italic; color: var(--dark);">
                                    "<?php echo nl2br(htmlspecialchars($counselor_rating['feedback'])); ?>"
                                </div>
                            <?php endif; ?>
                            <div style="font-size: 0.8rem; color: var(--gray); margin-top: 1rem;">
                                Submitted on <?php echo date('F j, Y', strtotime($counselor_rating['created_at'])); ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <p style="margin-bottom: 1rem;">Your case has been marked as
                            <?php echo htmlspecialchars($report['status']); ?>. Please rate the support provided by your
                            counselor.
                        </p>

                        <div id="feedbackResult" style="display: none; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        </div>

                        <form id="feedbackForm" style="background: #f8fafc; padding: 1.5rem; border-radius: 8px;">
                            <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                            <input type="hidden" name="counselor_id" value="<?php echo $report['assigned_to']; ?>">

                            <div style="margin-bottom: 1rem;">
                                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">How would you rate the
                                    counselor? *</label>
                                <div class="star-rating"
                                    style="display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 0.5rem; font-size: 1.5rem;">
                                    <input type="radio" id="star5" name="rating" value="5" style="display: none;"
                                        required><label for="star5" style="cursor: pointer; color: #cbd5e1;" title="5 stars"><i
                                            class="fas fa-star"></i></label>
                                    <input type="radio" id="star4" name="rating" value="4" style="display: none;"><label
                                        for="star4" style="cursor: pointer; color: #cbd5e1;" title="4 stars"><i
                                            class="fas fa-star"></i></label>
                                    <input type="radio" id="star3" name="rating" value="3" style="display: none;"><label
                                        for="star3" style="cursor: pointer; color: #cbd5e1;" title="3 stars"><i
                                            class="fas fa-star"></i></label>
                                    <input type="radio" id="star2" name="rating" value="2" style="display: none;"><label
                                        for="star2" style="cursor: pointer; color: #cbd5e1;" title="2 stars"><i
                                            class="fas fa-star"></i></label>
                                    <input type="radio" id="star1" name="rating" value="1" style="display: none;"><label
                                        for="star1" style="cursor: pointer; color: #cbd5e1;" title="1 star"><i
                                            class="fas fa-star"></i></label>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">Any additional comments?
                                    (Optional)</label>
                                <textarea name="feedback" rows="3"
                                    style="width: 100%; padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit;"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Feedback
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="report.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Submit New Report
                </a>
                <div style="display: flex; gap: 1rem;">
                    <a href="print-report.php?id=<?php echo htmlspecialchars($report['id']); ?>" target="_blank"
                        class="btn btn-secondary">
                        <i class="fas fa-print"></i> Download/Print Report
                    </a>
                    <a href="help.php" class="btn btn-secondary">
                        <i class="fas fa-headset"></i> Get Support
                    </a>
                    <?php if ($user['role'] === 'counselor' || $user['role'] === 'admin'): ?>
                        <a href="counselor/review-report.php?id=<?php echo $report['id']; ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Review Report
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/dashboard-footer.php'; ?>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');

        if (mobileMenuBtn && navLinks) {
            mobileMenuBtn.addEventListener('click', () => {
                navLinks.classList.toggle('active');
                mobileMenuBtn.innerHTML = navLinks.classList.contains('active')
                    ? '<i class="fas fa-times"></i>'
                    : '<i class="fas fa-bars"></i>';
            });
        }

        // Logout functionality
        document.getElementById('logoutBtn').addEventListener('click', function () {
            if (confirm('Are you sure you want to log out?')) {
                fetch('api/logout.php', {
                    method: 'POST'
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            localStorage.removeItem('user');
                            localStorage.removeItem('token');
                            localStorage.removeItem('isLoggedIn');
                            localStorage.removeItem('user_reports');
                            window.location.href = 'login.php';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        localStorage.removeItem('user');
                        localStorage.removeItem('token');
                        localStorage.removeItem('isLoggedIn');
                        localStorage.removeItem('user_reports');
                        window.location.href = 'login.php';
                    });
            }
        });

        // Initialize user avatar color
        document.addEventListener('DOMContentLoaded', function () {
            const avatar = document.getElementById('userAvatar');
            if (avatar) {
                const colors = ['var(--primary)', 'var(--secondary)', 'var(--success)', 'var(--warning)'];
                const initials = avatar.textContent.trim();
                const hash = Array.from(initials).reduce((acc, char) => acc + char.charCodeAt(0), 0);
                const colorIndex = hash % colors.length;
                avatar.style.background = colors[colorIndex];
            }
        });

        // File download confirmation
        document.querySelectorAll('a[download]').forEach(link => {
            link.addEventListener('click', function (e) {
                if (!confirm('Are you sure you want to download this file?')) {
                    e.preventDefault();
                }
            });
        });

        // Timeline filtering
        document.querySelectorAll('.timeline-filter-btn').forEach(button => {
            button.addEventListener('click', function () {
                // Update active button
                document.querySelectorAll('.timeline-filter-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');

                const filter = this.getAttribute('data-filter');
                const timelineItems = document.querySelectorAll('.timeline-item');

                timelineItems.forEach(item => {
                    const type = item.getAttribute('data-type');
                    const category = item.getAttribute('data-category');

                    if (filter === 'all') {
                        item.style.display = 'block';
                    } else if (filter === 'status' && type.includes('status')) {
                        item.style.display = 'block';
                    } else if (filter === 'comment' && type.includes('comment')) {
                        item.style.display = 'block';
                    } else if (filter === 'assignment' && type.includes('assign')) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }

                    // Add fade animation
                    if (item.style.display === 'block') {
                        item.style.animation = 'fadeIn 0.5s ease-out';
                    }
                });
            });
        });

        // Auto-scroll to latest timeline item
        document.addEventListener('DOMContentLoaded', function () {
            const timelineItems = document.querySelectorAll('.timeline-item');
            if (timelineItems.length > 0) {
                timelineItems[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });

        // Expand timeline descriptions on click
        document.addEventListener('click', function (e) {
            if (e.target.closest('.timeline-description')) {
                const description = e.target.closest('.timeline-description');
                if (description.scrollHeight > 100) {
                    description.classList.toggle('expanded');
                    if (description.classList.contains('expanded')) {
                        description.style.maxHeight = description.scrollHeight + 'px';
                        description.style.overflow = 'visible';
                    } else {
                        description.style.maxHeight = '100px';
                        description.style.overflow = 'hidden';
                    }
                }
            }
        });

        // Handle Feedback Form Submission
        const feedbackForm = document.getElementById('feedbackForm');
        if (feedbackForm) {
            feedbackForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const formData = new FormData(this);

                // Verify a rating was selected
                if (!formData.get('rating')) {
                    alert('Please select a star rating.');
                    return;
                }

                fetch('api/submit-feedback.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        const resultDiv = document.getElementById('feedbackResult');
                        resultDiv.style.display = 'block';
                        if (data.success) {
                            resultDiv.style.background = '#dcfce7';
                            resultDiv.style.color = '#166534';
                            resultDiv.style.border = '1px solid #bbf7d0';
                            resultDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                            feedbackForm.style.display = 'none';
                            setTimeout(() => window.location.reload(), 2000);
                        } else {
                            resultDiv.style.background = '#fee2e2';
                            resultDiv.style.color = '#991b1b';
                            resultDiv.style.border = '1px solid #fecaca';
                            resultDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + data.message;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred. Please try again.');
                    });
            });
        }
    </script>
</body>

</html>

<?php
// Helper function to format file size
function formatFileSize($bytes)
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    } elseif ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    } elseif ($bytes < 1073741824) {
        return round($bytes / 1048576, 1) . ' MB';
    } else {
        return round($bytes / 1073741824, 1) . ' GB';
    }
}
?>