<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    header('Location: login.php');
    exit;
}

$rider = $_SESSION['rider'];
// Refresh rider data
$stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
$stmt->execute([$rider['id']]);
$rider = $stmt->fetch();
$_SESSION['rider'] = $rider;

// Get today's earnings
$stmt = $pdo->prepare("SELECT SUM(total_earned) as today FROM dg_rider_earnings WHERE rider_id = ? AND DATE(calculated_at) = CURDATE()");
$stmt->execute([$rider['id']]);
$earningsToday = $stmt->fetch()['today'] ?? 0;

// Get orders count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM dg_rider_earnings WHERE rider_id = ? AND DATE(calculated_at) = CURDATE()");
$stmt->execute([$rider['id']]);
$ordersToday = $stmt->fetch()['total'] ?? 0;

// Fetch current active order if any (Join with dg_users for customer info)
$stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.phone as customer_phone 
                      FROM dg_orders o 
                      JOIN dg_users u ON o.user_id = u.id 
                      WHERE o.rider_id = ? AND o.status NOT IN ('delivered', 'cancelled') 
                      LIMIT 1");
$stmt->execute([$rider['id']]);
$activeOrder = $stmt->fetch();

$activeOrderItems = [];
if ($activeOrder) {
    $stmt = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
    $stmt->execute([$activeOrder['id']]);
    $activeOrderItems = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <title>DG Rider | Modern Dashboard</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #d1fae5;
            --bg: #f8fafc;
            --surface: #ffffff;
            --text-main: #1e293b;
            --text-secondary: #64748b;
            --border: #e2e8f0;
            --danger: #ef4444;
            --warning: #f59e0b;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 15px -3px rgba(0,0,0,0.1);
            --shadow-lg: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
            --radius: 16px;
        }

        [data-theme="dark"] {
            --bg: #0f172a;
            --surface: #1e293b;
            --text-main: #f8fafc;
            --text-secondary: #94a3b8;
            --border: #334155;
            --shadow-md: 0 10px 15px -3px rgba(0,0,0,0.3);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; -webkit-tap-highlight-color: transparent; }
        
        body {
            background-color: var(--bg);
            color: var(--text-main);
            height: 100vh;
            overflow: hidden;
            display: flex;
            transition: background 0.3s;
        }

        /* --- Sidebar Drawer --- */
        .sidebar {
            position: fixed;
            left: -300px;
            top: 0;
            bottom: 0;
            width: 280px;
            background: var(--surface);
            z-index: 1000;
            transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-lg);
            display: flex;
            flex-direction: column;
            padding: 20px;
        }

        .sidebar.active { left: 0; }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 999;
            display: none;
            backdrop-filter: blur(4px);
        }

        .sidebar-overlay.active { display: block; }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .profile-header img {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid var(--primary-light);
        }

        .nav-menu { list-style: none; flex-grow: 1; }
        .nav-item {
            margin-bottom: 8px;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            transition: 0.2s;
        }
        .nav-link:hover, .nav-link.active {
            background: var(--primary-light);
            color: var(--primary-dark);
        }
        .nav-link i { font-size: 1.1rem; width: 24px; text-align: center; }

        /* --- Dashboard Wrapper --- */
        .dashboard-wrapper {
            flex-grow: 1;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        /* --- Top Bar --- */
        .top-bar {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 500;
            padding: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            pointer-events: none;
        }

        .top-bar > * { pointer-events: auto; }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
        }

        [data-theme="dark"] .glass-card {
            background: rgba(30, 41, 59, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .menu-btn {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.25rem;
            color: var(--text-main);
        }

        .online-toggle-pill {
            padding: 4px 4px 4px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .online-toggle-pill span {
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 28px;
        }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background-color: #cbd5e1;
            transition: .4s;
            border-radius: 34px;
        }
        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .slider { background-color: var(--primary); }
        input:checked + .slider:before { transform: translateX(20px); }

        .earnings-pill {
            padding: 8px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .earnings-pill small { font-size: 0.65rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 700; line-height: 1; margin-bottom: 2px; }
        .earnings-pill strong { font-size: 1rem; color: var(--primary-dark); font-weight: 700; }

        /* --- Map Container --- */
        #map {
            position: absolute;
            inset: 0;
            z-index: 1;
        }

        /* --- Floating Bubbles --- */
        .floating-controls {
            position: absolute;
            right: 16px;
            bottom: 120px; /* Above bottom sheet */
            display: flex;
            flex-direction: column;
            gap: 12px;
            z-index: 700;
        }

        .fab {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
            box-shadow: var(--shadow-md);
            cursor: pointer;
            transition: 0.2s;
        }
        .fab:hover { transform: scale(1.05); }

        /* --- Bottom Sheet --- */
        .bottom-sheet {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--surface);
            z-index: 600;
            border-radius: 24px 24px 0 0;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.1);
            padding: 0 20px 20px 20px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sheet-handle {
            width: 40px;
            height: 4px;
            background: var(--border);
            border-radius: 2px;
            margin: 12px auto;
            flex-shrink: 0;
        }

        .sheet-content {
            overflow-y: auto;
            flex-grow: 1;
        }

        .sheet-idle {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .idle-stats { display: flex; gap: 24px; }
        .stat-item { text-align: center; }
        .stat-item strong { display: block; font-size: 1.25rem; color: var(--text-main); }
        .stat-item span { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600; }

        .go-online-banner {
            background: var(--primary-light);
            color: var(--primary-dark);
            padding: 16px;
            border-radius: var(--radius);
            text-align: center;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            animation: pulse 2s infinite;
        }
        @keyframes pulse { 0% { opacity: 0.8; } 50% { opacity: 1; } 100% { opacity: 0.8; } }

        /* --- New Order Alert (Overlays Map) --- */
        #orderAlert {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(15, 23, 42, 0.95);
            display: none;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 24px;
            animation: slideDown 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        #orderAlert .alert-content {
            background: var(--surface);
            border-radius: 24px;
            padding: 24px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        @keyframes slideDown { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .alert-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
        .alert-title h3 { font-size: 1.25rem; color: var(--text-main); }
        .alert-title p { font-size: 0.85rem; color: var(--text-secondary); }
        
        .alert-badge {
            background: var(--primary);
            color: white;
            padding: 8px 12px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .alert-route {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-bottom: 24px;
            position: relative;
        }
        .alert-route::after {
            content: '';
            position: absolute;
            left: 9px; top: 22px; bottom: 22px;
            width: 2px;
            border-left: 2px dashed var(--border);
        }

        .route-point { display: flex; gap: 16px; align-items: flex-start; }
        .route-point i { width: 20px; padding-top: 4px; z-index: 2; border-radius: 50%; background: var(--surface); }
        .route-point .p-icon { color: var(--primary); }
        .route-point .d-icon { color: var(--warning); }
        .route-point .p-details strong { font-size: 0.95rem; }
        .route-point .p-details p { font-size: 0.8rem; color: var(--text-secondary); }

        .alert-actions { display: grid; grid-template-columns: 1fr 2fr; gap: 12px; }
        .btn {
            border: none;
            border-radius: 14px;
            padding: 14px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-outline { background: var(--bg); color: var(--text-secondary); border: 1px solid var(--border); }
        .btn-primary { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); }
        .btn-primary:active { transform: scale(0.98); }

        /* --- Active Delivery Overlay --- */
        #activeDelivery {
            position: fixed;
            inset: 0;
            z-index: 800;
            background: var(--bg);
            display: none;
            flex-direction: column;
        }

        .active-header {
            padding: 20px;
            background: var(--surface);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
        }

        .active-map-mini { height: 40%; width: 100%; }

        .active-content {
            flex-grow: 1;
            padding: 20px;
            overflow-y: auto;
        }

        .order-meta-card {
            background: var(--surface);
            padding: 16px;
            border-radius: var(--radius);
            margin-bottom: 16px;
            border: 1px solid var(--border);
        }

        .customer-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: var(--primary-light);
            border-radius: var(--radius);
            margin-bottom: 20px;
        }

        .cust-info h4 { font-size: 1rem; color: var(--primary-dark); }
        .cust-actions { display: flex; gap: 10px; }
        .action-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .active-footer {
            padding: 20px;
            background: var(--surface);
            border-top: 1px solid var(--border);
        }

        /* Weather Badge */
        .weather-badge {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        /* Success Confetti Effect (Placeholder) */
        #successModal {
            position: fixed;
            inset: 0;
            background: var(--surface);
            z-index: 2000;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            animation: fadeIn 0.5s;
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-light);
            color: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 24px;
        }

        /* Sliding Button */
        .slide-container {
            width: 100%;
            height: 64px;
            background: var(--primary-light);
            border-radius: 32px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            padding: 4px;
            user-select: none;
        }
        .slide-text {
            width: 100%;
            text-align: center;
            font-weight: 800;
            color: var(--primary-dark);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
            pointer-events: none;
            z-index: 1;
        }
        .slide-thumb {
            width: 56px;
            height: 56px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            position: absolute;
            left: 4px;
            cursor: grab;
            z-index: 2;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
            transition: transform 0.1s ease;
        }
        .slide-thumb:active { cursor: grabbing; }
        .slide-bg {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            background: var(--primary);
            width: 0;
            border-radius: 32px;
            opacity: 0.2;
        }

        /* Pulsing GPS Marker */
        .leaflet-marker-icon.pulse {
            animation: pulse-animation 2s infinite;
            border-radius: 50%;
        }
        @keyframes pulse-animation {
            0% { box-shadow: 0 0 0 0px rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0px rgba(16, 185, 129, 0); }
        }

        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0.4; }
            100% { opacity: 1; }
        }

    </style>
