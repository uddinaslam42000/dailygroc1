<?php
require_once __DIR__ . '/includes/config.php';

echo "--- Resetting Rider Password ---\n";
$new_pass = password_hash('rider123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE dg_riders SET password = ? WHERE email = 'rider@example.com'");
$stmt->execute([$new_pass]);
echo "Rider 'rider@example.com' password set to: rider123\n";

echo "\n--- Admin Account ---\n";
$stmt = $pdo->query("SELECT id, name, email FROM dg_users WHERE role = 'admin'");
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {
    echo "Existing Admin: {$admin['email']}\n";
    $new_admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE dg_users SET password_hash = ? WHERE id = ?")->execute([$new_admin_pass, $admin['id']]);
    echo "Admin password set to: admin123\n";
} else {
    echo "No admin found. Creating one...\n";
    $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO dg_users (name, email, password_hash, role) VALUES ('Admin', 'admin@example.com', ?, 'admin')")
        ->execute([$admin_pass]);
    echo "Created Admin: admin@example.com | Pass: admin123\n";
}
