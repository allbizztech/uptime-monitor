<?php

$file = 'index.php';
$content = file_get_contents($file);

// 1. Fix DB Stats Cards to include Total DB Size (col-md-4 -> col-md-3)
$dbStatsOld = <<<HTML
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3 mb-md-0">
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
                            <div class="col-md-4 mb-3 mb-md-0">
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
                            <div class="col-md-4">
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
                        </div>
HTML;

$dbStatsNew = <<<HTML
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
HTML;
$content = str_replace($dbStatsOld, $dbStatsNew, $content);

// 2. Fix the DB Analytics Modal and scripts at the bottom
$scriptsOld = <<<HTML
            <!-- Bootstrap Bundle with Popper -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

            <!-- Chart.js -->
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

            <!-- SortableJS -->
            <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>

            <!-- App JS -->
            <script src="assets/js/app.js"></script>
            <script>
                // Pass PHP permissions to JS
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
            <script src="assets/js/app.js?v=2.1"></script>
            <?php include "footer.php"; ?>
</body>

</html>
HTML;

$scriptsNew = <<<HTML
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
HTML;
$content = str_replace($scriptsOld, $scriptsNew, $content);

file_put_contents($file, $content);
echo "Patch applied successfully.\n";
