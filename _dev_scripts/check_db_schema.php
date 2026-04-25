<?php
require_once __DIR__ . '/includes/config.php';

echo "--- dg_users columns ---\n";
$stmt = $pdo->query("SHOW COLUMNS FROM dg_users");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Field: {$row['Field']}\n";
}

echo "\n--- dg_riders columns ---\n";
$stmt = $pdo->query("SHOW COLUMNS FROM dg_riders");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "Field: {$row['Field']}\n";
}
