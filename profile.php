<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

// Fetch fresh user data to ensure referral info is correct
$stmt = $pdo->prepare("SELECT * FROM dg_users WHERE id = ?");
$stmt->execute([$_SESSION['user']['id']]);
$user = $stmt->fetch();
$_SESSION['user'] = $user;

// Fetch orders stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_orders WHERE user_id = ?");
$stmt->execute([$user['id']]);
$totalOrders = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_orders WHERE user_id = ? AND status IN ('placed', 'packed', 'on_way')");
$stmt->execute([$user['id']]);
$pendingOrders = $stmt->fetchColumn();

// Fetch current month's earnings
$stmt = $pdo->prepare("SELECT SUM(amount) FROM dg_referral_rewards WHERE user_id = ? AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$stmt->execute([$user['id']]);
$currentMonthEarnings = (float)$stmt->fetchColumn();
$monthlyLimit = (float)($db_settings['referral_monthly_limit'] ?? 1000);

require_once __DIR__ . '/includes/header.php';
?>

<div class="nav-subheader" style="background: var(--bg); border-bottom: 1px solid var(--border); padding: 15px 0;">
    <div class="container container-dashboard" style="display:flex; align-items:center; justify-content:flex-start; padding:0 24px;">
        <a href="<?= BASE_URL ?>" class="back-link" style="color:var(--text); font-weight:800; display:flex; align-items:center; gap:10px; text-decoration:none;">
            <span class="back-icon" style="background:var(--bg-card); width:32px; height:32px; border-radius:10px; display:flex; align-items:center; justify-content:center; border:1px solid var(--border); box-shadow:var(--shadow-sm);">←</span>
            <span class="back-text">My Profile</span>
        </a>
    </div>
</div>

<div class="container container-dashboard anim-up">
    <!-- Identity Card (Avatar + Stats) -->
    <div class="identity-card-modern">
        <div class="identity-top">
            <div class="dash-avatar">
                <img src="<?= $user['profile_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($user['name']).'&background=10b981&color=fff' ?>" alt="Avatar" id="profilePhotoPrev">
                <label for="photoUpload" class="dash-camera-btn">📷</label>
                <input type="file" id="photoUpload" hidden onchange="uploadPhoto(this)">
            </div>
            <div class="identity-info">
                <h2><?= htmlspecialchars($user['name']) ?></h2>
                <p><?= htmlspecialchars($user['email']) ?></p>
            </div>
        </div>
        
        <div class="identity-stats">
            <a href="<?= BASE_URL ?>orders.php" class="id-stat" style="text-decoration: none; color: inherit;">
                <div class="id-stat-icon">📦</div>
                <div class="id-stat-data">
                    <span class="id-stat-val"><?= $totalOrders ?></span>
                    <span class="id-stat-label">TOTAL ORDERS</span>
                </div>
            </a>
            <a href="<?= BASE_URL ?>orders.php?status=pending" class="id-stat" style="text-decoration: none; color: inherit;">
                <div class="id-stat-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">⏳</div>
                <div class="id-stat-data">
                    <span class="id-stat-val"><?= $pendingOrders ?></span>
                    <span class="id-stat-label">PENDING</span>
                </div>
            </a>
        </div>
    </div>

    <!-- Referral Card (Refer & Earn) Premium -->
    <?php if (($db_settings['referral_system_enabled'] ?? '1') == '1'): ?>
    <div class="referral-card-premium">
        <div class="ref-card-content">
            <div class="ref-tag">REFER & EARN</div>
            <h3>Give ₹<?= round($db_settings['referral_reward_amount'] ?? 50) ?>, Get ₹<?= round($db_settings['referral_reward_amount'] ?? 50) ?></h3>
            <p>Share your code with friends and earn rewards when they place their first order above ₹<?= round($db_settings['referral_min_order_value'] ?? 300) ?>.</p>
            
            <div class="ref-code-box">
                <span id="referralCodeText"><?= $user['referral_code'] ?></span>
                <button onclick="copyReferralCode()" class="copy-ref-btn">
                    <span id="copyIcon">📋</span>
                    <span id="copyText">Copy Code</span>
                </button>
            </div>
            
            <div class="ref-stats-mini">
                <div class="ref-stat-item">
                    <span class="rs-label">Total Balance</span>
                    <span class="rs-val">₹<?= number_format($user['referral_balance'] ?? 0, 2) ?></span>
                </div>
                <div class="ref-divider"></div>
                <div class="ref-stat-item" style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <span class="rs-label">Month Earnings</span>
                        <span style="font-size: 0.8rem; font-weight: 700; color: var(--text);">₹<?= round($currentMonthEarnings) ?> / ₹<?= round($monthlyLimit) ?></span>
                    </div>
                    <div class="ref-progress-bg">
                        <div class="ref-progress-fill" style="width: <?= min(100, ($currentMonthEarnings/$monthlyLimit)*100) ?>%"></div>
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 24px;">
                <button onclick="shareOnWhatsApp('<?= $user['referral_code'] ?>')" class="btn-whatsapp-share" style="width: 100%; justify-content: center;">
                    <i class="fab fa-whatsapp"></i> Share on WhatsApp
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Dashboard Sections -->
    <h3 style="margin: 20px 0 12px 0; font-size: 0.95rem; font-weight: 800; color: var(--text);">Account Management</h3>
    
    <div class="dashboard-actions-grid">
        <a href="<?= BASE_URL ?>wishlist.php" class="dash-action-box" style="border-radius: 16px; border: 1px solid var(--border-light); background: var(--bg-card); transition: all 0.3s ease; padding: 12px;">
            <div class="da-box-icon" style="background: rgba(244, 63, 94, 0.08); color: #f43f5e; width: 36px; height: 36px; border-radius: 10px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">❤️</div>
            <span class="da-box-label" style="font-weight: 700; font-size: 0.72rem; letter-spacing: 0.2px;">WISH LIST</span>
        </a>
        <a href="<?= BASE_URL ?>orders.php" class="dash-action-box" style="border-radius: 16px; border: 1px solid var(--border-light); background: var(--bg-card); transition: all 0.3s ease; padding: 12px;">
            <div class="da-box-icon" style="background: rgba(16, 185, 129, 0.08); color: #10b981; width: 36px; height: 36px; border-radius: 10px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">🛍️</div>
            <span class="da-box-label" style="font-weight: 700; font-size: 0.72rem; letter-spacing: 0.2px;">MY ORDERS</span>
        </a>
        <a href="<?= BASE_URL ?>addresses.php" class="dash-action-box" style="border-radius: 16px; border: 1px solid var(--border-light); background: var(--bg-card); transition: all 0.3s ease; padding: 12px;">
            <div class="da-box-icon" style="background: rgba(59, 130, 246, 0.08); color: #3b82f6; width: 36px; height: 36px; border-radius: 10px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">📍</div>
            <span class="da-box-label" style="font-weight: 700; font-size: 0.72rem; letter-spacing: 0.2px;">ADDRESSES</span>
        </a>
    </div>

    <!-- Settings Card -->
    <div class="dashboard-card settings-dashboard" style="padding-top: 10px;">
        <div class="dash-settings-list">
            <div class="dash-setting-row">
                <div class="ds-row-icon">🌙</div>
                <div class="ds-row-text">
                    <span class="ds-row-title"><?= __('dark_mode') ?></span>
                    <span class="ds-row-desc">Switch app appearance</span>
                </div>
                <label class="switch">
                    <input type="checkbox" id="darkModeToggle" onchange="toggleTheme()">
                    <span class="slider round"></span>
                </label>
            </div>

            <div class="dash-setting-row">
                <div class="ds-row-icon">🌐</div>
                <div class="ds-row-text">
                    <span class="ds-row-title"><?= __('language') ?></span>
                    <span class="ds-row-desc">Current: <?= ($_SESSION['lang'] ?? 'en') == 'en' ? 'English' : (($_SESSION['lang'] == 'hi') ? 'Hindi' : 'Assamese') ?></span>
                </div>
                <select class="ds-row-select" onchange="location.href='?lang='+this.value">
                    <option value="en" <?= ($_SESSION['lang'] ?? 'en') == 'en' ? 'selected' : '' ?>>English</option>
                    <option value="hi" <?= ($_SESSION['lang'] ?? 'en') == 'hi' ? 'selected' : '' ?>>Hindi</option>
                    <option value="as" <?= ($_SESSION['lang'] ?? 'en') == 'as' ? 'selected' : '' ?>>Assamese</option>
                </select>
            </div>

            <a href="<?= BASE_URL ?>theme_settings.php" class="dash-setting-row">
                <div class="ds-row-icon">🎨</div>
                <div class="ds-row-text">
                    <span class="ds-row-title"><?= __('theme_settings') ?></span>
                    <span class="ds-row-desc">Change accent color</span>
                </div>
                <span class="ds-row-arrow">›</span>
            </a>
        </div>
    </div>

    <!-- Footer Actions -->
    <div class="settings-actions-row">
        <button type="button" class="btn-personal-info" onclick="openEditModal()"><?= __('personal_info') ?></button>
        <button type="button" class="btn-logout-alt" onclick="triggerLogoutFlow()">
            <span style="background: #ef4444; color: white; border-radius: 4px; padding: 2px 6px; font-size: 0.8rem; display: flex; align-items: center;">🚪</span>
            <?= __('logout') ?>
        </button>
    </div>
</div>

<!-- Edit Profile Modal -->
<div id="editProfileModal" class="modal-overlay">
    <div class="modal modal-premium">
        <h2>👤 <?= __('personal_info') ?></h2>
        <form id="profileForm" onsubmit="updateProfile(event)">
            <input type="hidden" name="action" value="update_profile">
            <div class="premium-input-group">
                <label>Full Name</label>
                <div class="premium-input-wrapper">
                    <span class="input-icon">👤</span>
                    <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" placeholder="your name" required>
                </div>
            </div>
            <div class="premium-input-group">
                <label>Email Address</label>
                <div class="premium-input-wrapper">
                    <span class="input-icon">✉️</span>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" placeholder="your email" required>
                </div>
            </div>
            <div class="premium-input-group">
                <label>Phone Number</label>
                <div class="premium-input-wrapper">
                    <span class="input-icon">📞</span>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" placeholder="your phone" required>
                </div>
            </div>
            <div class="modal-actions-premium">
                <button type="button" class="btn-premium-cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="btn-premium-save" id="saveProfileBtn"><?= __('save_changes') ?></button>
            </div>
        </form>
        <div class="change-pwd-container">
            <a href="javascript:void(0)" onclick="openSecurityModal()" class="btn-change-pwd">
                <span>🔐</span> <?= __('change_password') ?>
            </a>
        </div>
    </div>
</div>

<!-- Security Modal -->
<div id="securityModal" class="modal-overlay" style="z-index: 2100;">
    <div class="modal">
        <h2 style="margin-bottom:24px;">🛡️ <?= __('security') ?></h2>
        <form id="passwordForm" onsubmit="changePassword(event)">
            <input type="hidden" name="action" value="change_password">
            <div class="input-group">
                <label><?= __('current_password') ?></label>
                <input type="password" name="current_password" required>
            </div>
            <div class="input-group">
                <label><?= __('new_password') ?></label>
                <input type="password" name="new_password" required minlength="8">
            </div>
            <div class="input-group">
                <label><?= __('confirm_password') ?></label>
                <input type="password" name="confirm_password" required minlength="8">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeSecurityModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><?= __('change_password') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal-overlay" style="z-index: 2200;">
    <div class="modal" style="max-width: 380px; text-align: center; padding: 32px;">
        <div style="font-size: 3rem; margin-bottom: 20px;">👋</div>
        <h2 style="margin-bottom: 8px;">Confirm Logout</h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 24px;">Are you sure you want to log out of your account?</p>
        <div style="display: flex; gap: 12px;">
            <button class="btn btn-outline" style="flex: 1;" onclick="closeLogoutModal()">Cancel</button>
            <button id="confirmLogoutBtn" class="btn btn-primary" style="flex: 1; background: #ef4444;" onclick="handleLogout()">Yes, Logout</button>
        </div>
    </div>
</div>

<?php /* Styles migrated to style.css */ ?>

<script>
function copyReferralCode() {
    const code = document.getElementById('referralCodeText').innerText;
    navigator.clipboard.writeText(code).then(() => {
        const btn = document.querySelector('.copy-ref-btn');
        const icon = document.getElementById('copyIcon');
        const text = document.getElementById('copyText');
        
        const originalIcon = icon ? icon.innerText : '📋';
        const originalText = text ? text.innerText : 'Copy Code';
        
        if (icon) icon.innerText = '✅';
        if (text) text.innerText = 'Copied!';
        btn.style.background = '#059669';
        
        setTimeout(() => {
            if (icon) icon.innerText = originalIcon;
            if (text) text.innerText = originalText;
            btn.style.background = '#10b981';
        }, 2000);
        
        showToast('Code copied to clipboard!', 'success');
    });
}

function shareOnWhatsApp(code) {
    const text = `Hey! I'm using Daily Groc for super fast grocery delivery. Use my code *${code}* on signup to get a discount on your first order! \n\nDownload now: ${window.location.origin}`;
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank');
}

function openEditModal() { document.getElementById('editProfileModal').classList.add('active'); }
function closeEditModal() { document.getElementById('editProfileModal').classList.remove('active'); }
function openSecurityModal() { document.getElementById('securityModal').classList.add('active'); }
function closeSecurityModal() { document.getElementById('securityModal').classList.remove('active'); }

async function updateProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('saveProfileBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳ Saving...';
    try {
        const res = await fetch(BASE_URL + 'includes/user_actions.php', { method: 'POST', body: new FormData(e.target) });
        const data = await res.json();
        if (data.success) {
            showToast('Changes saved successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.msg || 'Error saving changes', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (err) {
        showToast('Connection error', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

async function changePassword(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    const formData = new FormData(e.target);
    if (formData.get('new_password') !== formData.get('confirm_password')) {
        showToast("Passwords do not match!", 'error');
        return;
    }
    btn.disabled = true; btn.innerHTML = '⏳ Updating...';
    try {
        const res = await fetch(BASE_URL + 'includes/user_actions.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            showToast('Password updated!', 'success');
            setTimeout(() => { closeSecurityModal(); e.target.reset(); }, 1000);
        } else { showToast(data.msg, 'error'); }
    } catch (err) { showToast('Connection error', 'error'); }
    finally { btn.disabled = false; btn.innerHTML = originalText; }
}

async function uploadPhoto(input) {
    if (!input.files[0]) return;
    const formData = new FormData();
    formData.append('action', 'upload_photo');
    formData.append('photo', input.files[0]);
    const res = await fetch(BASE_URL + 'includes/user_actions.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) { location.reload(); }
    else { alert(data.msg); }
}

function triggerLogoutFlow() { document.getElementById('logoutModal').classList.add('active'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('active'); }

async function handleLogout() {
    const btn = document.getElementById('confirmLogoutBtn');
    btn.disabled = true; btn.innerHTML = '⏳ Logging out...';
    try {
        const res = await fetch('logout.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
        const contentType = res.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) {
            const data = await res.json();
            if (data.success) {
                localStorage.clear(); sessionStorage.clear();
                showToast('Logged out successfully', 'success');
                setTimeout(() => location.href = 'index.php?logged_out=1', 1200);
            }
        } else {
            // Probably redirected to home page returning HTML
            localStorage.clear(); sessionStorage.clear();
            location.href = 'index.php?logged_out=1';
        }
    } catch (err) { showToast('Error logging out: ' + err.message, 'error'); btn.disabled = false; btn.innerHTML = 'Yes, Logout'; }
}

document.addEventListener('DOMContentLoaded', () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const toggle = document.getElementById('darkModeToggle');
    if (toggle) toggle.checked = isDark;
    
    const form = document.getElementById('profileForm');
    if (form) {
        const saveBtn = form.querySelector('button[type="submit"]');
        saveBtn.disabled = true;
        form.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', () => { saveBtn.disabled = false; saveBtn.style.opacity = '1'; });
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
