<!-- Login Modal -->
<div class="modal-overlay" id="loginModal">
    <div class="modal">
        <button class="modal-close" onclick="closeLoginModal()">✕</button>
        <h2 id="modalTitle">Welcome Back</h2>
        <p class="modal-sub" id="modalSub">Login to continue to checkout</p>
        
        <div class="modal-tabs">
            <button class="modal-tab active" onclick="switchTab('login')">Log In</button>
            <button class="modal-tab" onclick="switchTab('signup')">Sign Up</button>
        </div>

        <!-- Login Form -->
        <form id="loginForm" method="POST" onsubmit="handleAuth(event, 'login'); return false;">
            <div class="form-group">
                <label>Email or Phone</label>
                <input type="text" name="email" placeholder="Enter your email or phone" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="password-input-wrapper">
                    <input type="password" name="password" placeholder="••••••••" required id="loginPwd">
                    <button type="button" class="toggle-password" onclick="togglePassword('loginPwd')">👁️</button>
                </div>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
                <label style="display:flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:600; cursor:pointer;">
                    <input type="checkbox" name="remember" value="true"> Remember Me
                </label>
                <a href="javascript:void(0)" onclick="switchTab('forgot')" style="font-size:0.85rem; font-weight:700; color:var(--primary);">Forgot Password?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">LOG IN</button>
            <div class="auth-separator">OR</div>
            <button type="button" class="btn-social-google" onclick="handleSocialAuth('google')">
                <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google">
                <span>Continue with Google</span>
            </button>
        </form>

        <!-- Forgot Form -->
        <form id="forgotForm" method="POST" style="display:none;" onsubmit="handleAuth(event, 'forgot_password'); return false;">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 20px;">Enter your email or phone and we'll send you an OTP code to reset your password.</p>
            <div class="form-group">
                <label>Email or Phone</label>
                <input type="text" name="email" id="forgot-id" placeholder="Enter your email or phone" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-bottom: 20px;">SEND OTP</button>
            <div style="text-align: center;">
                <a href="javascript:void(0)" onclick="switchTab('login')" style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">Back to Login</a>
            </div>
        </form>

        <!-- New Password/Confirm OTP Form -->
        <form id="resetPassForm" method="POST" style="display:none;" onsubmit="handleAuth(event, 'reset_password_otp'); return false;">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 20px;">Verify the 6-digit code and set your new password.</p>
            <input type="hidden" name="email" id="reset-email-hidden">
            <div class="form-group">
                <label>Verification Code (OTP)</label>
                <input type="text" name="otp" placeholder="000000" maxlength="6" required style="letter-spacing: 4px; text-align: center; font-weight: 700;">
            </div>
            <div class="form-group">
                <label>New Password</label>
                <div class="password-input-wrapper">
                    <input type="password" name="password" placeholder="Min 8 characters" required minlength="8" id="resetNewPwd">
                    <button type="button" class="toggle-password" onclick="togglePassword('resetNewPwd')">👁️</button>
                </div>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <div class="password-input-wrapper">
                    <input type="password" name="confirm_password" placeholder="Repeat your password" required minlength="8" id="resetConfirmPwd">
                    <button type="button" class="toggle-password" onclick="togglePassword('resetConfirmPwd')">👁️</button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-bottom: 20px;">UPDATE PASSWORD</button>
            <div style="text-align: center;">
                <a href="javascript:void(0)" onclick="switchTab('forgot')" style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">Resend OTP</a>
            </div>
        </form>

        <!-- Signup Form -->
        <form id="signupForm" method="POST" style="display:none;" onsubmit="handleAuth(event, 'signup'); return false;">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="Enter your full name" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="name@example.com" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" placeholder="+91 98765 43210" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="password-input-wrapper">
                    <input type="password" name="password" placeholder="••••••••" required id="signupPwd">
                    <button type="button" class="toggle-password" onclick="togglePassword('signupPwd')">👁️</button>
                </div>
            </div>
            <label style="display:flex; align-items:center; gap:8px; font-size:0.8rem; font-weight:500; margin-bottom:24px; color:var(--text-muted);">
                <input type="checkbox" required> I agree to the <a href="<?= BASE_URL ?>terms-and-conditions.php" style="color:var(--primary); font-weight:700;">Terms</a> & <a href="<?= BASE_URL ?>privacy-policy.php" style="color:var(--primary); font-weight:700;">Privacy Policy</a>
            </label>
            <button type="submit" class="btn btn-primary btn-block btn-lg">CREATE ACCOUNT</button>
            <div class="auth-separator">OR</div>
            <button type="button" class="btn-social-google" onclick="handleSocialAuth('google')">
                <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" alt="Google">
                <span>Continue with Google</span>
            </button>
        </form>


    </div>
