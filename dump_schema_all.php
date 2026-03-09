<?php
require 'config/db.php';
$tables = ['fingerprints', 'servers', 'databases', 'switches', 'aps', 'storages', 'cameras'];
$out = "";
foreach ($tables as $table) {
    $out .= "Table: $table\n";
    $result = $conn->query("DESCRIBE `$table`");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $out .= sprintf("%-25s %-20s %-10s %-10s %-20s\n", $row['Field'], $row['Type'], $row['Null'], $row['Key'], $row['Default']);
        }
    } else {
        $out .= "Error: Could not DESCRIBE $table\n";
    }
    $out .= "\n";
}
file_put_contents('schema_dump_all.txt', $out);
echo "Dumped to schema_dump_all.txt\n";
