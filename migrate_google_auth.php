<?php
require "config/db.php";

echo "Starting migration...\n";

// Add email, google_id, and status to users table
$queries = [
    "ALTER TABLE users ADD COLUMN email VARCHAR(100) UNIQUE AFTER username",
    "ALTER TABLE users ADD COLUMN google_id VARCHAR(100) NULL DEFAULT NULL AFTER email",
    "ALTER TABLE users ADD COLUMN status ENUM('pending', 'active') NOT NULL DEFAULT 'active' AFTER permissions",
    // Update existing users to active
    "UPDATE users SET status = 'active'",
    // Set status default for future signups to pending
    "ALTER TABLE users MODIFY COLUMN status ENUM('pending', 'active') NOT NULL DEFAULT 'pending'",
    // Add Google settings
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('google_auth_enabled', '0')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('google_client_id', '')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('google_client_secret', '')"
];

foreach ($queries as $query) {
    echo "Executing: $query\n";
    if ($conn->query($query)) {
        echo "Success.\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}

echo "Migration completed.\n";
