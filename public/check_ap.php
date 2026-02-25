<?php
require "../config/db.php";
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing ID']);
    exit;
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM aps WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$ap = $stmt->get_result()->fetch_assoc();

if (!$ap) {
    http_response_code(404);
    echo json_encode(['error' => 'AP not found']);
    exit;
}

$pingResult = performPing($ap['host']);
$status = $pingResult['status'] ? "UP" : "DOWN";
$color = $pingResult['status'] ? "success" : "danger";
$time = $pingResult['latency'];

echo json_encode([
    'id' => $ap['id'],
    'status' => $status,
    'color' => $color,
    'time' => $time
]);
?>