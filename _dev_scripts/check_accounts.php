<?php
require_once __DIR__ . '/includes/config.php';

echo "--- Riders ---\n";
$stmt = $pdo->query("SELECT id, name, email, status FROM dg_riders");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Name: {$row['name']} | Email: {$row['email']} | Status: {$row['status']}\n";
}

echo "\n--- Admins ---\n";
$stmt = $pdo->query("SELECT id, name, email FROM dg_users WHERE role = 'admin'");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Name: {$row['name']} | Email: {$row['email']}\n";
}
