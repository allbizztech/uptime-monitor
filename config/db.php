<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
// Secure Session Settings
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'uptime_monitor';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Synchronize timezone
$conn->query("SET time_zone = '+08:00'");

/**
 * Generate CSRF Token for forms
 */
function generate_csrf()
{
    return $_SESSION['csrf_token'] ?? '';
}

/**
 * CSRF Validation Helper
 */
function validate_csrf($token)
{
    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Check if user has specific permission
 */
function has_permission($permission)
{
    if (!isset($_SESSION['user_role']))
        return false;
    if ($_SESSION['user_role'] === 'admin')
        return true;

    $perms = $_SESSION['user_permissions'] ?? [];
    // Permissions are stored as JSON array in session
    return in_array($permission, $perms);
}

/**
 * Require permission or redirect
 */
function require_permission($permission)
{
    if (!has_permission($permission)) {
        header("Location: index.php?error=unauthorized");
        exit;
    }
}
/**
 * Get setting from the settings table
 */
function get_setting($key, $default = '')
{
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return $default;
}

/**
 * Centralized Ping function for all monitoring checks (Windows compatible)
 */
function performPing($host)
{
    $startTime = microtime(true);
    $status = false;
    $latency = 0;

    // Windows specific ping
    // -n 1 = 1 packet
    // -w 2000 = 2000ms timeout
    $cmd = sprintf('ping -n 1 -w 2000 %s', escapeshellarg($host));
    exec($cmd, $output, $returnVar);

    if ($returnVar === 0) {
        foreach ($output as $line) {
            if (stripos($line, 'time=') !== false || stripos($line, 'time<') !== false) {
                if (preg_match('/time(?:=|<)(\d+)ms/i', $line, $matches)) {
                    $latency = (float) $matches[1];
                    if ($latency == 0 && strpos($line, 'time<') !== false)
                        $latency = 0.9;
                    $status = true;
                    break;
                }
            }
        }
    }

    return ['status' => $status, 'latency' => $latency];
}

/**
 * Send Alert Email using PHPMailer (SMTP)
 */
function sendAlertEmail($deviceName, $host, $status, $incidentStart = null, $type = 'fingerprint')
{
    require_once __DIR__ . '/../vendor/autoload.php';
    global $conn;

    // Fetch SMTP Settings
    $smtp_host = get_setting('smtp_host', 'localhost');
    $smtp_port = get_setting('smtp_port', '25');
    $smtp_user = get_setting('smtp_user');
    $smtp_pass = get_setting('smtp_pass');
    $recipient = get_setting('alert_email_recipient');

    $type_map = [
        'server' => ['key' => 'server_alerts_enabled', 'label' => 'Server'],
        'fingerprint' => ['key' => 'fingerprint_alerts_enabled', 'label' => 'Fingerprint Terminal'],
        'db' => ['key' => 'db_alerts_enabled', 'label' => 'Database'],
        'switch' => ['key' => 'switch_alerts_enabled', 'label' => 'Switch'],
        'ap' => ['key' => 'ap_alerts_enabled', 'label' => 'Access Point'],
        'storage' => ['key' => 'storage_alerts_enabled', 'label' => 'Storage'],
        'camera' => ['key' => 'camera_alerts_enabled', 'label' => 'Camera'],
    ];

    $config = $type_map[$type] ?? $type_map['fingerprint'];
    $enabled = get_setting($config['key']) == '1';

    if (!$enabled || empty($recipient)) {
        return false;
    }

    // Template Settings based on status
    $suffix = ($status === 'UP') ? '_up' : '';
    $deviceLabel = $config['label'];
    $default_subject = ($status === 'UP')
        ? "[RESOLVED] $deviceLabel: {DEVICE_NAME} is {STATUS}"
        : "[ALERT] $deviceLabel: {DEVICE_NAME} is {STATUS}";

    $subject_tpl = get_setting('alert_email_subject' . $suffix, $default_subject);
    $body_tpl = get_setting('alert_email_body' . $suffix);

    $time = date('Y-m-d H:i:s');
    $duration_text = '';
    $start_time_text = $incidentStart ?: 'N/A';

    if ($status === 'UP' && $incidentStart) {
        $start = new DateTime($incidentStart);
        $end = new DateTime($time);
        $diff = $start->diff($end);

        $parts = [];
        if ($diff->y > 0)
            $parts[] = $diff->y . ' ' . ($diff->y > 1 ? 'years' : 'year');
        if ($diff->m > 0)
            $parts[] = $diff->m . ' ' . ($diff->m > 1 ? 'months' : 'month');
        if ($diff->d > 0)
            $parts[] = $diff->d . ' ' . ($diff->d > 1 ? 'days' : 'day');
        if ($diff->h > 0)
            $parts[] = $diff->h . ' ' . ($diff->h > 1 ? 'hours' : 'hour');
        if ($diff->i > 0)
            $parts[] = $diff->i . ' ' . ($diff->i > 1 ? 'minutes' : 'minute');

        if (empty($parts)) {
            $duration_text = $diff->s . ' ' . ($diff->s > 1 ? 'seconds' : 'second');
        } else {
            $duration_text = implode(', ', $parts);
        }
    }

    // Replace placeholders
    $placeholders = [
        '{DEVICE_NAME}' => $deviceName,
        '{HOST}' => $host,
        '{STATUS}' => $status,
        '{TIME}' => $time,
        '{START_TIME}' => $start_time_text,
        '{END_TIME}' => $time,
        '{DURATION}' => $duration_text
    ];

    $subject = strtr($subject_tpl, $placeholders);
    $body = strtr($body_tpl, $placeholders);

    $sender_email = get_setting('alert_email_sender', 'alert@kehakiman.gov.my');
    $sender_name = get_setting('alert_email_sender_name', 'Uptime Monitor Alert');

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = !empty($smtp_user);
        $mail->Username = $smtp_user;
        $mail->Password = $smtp_pass;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtp_port;

        // Recipients
        $mail->setFrom($sender_email, $sender_name);
        $mail->addReplyTo($sender_email, $sender_name);
        $mail->addAddress($recipient);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>