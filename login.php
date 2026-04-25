<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/mailer.php';

// Handle AJAX POST requests (remain backwards compatible)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $action = $_POST['action'] ?? '';

        if ($action === 'login') {
            $identifier = $_POST['email'] ?? ''; // Can be email or phone
            $password   = $_POST['password'] ?? '';
            $remember   = isset($_POST['remember']) && $_POST['remember'] === 'true';

            $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE email = ? OR phone = ?");
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if (($user['is_verified'] ?? 0) == 0) {
                    $pdo->prepare("UPDATE dg_users SET is_verified = 1 WHERE id = ?")->execute([$user['id']]);
                    $user['is_verified'] = 1;
                }
                unset($user['password_hash']);
                $token = bin2hex(random_bytes(32));
                $pdo->prepare("UPDATE dg_users SET session_token = ? WHERE id = ?")->execute([$token, $user['id']]);
                $user['session_token'] = $token;
                $_SESSION['user'] = $user;
                if ($remember) {
                    setcookie('dg_user_email', $user['email'], time() + (86400 * 365), "/");
                    setcookie('dg_remember_token', $token, time() + (86400 * 365), "/");
                }
                echo json_encode(['success' => true, 'user' => $user]);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Invalid credentials. Please try again.']);
            }
        } elseif ($action === 'signup') {
            $name     = $_POST['name'] ?? '';
            $email    = $_POST['email'] ?? '';
            $phone    = $_POST['phone'] ?? '';
            $password = $_POST['password'] ?? '';
            $ref_code = strtoupper($_POST['referral_code'] ?? '');

            if (strlen($password) < 1) {
                echo json_encode(['success' => false, 'msg' => 'Please enter a password.']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT id FROM dg_users WHERE email = ? OR phone = ?");
            $stmt->execute([$email, $phone]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'msg' => 'Email or Phone already registered.']);
                exit;
            }

            $referred_by = null;
            if (!empty($ref_code)) {
                $stmt = $pdo->prepare("SELECT id FROM dg_users WHERE referral_code = ?");
                $stmt->execute([$ref_code]);
                $referred_by = $stmt->fetchColumn() ?: null;
            }

            $profile_photo = null;
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $filename = $_FILES['profile_photo']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if (in_array($ext, $allowed)) {
                    $upload_dir = __DIR__ . '/uploads/profiles/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                    $new_filename = uniqid('profile_') . '.' . $ext;
                    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_dir . $new_filename)) {
                        $profile_photo = '/uploads/profiles/' . $new_filename;
                    }
                }
            }

            $token = bin2hex(random_bytes(32));
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $new_ref_code = 'DG' . strtoupper(substr(uniqid(), -6));
            $otp = sprintf("%06d", mt_rand(1, 999999));
            $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

            $stmt = $pdo->prepare("INSERT INTO dg_users (name, email, password_hash, phone, profile_photo, session_token, referral_code, referred_by, otp_code, otp_expiry, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([$name, $email, $hash, $phone, $profile_photo, $token, $new_ref_code, $referred_by, $otp, $expiry]);
            $userId = $pdo->lastInsertId();
            
            $mailSent = sendOTPEmail($email, $otp);
            $msg = $mailSent ? 'OTP sent to your email!' : 'Account created! Please check your spam folder or resend OTP.';
            
            echo json_encode([
                'success' => true, 'msg' => $msg, 'goto' => 'verify', 'email' => $email, 'user_id' => $userId
            ]);
        } elseif ($action === 'verify_otp') {
            $email = $_POST['email'] ?? '';
            $otp = $_POST['otp'] ?? '';
            $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE email = ? AND otp_code = ? AND otp_expiry > NOW() AND is_verified = 0");
            $stmt->execute([$email, $otp]);
            $user = $stmt->fetch();
            if ($user) {
                $pdo->prepare("UPDATE dg_users SET is_verified = 1, otp_code = NULL, otp_expiry = NULL WHERE id = ?")->execute([$user['id']]);
                unset($user['password_hash']);
                $_SESSION['user'] = $user;
                echo json_encode(['success' => true, 'msg' => 'Email verified successfully!', 'user' => $user]);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Invalid or expired OTP.']);
            }
        } elseif ($action === 'resend_otp') {
            $email = $_POST['email'] ?? '';
            $new_otp = sprintf("%06d", mt_rand(1, 999999));
            $new_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $stmt = $pdo->prepare("UPDATE dg_users SET otp_code = ?, otp_expiry = ? WHERE email = ? AND is_verified = 0");
            $stmt->execute([$new_otp, $new_expiry, $email]);
            if ($stmt->rowCount() > 0) {
                if (sendOTPEmail($email, $new_otp)) {
                    echo json_encode(['success' => true, 'msg' => 'New OTP sent!']);
                } else {
                    echo json_encode(['success' => false, 'msg' => 'Failed to send email.']);
                }
            } else {
                echo json_encode(['success' => false, 'msg' => 'Unable to resend OTP.']);
            }
        } elseif ($action === 'logout') {
            if (isset($_SESSION['user']['id'])) {
                $pdo->prepare("UPDATE dg_users SET session_token = NULL WHERE id = ?")->execute([$_SESSION['user']['id']]);
            }
            session_destroy();
            if (isset($_COOKIE['dg_user_email'])) setcookie('dg_user_email', '', time() - 3600, "/");
            echo json_encode(['success' => true]);
        }
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
        exit;
    }
}

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

