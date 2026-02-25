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
$stmt = $conn->prepare("SELECT * FROM `databases` WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$db = $stmt->get_result()->fetch_assoc();

if (!$db) {
    http_response_code(404);
    echo json_encode(['error' => 'Database not found']);
    exit;
}

$host = $db['host'];
$port = 3306;

// Handle "host:port" format
if (strpos($host, ':') !== false) {
    $parts = explode(':', $host);
    $host = $parts[0];
    $port = intval($parts[1]);
}

$start = microtime(true);
$fp = @fsockopen($host, $port, $errno, $errstr, 2);
$time = round((microtime(true) - $start) * 1000);

if ($fp) {
    fclose($fp);
    $status = "ONLINE";
    $color = "success";
} else {
    $status = "OFFLINE";
    $color = "danger";
    $time = 0;
}

echo json_encode([
    'id' => $db['id'],
    'status' => $status,
    'color' => $color,
    'time' => $time
]);
