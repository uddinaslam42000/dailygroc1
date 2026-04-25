<?php
// Simple test script to verify PHP is running and check permissions/database

// 1. Basic PHP check
echo "<h1>Daily Groc Server Test</h1>";
echo "<p>✅ PHP is working correctly.</p>";

// 2. File Permission Checks
$configFile = __DIR__ . '/includes/config.php';
echo "<h2>Permission Checks</h2>";

if (file_exists($configFile)) {
    echo "<p>✅ config.php found.</p>";
    $perms = fileperms($configFile);
    $octalPerms = substr(sprintf('%o', $perms), -4);
    echo "<p>Current config.php permissions: <strong>$octalPerms</strong></p>";
    if ($octalPerms == '0644') {
        echo "<p style='color:green;'>✅ Permissions are 644 (Perfect!)</p>";
    } else {
        echo "<p style='color:red;'>❌ Permissions are $octalPerms. They must be changed to 644 via cPanel/DirectAdmin.</p>";
    }
} else {
    echo "<p style='color:red;'>❌ /includes/config.php not found. Did you upload the includes folder?</p>";
}

// 3. Database Connection Check
echo "<h2>Database Connection Test</h2>";
try {
    $servername = "localhost";
    $username   = "celerita_dailygroc";
    $password   = "Aslam420001234567890";
    $database   = "celerita_dailygroc";
    
    $pdo = new PDO("mysql:host=$servername;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color:green;'>✅ Database connected successfully! Credentials are correct.</p>";
    
    // Check if tables exist
    $tables = $pdo->query("SHOW TABLES")->fetchAll();
    if (count($tables) > 0) {
        echo "<p style='color:green;'>✅ Tables found! Database import was successful.</p>";
    } else {
        echo "<p style='color:orange;'>⚠️ Connected to database, but no tables found. Don't forget to import database.sql via phpMyAdmin.</p>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ Database connection failed: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
