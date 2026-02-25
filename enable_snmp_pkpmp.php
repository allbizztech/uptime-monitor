<?php
require 'config/db.php';
$stmt = $conn->prepare("UPDATE servers SET snmp_enabled = 1 WHERE name = 'Portal PKPMP'");
if ($stmt->execute()) {
    echo "Updated Portal PKPMP: SNMP Enabled.\n";
} else {
    echo "Error updating: " . $stmt->error . "\n";
}
