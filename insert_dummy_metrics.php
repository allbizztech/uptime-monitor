<?php
require 'config/db.php';
$stmt = $conn->prepare("INSERT INTO server_metrics (server_id, cpu_usage, ram_usage, disk_usage, uptime, status, latency) VALUES (3, 15.5, 42.0, 68.3, 12345600, 'up', 12.5)");
if ($stmt->execute()) {
    echo "Inserted dummy metrics for ID 3.\n";
} else {
    echo "Error inserting: " . $stmt->error . "\n";
}
