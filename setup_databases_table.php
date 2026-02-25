<?php
require 'config/db.php';

// Create databases table
// "databases" is a reserved keyword, using backticks
$sql = "CREATE TABLE IF NOT EXISTS `databases` (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    host VARCHAR(255) NOT NULL,
    username VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dbname VARCHAR(255) NOT NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'databases' created successfully\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}
?>