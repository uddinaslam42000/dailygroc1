<?php
require 'includes/config.php';
try {
    $users = $pdo->query("SELECT id, email, role FROM dg_users")->fetchAll();
    print_r($users);
    $riders = $pdo->query("SELECT id, name FROM dg_riders")->fetchAll();
    print_r($riders);
} catch (Exception $e) {
    echo $e->getMessage();
}
