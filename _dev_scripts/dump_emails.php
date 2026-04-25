<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "celerita_dailygroc";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    
    echo "--- CUSTOMERS ---\n";
    $stmt = $pdo->query("SELECT email, phone FROM dg_users");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "Email: {$row['email']} | Phone: {$row['phone']}\n";
    }

    echo "\n--- RIDERS ---\n";
    $stmt = $pdo->query("SELECT email, phone FROM dg_riders");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "Email: {$row['email']} | Phone: {$row['phone']}\n";
    }
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
