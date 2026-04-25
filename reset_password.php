<?php
$pageTitle = 'Reset Password';
require_once __DIR__ . '/includes/config.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

if (empty($token)) {
    header('Location: /index.php');
    exit;
}

// Verify token
$stmt = $pdo->prepare("SELECT id FROM dg_users WHERE reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    $error = "This password reset link is invalid or has expired. Please request a new one.";
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("UPDATE dg_users SET password_hash = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?")
            ->execute([$hash, $user['id']]);
        $success = "Your password has been reset successfully! Redirecting to login...";
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container container-dashboard anim-up" style="max-width: 500px; margin-top: 60px;">
    <div class="identity-card-modern" style="padding: 40px; text-align: center;">
        <div style="font-size: 3rem; margin-bottom: 20px;">🔐</div>
        <h1>Reset Password</h1>
        <p style="color: var(--text-muted); margin-bottom: 32px;">Please enter a new secure password for your account.</p>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; font-size: 0.9rem;">
                <?= $error ?>
                <?php if (!$user): ?>
                    <br><a href="/auth.php?view=forgot" style="color: #ef4444; text-decoration: underline; display: block; margin-top: 8px;">Request a new link</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; font-size: 0.9rem;">
                <?= $success ?>
            </div>
            <script>setTimeout(() => window.location.href = '/auth.php?view=login', 2500);</script>
        <?php elseif ($user): ?>
            <form method="POST" style="text-align: left;">
                <div class="premium-input-group" style="margin-bottom: 20px;">
                    <label>New Password</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" placeholder="at least 8 characters" required minlength="8">
                    </div>
                </div>
                <div class="premium-input-group" style="margin-bottom: 32px;">
                    <label>Confirm New Password</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="confirm_password" placeholder="repeat your password" required minlength="8">
                    </div>
                </div>
                <button type="submit" class="btn-personal-info" style="width: 100%; border-radius: 14px;">Update Password</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
