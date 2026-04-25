<?php
require_once __DIR__ . '/../includes/config.php';

// Auth Check (before any output)
if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$admin = $_SESSION['admin_user'];
$admin_id = $admin['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['store_name'])) {
        // Save General Settings
        $settings = [
            'store_name' => $_POST['store_name'],
            'store_email' => $_POST['store_email'],
            'store_address' => $_POST['store_address'],
            'primary_color' => $_POST['primary_color'] ?? '#10b981'
        ];
        
        foreach ($settings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO dg_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        header("Location: settings.php?msg=general_success");
        exit;
    } elseif (isset($_POST['delivery_fee_instant'])) {
        // Save Delivery Settings
        $settings = [
            'delivery_fee_instant' => $_POST['delivery_fee_instant'],
            'delivery_fee_scheduled' => $_POST['delivery_fee_scheduled']
        ];
        
        foreach ($settings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO dg_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        header("Location: settings.php?msg=delivery_success&section=delivery");
        exit;
    } elseif (isset($_POST['admin_name'])) {
        // Update Admin Profile
        $name = $_POST['admin_name'];
        $phone = $_POST['admin_phone'];
        
        $stmt = $pdo->prepare("UPDATE dg_users SET name = ?, phone = ? WHERE id = ?");
        if ($stmt->execute([$name, $phone, $admin_id])) {
            // Update session
            $_SESSION['admin_user']['name'] = $name;
            $_SESSION['admin_user']['phone'] = $phone;
            header("Location: settings.php?msg=profile_success&section=profile");
            exit;
        }
    } elseif (isset($_POST['banner_offer_title'])) {
        // Save Banner Offer Settings
        $settings = [
            'banner_offer_label' => $_POST['banner_offer_label'],
            'banner_offer_title' => $_POST['banner_offer_title'],
            'banner_offer_min_amount' => $_POST['banner_offer_min_amount'],
            'banner_offer_expiry' => $_POST['banner_offer_expiry'],
            'banner_offer_status' => isset($_POST['banner_offer_status']) ? 'active' : 'inactive'
        ];
        
        // Handle Banner Image Upload
        if (isset($_FILES['banner_offer_image']) && $_FILES['banner_offer_image']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['banner_offer_image']['name'], PATHINFO_EXTENSION));
            $fileName = 'delivery-offer-' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../assets/img/banners/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            
            if (move_uploaded_file($_FILES['banner_offer_image']['tmp_name'], $uploadDir . $fileName)) {
                $settings['banner_offer_image'] = '/assets/img/banners/' . $fileName;
            }
        }

        foreach ($settings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO dg_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        header("Location: settings.php?msg=offer_success&section=offer");
        exit;
    } elseif (isset($_POST['referral_system_enabled_form'])) {
        // Save Referral Settings
        $settings = [
            'referral_system_enabled' => isset($_POST['referral_system_enabled']) ? '1' : '0',
            'referral_reward_amount' => $_POST['referral_reward_amount'],
            'referral_min_order_value' => $_POST['referral_min_order_value'],
            'referral_monthly_limit' => $_POST['referral_monthly_limit']
        ];
        
        foreach ($settings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO dg_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        header("Location: settings.php?msg=referral_success&section=referral");
        exit;
    } elseif (isset($_POST['save_smtp'])) {
        // Save SMTP Settings
        $settings = [
            'smtp_host' => $_POST['smtp_host'],
            'smtp_port' => $_POST['smtp_port'],
            'smtp_username' => $_POST['smtp_username'],
            'smtp_password' => $_POST['smtp_password'],
            'smtp_from_name' => $_POST['smtp_from_name'],
            'smtp_encryption' => $_POST['smtp_encryption']
        ];
        
        foreach ($settings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO dg_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        header("Location: settings.php?msg=email_success&section=email");
        exit;
    }
}

$pageTitle = 'Settings';
require_once __DIR__ . '/includes/header.php';

// Display Messages
$msg = $_GET['msg'] ?? '';
$active_section = $_GET['section'] ?? 'general';

if ($msg) {
    $text = "Operation successful!";
    if (strpos($msg, 'success') !== false) {
        $text = ucwords(str_replace('_', ' ', str_replace('success', 'updated', $msg)));
        echo "<script>window.onload = () => showToast('$text', 'success');</script>";
    }
}

// Use global $db_settings
$store_name = $db_settings['store_name'] ?? 'Daily Groc';
$store_email = $db_settings['store_email'] ?? 'support@dailygroc.com';
$store_address = $db_settings['store_address'] ?? '123 Grocery Lane, Market District, Bangalore - 560001';
?>

<div class="admin-grid" style="display: grid; grid-template-columns: 1fr 2fr; gap: 32px;">
    <!-- Navigation Tabs -->
    <div class="settings-sidebar anim-left" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); overflow: hidden; height: fit-content; position: sticky; top: 100px;">
        <div class="sidebar-header" style="background: var(--bg-card); border-bottom: 1px solid var(--border); padding: 24px 20px;">
            <h4 style="margin: 0; color: var(--text);">Settings</h4>
        </div>
        <div class="sidebar-menu">
            <a href="#general" class="dash-setting-row <?= $active_section === 'general' ? 'active' : '' ?>" style="padding: 16px 20px; text-decoration: none; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid var(--border);">
                <div class="ds-row-icon" style="font-size: 1.5rem;">🏪</div>
                <div class="ds-row-text">
                    <span class="ds-row-title" style="display: block; font-weight: 700; color: <?= $active_section === 'general' ? 'var(--text)' : 'var(--text-muted)' ?>;">Store info & branding</span>
                    <span class="ds-row-desc" style="display: block; font-size: 0.8rem; color: var(--text-muted);">Name, contacts & color</span>
                </div>
            </a>
            <a href="#delivery" class="dash-setting-row <?= $active_section === 'delivery' ? 'active' : '' ?>" style="padding: 16px 20px; text-decoration: none; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid var(--border);">
                <div class="ds-row-icon" style="font-size: 1.5rem;">🚚</div>
                <div class="ds-row-text">
                    <span class="ds-row-title" style="display: block; font-weight: 700; color: <?= $active_section === 'delivery' ? 'var(--text)' : 'var(--text-muted)' ?>;">Delivery</span>
                    <span class="ds-row-desc" style="display: block; font-size: 0.8rem; color: var(--text-muted);">Slots & service areas</span>
                </div>
            </a>
            <a href="#offer" class="dash-setting-row <?= $active_section === 'offer' ? 'active' : '' ?>" style="padding: 16px 20px; text-decoration: none; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid var(--border);">
                <div class="ds-row-icon" style="font-size: 1.5rem;">🎁</div>
                <div class="ds-row-text">
                    <span class="ds-row-title" style="display: block; font-weight: 700; color: <?= $active_section === 'offer' ? 'var(--text)' : 'var(--text-muted)' ?>;">Offers</span>
                    <span class="ds-row-desc" style="display: block; font-size: 0.8rem; color: var(--text-muted);">Promo banners & min. spend</span>
                </div>
            </a>
            <a href="#referral" class="dash-setting-row <?= $active_section === 'referral' ? 'active' : '' ?>" style="padding: 16px 20px; text-decoration: none; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid var(--border);">
                <div class="ds-row-icon" style="font-size: 1.5rem;">🤝</div>
                <div class="ds-row-text">
                    <span class="ds-row-title" style="display: block; font-weight: 700; color: <?= $active_section === 'referral' ? 'var(--text)' : 'var(--text-muted)' ?>;">Referral System</span>
                    <span class="ds-row-desc" style="display: block; font-size: 0.8rem; color: var(--text-muted);">Rewards & refer program</span>
                </div>
            </a>
            <a href="#email" class="dash-setting-row <?= $active_section === 'email' ? 'active' : '' ?>" style="padding: 16px 20px; text-decoration: none; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid var(--border);">
                <div class="ds-row-icon" style="font-size: 1.5rem;">📧</div>
                <div class="ds-row-text">
                    <span class="ds-row-title" style="display: block; font-weight: 700; color: <?= $active_section === 'email' ? 'var(--text)' : 'var(--text-muted)' ?>;">Email & SMTP</span>
                    <span class="ds-row-desc" style="display: block; font-size: 0.8rem; color: var(--text-muted);">OTP & Mail server config</span>
                </div>
            </a>
            <a href="#profile" class="dash-setting-row <?= $active_section === 'profile' ? 'active' : '' ?>" style="padding: 16px 20px; text-decoration: none; display: flex; align-items: center; gap: 15px;">
                <div class="ds-row-icon" style="font-size: 1.5rem;">👤</div>
                <div class="ds-row-text">
                    <span class="ds-row-title" style="display: block; font-weight: 700; color: <?= $active_section === 'profile' ? 'var(--text)' : 'var(--text-muted)' ?>;">Admin Profile</span>
                    <span class="ds-row-desc" style="display: block; font-size: 0.8rem; color: var(--text-muted);">Password & identity</span>
                </div>
            </a>
        </div>
    </div>

    <!-- Settings Content -->
    <div class="settings-content anim-up" style="animation-delay: 0.1s;">
        <!-- General Section -->
        <div id="general-section" class="admin-card <?= $active_section === 'general' ? 'active-section' : '' ?>" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 32px; margin-bottom: 24px; display: <?= $active_section === 'general' ? 'block' : 'none' ?>;">
            <h3 style="margin-bottom: 24px; color: var(--text);">General Settings</h3>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Store Name</label>
                        <input type="text" name="store_name" value="<?= htmlspecialchars($store_name) ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Support Email</label>
                        <input type="email" name="store_email" value="<?= htmlspecialchars($store_email) ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                </div>
                <div class="input-group" style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Store Address</label>
                    <textarea name="store_address" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); height: 100px; background: var(--bg-card); color: var(--text);"><?= htmlspecialchars($store_address) ?></textarea>
                </div>
                <div class="input-group" style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Primary Brand Color</label>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <input type="color" name="primary_color" value="<?= htmlspecialchars($db_settings['primary_color'] ?? '#10b981') ?>" style="width: 50px; height: 50px; border-radius: 8px; border: 1px solid #e2e8f0; cursor: pointer;">
                        <span style="font-size: 0.9rem; color: var(--text-muted);">Choose your main brand color (buttons, icons, highlights)</span>
                    </div>
                </div>
                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </div>
            </form>
        </div>

        <!-- Delivery Section -->
        <div id="delivery-section" class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 32px; margin-bottom: 24px; display: <?= $active_section === 'delivery' ? 'block' : 'none' ?>;">
            <h3 style="margin-bottom: 24px; color: var(--text);">Delivery Settings</h3>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Instant Delivery Fee (₹)</label>
                        <input type="number" name="delivery_fee_instant" value="<?= htmlspecialchars($db_settings['delivery_fee_instant'] ?? '20') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Scheduled Delivery Fee (₹)</label>
                        <input type="number" name="delivery_fee_scheduled" value="<?= htmlspecialchars($db_settings['delivery_fee_scheduled'] ?? '0') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                </div>
                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">Save Delivery Fees</button>
                </div>
            </form>
        </div>

        <!-- Banner Offer Section -->
        <div id="offer-section" class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 32px; margin-bottom: 24px; display: <?= $active_section === 'offer' ? 'block' : 'none' ?>;">
            <h3 style="margin-bottom: 24px; color: var(--text);">Promo Banner Settings</h3>
            <form method="POST" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Badge Label</label>
                        <input type="text" name="banner_offer_label" value="<?= htmlspecialchars($db_settings['banner_offer_label'] ?? 'Limited Time Offer') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Minimum Spend Amount (₹)</label>
                        <input type="number" name="banner_offer_min_amount" value="<?= htmlspecialchars($db_settings['banner_offer_min_amount'] ?? '500') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Offer Expiry Date & Time</label>
                        <input type="datetime-local" name="banner_offer_expiry" value="<?= htmlspecialchars($db_settings['banner_offer_expiry'] ?? '') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Banner Status</label>
                        <div style="display: flex; align-items: center; gap: 15px; height: 48px;">
                            <label class="switch">
                                <input type="checkbox" name="banner_offer_status" <?= ($db_settings['banner_offer_status'] ?? 'active') === 'active' ? 'checked' : '' ?>>
                                <span class="slider"></span>
                            </label>
                            <span style="font-weight: 600; color: var(--text);">Enable Offer Banner</span>
                        </div>
                    </div>
                </div>

                <div class="input-group" style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Banner Title / Message</label>
                    <input type="text" name="banner_offer_title" value="<?= htmlspecialchars($db_settings['banner_offer_title'] ?? 'Free Delivery on all orders above ₹500') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                </div>

                <div class="input-group" style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Custom Background Image (Optional)</label>
                    <div style="display: flex; align-items: center; gap: 20px;">
                        <?php if (isset($db_settings['banner_offer_image'])): ?>
                            <img src="<?= BASE_URL . $db_settings['banner_offer_image'] ?>" style="width: 120px; height: 60px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border);">
                        <?php endif; ?>
                        <input type="file" name="banner_offer_image" class="form-control" style="flex: 1; padding: 10px;">
                    </div>
                    <small style="color: var(--text-muted); display: block; margin-top: 8px;">If no image is uploaded, a default green gradient will be used. Best size: 1200x250px.</small>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">Update Offer Settings</button>
                </div>
            </form>
        </div>

        <!-- Referral Section -->
        <div id="referral-section" class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 32px; margin-bottom: 24px; display: <?= $active_section === 'referral' ? 'block' : 'none' ?>;">
            <h3 style="margin-bottom: 24px; color: var(--text);">Referral System Configuration</h3>
            <form method="POST">
                <input type="hidden" name="referral_system_enabled_form" value="1">
                
                <div class="input-group" style="margin-bottom: 24px;">
                    <label class="switch-label" style="display: flex; align-items: center; gap: 12px; cursor: pointer;">
                        <input type="checkbox" name="referral_system_enabled" <?= ($db_settings['referral_system_enabled'] ?? '0') == '1' ? 'checked' : '' ?> style="width: 20px; height: 20px; accent-color: var(--primary);">
                        <span style="font-weight: 700; color: var(--text);">Enable Referral System</span>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Reward Amount (₹)</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 15px; top: 12px; color: var(--text-muted); font-weight: 700;">₹</span>
                            <input type="number" name="referral_reward_amount" value="<?= htmlspecialchars($db_settings['referral_reward_amount'] ?? '50') ?>" class="form-control" style="width: 100%; padding: 12px 12px 12px 30px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text); font-weight: 700;" step="0.01">
                        </div>
                        <small style="color: var(--text-muted); display: block; margin-top: 6px;">Reward for Referrer & Referee.</small>
                    </div>
                    
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Min. Order Value (₹)</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 15px; top: 12px; color: var(--text-muted); font-weight: 700;">₹</span>
                            <input type="number" name="referral_min_order_value" value="<?= htmlspecialchars($db_settings['referral_min_order_value'] ?? '300') ?>" class="form-control" style="width: 100%; padding: 12px 12px 12px 30px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text); font-weight: 700;" step="0.01">
                        </div>
                        <small style="color: var(--text-muted); display: block; margin-top: 6px;">Min. spend for rewards.</small>
                    </div>

                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Monthly Limit (₹)</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 15px; top: 12px; color: var(--text-muted); font-weight: 700;">₹</span>
                            <input type="number" name="referral_monthly_limit" value="<?= htmlspecialchars($db_settings['referral_monthly_limit'] ?? '1000') ?>" class="form-control" style="width: 100%; padding: 12px 12px 12px 30px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text); font-weight: 700;" step="0.01">
                        </div>
                        <small style="color: var(--text-muted); display: block; margin-top: 6px;">Max earnings/user/month.</small>
                    </div>
                </div>

                <div style="background: var(--primary-light); padding: 16px; border-radius: 12px; border: 1px solid var(--primary); display: flex; gap: 12px; align-items: flex-start; margin-bottom: 30px;">
                    <span style="font-size: 1.2rem;">💡</span>
                    <p style="margin: 0; font-size: 0.85rem; color: var(--text); line-height: 1.5;">
                        <strong>How it works:</strong> Once a referred user places their first order above the minimum value, both the referrer and the new user will receive the reward amount in their Daily Groc wallet automatically upon delivery.
                    </p>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">Save Referral Settings</button>
                    <button type="button" class="btn btn-outline" style="border-color: #ef4444; color: #ef4444;">Reset to Default</button>
                </div>
            </form>
        </div>
        <!-- Email & SMTP Section -->
        <div id="email-section" class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 32px; margin-bottom: 24px; display: <?= $active_section === 'email' ? 'block' : 'none' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                <div>
                    <h3 style="margin: 0; color: var(--text);">Email & SMTP Settings</h3>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 5px;">Configure your server to send OTP and transactional emails.</p>
                </div>
                <div style="background: var(--primary-light); color: var(--primary); padding: 8px 16px; border-radius: 12px; font-size: 0.8rem; font-weight: 700;">
                    Status: <?= !empty($db_settings['smtp_host'] ?? '') ? '✅ Configured' : '⚠️ Offline' ?>
                </div>
            </div>
            
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">SMTP Host</label>
                        <input type="text" name="smtp_host" value="<?= htmlspecialchars($db_settings['smtp_host'] ?? 'smtp.gmail.com') ?>" placeholder="e.g. smtp.sendgrid.net" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">SMTP Port</label>
                        <input type="number" name="smtp_port" value="<?= htmlspecialchars($db_settings['smtp_port'] ?? '587') ?>" placeholder="587 / 465" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">SMTP Username (User Email)</label>
                        <input type="text" name="smtp_username" value="<?= htmlspecialchars($db_settings['smtp_username'] ?? '') ?>" placeholder="example@mail.com" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">SMTP Password (or API Key)</label>
                        <input type="password" name="smtp_password" value="<?= htmlspecialchars($db_settings['smtp_password'] ?? '') ?>" placeholder="••••••••" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">From Name</label>
                        <input type="text" name="smtp_from_name" value="<?= htmlspecialchars($db_settings['smtp_from_name'] ?? 'Daily Groc') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Encryption</label>
                        <select name="smtp_encryption" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                            <option value="tls" <?= ($db_settings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (Recommended)</option>
                            <option value="ssl" <?= ($db_settings['smtp_encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' ?>>SSL (Port 465)</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" name="save_smtp" class="btn btn-primary">Save Mail Configuration</button>
                </div>
            </form>
        </div>
        <!-- Admin Profile Section -->
        <div id="profile-section" class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 32px; margin-bottom: 24px; display: <?= $active_section === 'profile' ? 'block' : 'none' ?>;">
            <h3 style="margin-bottom: 24px; color: var(--text);">Admin Profile</h3>
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px;">
                <img src="<?= $admin['profile_photo'] ?: 'https://ui-avatars.com/api/?name='.urlencode($admin['name']).'&background=10b981&color=fff' ?>" style="width: 80px; height: 80px; border-radius: 20px; object-fit: cover;">
                <div>
                    <h4 style="margin: 0; font-size: 1.2rem; color: var(--text);"><?= htmlspecialchars($admin['name']) ?></h4>
                    <p style="color: var(--text-muted); margin: 4px 0; font-size: 0.9rem;"><?= htmlspecialchars($admin['email']) ?></p>
                    <span class="badge badge-success">Administrator</span>
                </div>
            </div>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Display Name</label>
                        <input type="text" name="admin_name" value="<?= htmlspecialchars($admin['name']) ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                    <div class="input-group">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-muted); margin-bottom: 8px;">Phone Number</label>
                        <input type="text" name="admin_phone" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>" class="form-control" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text);">
                    </div>
                </div>
                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                    <button type="button" class="btn btn-outline" style="border-color: #ef4444; color: #ef4444;" onclick="location.href='/admin/logout.php'">Logout Session</button>
                </div>
            </form>
        </div>
        </div>
    </div>

</div>

<script>
document.querySelectorAll('.dash-setting-row').forEach(row => {
    row.addEventListener('click', (e) => {
        e.preventDefault();
        document.querySelectorAll('.dash-setting-row').forEach(r => {
            r.classList.remove('active');
            r.querySelector('.ds-row-title').style.color = 'var(--text-muted)';
        });
        row.classList.add('active');
        row.querySelector('.ds-row-title').style.color = 'var(--text)';
        
        // Tab switching logic
        const target = row.getAttribute('href').replace('#', '');
        document.querySelectorAll('.admin-card').forEach(sec => {
            if (sec.id.includes(target)) {
                sec.style.display = 'block';
            } else if (sec.id.includes('-section')) {
                sec.style.display = 'none';
            }
        });
    });
});
</script>

<style>
/* Toggle Switch Styles */
.switch { position: relative; display: inline-block; width: 44px; height: 24px; }
.switch input { opacity: 0; width: 0; height: 0; }
.slider { position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .4s; border-radius: 24px; }
.slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
input:checked + .slider { background-color: var(--primary); }
input:checked + .slider:before { transform: translateX(20px); }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
