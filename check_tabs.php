<?php
require 'config/db.php';
$tabs = array('databases', 'switches', 'aps', 'storages', 'cameras');
foreach ($tabs as $t) {
    echo "\nTable $t:\n";
    $res = $conn->query("DESCRIBE `$t` ");
    if (!$res) {
        echo "Error: Table $t does not exist.\n";
        continue;
    }
    while ($row = $res->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
}
