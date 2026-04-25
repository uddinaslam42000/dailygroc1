<?php
require 'includes/config.php';
$stmt = $pdo->query("DESCRIBE dg_settings");
print_r($stmt->fetchAll());
