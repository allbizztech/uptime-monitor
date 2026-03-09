<?php
$file = 'public/index.php';
$content = file_get_contents($file);

$target = '                                <!-- Alert Box (UI Standardized) -->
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
                                </div>';

$replacement = '                                <!-- Alert Box (UI Standardized) -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="server-alert-toggle-btn"
                                            <?= get_setting(\'server_alerts_enabled\') == \'1\' ? \'checked\' : \'\' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="server-alert-toggle-btn"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>';

// Only replace once to ensure we only affect the first instance (servers)
$pos = strpos($content, $target);
if ($pos !== false) {
    $newContent = substr_replace($content, $replacement, $pos, strlen($target));
    file_put_contents($file, $newContent);
    echo "Successfully updated index.php\n";
} else {
    echo "Target content not found.\n";
}
