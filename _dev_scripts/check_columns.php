<?php
require_once __DIR__ . '/../includes/config.php';
$stmt = $pdo->query("SHOW COLUMNS FROM dg_users");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    echo $row['Field'] . "\n";
}
