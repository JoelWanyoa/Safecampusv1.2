<?php
require_once '../includes/session.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../reports.php");
    exit();
}

// Validate CSRF
if (!validateCsrfToken($_POST['csrf_token'])) {
    header("Location: ../reports.php?error=Invalid CSRF token");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$report_id = intval($_POST['report_id']);
$action = $_POST['action'] ?? 'resolve';

try {
    if ($action === 'resolve') {
        $status = 'resolved';
        $update_note = 'Report marked as resolved';
    } else {
        $status = 'closed';
        $update_note = 'Report closed';
    }
    
    // Update report status
    $stmt = $db->prepare("UPDATE reports SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $report_id]);
    
    // Add update note
    $update_stmt = $db->prepare("
        INSERT INTO report_updates 
        (report_id, update_type, description, updated_by) 
        VALUES (?, 'Status Updated', ?, ?)
    ");
    $update_stmt->execute([$report_id, $update_note, getCurrentUserId()]);
    
    // Log activity
    logActivity($db, getCurrentUserId(), 'report_' . $action, 
               "$action report #{$report_id}", 'report', $report_id);
    
    header("Location: ../view-report.php?id=$report_id&success=Report $action successfully");
    exit();
    
} catch (Exception $e) {
    header("Location: ../view-report.php?id=$report_id&error=" . urlencode($e->getMessage()));
    exit();
}
?>