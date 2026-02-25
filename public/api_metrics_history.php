<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    http_response_code(401);
    exit;
}
session_write_close();

header('Content-Type: application/json');

if (!isset($_GET['server_id'])) {
    echo json_encode(['error' => 'Missing server_id']);
    exit;
}

$serverId = (int) $_GET['server_id'];
$range = $_GET['range'] ?? '24h'; // Default 24 hours

// Calculate start time
$startTime = date('Y-m-d H:i:s', strtotime('-24 hours'));
if ($range === '7d') {
    $startTime = date('Y-m-d H:i:s', strtotime('-7 days'));
} elseif ($range === '30d') {
    $startTime = date('Y-m-d H:i:s', strtotime('-30 days'));
}

// Fetch metrics
// We might need to downsample for longer ranges, but for 24h (1440 mins), returning all is okay for now.
// However, creating a lighter payload is better.
// Let's just fetch all rows for now.

$stmt = $conn->prepare("SELECT created_at, cpu_usage, ram_usage, disk_usage, latency FROM server_metrics WHERE server_id = ? AND created_at >= ? ORDER BY created_at ASC");
$stmt->bind_param("is", $serverId, $startTime);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'time' => $row['created_at'],
        'cpu' => (float) $row['cpu_usage'],
        'ram' => (float) $row['ram_usage'],
        'disk' => (float) $row['disk_usage'],
        'latency' => (float) $row['latency']
    ];
}

echo json_encode($data);
