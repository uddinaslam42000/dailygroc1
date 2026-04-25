<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$database = "celerita_dailygroc";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    
    echo "--- TABLES ---\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        echo "$t\n";
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
