<?php
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();
try {
    $db->exec("UPDATE appointments SET meeting_link = NULL WHERE meeting_link = 'https://meet.google.com/abc-defg-hij'");
    echo "Removed dummy links";
} catch (Exception $e) {}
?>
