<?php
require_once __DIR__ . '/includes/config.php';

try {
    // Add google_id and oauth_provider columns to dg_users
    $pdo->exec("ALTER TABLE `dg_users` ADD COLUMN `google_id` VARCHAR(255) DEFAULT NULL UNIQUE AFTER `id` ");
    echo "Database updated successfully: google_id column added to dg_users.";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Database already updated: google_id column exists.";
    } else {
        echo "Error updating database: " . $e->getMessage();
    }
}
?>
