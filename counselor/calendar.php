<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
$user_id = $user['id'];

// Handle appointment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_appointment'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $appointment_date = $_POST['appointment_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $client_email = $_POST['client_email'] ?? '';
    $report_id = $_POST['report_id'] ?? null;
    $location = $_POST['location'] ?? 'Virtual';
    $meeting_link = $_POST['meeting_link'] ?? '';
    
    $stmt = $db->prepare("
        INSERT INTO appointments (counselor_id, title, description, appointment_date, 
                                  start_time, end_time, client_email, report_id, 
                                  location, meeting_link, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled')
    ");
    
    if ($stmt->execute([$user_id, $title, $description, $appointment_date, 
                       $start_time, $end_time, $client_email, $report_id, 
                       $location, $meeting_link])) {
        $_SESSION['success'] = "Appointment scheduled successfully!";
        header("Location: calendar.php");
        exit();
    }
}

// Get appointments
$appointments_query = "SELECT a.* FROM appointments a
                       LEFT JOIN reports r ON a.report_id = r.id
                       WHERE a.counselor_id = :user_id 
                       AND a.appointment_date >= CURDATE()
                       AND (r.id IS NULL OR r.status NOT IN ('resolved', 'closed'))
                       ORDER BY a.appointment_date, a.start_time ASC";
$appointments_stmt = $db->prepare($appointments_query);
$appointments_stmt->bindParam(':user_id', $user_id);
$appointments_stmt->execute();
$appointments = $appointments_stmt->fetchAll();

// Get today's appointments
$today_query = "SELECT a.* FROM appointments a
                LEFT JOIN reports r ON a.report_id = r.id
                WHERE a.counselor_id = :user_id 
                AND a.appointment_date = CURDATE()
                AND (r.id IS NULL OR r.status NOT IN ('resolved', 'closed'))
                ORDER BY a.start_time ASC";
$today_stmt = $db->prepare($today_query);
$today_stmt->bindParam(':user_id', $user_id);
$today_stmt->execute();
$today_appointments = $today_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .calendar-container {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 992px) {
            .calendar-container {
                grid-template-columns: 1fr;
            }
        }
        
        .calendar-sidebar {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .calendar-main {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .appointment-item {
            border-left: 4px solid var(--primary);
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            border-radius: 0 8px 8px 0;
        }
        
        .appointment-time {
            font-weight: 600;
            color: var(--primary);
        }
        
        .appointment-title {
            font-weight: 600;
            margin: 0.5rem 0;
        }
        
        .appointment-status {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }
        
        .status-scheduled { background: #dbeafe; color: #1e40af; }
        .status-confirmed { background: #dcfce7; color: #166534; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .status-completed { background: #f3f4f6; color: #6b7280; }
        
        .appointment-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .day-highlight {
            background: var(--primary);
            color: white;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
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
                <h1><i class="fas fa-calendar-alt"></i> Appointment Calendar</h1>
                <p>Schedule and manage counseling sessions</p>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <div class="calendar-container">
                <!-- Sidebar -->
                <div class="calendar-sidebar">
                    <h3 style="margin-bottom: 1.5rem;">
                        <i class="fas fa-plus-circle"></i> Schedule New Session
                    </h3>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Title *</label>
                            <input type="text" name="title" class="form-control" required placeholder="Session title">
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Session details"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Date *</label>
                            <input type="date" name="appointment_date" class="form-control" required 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="form-group">
                                <label>Start Time *</label>
                                <input type="time" name="start_time" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>End Time *</label>
                                <input type="time" name="end_time" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Client Email (Optional)</label>
                            <input type="email" name="client_email" class="form-control" placeholder="client@example.com">
                        </div>
                        
                        <div class="form-group">
                            <label>Related Report (Optional)</label>
                            <select name="report_id" class="form-control">
                                <option value="">Select Report</option>
                                <?php
                                $reports_stmt = $db->prepare("
                                    SELECT r.id, r.report_id, r.incident_type 
                                    FROM reports r
                                    INNER JOIN counselor_assignments ca ON r.id = ca.report_id
                                    WHERE ca.counselor_id = :user_id
                                    AND ca.status = 'active'
                                    ORDER BY r.report_id DESC
                                ");
                                $reports_stmt->bindParam(':user_id', $user_id);
                                $reports_stmt->execute();
                                
                                while ($report = $reports_stmt->fetch()) {
                                    echo '<option value="' . $report['id'] . '">' . 
                                         htmlspecialchars($report['report_id']) . ' - ' . 
                                         htmlspecialchars($report['incident_type']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Location</label>
                            <select name="location" class="form-control">
                                <option value="Virtual">Virtual Meeting</option>
                                <option value="Office">Office</option>
                                <option value="Conference Room">Conference Room</option>
                                <option value="Phone">Phone Call</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Meeting Link (for virtual sessions)</label>
                            <input type="url" name="meeting_link" class="form-control" placeholder="https://meet.google.com/...">
                        </div>
                        
                        <button type="submit" name="add_appointment" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-calendar-plus"></i> Schedule Appointment
                        </button>
                    </form>
                    
                    <!-- Today's Appointments -->
                    <?php if (count($today_appointments) > 0): ?>
                    <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;">
                        <h4><i class="fas fa-clock"></i> Today's Appointments</h4>
                        <?php foreach ($today_appointments as $apt): ?>
                        <div class="appointment-item">
                            <div class="appointment-time">
                                <?php echo date('g:i A', strtotime($apt['start_time'])); ?> - 
                                <?php echo date('g:i A', strtotime($apt['end_time'])); ?>
                            </div>
                            <div class="appointment-title"><?php echo htmlspecialchars($apt['title']); ?></div>
                            <span class="appointment-status status-<?php echo $apt['status']; ?>">
                                <?php echo ucfirst($apt['status']); ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Main Calendar -->
                <div class="calendar-main">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3>Upcoming Appointments</h3>
                        <div>
                            <button onclick="exportCalendar()" class="btn btn-secondary">
                                <i class="fas fa-download"></i> Export
                            </button>
                        </div>
                    </div>
                    
                    <?php if (count($appointments) > 0): ?>
                    <div class="appointments-list">
                        <?php 
                        $current_date = '';
                        foreach ($appointments as $apt): 
                            $apt_date = date('Y-m-d', strtotime($apt['appointment_date']));
                            if ($apt_date !== $current_date) {
                                $current_date = $apt_date;
                                echo '<h4 style="margin: 1.5rem 0 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #e5e7eb;">';
                                echo date('l, F j, Y', strtotime($apt_date));
                                echo '</h4>';
                            }
                        ?>
                        <div class="appointment-item">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <div class="appointment-time">
                                        <?php echo date('g:i A', strtotime($apt['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($apt['end_time'])); ?>
                                    </div>
                                    <div class="appointment-title"><?php echo htmlspecialchars($apt['title']); ?></div>
                                    <?php if ($apt['description']): ?>
                                        <p style="margin: 0.5rem 0; font-size: 0.9rem;"><?php echo htmlspecialchars($apt['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($apt['client_email']): ?>
                                        <p style="margin: 0.25rem 0; font-size: 0.85rem;">
                                            <i class="fas fa-user"></i> Client: <?php echo htmlspecialchars($apt['client_email']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <p style="margin: 0.25rem 0; font-size: 0.85rem;">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($apt['location']); ?>
                                        <?php if ($apt['meeting_link']): ?>
                                            | <a href="<?php echo htmlspecialchars($apt['meeting_link']); ?>" target="_blank">Join Meeting</a>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div>
                                    <span class="appointment-status status-<?php echo $apt['status']; ?>">
                                        <?php echo ucfirst($apt['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="appointment-actions">
                                <?php if ($apt['status'] === 'scheduled'): ?>
                                    <a href="update-appointment.php?id=<?php echo $apt['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="cancel-appointment.php?id=<?php echo $apt['id']; ?>" class="btn btn-danger btn-sm">
                                        <i class="fas fa-times"></i> Cancel
                                    </a>
                                <?php endif; ?>
                                <?php if ($apt['report_id']): ?>
                                    <a href="../report-details.php?id=<?php echo $apt['report_id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-file-alt"></i> View Report
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 3rem; color: var(--gray);">
                        <i class="fas fa-calendar-times" style="font-size: 4rem; margin-bottom: 1rem;"></i>
                        <h3>No Upcoming Appointments</h3>
                        <p>Schedule your first appointment using the form on the left.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        function exportCalendar() {
            // In a real implementation, this would generate and download an ICS file
            alert('Calendar export feature coming soon!');
        }
        
        // Auto-fill current time
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const startTime = document.querySelector('input[name="start_time"]');
            const endTime = document.querySelector('input[name="end_time"]');
            
            if (startTime && !startTime.value) {
                // Set start time to next hour
                const nextHour = new Date(now.getTime() + 60 * 60 * 1000);
                startTime.value = nextHour.toTimeString().substring(0, 5);
            }
            
            if (endTime && !endTime.value && startTime.value) {
                // Set end time to 1 hour after start
                const [hours, minutes] = startTime.value.split(':');
                const endDate = new Date();
                endDate.setHours(parseInt(hours) + 1);
                endDate.setMinutes(parseInt(minutes));
                endTime.value = endDate.toTimeString().substring(0, 5);
            }
        });
    </script>
</body>
</html>