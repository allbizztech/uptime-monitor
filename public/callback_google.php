<?php
require "../config/db.php";

if (!isset($_GET['code'])) {
    header("Location: login.php");
    exit;
}

// Verify state
if (!isset($_GET['state']) || !hash_equals($_SESSION['csrf_token'], $_GET['state'])) {
    die("Invalid state. CSRF detected.");
}

$clientId = get_setting('google_client_id');
$clientSecret = get_setting('google_client_secret');
$redirectUri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/callback_google.php";

// Exchange code for token
$tokenUrl = "https://oauth2.googleapis.com/token";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $tokenUrl);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'code' => $_GET['code'],
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => $redirectUri,
    'grant_type' => 'authorization_code'
]));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
if (!isset($data['access_token'])) {
    die("Failed to retrieve access token. Error: " . ($data['error_description'] ?? $response));
}

// Get user profile
$userUrl = "https://www.googleapis.com/oauth2/v3/userinfo";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $userUrl);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $data['access_token']
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
// For local discovery/debugging if SSL fails
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
$response = curl_exec($ch);
curl_close($ch);

$userProfile = json_decode($response, true);

if (!isset($userProfile['email'])) {
    die("Failed to retrieve user email. Response: " . $response);
}

$email = $userProfile['email'];
$google_id = $userProfile['sub'];
$username = $userProfile['name'] ?? explode('@', $email)[0];

// Check if user exists
$stmt = $conn->prepare("SELECT id, username, role, permissions, status FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // User exists
    if ($row['status'] !== 'active') {
        header("Location: login.php?error=pending");
        exit;
    }

    // Update google_id if missing
    if (empty($row['google_id'])) {
        $update = $conn->prepare("UPDATE users SET google_id = ? WHERE id = ?");
        $update->bind_param("si", $google_id, $row['id']);
        $update->execute();
    }
} else {
    // New signup - Create user as pending
    $status = 'pending';
    $role = 'user';
    $permissions = '[]';

    $insert = $conn->prepare("INSERT INTO users (username, email, google_id, role, permissions, status) VALUES (?, ?, ?, ?, ?, ?)");
    $insert->bind_param("ssssss", $username, $email, $google_id, $role, $permissions, $status);

    if ($insert->execute()) {
        header("Location: login.php?success=pending");
        exit;
    } else {
        die("Error creating account: " . $conn->error);
    }
}

// Successful login for active user
session_regenerate_id(true);
$_SESSION['login'] = true;
$_SESSION['user_id'] = $row['id'];
$_SESSION['username'] = $row['username'];
$_SESSION['user_role'] = $row['role'];
$_SESSION['user_permissions'] = json_decode($row['permissions'] ?? '[]', true);

header("Location: index.php");
exit;
