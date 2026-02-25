<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    header("Location: login.php");
    exit;
}

require_permission('manage_switches');

$edit_switch = null;

/* ADD SWITCH */
if (isset($_POST['add'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $interval = (int) $_POST['check_interval'];

    if ($name && $host) {
        $stmt = $conn->prepare("INSERT INTO switches (name, host, check_interval) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $host, $interval);
        $stmt->execute();
    }
    header("Location: switches.php");
    exit;
}

/* UPDATE SWITCH */
if (isset($_POST['update'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $id = (int) $_POST['id'];
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $interval = (int) $_POST['check_interval'];

    if ($name && $host) {
        $stmt = $conn->prepare("UPDATE switches SET name = ?, host = ?, check_interval = ? WHERE id = ?");
        $stmt->bind_param("ssii", $name, $host, $interval, $id);
        $stmt->execute();
    }
    header("Location: switches.php");
    exit;
}

/* DELETE SWITCH */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM switches WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: switches.php");
    exit;
}

/* EDIT MODE */
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM switches WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_switch = $stmt->get_result()->fetch_assoc();
}

$switches = $conn->query("SELECT * FROM switches ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Switches</title>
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
                    <h3><i class="bi bi-hdd-rack me-2"></i>Manage Network Switches</h3>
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
                    <i class="bi bi-<?= $edit_switch ? 'pencil' : 'plus-circle' ?> me-2"></i>
                    <?= $edit_switch ? 'Edit Switch' : 'Add New Switch' ?>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <?php if ($edit_switch): ?>
                            <input type="hidden" name="id" value="<?= $edit_switch['id'] ?>">
                        <?php endif; ?>

                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-tag me-1"></i>Switch Name</label>
                            <input class="form-control" name="name" placeholder="e.g., Core Switch 01" required
                                value="<?= $edit_switch ? htmlspecialchars($edit_switch['name']) : '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-globe me-1"></i>Host / IP</label>
                            <input class="form-control" name="host" placeholder="e.g., 192.168.1.1" required
                                value="<?= $edit_switch ? htmlspecialchars($edit_switch['host']) : '' ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label"><i class="bi bi-clock-history me-1"></i>Interval</label>
                            <select class="form-select" name="check_interval">
                                <option value="0" <?= ($edit_switch && $edit_switch['check_interval'] == 0) ? 'selected' : '' ?>>Off</option>
                                <option value="5" <?= ($edit_switch && $edit_switch['check_interval'] == 5) ? 'selected' : '' ?>>5s</option>
                                <option value="15" <?= ($edit_switch && $edit_switch['check_interval'] == 15) ? 'selected' : '' ?>>15s</option>
                                <option value="30" <?= ($edit_switch && $edit_switch['check_interval'] == 30) ? 'selected' : '' ?>>30s</option>
                                <option value="60" <?= (!$edit_switch || $edit_switch['check_interval'] == 60) ? 'selected' : '' ?>>1m</option>
                                <option value="300" <?= ($edit_switch && $edit_switch['check_interval'] == 300) ? 'selected' : '' ?>>5m</option>
                                <option value="1200" <?= ($edit_switch && $edit_switch['check_interval'] == 1200) ? 'selected' : '' ?>>20m</option>
                                <option value="3600" <?= ($edit_switch && $edit_switch['check_interval'] == 3600) ? 'selected' : '' ?>>1h</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <?php if ($edit_switch): ?>
                                <button class="btn btn-warning w-100" name="update">
                                    <i class="bi bi-check-circle me-1"></i>Update
                                </button>
                            <?php else: ?>
                                <button class="btn btn-primary w-100" name="add">
                                    <i class="bi bi-plus-circle me-1"></i>Add
                                </button>
                            <?php endif; ?>
                        </div>
                        <?php if ($edit_switch): ?>
                            <div class="col-12">
                                <a href="switches.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle me-1"></i>Cancel
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- SWITCH LIST -->
            <div class="table-container">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="60">#</th>
                            <th><i class="bi bi-tag me-2"></i>Name</th>
                            <th><i class="bi bi-globe me-2"></i>Host</th>
                            <th width="100"><i class="bi bi-clock-history me-2"></i>Interval</th>
                            <th width="150"><i class="bi bi-gear me-2"></i>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($s = $switches->fetch_assoc()): ?>
                            <tr>
                                <td><?= $s['id'] ?></td>
                                <td><?= htmlspecialchars($s['name']) ?></td>
                                <td><code><?= htmlspecialchars($s['host']) ?></code></td>
                                <td>
                                    <?php
                                    $iv = $s['check_interval'];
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
                                    <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="?delete=<?= $s['id'] ?>" onclick="return confirm('Delete this switch?')"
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