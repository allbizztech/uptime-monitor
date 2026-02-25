<?php
require 'config/db.php';

$sqlFile = 'sql/updates_snmp.sql';
$sql = file_get_contents($sqlFile);

// Split multiple queries
$queries = explode(';', $sql);

foreach ($queries as $query) {
    $query = trim($query);
    if (!empty($query)) {
        if ($conn->query($query) === TRUE) {
            echo "Query executed successfully: " . substr($query, 0, 50) . "...\n";
        } else {
            echo "Error executing query: " . $conn->error . "\nFull Query: " . $query . "\n";
        }
    }
}
echo "Database update process completed.\n";
