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
$comment = sanitizeInput($_POST['comment']);
$is_internal = isset($_POST['is_internal']) ? 1 : 0;

try {
    $stmt = $db->prepare("
        INSERT INTO report_comments 
        (report_id, user_id, comment, is_internal) 
        VALUES (?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $report_id,
        getCurrentUserId(),
        $comment,
        $is_internal
    ]);
    
    // Log activity
    logActivity($db, getCurrentUserId(), 'comment_added', 
               "Added comment to report #{$report_id}", 'report', $report_id);
    
    header("Location: ../view-report.php?id=$report_id&success=Comment added successfully");
    exit();
    
} catch (Exception $e) {
    header("Location: ../view-report.php?id=$report_id&error=" . urlencode($e->getMessage()));
    exit();
}
?>