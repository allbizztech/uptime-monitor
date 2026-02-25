<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    http_response_code(401);
    exit;
}
session_write_close();
header('Content-Type: application/json');

// Fetch Servers
$servers = [];
$result = $conn->query("SELECT id, name, host, check_interval FROM servers ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $servers[] = $row;
}

// Fetch Databases
$databases = [];
$result = $conn->query("SELECT id, name, dbname, host, check_interval FROM `databases` ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $databases[] = $row;
}

// Fetch Switches
$switches = [];
$result = $conn->query("SELECT id, name, host, check_interval FROM switches ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $switches[] = $row;
}

// Fetch APs
$aps = [];
$result = $conn->query("SELECT id, name, host, check_interval FROM aps ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $aps[] = $row;
}

// Fetch Storages
$storages = [];
$result = $conn->query("SELECT id, name, host, check_interval FROM storages ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $storages[] = $row;
}

// Fetch Cameras
$cameras = [];
$result = $conn->query("SELECT id, name, host, check_interval FROM cameras ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $cameras[] = $row;
}

// Fetch Fingerprints
$fingerprints = [];
$result = $conn->query("SELECT id, name, host, check_interval FROM fingerprints ORDER BY sort_order ASC, id ASC");
while ($row = $result->fetch_assoc()) {
    $fingerprints[] = $row;
}

echo json_encode([
    'servers' => $servers,
    'databases' => $databases,
    'switches' => $switches,
    'aps' => $aps,
    'storages' => $storages,
    'cameras' => $cameras,
    'fingerprints' => $fingerprints
]);
