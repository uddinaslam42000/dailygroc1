<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "dailygroc";

try {
    $pdo = new PDO("mysql:host=$servername", $username, $password);
    echo "Successfully connected to MySQL server!\n";
    
    $stmt = $pdo->query("SHOW DATABASES LIKE '$database'");
    if ($stmt->fetch()) {
        echo "Database '$database' exists.\n";
    } else {
        echo "Database '$database' does NOT exist. You may need to create it and import database.sql.\n";
    }
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
    echo "Please ensure XAMPP/WAMP/MAMP is running with MySQL enabled.\n";
}
?>
