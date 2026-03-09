<?php
/**
 * Shared SNMP Polling Functions
 * Extracted to allow both the background cron job and real-time frontend refreshes
 * to fetch SNMP metrics identically.
 */

function performSnmpV2c($server)
{
    if (!function_exists('snmp2_get')) {
        return null;
    }
    @snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
    @snmp_set_oid_output_format(SNMP_OID_OUTPUT_NUMERIC);
    $host = $server['host'];
    $community = $server['snmp_community'];
    // timeout in ms
    $timeout = ($server['snmp_timeout'] ?? 1) * 1000;
    
    $retries = 1;

    $get = function ($oid) use ($host, $community, $timeout, $retries) {
        try {
            $val = @snmp2_get($host, $community, $oid, $timeout, $retries);
            return ($val === false) ? null : sanitizeSnmpValue($val);
        } catch (Throwable $e) { return null; }
    };
    $walk = function ($oid) use ($host, $community, $timeout, $retries) {
        try {
            $vals = @snmp2_walk($host, $community, $oid, $timeout, $retries);
            if ($vals === false) return null;
            return array_map('sanitizeSnmpValue', $vals);
        } catch (Throwable $e) { return null; }
    };
    return fetchSnmpMetrics($get, $walk);
}

function performSnmpV3($server)
{
    if (!function_exists('snmp3_get')) {
        return null;
    }
    @snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
    @snmp_set_oid_output_format(SNMP_OID_OUTPUT_NUMERIC);
    $host = $server['host'];
    $secName = $server['snmp_user'];
    $secLevel = $server['snmp_sec_level'];
    $authProtocol = $server['snmp_auth_protocol'];
    $authPass = $server['snmp_auth_passphrase'];
    $privProtocol = $server['snmp_priv_protocol'];
    $privPass = $server['snmp_priv_passphrase'];
    $timeout = ($server['snmp_timeout'] ?? 1) * 1000;

    $retries = 1;

    $get = function ($oid) use ($host, $secName, $secLevel, $authProtocol, $authPass, $privProtocol, $privPass, $timeout, $retries) {
        try {
            $val = @snmp3_get($host, $secName, $secLevel, $authProtocol, $authPass, $privProtocol, $privPass, $oid, $timeout, $retries);
            return ($val === false) ? null : sanitizeSnmpValue($val);
        } catch (Throwable $e) { return null; }
    };
    $walk = function ($oid) use ($host, $secName, $secLevel, $authProtocol, $authPass, $privProtocol, $privPass, $timeout, $retries) {
        try {
            $vals = @snmp3_walk($host, $secName, $secLevel, $authProtocol, $authPass, $privProtocol, $privPass, $oid, $timeout, $retries);
            if ($vals === false) return null;
            return array_map('sanitizeSnmpValue', $vals);
        } catch (Throwable $e) { return null; }
    };
    return fetchSnmpMetrics($get, $walk);
}

