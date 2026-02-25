<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_permission('manage_servers');

$edit_server = null;

/* ADD SERVER */
if (isset($_POST['add'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $interval = (int) $_POST['check_interval'];

    // SNMP Fields
    $snmp_enabled = isset($_POST['snmp_enabled']) ? 1 : 0;
    $snmp_version = $_POST['snmp_version'] ?? 'v3';
    $snmp_community = $_POST['snmp_community'] ?? 'public';
    $snmp_sec_level = $_POST['snmp_sec_level'] ?? 'authPriv';
    $snmp_auth_protocol = $_POST['snmp_auth_protocol'] ?? 'SHA';
    $snmp_auth_passphrase = $_POST['snmp_auth_passphrase'] ?? '';
    $snmp_priv_protocol = $_POST['snmp_priv_protocol'] ?? 'AES';
    $snmp_priv_passphrase = $_POST['snmp_priv_passphrase'] ?? '';
    $snmp_user = $_POST['snmp_user'] ?? '';
    $snmp_port = (int) ($_POST['snmp_port'] ?? 161);
    $snmp_timeout = (int) ($_POST['snmp_timeout'] ?? 1000);

    // HTTP Fields
    $http_enabled = isset($_POST['http_enabled']) ? 1 : 0;
    $http_url = trim($_POST['http_url'] ?? '');

    if ($name && $host) {
        $stmt = $conn->prepare("INSERT INTO servers (
            name, host, check_interval, 
            snmp_enabled, snmp_version, snmp_community, snmp_sec_level, 
            snmp_auth_protocol, snmp_auth_passphrase, 
            snmp_priv_protocol, snmp_priv_passphrase, 
            snmp_user, snmp_port, snmp_timeout,
            http_enabled, http_url
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "ssiissssssssiiis",
            $name,
            $host,
            $interval,
            $snmp_enabled,
            $snmp_version,
            $snmp_community,
            $snmp_sec_level,
            $snmp_auth_protocol,
            $snmp_auth_passphrase,
            $snmp_priv_protocol,
            $snmp_priv_passphrase,
            $snmp_user,
            $snmp_port,
            $snmp_timeout,
            $http_enabled,
            $http_url
        );
        $stmt->execute();
    }
    header("Location: servers.php");
    exit;
}

/* UPDATE SERVER */
if (isset($_POST['update'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $id = (int) $_POST['id'];
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $interval = (int) $_POST['check_interval'];

    // SNMP Fields
    $snmp_enabled = isset($_POST['snmp_enabled']) ? 1 : 0;
    $snmp_version = $_POST['snmp_version'] ?? 'v3';
    $snmp_community = $_POST['snmp_community'] ?? 'public';
    $snmp_sec_level = $_POST['snmp_sec_level'] ?? 'authPriv';
    $snmp_auth_protocol = $_POST['snmp_auth_protocol'] ?? 'SHA';
    $snmp_auth_passphrase = $_POST['snmp_auth_passphrase'] ?? '';
    $snmp_priv_protocol = $_POST['snmp_priv_protocol'] ?? 'AES';
    $snmp_priv_passphrase = $_POST['snmp_priv_passphrase'] ?? '';
    $snmp_user = $_POST['snmp_user'] ?? '';
    $snmp_port = (int) ($_POST['snmp_port'] ?? 161);
    $snmp_timeout = (int) ($_POST['snmp_timeout'] ?? 1000);

    // HTTP Fields
    $http_enabled = isset($_POST['http_enabled']) ? 1 : 0;
    $http_url = trim($_POST['http_url'] ?? '');

    if ($name && $host) {
        $stmt = $conn->prepare("UPDATE servers SET 
            name = ?, host = ?, check_interval = ?, 
            snmp_enabled = ?, snmp_version = ?, snmp_community = ?, snmp_sec_level = ?, 
            snmp_auth_protocol = ?, snmp_auth_passphrase = ?, 
            snmp_priv_protocol = ?, snmp_priv_passphrase = ?, 
            snmp_user = ?, snmp_port = ?, snmp_timeout = ?,
            http_enabled = ?, http_url = ?
            WHERE id = ?");

        $stmt->bind_param(
            "ssiissssssssiiisi",
            $name,
            $host,
            $interval,
            $snmp_enabled,
            $snmp_version,
            $snmp_community,
            $snmp_sec_level,
            $snmp_auth_protocol,
            $snmp_auth_passphrase,
            $snmp_priv_protocol,
            $snmp_priv_passphrase,
            $snmp_user,
            $snmp_port,
            $snmp_timeout,
            $http_enabled,
            $http_url,
            $id
        );
        $stmt->execute();
    }
    header("Location: servers.php");
    exit;
}

/* DELETE SERVER */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM servers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: servers.php");
    exit;
}

/* EDIT MODE */
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM servers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_server = $stmt->get_result()->fetch_assoc();
}

$query = "SELECT s.*, 
       m.status as last_status, 
       m.latency as last_latency,
       m.created_at as last_check
FROM servers s
LEFT JOIN server_metrics m ON s.id = m.server_id 
    AND m.id = (
        SELECT MAX(id) 
        FROM server_metrics 
        WHERE server_id = s.id
    )
ORDER BY s.id DESC";
$servers = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Servers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="assets/js/darkmode.js"></script>
    <style>
        .snmp-fields {
            display: none;
        }

        .snmp-fields.active {
            display: flex;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3><i class="bi bi-server me-2"></i>Manage Servers</h3>
                    <div>
                        <button class="btn btn-outline-light btn-sm me-2 border-0 text-white" id="dark-mode-toggle"
                            title="Toggle Dark Mode">
                            <i class="bi bi-moon-stars-fill"></i>
                        </button>
                        <a href="index.php" class="btn btn-light btn-sm me-2">
                            <i class="bi bi-arrow-left me-1"></i>Dashboard
                        </a>
                        <a href="logout.php" class="btn btn-light btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- FORM (ADD / EDIT) -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-<?= $edit_server ? 'pencil' : 'plus-circle' ?> me-2"></i>
                    <?= $edit_server ? 'Edit Server' : 'Add New Server' ?>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <?php if ($edit_server): ?>
                            <input type="hidden" name="id" value="<?= $edit_server['id'] ?>">
                        <?php endif; ?>

                        <!-- Standard Fields -->
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-tag me-1"></i>Server Name</label>
                            <input class="form-control" name="name" placeholder="e.g., Production Server" required
                                value="<?= $edit_server ? htmlspecialchars($edit_server['name']) : '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-globe me-1"></i>Host / IP</label>
                            <input class="form-control" name="host" placeholder="e.g., 8.8.8.8 or example.com" required
                                value="<?= $edit_server ? htmlspecialchars($edit_server['host']) : '' ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label"><i class="bi bi-clock-history me-1"></i>Interval</label>
                            <select class="form-select" name="check_interval">
                                <option value="5" <?= ($edit_server && $edit_server['check_interval'] == 5) ? 'selected' : '' ?>>5s</option>
                                <option value="15" <?= ($edit_server && $edit_server['check_interval'] == 15) ? 'selected' : '' ?>>15s</option>
                                <option value="30" <?= ($edit_server && $edit_server['check_interval'] == 30) ? 'selected' : '' ?>>30s</option>
                                <option value="60" <?= (!$edit_server || $edit_server['check_interval'] == 60) ? 'selected' : '' ?>>1m</option>
                                <option value="300" <?= ($edit_server && $edit_server['check_interval'] == 300) ? 'selected' : '' ?>>5m</option>
                            </select>
                        </div>

                        <!-- Enable SNMP Toggle -->
                        <div class="col-12 mt-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="snmp_enabled" name="snmp_enabled"
                                    <?= ($edit_server && $edit_server['snmp_enabled']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold" for="snmp_enabled">Enable SNMP
                                    Monitoring</label>
                            </div>
                        </div>

                        <!-- Enable HTTP Check Toggle -->
                        <div class="col-12 mt-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="http_enabled" name="http_enabled"
                                    <?= ($edit_server && $edit_server['http_enabled']) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-bold" for="http_enabled">Enable HTTP Check (Bypass
                                    Ping)</label>
                            </div>
                        </div>

                        <div class="col-12 http-fields mt-2" id="http-container" style="display: none;">
                            <label class="form-label">Check URL</label>
                            <input class="form-control" name="http_url" placeholder="http://example.com"
                                value="<?= $edit_server ? htmlspecialchars($edit_server['http_url'] ?? '') : '' ?>">
                            <small class="text-muted">If Ping fails, the system will try to reach this URL.</small>
                        </div>

                        <!-- SNMP Fields Container -->
                        <div class="row g-3 snmp-fields <?= ($edit_server && $edit_server['snmp_enabled']) ? 'active' : '' ?>"
                            id="snmp-container">
                            <div class="col-12">
                                <hr class="my-2">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">SNMP Version</label>
                                <select class="form-select" name="snmp_version" id="snmp_version">
                                    <option value="v3" <?= ($edit_server && $edit_server['snmp_version'] == 'v3') ? 'selected' : '' ?>>v3</option>
                                    <option value="v2c" <?= ($edit_server && $edit_server['snmp_version'] == 'v2c') ? 'selected' : '' ?>>v2c</option>
                                </select>
                            </div>

                            <!-- v2c Field -->
                            <div class="col-md-3 snmp-v2c-only" style="display: none;">
                                <label class="form-label">Community String</label>
                                <input class="form-control" name="snmp_community" placeholder="public"
                                    value="<?= $edit_server ? htmlspecialchars($edit_server['snmp_community'] ?? 'public') : 'public' ?>">
                            </div>

                            <!-- v3 Fields -->
                            <div class="col-md-3 snmp-v3-only">
                                <label class="form-label">Security Level</label>
                                <select class="form-select" name="snmp_sec_level">
                                    <option value="authPriv" <?= ($edit_server && $edit_server['snmp_sec_level'] == 'authPriv') ? 'selected' : '' ?>>authPriv
                                    </option>
                                    <option value="authNoPriv" <?= ($edit_server && $edit_server['snmp_sec_level'] == 'authNoPriv') ? 'selected' : '' ?>>authNoPriv
                                    </option>
                                    <option value="noAuthNoPriv" <?= ($edit_server && $edit_server['snmp_sec_level'] == 'noAuthNoPriv') ? 'selected' : '' ?>>
                                        noAuthNoPriv</option>
                                </select>
                            </div>
                            <div class="col-md-3 snmp-v3-only">
                                <label class="form-label">Username</label>
                                <input class="form-control" name="snmp_user" placeholder="SNMP User"
                                    value="<?= $edit_server ? htmlspecialchars($edit_server['snmp_user'] ?? '') : '' ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Port</label>
                                <input type="number" class="form-control" name="snmp_port"
                                    value="<?= $edit_server ? $edit_server['snmp_port'] : 161 ?>">
                            </div>

                            <div class="col-md-3 snmp-v3-only">
                                <label class="form-label">Auth Protocol</label>
                                <select class="form-select" name="snmp_auth_protocol">
                                    <option value="SHA" <?= ($edit_server && $edit_server['snmp_auth_protocol'] == 'SHA') ? 'selected' : '' ?>>SHA</option>
                                    <option value="MD5" <?= ($edit_server && $edit_server['snmp_auth_protocol'] == 'MD5') ? 'selected' : '' ?>>MD5</option>
                                </select>
                            </div>
                            <div class="col-md-3 snmp-v3-only">
                                <label class="form-label">Auth Passphrase</label>
                                <input type="password" class="form-control" name="snmp_auth_passphrase"
                                    placeholder="Appears Hidden"
                                    value="<?= $edit_server ? htmlspecialchars($edit_server['snmp_auth_passphrase'] ?? '') : '' ?>">
                            </div>
                            <div class="col-md-3 snmp-v3-only">
                                <label class="form-label">Priv Protocol</label>
                                <select class="form-select" name="snmp_priv_protocol">
                                    <option value="AES" <?= ($edit_server && $edit_server['snmp_priv_protocol'] == 'AES') ? 'selected' : '' ?>>AES</option>
                                    <option value="DES" <?= ($edit_server && $edit_server['snmp_priv_protocol'] == 'DES') ? 'selected' : '' ?>>DES</option>
                                </select>
                            </div>
                            <div class="col-md-3 snmp-v3-only">
                                <label class="form-label">Priv Passphrase</label>
                                <input type="password" class="form-control" name="snmp_priv_passphrase"
                                    placeholder="Appears Hidden"
                                    value="<?= $edit_server ? htmlspecialchars($edit_server['snmp_priv_passphrase'] ?? '') : '' ?>">
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <?php if ($edit_server): ?>
                                <button class="btn btn-warning w-100" name="update">
                                    <i class="bi bi-check-circle me-1"></i>Update Server
                                </button>
                            <?php else: ?>
                                <button class="btn btn-primary w-100" name="add">
                                    <i class="bi bi-plus-circle me-1"></i>Add Server
                                </button>
                            <?php endif; ?>
                        </div>
                        <?php if ($edit_server): ?>
                            <div class="col-12 text-center">
                                <a href="servers.php" class="btn btn-link text-decoration-none">Cancel</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- SERVER LIST -->
            <div class="table-container">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Name</th>
                            <th>Host</th>
                            <th>SNMP</th>
                            <th>Last Check</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($s = $servers->fetch_assoc()): ?>
                            <tr>
                                <td><?= $s['id'] ?></td>
                                <td>
                                    <?php if (isset($s['last_status'])): ?>
                                        <i class="bi bi-circle-fill text-<?= $s['last_status'] == 'up' ? 'success' : 'danger' ?> me-1"
                                            title="<?= ucfirst($s['last_status']) ?>"></i>
                                    <?php else: ?>
                                        <i class="bi bi-circle-fill text-secondary me-1" title="Unknown"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($s['name']) ?>
                                </td>
                                <td><code><?= htmlspecialchars($s['host']) ?></code></td>
                                <td>
                                    <?php if ($s['snmp_enabled']): ?>
                                        <span class="badge bg-success">ON (<?= $s['snmp_version'] ?>)</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">OFF</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (isset($s['last_check'])): ?>
                                        <div>
                                            <small class="text-muted"><i
                                                    class="bi bi-clock me-1"></i><?= date('H:i:s', strtotime($s['last_check'])) ?></small>
                                        </div>
                                        <?php if ($s['last_latency'] > 0): ?>
                                            <span class="badge bg-light text-dark border"><?= $s['last_latency'] ?> ms</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="?delete=<?= $s['id'] ?>" onclick="return confirm('Delete this server?')"
                                        class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Toggle SNMP fields visibility
        const snmpCheckbox = document.getElementById('snmp_enabled');
        const snmpContainer = document.getElementById('snmp-container');
        const snmpVersionSelect = document.getElementById('snmp_version');
        const v3Fields = document.querySelectorAll('.snmp-v3-only');
        const v2cFields = document.querySelectorAll('.snmp-v2c-only');

        // Toggle HTTP fields
        const httpCheckbox = document.getElementById('http_enabled');
        const httpContainer = document.getElementById('http-container');

        function toggleSnmpFields() {
            if (snmpCheckbox.checked) {
                snmpContainer.classList.add('active');
            } else {
                snmpContainer.classList.remove('active');
            }
        }

        function toggleHttpFields() {
            if (httpCheckbox.checked) {
                httpContainer.style.display = 'block';
            } else {
                httpContainer.style.display = 'none';
            }
        }

        function toggleVersionFields() {
            const version = snmpVersionSelect.value;
            if (version === 'v3') {
                v3Fields.forEach(el => el.style.display = 'block');
                v2cFields.forEach(el => el.style.display = 'none');
            } else {
                v3Fields.forEach(el => el.style.display = 'none');
                v2cFields.forEach(el => el.style.display = 'block');
            }
        }

        snmpCheckbox.addEventListener('change', toggleSnmpFields);
        snmpVersionSelect.addEventListener('change', toggleVersionFields);
        httpCheckbox.addEventListener('change', toggleHttpFields);

        // Initial check
        toggleSnmpFields();
        toggleVersionFields();
        toggleHttpFields();
    </script>
    <?php include "footer.php"; ?>
</body>

</html>