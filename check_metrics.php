<?php
require 'config/db.php';
$sql = "SELECT * FROM server_metrics ORDER BY id DESC LIMIT 5";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "No metrics found yet.\n";
}
