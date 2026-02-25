<?php
require "../config/db.php";
header('Content-Type: application/json');
if (isset($_SESSION['login'])) {
    session_write_close();
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM servers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$server = $stmt->get_result()->fetch_assoc();

if (!$server) {
    http_response_code(404);
    echo json_encode(['error' => 'Server not found']);
    exit;
}

$pingResult = performPing($server['host']);
$status = $pingResult['status'] ? "UP" : "DOWN";
$color = $pingResult['status'] ? "success" : "danger";
$time = $pingResult['latency'];

// Log result
$log_stmt = $conn->prepare("INSERT INTO logs (server_id, status, response_time) VALUES (?, ?, ?)");
$log_stmt->bind_param("isi", $server['id'], $status, $time);
$log_stmt->execute();

echo json_encode([
    'id' => $server['id'],
    'status' => $status,
    'color' => $color,
    'time' => $time
]);
