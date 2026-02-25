<?php
require 'config/db.php';
$name = 'Portal PKPMP';
$stmt = $conn->prepare("SELECT id, name, host, snmp_enabled, snmp_version FROM servers WHERE name LIKE ?");
$search = "%$name%";
$stmt->bind_param("s", $search);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