function fetchSnmpMetrics($getCallback, $walkCallback = null)
{
    try {
        $sysName = $getCallback('.1.3.6.1.2.1.1.5.0');
        if ($sysName === null) {
            return null;
        }

        $uptimeRaw = $getCallback('.1.3.6.1.2.1.1.3.0');
        $uptime = $uptimeRaw !== null ? parseSnmpTimeTicks($uptimeRaw) : 0;

        $cpu = 0;
        $cpuIdle = $getCallback('.1.3.6.1.4.1.2021.11.11.0');
        if ($cpuIdle !== null && $cpuIdle !== '' && is_numeric($cpuIdle)) {
            $cpu = 100 - (int) $cpuIdle;
        } else if ($walkCallback) {
            $loads = $walkCallback('.1.3.6.1.2.1.25.3.3.1.2');
            if ($loads && count($loads) > 0) {
                $numericLoads = array_filter($loads, 'is_numeric');
                if (count($numericLoads) > 0) {
                    $cpu = array_sum($numericLoads) / count($numericLoads);
                }
            }
        }

        $ram = 0;
        $ram_total = null;
        $ram_used = null;
        $memTotal = $getCallback('.1.3.6.1.4.1.2021.4.5.0');
        $memAvail = $getCallback('.1.3.6.1.4.1.2021.4.6.0');
        if ($memTotal > 0 && is_numeric($memTotal) && is_numeric($memAvail)) {
            $ram = (($memTotal - (float)$memAvail) / (float)$memTotal) * 100;
            $ram_total = (float)$memTotal * 1024; // UCD-SNMP returns in KB
            $ram_used = ((float)$memTotal - (float)$memAvail) * 1024;
        } else if ($walkCallback) {
            $types = $walkCallback('.1.3.6.1.2.1.25.2.3.1.2');
            $units = $walkCallback('.1.3.6.1.2.1.25.2.3.1.4');
            $sizes = $walkCallback('.1.3.6.1.2.1.25.2.3.1.5');
            $useds = $walkCallback('.1.3.6.1.2.1.25.2.3.1.6');
            if ($types && $sizes && $useds) {
                foreach ($types as $idx => $type) {
                    if (strpos($type, '.1.3.6.1.2.1.25.2.1.2') !== false || strpos($type, '.1.3.6.1.2.1.25.2.1.3') !== false) {
                        $u = (float)($units[$idx] ?? 1);
                        $s = (float)$sizes[$idx];
                        $us = (float)$useds[$idx];
                        if ($s > 0) { 
                            $ram = ($us / $s) * 100; 
                            $ram_total = $s * $u;
                            $ram_used = $us * $u;
                            break; 
                        }
                    }
                }
            }
        }

        $disk = 0;
        $disk_total = null;
        $disk_used = null;
        $dskTotal = $getCallback('.1.3.6.1.4.1.2021.9.1.6.1');
        $dskUsed = $getCallback('.1.3.6.1.4.1.2021.9.1.8.1');
        if ($dskTotal > 0 && is_numeric($dskTotal) && is_numeric($dskUsed)) {
            $disk = ($dskUsed / $dskTotal) * 100;
            $disk_total = (float)$dskTotal * 1024; // UCD-SNMP returns in KB
            $disk_used = (float)$dskUsed * 1024;
        } else if ($walkCallback) {
            $types = $walkCallback('.1.3.6.1.2.1.25.2.3.1.2');
            $units = $walkCallback('.1.3.6.1.2.1.25.2.3.1.4');
            $sizes = $walkCallback('.1.3.6.1.2.1.25.2.3.1.5');
            $useds = $walkCallback('.1.3.6.1.2.1.25.2.3.1.6');
            if ($types && $sizes && $useds) {
                foreach ($types as $idx => $type) {
                    if (strpos($type, '.1.3.6.1.2.1.25.2.1.4') !== false) {
                        $u = (float)($units[$idx] ?? 1);
                        $s = (float)$sizes[$idx];
                        $us = (float)$useds[$idx];
                        if ($s > 0) { 
                            $disk = ($us / $s) * 100; 
                            $disk_total = $s * $u;
                            $disk_used = $us * $u;
                            break; 
                        }
                    }
                }
            }
        }

        return [
            'cpu' => round($cpu, 2), 
            'ram' => round($ram, 2), 
            'ram_total' => $ram_total,
            'ram_used' => $ram_used,
            'disk' => round($disk, 2), 
            'disk_total' => $disk_total,
            'disk_used' => $disk_used,
            'uptime' => $uptime
        ];
    } catch (Exception $e) { return null; }
}

function sanitizeSnmpValue($val)
{
    if (preg_match('/: (.*)$/', $val, $m)) { $val = $m[1]; }
    return trim($val, " \"'");
}

function parseSnmpTimeTicks($val)
{
    if (preg_match('/\((\d+)\)/', $val, $matches)) { return (int) $matches[1]; }
    return is_numeric($val) ? (int)$val : 0;
}