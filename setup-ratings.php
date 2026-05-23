<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

try {
    $db->exec("
        CREATE TABLE IF NOT EXISTS counselor_ratings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            report_id INT NOT NULL,
            student_id INT NOT NULL,
            counselor_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            feedback TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (counselor_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_report_rating (report_id)
        )
    ");
    echo "Successfully created counselor_ratings table.\n";
} catch (PDOException $e) {
    echo "Error creating table: " . $e->getMessage() . "\n";
}
