<?php
require_once __DIR__ . '/includes/config.php';

echo "--- CUSTOMERS (dg_users) ---\n";
$stmt = $pdo->query("SELECT name, email FROM dg_users");
while ($row = $stmt->fetch()) {
    echo "Name: {$row['name']} | Email: {$row['email']} | Pass: demo1234 (per SQL file)\n";
}

echo "\n--- RIDERS (dg_riders) ---\n";
$stmt = $pdo->query("SELECT name, email FROM dg_riders");
while ($row = $stmt->fetch()) {
    echo "Name: {$row['name']} | Email: {$row['email']} | Pass: (Check registration)\n";
}
?>
