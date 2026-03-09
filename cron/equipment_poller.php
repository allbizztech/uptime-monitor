<?php
/**
 * Equipment Poller for Uptime Monitor
 * checks Databases, Switches, APs, Storages, Cameras
 */

require_once __DIR__ . '/../config/db.php';
set_time_limit(0);

if (!function_exists('checkEquipment')) {
    function checkEquipment($item, $type, $config, $conn)
    {
        $id = $item['id'];
        $name = $item['name'];
        $host = $item['host'];
        $table = $config['table'];

        echo "  - Checking $name ($host)... ";

        $status = 'down';
        $latency = 0;

        if ($type === 'db') {
            $start = microtime(true);
            try {
                $tmp_conn = @new mysqli($host, $item['username'], $item['password'], $item['dbname']);
                $latency = round((microtime(true) - $start) * 1000);
                if ($tmp_conn && !$tmp_conn->connect_error) {
                    $status = 'up';
                    $tmp_conn->close();
                }
            } catch (Throwable $e) {
                $latency = round((microtime(true) - $start) * 1000);
                $status = 'down';
            }
        } else {
            $result = performPing($host);
            $status = $result['status'] ? 'up' : 'down';
            $latency = $result['latency'];
        }

        echo "$status ({$latency}ms)\n";

        // Standard Log
        $log_stmt = $conn->prepare("INSERT INTO logs (server_id, status, response_time) VALUES (?, ?, ?)");
        $log_stmt->bind_param("isi", $id, $status, $latency);
        $log_stmt->execute();

        // --- ALERT LOGIC (1-minute delay) ---
        $lastAlertStatus = $item['last_alert_status'];
        $lastAlertSentAt = $item['last_alert_sent_at'];
        $firstDownAt = $item['first_down_at'];
        $newFirstDownAt = $firstDownAt;
        $newLastAlertStatus = $lastAlertStatus;
        $newLastAlertSentAt = $lastAlertSentAt;

        if ($status === 'down') {
            if (empty($firstDownAt)) {
                $newFirstDownAt = date('Y-m-d H:i:s');
            } else {
                $downTime = time() - strtotime($firstDownAt);
                if ($downTime >= 60) {
                    if ($lastAlertStatus !== 'DOWN') {
                        echo "    * Sending Alert Email (DOWN for {$downTime}s)...\n";
                        if (sendAlertEmail($name, $host, 'DOWN', $firstDownAt, $type)) {
                            $newLastAlertStatus = 'DOWN';
                            $newLastAlertSentAt = date('Y-m-d H:i:s');
                        }
                    }
                }
            }
        } else {
            if ($lastAlertStatus === 'DOWN') {
                echo "    * Sending Recovery Email...\n";
                sendAlertEmail($name, $host, 'UP', $firstDownAt, $type);
            }
            $newFirstDownAt = null;
            $newLastAlertStatus = 'UP';
        }

        if ($newFirstDownAt !== $firstDownAt || $newLastAlertStatus !== $lastAlertStatus || $newLastAlertSentAt !== $lastAlertSentAt) {
            $stmt = $conn->prepare("UPDATE `$table` SET first_down_at = ?, last_alert_status = ?, last_alert_sent_at = ? WHERE id = ?");
            $stmt->bind_param("sssi", $newFirstDownAt, $newLastAlertStatus, $newLastAlertSentAt, $id);
            $stmt->execute();
        }
    }
}

echo "Starting Equipment Poller at " . date('Y-m-d H:i:s') . "\n";

$equipment_types = [
    'db' => ['table' => 'databases', 'label' => 'Database'],
    'switch' => ['table' => 'switches', 'label' => 'Switch'],
    'ap' => ['table' => 'aps', 'label' => 'Access Point'],
    'storage' => ['table' => 'storages', 'label' => 'Storage'],
    'camera' => ['table' => 'cameras', 'label' => 'Camera'],
];

foreach ($equipment_types as $type => $config) {
    $table = $config['table'];
    $label = $config['label'];
    echo "Checking $label ($table)...\n";

    $res = $conn->query("SELECT * FROM `$table` ");
    if (!$res)
        continue;

    while ($item = $res->fetch_assoc()) {
        checkEquipment($item, $type, $config, $conn);
    }
}

echo "Equipment Poller finished at " . date('Y-m-d H:i:s') . "\n";
