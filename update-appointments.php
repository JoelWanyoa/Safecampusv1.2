<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    $stmt = $db->query("SELECT id, client_email, status, meeting_link FROM appointments");
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($appointments);
    
    // Unconditionally update all appointments to have a link
    $updateStmt = $db->exec("UPDATE appointments SET meeting_link = 'https://meet.google.com/abc-defg-hij'");
    echo "Updated $updateStmt appointments with a link.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
