<?php
require_once __DIR__ . '/includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

$page = $_GET['view'] ?? 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication — Daily Groc</title>
    
    <!-- Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/auth.css">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logo.png">
    <link rel="shortcut icon" href="<?= BASE_URL ?>images/logo.png" type="image/x-icon">
    
    <script>
        // Set theme immediately
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
</head>
<body>

<div class="auth-wrapper">
    <!-- Left Sidebar (Desktop Only) -->
    <div class="auth-sidebar">
        <div class="sidebar-logo">
            <a href="<?= BASE_URL ?>">
                <img src="<?= BASE_URL ?>images/logo.png" alt="Daily Groc Logo" style="height: 60px; width: auto; object-fit: contain;">
            </a>
        </div>
        <h2>Freshness delivered to your doorstep.</h2>
        <p>Join thousands of happy customers who get their daily essentials delivered in minutes.</p>
        
        <div style="margin-top: 40px; display: flex; gap: 20px; font-size: 0.9rem;">
            <div><i class="fas fa-check-circle"></i> Best Prices</div>
            <div><i class="fas fa-check-circle"></i> Quick Delivery</div>
            <div><i class="fas fa-check-circle"></i> Farm Fresh</div>
        </div>
    </div>

    <!-- Right Content Area -->
    <div class="auth-content">
        <div class="auth-card">
            
            <!-- LOGIN VIEW -->
            <div id="login-view" class="view <?= $page === 'login' ? 'active' : '' ?>">
                <div class="auth-header">
                    <h1>Welcome back 👋</h1>
                    <p>Log in to your Daily Groc account</p>
                </div>

                <form id="login-form">
                    <div class="form-group">
                        <label>Email or Phone</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="text" name="email" placeholder="example@mail.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" id="login-password" placeholder="••••••••" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('login-password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember" value="true" checked>
                            <span>Remember me</span>
                        </label>
                        <a href="javascript:void(0)" onclick="switchView('forgot')" class="forgot-link">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" id="login-btn">
                        <span>Log In</span>
                    </button>
                </form>

                <div class="divider"><span>OR</span></div>

                <div class="social-login">
                    <button class="btn-social"><i class="fab fa-google" style="color: #DB4437;"></i> Google</button>
                    <button class="btn-social"><i class="fab fa-facebook" style="color: #4267B2;"></i> Facebook</button>
                </div>

                <div class="auth-footer">
                    Don’t have an account? <a href="javascript:void(0)" onclick="switchView('signup')">Sign up</a>
                </div>
            </div>

            <!-- SIGNUP VIEW -->
            <div id="signup-view" class="view <?= $page === 'signup' ? 'active' : '' ?>">
                <div class="auth-header">
                    <h1>Create an account</h1>
                    <p>Start your fresh journey with us</p>
                </div>

                <form id="signup-form">
                    <div class="photo-upload">
                        <div class="photo-preview" id="photo-preview">
                            <i class="fas fa-camera"></i>
                            <input type="file" name="profile_photo" accept="image/*" onchange="previewImage(this)">
                            <div class="camera-overlay"><i class="fas fa-plus"></i></div>
                        </div>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 8px;">Upload profile photo (optional)</p>
                    </div>

                    <div class="form-group">
                        <label>Full Name</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" name="name" placeholder="John Doe" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" placeholder="john@example.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-phone"></i>
                            <input type="tel" name="phone" placeholder="+91 98765 43210" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" id="signup-password" placeholder="••••••••" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('signup-password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label class="remember-me" style="align-items: flex-start;">
                            <input type="checkbox" required checked>
                            <span style="font-size: 0.8rem;">I agree to the <a href="terms-and-conditions.php" style="color: var(--primary);">Terms of Service</a> and <a href="privacy-policy.php" style="color: var(--primary);">Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" id="signup-btn">
                        <span>Create Account</span>
                    </button>
                </form>

                <div class="auth-footer">
                    Already have an account? <a href="javascript:void(0)" onclick="switchView('login')">Log in</a>
                </div>
            </div>

            <!-- OTP VERIFICATION VIEW -->
            <div id="verify-view" class="view <?= ($page === 'verify' || isset($_GET['email'])) ? 'active' : '' ?>">
                <div class="auth-header">
                    <h1>Verify your email 📧</h1>
                    <p>We've sent a 6-digit code to <strong id="verify-email-display"><?= htmlspecialchars($_GET['email'] ?? 'user@example.com') ?></strong>. Enter it below to unlock your account.</p>
                </div>

                <form id="verify-form">
                    <input type="hidden" name="email" id="hidden-verify-email" value="<?= htmlspecialchars($_GET['email'] ?? '') ?>">
                    <div class="otp-input-container">
                        <input type="text" name="otp" id="otp-code" class="otp-field" placeholder="000000" maxlength="6" pattern="\d{6}" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" id="verify-btn">
                        <span>Verify & Continue</span>
                    </button>
                    
                    <div class="resend-box" style="margin-top:20px; text-align:center;">
                        <p style="font-size:0.85rem; color:var(--text-muted);">Didn't get the code? <a href="javascript:void(0)" onclick="resendOTP()" id="resend-link">Resend Code</a></p>
                    </div>
                </form>

                <div class="auth-footer">
                    <a href="javascript:void(0)" onclick="switchView('signup')"><i class="fas fa-arrow-left"></i> Change email</a>
                </div>
            </div>

            <!-- FORGOT PASSWORD VIEW -->
            <div id="forgot-view" class="view <?= $page === 'forgot' ? 'active' : '' ?>">
                <div class="auth-header">
                    <h1>Reset password 🔑</h1>
                    <p>Enter your email or phone number and we'll send you a reset link.</p>
                </div>

                <form id="forgot-form">
                    <div class="form-group">
                        <label>Email or Phone</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="text" name="email" placeholder="example@mail.com" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg" id="forgot-btn">
                        <span>Send Reset Link</span>
                    </button>
                </form>

                <div class="auth-footer">
                    <a href="javascript:void(0)" onclick="switchView('login')"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toast-container"></div>

<script>
    const baseUrl = '<?= BASE_URL ?>';

    // View Switching Logic
    function switchView(viewName) {
        document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
        const activeView = document.getElementById(viewName + '-view');
        if (activeView) {
            activeView.classList.add('active');
            // Update URL for UX without reload
            window.history.pushState({}, '', '?view=' + viewName);
        }
    }

    // Password Toggle
    function togglePassword(id) {
        const input = document.getElementById(id);
        const icon = input.nextElementSibling.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    // Password Strength removed

    // Image Preview
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('photo-preview').style.backgroundImage = `url(${e.target.result})`;
                document.getElementById('photo-preview').style.backgroundSize = 'cover';
                document.getElementById('photo-preview').querySelector('i').style.display = 'none';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Toast Notification
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `
            <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}" style="color: ${type === 'success' ? 'var(--primary)' : 'var(--danger)'}"></i>
            <span>${message}</span>
        `;
        container.appendChild(toast);
        
        setTimeout(() => toast.classList.add('show'), 100);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Form Submissions
    document.getElementById('login-form').onsubmit = async (e) => {
        e.preventDefault();
        const btn = document.getElementById('login-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Logging in...';

        const formData = new FormData(e.target);
        formData.append('action', 'login');

        try {
            const res = await fetch(baseUrl + 'login.php', { method: 'POST', body: formData });
            const data = await res.json();
            
            if (data.success && data.goto === 'verify') {
                // Show Verification Screen
                document.getElementById('verify-email-display').innerText = data.email;
                document.getElementById('hidden-verify-email').value = data.email;
                switchView('verify');
                showToast(data.msg);
            } else if (data.success) {
                showToast('Welcome back, ' + data.user.name + '!');
                setTimeout(() => {
                    const redirect = sessionStorage.getItem('dg_redirect_after_login') || baseUrl + 'index.php';
                    sessionStorage.removeItem('dg_redirect_after_login');
                    window.location.href = redirect;
                }, 1000);
            } else {
                showToast(data.msg, 'error');
                btn.disabled = false;
                btn.innerHTML = 'Log In';
            }
        } catch (err) {
            console.error(err); showToast('Debugger: ' + err.message + ' | ' + res.status + ' ' + res.statusText, 'error');
            btn.disabled = false;
            btn.innerHTML = 'Log In';
        }
    };

    document.getElementById('signup-form').onsubmit = async (e) => {
        e.preventDefault();
        const btn = document.getElementById('signup-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Creating account...';

        const formData = new FormData(e.target);
        formData.append('action', 'signup');

        try {
            const res = await fetch(baseUrl + 'login.php', { method: 'POST', body: formData });
            const data = await res.json();
            
            if (data.success && data.goto === 'verify') {
                // Show Verification Screen
                document.getElementById('verify-email-display').innerText = data.email;
                document.getElementById('hidden-verify-email').value = data.email;
                switchView('verify');
                showToast(data.msg);
            } else if (data.success) {
                showToast('Account created successfully!');
                setTimeout(() => {
                    window.location.href = baseUrl + 'index.php';
                }, 1000);
            } else {
                showToast(data.msg, 'error');
            }
        } catch (err) {
            console.error(err); showToast('Debugger: ' + err.message + ' | ' + res.status + ' ' + res.statusText, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Create Account';
        }
    };

    document.getElementById('verify-form').onsubmit = async (e) => {
        e.preventDefault();
        const btn = document.getElementById('verify-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Verifying...';

        const formData = new FormData(e.target);
        formData.append('action', 'verify_otp');

        try {
            const res = await fetch(baseUrl + 'login.php', { method: 'POST', body: formData });
            const data = await res.json();
            
            if (data.success) {
                showToast(data.msg);
                setTimeout(() => window.location.href = baseUrl + 'index.php', 1000);
            } else {
                showToast(data.msg, 'error');
            }
        } catch (err) {
            showToast('Verification failed. Try again.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Verify & Continue';
        }
    };

    async function resendOTP() {
        const email = document.getElementById('hidden-verify-email').value;
        const link = document.getElementById('resend-link');
        link.style.pointerEvents = 'none';
        link.innerText = 'Sending...';

        const formData = new FormData();
        formData.append('action', 'resend_otp');
        formData.append('email', email);

        try {
            const res = await fetch(baseUrl + 'login.php', { method: 'POST', body: formData });
            const data = await res.json();
            showToast(data.msg, data.success ? 'success' : 'error');
        } catch(e) {
            showToast('Resend failed.', 'error');
        } finally {
            setTimeout(() => {
                link.style.pointerEvents = 'auto';
                link.innerText = 'Resend Code';
            }, 5000);
        }
    }

    document.getElementById('forgot-form').onsubmit = async (e) => {
        e.preventDefault();
        const btn = document.getElementById('forgot-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Sending link...';

        const formData = new FormData(e.target);
        formData.append('action', 'forgot_password');

        try {
            const res = await fetch(baseUrl + 'login.php', { method: 'POST', body: formData });
            const data = await res.json();
            
            if (data.success) {
                showToast(data.msg);
                setTimeout(() => switchView('login'), 2000);
            } else {
                showToast(data.msg, 'error');
            }
        } catch (err) {
            console.error(err); showToast('Debugger: ' + err.message + ' | ' + res.status + ' ' + res.statusText, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Send Reset Link';
        }
    };
</script>

</body>
</html>


