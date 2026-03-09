<?php
if (!function_exists('snmp2_get')) {
    die("SNMP extension not loaded in PHP.\n");
}

$host = 'demo.pysnmp.com';
$community = 'public';
$oid = '.1.3.6.1.2.1.1.1.0'; // sysDescr

echo "Testing SNMP v2c on $host...\n";
$val = @snmp2_get($host, $community, $oid, 1000000, 1);

if ($val === false) {
    echo "SNMP Get failed for $oid\n";
}
else {
    echo "SNMP Get successful: $val\n";
}
