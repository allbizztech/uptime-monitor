<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    http_response_code(401);
    exit;
}
session_write_close();

header('Content-Type: application/json');

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || !isset($data['items']) || !is_array($data['items'])) {
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$results = [];

foreach ($data['items'] as $item) {
    if (!isset($item['id']) || !isset($item['type']))
        continue;

    $id = (int) $item['id'];
    $type = $item['type'];

    $table = '';
    switch ($type) {
        case 'server':
            $table = 'servers';
            break;
        case 'db':
            $table = 'databases';
            break;
        case 'switch':
            $table = 'switches';
            break;
        case 'ap':
            $table = 'aps';
            break;
        case 'storage':
            $table = 'storages';
            break;
        case 'camera':
            $table = 'cameras';
            break;
        case 'fingerprint':
            $table = 'fingerprints';
            break;
    }

    if (!$table)
        continue;

    // Fetch info with prepared statement
    $stmt = $conn->prepare("SELECT * FROM `$table` WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $info = $stmt->get_result()->fetch_assoc();

    if (!$info)
        continue;

    $status = "DOWN";
    $color = "danger";
    $time = 0;

    if ($type === 'server') {
        // Fetch latest metrics from DB
        $m_stmt = $conn->prepare("SELECT status, latency, cpu_usage, ram_usage, disk_usage, uptime, created_at FROM server_metrics WHERE server_id = ? ORDER BY id DESC LIMIT 1");
        $m_stmt->bind_param("i", $id);
        $m_stmt->execute();
        $metric = $m_stmt->get_result()->fetch_assoc();

        if ($metric) {
            $status = strtoupper($metric['status']); // 'UP' or 'DOWN'
            $color = ($status === 'UP') ? 'success' : 'danger';
            $time = (int) $metric['latency'];
            // Add extra metrics
            $results[] = [
                'id' => $id,
                'type' => $type,
                'status' => $status,
                'color' => $color,
                'time' => $time,
                'metrics' => [
                    'cpu' => $metric['cpu_usage'],
                    'ram' => $metric['ram_usage'],
                    'disk' => $metric['disk_usage'],
                    'uptime' => $metric['uptime'],
                    'last_check' => $metric['created_at']
                ]
            ];
            continue; // Skip the live check below
        }
    }

    $start = microtime(true);

    if ($type === 'db') {
        // DB check
        $tmp_conn = @new mysqli($info['host'], $info['username'], $info['password'], $info['dbname']);
        $time = round((microtime(true) - $start) * 1000);
        if (!$tmp_conn->connect_error) {
            $status = "UP";
            $color = "success";
            $tmp_conn->close();
        }
    } else {
        $pingResult = performPing($info['host']);
        $status = $pingResult['status'] ? "UP" : "DOWN";
        $color = $pingResult['status'] ? "success" : "danger";
        $time = $pingResult['latency'];
    }

    // Only log manual legacy checks if not server (since servers are logged by poller)
    if ($type !== 'server') {
        $log_stmt = $conn->prepare("INSERT INTO logs (server_id, status, response_time) VALUES (?, ?, ?)");
        $log_stmt->bind_param("isi", $id, $status, $time);
        $log_stmt->execute();
    }

    // Alerting for Fingerprint
    if ($type === 'fingerprint') {
        $alert_enabled = get_setting('fingerprint_alerts_enabled') == '1';

        if ($alert_enabled) {
            if ($status === "DOWN" && $info['last_alert_status'] === 'UP') {
                // Atomic update to prevent duplicate alerts
                $upd = $conn->prepare("UPDATE fingerprints SET last_alert_status = 'DOWN', last_alert_sent_at = NOW() WHERE id = ? AND last_alert_status = 'UP'");
                $upd->bind_param("i", $id);
                $upd->execute();

                if ($upd->affected_rows > 0) {
                    sendAlertEmail($info['name'], $info['host'], "DOWN");
                }
            } elseif ($status === "UP" && $info['last_alert_status'] === 'DOWN') {
                // Atomic update to prevent duplicate alerts
                $upd = $conn->prepare("UPDATE fingerprints SET last_alert_status = 'UP' WHERE id = ? AND last_alert_status = 'DOWN'");
                $upd->bind_param("i", $id);
                $upd->execute();

                if ($upd->affected_rows > 0) {
                    $incidentStart = $info['last_alert_sent_at'];
                    sendAlertEmail($info['name'], $info['host'], "UP", $incidentStart);
                    // Clear the sent_at after sending UP alert
                    $conn->query("UPDATE fingerprints SET last_alert_sent_at = NULL WHERE id = $id");
                }
            }
        }
    }

    $results[] = [
        'id' => $id,
        'type' => $type,
        'status' => $status,
        'color' => $color,
        'time' => $time
    ];
}

echo json_encode($results);
?>