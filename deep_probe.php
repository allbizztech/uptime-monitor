<?php
if (!function_exists('snmp2_get'))
    die("SNMP not loaded.\n");

snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
snmp_set_oid_output_format(SNMP_OID_OUTPUT_NUMERIC);

$host = '10.19.30.14';
$community = 'zabbix';

echo "Deep Probe on $host...\n";

echo "\n--- CPU Loads (.1.3.6.1.2.1.25.3.3.1.2) ---\n";
$loads = @snmp2_walk($host, $community, '.1.3.6.1.2.1.25.3.3.1.2');
print_r($loads);

echo "\n--- Storage Types (.1.3.6.1.2.1.25.2.3.1.2) ---\n";
$types = @snmp2_walk($host, $community, '.1.3.6.1.2.1.25.2.3.1.2');
$descrs = @snmp2_walk($host, $community, '.1.3.6.1.2.1.25.2.3.1.3');
$sizes = @snmp2_walk($host, $community, '.1.3.6.1.2.1.25.2.3.1.5');
$useds = @snmp2_walk($host, $community, '.1.3.6.1.2.1.25.2.3.1.6');

if ($types) {
    foreach ($types as $idx => $type) {
        echo "Index $idx: Type=$type, Descr=" . ($descrs[$idx] ?? 'N/A') . ", Size=" . ($sizes[$idx] ?? 'N/A') . ", Used=" . ($useds[$idx] ?? 'N/A') . "\n";
    }
}
