<?php
require 'includes/config.php';
$stmt = $pdo->query("SELECT name, email, phone FROM dg_users WHERE name LIKE '%Aslam%'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
