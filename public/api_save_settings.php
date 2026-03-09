<?php
require "../config/db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!validate_csrf($input['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if (isset($input['settings']) && is_array($input['settings'])) {
    $success = true;
    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");

    foreach ($input['settings'] as $key => $value) {
        // Validate keys for security
        if (
            !in_array($key, [
                'system_name',
                'google_auth_enabled',
                'google_client_id',
                'google_client_secret',
                'fingerprint_alerts_enabled',
                'server_alerts_enabled',
                'db_alerts_enabled',
                'switch_alerts_enabled',
                'ap_alerts_enabled',
                'storage_alerts_enabled',
                'camera_alerts_enabled',
                'alert_email_recipient',
                'alert_email_sender',
                'alert_email_sender_name',
                'smtp_host',
                'smtp_port',
                'smtp_user',
                'smtp_pass',
                'tinymce_api_key'
            ])
        ) {
            continue;
        }
        $stmt->bind_param("ss", $value, $key);
        if (!$stmt->execute()) {
            $success = false;
        }
    }

    if ($success) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Some settings failed to save']);
    }
    exit;
}

if (!isset($input['system_name'])) {
    echo json_encode(['success' => false, 'message' => 'Missing system_name']);
    exit;
}

$system_name = trim($input['system_name']);
if (empty($system_name)) {
    echo json_encode(['success' => false, 'message' => 'System name cannot be empty']);
    exit;
}

$stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'system_name'");
$stmt->bind_param("s", $system_name);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}
