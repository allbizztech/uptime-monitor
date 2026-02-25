<?php
require 'config/db.php';

$sql = file_get_contents('sql/create_settings_table.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    echo "Settings table created/updated successfully.\n";
} else {
    echo "Error creating settings table: " . $conn->error . "\n";
}
