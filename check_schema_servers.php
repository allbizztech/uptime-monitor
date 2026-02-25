<?php
require 'config/db.php';
$result = $conn->query("DESCRIBE servers");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}
