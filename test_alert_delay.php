<?php
require 'config/db.php';

// 1. Reset state to UP
$conn->query("UPDATE fingerprints SET last_alert_status = 'UP', last_alert_sent_at = NULL, first_down_at = NULL WHERE id = 1");
echo "1. Reset device 1 to UP.\n";

// 2. Run poller while device is UP (assuming it really is UP or we mock performPing)
// Let's modify the host temporarily to something that will fail ping if we want to simulate DOWN
$conn->query("UPDATE fingerprints SET host = '127.0.0.255' WHERE id = 1");
echo "2. Set invalid host for device 1.\n";

// 3. Run poller 1st time - should detect DOWN and set first_down_at
echo "3. Running poller (1st detection)...\n";
exec('php cron/fingerprint_poller.php', $output1);
echo implode("\n", $output1) . "\n";

// 4. Check DB
$res = $conn->query("SELECT last_alert_status, first_down_at, last_alert_sent_at FROM fingerprints WHERE id = 1");
$row = $res->fetch_assoc();
echo "   Status: {$row['last_alert_status']}, First Down: {$row['first_down_at']}, Alert Sent: " . ($row['last_alert_sent_at'] ?: 'No') . "\n";

if ($row['last_alert_status'] === 'DOWN' && !empty($row['first_down_at']) && empty($row['last_alert_sent_at'])) {
    echo "   PASS: Status set to DOWN, first_down_at set, alert NOT sent.\n";
} else {
    echo "   FAIL: Unexpected state.\n";
}

// 5. Simulate 61 seconds later
echo "4. Simulating 61 seconds later...\n";
$conn->query("UPDATE fingerprints SET first_down_at = DATE_SUB(NOW(), INTERVAL 61 SECOND) WHERE id = 1");

// 6. Run poller 2nd time - should send alert
echo "5. Running poller (2nd detection, after delay)...\n";
exec('php cron/fingerprint_poller.php', $output2);
echo implode("\n", $output2) . "\n";

// 7. Check DB
$res = $conn->query("SELECT last_alert_status, first_down_at, last_alert_sent_at FROM fingerprints WHERE id = 1");
$row = $res->fetch_assoc();
echo "   Status: {$row['last_alert_status']}, Alert Sent: " . ($row['last_alert_sent_at'] ?: 'No') . "\n";

if (!empty($row['last_alert_sent_at'])) {
    echo "   PASS: Alert sent after 1 minute delay.\n";
} else {
    echo "   FAIL: Alert NOT sent.\n";
}

// 8. Restore
$conn->query("UPDATE fingerprints SET host = 'localhost' WHERE id = 1"); // Assuming localhost is valid
$conn->query("UPDATE fingerprints SET last_alert_status = 'UP', last_alert_sent_at = NULL, first_down_at = NULL WHERE id = 1");
echo "6. Restored device 1.\n";
