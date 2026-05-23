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
    die("Invalid Report ID.");
}

$report_id = $_GET['id'];

// Database connection
$database = new Database();
$db = $database->getConnection();

// Get current user
$user = getCurrentUser($db);

// Fetch report details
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

if (!$report) {
    die("Report not found.");
}

// Security: Only admin, counselor, or the reporter can print this report
if ($user['role'] !== 'admin' && $user['role'] !== 'counselor' && $user['id'] !== $report['user_id']) {
    die("Unauthorized access.");
}

// Fetch Activity Timeline
$activity_sql = "SELECT a.*, u.first_name, u.last_name, u.role 
                 FROM report_activity_log a 
                 LEFT JOIN users u ON a.user_id = u.id 
                 WHERE a.report_id = ? 
                 ORDER BY a.created_at ASC";
$activity_stmt = $db->prepare($activity_sql);
$activity_stmt->execute([$report_id]);
$activities = $activity_stmt->fetchAll();

// Fetch Associated Meetings
$meetings_sql = "SELECT a.*, c.first_name as counselor_first, c.last_name as counselor_last 
                 FROM appointments a 
                 LEFT JOIN users c ON a.counselor_id = c.id 
                 WHERE a.report_id = ? 
                 ORDER BY a.appointment_date ASC, a.start_time ASC";
$meetings_stmt = $db->prepare($meetings_sql);
$meetings_stmt->execute([$report_id]);
$meetings = $meetings_stmt->fetchAll();

// Fetch Counselor Rating
$rating_sql = "SELECT * FROM counselor_ratings WHERE report_id = ?";
$rating_stmt = $db->prepare($rating_sql);
$rating_stmt->execute([$report_id]);
$rating = $rating_stmt->fetch();

// Helper mappings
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