$pageTitle = 'Sign In / Sign Up';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page-container">
    <div class="auth-card-outer anim-up">
        <!-- Floating shapes for aesthetic -->
        <div class="auth-shape shape-1"></div>
        <div class="auth-shape shape-2"></div>
        
        <div class="auth-card">
            <div class="auth-header">
                <img src="<?= BASE_URL ?>images/logo.png" alt="DailyGroc" class="auth-logo">
                <h1 id="authTitle">Welcome Back!</h1>
                <p id="authSubtitle" class="text-muted">Sign in to continue your grocery shopping.</p>
            </div>

            <!-- Login View -->
            <form id="loginForm" class="auth-form" onsubmit="handleAuth(event, 'login')">
                <div class="form-group-v3">
                    <label>Email or Phone</label>
                    <div class="input-with-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="text" name="email" placeholder="Enter your email or phone" required>
                    </div>
                </div>
                <div class="form-group-v3">
                    <div class="label-row">
                        <label>Password</label>
                        <a href="javascript:void(0)" onclick="switchAuth('forgot')" class="forgot-link">Forgot?</a>
                    </div>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Enter password" required>
                    </div>
                </div>
                <div class="form-check-v3">
                    <input type="checkbox" name="remember" id="rememberMe" value="true">
                    <label for="rememberMe">Remember me for 30 days</label>
                </div>
                <button type="submit" class="btn-auth-primary" id="loginBtn">
                    <span>Sign In</span>
                    <i class="fas fa-arrow-right"></i>
                </button>
                <div class="auth-separator">OR</div>
                <button type="button" class="btn-social-google" onclick="handleSocialAuth('google')">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google">
                    <span>Continue with Google</span>
                </button>
                <div class="auth-footer">
                    Don't have an account? <a href="javascript:void(0)" onclick="switchAuth('signup')">Create Account</a>
                </div>
            </form>

            <!-- Signup View -->
            <form id="signupForm" class="auth-form" style="display: none;" onsubmit="handleAuth(event, 'signup')">
                <div class="form-group-v3">
                    <label>Full Name</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" name="name" placeholder="John Doe" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group-v3">
                        <label>Email Address</label>
                        <div class="input-with-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" placeholder="john@example.com" required>
                        </div>
                    </div>
                    <div class="form-group-v3">
                        <label>Phone Number</label>
                        <div class="input-with-icon">
                            <i class="fas fa-phone"></i>
                            <input type="tel" name="phone" placeholder="9876543210" required>
                        </div>
                    </div>
                </div>
                <div class="form-group-v3">
                    <label>Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Minimum 8 characters" required>
                    </div>
                </div>
                <div class="form-group-v3">
                    <label>Referral Code (Optional)</label>
                    <div class="input-with-icon">
                        <i class="fas fa-gift"></i>
                        <input type="text" name="referral_code" placeholder="FRIEND10">
                    </div>
                </div>
                <button type="submit" class="btn-auth-primary" id="signupBtn">
                    <span>Create Account</span>
                    <i class="fas fa-user-plus"></i>
                </button>
                <div class="auth-separator">OR</div>
                <button type="button" class="btn-social-google" onclick="handleSocialAuth('google')">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google">
                    <span>Continue with Google</span>
                </button>
                <div class="auth-footer">
                    Already have an account? <a href="javascript:void(0)" onclick="switchAuth('login')">Sign In</a>
                </div>
            </form>

            <!-- OTP Verification View -->
            <div id="otpView" style="display: none;" class="auth-form text-center">
                <div class="otp-icon pulsate">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <h3>Verify Email</h3>
                <p class="text-muted">We've sent a 6-digit code to <br><strong id="displayEmail"></strong></p>
                <div class="otp-inputs" id="otpContainer">
                    <input type="text" maxlength="1" oninput="moveNext(this, 1)">
                    <input type="text" maxlength="1" oninput="moveNext(this, 2)">
                    <input type="text" maxlength="1" oninput="moveNext(this, 3)">
                    <input type="text" maxlength="1" oninput="moveNext(this, 4)">
                    <input type="text" maxlength="1" oninput="moveNext(this, 5)">
                    <input type="text" maxlength="1" oninput="moveNext(this, 6)">
                </div>
                <button type="button" class="btn-auth-primary mt-4" onclick="verifyOTP()">
                    Verify & Continue
                </button>
                <p class="auth-footer mt-4">
                    Didn't get the code? <a href="javascript:void(0)" onclick="resendOTP()" id="resendBtn">Resend OTP</a>
                </p>
                <a href="javascript:void(0)" onclick="switchAuth('login')" class="back-link"><i class="fas fa-chevron-left"></i> Change Email</a>
            </div>
        </div>
    </div>
