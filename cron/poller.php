<?php
/**
 * Background Poller for Uptime Monitor
 * Run this script via cron or scheduled task every 1 minute.
 * Example: * * * * * php /path/to/cron/poller.php
 */

require_once __DIR__ . '/../config/db.php';

// Set unlimited execution time for the poller
set_time_limit(0);

echo "Starting Poller at " . date('Y-m-d H:i:s') . "\n";

// Fetch servers that need checking
// In a real high-scale system, we might distribute this. 
// For now, we fetch all active servers.
$sql = "SELECT * FROM servers";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($server = $result->fetch_assoc()) {
        checkServer($server, $conn);
    }
} else {
    echo "No servers found.\n";
}

echo "Poller finished at " . date('Y-m-d H:i:s') . "\n";


function checkServer($server, $conn)
{
    $serverId = $server['id'];
    $host = $server['host'];
    $name = $server['name'];
    $snmpEnabled = $server['snmp_enabled'];

    echo "Checking {$name} ({$host})...\n";

    // 1. Ping Check
    $pingResult = performPing($host);
    $status = $pingResult['status'] ? 'up' : 'down';
    $latency = $pingResult['latency'];

    // 1.1 HTTP Check (If Ping fails and HTTP is enabled)
    if ($status === 'down' && $server['http_enabled'] && !empty($server['http_url'])) {
        echo "  - Ping failed. Attempting HTTP Check: {$server['http_url']}...\n";
        $httpResult = performHttpCheck($server['http_url']);
        if ($httpResult['status']) {
            echo "  - HTTP Success! Marking as UP. Latency: {$httpResult['latency']}ms\n";
            $status = 'up';
            $latency = $httpResult['latency'];
        } else {
            echo "  - HTTP Check failed.\n";
        }
    }

    $cpu = null;
    $ram = null;
    $disk = null;
    $uptime = null;

    // 2. SNMP Check (Try if UP OR if Enabled, to allow SNMP-only availability)
    if ($snmpEnabled) {
        $snmpData = null;
        if ($server['snmp_version'] === 'v3') {
            echo "  - Attempting SNMP v3 query...\n";
            $snmpData = performSnmpV3($server);
        } elseif ($server['snmp_version'] === 'v2c') {
            echo "  - Attempting SNMP v2c query...\n";
            $snmpData = performSnmpV2c($server);
        } else {
            echo "  - SNMP skipped: Version {$server['snmp_version']} not supported yet.\n";
        }

        if ($snmpData) {
            $cpu = $snmpData['cpu'];
            $ram = $snmpData['ram'];
            $disk = $snmpData['disk'];
            $uptime = $snmpData['uptime'];
            echo "  - OIDs fetched. CPU: $cpu%, RAM: $ram%, Disk: $disk%\n";

            // If ping failed but SNMP worked, the host is UP
            if ($status === 'down') {
                echo "  - Host was Ping-DOWN but SNMP-UP. Marking as UP.\n";
                $status = 'up';
            }
        } else {
            echo "  - SNMP failure (returned null).\n";
        }
    }

    // 3. Save Metrics
    $stmt = $conn->prepare("INSERT INTO server_metrics (server_id, cpu_usage, ram_usage, disk_usage, uptime, status, latency) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("idddisd", $serverId, $cpu, $ram, $disk, $uptime, $status, $latency);

    if ($stmt->execute()) {
        echo "  - Metrics saved. Status: $status\n";
    } else {
        echo "  - Error saving metrics: " . $stmt->error . "\n";
    }
}

function performPing($host)
{
    $startTime = microtime(true);
    $status = false;
    $latency = 0;

    // Windows specific ping
    // -n 1 = 1 packet
    // -w 2000 = 2000ms timeout (increased)
    $cmd = sprintf('ping -n 1 -w 2000 %s', escapeshellarg($host));
    exec($cmd, $output, $returnVar);

    // echo "    DEBUG: Ping output for $host: " . implode(" | ", $output) . "\n";

    if ($returnVar === 0) {
        // Parse latency from output
        // Common formats:
        // "Reply from 8.8.8.8: bytes=32 time=24ms TTL=116"
        // "Reply from ... time<1ms ..."
        foreach ($output as $line) {
            // Case insensitive search
            if (stripos($line, 'time=') !== false || stripos($line, 'time<') !== false) {
                if (preg_match('/time(?:=|<)(\d+)ms/i', $line, $matches)) {
                    $latency = (float) $matches[1];
                    if ($latency == 0 && strpos($line, 'time<') !== false)
                        $latency = 0.9;
                    $status = true;
                    break;
                }
            }
        }
    }

    // If ping failed but we want to force SNMP (useful if ICMP is blocked)
    // We can't know for sure, but for now we trust the ping.

    return ['status' => $status, 'latency' => $latency];
}

/**
 * Perform a simple HTTP check using cURL
 * Returns ['status' => bool, 'latency' => float]
 */
function performHttpCheck($url)
{
    $startTime = microtime(true);
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request is faster
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 seconds timeout
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Ignore SSL errors
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $latency = round((microtime(true) - $startTime) * 1000, 2);

    curl_close($ch);

    // Consider 2xx and 3xx as UP
    $isUp = ($httpCode >= 200 && $httpCode < 400);

    return ['status' => $isUp, 'latency' => $latency];
}

function performSnmpV2c($server)
{
    // Check if SNMP extension is loaded
    if (!function_exists('snmp2_get')) {
        echo "  - Error: PHP SNMP extension not loaded.\n";
        return null;
    }

    $host = $server['host'];
    $community = $server['snmp_community'];
    $timeout = $server['snmp_timeout'] * 1000; // Microseconds
    $retries = 1;

    // Helper to get SNMP val
    $get = function ($oid) use ($host, $community, $timeout, $retries) {
        // Suppress warnings
        try {
            $val = @snmp2_get($host, $community, $oid, $timeout, $retries);
            if ($val === false)
                return null;
            return sanitizeSnmpValue($val);
        } catch (Throwable $e) {
            return null;
        }
    };

    return fetchSnmpMetrics($get);
}

function performSnmpV3($server)
{
    // Check if SNMP extension is loaded
    if (!function_exists('snmp3_get')) {
        echo "  - Error: PHP SNMP extension not loaded.\n";
        return null;
    }

    $host = $server['host'];
    $secName = $server['snmp_user'];
    $secLevel = $server['snmp_sec_level']; // noAuthNoPriv, authNoPriv, authPriv
    $authProtocol = $server['snmp_auth_protocol']; // MD5, SHA
    $authPass = $server['snmp_auth_passphrase'];
    $privProtocol = $server['snmp_priv_protocol']; // DES, AES
    $privPass = $server['snmp_priv_passphrase'];
    $timeout = $server['snmp_timeout'] * 1000; // Microseconds
    $retries = 1;

    // Helper to get SNMP val
    $get = function ($oid) use ($host, $secName, $secLevel, $authProtocol, $authPass, $privProtocol, $privPass, $timeout, $retries) {
        // Suppress warnings
        try {
            $val = @snmp3_get($host, $secName, $secLevel, $authProtocol, $authPass, $privProtocol, $privPass, $oid, $timeout, $retries);
            if ($val === false)
                return null;
            return sanitizeSnmpValue($val);
        } catch (Throwable $e) {
            return null;
        }
    };

    return fetchSnmpMetrics($get);
}


function fetchSnmpMetrics($getCallback)
{
    try {
        echo "    > Fetching Uptime...\n";
        $uptimeRaw = $getCallback('.1.3.6.1.2.1.1.3.0');

        // Critical check: If uptime fetch fails, assume SNMP connection is dead/invalid.
        if ($uptimeRaw === null) {
            echo "    > Error: Could not fetch Uptime (Access denied or Timeout).\n";
            return null;
        }

        $uptime = parseSnmpTimeTicks($uptimeRaw);

        // CPU: Try ssCpuIdle first (UCD), then hrProcessorLoad (Host Res)
        $cpu = 0;
        $cpuIdle = $getCallback('.1.3.6.1.4.1.2021.11.11.0');
        if ($cpuIdle !== null) {
            $cpu = 100 - (int) $cpuIdle;
        } else {
            // Fallback to load average if idle not found
            $load = $getCallback('.1.3.6.1.4.1.2021.10.1.3.1');
            if ($load !== null)
                $cpu = (float) $load * 100;
        }

        // RAM
        $ram = 0;
        $memTotal = $getCallback('.1.3.6.1.4.1.2021.4.5.0');
        $memAvail = $getCallback('.1.3.6.1.4.1.2021.4.6.0'); // Real avail

        // If memAvailReal is missing, try memFree (.1.3.6.1.4.1.2021.4.11.0)
        if ($memAvail === null) {
            $memFree = $getCallback('.1.3.6.1.4.1.2021.4.11.0');
            $memBuffer = $getCallback('.1.3.6.1.4.1.2021.4.14.0');
            $memCached = $getCallback('.1.3.6.1.4.1.2021.4.15.0');
            if ($memFree !== null) {
                $memAvail = (int) $memFree + (int) $memBuffer + (int) $memCached;
            }
        }

        if ($memTotal > 0 && $memAvail !== null) {
            $ram = (($memTotal - $memAvail) / $memTotal) * 100;
        }

        // Disk (Root /)
        $disk = 0;
        // Search for "/" index in hrStorageDescr would be better, but expensive.
        // Trying standard index 1.
        $diskTotal = $getCallback('.1.3.6.1.2.1.25.2.3.1.5.1');
        $diskUsed = $getCallback('.1.3.6.1.2.1.25.2.3.1.6.1');

        // If index 1 returns 0, maybe try 31 (common for / on some Linux)
        if (!$diskTotal) {
            $diskTotal = $getCallback('.1.3.6.1.2.1.25.2.3.1.5.31');
            $diskUsed = $getCallback('.1.3.6.1.2.1.25.2.3.1.6.31');
        }

        if ($diskTotal > 0) {
            $disk = ($diskUsed / $diskTotal) * 100;
        }

        return [
            'cpu' => round($cpu, 2),
            'ram' => round($ram, 2),
            'disk' => round($disk, 2),
            'uptime' => $uptime
        ];

    } catch (Exception $e) {
        echo "  - SNMP Exception: " . $e->getMessage() . "\n";
        return null;
    }
}

function sanitizeSnmpValue($val)
{
    // defined constants in PHP SNMP lib might output types like "INTEGER: "
    // We strip everything before the first space if it looks like a type
    $parts = explode(':', $val, 2);
    if (count($parts) == 2) {
        return trim($parts[1]);
    }
    return trim($val);
}

function parseSnmpTimeTicks($val)
{
    // Format: Timeticks: (16365445) 1 days, 21:27:34.45
    // We want raw seconds or ticks.
    if (preg_match('/^\w+:\s*\((\d+)\)/', $val, $matches)) {
        return (int) $matches[1]; // Ticks (1/100 sec)
    }
    return 0;
}
