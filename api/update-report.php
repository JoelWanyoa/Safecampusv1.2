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
$update_type = sanitizeInput($_POST['update_type'] ?? 'Status Update');
$description = sanitizeInput($_POST['description']);
$is_internal = isset($_POST['is_internal']) ? 1 : 0;

try {
    $stmt = $db->prepare("
        INSERT INTO report_updates 
        (report_id, update_type, description, updated_by, is_internal) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $report_id,
        $update_type,
        $description,
        getCurrentUserId(),
        $is_internal
    ]);
    
    // Update report status if provided
    if (!empty($_POST['new_status'])) {
        $status_stmt = $db->prepare("UPDATE reports SET status = ? WHERE id = ?");
        $status_stmt->execute([$_POST['new_status'], $report_id]);
    }
    
    // Log activity
    logActivity($db, getCurrentUserId(), 'report_updated', 
               "Added update to report #{$report_id}", 'report', $report_id);
    
    header("Location: ../view-report.php?id=$report_id&success=Update added successfully");
    exit();
    
} catch (Exception $e) {
    header("Location: ../view-report.php?id=$report_id&error=" . urlencode($e->getMessage()));
    exit();
}
?>