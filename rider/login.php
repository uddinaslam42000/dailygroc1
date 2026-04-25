<?php
require_once __DIR__ . '/../includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE email = ?");
        $stmt->execute([$email]);
        $rider = $stmt->fetch();

        if ($rider && password_verify($password, $rider['password'])) {
            if ($rider['status'] === 'approved') {
                // Single Device Login Token
                $token = bin2hex(random_bytes(32));
                $pdo->prepare("UPDATE dg_riders SET session_token = ? WHERE id = ?")->execute([$token, $rider['id']]);
                $rider['session_token'] = $token;
                
                $_SESSION['rider'] = $rider;
                
                if (isset($_POST['remember'])) {
                    setcookie('dg_rider_email', $email, time() + (86400 * 365), "/");
                    setcookie('dg_rider_token', $token, time() + (86400 * 365), "/");
                }
                
                header('Location: index.php');
                exit;
            } elseif ($rider['status'] === 'pending') {
                $error = "Your account is pending approval by admin.";
            } elseif ($rider['status'] === 'rejected') {
                $error = "Your application was rejected. Please contact support.";
            } else {
                $error = "Your account is deactivated.";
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
    <title>Rider Login | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2ecc71;
            --secondary: #27ae60;
            --dark: #1a1a1a;
            --light: #ffffff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--dark);
            color: var(--light);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1580674285054-bed31e145f59?q=80&w=2000') center/cover;
        }

        .login-card {
            width: 100%;
            max-width: 450px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 5px;
            color: var(--primary);
        }

        .header p {
            color: rgba(255, 255, 255, 0.6);
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: rgba(255, 255, 255, 0.8);
        }

        .input-group input {
            width: 100%;
            padding: 14px 18px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--light);
            outline: none;
            transition: 0.3s;
        }

        .input-group input:focus {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.1);
        }

        .btn {
            width: 100%;
            padding: 14px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            background: var(--primary);
            color: var(--dark);
            margin-top: 10px;
            transition: 0.3s;
        }

        .btn:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .alert {
            padding: 12px;
            border-radius: 10px;
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid #e74c3c;
            color: #e74c3c;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
        }

        .footer-links {
            text-align: center;
            margin-top: 25px;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.9rem;
        }

        .footer-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="header">
        <h1>Rider Portal</h1>
        <p>Login to start delivering</p>
    </div>

    <?php if ($error): ?>
        <div class="alert"><?php echo $error; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="input-group">
            <label>Email Address</label>
            <input type="email" name="email" required placeholder="name@example.com">
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <input type="checkbox" name="remember" id="remember" style="width: 18px; height: 18px; cursor: pointer;">
            <label for="remember" style="margin: 0; font-size: 0.9rem; cursor: pointer;">Remember me</label>
        </div>
        <button type="submit" class="btn">Login Now</button>
    </form>

    <div class="footer-links">
        Don't have an account? <br>
        <a href="register.php">Apply as a Rider</a>
    </div>
</div>

</body>
</html>
