<?php
require 'includes/config.php';
$stmt = $pdo->prepare("UPDATE dg_users SET email = ? WHERE name LIKE ?");
$stmt->execute(['uddinaslam420@gmail.com', '%Aslam%']);
echo "Updated " . $stmt->rowCount() . " rows\n";
