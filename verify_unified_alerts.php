<?php
require_once 'config/db.php';

echo "Unified Equipment Alert Verification Script\n";
echo "===========================================\n";

// 1. Preparation: Add a test database
$conn->query("DELETE FROM `databases` WHERE name = 'TEST_ALERT_DB'");
$conn->query("INSERT INTO `databases` (name, host, username, password, dbname) VALUES ('TEST_ALERT_DB', '1.2.3.4', 'root', '', 'test')");
$dbId = $conn->insert_id;

$conn->query("UPDATE settings SET setting_value = '1' WHERE setting_key = 'db_alerts_enabled'");
$conn->query("UPDATE settings SET setting_value = 'test@example.com' WHERE setting_key = 'alert_email_recipient'");

function runPoller()
{
    global $dbId, $conn;
    echo "\n--- Running poller simulation ---\n";
    include 'cron/equipment_poller.php';
}

echo "Step 1: Initial check (should mark DOWN, no alert)\n";
runPoller();

$db = $conn->query("SELECT * FROM `databases` WHERE id = $dbId")->fetch_assoc();
echo "State after Run 1: first_down_at=" . ($db['first_down_at'] ?: 'NULL') . ", last_alert_status=" . ($db['last_alert_status'] ?: 'NULL') . "\n";

if (!empty($db['first_down_at']) && ($db['last_alert_status'] ?? 'UP') !== 'DOWN') {
    echo "SUCCESS: first_down_at set, no alert yet.\n";
} else {
    echo "FAIL: first_down_at NOT set correctly.\n";
}

echo "\nStep 2: Simulate > 60s passed\n";
$pastTime = date('Y-m-d H:i:s', time() - 65);
$conn->query("UPDATE `databases` SET first_down_at = '$pastTime' WHERE id = $dbId");

runPoller();

$db = $conn->query("SELECT * FROM `databases` WHERE id = $dbId")->fetch_assoc();
echo "State after Run 2: last_alert_sent_at=" . ($db['last_alert_sent_at'] ?: 'NULL') . ", last_alert_status=" . ($db['last_alert_status'] ?: 'NULL') . "\n";

if (!empty($db['last_alert_sent_at']) && $db['last_alert_status'] === 'DOWN') {
    echo "SUCCESS: Alert sent after threshold.\n";
} else {
    echo "FAIL: Alert NOT sent correctly.\n";
}

echo "\nStep 3: Simulate RECOVERY\n";
// Update host to localhost (which should be UP)
$conn->query("UPDATE `databases` SET host = 'localhost', username = 'root', password = '', dbname = 'uptime_monitor' WHERE id = $dbId");

runPoller();

$db = $conn->query("SELECT * FROM `databases` WHERE id = $dbId")->fetch_assoc();
echo "State after Run 3 (Recovery): first_down_at=" . ($db['first_down_at'] ?: 'NULL') . ", last_alert_status=" . ($db['last_alert_status'] ?: 'NULL') . "\n";

if (empty($db['first_down_at']) && $db['last_alert_status'] === 'UP') {
    echo "SUCCESS: State reset after recovery.\n";
} else {
    echo "FAIL: State NOT reset correctly.\n";
}

// Cleanup
$conn->query("DELETE FROM `databases` WHERE id = $dbId");
echo "\nVerification complete.\n";
