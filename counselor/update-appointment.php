<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
$user_id = $user['id'];

// Get appointment ID
$appointment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$appointment_id) {
    header('Location: calendar.php');
    exit();
}

// Fetch appointment to ensure it exists and belongs to this counselor (or admin)
$sql = "SELECT * FROM appointments WHERE id = ?";
$params = [$appointment_id];

if ($user['role'] !== 'admin') {
    $sql .= " AND counselor_id = ?";
    $params[] = $user_id;
}

$stmt = $db->prepare($sql);
$stmt->execute($params);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    header('Location: calendar.php');
    exit();
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_appointment'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $appointment_date = $_POST['appointment_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $client_email = $_POST['client_email'] ?? '';
    $report_id = $_POST['report_id'] ?: null;
    $location = $_POST['location'] ?? 'Virtual';
    $meeting_link = $_POST['meeting_link'] ?? '';
    $status = $_POST['status'] ?? $appointment['status'];
    
    $update_sql = "
        UPDATE appointments 
        SET title = ?, description = ?, appointment_date = ?, 
            start_time = ?, end_time = ?, client_email = ?, report_id = ?, 
            location = ?, meeting_link = ?, status = ?
        WHERE id = ?
    ";
    
    $update_stmt = $db->prepare($update_sql);
    
    if ($update_stmt->execute([$title, $description, $appointment_date, 
                       $start_time, $end_time, $client_email, $report_id, 
                       $location, $meeting_link, $status, $appointment_id])) {
        $_SESSION['success'] = "Appointment updated successfully!";
        header("Location: calendar.php");
        exit();
    } else {
        $error = "Failed to update appointment.";
    }
}

// Fetch reports for dropdown
$reports_stmt = $db->prepare("
    SELECT r.id, r.report_id, r.incident_type 
    FROM reports r
    INNER JOIN counselor_assignments ca ON r.id = ca.report_id
    WHERE ca.counselor_id = :user_id
    ORDER BY r.report_id DESC
");
$reports_stmt->bindParam(':user_id', $user_id);
$reports_stmt->execute();
$reports = $reports_stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment | SCDPS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .edit-container {
            max-width: 800px;
            margin: 2rem auto;
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <section class="dashboard-content">
        <div class="container">
            <div class="edit-container">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h2><i class="fas fa-edit"></i> Edit Appointment</h2>
                    <a href="calendar.php" class="btn btn-secondary">Back to Calendar</a>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Title *</label>
                        <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($appointment['title']); ?>">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($appointment['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Date *</label>
                        <input type="date" name="appointment_date" class="form-control" required value="<?php echo htmlspecialchars($appointment['appointment_date']); ?>">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                        <div class="form-group">
                            <label>Start Time *</label>
                            <input type="time" name="start_time" class="form-control" required value="<?php echo htmlspecialchars($appointment['start_time']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>End Time *</label>
                            <input type="time" name="end_time" class="form-control" required value="<?php echo htmlspecialchars($appointment['end_time']); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Client Email (Optional)</label>
                        <input type="email" name="client_email" class="form-control" value="<?php echo htmlspecialchars($appointment['client_email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Related Report (Optional)</label>
                        <select name="report_id" class="form-control">
                            <option value="">Select Report</option>
                            <?php foreach ($reports as $report): ?>
                                <option value="<?php echo $report['id']; ?>" <?php echo $appointment['report_id'] == $report['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($report['report_id']) . ' - ' . htmlspecialchars(ucfirst(str_replace('_', ' ', $report['incident_type']))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Location</label>
                        <select name="location" class="form-control">
                            <option value="Virtual" <?php echo $appointment['location'] === 'Virtual' ? 'selected' : ''; ?>>Virtual Meeting</option>
                            <option value="Office" <?php echo $appointment['location'] === 'Office' ? 'selected' : ''; ?>>Office</option>
                            <option value="Conference Room" <?php echo $appointment['location'] === 'Conference Room' ? 'selected' : ''; ?>>Conference Room</option>
                            <option value="Phone" <?php echo $appointment['location'] === 'Phone' ? 'selected' : ''; ?>>Phone Call</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Meeting Link (for virtual sessions)</label>
                        <input type="url" name="meeting_link" class="form-control" value="<?php echo htmlspecialchars($appointment['meeting_link'] ?? ''); ?>">
                    </div>

                    <div class="form-group" style="margin-bottom: 2rem;">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="scheduled" <?php echo $appointment['status'] === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                            <option value="confirmed" <?php echo $appointment['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="completed" <?php echo $appointment['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $appointment['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="no_show" <?php echo $appointment['status'] === 'no_show' ? 'selected' : ''; ?>>No Show</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="update_appointment" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
