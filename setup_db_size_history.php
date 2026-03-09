<?php
require 'config/db.php';

// Create db_size_history table for tracking database size over time
$sql = "CREATE TABLE IF NOT EXISTS `db_size_history` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    database_id INT UNSIGNED NOT NULL,
    total_size_mb DECIMAL(12,2) NOT NULL DEFAULT 0,
    recorded_at DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_daily (database_id, recorded_at),
    INDEX idx_database_date (database_id, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "Table 'db_size_history' created successfully\n";
}
else {
    echo "Error creating table: " . $conn->error . "\n";
}
?>
