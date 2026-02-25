<?php
require "../config/db.php";
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM switches WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$switch = $stmt->get_result()->fetch_assoc();

if (!$switch) {
    http_response_code(404);
    echo json_encode(['error' => 'Switch not found']);
    exit;
}

$pingResult = performPing($switch['host']);
$status = $pingResult['status'] ? "UP" : "DOWN";
$color = $pingResult['status'] ? "success" : "danger";
$time = $pingResult['latency'];

echo json_encode([
    'id' => $switch['id'],
    'status' => $status,
    'color' => $color,
    'time' => $time
]);
?>