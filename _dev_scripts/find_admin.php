<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "celerita_dailygroc";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$database", $username, $password);
    
    echo "--- ADMINS ---\n";
    // Usually admin table is dg_admins or similar. Let's check if it exists.
    $stmt = $pdo->query("SHOW TABLES LIKE 'dg_admin%'");
    $table = $stmt->fetchColumn();
    
    if (!$table) {
        // Check if admins are in dg_users with a role
        $stmt = $pdo->query("DESCRIBE dg_users");
        $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('role', $cols) || in_array('is_admin', $cols)) {
            $stmt = $pdo->query("SELECT name, email FROM dg_users WHERE role = 'admin' OR is_admin = 1");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "Name: {$row['name']} | Email: {$row['email']}\n";
            }
        } else {
            // Check for a dedicated admins table
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $t) {
                if (strpos($t, 'admin') !== false) {
                    $stmt2 = $pdo->query("SELECT * FROM $t");
                    while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
                        print_r($row);
                    }
                }
            }
        }
    } else {
        $stmt = $pdo->query("SELECT * FROM $table");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            print_r($row);
        }
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
