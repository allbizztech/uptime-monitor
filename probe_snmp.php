<?php
require "config/db.php";

if (!function_exists('snmp2_get')) {
    die("SNMP extension not loaded.\n");
}

// Set global SNMP settings to simplify parsing
snmp_set_valuereturn(SNMP_VALUE_PLAIN);
snmp_set_oid_output_format(SNMP_OID_OUTPUT_NUMERIC);

$serverId = 13; // ecf.kehakiman.gov.my
$res = $conn->query("SELECT * FROM servers WHERE id = $serverId");
$server = $res->fetch_assoc();

if (!$server)
    die("Server not found.\n");

$host = $server['host'];
$community = $server['snmp_community'];
$timeout = 2000000; // 2s
$retries = 1;

echo "Testing SNMP on $host ($community)...\n";

$oids = [
    'System Uptime' => '.1.3.6.1.2.1.1.3.0',
    'CPU Idle (UCD)' => '.1.3.6.1.4.1.2021.11.11.0',
    'CPU Load (HostRes)' => '.1.3.6.1.2.1.25.3.3.1.2.1',
    'RAM Total (UCD)' => '.1.3.6.1.4.1.2021.4.5.0',
    'RAM Avail (UCD)' => '.1.3.6.1.4.1.2021.4.6.0',
    'RAM MemorySize (HostRes)' => '.1.3.6.1.2.1.25.2.2.0',
    'Storage Table (HostRes)' => '.1.3.6.1.2.1.25.2.3.1.3.1',
];

foreach ($oids as $name => $oid) {
    echo "  > Querying $name ($oid)... ";
    $val = @snmp2_get($host, $community, $oid, $timeout, $retries);
    if ($val === false) {
        echo "FAILED\n";
    }
    else {
        echo "SUCCESS: $val\n";
    }
}
