<?php
require 'config/db.php';
$sql = "ALTER TABLE fingerprints ADD COLUMN first_down_at TIMESTAMP NULL AFTER last_alert_sent_at";
if ($conn->query($sql)) {
    echo "Column added successfully\n";
} else {
    echo "Error adding column: " . $conn->error . "\n";
}