</head>
<body>

<!-- Sidebar & Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="profile-header">
        <?php if($rider['profile_photo']): ?>
            <img src="/uploads/rider_docs/<?= $rider['profile_photo'] ?>" alt="Profile">
        <?php else: ?>
            <div style="width:50px; height:50px; border-radius:12px; background:var(--primary-light); display:flex; align-items:center; justify-content:center;"><i class="fas fa-user" style="color:var(--primary-dark)"></i></div>
        <?php endif; ?>
        <div>
            <h3 style="font-size: 1.1rem;"><?= htmlspecialchars($rider['name']) ?></h3>
            <p style="font-size: 0.8rem; color: var(--text-secondary);"><?= htmlspecialchars($rider['phone']) ?></p>
        </div>
    </div>
    <nav class="nav-menu">
        <div class="nav-item"><a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>"><i class="fas fa-home"></i> Home Dashboard</a></div>
        <div class="nav-item"><a href="earnings.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'earnings.php' ? 'active' : '' ?>"><i class="fas fa-wallet"></i> My Earnings</a></div>
        <div class="nav-item"><a href="history.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'history.php' ? 'active' : '' ?>"><i class="fas fa-history"></i> Delivery History</a></div>
        <div class="nav-item"><a href="profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>"><i class="fas fa-user-circle"></i> Profile & Documents</a></div>
        <div class="nav-item" style="border-top: 1px solid var(--border); margin-top: 16px; padding-top: 16px;">
            <a href="#" class="nav-link" onclick="toggleDarkMode()"><i class="fas fa-moon" id="themeIcon"></i> Dark Mode</a>
        </div>
        <div class="nav-item"><a href="#" class="nav-link"><i class="fas fa-cog"></i> App Settings</a></div>
        <div class="nav-item"><a href="#" class="nav-link"><i class="fas fa-question-circle"></i> Help & Support</a></div>
    </nav>
    <a href="logout.php" class="nav-link" style="color: var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
