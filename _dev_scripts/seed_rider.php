<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$databases = ["celerita_dailygroc", "dailygroc"];

$email = "rider@example.com";
$pass = "rider123";
$hash = password_hash($pass, PASSWORD_BCRYPT);

foreach ($databases as $db) {
    try {
        $pdo = new PDO("mysql:host=$servername;dbname=$db", $username, $password);
        $stmt = $pdo->prepare("INSERT IGNORE INTO dg_riders (name, email, phone, password_hash, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Demo Rider', $email, '9876543210', $hash, 'approved']);
        echo "✅ Demo rider added to $db\n";
    } catch (PDOException $e) {
        echo "❌ Error for $db: " . $e->getMessage() . "\n";
    }
}
?>
