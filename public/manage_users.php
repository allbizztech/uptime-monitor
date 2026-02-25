<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// Only Admin can access this page
if ($_SESSION['user_role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit;
}

$edit_user = null;
$error = null;
$success = null;

// Available Permissions
$available_permissions = [
    'manage_servers' => 'Manage Servers',
    'manage_databases' => 'Manage Databases',
    'manage_switches' => 'Manage Switches',
    'manage_aps' => 'Manage Access Points',
    'manage_storages' => 'Manage Storage',
    'manage_cameras' => 'Manage Cameras',
    'manage_fingerprints' => 'Manage Fingerprints'
];

/* ADD USER */
if (isset($_POST['add'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $username = trim($_POST['username']);
    $password = $_POST['password']; // In production, enforce complexity
    $role = $_POST['role'];
    $perms = isset($_POST['permissions']) ? json_encode($_POST['permissions']) : '[]';

    // Check if username exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "Username already exists.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, permissions, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $email = trim($_POST['email']);
        $stmt->bind_param("sssss", $username, $email, $hashed_password, $role, $perms);
        if ($stmt->execute()) {
            $success = "User added successfully.";
        } else {
            $error = "Failed to add user.";
        }
    }
}

/* UPDATE USER */
if (isset($_POST['update'])) {
    if (!validate_csrf($_POST['csrf_token'])) {
        die("CSRF token validation failed");
    }
    $id = (int) $_POST['id'];
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $perms = isset($_POST['permissions']) ? json_encode($_POST['permissions']) : '[]';
    
    // Password update is optional
    $password = !empty($_POST['password']) ? $_POST['password'] : null;

    if ($password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, password=?, role=?, permissions=? WHERE id=?");
        $stmt->bind_param("sssssi", $username, $_POST['email'], $hashed_password, $role, $perms, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=?, permissions=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $_POST['email'], $role, $perms, $id);
    }
    
    if ($stmt->execute()) {
        $success = "User updated successfully.";
        // Refresh page to clear edit mode
        echo "<script>window.location.href='manage_users.php';</script>";
        exit;
    } else {
        $error = "Failed to update user.";
    }
}

/* DELETE USER */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    // Prevent self-deletion
    if ($id == $_SESSION['user_id']) {
        $error = "You cannot delete yourself.";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $success = "User deleted successfully.";
    }
}

/* TOGGLE USER STATUS */
if (isset($_GET['toggle_status'])) {
    $id = (int) $_GET['toggle_status'];
    // Prevent self-deactivation
    if ($id == $_SESSION['user_id']) {
        $error = "You cannot deactivate yourself.";
    } else {
        $stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        
        $new_status = ($u['status'] === 'active') ? 'pending' : 'active';
        
        $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $id);
        if ($stmt->execute()) {
            $success = "User status updated to " . ucfirst($new_status) . ".";
        } else {
            $error = "Failed to update user status.";
        }
    }
}

/* EDIT MODE */
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_user = $stmt->get_result()->fetch_assoc();
}

