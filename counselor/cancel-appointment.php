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

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cancel'])) {
    $cancel_sql = "UPDATE appointments SET status = 'cancelled' WHERE id = ?";
    $cancel_stmt = $db->prepare($cancel_sql);
    
    if ($cancel_stmt->execute([$appointment_id])) {
        $_SESSION['success'] = "Appointment cancelled successfully.";
        header("Location: calendar.php");
        exit();
    } else {
        $error = "Failed to cancel appointment.";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Appointment | SCDPS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .cancel-container {
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .appointment-summary {
            background: #f8f9fa;
            border-left: 4px solid var(--primary);
            padding: 1rem;
            margin: 1.5rem 0;
            text-align: left;
            border-radius: 0 6px 6px 0;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <section class="dashboard-content">
        <div class="container">
            <div class="cancel-container">
                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #dc2626; margin-bottom: 1rem;"></i>
                <h2>Cancel Appointment</h2>
                
                <p>Are you sure you want to cancel the following appointment?</p>
                
                <div class="appointment-summary">
                    <h3 style="margin-top: 0; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($appointment['title']); ?></h3>
                    <p style="margin: 0.25rem 0; color: var(--gray);">
                        <i class="fas fa-clock"></i> <?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?> 
                        at <?php echo date('g:i A', strtotime($appointment['start_time'])); ?>
                    </p>
                    <p style="margin: 0.25rem 0; color: var(--gray);">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($appointment['location']); ?>
                    </p>
                </div>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" style="background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                    <a href="calendar.php" class="btn btn-secondary">
                        Keep Appointment
                    </a>
                    <button type="submit" name="confirm_cancel" class="btn" style="background: #dc2626; color: white;">
                        Yes, Cancel Appointment
                    </button>
                </form>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
