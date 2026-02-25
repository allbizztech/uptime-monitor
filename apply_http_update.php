<?php
require 'config/db.php';

$sql = file_get_contents('sql/update_http_check.sql');
$commands = explode(';', $sql);

foreach ($commands as $cmd) {
    $cmd = trim($cmd);
    if (!empty($cmd)) {
        if ($conn->query($cmd) === TRUE) {
            echo "Success: $cmd\n";
        } else {
            echo "Error: " . $conn->error . "\n";
        }
    }
}
echo "Database update complete.\n";