$users = $conn->query("SELECT * FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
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
                    <h3><i class="bi bi-people me-2"></i>Manage Users</h3>
                    <div>
                        <button class="btn btn-outline-light btn-sm me-2 border-0 text-white" id="dark-mode-toggle" title="Toggle Dark Mode">
                            <i class="bi bi-moon-stars-fill"></i>
                        </button>
                        <a href="index.php" class="btn btn-light btn-sm me-2">
                            <i class="bi bi-arrow-left me-1"></i>Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= $error ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?= $success ?></div>
            <?php endif; ?>

            <!-- FORM (ADD / EDIT) -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-<?= $edit_user ? 'pencil' : 'plus-circle' ?> me-2"></i>
                    <?= $edit_user ? 'Edit User' : 'Add New User' ?>
                </div>
                <div class="card-body">
                    <form method="post" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <?php if ($edit_user): ?>
                            <input type="hidden" name="id" value="<?= $edit_user['id'] ?>">
                        <?php endif; ?>

                        <div class="col-md-3">
                            <label class="form-label">Username</label>
                            <input class="form-control" name="username" required autocomplete="off"
                                value="<?= $edit_user ? htmlspecialchars($edit_user['username']) : '' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Email (Gmail)</label>
                            <input type="email" class="form-control" name="email" required autocomplete="off"
                                value="<?= $edit_user ? htmlspecialchars($edit_user['email'] ?? '') : '' ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Password <?= $edit_user ? '(Leave blank to keep current)' : '' ?></label>
                            <input type="password" class="form-control" name="password" autocomplete="new-password"
                                <?= $edit_user ? '' : 'required' ?>>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="role-select" onchange="togglePermissions()">
                                <option value="user" <?= ($edit_user && $edit_user['role'] == 'user') ? 'selected' : '' ?>>User (Restricted)</option>
                                <option value="admin" <?= ($edit_user && $edit_user['role'] == 'admin') ? 'selected' : '' ?>>Admin (Full Access)</option>
                            </select>
                        </div>
                        
                        <div class="col-12" id="permission-section">
                            <label class="form-label d-block fw-bold mb-3">Permissions (Active for 'User' Role)</label>
                            
                            <?php 
                                $user_perms = $edit_user ? json_decode($edit_user['permissions'], true) : [];
                                if (!is_array($user_perms)) $user_perms = [];

                                $perm_icons = [
                                    'manage_servers' => 'bi-server',
                                    'manage_databases' => 'bi-database',
                                    'manage_switches' => 'bi-hdd-rack',
                                    'manage_aps' => 'bi-router',
                                    'manage_storages' => 'bi-hdd-fill',
                                    'manage_cameras' => 'bi-camera-video-fill',
                                    'manage_fingerprints' => 'bi-fingerprint'
                                ];
                            ?>

                            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                                <?php foreach ($available_permissions as $key => $label): ?>
                                    <div class="col">
                                        <input type="checkbox" class="btn-check" name="permissions[]" 
                                            value="<?= $key ?>" id="perm_<?= $key ?>" autocomplete="off"
                                            <?= in_array($key, $user_perms) ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-start p-3 h-100 text-start" for="perm_<?= $key ?>">
                                            <i class="bi <?= $perm_icons[$key] ?? 'bi-gear' ?> fs-4 me-3"></i>
                                            <div>
                                                <div class="fw-bold"><?= $label ?></div>
                                                <small class="text-muted d-block" style="font-size: 0.75rem;">Access to view and edit</small>
                                            </div>
                                            <i class="bi bi-check-circle-fill ms-auto fs-5 check-indicator text-success op-0"></i>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <style>
                                .btn-check:checked + .btn {
                                    border-color: var(--bs-primary);
                                    background-color: rgba(var(--bs-primary-rgb), 0.05);
                                    color: var(--bs-primary);
                                }
                                .btn-check:checked + .btn .check-indicator {
                                    opacity: 1;
                                }
                                .check-indicator {
                                    opacity: 0;
                                    transition: opacity 0.2s;
                                }
                            </style>
                        </div>

                        <div class="col-12">
                            <?php if ($edit_user): ?>
                                <button class="btn btn-warning" name="update"><i class="bi bi-check-circle me-1"></i>Update User</button>
                                <a href="manage_users.php" class="btn btn-secondary ms-2">Cancel</a>
                            <?php else: ?>
                                <button class="btn btn-primary" name="add"><i class="bi bi-plus-circle me-1"></i>Add User</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- USER LIST -->
            <div class="table-container">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="50">ID</th>
                            <th>Username / Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Permissions</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($u['username']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($u['email'] ?? '-') ?></small>
                                    <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-info ms-1">You</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">User</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        if ($u['role'] === 'admin') {
                                            echo '<span class="text-muted fst-italic">Full Access</span>';
                                        } else {
                                            $p = json_decode($u['permissions'], true);
                                            if (empty($p)) {
                                                echo '<span class="text-muted">None</span>';
                                            } else {
                                                foreach ($p as $perm) {
                                                    // Convert manage_servers -> Servers
                                                    $name = ucfirst(str_replace('manage_', '', $perm));
                                                    echo '<span class="badge bg-secondary me-1 mb-1">' . $name . '</span> ';
                                                }
                                            }
                                        }
                                    ?>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-start gap-2">
                                        <a href="?toggle_status=<?= $u['id'] ?>" 
                                           class="btn btn-sm btn-<?= $u['status'] === 'active' ? 'outline-danger' : 'success' ?>" 
                                           title="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?> User">
                                            <i class="bi bi-<?= $u['status'] === 'active' ? 'person-x' : 'person-check' ?>"></i>
                                        </a>
                                        <a href="?edit=<?= $u['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete=<?= $u['id'] ?>" onclick="return confirm('Delete this user?')"
                                                class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function togglePermissions() {
            const role = document.getElementById('role-select').value;
            const permSection = document.getElementById('permission-section');
            const inputs = permSection.querySelectorAll('input');
            
            if (role === 'admin') {
                permSection.style.opacity = '0.5';
                permSection.style.pointerEvents = 'none';
                inputs.forEach(input => input.disabled = true);
            } else {
                permSection.style.opacity = '1';
                permSection.style.pointerEvents = 'auto';
                inputs.forEach(input => input.disabled = false);
            }
        }
        // Init
        togglePermissions();
    </script>
    <?php include "footer.php"; ?>
</body>
</html>
