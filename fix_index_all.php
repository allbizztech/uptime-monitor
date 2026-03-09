<?php
$file = 'public/index.php';
$content = file_get_contents($file);

// 1. Activate Dashboard Toggles
$types = [
    'db' => ['label' => 'databases', 'setting' => 'db_alerts_enabled', 'id' => 'db-alert-toggle-btn'],
    'switch' => ['label' => 'switches', 'setting' => 'switch_alerts_enabled', 'id' => 'switch-alert-toggle-btn'],
    'ap' => ['label' => 'aps', 'setting' => 'ap_alerts_enabled', 'id' => 'ap-alert-toggle-btn'],
    'storage' => ['label' => 'storages', 'setting' => 'storage_alerts_enabled', 'id' => 'storage-alert-toggle-btn'],
    'camera' => ['label' => 'cameras', 'setting' => 'camera_alerts_enabled', 'id' => 'camera-alert-toggle-btn'],
];

foreach ($types as $t => $cfg) {
    // Find the alert box for this section
    // We look for the section header first to be safe, then the nearest alert-box-premium
    $section_tag = 'id="' . $t . '-section"';
    $pos = strpos($content, $section_tag);
    if ($pos !== false) {
        $next_alert_box = strpos($content, 'class="alert-box-premium', $pos);
        if ($next_alert_box !== false) {
            $end_alert_box = strpos($content, '</div>', strpos($content, 'EMAIL ALERT', $next_alert_box));
            if ($end_alert_box !== false) {
                $original = substr($content, $next_alert_box, $end_alert_box - $next_alert_box + 6);

                $setting = $cfg['setting'];
                $id = $cfg['id'];

                $replacement = '<!-- Alert Box (Unified) -->
                                <div class="alert-box-premium d-flex align-items-center bg-white border border-2 rounded-pill px-3 py-1 shadow-sm"
                                    style="transition: all 0.3s ease;">
                                    <div class="form-check form-switch mb-0 d-flex align-items-center">
                                        <input class="form-check-input custom-switch-red" type="checkbox"
                                            id="' . $id . '"
                                            <?= get_setting(\'' . $setting . '\') == \'1\' ? \'checked\' : \'\' ?>
                                            style="cursor: pointer; width: 2.2em; height: 1.1em;">
                                        <label class="form-check-label small fw-bold text-muted ms-2 mb-0"
                                            for="' . $id . '"
                                            style="cursor: pointer; user-select: none; font-size: 0.75rem;">
                                            EMAIL ALERT
                                        </label>
                                    </div>
                                </div>';

                $content = substr_replace($content, $replacement, $next_alert_box, $end_alert_box - $next_alert_box + 6);
            }
        }
    }
}

// 2. Add Toggles to Settings Modal
// We'll add them after the Fingerprint Terminal Alerts checkbox
$fp_check_markup = 'id="fingerprint-alerts-enabled"';
$pos = strpos($content, $fp_check_markup);
if ($pos !== false) {
    // Find the end of the div containing this checkbox
    $end_div = strpos($content, '</div>', $pos);
    if ($end_div !== false) {
        $insert_pos = $end_div + 6;

        $new_checks = "\n";
        foreach ($types as $t => $cfg) {
            $setting = $cfg['setting'];
            $label = ucfirst($t === 'db' ? 'Database' : ($t === 'ap' ? 'AP' : $t)) . ' Alerts';
            $input_id = str_replace('_', '-', $setting);

            $new_checks .= '                                        <div class="form-check form-switch mb-2 ps-5">
                                            <input class="form-check-input ms-0" style="margin-left: -2.5rem !important;"
                                                type="checkbox" id="' . $input_id . '"
                                                <?= get_setting(\'' . $setting . '\') == \'1\' ? \'checked\' : \'\' ?>>
                                            <label class="form-check-label fw-bold ps-2 text-muted" for="' . $input_id . '">Enable ' . $label . '</label>
                                        </div>' . "\n";
        }

        $content = substr_replace($content, $new_checks, $insert_pos, 0);
    }
}

file_put_contents($file, $content);
echo "index.php updated successfully.\n";
