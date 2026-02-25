<?php
require "config/db.php";

try {
    // Add role column
    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') NOT NULL DEFAULT 'user'");
    echo "Added 'role' column.\n";
} catch (Exception $e) {
    echo "Role column likely exists or error: " . $e->getMessage() . "\n";
}

try {
    // Add permissions column
    $conn->query("ALTER TABLE users ADD COLUMN permissions TEXT DEFAULT NULL");
    echo "Added 'permissions' column.\n";
} catch (Exception $e) {
    echo "Permissions column likely exists or error: " . $e->getMessage() . "\n";
}

// Set first user to admin
$conn->query("UPDATE users SET role='admin' LIMIT 1");
echo "Set first user to 'admin'.\n";

echo "Database update complete.\n";
?>