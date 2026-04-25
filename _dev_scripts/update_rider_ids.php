<?php
require_once __DIR__ . '/includes/config.php';

$queries = [
    "ALTER TABLE dg_riders 
        ADD COLUMN IF NOT EXISTS pan_number VARCHAR(20),
        ADD COLUMN IF NOT EXISTS aadhar_number VARCHAR(20),
        ADD COLUMN IF NOT EXISTS voter_id VARCHAR(50)"
];

foreach ($queries as $q) {
    try {
        $pdo->exec($q);
        echo "Executed: " . $q . "\n";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
echo "Schema updated for ID documents.";
