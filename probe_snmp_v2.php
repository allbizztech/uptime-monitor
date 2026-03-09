<?php
if (!function_exists('snmp2_get')) {
    die("SNMP extension not loaded.\n");
}

// Correct function names
snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
snmp_set_oid_output_format(SNMP_OID_OUTPUT_NUMERIC);

$targets = [
    ['host' => 'demo.pysnmp.com', 'community' => 'public'],
    ['host' => 'ecf.kehakiman.gov.my', 'community' => 'public'],
];

$oids = [
    'System Uptime' => '.1.3.6.1.2.1.1.3.0',
    'CPU Idle (UCD)' => '.1.3.6.1.4.1.2021.11.11.0',
    'CPU Load (HostRes)' => '.1.3.6.1.2.1.25.3.3.1.2.1',
    'RAM Total (UCD)' => '.1.3.6.1.4.1.2021.4.5.0',
    'RAM Avail (UCD)' => '.1.3.6.1.4.1.2021.4.6.0',
    'RAM MemorySize (HostRes)' => '.1.3.6.1.2.1.25.2.2.0',
];

foreach ($targets as $t) {
    $host = $t['host'];
    $community = $t['community'];
    echo "Testing SNMP on $host ($community)...\n";

    foreach ($oids as $name => $oid) {
        $val = @snmp2_get($host, $community, $oid, 1000000, 1);
        if ($val === false) {
            echo "  [FAIL] $name ($oid)\n";
        }
        else {
            echo "  [SUCCESS] $name ($oid): $val\n";
        }
    }
}
