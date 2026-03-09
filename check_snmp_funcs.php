<?php
$funcs = get_defined_functions();
$snmpFuncs = array_filter($funcs['internal'], function ($f) {
    return strpos($f, 'snmp') !== false;
});
print_r($snmpFuncs);
echo "SNMP Version: " . (defined('SNMP_VERSION_2c') ? 'Defined' : 'Not Defined') . "\n";
