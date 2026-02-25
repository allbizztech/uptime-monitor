<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    header("Location: login.php");
    exit;
}

require_permission('manage_databases');

$edit_db = null;

/* ADD DATABASE */
if (isset($_POST['add'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $dbname = trim($_POST['dbname']);
    $interval = (int) $_POST['check_interval'];

    if ($name && $host && $dbname) {
        $username = ""; // Default empty
        $password = ""; // Default empty
        $stmt = $conn->prepare("INSERT INTO `databases` (name, host, username, password, dbname, check_interval) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $name, $host, $username, $password, $dbname, $interval);
        $stmt->execute();
    }
    header("Location: databases.php");
    exit;
}

/* UPDATE DATABASE */
if (isset($_POST['update'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $id = (int) $_POST['id'];
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $dbname = trim($_POST['dbname']);
    $interval = (int) $_POST['check_interval'];

    if ($name && $host && $dbname) {
        $username = ""; // Default empty
        $password = ""; // Default empty
        $stmt = $conn->prepare("UPDATE `databases` SET name = ?, host = ?, username = ?, password = ?, dbname = ?, check_interval = ? WHERE id = ?");
        $stmt->bind_param("sssssii", $name, $host, $username, $password, $dbname, $interval, $id);
        $stmt->execute();
    }
    header("Location: databases.php");
    exit;
}

/* DELETE DATABASE */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM `databases` WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: databases.php");
    exit;
}

/* EDIT MODE */
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM `databases` WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_db = $stmt->get_result()->fetch_assoc();
}

$databases = $conn->query("SELECT * FROM `databases` ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Databases</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="assets/js/darkmode.js"></script>
</head>

<body>
    <div class="container">
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3><i class="bi bi-database me-2"></i>Manage Databases</h3>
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
                    <i class="bi bi-<?= $edit_db ? 'pencil' : 'plus-circle' ?> me-2"></i>
                    <?= $edit_db ? 'Edit Database' : 'Add New Database' ?>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <?php if ($edit_db): ?>
                            <input type="hidden" name="id" value="<?= $edit_db['id'] ?>">
                        <?php endif; ?>

                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-tag me-1"></i>Database Name</label>
                            <input class="form-control" name="name" placeholder="e.g., Production DB" required
                                value="<?= $edit_db ? htmlspecialchars($edit_db['name']) : '' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-globe me-1"></i>Host / IP</label>
                            <input class="form-control" name="host" placeholder="e.g., localhost or 192.168.1.1:3307"
                                required value="<?= $edit_db ? htmlspecialchars($edit_db['host']) : '' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-database me-1"></i>Database Name</label>
                            <input class="form-control" name="dbname" placeholder="e.g., myapp_db" required
                                value="<?= $edit_db ? htmlspecialchars($edit_db['dbname']) : '' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><i class="bi bi-clock-history me-1"></i>Interval</label>
                            <select class="form-select" name="check_interval">
                                <option value="0" <?= ($edit_db && $edit_db['check_interval'] == 0) ? 'selected' : '' ?>>
                                    Off</option>
                                <option value="5" <?= ($edit_db && $edit_db['check_interval'] == 5) ? 'selected' : '' ?>>5s
                                </option>
                                <option value="15" <?= ($edit_db && $edit_db['check_interval'] == 15) ? 'selected' : '' ?>>
                                    15s</option>
                                <option value="30" <?= ($edit_db && $edit_db['check_interval'] == 30) ? 'selected' : '' ?>>
                                    30s</option>
                                <option value="60" <?= (!$edit_db || $edit_db['check_interval'] == 60) ? 'selected' : '' ?>>1m</option>
                                <option value="300" <?= ($edit_db && $edit_db['check_interval'] == 300) ? 'selected' : '' ?>>5m</option>
                                <option value="1200" <?= ($edit_db && $edit_db['check_interval'] == 1200) ? 'selected' : '' ?>>20m</option>
                                <option value="3600" <?= ($edit_db && $edit_db['check_interval'] == 3600) ? 'selected' : '' ?>>1h</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <?php if ($edit_db): ?>
                                <button class="btn btn-warning" name="update">
                                    <i class="bi bi-check-circle me-1"></i>Update Database
                                </button>
                                <a href="databases.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle me-1"></i>Cancel
                                </a>
                            <?php else: ?>
                                <button class="btn btn-primary" name="add">
                                    <i class="bi bi-plus-circle me-1"></i>Add Database
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- DATABASE LIST -->
            <div class="table-container">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="60">#</th>
                            <th><i class="bi bi-tag me-2"></i>Name</th>
                            <th><i class="bi bi-globe me-2"></i>Host</th>
                            <th><i class="bi bi-database me-2"></i>DB Name</th>
                            <th width="100"><i class="bi bi-clock-history me-2"></i>Interval</th>
                            <th width="150"><i class="bi bi-gear me-2"></i>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($d = $databases->fetch_assoc()): ?>
                            <tr>
                                <td><?= $d['id'] ?></td>
                                <td><?= htmlspecialchars($d['name']) ?></td>
                                <td><code><?= htmlspecialchars($d['host']) ?></code></td>
                                <td><code><?= htmlspecialchars($d['dbname']) ?></code></td>
                                <td>
                                    <?php
                                    $iv = $d['check_interval'];
                                    if ($iv == 0)
                                        echo "Off";
                                    elseif ($iv < 60)
                                        echo $iv . "s";
                                    elseif ($iv < 3600)
                                        echo ($iv / 60) . "m";
                                    else
                                        echo ($iv / 3600) . "h";
                                    ?>
                                </td>
                                <td>
                                    <a href="?edit=<?= $d['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="?delete=<?= $d['id'] ?>" onclick="return confirm('Delete this database?')"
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
    <?php include "footer.php"; ?>
</body>

</html>