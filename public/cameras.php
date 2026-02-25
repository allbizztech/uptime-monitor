<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_permission('manage_cameras');

$edit_item = null;
$table = 'cameras';
$title = 'Manage IP Camera';
$icon = 'bi-camera-video-fill';
$redirect = 'cameras.php';

/* ADD ITEM */
if (isset($_POST['add'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $interval = (int) $_POST['check_interval'];

    if ($name && $host) {
        $stmt = $conn->prepare("INSERT INTO $table (name, host, check_interval) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $host, $interval);
        $stmt->execute();
    }
    header("Location: $redirect");
    exit;
}

/* UPDATE ITEM */
if (isset($_POST['update'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $id = (int) $_POST['id'];
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $interval = (int) $_POST['check_interval'];

    if ($name && $host) {
        $stmt = $conn->prepare("UPDATE $table SET name = ?, host = ?, check_interval = ? WHERE id = ?");
        $stmt->bind_param("ssii", $name, $host, $interval, $id);
        $stmt->execute();
    }
    header("Location: $redirect");
    exit;
}

/* DELETE ITEM */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: $redirect");
    exit;
}

/* EDIT MODE */
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_item = $stmt->get_result()->fetch_assoc();
}

$items = $conn->query("SELECT * FROM $table ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $title ?>
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="assets/js/darkmode.js"></script>
</head>

<body>
    <div class="container">
        <div class="main-content">
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3><i class="bi <?= $icon ?> me-2"></i>
                        <?= $title ?>
                    </h3>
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

            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-<?= $edit_item ? 'pencil' : 'plus-circle' ?> me-2"></i>
                    <?= $edit_item ? 'Edit Item' : 'Add New Item' ?>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <?php if ($edit_item): ?>
                            <input type="hidden" name="id" value="<?= $edit_item['id'] ?>">
                        <?php endif; ?>

                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-tag me-1"></i>Name</label>
                            <input class="form-control" name="name" required
                                value="<?= $edit_item ? htmlspecialchars($edit_item['name']) : '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-globe me-1"></i>Host / IP</label>
                            <input class="form-control" name="host" required
                                value="<?= $edit_item ? htmlspecialchars($edit_item['host']) : '' ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label"><i class="bi bi-clock-history me-1"></i>Interval</label>
                            <select class="form-select" name="check_interval">
                                <option value="0" <?= ($edit_item && $edit_item['check_interval'] == 0) ? 'selected' : '' ?>>Off</option>
                                <option value="5" <?= ($edit_item && $edit_item['check_interval'] == 5) ? 'selected' : '' ?>>5s</option>
                                <option value="15" <?= ($edit_item && $edit_item['check_interval'] == 15) ? 'selected' : '' ?>>15s</option>
                                <option value="30" <?= ($edit_item && $edit_item['check_interval'] == 30) ? 'selected' : '' ?>>30s</option>
                                <option value="60" <?= (!$edit_item || $edit_item['check_interval'] == 60) ? 'selected' : '' ?>>1m</option>
                                <option value="300" <?= ($edit_item && $edit_item['check_interval'] == 300) ? 'selected' : '' ?>>5m</option>
                                <option value="1200" <?= ($edit_item && $edit_item['check_interval'] == 1200) ? 'selected' : '' ?>>20m</option>
                                <option value="3600" <?= ($edit_item && $edit_item['check_interval'] == 3600) ? 'selected' : '' ?>>1h</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <?php if ($edit_item): ?>
                                <button class="btn btn-warning w-100" name="update">Update</button>
                            <?php else: ?>
                                <button class="btn btn-primary w-100" name="add">Add</button>
                            <?php endif; ?>
                        </div>
                        <?php if ($edit_item): ?>
                            <div class="col-12">
                                <a href="<?= $redirect ?>" class="btn btn-secondary">Cancel</a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="table-container">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="60">#</th>
                            <th>Name</th>
                            <th>Host</th>
                            <th width="100">Interval</th>
                            <th width="150">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($i = $items->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?= $i['id'] ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($i['name']) ?>
                                </td>
                                <td><code><?= htmlspecialchars($i['host']) ?></code></td>
                                <td>
                                    <?php
                                    $iv = $i['check_interval'];
                                    if ($iv == 0) {
                                        echo "Off";
                                    } elseif ($iv < 60) {
                                        echo $iv . "s";
                                    } elseif ($iv < 3600) {
                                        echo ($iv / 60) . "m";
                                    } else {
                                        echo ($iv / 3600) . "h";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <a href="?edit=<?= $i['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="?delete=<?= $i['id'] ?>" onclick="return confirm('Are you sure?')"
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