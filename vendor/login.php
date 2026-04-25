<?php
require_once __DIR__ . '/../includes/config.php';

if (isset($_SESSION['vendor'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM dg_vendors WHERE email = ?");
        $stmt->execute([$email]);
        $vendor = $stmt->fetch();

        if ($vendor && password_verify($password, $vendor['password_hash'])) {
            if ($vendor['status'] !== 'approved') {
                $error = "Your account is " . $vendor['status'] . ". Please contact admin.";
            } else {
                // Successful Login
                $session_token = bin2hex(random_bytes(32));
                $pdo->prepare("UPDATE dg_vendors SET session_token = ? WHERE id = ?")->execute([$session_token, $vendor['id']]);
                
                unset($vendor['password_hash']);
                $vendor['session_token'] = $session_token;
                $_SESSION['vendor'] = $vendor;

                if ($remember) {
                    setcookie('dg_vendor_email', $email, time() + (86400 * 365), "/");
                    setcookie('dg_vendor_token', $session_token, time() + (86400 * 365), "/");
                }

                header('Location: index.php');
                exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Login | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #3498db; --secondary: #2980b9; --dark: #1a1a1a; --light: #ffffff; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
        body { background: linear-gradient(135deg, #1a1a1a 0%, #2c3e50 100%); color: var(--light); height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .login-card { width: 100%; max-width: 400px; background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border-radius: 24px; padding: 40px; border: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-size: 2rem; background: linear-gradient(to right, #3498db, #5dade2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; margin-bottom: 8px; color: rgba(255, 255, 255, 0.8); }
        .input-group input { width: 100%; padding: 12px 16px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; color: var(--light); outline: none; }
        .btn { width: 100%; padding: 14px; border-radius: 12px; border: none; cursor: pointer; font-weight: 600; transition: 0.3s; background: var(--primary); color: var(--light); }
        .btn:hover { background: var(--secondary); transform: translateY(-2px); }
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-size: 0.9rem; background: rgba(231, 76, 60, 0.2); border: 1px solid #e74c3c; color: #e74c3c; }
        .footer-links { text-align: center; margin-top: 20px; color: rgba(255,255,255,0.6); }
        .footer-links a { color: var(--primary); text-decoration: none; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="header">
        <h1>Vendor Login</h1>
        <p>Access your store dashboard</p>
    </div>

    <?php if ($error): ?><div class="alert"><?= $error ?></div><?php endif; ?>

    <form action="" method="POST">
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="vendor@example.com">
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <input type="checkbox" name="remember" id="remember">
            <label for="remember" style="margin: 0; font-size: 0.9rem;">Remember me</label>
        </div>
        <button type="submit" class="btn">Login to Shop</button>
    </form>
    <div class="footer-links">
        Don't have a shop? <a href="register.php">Register now</a>
    </div>
</div>
</body>
</html>