</div>

<style>
.auth-page-container {
    min-height: 85vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background: radial-gradient(circle at top right, var(--primary-light), transparent),
                radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.05), transparent);
}

.auth-card-outer {
    position: relative;
    width: 100%;
    max-width: 480px;
}

.auth-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 28px;
    padding: 40px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
    position: relative;
    z-index: 2;
    backdrop-filter: blur(10px);
}

[data-theme="dark"] .auth-card {
    background: rgba(31, 41, 55, 0.8);
    border-color: rgba(255, 255, 255, 0.05);
}

.auth-header {
    text-align: center;
    margin-bottom: 35px;
}

.auth-logo {
    height: 70px;
    margin-bottom: 20px;
}

.auth-header h1 {
    font-size: 1.75rem;
    font-weight: 800;
    margin-bottom: 8px;
    color: var(--text);
}

.auth-form { margin-bottom: 0; }

.form-group-v3 { margin-bottom: 20px; }
.form-group-v3 label {
    display: block;
    font-size: 0.85rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text-muted);
}

.label-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.input-with-icon {
    position: relative;
    display: flex;
    align-items: center;
}

.input-with-icon i {
    position: absolute;
    left: 16px;
    color: var(--text-light);
    font-size: 1rem;
}

.input-with-icon input {
    width: 100%;
    padding: 14px 16px 14px 44px;
    border: 1.5px solid var(--border);
    border-radius: 14px;
    background: var(--bg);
    color: var(--text);
    font-size: 0.95rem;
    transition: all 0.3s;
}

.input-with-icon input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px var(--primary-light);
    background: #fff;
    outline: none;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

@media (max-width: 480px) {
    .form-row { grid-template-columns: 1fr; }
    .auth-card { padding: 30px 20px; }
}

.forgot-link, .back-link {
    font-size: 0.8rem;
    color: var(--primary);
    font-weight: 700;
    text-decoration: none;
}

.form-check-v3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 25px;
}

.form-check-v3 input {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: var(--primary);
}

.form-check-v3 label {
    font-size: 0.85rem;
    color: var(--text-muted);
    cursor: pointer;
}

.btn-auth-primary {
    width: 100%;
    height: 52px;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: 16px;
    font-family: 'Outfit', sans-serif;
    font-weight: 800;
    font-size: 1rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 0 10px 20px -10px var(--primary);
}

.btn-auth-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 30px -10px var(--primary);
    background: var(--primary-dark);
}

.auth-footer {
    text-align: center;
    margin-top: 25px;
    font-size: 0.9rem;
    color: var(--text-muted);
}

