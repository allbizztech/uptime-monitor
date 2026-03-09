<?php
require "config/db.php";
$res = $conn->query("SELECT * FROM server_metrics ORDER BY id DESC LIMIT 10");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