$reporter_name = (isset($report['anonymity_level']) && $report['anonymity_level'] === 'anonymous') ? "Anonymous Student" : ($report['reporter_first'] . " " . $report['reporter_last']);
$incident_type_display = isset($incident_types[$report['incident_type']]) ? $incident_types[$report['incident_type']] : ucfirst(str_replace('_', ' ', $report['incident_type']));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Report Record - <?php echo htmlspecialchars($report['report_id']); ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', Arial, sans-serif;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .document-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
        }

        /* Header Styles */
        .doc-header {
            text-align: center;
            border-bottom: 2px solid #1a202c;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .doc-header h1 {
            margin: 0;
            font-size: 24px;
            color: #1a202c;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .doc-header p {
            margin: 5px 0 0;
            color: #4a5568;
            font-size: 14px;
        }

        .meta-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .meta-group {
            flex: 1;
        }

        /* Section Styles */
        .section-title {
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            color: #2d3748;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 5px;
            margin-top: 30px;
            margin-bottom: 15px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .info-label {
            font-weight: 600;
            color: #4a5568;
        }

        .info-value {
            color: #1a202c;
        }

        .text-block {
            background: #f7fafc;
            padding: 15px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            font-size: 14px;
            white-space: pre-wrap;
            margin-bottom: 15px;
        }

        /* Timeline Styles */
        .timeline-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-top: 10px;
        }

        .timeline-table th, .timeline-table td {
            border: 1px solid #cbd5e0;
            padding: 10px;
            text-align: left;
        }

        .timeline-table th {
            background: #edf2f7;
            font-weight: 600;
            color: #4a5568;
        }

        /* Signature Section */
        .signatures {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }

        .sig-box {
            width: 45%;
        }

        .sig-line {
            border-bottom: 1px solid #000;
            height: 40px;
            margin-bottom: 5px;
        }

        .sig-title {
            font-size: 14px;
            font-weight: 600;
        }

        .sig-date {
            font-size: 12px;
            color: #718096;
            margin-top: 5px;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* Print Specifics */
        @media print {
            body {
                background: none;
            }
            .document-container {
                padding: 0;
                width: 100%;
                max-width: 100%;
            }
            @page {
                margin: 2cm;
            }
            .no-print {
                display: none !important;
            }
        }

        /* Print Button Overlay */
        .print-overlay {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        
        .btn-print {
            background: #2b6cb0;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            font-family: inherit;
        }
        
        .btn-print:hover {
            background: #2c5282;
        }
    </style>
</head>
<body>

    <div class="print-overlay no-print">
        <button onclick="window.print()" class="btn-print">Print Document</button>
    </div>

    <div class="document-container">
        
        <!-- Header -->
        <div class="doc-header">
            <h1>SafeCampus Digital Protection Suite</h1>
            <p>Official Incident Report Record</p>
        </div>

        <!-- Meta Info -->
        <div class="meta-info">
            <div class="meta-group">
                <div class="info-grid">
                    <div class="info-label">Report ID:</div>
                    <div class="info-value"><strong><?php echo htmlspecialchars($report['report_id']); ?></strong></div>
                    
                    <div class="info-label">Date Generated:</div>
                    <div class="info-value"><?php echo date('F j, Y'); ?></div>
                    
                    <div class="info-label">Final Status:</div>
                    <div class="info-value">
                        <span class="status-badge"><?php echo htmlspecialchars($report['status']); ?></span>
                    </div>
                </div>
            </div>
            <div class="meta-group">
                <div class="info-grid">
                    <div class="info-label">Date Submitted:</div>
                    <div class="info-value"><?php echo date('F j, Y, g:i A', strtotime($report['created_at'])); ?></div>
                    
                    <div class="info-label">Priority Level:</div>
                    <div class="info-value"><?php echo htmlspecialchars(ucfirst($report['priority'])); ?></div>
                    
                    <div class="info-label">Handling Authority:</div>
                    <div class="info-value">
                        <?php 
                        if ($report['counselor_first']) {
                            echo htmlspecialchars($report['counselor_first'] . " " . $report['counselor_last']);
                        } else {
                            echo "Unassigned";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Core Details -->
        <h2 class="section-title">Incident Details</h2>
        <div class="info-grid">
            <div class="info-label">Reporter Name:</div>
            <div class="info-value"><?php echo htmlspecialchars($reporter_name); ?></div>

            <div class="info-label">Incident Type:</div>
            <div class="info-value"><?php echo htmlspecialchars($incident_type_display); ?></div>
            
            <?php if ($report['incident_date']): ?>
            <div class="info-label">Date of Incident:</div>
            <div class="info-value"><?php echo date('F j, Y', strtotime($report['incident_date'])); ?></div>
            <?php endif; ?>
            
            <div class="info-label">Requested Support:</div>
            <div class="info-value"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $report['support_needed']))); ?></div>
        </div>

        <div class="info-label" style="margin-bottom: 5px;">Incident Description:</div>
        <div class="text-block">
            <?php echo htmlspecialchars($report['incident_description']); ?>
        </div>

        <?php if ($report['impact_statement']): ?>
        <div class="info-label" style="margin-bottom: 5px;">Impact Statement:</div>
        <div class="text-block">
            <?php echo htmlspecialchars($report['impact_statement']); ?>
        </div>
        <?php endif; ?>

        <!-- Case History / Proof of Handling -->
        <h2 class="section-title">Case Processing Timeline</h2>
        <?php if (count($activities) > 0): ?>
            <table class="timeline-table">
                <thead>
                    <tr>
                        <th style="width: 25%">Date & Time</th>
                        <th style="width: 20%">User</th>
                        <th style="width: 20%">Action</th>
                        <th style="width: 35%">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activities as $act): ?>
                        <tr>
                            <td><?php echo date('M d, Y - g:i A', strtotime($act['created_at'])); ?></td>
                            <td>
                                <?php 
                                if ($act['first_name']) {
                                    echo htmlspecialchars($act['first_name'] . " " . $act['last_name'] . " (" . ucfirst($act['role']) . ")");
                                } else {
                                    echo "System/Unknown";
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $act['action']))); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($act['details'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="font-size: 14px; font-style: italic;">No activity logged yet.</p>
        <?php endif; ?>

        <!-- Meetings Log -->
        <?php if (count($meetings) > 0): ?>
        <h2 class="section-title">Counseling Sessions Record</h2>
        <table class="timeline-table">
            <thead>
                <tr>
                    <th style="width: 25%">Date & Time</th>
                    <th style="width: 35%">Topic</th>
                    <th style="width: 25%">Counselor</th>
                    <th style="width: 15%">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($meetings as $mtg): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($mtg['appointment_date'])) . ' ' . date('g:i A', strtotime($mtg['start_time'])); ?></td>
                        <td><?php echo htmlspecialchars($mtg['title']); ?></td>
                        <td><?php echo htmlspecialchars($mtg['counselor_first'] . " " . $mtg['counselor_last']); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($mtg['status'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- Counselor Rating -->
        <?php if ($rating): ?>
        <h2 class="section-title">Case Resolution Feedback</h2>
        <div class="info-grid" style="margin-bottom: 5px;">
            <div class="info-label">Satisfaction Score:</div>
            <div class="info-value">
                <strong><?php echo $rating['rating']; ?> / 5</strong>
            </div>
        </div>
        <div class="info-label" style="margin-bottom: 5px;">Feedback Comments:</div>
        <div class="text-block">
            <?php echo htmlspecialchars($rating['feedback'] ? $rating['feedback'] : "No additional comments provided."); ?>
        </div>
        <?php endif; ?>

        <!-- Signatures -->
        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-title">Handling Authority Signature</div>
                <div class="sig-date">Name: <?php echo htmlspecialchars($report['counselor_first'] . " " . $report['counselor_last']); ?></div>
                <div class="sig-date">Date: ________________________</div>
            </div>
            
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-title">Administrator / Reviewer Signature</div>
                <div class="sig-date">Name: ________________________</div>
                <div class="sig-date">Date: ________________________</div>
            </div>
        </div>

    </div>

    <script>
        // Trigger print dialog automatically when document loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