</div>

<!-- Site Footer -->
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <a href="<?= BASE_URL ?>" class="nav-logo">
                <img src="<?= BASE_URL ?>images/logo.png" alt="Daily Groc Logo" style="height: 80px; width: auto; object-fit: contain;">
            </a>
            <p>Fresh groceries delivered to your doorstep in a few minutes. Quality guaranteed for every home in Guwahati.</p>
            <div class="social-icons" style="margin-top: 20px;">
                <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                <a href="#" class="social-icon"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        
        <div class="footer-links">
            <div class="footer-col">
                <h4>Company</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>about.php">About Us</a></li>
                    <li><a href="mailto:partners@dailygroc.com">Partner with Us</a></li>
                    <li><a href="mailto:careers@dailygroc.com">Careers</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Support</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>faq.php">Help Center / FAQ</a></li>
                    <li><a href="mailto:support@dailygroc.com">Contact Support</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Legal</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>privacy-policy.php">Privacy Policy</a></li>
                    <li><a href="<?= BASE_URL ?>terms-and-conditions.php">Terms &amp; Conditions</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-bottom-content">
            <p>&copy; 2026 Daily Groc. All rights reserved.</p>
            <div style="display:flex; gap:20px;">
                <img src="<?= BASE_URL ?>assets/payment-icons.png" alt="" style="height:20px; opacity:0.6; filter:grayscale(1);">
            </div>
        </div>
    </div>
</footer>

<!-- Bottom Nav -->
<nav class="bottom-nav">
    <a href="<?= BASE_URL ?>" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
        <span class="bnav-icon"><i class="fas fa-home"></i></span>
        Home
    </a>

    <a href="<?= BASE_URL ?>categories.php" class="<?= basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : '' ?>">
        <span class="bnav-icon"><i class="fas fa-th-large"></i></span>
        Categories
    </a>

    <a href="<?= BASE_URL ?>cart.php" class="<?= basename($_SERVER['PHP_SELF']) === 'cart.php' ? 'active' : '' ?>">
        <span class="bnav-icon"><i class="fas fa-shopping-basket"></i></span>
        Cart
        <?php if (getCartCount() > 0): ?><span class="nav-dot" style="position:absolute; top:4px; right:30%; width:8px; height:8px; background:var(--danger); border-radius:50%;"></span><?php endif; ?>
    </a>
    <?php if (isset($_SESSION['user'])): ?>
    <a href="<?= BASE_URL ?>profile.php" class="<?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>">
        <span class="bnav-icon"><i class="fas fa-user-circle"></i></span>
        Profile
    </a>
    <?php else: ?>
    <a href="#" onclick="openLoginModal(); return false;">
        <span class="bnav-icon"><i class="fas fa-user-circle"></i></span>
        Login
    </a>
    <?php endif; ?>
</nav>

<a href="https://wa.me/919395346870" class="whatsapp-float" target="_blank" title="Chat with support">
    <i class="fab fa-whatsapp"></i>
    <span class="wa-tooltip">Chat with us</span>
