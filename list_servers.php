<?php
require "config/db.php";
$res = $conn->query("SELECT id, name, host, snmp_enabled, snmp_version, snmp_community FROM servers");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
