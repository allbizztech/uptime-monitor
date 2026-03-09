<?php
require 'config/db.php';

$tables = array('databases', 'switches', 'aps', 'storages', 'cameras');

foreach ($tables as $table) {
    echo "Updating table: $table...\n";
    $conn->query("ALTER TABLE `$table` ADD COLUMN last_alert_status ENUM('UP', 'DOWN') DEFAULT 'UP'");
    $conn->query("ALTER TABLE `$table` ADD COLUMN last_alert_sent_at TIMESTAMP NULL");
    $conn->query("ALTER TABLE `$table` ADD COLUMN first_down_at TIMESTAMP NULL");
}

$settings = array(
    'db_alerts_enabled' => '0',
    'switch_alerts_enabled' => '0',
    'ap_alerts_enabled' => '0',
    'storage_alerts_enabled' => '0',
    'camera_alerts_enabled' => '0'
);

foreach ($settings as $key => $value) {
    $res = $conn->query("SELECT * FROM settings WHERE setting_key = '$key'");
    if ($res->num_rows == 0) {
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('$key', '$value')");
        echo "Added setting: $key\n";
    } else {
        echo "Setting $key already exists.\n";
    }
}

echo "Database migration completed.\n";
