<?php
require 'config/db.php';
$tables = ['fingerprints', 'servers'];
foreach ($tables as $table) {
    echo "Table: $table\n";
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo sprintf("%-25s %-20s %-10s %-10s %-20s\n", $row['Field'], $row['Type'], $row['Null'], $row['Key'], $row['Default']);
        }
    } else {
        echo "Error: Could not DESCRIBE $table\n";
    }
    echo "\n";
}
