<?php
/**
 * Background Poller for Uptime Monitor
 * Run this script via cron or scheduled task every 1 minute.
 * Example: * * * * * php /path/to/cron/poller.php
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/snmp_funcs.php';

// Set unlimited execution time for the poller
set_time_limit(0);

echo "Starting Poller at " . date('Y-m-d H:i:s') . "\n";

// Fetch servers that need checking
$sql = "SELECT * FROM servers";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($server = $result->fetch_assoc()) {
        checkServer($server, $conn);
    }
}
else {
    echo "No servers found.\n";
}

echo "Poller finished at " . date('Y-m-d H:i:s') . "\n";


function checkServer($server, $conn)
{
    $serverId = $server['id'];
    $host = $server['host'];
    $name = $server['name'];
    $snmpEnabled = $server['snmp_enabled'];

    echo "Checking {$name} ({$host})...\n";

    // 1. Ping Check
    $pingResult = performPing($host);
    $status = $pingResult['status'] ? 'up' : 'down';
    $latency = $pingResult['latency'];

    // 1.1 HTTP Check (If Ping fails and HTTP is enabled)
    if ($status === 'down' && $server['http_enabled'] && !empty($server['http_url'])) {
        echo "  - Ping failed. Attempting HTTP Check: {$server['http_url']}...\n";
        $httpResult = performHttpCheck($server['http_url']);
        if ($httpResult['status']) {
            echo "  - HTTP Success! Marking as UP. Latency: {$httpResult['latency']}ms\n";
            $status = 'up';
            $latency = $httpResult['latency'];
        }
        else {
            echo "  - HTTP Check failed.\n";
        }
    }

    $cpu = null;
    $ram = null;
    $ram_total = null;
    $ram_used = null;
    $disk = null;
    $disk_total = null;
    $disk_used = null;
    $uptime = null;

    // 2. SNMP Check
    if ($snmpEnabled) {
        $snmpData = null;
        if ($server['snmp_version'] === 'v3') {
            echo "  - Attempting SNMP v3 query...\n";
            $snmpData = performSnmpV3($server);
        }
        elseif ($server['snmp_version'] === 'v2c') {
            echo "  - Attempting SNMP v2c query...\n";
            $snmpData = performSnmpV2c($server);
        }
        else {
            echo "  - SNMP skipped: Version {$server['snmp_version']} not supported yet.\n";
        }

        if ($snmpData) {
            $cpu = $snmpData['cpu'];
            $ram = $snmpData['ram'];
            $ram_total = $snmpData['ram_total'];
            $ram_used = $snmpData['ram_used'];
            $disk = $snmpData['disk'];
            $disk_total = $snmpData['disk_total'];
            $disk_used = $snmpData['disk_used'];
            $uptime = $snmpData['uptime'];
            echo "  - OIDs fetched. CPU: $cpu%, RAM: $ram%, Disk: $disk%\n";

            if ($status === 'down') {
                echo "  - Host was Ping-DOWN but SNMP-UP. Marking as UP.\n";
                $status = 'up';
            }
        }
        else {
            echo "  - SNMP failure (returned null).\n";
        }
    }

    // 3. Save Metrics
    $stmt = $conn->prepare("INSERT INTO server_metrics (server_id, cpu_usage, ram_usage, ram_total, ram_used, disk_usage, disk_total, disk_used, uptime, status, latency) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    // i: integer, d: double, s: string
    // server_id(i), cpu(d), ram(d), ram_total(d), ram_used(d), disk(d), disk_total(d), disk_used(d), uptime(i), status(s), latency(d)
    $stmt->bind_param("idddddddisd", $serverId, $cpu, $ram, $ram_total, $ram_used, $disk, $disk_total, $disk_used, $uptime, $status, $latency);

    if ($stmt->execute()) {
        echo "  - Metrics saved. Status: $status\n";
    }
    else {
        echo "  - Error saving metrics: " . $stmt->error . "\n";
    }

    // Alert Logic
    $lastAlertStatus = $server['last_alert_status'];
    $lastAlertSentAt = $server['last_alert_sent_at'];
    $firstDownAt = $server['first_down_at'];
    $newFirstDownAt = $firstDownAt;
    $newLastAlertStatus = $lastAlertStatus;
    $newLastAlertSentAt = $lastAlertSentAt;

    if ($status === 'down') {
        if (empty($firstDownAt)) {
            $newFirstDownAt = date('Y-m-d H:i:s');
            echo "  - Device first detected DOWN at $newFirstDownAt. Waiting for 1-minute threshold.\n";
        }
        else {
            $downTime = time() - strtotime($firstDownAt);
            if ($downTime >= 60) {
                if ($lastAlertStatus !== 'DOWN') {
                    echo "  - Device DOWN for {$downTime}s. Sending Alert Email...\n";
                    if (sendAlertEmail($name, $host, 'DOWN', $firstDownAt, 'server')) {
                        $newLastAlertStatus = 'DOWN';
                        $newLastAlertSentAt = date('Y-m-d H:i:s');
                    }
                }
                else {
                    echo "  - Device still DOWN ({$downTime}s). Alert already sent.\n";
                }
            }
            else {
                echo "  - Device DOWN for {$downTime}s. Waiting for 1-minute threshold.\n";
            }
        }
    }
    else {
        if ($lastAlertStatus === 'DOWN') {
            echo "  - Device recovered. Sending Recovery Email...\n";
            sendAlertEmail($name, $host, 'UP', $firstDownAt, 'server');
        }
        $newFirstDownAt = null;
        $newLastAlertStatus = 'UP';
    }

    if ($newFirstDownAt !== $firstDownAt || $newLastAlertStatus !== $lastAlertStatus || $newLastAlertSentAt !== $lastAlertSentAt) {
        $upStmt = $conn->prepare("UPDATE servers SET first_down_at = ?, last_alert_status = ?, last_alert_sent_at = ? WHERE id = ?");
        $upStmt->bind_param("sssi", $newFirstDownAt, $newLastAlertStatus, $newLastAlertSentAt, $serverId);
        $upStmt->execute();
    }
}

function performHttpCheck($url)
{
    $startTime = microtime(true);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $latency = round((microtime(true) - $startTime) * 1000, 2);
    curl_close($ch);
    $isUp = ($httpCode >= 200 && $httpCode < 400);
    return ['status' => $isUp, 'latency' => $latency];
}
