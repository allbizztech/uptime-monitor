<?php

$file = 'index.php';
$content = file_get_contents($file);

// 1. Settings Modal Email Alert Toggles
$settingsOld = <<<HTML
                                        <div class="form-check form-switch mb-3 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="fingerprint-alerts-enabled"
                                                <?= get_setting('fingerprint_alerts_enabled') == '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold ps-2"
                                                for="fingerprint-alerts-enabled">Enable Fingerprint Alerts</label>
                                        </div>
HTML;

$settingsNew = <<<HTML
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
HTML;
$content = str_replace($settingsOld, $settingsNew, $content);

// 2. Sections Toggles
$sections = [
    [
        'old' => <<<HTML
                                <!-- Alert Box (UI Standardized) -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm opacity-50"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input" type="checkbox" disabled
                                            style="cursor: not-allowed; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            style="font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>
HTML
    ]
];

// Server Toggle
$serverNew = <<<HTML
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
HTML;

// Database Toggle
$dbNew = <<<HTML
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
HTML;

// Switch Toggle
$switchNew = <<<HTML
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
HTML;

// AP Toggle
$apNew = <<<HTML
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
HTML;

// Storage Toggle
$storageNew = <<<HTML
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
HTML;

// Camera Toggle
$cameraNew = <<<HTML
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
HTML;

// Use preg_replace for sequential replacements
$count = 0;
// We need to escape the old string before regex
$escapedOld = preg_quote($sections[0]['old'], '/');

// Use preg_replace with limit 1 for each section sequentially
$content = preg_replace('/' . $escapedOld . '/', $serverNew, $content, 1);
$content = preg_replace('/' . $escapedOld . '/', $dbNew, $content, 1);
$content = preg_replace('/' . $escapedOld . '/', $switchNew, $content, 1);
$content = preg_replace('/' . $escapedOld . '/', $apNew, $content, 1);
$content = preg_replace('/' . $escapedOld . '/', $storageNew, $content, 1);
$content = preg_replace('/' . $escapedOld . '/', $cameraNew, $content, 1);

file_put_contents($file, $content);
echo "Toggles patched successfully.\n";
