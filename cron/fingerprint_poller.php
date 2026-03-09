<?php
/**
 * Fingerprint Terminal Poller
 * This script runs in the background to check fingerprint terminals 
 * and send email alerts if they are down.
 * 
 * Recommended to run via Cron/Task Scheduler every minute.
 */

chdir(dirname(__DIR__)); // Go to root
require "config/db.php";

echo "[" . date('Y-m-d H:i:s') . "] Starting Fingerprint Poller...\n";

// Fetch fingerprint terminals with check_interval > 0
$result = $conn->query("SELECT * FROM fingerprints WHERE check_interval > 0");

if (!$result || $result->num_rows === 0) {
    echo "No active fingerprints to check.\n";
    exit;
}

$alert_enabled = get_setting('fingerprint_alerts_enabled') == '1';

while ($info = $result->fetch_assoc()) {
    $id = $info['id'];
    $name = $info['name'];
    $host = $info['host'];

    echo "Checking: $name ($host)... ";

    $pingResult = performPing($host);
    $status = $pingResult['status'] ? "UP" : "DOWN";
    $time = $pingResult['latency'];

    echo "$status ($time ms)\n";

    // Log the check
    $log_stmt = $conn->prepare("INSERT INTO logs (server_id, status, response_time) VALUES (?, ?, ?)");
    // Note: 'logs' table seems to use 'server_id' generically or we might need a type flag.
    // Based on api_check_batch.php, it uses server_id for fingerprint too.
    $log_stmt->bind_param("isi", $id, $status, $time);
    $log_stmt->execute();

    // Alerting Logic
    if ($alert_enabled) {
        if ($status === "DOWN") {
            if ($info['last_alert_status'] === 'UP') {
                // First detection of DOWN
                echo "Device detected DOWN. Setting first_down_at... ";
                $upd = $conn->prepare("UPDATE fingerprints SET last_alert_status = 'DOWN', first_down_at = NOW() WHERE id = ? AND last_alert_status = 'UP'");
                $upd->bind_param("i", $id);
                $upd->execute();
                echo "Done.\n";
            } else {
                // Already DOWN, check if we need to send alert
                if (empty($info['last_alert_sent_at'])) {
                    $firstDown = new DateTime($info['first_down_at']);
                    $now = new DateTime();
                    $diff = $now->getTimestamp() - $firstDown->getTimestamp();

                    if ($diff >= 60) {
                        echo "Device DOWN for {$diff}s. Sending alert... ";
                        $upd = $conn->prepare("UPDATE fingerprints SET last_alert_sent_at = NOW() WHERE id = ? AND last_alert_sent_at IS NULL");
                        $upd->bind_param("i", $id);
                        $upd->execute();

                        if ($upd->affected_rows > 0) {
                            if (sendAlertEmail($name, $host, "DOWN")) {
                                echo "Sent.\n";
                            } else {
                                echo "Failed to send.\n";
                            }
                        } else {
                            echo "Already sent.\n";
                        }
                    } else {
                        echo "Device DOWN for {$diff}s. Waiting for 1-minute threshold.\n";
                    }
                }
            }
        } elseif ($status === "UP" && $info['last_alert_status'] === 'DOWN') {
            echo "Device is back UP. Atomic update... ";
            $upd = $conn->prepare("UPDATE fingerprints SET last_alert_status = 'UP', first_down_at = NULL WHERE id = ? AND last_alert_status = 'DOWN'");
            $upd->bind_param("i", $id);
            $upd->execute();

            if ($upd->affected_rows > 0) {
                $incidentStart = $info['last_alert_sent_at'];
                if ($incidentStart) {
                    echo "Sending recovery email... ";
                    if (sendAlertEmail($name, $host, "UP", $incidentStart)) {
                        $conn->query("UPDATE fingerprints SET last_alert_sent_at = NULL WHERE id = $id");
                        echo "Sent.\n";
                    } else {
                        echo "Failed to send.\n";
                    }
                } else {
                    echo "Recovery detected before alert was sent. No email needed.\n";
                }
            } else {
                echo "Already handled by another process.\n";
            }
        }
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Poller finished.\n";
