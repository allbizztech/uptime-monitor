<?php
require 'config/db.php';
// Enable HTTP check for Portal PKPMP (www.kehakiman.gov.my)
$conn->query("UPDATE servers SET http_enabled = 1, http_url = 'https://www.kehakiman.gov.my' WHERE host = 'www.kehakiman.gov.my'");
$conn->query("UPDATE servers SET http_enabled = 1, http_url = 'http://www.intanbk.intan.my' WHERE host = 'www.intanbk.intan.my'");
echo "HTTP Check enabled for Kehakiman and IntanBK.\n";