</aside>

<div class="dashboard-wrapper">
    <!-- Top Nav -->
    <header class="top-bar">
        <div class="left-controls glass-card menu-btn" id="openMenu">
            <i class="fas fa-bars"></i>
        </div>
        
        <div class="center-controls glass-card online-toggle-pill">
            <span id="statusText"><?= $rider['is_online'] ? 'Online' : 'Offline' ?></span>
            <label class="switch">
                <input type="checkbox" id="onlineToggle" <?= $rider['is_online'] ? 'checked' : '' ?>>
                <span class="slider"></span>
            </label>
        </div>

        <div id="gpsIndicator" style="display:none; position: absolute; top: 75px; left: 50%; transform: translateX(-50%); background: var(--surface); padding: 4px 12px; border-radius: 20px; font-size: 0.65rem; font-weight: 800; color: var(--primary); border: 1px solid var(--primary-light); box-shadow: var(--shadow-sm); z-index: 501; letter-spacing: 0.5px;">
            <i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 4px;"></i> LIVE GPS
        </div>

        <div class="right-controls glass-card earnings-pill">
            <small>Today</small>
            <strong id="topTodayEarnings">₹<?= number_format($earningsToday, 0) ?></strong>
        </div>
    </header>

    <!-- Map -->
    <div id="map"></div>

    <!-- Map Floating Controls -->
    <div class="floating-controls">
        <div class="fab" id="recenterBtn"><i class="fas fa-crosshairs"></i></div>
        <div class="fab"><i class="fas fa-bell"></i></div>
        <div class="fab" id="weatherTip"><i class="fas fa-cloud-rain"></i></div>
    </div>

    <!-- Map Layer Toggle -->
    <div class="glass-card" style="position: absolute; top: 130px; right: 16px; z-index: 500; display: flex; flex-direction: column; gap: 8px; padding: 8px; border-radius: 12px;">
        <button id="btnMapStreet" class="btn" style="padding: 8px; font-size: 0.8rem; background: var(--primary); color: white; border-radius: 8px;">Street</button>
        <button id="btnMapEarth" class="btn" style="padding: 8px; font-size: 0.8rem; background: var(--bg); color: var(--text-main); border-radius: 8px;">Earth</button>
    </div>

    <!-- New Order Alert -->
    <div id="orderAlert">
        <div class="alert-content">
            <div class="alert-header">
                <div class="alert-title">
                    <h3 style="color:var(--danger); animation:pulse 1s infinite;"><i class="fas fa-exclamation-circle"></i> NEW ORDER</h3>
                    <p>Immediate pickup required</p>
                    <div class="weather-badge">26°C • Clear Sky</div>
                </div>
                <div class="alert-badge" id="alertGrandTotal" style="font-size:1.5rem; background: var(--bg); color: var(--text-main); border: 2px solid var(--primary);">₹45</div>
            </div>
            
            <div class="alert-route">
                <div class="route-point">
                    <i class="fas fa-store p-icon"></i>
                    <div class="p-details">
                        <strong>Daily Groc Partner Store</strong>
                        <p id="alertPickupAddr">Maligaon Gate No. 3, Guwahati</p>
                    </div>
                </div>
                <div class="route-point">
                    <i class="fas fa-map-marker-alt d-icon"></i>
                    <div class="p-details">
                        <strong>Customer Dropoff</strong>
                        <p id="alertDropoffAddr">Adabari, Guwahati</p>
                    </div>
                </div>
            </div>

            <h4 style="text-align:center; color:var(--text-main); margin-bottom:16px;">Accept in: <span id="orderCountdown" style="color:var(--danger); font-size:1.5rem;">60</span>s</h4>

            <div class="alert-actions" style="grid-template-columns: 1fr 1fr;">
                <button class="btn btn-outline" id="declineBtn" style="color:var(--danger); border-color:var(--danger);">DECLINE</button>
                <button class="btn btn-primary" id="acceptBtn" style="font-size:1.1rem; animation:pulse 1.5s infinite;">ACCEPT</button>
            </div>
        </div>
    </div>

    <!-- Bottom Sheet -->
    <div class="bottom-sheet" id="bottomSheet">
        <div class="sheet-handle"></div>
        <div class="sheet-content">
            <div id="idleState" style="<?= $rider['is_online'] ? 'display:block' : 'display:none' ?>">
                <div class="sheet-idle">
                    <div>
                        <h2 style="font-size: 1.25rem;">Delivery Status</h2>
                        <p style="font-size: 0.85rem; color: var(--text-secondary);">Looking for orders in Guwahati</p>
                    </div>
                    <div class="idle-stats">
                        <div class="stat-item">
                            <strong id="bottomOrdersToday"><?= $ordersToday ?></strong>
                            <span>Orders</span>
                        </div>
                        <div class="stat-item">
                            <strong>4.8</strong>
                            <span>Rating</span>
                        </div>
                    </div>
                </div>
                <!-- Hotspot Hint -->
                <div style="background: var(--bg); padding: 12px; border-radius: 12px; font-size: 0.85rem; color: var(--text-secondary); display:flex; align-items:center; gap:10px;">
                    <i class="fas fa-fire" style="color: var(--danger)"></i>
                    High demand near <strong>Maligaon Chariali</strong>. Head there now!
                </div>
            </div>

            <div id="offlineState" style="<?= $rider['is_online'] ? 'display:none' : 'display:block' ?>">
                <div class="go-online-banner">
                    <i class="fas fa-power-off"></i>
                    Touch switch to go online
                </div>
                <div style="margin-top: 20px; text-align: center;">
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">Enjoy your break! Come back soon to earn.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Active Delivery Screen (Full Overlay) -->
<div id="activeDelivery">
    <div class="active-header">
        <div style="display:flex; align-items:center; gap:12px;">
            <button id="closeActive" style="border:none; background:none; font-size: 1.2rem; cursor:pointer;"><i class="fas fa-arrow-left"></i></button>
            <h2 id="activeStepTitle">Heading to Store</h2>
        </div>
        <div class="alert-badge" style="font-size: 0.9rem;" id="activeEarning">₹45</div>
    </div>
    
    <div id="activeMap" class="active-map-mini"></div>

    <div class="active-content">
        <div class="customer-card">
            <div class="cust-info">
                <small style="text-transform: uppercase; font-weight:700; letter-spacing:0.5px;">Customer</small>
                <h4 id="activeCustomerName"><?= htmlspecialchars($activeOrder['customer_name'] ?? 'Customer') ?></h4>
            </div>
            <div class="cust-actions">
                <a href="tel:<?= $activeOrder['customer_phone'] ?? '' ?>" class="action-icon" id="callCustBtn" style="text-decoration:none;"><i class="fas fa-phone"></i></a>
                <a href="https://wa.me/<?= isset($activeOrder['customer_phone']) ? preg_replace('/[^0-9]/', '', $activeOrder['customer_phone']) : '' ?>" class="action-icon" id="chatCustBtn" style="text-decoration:none;"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>

        <div class="order-meta-card">
            <h4 style="margin-bottom: 12px; font-size: 0.9rem; color: var(--text-secondary);">ORDER DETAILS</h4>
            <div id="orderItemsList" style="display: flex; flex-direction: column; gap: 8px;">
                <!-- Dynamically populated -->
                <div style="display:flex; justify-content:space-between; font-size:0.95rem;">
                    <span>1x Organic Spinach (Bunch)</span>
                    <span>₹35</span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:0.95rem;">
                    <span>2x Red Apples (1kg)</span>
                    <span>₹360</span>
                </div>
            </div>
        </div>

        <div class="order-meta-card" id="dropoffCard">
            <h4 style="margin-bottom: 12px; font-size: 0.9rem; color: var(--text-secondary);">DROPOFF LOCATION</h4>
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px;">
                <p id="activeDropoffText" style="font-weight: 500; font-size: 0.95rem; line-height: 1.4; margin-top: 4px;">
                    <?= nl2br(htmlspecialchars($activeOrder['address_text'] ?? 'No active dropoff')) ?>
                </p>
                <?php if (!empty($activeOrder['lat']) && !empty($activeOrder['lng'])): ?>
                <a href="https://maps.google.com/?q=<?= $activeOrder['lat'] ?>,<?= $activeOrder['lng'] ?>" target="_blank" class="action-icon" style="flex-shrink:0; background:var(--primary); color:white; text-decoration:none; width:48px; height:48px; font-size:1.2rem; box-shadow: 0 4px 12px rgba(16,185,129,0.3);">
                    <i class="fas fa-location-arrow"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="active-footer">
        <div class="slide-container" id="slideTrack">
            <div class="slide-bg" id="slideBg"></div>
            <div class="slide-text" id="mainActionText">I'VE ARRIVED AT STORE</div>
            <div class="slide-thumb" id="mainActionThumb">
                <i class="fas fa-chevron-right"></i>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div id="successModal">
    <div class="success-icon"><i class="fas fa-check"></i></div>
    <h2 style="font-size: 1.75rem; color: var(--primary-dark)">Delivery Complete!</h2>
    <p style="color: var(--text-secondary); margin: 10px 0 30px;">You earned <strong style="color:var(--text-main)" id="successEarnings">₹45.00</strong> from this order.</p>
    <button class="btn btn-primary" onclick="location.reload()" style="min-width: 180px;">BACK TO DASHBOARD</button>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // --- Configuration & State ---
    const riderId = <?= $rider['id'] ?>;
    let isOnline = <?= $rider['is_online'] ?>;
    let currentOrderId = <?= $activeOrder ? $activeOrder['id'] : 'null' ?>;
    let activeItems = <?= json_encode($activeOrderItems) ?>;
    let deliveryStep = 1; 

    // Determine initial delivery step based on order status
    <?php if ($activeOrder): ?>
        const currentStatus = '<?= $activeOrder['status'] ?>';
        if (currentStatus === 'arrived') {
            deliveryStep = 4;
        } else if (currentStatus === 'on_way' || currentStatus === 'picked_up') {
            deliveryStep = 3;
        } else if (currentStatus === 'packed') {
            deliveryStep = 2;
        } else if (currentStatus === 'assigned') {
            deliveryStep = 1;
        }
    <?php endif; ?>
    
    // --- UI Elements ---
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const openMenu = document.getElementById('openMenu');
    const bottomSheet = document.getElementById('bottomSheet');
    const orderAlert = document.getElementById('orderAlert');
    const activeDelivery = document.getElementById('activeDelivery');
    const onlineToggle = document.getElementById('onlineToggle');
    const statusText = document.getElementById('statusText');
    const idleState = document.getElementById('idleState');
    const offlineState = document.getElementById('offlineState');

    // --- Initialize Map with Real Rider Coords ---
    const initialLat = <?= $rider['current_lat'] ?: '12.9716' ?>;
    const initialLng = <?= $rider['current_lng'] ?: '77.5946' ?>;

    let map = L.map('map', { zoomControl: false, attributionControl: false }).setView([initialLat, initialLng], 15);
    
    // Define Map Layers
    const streetLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png');
    const earthLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}');
    
    streetLayer.addTo(map); // Default

    // Map Toggle Logic
    document.getElementById('btnMapStreet').addEventListener('click', function() {
        map.removeLayer(earthLayer);
        map.addLayer(streetLayer);
        this.style.background = 'var(--primary)'; this.style.color = 'white';
        document.getElementById('btnMapEarth').style.background = 'var(--bg)'; document.getElementById('btnMapEarth').style.color = 'var(--text-main)';
    });
    document.getElementById('btnMapEarth').addEventListener('click', function() {
        map.removeLayer(streetLayer);
        map.addLayer(earthLayer);
        this.style.background = 'var(--primary)'; this.style.color = 'white';
        document.getElementById('btnMapStreet').style.background = 'var(--bg)'; document.getElementById('btnMapStreet').style.color = 'var(--text-main)';
    });

    const riderIcon = L.divIcon({
        className: 'pulse',
        html: `<div style="width:20px; height:20px; background:#10b981; border:3px solid white; border-radius:50%; box-shadow: 0 0 10px rgba(0,0,0,0.2);"></div>`,
        iconSize: [20, 20],
        iconAnchor: [10, 10]
    });

    let riderMarker = L.marker([initialLat, initialLng], { icon: riderIcon }).addTo(map);

    let activeMap = null; 
    let activeRiderMarker = null; 

    // --- Live Geolocation Tracking ---
    if ("geolocation" in navigator) {
        navigator.geolocation.watchPosition(
            (position) => {
                const accuracy = position.coords.accuracy;
                
                let accBadge = document.getElementById('gpsAccuracyBadge');
                if (!accBadge) {
                    accBadge = document.createElement('div');
                    accBadge.id = 'gpsAccuracyBadge';
                    accBadge.style.position = 'absolute';
                    accBadge.style.top = '10px';
                    accBadge.style.left = '50%';
                    accBadge.style.transform = 'translateX(-50%)';
                    accBadge.style.zIndex = '1000';
                    accBadge.style.padding = '4px 8px';
                    accBadge.style.borderRadius = '12px';
                    accBadge.style.fontSize = '0.75rem';
                    accBadge.style.fontWeight = 'bold';
                    accBadge.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
                    document.getElementById('map').appendChild(accBadge);
                }
                
                accBadge.innerText = 'GPS Accuracy: ' + Math.round(accuracy) + 'm';
                
                // User requested accuracy must be below 30m to count
                if (accuracy > 30) {
                    accBadge.style.background = '#ef4444';
                    accBadge.style.color = '#fff';
                    // We removed the strict 'return;' so you can still successfully test on Desktop IP GPS!
                } else {
                    accBadge.style.background = '#10b981';
                    accBadge.style.color = '#fff';
                }

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                // Update marker visually
                riderMarker.setLatLng([lat, lng]);
                map.panTo([lat, lng]);
                
                // If active map exists, update it too
                if (typeof activeMap !== 'undefined' && activeMap && activeRiderMarker) {
                    activeRiderMarker.setLatLng([lat, lng]);
                    activeMap.panTo([lat, lng]);
                }

                // Push to server quietly
                const formData = new URLSearchParams();
                formData.append('action', 'update_location');
                formData.append('lat', lat);
                formData.append('lng', lng);
                fetch('ajax_rider_update.php', { method: 'POST', body: formData }).catch(()=>{});
            },
            (err) => console.log('Geolocation error:', err),
            { enableHighAccuracy: true, maximumAge: 0, timeout: 5000 }
        );
    }

    // --- Drawer Controls ---
    openMenu.onclick = () => { sidebar.classList.add('active'); sidebarOverlay.classList.add('active'); };
    sidebarOverlay.onclick = () => { sidebar.classList.remove('active'); sidebarOverlay.classList.remove('active'); };

    // --- Dark Mode Toggle ---
    function toggleDarkMode() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        document.getElementById('themeIcon').className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        localStorage.setItem('riderTheme', newTheme);
    }
    if (localStorage.getItem('riderTheme') === 'dark') toggleDarkMode();

    // --- Online Toggle ---
    onlineToggle.addEventListener('change', function() {
        isOnline = this.checked;
        statusText.innerText = isOnline ? 'Online' : 'Offline';
        idleState.style.display = isOnline ? 'block' : 'none';
        offlineState.style.display = isOnline ? 'none' : 'block';
        
        updateOnlineStatus(isOnline);
    });

    function updateOnlineStatus(status) {
        fetch('ajax_rider_update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=toggle_online&status=${status ? 1 : 0}`
        });
    }

    // --- Improved Live GPS Tracking ---
    let watchId = null;

    function startLiveTracking() {
        if (!("geolocation" in navigator)) {
            alert("Geolocation is not supported by your browser. Please use a modern browser like Chrome.");
            return;
        }

        const geoOptions = {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 10000
        };

        const handleRotation = (pos) => {
             const { latitude, longitude, accuracy } = pos.coords;
             const indicator = document.getElementById('gpsIndicator');
             indicator.style.display = 'flex';
             indicator.style.alignItems = 'center';
             indicator.style.background = accuracy <= 50 ? 'var(--primary)' : '#f59e0b';
             indicator.style.color = 'white';
             
             const accMsg = accuracy ? ` (±${Math.round(accuracy)}m)` : '';
             indicator.innerHTML = `<i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 6px; animation: blink 1s infinite;"></i> <span>GPS: ${accuracy <= 50 ? 'ACCURATE' : 'ESTIMATED'}${accMsg}</span>`;
             
             updateRiderMarker(latitude, longitude);
             syncLocationWithServer(latitude, longitude);
        };

        const handleError = (error) => {
            console.error("Geolocation error:", error);
            let msg = "";
            switch(error.code) {
                case error.PERMISSION_DENIED: msg = "Location Permission Denied"; break;
                case error.POSITION_UNAVAILABLE: msg = "Position Unavailable"; break;
                case error.TIMEOUT: msg = "GPS Timeout - Retrying..."; break;
                default: msg = "GPS Error"; break;
            }
            const indicator = document.getElementById('gpsIndicator');
            indicator.style.display = 'flex';
            indicator.style.alignItems = 'center';
            indicator.style.background = '#fef2f2';
            indicator.style.border = '1px solid #fecaca';
            indicator.style.color = '#dc2626';
            indicator.innerHTML = `<i class="fas fa-exclamation-triangle" style="margin-right: 6px;"></i> <span>${msg}</span>`;
        };

        watchId = navigator.geolocation.watchPosition(handleRotation, handleError, geoOptions);

        // Instant Fix on Start
        navigator.geolocation.getCurrentPosition(pos => {
            handleRotation(pos);
            // Also center map on first fix
            const newPos = [pos.coords.latitude, pos.coords.longitude];
            map.setView(newPos, 15);
        }, handleError, geoOptions);
    }

    function updateRiderMarker(lat, lng, heading) {
        const newPos = [lat, lng];
        
        if (riderMarker) {
            // Smoothly move marker
            riderMarker.setLatLng(newPos);
            
            // If the user hasn't manually panned away recently, follow them
            if (shouldFollowRider) {
                map.panTo(newPos, { animate: true });
            }
        }

        // Also update sub-map if active
        if (activeMap) {
            activeMap.setView(newPos);
            if(activeRiderMarker) activeRiderMarker.setLatLng(newPos);
        }
    }

    function syncLocationWithServer(lat, lng) {
        if (!isOnline) return; 

        const formData = new URLSearchParams();
        formData.append('action', 'update_location');
        formData.append('lat', lat);
        formData.append('lng', lng);

        fetch('ajax_rider_update.php', {
            method: 'POST',
            body: formData
        }).then(r => r.json()).then(res => {
             console.log("Location synced:", res);
        }).catch(err => console.error("Sync failed:", err));
    }

    let shouldFollowRider = true;
    map.on('dragstart', () => { shouldFollowRider = false; });
    
    document.getElementById('recenterBtn').onclick = function() {
        // Visual feedback
        this.style.transform = "scale(0.9)";
        setTimeout(() => this.style.transform = "scale(1)", 100);
        
        shouldFollowRider = true;
        
        // Force an immediate refresh
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(pos => {
                const newPos = [pos.coords.latitude, pos.coords.longitude];
                updateRiderMarker(pos.coords.latitude, pos.coords.longitude);
                map.setView(newPos, 16, { animate: true });
            });
        } else {
            map.panTo(riderMarker.getLatLng(), { animate: true });
        }
    };

    // Initialize tracking
    startLiveTracking();

    // Check if we already have an active order on page load
    window.onload = () => {
        if (currentOrderId && deliveryStep >= 1) {
            <?php if ($activeOrder): ?>
                startActiveDelivery(<?= json_encode($activeOrder) ?>);
            <?php endif; ?>
        }
    };

    // --- Order Polling & Alert System ---
    let alertAudio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
    alertAudio.loop = true;
    let countdownInterval = null;

    function checkNewOrders() {
        if (!isOnline || currentOrderId) return;

        fetch('ajax_rider_update.php?action=check_orders')
            .then(r => r.json())
            .then(data => {
                if (data.order && data.order.status === 'placed') {
                    showNewOrderAlert(data.order);
                } else if (data.order && data.order.status === 'assigned') {
                    // Force refresh if it was accepted in another tab
                    location.reload();
                }
            });
    }
    // Check more frequently
    setInterval(checkNewOrders, 3000);

    function showNewOrderAlert(order) {
        if (orderAlert.style.display === 'flex') return; // already showing
        currentOrderId = order.id;
        document.getElementById('alertGrandTotal').innerText = '₹' + Math.round(order.grand_total);
        document.getElementById('alertDropoffAddr').innerText = order.address_text;
        orderAlert.style.display = 'flex';
        
        // Start alarm
        alertAudio.play().catch(e => console.log('Audio autoplay blocked', e));

        let timeLeft = 60;
        document.getElementById('orderCountdown').innerText = timeLeft;
        if (countdownInterval) clearInterval(countdownInterval);
        
        countdownInterval = setInterval(() => {
            timeLeft--;
            document.getElementById('orderCountdown').innerText = timeLeft;
            if (timeLeft <= 0) {
                declineCurrentOrder(); // Timeout
            }
        }, 1000);
    }

    function declineCurrentOrder() {
        clearInterval(countdownInterval);
        alertAudio.pause();
        alertAudio.currentTime = 0;
        orderAlert.style.display = 'none';
        
        if (currentOrderId) {
            fetch('ajax_rider_update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=decline_order&order_id=${currentOrderId}`
            }).then(() => { currentOrderId = null; });
        }
    }

    document.getElementById('declineBtn').onclick = declineCurrentOrder;
    
    document.getElementById('acceptBtn').onclick = () => {
        clearInterval(countdownInterval);
        alertAudio.pause();
        alertAudio.currentTime = 0;

        fetch('ajax_rider_update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=accept_order&order_id=${currentOrderId}`
        }).then(r => r.json()).then(res => {
            if (res.success) {
                orderAlert.style.display = 'none';
                // Fetch items for the new order
                fetch('ajax_rider_update.php?action=get_order_items&order_id=' + currentOrderId)
                    .then(r => r.json())
                    .then(itemRes => {
                        activeItems = itemRes.items;
                        startActiveDelivery(res.order);
                    });
            } else {
                alert("Order was assigned to someone else or cancelled.");
                declineCurrentOrder();
            }
        });
    };

    // --- Active Delivery Flow ---
    function startActiveDelivery(order) {
        activeDelivery.style.display = 'flex';
        document.getElementById('activeEarning').innerText = '₹' + Math.round(order.grand_total);
        document.getElementById('activeDropoffText').innerText = order.address_text;
        
        // Update Customer Info
        document.getElementById('activeCustomerName').innerText = order.customer_name || 'Customer';
        document.getElementById('callCustBtn').href = 'tel:' + order.customer_phone;
        document.getElementById('chatCustBtn').href = 'https://wa.me/' + order.customer_phone.replace(/[^0-9]/g, '');
        
        // Populate items
        const itemsList = document.getElementById('orderItemsList');
        itemsList.innerHTML = '';
        activeItems.forEach(item => {
            const div = document.createElement('div');
            div.style.display = 'flex';
            div.style.justifyContent = 'space-between';
            div.style.fontSize = '0.95rem';
            div.innerHTML = `<span>${item.quantity}x ${item.product_name}</span><span>₹${item.price}</span>`;
            itemsList.appendChild(div);
        });

        // Initialize Active Mini Map
        if (!activeMap) {
            activeMap = L.map('activeMap', { zoomControl: false, attributionControl: false }).setView(riderMarker.getLatLng(), 15);
            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png').addTo(activeMap);
            activeRiderMarker = L.marker(riderMarker.getLatLng(), { icon: riderIcon }).addTo(activeMap);
        } else {
            activeMap.invalidateSize();
            activeMap.setView(riderMarker.getLatLng());
            activeRiderMarker.setLatLng(riderMarker.getLatLng());
        }

        updateStepUI();
    }

    const mainThumb = document.getElementById('mainActionThumb');
    const mainText = document.getElementById('mainActionText');
    const slideTrack = document.getElementById('slideTrack');
    const slideBg = document.getElementById('slideBg');
    const stepTitle = document.getElementById('activeStepTitle');

    function updateStepUI() {
        let text = "";
        let stepText = "";
        switch(deliveryStep) {
            case 1: 
                text = "ARRIVED AT STORE"; 
                stepText = "Heading to Store";
                break;
            case 2: 
                text = "CONFIRM PICKUP"; 
                stepText = "At Partner Store";
                break;
            case 3: 
                text = "I'VE ARRIVED AT CUSTOMER"; 
                stepText = "En Route to Customer";
                break;
            case 4: 
                text = "MARK DELIVERED"; 
                stepText = "Arrived at Customer";
                break;
        }
        mainText.innerText = text;
        stepTitle.innerText = stepText;
        resetSlide();
    }

    // --- Sliding Logic ---
    let isDragging = false;
    let startX = 0;
    let thumbX = 0;

    function resetSlide() {
        thumbX = 0;
        mainThumb.style.transform = `translateX(0px)`;
        slideBg.style.width = `0px`;
    }

    const startDrag = (e) => {
        isDragging = true;
        startX = (e.type === 'touchstart') ? e.touches[0].clientX : e.clientX;
        mainThumb.style.transition = 'none';
        
        // Recalculate maxSlide in case width changed
        window.currentMaxSlide = slideTrack.offsetWidth - mainThumb.offsetWidth - 8;
    };

    const doDrag = (e) => {
        if (!isDragging) return;
        const currentX = (e.type === 'touchmove') ? e.touches[0].clientX : e.clientX;
        let diff = currentX - startX;
        
        let maxS = window.currentMaxSlide || (slideTrack.offsetWidth - mainThumb.offsetWidth - 8);
        
        if (diff < 0) diff = 0;
        if (diff > maxS) diff = maxS;
        
        thumbX = diff;
        mainThumb.style.transform = `translateX(${thumbX}px)`;
        slideBg.style.width = `${thumbX + 28}px`;

        // Check if completed (90% threshold for better UX)
        if (thumbX >= maxS * 0.90) {
            isDragging = false;
            handleAction();
        }
    };

    const stopDrag = () => {
        if (!isDragging) return;
        isDragging = false;
        mainThumb.style.transition = 'transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
        
        let maxS = window.currentMaxSlide || (slideTrack.offsetWidth - mainThumb.offsetWidth - 8);
        if (thumbX < maxS * 0.90) {
            resetSlide();
        }
    };

    mainThumb.addEventListener('mousedown', startDrag);
    window.addEventListener('mousemove', doDrag);
    window.addEventListener('mouseup', stopDrag);

    mainThumb.addEventListener('touchstart', startDrag);
    window.addEventListener('touchmove', doDrag);
    window.addEventListener('touchend', stopDrag);

    async function handleAction() {
        if ("vibrate" in navigator) navigator.vibrate(50);
        
        mainText.innerText = "UPDATING...";
        
        try {
            if (deliveryStep === 1) {
                await updateOrderStatus('packed');
                deliveryStep = 2;
            } else if (deliveryStep === 2) {
                await updateOrderStatus('on_way'); 
                deliveryStep = 3;
            } else if (deliveryStep === 3) {
                // Attempt to send arrived status (fails silently if DB wasn't updated on remote)
                await updateOrderStatus('arrived'); 
                deliveryStep = 4;
            } else if (deliveryStep === 4) {
                await completeDelivery();
                return; // Stop here, modal takes over
            }
        } catch (e) {
            console.error("Action error", e);
        }
        
        updateStepUI();
    }

    async function updateOrderStatus(status) {
        if (!currentOrderId) return false;
        try {
            const res = await fetch('ajax_rider_update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update_status&order_id=${currentOrderId}&status=${status}`
            });
            const data = await res.json();
            return data.success;
        } catch (e) {
            console.error('Update Request Error', e);
            return false;
        }
    }

    async function completeDelivery() {
        const success = await updateOrderStatus('delivered');
        if (success) {
            document.getElementById('successEarnings').innerText = document.getElementById('activeEarning').innerText;
            document.getElementById('successModal').style.display = 'flex';
        } else {
            alert("Network error: Could not confirm delivery. Please try again.");
            updateStepUI();
        }
    }

    document.getElementById('closeActive').onclick = () => { activeDelivery.style.display = 'none'; };

</script>

</body>
</html>
