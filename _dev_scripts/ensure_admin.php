<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "celerita_dailygroc";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    
    echo "--- ADMIN SEARCH ---\n";
    $stmt = $pdo->query("SELECT * FROM dg_users WHERE role = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($admins)) {
        echo "No admin found. Creating one...\n";
        // Check if role column exists
        $stmt = $pdo->query("DESCRIBE dg_users");
        $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('role', $cols)) {
            echo "Adding role column...\n";
            $pdo->query("ALTER TABLE dg_users ADD COLUMN role varchar(20) DEFAULT 'user' AFTER email");
        }
        
        $email = "admin@example.com";
        $pass = "admin123";
        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Update existing admin@example.com or insert new
        $stmt = $pdo->prepare("SELECT id FROM dg_users WHERE email = ?");
        $stmt->execute([$email]);
        if ($row = $stmt->fetch()) {
            $pdo->prepare("UPDATE dg_users SET role = 'admin', password_hash = ? WHERE id = ?")
                ->execute([$hash, $row['id']]);
        } else {
            $pdo->prepare("INSERT INTO dg_users (name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)")
                ->execute(['Admin', $email, $hash, '0000000000', 'admin']);
        }
        echo "Admin created! Login: $email | Pass: $pass\n";
    } else {
        foreach ($admins as $a) {
            echo "Name: {$a['name']} | Email: {$a['email']} | Pass: demo1234 (likely)\n";
        }
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
