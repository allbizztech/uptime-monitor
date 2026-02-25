<?php
require "config/db.php";
$res = $conn->query("DESCRIBE users");
while ($row = $res->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . " - " . $row['Null'] . " - " . $row['Key'] . " - " . $row['Default'] . "\n";
}
echo "\nSettings:\n";
$res = $conn->query("SELECT * FROM settings");
while ($row = $res->fetch_assoc()) {
    echo $row['setting_key'] . " = " . $row['setting_value'] . "\n";
}
