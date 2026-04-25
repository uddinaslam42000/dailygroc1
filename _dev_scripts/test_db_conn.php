<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$database = "celerita_dailygroc";

try {
    $conn = new mysqli($servername, $username, $password, $database);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    echo "Connected successfully to mysqli\n";
    $conn->close();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    echo "Connected successfully to PDO\n";
} catch (PDOException $e) {
    echo "PDO Error: " . $e->getMessage() . "\n";
}
?>
