<?php
require 'config/db.php';

// Enable server alerts for testing
$conn->query("UPDATE settings SET setting_value = '1' WHERE setting_key = 'server_alerts_enabled'");

echo "Simulating server downtime for testing...\n";

// 1. Pick a server to test with
$res = $conn->query("SELECT * FROM servers LIMIT 1");
$server = $res->fetch_assoc();
if (!$server) {
    die("No servers found to test with.\n");
}
$serverId = $server['id'];
$serverName = $server['name'];

echo "Testing with server: $serverName (ID: $serverId)\n";

// 2. Reset server state
$conn->query("UPDATE servers SET first_down_at = NULL, last_alert_status = 'UP', last_alert_sent_at = NULL WHERE id = $serverId");

// 3. First run: should detect DOWN, but not send email.
echo "\n--- Run 1: Initial detected DOWN ---\n";
// We force the status by mocking metrics or just letting the poller fail (if we use a bogus host).
// To be safe, we'll manually set a metric that is DOWN right before running poller, 
// OR we can temporarily change the server host to something bogus.
$originalHost = $server['host'];
$conn->query("UPDATE servers SET host = '0.0.0.0' WHERE id = $serverId");

// Run poller
exec("php cron/poller.php", $output);
echo implode("\n", array_slice($output, -10)) . "\n";

// Check state
$res = $conn->query("SELECT first_down_at, last_alert_status, last_alert_sent_at FROM servers WHERE id = $serverId");
$state = $res->fetch_assoc();
echo "State after Run 1: first_down_at=" . ($state['first_down_at'] ?: 'NULL') . ", last_alert_status=" . $state['last_alert_status'] . ", last_alert_sent_at=" . ($state['last_alert_sent_at'] ?: 'NULL') . "\n";

if ($state['first_down_at'] && $state['last_alert_status'] === 'UP') {
    echo "SUCCESS: first_down_at set, alert NOT yet sent.\n";
} else {
    echo "FAIL: first_down_at not set or alert sent too early.\n";
}

// 4. Wait 65 seconds (simulated)
echo "\nSimulating 65 seconds passing...\n";
$backDate = date('Y-m-d H:i:s', time() - 65);
$conn->query("UPDATE servers SET first_down_at = '$backDate' WHERE id = $serverId");

// 5. Second run: should send email.
echo "\n--- Run 2: Still DOWN after 1 minute ---\n";
exec("php cron/poller.php", $output2);
echo implode("\n", array_slice($output2, -10)) . "\n";

// Check state
$res = $conn->query("SELECT first_down_at, last_alert_status, last_alert_sent_at FROM servers WHERE id = $serverId");
$state = $res->fetch_assoc();
echo "State after Run 2: first_down_at=" . ($state['first_down_at'] ?: 'NULL') . ", last_alert_status=" . $state['last_alert_status'] . ", last_alert_sent_at=" . ($state['last_alert_sent_at'] ?: 'NULL') . "\n";

if ($state['last_alert_status'] === 'DOWN' && $state['last_alert_sent_at']) {
    echo "SUCCESS: Alert sent after 1 minute boundary.\n";
} else {
    echo "FAIL: Alert NOT sent despite being down for > 60s.\n";
}

// 6. Recovery: Set host back
echo "\n--- Run 3: Recovery ---\n";
$conn->query("UPDATE servers SET host = '$originalHost' WHERE id = $serverId");
exec("php cron/poller.php", $output3);
echo implode("\n", array_slice($output3, -10)) . "\n";

// Check state
$res = $conn->query("SELECT first_down_at, last_alert_status, last_alert_sent_at FROM servers WHERE id = $serverId");
$state = $res->fetch_assoc();
echo "State after Run 3 (Recovery): first_down_at=" . ($state['first_down_at'] ?: 'NULL') . ", last_alert_status=" . $state['last_alert_status'] . "\n";

if (empty($state['first_down_at']) && $state['last_alert_status'] === 'UP') {
    echo "SUCCESS: State reset after recovery.\n";
} else {
    echo "FAIL: State NOT reset correctly.\n";
}

// Cleanup
$conn->query("UPDATE servers SET host = '$originalHost' WHERE id = $serverId");
echo "\nVerification complete.\n";
