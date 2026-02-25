<?php
require "../config/db.php";
header('Content-Type: application/json');

/* SERVERS CHECK */
$servers = $conn->query("SELECT * FROM servers");
$server_data = [];

while ($s = $servers->fetch_assoc()) {
    $pingResult = performPing($s['host']);
    $status = $pingResult['status'] ? "UP" : "DOWN";
    $color = $pingResult['status'] ? "success" : "danger";
    $time = $pingResult['latency'];

    $conn->query("INSERT INTO logs (server_id, status, response_time) VALUES ({$s['id']}, '$status', $time)");

    $server_data[] = [
        'name' => $s['name'],
        'status' => $status,
        'color' => $color,
        'time' => $time
    ];
}

/* DATABASES CHECK */
$databases = $conn->query("SELECT * FROM `databases`");
$database_data = [];

while ($d = $databases->fetch_assoc()) {
    $start = microtime(true);

    // Suppress warnings for connection errors
    $link = @mysqli_connect($d['host'], $d['username'], $d['password'], $d['dbname']);
    $time = round((microtime(true) - $start) * 1000);

    if ($link) {
        mysqli_close($link);
        $status = "ONLINE";
        $color = "success";
    } else {
        $status = "OFFLINE";
        $color = "danger";
        $time = 0;
    }

    $database_data[] = [
        'name' => $d['name'],
        'dbname' => $d['dbname'],
        'status' => $status,
        'color' => $color,
        'time' => $time
    ];
}

echo json_encode([
    'servers' => $server_data,
    'databases' => $database_data
]);
