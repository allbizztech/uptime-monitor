<?php
require "../config/db.php";

if (!isset($_SESSION['login'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['type']) || !isset($data['order'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$type = $data['type']; // 'server' or 'db'
$order = $data['order']; // Array of IDs

if ($type === 'server') {
    $table = 'servers';
} elseif ($type === 'db') {
    $table = 'databases';
} elseif ($type === 'switch') {
    $table = 'switches';
} elseif ($type === 'ap') {
    $table = 'aps';
} elseif ($type === 'storage') {
    $table = 'storages';
} elseif ($type === 'camera') {
    $table = 'cameras';
} elseif ($type === 'fingerprint') {
    $table = 'fingerprints';
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit;
}

foreach ($order as $index => $id) {
    $id = (int) $id;
    $sortOrder = (int) $index;
    $stmt = $conn->prepare("UPDATE `$table` SET sort_order = ? WHERE id = ?");
    $stmt->bind_param("ii", $sortOrder, $id);
    $stmt->execute();
}

echo json_encode(['success' => true]);
?>