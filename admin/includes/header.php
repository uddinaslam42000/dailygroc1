<?php
require_once __DIR__ . '/../../includes/config.php';

if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Dashboard' ?> — Daily Groc</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>admin/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logo.png">
    <link rel="shortcut icon" href="<?= BASE_URL ?>images/logo.png" type="image/x-icon">
    <script>
        function darkenColor(hex, percent) {
            let r = parseInt(hex.slice(1, 3), 16);
            let g = parseInt(hex.slice(3, 5), 16);
            let b = parseInt(hex.slice(5, 7), 16);
            r = Math.floor(r * (100 - percent) / 100);
            g = Math.floor(g * (100 - percent) / 100);
            b = Math.floor(b * (100 - percent) / 100);
            return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
        }
        // Critical: Set theme immediately before page renders
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
        const savedColor = '<?= $db_settings['primary_color'] ?? "#10b981" ?>';
        document.documentElement.style.setProperty('--primary', savedColor);
        document.documentElement.style.setProperty('--primary-light', savedColor + '22');
        document.documentElement.style.setProperty('--primary-dark', darkenColor(savedColor, 20));
        const BASE_URL = '<?= BASE_URL ?>';

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const main = document.querySelector('.admin-main');
            if (sidebar) {
                sidebar.classList.toggle('active');
                sidebar.classList.toggle('collapsed');
                if (main) main.classList.toggle('sidebar-collapsed');
            }
        }

        function exportCurrentTable(format) {
            const table = document.querySelector('.admin-table');
            if (!table) {
                alert('No data table found on this page to export.');
                return;
            }

            if (format === 'pdf') {
                window.print();
                return;
            }

            let content = "";
            let filename = "Report_" + new Date().toISOString().slice(0,10);
            
            if (format === 'csv') {
                const rows = Array.from(table.querySelectorAll('tr'));
                content = rows.map(row => 
                    Array.from(row.querySelectorAll('th, td'))
                    .map(cell => `"${cell.innerText.replace(/"/g, '""')}"`)
                    .join(",")
                ).join("\n");
                
                const blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.setAttribute("download", filename + ".csv");
                document.body.appendChild(link);
                link.click();
            } else if (format === 'word') {
                content = `<html><head><meta charset="utf-8"></head><body>${table.outerHTML}</body></html>`;
                const blob = new Blob(['\ufeff', content], { type: 'application/msword' });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.setAttribute("download", filename + ".doc");
                document.body.appendChild(link);
                link.click();
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="<?= BASE_URL ?>js/app.js" defer></script>
    <script>
        async function updateAdminNotifications() {
            try {
                const response = await fetch('<?= BASE_URL ?>admin/api/dashboard_stats.php');
                const data = await response.json();
                if (data.metrics) {
                    const badge = document.getElementById('payout-badge-sidebar');
                    if (badge) {
                        if (data.metrics.pending_withdrawals > 0) {
                            badge.innerText = data.metrics.pending_withdrawals;
                            badge.style.display = 'inline-block';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                }
            } catch (e) {
                console.error("Notification sync error");
            }
        }
        setInterval(updateAdminNotifications, 5000); // Check every 5 seconds
        document.addEventListener('DOMContentLoaded', updateAdminNotifications);
    </script>
</head>
<body class="admin-body">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="sidebar-logo">
                <img src="<?= BASE_URL ?>images/logo.png" alt="Logo" style="height: 48px; width: auto; max-width: 100%; filter: brightness(1) invert(0);">
            </a>
        </div>
        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-text">Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>admin/analytics.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span>
                <span class="nav-text">Analytics</span>
            </a>
            <a href="<?= BASE_URL ?>admin/homepage_layout.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'homepage_layout.php' ? 'active' : '' ?>">
                <span class="nav-icon">🏗️</span>
                <span class="nav-text">Homepage Layout</span>
            </a>
            <a href="<?= BASE_URL ?>admin/for_you.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'for_you.php' ? 'active' : '' ?>">
                <span class="nav-icon">✨</span>
                <span class="nav-text">Home Sections</span>
            </a>
            <a href="<?= BASE_URL ?>admin/orders.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
                <span class="nav-icon">🛍️</span>
                <span class="nav-text">Orders</span>
            </a>
            <a href="<?= BASE_URL ?>admin/products.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
                <span class="nav-icon">📦</span>
                <span class="nav-text">Products</span>
            </a>
            <a href="<?= BASE_URL ?>admin/categories.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
                <span class="nav-icon">📂</span>
                <span class="nav-text">Categories</span>
            </a>
            <a href="<?= BASE_URL ?>admin/banners.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'banners.php' ? 'active' : '' ?>">
                <span class="nav-icon">📸</span>
                <span class="nav-text">Home Slider</span>
            </a>
            <a href="<?= BASE_URL ?>admin/users.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span>
                <span class="nav-text">Users</span>
            </a>
            <a href="<?= BASE_URL ?>admin/riders.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'riders.php' ? 'active' : '' ?>">
                <span class="nav-icon">🛵</span>
                <span class="nav-text">Riders</span>
            </a>
            <a href="<?= BASE_URL ?>admin/vendors.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'vendors.php' ? 'active' : '' ?>">
                <span class="nav-icon">🏬</span>
                <span class="nav-text">Vendors</span>
            </a>
            <a href="<?= BASE_URL ?>admin/payouts.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'payouts.php' ? 'active' : '' ?>">
                <span class="nav-icon">💳</span>
                <span class="nav-text">Vendor Payouts</span>
            </a>
            <a href="<?= BASE_URL ?>admin/earnings_config.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'earnings_config.php' ? 'active' : '' ?>">
                <span class="nav-icon">💰</span>
                <span class="nav-text">Earnings Config</span>
            </a>
            <a href="<?= BASE_URL ?>admin/earnings_report.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'earnings_report.php' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-text">Earnings Report</span>
            </a>
            <a href="<?= BASE_URL ?>admin/withdrawals.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'withdrawals.php' ? 'active' : '' ?>">
                <span class="nav-icon">💸</span>
                <span class="nav-text">Rider Payouts</span>
                <span id="payout-badge-sidebar" class="badge badge-warning" style="margin-left:auto; display:none; padding: 2px 6px; font-size: 0.7rem;">0</span>
            </a>
            <a href="<?= BASE_URL ?>admin/manage_offers.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'manage_offers.php' ? 'active' : '' ?>">
                <span class="nav-icon">🎁</span>
                <span class="nav-text">Delivery Offers</span>
            </a>
            <a href="<?= BASE_URL ?>admin/pincodes.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pincodes.php' ? 'active' : '' ?>">
                <span class="nav-icon">📍</span>
                <span class="nav-text">Delivery Pincodes</span>
            </a>
            <a href="<?= BASE_URL ?>admin/settings.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">
                <span class="nav-icon">⚙️</span>
                <span class="nav-text">Settings</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="<?= BASE_URL ?>admin/logout.php" class="nav-link logout">
                <span class="nav-icon">🚪</span>
                <span class="nav-text">Logout</span>
            </a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-header">
            <div class="header-left">
                <button type="button" class="menu-toggle" onclick="toggleSidebar()" style="position:relative; z-index:10;">☰</button>
                <h2 class="header-title"><?= $pageTitle ?? 'Dashboard' ?></h2>
            </div>
            <div class="header-right">
                <!-- Multi-format Export Dropdown -->
                <div class="export-dropdown" style="position:relative;">
                    <button type="button" class="btn btn-outline" style="border-radius:12px; font-weight:700; display:flex; align-items:center; gap:8px; height:44px; padding: 0 15px;">
                        📥 <span class="is-desktop">Export Data</span>
                    </button>
                    <div class="export-menu">
                        <button type="button" onclick="exportCurrentTable('csv')">📊 Excel (.csv)</button>
                        <button type="button" onclick="exportCurrentTable('word')">📝 Word (.doc)</button>
                        <button type="button" onclick="exportCurrentTable('pdf')">📄 PDF (Print)</button>
                    </div>
                </div>

                <button type="button" class="theme-toggle-admin" onclick="toggleTheme()" style="background: var(--bg); border: 2px solid var(--border); border-radius: 12px; width: 44px; height: 44px; font-size: 1.2rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: var(--transition); position:relative; z-index:10;">
                    🌓
                </button>
                <!-- Profile Dropdown -->
                <div class="profile-dropdown" style="position:relative;">
                    <div class="header-user" style="cursor:pointer; padding: 5px 10px; border-radius: 12px; transition: all 0.2s; border: 1px solid transparent;">
                        <span class="is-desktop" style="margin-right:8px;">Admin: <strong><?= htmlspecialchars($_SESSION['admin_user']['name']) ?></strong></span>
                        <div style="position:relative; width:38px; height:38px;">
                            <img src="<?= $_SESSION['admin_user']['profile_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($_SESSION['admin_user']['name']).'&background=10b981&color=fff&bold=true&format=svg' ?>" alt="P" style="width:100%; height:100%; border-radius:50%; object-fit:cover; border: 2px solid var(--border); box-shadow: var(--shadow-sm);">
                            <span style="position:absolute; bottom:0; right:0; width:10px; height:10px; background:#10b981; border:2px solid var(--bg-card); border-radius:50%;"></span>
                        </div>
                    </div>
                    <div class="profile-menu">
                        <div class="menu-info is-mobile" style="padding:12px; border-bottom:1px solid var(--border); margin-bottom:5px;">
                            <div style="font-weight:700; color:var(--text);"><?= htmlspecialchars($_SESSION['admin_user']['name']) ?></div>
                            <div style="font-size:0.75rem; color:var(--text-muted);">Administrator</div>
                        </div>
                        <a href="<?= BASE_URL ?>admin/settings.php">⚙️ Settings</a>
                        <a href="<?= BASE_URL ?>admin/logout.php" class="logout-link" style="color:#ef4444;">🚪 Logout</a>
                    </div>
                </div>
            </div>
        </header>
        <div class="admin-content">
