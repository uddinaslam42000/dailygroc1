<?php
require 'includes/config.php';
$user = $pdo->query("SELECT * FROM dg_users WHERE email = 'test@example.com' LIMIT 1")->fetch();

if (!$user) {
    $pdo->prepare("INSERT INTO dg_users (name, email, phone, role, password_hash) VALUES (?, ?, ?, ?, ?)")
        ->execute(['Test User', 'test@example.com', '1234567890', 'customer', password_hash('password', PASSWORD_DEFAULT)]);
    $user = $pdo->query("SELECT * FROM dg_users WHERE email = 'test@example.com' LIMIT 1")->fetch();
}


$_SESSION['user'] = $user;
header('Location: /index.php');
echo "Logged in as {$user['email']}";
