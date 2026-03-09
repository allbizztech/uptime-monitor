<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// Force re-login if session data is incomplete (e.g. from old session)
if (!isset($_SESSION['user_role'])) {
    header("Location: logout.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uptime Monitor Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
    <script src="assets/js/darkmode.js"></script>
    <style>
        .btn-white {
            background-color: #fff;
            color: #555;
            transition: all 0.2s;
        }

        .btn-white:hover {
            background-color: #f8f9fa;
            color: #000;
        }

        .alert-box-premium {
            border-color: #eee !important;
            background-color: #fafafa !important;
        }

        .alert-box-premium:hover {
            border-color: #dc3545 !important;
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.1) !important;
            background-color: #fff !important;
        }

        .custom-switch-red.form-check-input:checked {
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .custom-switch-red.form-check-input:focus {
            box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.15);
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="main-content">
            <!-- Page Header -->
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h3 class="mb-0"><i class="bi bi-activity me-2"></i><span
                            id="dashboard-title-text"><?= htmlspecialchars(get_setting('system_name', 'Unit Aplikasi PKPMP')) ?>
                            Monitoring Dashboard</span></h3>
                </div>
                <div
                    class="col-md-6 text-md-end mt-2 mt-md-0 d-flex align-items-center justify-content-center justify-content-md-end gap-1 gap-md-2 flex-wrap">
                    <small class="fw-bold text-uppercase me-2 d-none d-lg-inline-block"
                        style="color: var(--bs-heading-color); opacity: 0.8;">
                        Welcome, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
                    </small>
                    <div class="d-flex align-items-center gap-1 gap-md-2">
                        <button class="btn btn-primary btn-sm shadow-sm border-0" data-bs-toggle="modal"
                            data-bs-target="#profileModal" title="My Profile">
                            <i class="bi bi-person-gear"></i>
                        </button>
                        <button class="btn btn-primary btn-sm shadow-sm border-0" data-bs-toggle="modal"
                            data-bs-target="#menuSettingsModal" title="System Settings">
                            <i class="bi bi-gear-fill"></i>
                        </button>
                        <button class="btn btn-primary btn-sm shadow-sm border-0" id="dark-mode-toggle"
                            title="Toggle Dark Mode">
                            <i class="bi bi-moon-stars-fill"></i>
                        </button>
                        <button class="btn btn-primary btn-sm shadow-sm border-0" id="toggle-header-controls"
                            title="Toggle Layout Controls">
                            <i class="bi bi-eye-fill"></i>
                        </button>
                    </div>
                    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                        <a href="manage_users.php" class="btn btn-primary btn-sm shadow-sm" title="Manage Users">
                            <i class="bi bi-people-fill"></i>
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-light btn-sm shadow-sm ms-md-1">
                        <i class="bi bi-box-arrow-right d-none d-md-inline-block me-1"></i>Logout
                    </a>
                </div>
            </div>

            <!-- Navigation Controls -->
            <div id="dashboard-header-controls" class="mb-4">
                <div class="row row-cols-3 row-cols-md-4 row-cols-lg-7 g-2 mb-3 management-grid" id="management-menu">
                    <?php if (has_permission('manage_servers')): ?>
                        <div class="col" data-type="servers">
                            <a href="servers.php"
                                class="btn btn-outline-primary w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-server fs-5 mb-1"></i><span>Servers</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (has_permission('manage_databases')): ?>
                        <div class="col" data-type="databases">
                            <a href="databases.php"
                                class="btn btn-outline-secondary w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-database fs-5 mb-1"></i><span>Databases</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (has_permission('manage_switches')): ?>
                        <div class="col" data-type="switches">
                            <a href="switches.php"
                                class="btn btn-outline-warning w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-hdd-rack fs-5 mb-1"></i><span>Switches</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (has_permission('manage_aps')): ?>
                        <div class="col" data-type="aps">
                            <a href="aps.php"
                                class="btn btn-outline-info w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-router fs-5 mb-1"></i><span>AP</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (has_permission('manage_storages')): ?>
                        <div class="col" data-type="storages">
                            <a href="storages.php"
                                class="btn btn-outline-secondary w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-hdd-fill fs-5 mb-1"></i><span>Storage</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (has_permission('manage_cameras')): ?>
                        <div class="col" data-type="cameras">
                            <a href="cameras.php"
                                class="btn btn-outline-success w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-camera-video-fill fs-5 mb-1"></i><span>Camera</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if (has_permission('manage_fingerprints')): ?>
                        <div class="col" data-type="fingerprints">
                            <a href="fingerprints.php"
                                class="btn btn-outline-primary w-100 h-100 d-flex flex-column align-items-center justify-content-center py-2">
                                <i class="bi bi-fingerprint fs-5 mb-1"></i><span>Fingerprint Terminal</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-3 bg-light p-2 rounded justify-content-between flex-wrap">
                    <div class="d-flex align-items-center gap-4 flex-wrap">
                        <div class="d-flex align-items-center gap-2">
                            <label for="dashboard-view" class="text-muted small fw-bold text-nowrap">VIEW MODE:</label>
                            <select id="dashboard-view" class="form-select form-select-sm" style="min-width: 200px;">
                                <option value="all">Show All</option>
                                <?php if (has_permission('manage_servers')): ?>
                                    <option value="servers">Servers Only</option>
                                <?php endif; ?>
                                <?php if (has_permission('manage_databases')): ?>
                                    <option value="databases">Databases Only</option>
                                <?php endif; ?>
                                <?php if (has_permission('manage_switches')): ?>
                                    <option value="switches">Switches Only</option>
                                <?php endif; ?>
                                <?php if (has_permission('manage_aps')): ?>
                                    <option value="aps">AP Only</option>
                                <?php endif; ?>
                                <?php if (has_permission('manage_storages')): ?>
                                    <option value="storages">Storage Only</option>
                                <?php endif; ?>
                                <?php if (has_permission('manage_cameras')): ?>
                                    <option value="cameras">Camera Only</option>
                                <?php endif; ?>
                                <?php if (has_permission('manage_fingerprints')): ?>
                                    <option value="fingerprints">Fingerprint Only</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="small text-muted d-flex align-items-center gap-2">

                        <i class="bi bi-arrow-clockwise h5 mb-0" id="refresh-icon" title="Manual Refresh All"></i>
                    </div>
                </div>
            </div>

            <div id="alert-box"></div>

            <div id="dashboard-sections">
                <?php if (has_permission('manage_servers')): ?>
                    <div id="server-section">
                        <!-- SERVER STATS -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-4 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Servers</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-servers" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-servers"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-servers"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            id="serverFilterDropdown" data-bs-toggle="dropdown"
                                            data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="server-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;"></div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="server-alert-toggle-btn"
                                            <?= get_setting('server_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="server-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-primary stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-hdd-network fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total Servers</h6>
                                            <h2 class="mb-0" id="total-servers">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-check-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-servers">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-x-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-servers">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <!-- Server Cards Grid -->
                        <div class="row g-2" id="result-servers">
                            <!-- Populated by JavaScript -->
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (has_permission('manage_databases')): ?>
                    <div id="db-section">
                        <!-- DATABASE STATS -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-5 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-database me-2"></i>Databases</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-databases" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-databases"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-databases"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            id="dbFilterDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="db-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;"></div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="db-alert-toggle-btn"
                                            <?= get_setting('db_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="db-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="card text-white bg-info stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-database fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total Databases</h6>
                                            <h2 class="mb-0" id="total-databases">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-database-check fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-databases">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3 mb-md-0">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-database-x fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-databases">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-white bg-secondary stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-hdd-fill fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total DB Size</h6>
                                            <h2 class="mb-0" id="total-db-size">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Database Cards Grid -->
                        <div class="row g-2" id="result-databases">
                            <!-- Populated by JavaScript -->
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (has_permission('manage_switches')): ?>
                    <div id="switch-section">
                        <!-- SWITCH STATS -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-5 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-hdd-rack me-2"></i>Network Switches</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-switches" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-switches"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-switches"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            id="switchFilterDropdown" data-bs-toggle="dropdown"
                                            data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="switch-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;"></div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="switch-alert-toggle-btn"
                                            <?= get_setting('switch_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="switch-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-warning stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-hdd-rack fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total Switches</h6>
                                            <h2 class="mb-0" id="total-switches">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-check-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-switches">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-x-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-switches">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Switch Cards Grid -->
                        <div class="row g-2" id="result-switches">
                            <!-- Populated by JavaScript -->
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (has_permission('manage_aps')): ?>
                    <div id="ap-section">
                        <!-- AP STATS -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-5 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-router me-2"></i>Access Points</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-aps" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-aps"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-aps"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            id="apFilterDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="ap-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;"></div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="ap-alert-toggle-btn"
                                            <?= get_setting('ap_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="ap-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-info stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-router fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total APs</h6>
                                            <h2 class="mb-0" id="total-aps">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-check-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-aps">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-x-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-aps">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- AP Cards Grid -->
                        <div class="row g-2" id="result-aps">
                            <!-- Populated by JavaScript -->
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (has_permission('manage_storages')): ?>
                    <!-- STORAGE SECTION -->
                    <div id="storage-section">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-5 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-hdd-fill me-2"></i>Storage</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-storages" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-storages"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-storages"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="storage-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;"></div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="storage-alert-toggle-btn"
                                            <?= get_setting('storage_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="storage-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-info stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-hdd-fill fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total Storage</h6>
                                            <h2 class="mb-0" id="total-storages">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-check-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-storages">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-x-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-storages">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2" id="result-storages"></div>
                    </div>
                <?php endif; ?>

                <?php if (has_permission('manage_cameras')): ?>
                    <!-- CAMERA SECTION -->
                    <div id="camera-section">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-5 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-camera-video-fill me-2"></i>IP Cameras</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-cameras" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-cameras"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-cameras"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="camera-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;"></div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="camera-alert-toggle-btn"
                                            <?= get_setting('camera_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="camera-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-camera-video-fill fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total Cameras</h6>
                                            <h2 class="mb-0" id="total-cameras">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-check-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-cameras">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-x-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-cameras">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2" id="result-cameras"></div>
                    </div>
                <?php endif; ?>

                <?php if (has_permission('manage_fingerprints')): ?>
                    <!-- FINGERPRINT SECTION -->
                    <div id="fingerprint-section">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 mt-5 gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0"><i class="bi bi-fingerprint me-2"></i>Fingerprint Terminal</h5>
                                <button class="btn btn-sm btn-outline-secondary border-0 rounded-circle section-toggle"
                                    data-target="result-fingerprints" title="Toggle Section">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <!-- Selection & Filter Group -->
                                <div class="btn-group btn-group-sm shadow-sm border rounded">
                                    <button class="btn btn-white text-primary border-end" id="select-all-fingerprints"
                                        title="Select All">
                                        <i class="bi bi-check-all me-1"></i>Select All
                                    </button>
                                    <button class="btn btn-white text-secondary border-end" id="deselect-all-fingerprints"
                                        title="Deselect All">
                                        <i class="bi bi-x-circle me-1"></i>None
                                    </button>
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-white text-info dropdown-toggle border-0" type="button"
                                            data-bs-toggle="dropdown" data-bs-auto-close="outside">
                                            <i class="bi bi-funnel me-1"></i>Filter
                                        </button>
                                        <div class="dropdown-menu p-3 shadow-lg border-0" id="fingerprint-filter-menu"
                                            style="min-width: 250px; border-radius: 12px;">
                                        </div>
                                    </div>
                                </div>

                                <!-- Vertical Separator -->
                                <div class="vr d-none d-sm-block mx-1" style="height: 24px; opacity: 0.2;"></div>

                                <!-- Premium Alert Toggle -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="fingerprint-alert-toggle-btn"
                                            <?= get_setting('fingerprint_alerts_enabled') == '1' ? 'checked' : '' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="fingerprint-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-primary stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-fingerprint fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Total Terminals</h6>
                                            <h2 class="mb-0" id="total-fingerprints">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="card text-white bg-success stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-check-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Online</h6>
                                            <h2 class="mb-0" id="up-fingerprints">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-danger stats-card">
                                    <div class="card-body d-flex align-items-center">
                                        <i class="bi bi-x-circle fs-1 me-3"></i>
                                        <div>
                                            <h6 class="card-title mb-1">Offline</h6>
                                            <h2 class="mb-0" id="down-fingerprints">-</h2>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2" id="result-fingerprints"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="menuSettingsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light text-center justify-content-center">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-gear-fill me-2"></i>System Settings
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-4">
                        <!-- Branding Section -->
                        <div class="mb-4">
                            <h6 class="fw-bold small text-primary text-uppercase mb-3">
                                <i class="bi bi-display me-2"></i>System Branding
                            </h6>
                            <div class="card border-0 bg-light shadow-none">
                                <div class="card-body p-3">
                                    <div class="mb-3">
                                        <label for="system-name-input"
                                            class="form-label fw-bold small text-muted text-uppercase mb-1">System
                                            Name</label>
                                        <input type="text" class="form-control border-2 shadow-sm"
                                            id="system-name-input"
                                            value="<?= htmlspecialchars(get_setting('system_name', 'Unit Aplikasi PKPMP')) ?>"
                                            placeholder="Enter system name...">
                                    </div>
                                    <div>
                                        <label for="dashboard-title-input"
                                            class="form-label fw-bold small text-muted text-uppercase mb-1">Dashboard
                                            Heading</label>
                                        <input type="text" class="form-control border-2 shadow-sm"
                                            id="dashboard-title-input" placeholder="Enter dashboard title...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Visibility Section -->
                        <div class="mb-4">
                            <h6 class="fw-bold small text-primary text-uppercase mb-3">
                                <i class="bi bi-eye me-2"></i>Visibility Controls
                            </h6>
                            <div class="card border-0 bg-light shadow-none">
                                <div class="card-body p-3">
                                    <p class="text-muted small mb-3">Show or hide modules on your dashboard.</p>
                                    <div id="visibility-controls" class="d-grid gap-2">
                                        <?php
                                        $modules = [
                                            'servers' => ['icon' => 'server', 'color' => 'primary', 'label' => 'Servers'],
                                            'databases' => ['icon' => 'database', 'color' => 'secondary', 'label' => 'Databases'],
                                            'switches' => ['icon' => 'hdd-rack', 'color' => 'warning', 'label' => 'Switches'],
                                            'aps' => ['icon' => 'router', 'color' => 'info', 'label' => 'AP'],
                                            'storages' => ['icon' => 'hdd-fill', 'color' => 'secondary', 'label' => 'Storage'],
                                            'cameras' => ['icon' => 'camera-video-fill', 'color' => 'success', 'label' => 'Camera'],
                                            'fingerprints' => ['icon' => 'fingerprint', 'color' => 'primary', 'label' => 'Fingerprint Terminal']
                                        ];
                                        foreach ($modules as $type => $info):
                                            if (has_permission('manage_' . $type)):
                                                ?>
                                                <div
                                                    class="form-check form-switch p-2 border rounded transition-all ps-5 section-item-bg">
                                                    <input class="form-check-input ms-0"
                                                        style="margin-left: -2.5rem !important;" type="checkbox" role="switch"
                                                        id="toggle-<?= $type ?>" data-type="<?= $type ?>" checked>
                                                    <label class="form-check-label fw-bold cursor-pointer w-100 ps-2"
                                                        for="toggle-<?= $type ?>">
                                                        <i
                                                            class="bi bi-<?= $info['icon'] ?> me-2 text-<?= $info['color'] ?>"></i><?= $info['label'] ?>
                                                    </label>
                                                </div>
                                                <?php
                                            endif;
                                        endforeach;
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                            <!-- Email Alert Section -->
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-3 mt-4">
                                    <h6 class="fw-bold small text-primary text-uppercase mb-0">
                                        <i class="bi bi-envelope-at-fill me-2"></i>Email Alert Settings
                                    </h6>
                                    <a href="email_template.php" class="btn btn-outline-primary btn-sm py-0 px-2"
                                        style="font-size: 0.7rem;">
                                        <i class="bi bi-pencil-square me-1"></i>Custom Template
                                    </a>
                                </div>
                                <div class="card border-0 bg-light shadow-none">
                                    <div class="card-body p-3">
                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="fingerprint-alerts-enabled"
                                                <?= get_setting('fingerprint_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="fingerprint-alerts-enabled">Enable Fingerprint Alerts</label>
                                        </div>
                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="server-alerts-enabled"
                                                <?= get_setting('server_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="server-alerts-enabled">Enable Server Alerts</label>
                                        </div>
                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="db-alerts-enabled"
                                                <?= get_setting('db_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="db-alerts-enabled">Enable Database Alerts</label>
                                        </div>
                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="switch-alerts-enabled"
                                                <?= get_setting('switch_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="switch-alerts-enabled">Enable Switch Alerts</label>
                                        </div>
                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="ap-alerts-enabled"
                                                <?= get_setting('ap_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="ap-alerts-enabled">Enable AP Alerts</label>
                                        </div>
                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="storage-alerts-enabled"
                                                <?= get_setting('storage_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="storage-alerts-enabled">Enable Storage Alerts</label>
                                        </div>
                                        <div class="form-check form-switch mb-3 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="camera-alerts-enabled"
                                                <?= get_setting('camera_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="camera-alerts-enabled">Enable Camera Alerts</label>
                                        </div>
                                        <div class="mb-3">
                                            <label for="alert-email-recipient"
                                                class="form-label small fw-bold text-muted text-uppercase mb-1">Recipient
                                                Email</label>
                                            <input type="email" class="form-control border-2 shadow-sm"
                                                id="alert-email-recipient"
                                                value="<?= htmlspecialchars(get_setting('alert_email_recipient')) ?>"
                                                placeholder="e.g., admin@example.com">
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="alert-email-sender-name"
                                                    class="form-label small fw-bold text-muted text-uppercase mb-1">Sender
                                                    Name</label>
                                                <input type="text" class="form-control border-2 shadow-sm"
                                                    id="alert-email-sender-name"
                                                    value="<?= htmlspecialchars(get_setting('alert_email_sender_name', 'Uptime Monitor')) ?>"
                                                    placeholder="e.g., Uptime Monitor">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="alert-email-sender"
                                                    class="form-label small fw-bold text-muted text-uppercase mb-1">Sender
                                                    Email</label>
                                                <input type="email" class="form-control border-2 shadow-sm"
                                                    id="alert-email-sender"
                                                    value="<?= htmlspecialchars(get_setting('alert_email_sender', 'alert@kehakiman.gov.my')) ?>"
                                                    placeholder="e.g., alert@kehakiman.gov.my">
                                            </div>
                                        </div>
                                        <div class="mt-1 x-small text-muted mb-3" style="font-size: 0.65rem;">
                                            <i class="bi bi-info-circle me-1"></i>Used as the "From" address in alerts.
                                        </div>


                                        <button class="btn btn-link btn-sm p-0 mb-2 text-decoration-none" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#smtpSettings">
                                            <i class="bi bi-server me-1"></i>SMTP Settings (Advanced)
                                        </button>

                                        <div class="collapse" id="smtpSettings">
                                            <div class="row g-2">
                                                <div class="col-md-9">
                                                    <label class="form-label small fw-bold text-muted mb-0">SMTP
                                                        Host</label>
                                                    <input type="text" class="form-control form-control-sm" id="smtp-host"
                                                        value="<?= htmlspecialchars(get_setting('smtp_host', 'localhost')) ?>">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label small fw-bold text-muted mb-0">Port</label>
                                                    <input type="text" class="form-control form-control-sm" id="smtp-port"
                                                        value="<?= htmlspecialchars(get_setting('smtp_port', '25')) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-bold text-muted mb-0">Username</label>
                                                    <input type="text" class="form-control form-control-sm" id="smtp-user"
                                                        value="<?= htmlspecialchars(get_setting('smtp_user')) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-bold text-muted mb-0">Password</label>
                                                    <input type="password" class="form-control form-control-sm"
                                                        id="smtp-pass"
                                                        value="<?= htmlspecialchars(get_setting('smtp_pass')) ?>">
                                                </div>
                                            </div>
                                            <div class="mt-2 small text-muted">
                                                <i class="bi bi-info-circle me-1"></i>Sender:
                                                <code><?= htmlspecialchars(get_setting('alert_email_sender', 'alert@kehakiman.gov.my')) ?></code>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Google Section -->
                            <div class="mb-0">
                                <h6 class="fw-bold small text-danger text-uppercase mb-3">
                                    <i class="bi bi-google me-2"></i>Google OAuth Integration
                                </h6>
                                <div class="card border-0 bg-light shadow-none"
                                    style="background-color: rgba(220, 53, 69, 0.05);">
                                    <div class="card-body p-3">
                                        <div class="form-check form-switch mb-3 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="google-auth-enabled"
                                                <?= get_setting('google_auth_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2" for="google-auth-enabled">Enable
                                                Google Sign-In</label>
                                        </div>
                                        <div class="mb-3">
                                            <div class="mb-2">
                                                <label for="google-client-id"
                                                    class="form-label small fw-bold text-muted text-uppercase mb-1">Client
                                                    ID</label>
                                                <input type="text" class="form-control border-2 shadow-sm"
                                                    id="google-client-id"
                                                    value="<?= htmlspecialchars(get_setting('google_client_id')) ?>"
                                                    placeholder="Enter Client ID...">
                                            </div>
                                            <div class="mb-3">
                                                <label for="google-client-secret"
                                                    class="form-label small fw-bold text-muted text-uppercase mb-1">Client
                                                    Secret</label>
                                                <input type="password" class="form-control border-2 shadow-sm"
                                                    id="google-client-secret"
                                                    value="<?= htmlspecialchars(get_setting('google_client_secret')) ?>"
                                                    placeholder="Enter Client Secret...">
                                            </div>
                                            <div class="alert alert-info py-2 px-3 small border-0 shadow-sm mb-0">
                                                <div class="d-flex align-items-start">
                                                    <i class="bi bi-info-circle-fill me-2 mt-1"></i>
                                                    <div>
                                                        <p class="mb-1 fw-bold">Redirect URI:</p>
                                                        <code
                                                            class="bg-white px-2 py-1 rounded shadow-sm d-block text-break"
                                                            style="font-size: 0.75rem;">
                                                                                    <?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) ?>/callback_google.php
                                                                                </code>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TinyMCE Section -->
                            <div class="mt-4 mb-2 px-1">
                                <h6 class="fw-bold small text-secondary text-uppercase mb-3">
                                    <i class="bi bi-code-square me-2"></i>TinyMCE Integration
                                </h6>
                                <div class="card border-0 bg-light shadow-none">
                                    <div class="card-body p-3">
                                        <div class="mb-0">
                                            <label class="form-label small fw-bold text-muted mb-1 text-uppercase">TinyMCE
                                                API Key</label>
                                            <input type="text" class="form-control border-2 shadow-sm" id="tinymce-api-key"
                                                value="<?= htmlspecialchars(get_setting('tinymce_api_key', 'no-api-key')) ?>"
                                                placeholder="Enter TinyMCE API Key...">
                                            <div class="mt-1 x-small text-muted" style="font-size: 0.65rem;">
                                                <i class="bi bi-info-circle me-1"></i>Get your key from <a
                                                    href="https://www.tiny.cloud/" target="_blank">tiny.cloud</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="modal-footer bg-light border-0 justify-content-center">
                            <button type="button" class="btn btn-primary px-5 shadow-sm fw-bold"
                                id="save-menu-settings">
                                <i class="bi bi-check-lg me-1"></i>Apply Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

                <!-- PREVENT BOOTSTRAP DEFAULT DROPDOWN BEHAVIOR FOR DRAGGING -->
            <style>
                .hover-bg-light:hover {
                    background-color: #f8f9fa;
                }

                .transition-all {
                    transition: all 0.2s ease;
                }

                .cursor-pointer {
                    cursor: pointer;
                }

                #management-menu .col {
                    cursor: grab;
                    transition: transform 0.2s ease;
                }

                #management-menu .col:active {
                    cursor: grabbing;
                }

                .section-item-bg {
                    background-color: var(--bs-body-bg);
                }

                [data-bs-theme="dark"] .section-item-bg {
                    background-color: rgba(255, 255, 255, 0.05);
                }

                .sortable-ghost-menu {
                    opacity: 0.4;
                    transform: scale(0.95);
                    border: 2px dashed #ccc;
                }
            </style>
            <!-- Metrics History Modal -->
            <div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold"><i class="bi bi-graph-up me-2"></i>History: <span
                                    id="history-server-name"></span></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-2">
                            <div class="row g-2">
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm bg-light">
                                        <div class="card-body p-2" style="height: 200px;">
                                            <canvas id="chart-cpu"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm bg-light">
                                        <div class="card-body p-2" style="height: 200px;">
                                            <canvas id="chart-ram"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm bg-light">
                                        <div class="card-body p-2" style="height: 200px;">
                                            <canvas id="chart-disk"></canvas>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="card border-0 shadow-sm bg-light">
                                        <div class="card-body p-2" style="height: 200px;">
                                            <canvas id="chart-latency"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Modal -->
            <div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title fw-bold"><i class="bi bi-person-gear me-2"></i>Profile Settings</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <?php
                            // Fetch current user details
                            $u_stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
                            $u_stmt->bind_param("i", $_SESSION['user_id']);
                            $u_stmt->execute();
                            $curr_u = $u_stmt->get_result()->fetch_assoc();
                            ?>
                            <form id="profile-form">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Username</label>
                                    <input type="text" class="form-control border-2" id="profile-username"
                                        value="<?= htmlspecialchars($curr_u['username']) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">Email</label>
                                    <input type="email" class="form-control border-2" id="profile-email"
                                        value="<?= htmlspecialchars($curr_u['email'] ?? '') ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase">New Password
                                        (optional)</label>
                                    <input type="password" class="form-control border-2" id="profile-password"
                                        placeholder="Leave blank to keep current">
                                </div>
                                <div id="profile-msg" class="alert d-none py-2 small"></div>
                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary fw-bold py-2">
                                        <i class="bi bi-save me-1"></i>Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bootstrap Bundle with Popper -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

            <!-- Chart.js -->
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

            <!-- SortableJS -->
            <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>

            <!-- Pass PHP permissions to JS -->
            <script>
                const PERMITTED_MODULES = [
                    <?php if (has_permission('manage_servers'))
                        echo "'servers',"; ?>
                    <?php if (has_permission('manage_databases'))
                        echo "'databases',"; ?>
                    <?php if (has_permission('manage_switches'))
                        echo "'switches',"; ?>
                    <?php if (has_permission('manage_aps'))
                        echo "'aps',"; ?>
                    <?php if (has_permission('manage_storages'))
                        echo "'storages',"; ?>
                    <?php if (has_permission('manage_cameras'))
                        echo "'cameras',"; ?>
                    <?php if (has_permission('manage_fingerprints'))
                        echo "'fingerprints',"; ?>
                ];
            </script>
            
            <!-- App JS -->
            <script src="assets/js/app.js?v=2.4"></script>
            <?php include "footer.php"; ?>

    <!-- DB Analytics Modal -->
    <div class="modal fade" id="dbAnalyticsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem; overflow: hidden;">
                <div class="modal-header bg-dark text-white border-0 py-3">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-25 p-2 rounded-circle me-3 border border-primary border-opacity-50">
                            <i class="bi bi-graph-up-arrow fs-4 text-info"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="dbAnalyticsTitle">Database Analytics</h5>
                            <small class="text-white-50" id="dbAnalyticsSubtitle">Loading...</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light p-4" id="dbAnalyticsBody">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="text-muted mt-3">Fetching analytics data...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>