<?php
require_once __DIR__ . '/../includes/config.php';

if (isset($_SESSION['admin_user']) && ($_SESSION['admin_user']['role'] ?? '') === 'admin') {
    header('Location: /admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE email = ? AND role = 'admin'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_user'] = $admin;
        // Keep admin logged in for 10 years
        setcookie('dg_admin_email', $admin['email'], time() + (86400 * 365 * 10), "/");
        header('Location: /admin/dashboard.php');
        exit;
    } else {
        $error = 'Invalid admin credentials or access denied.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Daily Groc</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logo.png">
    <link rel="shortcut icon" href="<?= BASE_URL ?>images/logo.png" type="image/x-icon">
    <style>
        body { background: #f3f4f6; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        .logo { font-size: 2rem; font-weight: 800; color: var(--primary); margin-bottom: 24px; display: block; }
        .login-card h2 { margin-bottom: 8px; font-weight: 700; }
        .login-card p { color: #6b7280; margin-bottom: 32px; font-size: 0.9rem; }
        .form-group { text-align: left; margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 8px; color: #374151; }
        .form-group input { width: 100%; padding: 12px 16px; border-radius: 10px; border: 1px solid #d1d5db; font-size: 1rem; }
        .form-group input:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }
        .error-msg { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="login-card">
        <a href="/" class="logo" style="text-decoration:none;">
            <img src="<?= BASE_URL ?>images/logo.png" alt="Daily Groc Logo" style="height: 60px; width: auto; object-fit: contain;">
        </a>
        <h2>Admin Console</h2>
        <p>Enter your credentials to manage the store</p>

        <?php if ($error): ?>
            <div class="error-msg"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="admin@dailygroc.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:10px;">SIGN IN</button>
        </form>
    </div>
</body>
</html>
