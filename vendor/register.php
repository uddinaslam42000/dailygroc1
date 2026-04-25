<?php
require_once __DIR__ . '/../includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $shop_name = $_POST['shop_name'] ?? '';
    $shop_address = $_POST['shop_address'] ?? '';

    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($shop_name)) {
        $error = "Please fill all required fields.";
    } else {
        try {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            
            $stmt = $pdo->prepare("INSERT INTO dg_vendors (name, email, phone, password_hash, shop_name, shop_address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $password_hash, $shop_name, $shop_address]);
            
            $vendor_id = $pdo->lastInsertId();

            // Handle Shop Logo Upload
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/vendor_logos/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                $filename = 'logo_' . $vendor_id . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $filename);
                
                $pdo->prepare("UPDATE dg_vendors SET shop_logo = ? WHERE id = ?")->execute([$filename, $vendor_id]);
            }

            $success = "Registration successful! Your shop is pending admin approval.";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Email or Phone already registered.";
            } else {
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Registration | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #3498db; --secondary: #2980b9; --dark: #1a1a1a; --light: #ffffff; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
        body { background: linear-gradient(135deg, #1a1a1a 0%, #2c3e50 100%); color: var(--light); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .container { width: 100%; max-width: 700px; background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border-radius: 24px; padding: 40px; border: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-size: 2.2rem; background: linear-gradient(to right, #3498db, #5dade2); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; margin-bottom: 8px; color: rgba(255, 255, 255, 0.8); }
        .input-group input, .input-group textarea { width: 100%; padding: 12px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; color: var(--light); outline: none; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn { width: 100%; padding: 14px; border-radius: 12px; border: none; cursor: pointer; font-weight: 600; transition: 0.3s; background: var(--primary); color: var(--light); }
        .btn:hover { background: var(--secondary); transform: translateY(-2px); }
        .alert { padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center; }
        .alert-error { background: rgba(231, 76, 60, 0.2); border: 1px solid #e74c3c; color: #e74c3c; }
        .alert-success { background: rgba(46, 204, 113, 0.2); border: 1px solid #2ecc71; color: #2ecc71; }
        .footer-link { text-align: center; margin-top: 20px; color: rgba(255,255,255,0.6); }
        .footer-link a { color: var(--primary); text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Vendor Registration</h1>
        <p>Start selling your groceries on Daily Groc</p>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div>
    <?php else: ?>
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="grid">
            <div class="input-group">
                <label>Full Name *</label>
                <input type="text" name="name" required placeholder="John Doe">
            </div>
            <div class="input-group">
                <label>Shop Name *</label>
                <input type="text" name="shop_name" required placeholder="Fresh Mart">
            </div>
        </div>
        <div class="grid">
            <div class="input-group">
                <label>Email Address *</label>
                <input type="email" name="email" required placeholder="vendor@example.com">
            </div>
            <div class="input-group">
                <label>Phone Number *</label>
                <input type="tel" name="phone" required placeholder="+91 00000 00000">
            </div>
        </div>
        <div class="input-group">
            <label>Password *</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        <div class="input-group">
            <label>Shop Address</label>
            <textarea name="shop_address" rows="3" placeholder="Full address of your shop..."></textarea>
        </div>
        <div class="input-group">
            <label>Shop Logo (Optional)</label>
            <input type="file" name="logo" accept="image/*">
        </div>
        <button type="submit" class="btn">Register My Shop</button>
    </form>
    <div class="footer-link">
        Already have a shop? <a href="login.php">Login here</a>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
