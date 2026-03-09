<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    http_response_code(401);
    exit;
}
session_write_close();

header('Content-Type: application/json');

// Disable mysqli exceptions to prevent script halt on connection failure
mysqli_report(MYSQLI_REPORT_OFF);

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
        // --- SERVER: Always do a live ping for real-time accuracy ---
        $pingResult = performPing($info['host']);
        $liveStatus = $pingResult['status'] ? 'up' : 'down';
        $liveLatency = $pingResult['latency'];

        // --- NEW: Live SNMP polling ---
        require_once "../cron/snmp_funcs.php";
        
        $cpu = null;
        $ram = null;
        $disk = null;
        $uptime = null;
        
        if (!empty($info['snmp_enabled'])) {
            $snmpData = null;
            if ($info['snmp_version'] === 'v3') {
                $snmpData = performSnmpV3($info);
            } elseif ($info['snmp_version'] === 'v2c') {
                $snmpData = performSnmpV2c($info);
            }
            if ($snmpData) {
                $cpu = $snmpData['cpu'];
                $ram = $snmpData['ram'];
                $disk = $snmpData['disk'];
                $uptime = $snmpData['uptime'];
                
                // If ping failed but SNMP succeeded, it's actually UP
                if ($liveStatus === 'down') {
                    $liveStatus = 'up';
                }
            }
        }

        // Save result record with fresh SNMP data
        $ins = $conn->prepare("INSERT INTO server_metrics (server_id, status, latency, cpu_usage, ram_usage, disk_usage, uptime) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("isddddi", $id, $liveStatus, $liveLatency, $cpu, $ram, $disk, $uptime);
        $ins->execute();

        $status = strtoupper($liveStatus);
        $color = ($status === 'UP') ? 'success' : 'danger';
        $time = (int) $liveLatency;

        // Use the freshly fetched metrics if available, otherwise fetch the last one from DB
        if ($cpu !== null) {
            $snmp = [
                'cpu_usage' => $cpu,
                'ram_usage' => $ram,
                'disk_usage' => $disk,
                'uptime' => $uptime,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        } else {
            // Fetch latest historical SNMP data
            $m_stmt = $conn->prepare("SELECT cpu_usage, ram_usage, disk_usage, uptime, created_at FROM server_metrics WHERE server_id = ? AND cpu_usage IS NOT NULL ORDER BY id DESC LIMIT 1");
            $m_stmt->bind_param("i", $id);
            $m_stmt->execute();
            $snmp = $m_stmt->get_result()->fetch_assoc();
        }

        $result_item = [
            'id' => $id,
            'type' => $type,
            'status' => $status,
            'color' => $color,
            'time' => $time,
        ];
        if ($snmp) {
            $result_item['metrics'] = [
                'cpu' => $snmp['cpu_usage'],
                'ram' => $snmp['ram_usage'],
                'disk' => $snmp['disk_usage'],
                'uptime' => $snmp['uptime'],
                'last_check' => $snmp['created_at'],
            ];
        }
        $results[] = $result_item;
        continue;
    }

    // --- Reset variables ---
    $status = "DOWN";
    $color = "danger";
    $time = 0;
    $start = microtime(true);

    if ($type === 'db') {
        $db_host = $info['host'];
        $db_user = $info['username'];
        $db_pass = $info['password'];
        $db_name = $info['dbname'];
        $db_port = (int) ($info['port'] ?? 3306);
        if ($db_port <= 0) $db_port = 3306;

        $tmp_conn = mysqli_init();
        mysqli_options($tmp_conn, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        $connected = @mysqli_real_connect($tmp_conn, $db_host, $db_user, $db_pass, $db_name, $db_port);
        $time = round((microtime(true) - $start) * 1000);

        if ($connected && !$tmp_conn->connect_error) {
            $status = "UP";
            $color = "success";

            $db_metrics = ['version' => 'N/A', 'connections' => 'N/A', 'size_mb' => 0];

            // Fetch MySQL Version
            $v_res = $tmp_conn->query("SELECT VERSION() as v");
            if ($v_res) {
                $v_row = $v_res->fetch_assoc();
                $db_metrics['version'] = $v_row['v'];
            }

            // Fetch Active Connections
            $c_res = $tmp_conn->query("SHOW GLOBAL STATUS LIKE 'Threads_connected'");
            if ($c_res) {
                $c_row = $c_res->fetch_assoc();
                $db_metrics['connections'] = $c_row['Value'];
            }

            // Fetch Database Size
            $s_res = $tmp_conn->query("SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb FROM information_schema.TABLES WHERE table_schema = '$db_name'");
            if ($s_res) {
                $s_row = $s_res->fetch_assoc();
                $db_metrics['size_mb'] = round((float) ($s_row['size_mb'] ?? 0), 2);
            }

            $tmp_conn->close();

            $results[] = [
                'id' => $id,
                'type' => $type,
                'status' => $status,
                'color' => $color,
                'time' => $time,
                'metrics' => $db_metrics
            ];
            continue;
        }
    } else {
        $pingResult = performPing($info['host']);
        $status = $pingResult['status'] ? "UP" : "DOWN";
        $color = $pingResult['status'] ? "success" : "danger";
        $time = $pingResult['latency'];
    }

    if ($type !== 'server') {
        $log_stmt = $conn->prepare("INSERT INTO logs (server_id, status, response_time) VALUES (?, ?, ?)");
        $log_stmt->bind_param("isi", $id, $status, $time);
        $log_stmt->execute();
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