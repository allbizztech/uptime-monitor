<?php
require "../config/db.php";

$enabled = get_setting('google_auth_enabled');
$clientId = get_setting('google_client_id');

if ($enabled != '1' || empty($clientId)) {
    die("Google Sign-In is not enabled.");
}

$redirectUri = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/callback_google.php";

$params = [
    'client_id' => $clientId,
    'redirect_uri' => $redirectUri,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'online',
    'state' => $_SESSION['csrf_token']
];

$authUrl = "https://accounts.google.com/o/oauth2/v2/auth?" . http_build_query($params);

header("Location: " . $authUrl);
exit;