.auth-footer a {
    color: var(--primary);
    font-weight: 800;
    text-decoration: none;
}

/* OTP Specific Styles */
.otp-icon {
    width: 64px;
    height: 64px;
    background: var(--primary-light);
    color: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
    margin: 0 auto 20px;
}

.otp-inputs {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin-top: 25px;
}

.otp-inputs input {
    width: 45px;
    height: 55px;
    text-align: center;
    font-size: 1.5rem;
    font-weight: 800;
    border-radius: 12px;
    border: 2px solid var(--border);
    background: var(--bg);
    color: var(--text);
    transition: 0.3s;
}

.otp-inputs input:focus {
    border-color: var(--primary);
    background: #fff;
    outline: none;
    box-shadow: 0 0 0 4px var(--primary-light);
}

.auth-shape {
    position: absolute;
    border-radius: 50%;
    filter: blur(40px);
    z-index: 1;
    opacity: 0.5;
}
.shape-1 { width: 150px; height: 150px; background: var(--primary); top: -40px; right: -40px; }
.shape-2 { width: 120px; height: 120px; background: #fbbf24; bottom: -30px; left: -30px; }

.pulsate { animation: pulsate 2s infinite; }
@keyframes pulsate {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
    70% { transform: scale(1); box-shadow: 0 0 0 15px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}
</style>

<script>
let currentAuthEmail = '';

function switchAuth(type) {
    const loginForm = document.getElementById('loginForm');
    const signupForm = document.getElementById('signupForm');
    const otpView = document.getElementById('otpView');
    const title = document.getElementById('authTitle');
    const sub = document.getElementById('authSubtitle');

    loginForm.style.display = 'none';
    signupForm.style.display = 'none';
    otpView.style.display = 'none';

    if (type === 'login') {
        loginForm.style.display = 'block';
        title.innerHTML = 'Welcome Back!';
        sub.innerHTML = 'Sign in to continue your grocery shopping.';
    } else if (type === 'signup') {
        signupForm.style.display = 'block';
        title.innerHTML = 'Create Account';
        sub.innerHTML = 'Join DailyGroc for a fresher experience.';
    } else if (type === 'verify') {
        otpView.style.display = 'block';
        title.innerHTML = 'Authentication';
        sub.innerHTML = 'Secure verification for your account.';
    }
}

async function handleAuth(e, action) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Processing...';

    const formData = new FormData(e.target);
    formData.append('action', action);

    try {
        const res = await fetch('login.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.success) {
            if (action === 'login') {
                showToast('Login successful! Redirecting...', 'success');
                setTimeout(() => window.location.href = 'index.php', 1000);
            } else if (action === 'signup') {
                currentAuthEmail = data.email;
                document.getElementById('displayEmail').innerText = currentAuthEmail;
                switchAuth('verify');
            }
        } else {
            showToast(data.msg, 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (err) {
        showToast('Connection error. Please try again.', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

function moveNext(el, idx) {
    if (el.value.length === 1 && idx < 6) {
        document.querySelectorAll('.otp-inputs input')[idx].focus();
    }
}

async function verifyOTP() {
    const inputs = document.querySelectorAll('.otp-inputs input');
    let otp = '';
    inputs.forEach(i => otp += i.value);

    if (otp.length !== 6) {
        showToast('Please enter the 6-digit code.', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('action', 'verify_otp');
    formData.append('email', currentAuthEmail);
    formData.append('otp', otp);

    const res = await fetch('login.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) {
        showToast('Verification success! Redirecting...', 'success');
        setTimeout(() => window.location.href = 'index.php', 1000);
    } else {
        showToast(data.msg, 'error');
    }
}

async function resendOTP() {
    const btn = document.getElementById('resendBtn');
    btn.innerText = 'Sending...';
    btn.style.pointerEvents = 'none';

    const formData = new FormData();
    formData.append('action', 'resend_otp');
    formData.append('email', currentAuthEmail);

    const res = await fetch('login.php', { method: 'POST', body: formData });
    const data = await res.json();
    showToast(data.msg, data.success ? 'success' : 'error');
    
    setTimeout(() => {
        btn.innerText = 'Resend OTP';
        btn.style.pointerEvents = 'auto';
    }, 5000);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
