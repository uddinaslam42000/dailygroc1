<?php
require_once __DIR__ . '/../../includes/config.php';

// Authentication Check
if (!isset($_SESSION['vendor'])) {
    header('Location: login.php');
    exit;
}

$vendor = $_SESSION['vendor'];
$page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Vendor Dashboard' ?> | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3498db;
            --secondary: #2980b9;
            --success: #2ecc71;
            --warning: #f1c40f;
            --danger: #e74c3c;
            --dark: #1e293b;
            --light: #f8fafc;
            --sidebar-width: 260px;
            --card-bg: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.1);
        }

        * { margin:0; padding:0; box-sizing:border-box; font-family:'Outfit',sans-serif; }
        body { background:#0f172a; color:#f8fafc; overflow-x:hidden; }

        /* Sidebar Styling */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: #1e293b;
            position: fixed;
            left: 0;
            top: 0;
            border-right: 1px solid var(--border);
            padding: 20px;
            z-index: 100;
            transition: 0.3s;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            margin-bottom: 30px;
        }

        .logo-img {
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .nav-list { list-style: none; }
        .nav-item { margin-bottom: 5px; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 12px;
            transition: 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(52, 152, 219, 0.1);
            color: var(--primary);
        }
        .nav-link i { width: 20px; font-size: 1.1rem; }

        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            min-height: 100vh;
            transition: 0.3s;
        }

        /* Header */
        .top-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .shop-info {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--card-bg);
            padding: 8px 16px;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        .shop-logo {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            object-fit: cover;
        }

        /* Cards and Layouts */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px;
            backdrop-filter: blur(10px);
        }

        .btn {
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--secondary); transform: translateY(-2px); }

        .badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-success { background: rgba(46, 204, 113, 0.1); color: #2ecc71; }
        .badge-warning { background: rgba(241, 196, 15, 0.1); color: #f1c40f; }

        @media (max-width: 991px) {
            .sidebar { 
                left: -260px; 
                width: 260px !important;
                z-index: 1000;
                box-shadow: 15px 0 30px rgba(0,0,0,0.5);
                transition: 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            }
            .sidebar.active { left: 0; }
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0; left: 0; right: 0; bottom: 0;
                background: rgba(0,0,0,0.7);
                backdrop-filter: blur(5px);
                z-index: 999;
            }
            .sidebar-overlay.active { display: block; }
            .main-content { margin-left: 0; padding: 15px 15px 80px; }
            #toggleSidebar { display: block !important; }
            .responsive-grid { grid-template-columns: 1fr !important; gap: 15px !important; }
            .mobile-bottom-nav { display: flex !important; }
        }

        .mobile-bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 65px;
            background: #1e293b;
            border-top: 1px solid var(--border);
            z-index: 1001;
            justify-content: space-around;
            align-items: center;
            padding: 0 10px;
            box-shadow: 0 -10px 20px rgba(0,0,0,0.2);
        }

        .m-nav-item {
            text-align: center;
            color: #94a3b8;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 0.7rem;
            flex: 1;
        }

        .m-nav-item.active { color: var(--primary); }
        .m-nav-item i { font-size: 1.2rem; }

        @media (max-width: 576px) {
            .sidebar { width: 260px !important; max-width: 85%; }
            .top-nav { flex-direction: row; justify-content: space-between; gap: 0; }
            .shop-info div { display: none; }
            .shop-info { padding: 5px; border-radius: 50%; }
            .stat-card { padding: 18px !important; }
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
    <div class="logo">
        <div class="logo-img">V</div>
        <div style="line-height: 1.2;">
            <div style="font-weight: bold; font-size: 1.1rem; color: #fff;">Vendor</div>
            <div style="font-size: 0.75rem; color: #64748b;">Daily Groc Panel</div>
        </div>
    </div>

    <nav class="nav-list">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?= $page == 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="products.php" class="nav-link <?= $page == 'products.php' ? 'active' : '' ?>">
                <i class="fas fa-shopping-basket"></i> My Products
            </a>
        </li>
        <li class="nav-item">
            <a href="orders.php" class="nav-link <?= $page == 'orders.php' ? 'active' : '' ?>">
                <i class="fas fa-shopping-bag"></i> Orders
            </a>
        </li>
        <li class="nav-item">
            <a href="counter_bill.php" class="nav-link <?= $page == 'counter_bill.php' ? 'active' : '' ?>">
                <i class="fas fa-cash-register"></i> Counter Billing
            </a>
        </li>
        <li class="nav-item">
            <a href="earnings.php" class="nav-link <?= $page == 'earnings.php' ? 'active' : '' ?>">
                <i class="fas fa-wallet"></i> Wallet
            </a>
        </li>
        <li class="nav-item">
            <a href="profile.php" class="nav-link <?= $page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-store"></i> Shop Profile
            </a>
        </li>
        <li class="nav-item">
            <a href="analytics.php" class="nav-link <?= $page == 'analytics.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Analytics
            </a>
        </li>
        <li class="nav-item">
            <a href="documents.php" class="nav-link <?= $page == 'documents.php' ? 'active' : '' ?>">
                <i class="fas fa-file-invoice"></i> Verification Docs
            </a>
        </li>
        <li class="nav-item" style="margin-top: 30px;">
            <a href="logout.php" class="nav-link" style="color: #ef4444;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<main class="main-content">
    <header class="top-nav">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button id="toggleSidebar" style="background: none; border: none; color: white; cursor: pointer; font-size: 1.2rem; display: none;"><i class="fas fa-bars"></i></button>
            <h2 style="font-weight: 600;"><?= $pageTitle ?? 'Overview' ?></h2>
        </div>
        
        <div style="display: flex; align-items: center; gap: 20px;">
            <!-- Notification Bell -->
            <div style="position: relative; cursor: pointer;" id="notifBell">
                <i class="far fa-bell" style="font-size: 1.3rem; color: #94a3b8;"></i>
                <span id="notifBadge" style="position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; width: 18px; height: 18px; border-radius: 50%; display: none; align-items: center; justify-content: center; font-size: 0.65rem; font-weight: 700; border: 2px solid #0f172a;">0</span>
                
                <!-- Notification Dropdown (Hidden by default) -->
                <div id="notifDropdown" class="card" style="display: none; position: absolute; top: 100%; right: 0; width: 300px; margin-top: 15px; z-index: 2000; padding: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <h4 style="font-weight: 600; font-size: 0.9rem;">Notifications</h4>
                        <button id="clearNotifs" style="background: none; border: none; color: var(--primary); font-size: 0.75rem; cursor: pointer;">Clear All</button>
                    </div>
                    <div id="notifList" style="max-height: 300px; overflow-y: auto;">
                        <div style="text-align: center; color: #64748b; padding: 20px; font-size: 0.85rem;">No new notifications</div>
                    </div>
                </div>
            </div>

            <div class="shop-info">
                <?php if ($vendor['shop_logo']): ?>
                    <img src="/uploads/vendor_logos/<?= $vendor['shop_logo'] ?>" class="shop-logo" id="topShopLogo" alt="Logo">
                <?php endif; ?>
                <div>
                    <div style="font-weight: 600; font-size: 0.9rem;" id="topShopName"><?= htmlspecialchars($vendor['shop_name']) ?></div>
                    <div id="verifyStatusBadge" style="font-size: 0.65rem; margin-top: 2px;">
                        <span class="badge" style="background: rgba(241, 196, 15, 0.1); color: #f1c40f; padding: 2px 6px; font-size: 0.6rem;">PENDING</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="mobile-bottom-nav">
        <a href="index.php" class="m-nav-item <?= $page == 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i>
            <span>Home</span>
        </a>
        <a href="products.php" class="m-nav-item <?= $page == 'products.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-basket"></i>
            <span>Products</span>
        </a>
        <a href="orders.php" class="m-nav-item <?= $page == 'orders.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-bag"></i>
            <span>Orders</span>
        </a>
        <a href="earnings.php" class="m-nav-item <?= $page == 'earnings.php' ? 'active' : '' ?>">
            <i class="fas fa-wallet"></i>
            <span>Wallet</span>
        </a>
        <a href="javascript:void(0)" id="openMobileMenu" class="m-nav-item">
            <i class="fas fa-bars"></i>
            <span>Menu</span>
        </a>
    </div>
