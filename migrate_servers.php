<?php
require 'config/db.php';

// 1. Add columns to servers table
$conn->query("ALTER TABLE servers ADD COLUMN last_alert_status ENUM('UP', 'DOWN') DEFAULT 'UP' AFTER check_interval");
$conn->query("ALTER TABLE servers ADD COLUMN last_alert_sent_at TIMESTAMP NULL AFTER last_alert_status");
$conn->query("ALTER TABLE servers ADD COLUMN first_down_at TIMESTAMP NULL AFTER last_alert_sent_at");

echo "Servers table updated.\n";

// 2. Add server_alerts_enabled to settings
$res = $conn->query("SELECT * FROM settings WHERE setting_key = 'server_alerts_enabled'");
if ($res->num_rows == 0) {
    $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('server_alerts_enabled', '0')");
    echo "Setting server_alerts_enabled added.\n";
} else {
    echo "Setting server_alerts_enabled already exists.\n";
}
