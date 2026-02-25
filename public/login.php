<?php
require "../config/db.php";

if (isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, role, permissions FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['login'] = true;
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $username;
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['user_permissions'] = json_decode($row['permissions'] ?? '[]', true);

            header("Location: index.php");
            exit;
        }
    }
    $error = "Invalid username or password";
}

// IP detection for Google Auth warning
$host_only = explode(':', $_SERVER['HTTP_HOST'])[0];
$is_ip_access = filter_var($host_only, FILTER_VALIDATE_IP);
$google_auth_enabled = get_setting('google_auth_enabled') == '1';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Uptime Monitor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="assets/js/darkmode.js"></script>
</head>

<body class="d-flex flex-column min-vh-100">
    <div class="login-container flex-grow-1">
        <div class="position-absolute top-0 end-0 p-4">
            <button class="btn btn-outline-secondary rounded-circle shadow-sm" id="dark-mode-toggle"
                title="Toggle Dark Mode">
                <i class="bi bi-moon-stars-fill"></i>
            </button>
        </div>
        <div class="login-card p-4">
            <div class="login-header mb-3">
                <i class="bi bi-shield-lock fs-1 text-gradient"></i>
                <h2>Uptime Monitor</h2>
                <p><?= htmlspecialchars(get_setting('system_name', 'Unit Aplikasi PKPMP')) ?></p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="bi bi-exclamation-circle me-2"></i><?= $error ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error']) && $_GET['error'] === 'pending'): ?>
                <div class="alert alert-warning py-2 small border-0 shadow-sm">
                    <i class="bi bi-hourglass-split me-2"></i>Akaun anda sedang menunggu kelulusan Admin.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) && $_GET['success'] === 'pending'): ?>
                <div class="alert alert-success py-2 small border-0 shadow-sm">
                    <i class="bi bi-check-circle-fill me-2"></i>Pendaftaran berjaya! Sila tunggu Admin aktifkan akaun anda.
                </div>
            <?php endif; ?>

            <?php if ($google_auth_enabled && $is_ip_access): ?>
                <div class="alert alert-info py-2 small border-0 shadow-sm">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <strong>Nota:</strong> Google Login tidak menyokong alamat IP.
                    Sila guna <code>http://<?= htmlspecialchars($host_only) ?>.nip.io/...</code> sebaliknya.
                </div>
            <?php endif; ?>

            <?php if ($google_auth_enabled): ?>
                <div class="mb-4">
                    <a href="auth_google.php"
                        class="btn btn-outline-dark w-100 d-flex align-items-center justify-content-center shadow-sm <?= ($is_ip_access) ? 'disabled' : '' ?>">
                        <i class="bi bi-google me-2 text-danger"></i> Sign in with Google
                    </a>
                    <?php if ($is_ip_access): ?>
                        <div class="text-center mt-1">
                            <small class="text-danger" style="font-size: 0.75rem;">Disabled for IP access</small>
                        </div>
                    <?php endif; ?>
                    <div class="position-relative my-4">
                        <hr>
                        <span class="position-absolute top-50 start-50 translate-middle bg-body px-3 text-muted small">atau
                            masuk secara manual</span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-person me-1"></i>Username
                    </label>
                    <input type="text" name="username" class="form-control" placeholder="Enter username" required
                        autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label">
                        <i class="bi bi-lock me-1"></i>Password
                    </label>
                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
                <button class="btn btn-primary w-100" name="login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Login
                </button>
            </form>
        </div>
    </div>
    <div class="mt-n3">
        <?php include "footer.php"; ?>
    </div>
</body>

</html>