</a>
<style>
.site-footer {
    background: #0b0f19; color: #fff; padding: 60px 5% 30px; 
    border-top: 1px solid rgba(16, 185, 129, 0.1); font-family: 'Outfit', sans-serif;
}
.footer-container {
    max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.2fr 2.5fr; gap: 60px;
}
@media (max-width: 992px) {
    .footer-container { grid-template-columns: 1fr; gap: 40px; text-align: center; }
    .footer-brand p { margin: 15px auto !important; }
    .social-icons { justify-content: center; }
}

.footer-brand p { font-size: 0.9rem; color: #94a3b8; margin-top: 15px; line-height: 1.6; max-width: 320px; font-weight: 500; }

.footer-links { display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px; }
@media (max-width: 600px) { .footer-links { grid-template-columns: 1fr; gap: 25px; } }

.footer-col h4 { font-size: 0.95rem; font-weight: 800; color: #fff; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 1.5px; }
.footer-col ul { list-style: none; padding: 0; margin: 0; }
.footer-col ul li { margin-bottom: 12px; }
.footer-col ul li a { color: #64748b; text-decoration: none; font-size: 0.9rem; transition: 0.3s; font-weight: 600; }
.footer-col ul li a:hover { color: var(--primary); transform: translateX(5px); }

.social-icons { display: flex; gap: 15px; margin-top: 25px; }
.social-icon { 
    width: 40px; height: 40px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);
    border-radius: 50%; display: flex; align-items: center; justify-content: center; 
    color: #94a3b8; text-decoration: none; transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); font-size: 1rem; 
}
.social-icon:hover { background: var(--primary); color: #fff; transform: translateY(-5px) scale(1.1); box-shadow: 0 10px 20px var(--primary-light); border-color: var(--primary); }

.footer-bottom { border-top: 1px solid rgba(255,255,255,0.05); margin-top: 50px; padding-top: 25px; }
.footer-bottom-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
.footer-bottom-content p { font-size: 0.85rem; color: #475569; font-weight: 600; }

.whatsapp-float {
    position: fixed; bottom: 100px; right: 25px; width: 56px; height: 56px;
    background: #25d366; color: white; border-radius: 50%; display: flex;
    align-items: center; justify-content: center; font-size: 28px;
    box-shadow: 0 8px 30px rgba(37, 211, 102, 0.3); z-index: 1000;
    transition: 0.3s; text-decoration: none !important;
    animation: waPulse 2s infinite;
}
@keyframes waPulse { 0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.6); } 70% { box-shadow: 0 0 0 15px rgba(37, 211, 102, 0); } 100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); } }
.whatsapp-float:hover { transform: scale(1.1) rotate(10deg); box-shadow: 0 12px 40px rgba(37, 211, 102, 0.5); animation: none; }

.wa-tooltip {
    position: absolute; right: 75px; background: #25d366; color: white; padding: 6px 14px;
    border-radius: 10px; font-size: 13px; font-weight: 800; white-space: nowrap;
    opacity: 0; transform: translateX(10px); transition: 0.3s; pointer-events: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.whatsapp-float:hover .wa-tooltip { opacity: 1; transform: translateX(0); }

@media (max-width: 768px) {
    .whatsapp-float { bottom: 155px; right: 20px; width: 54px; height: 54px; font-size: 28px; }
    .footer-bottom-content { flex-direction: column; gap: 15px; }
}
</style>


<script src="<?= BASE_URL ?>js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('logged_out')) {
        <?php if (!isset($_SESSION['user'])): ?>
        // Show the login modal automatically
        setTimeout(() => {
            if (typeof openLoginModal === 'function') openLoginModal();
            if (typeof showToast === 'function') showToast('Logged out successfully', 'success');
            
            // Cleanup URL to avoid reopening modal on refresh
            const newUrl = window.location.pathname;
            window.history.replaceState({}, document.title, newUrl);
        }, 500);
        <?php endif; ?>
    }
});
</script>
</body>
</html>
