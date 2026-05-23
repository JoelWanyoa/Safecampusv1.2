<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all existing reports
$query = "SELECT id, created_at FROM reports";
$stmt = $db->query($query);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($reports as $report) {
    // Check if timeline entry already exists
    $check_query = "SELECT COUNT(*) as count FROM report_updates WHERE report_id = :report_id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':report_id', $report['id']);
    $check_stmt->execute();
    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        // Insert initial timeline entry
        $insert_query = "INSERT INTO report_updates (report_id, update_type, description, updated_by, created_at) 
                        VALUES (:report_id, 'Report Created', 'Report was submitted successfully.', 'System', :created_at)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':report_id', $report['id']);
        $insert_stmt->bindParam(':created_at', $report['created_at']);
        $insert_stmt->execute();
        
        echo "Added timeline entry for report ID: " . $report['id'] . "<br>";
    }
}

echo "Done!";
?>