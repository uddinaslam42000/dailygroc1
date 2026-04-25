<?php
require_once __DIR__ . '/../includes/config.php';

// Authentication Check
if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Location: /admin/login.php');
    exit;
}

$rider_id = $_GET['id'] ?? 0;

// Fetch Rider Details
$stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
$stmt->execute([$rider_id]);
$rider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rider) {
    die("Rider not found.");
}

// Fetch Earnings Summary
$stmt = $pdo->prepare("SELECT COUNT(*) as total_orders, SUM(rider_earnings) as total_earnings FROM dg_orders WHERE rider_id = ? AND status = 'delivered'");
$stmt->execute([$rider_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch Documents
$stmt = $pdo->prepare("SELECT * FROM dg_rider_documents WHERE rider_id = ?");
$stmt->execute([$rider_id]);
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Recent Orders
$stmt = $pdo->prepare("SELECT * FROM dg_orders WHERE rider_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$rider_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Rider Details - ' . htmlspecialchars($rider['name']);
require_once __DIR__ . '/includes/header.php';
?>

<!-- Leaflet for Live Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    #riderLiveMap {
        height: 300px;
        width: 100%;
        border-radius: 16px;
        border: 1px solid var(--border);
        z-index: 10;
    }
    .pulse-marker {
        animation: marker-pulse 2s infinite;
        border-radius: 50%;
    }
    @keyframes marker-pulse {
        0% { box-shadow: 0 0 0 0px rgba(16, 185, 129, 0.7); }
        70% { box-shadow: 0 0 0 15px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0px rgba(16, 185, 129, 0); }
    }
</style>

<div class="rider-details-container anim-up">
    <!-- Header with Breadcrumbs -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px;">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="location.href='/admin/riders.php'"><i class="fas fa-arrow-left"></i></button>
            <div>
                <h3 style="margin:0; color: var(--text);"><?= htmlspecialchars($rider['name']) ?></h3>
                <span style="color: var(--text-muted); font-size: 0.85rem;">Rider ID: #<?= $rider['id'] ?> • Joined <?= date('M d, Y', strtotime($rider['created_at'])) ?></span>
            </div>
        </div>
        <div style="display: flex; gap: 10px;">
            <span class="status-badge status-<?= strtolower($rider['status']) ?>" style="padding: 8px 16px; border-radius: 10px; font-weight: 700; text-transform: uppercase; font-size: 0.75rem;">
                <?= $rider['status'] ?>
            </span>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;" class="rider-grid-main">
        <!-- Left Column: Profile Card -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <div class="admin-card" style="padding: 24px;">
                <div style="text-align: center; margin-bottom: 20px;">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($rider['name']) ?>&background=10b981&color=fff&size=128" style="width: 100px; height: 100px; border-radius: 20px; margin-bottom: 12px;">
                    <h4 style="margin: 0; color: var(--text);"><?= htmlspecialchars($rider['name']) ?></h4>
                    <p style="color: var(--text-muted); font-size: 0.9rem; margin: 4px 0;"><?= htmlspecialchars($rider['email']) ?></p>
                    <p style="font-weight: 700; color: var(--primary); margin: 0;"><?= htmlspecialchars($rider['phone']) ?></p>
                </div>
                
                <div style="border-top: 1px solid var(--border); padding-top: 20px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display:block; font-size:0.7rem; font-weight:700; color: var(--text-muted); text-transform:uppercase;">Vehicle Details</label>
                        <p style="margin:5px 0; font-weight:600; color: var(--text);"><?= ucfirst($rider['vehicle_type'] ?: 'N/A') ?> — <?= strtoupper($rider['vehicle_number'] ?: 'N/A') ?></p>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display:block; font-size:0.7rem; font-weight:700; color: var(--text-muted); text-transform:uppercase;">ID Proofs</label>
                        <p style="margin:5px 0; font-size: 0.85rem; color: var(--text);"><strong>Aadhar:</strong> <?= $rider['aadhar_number'] ?: 'N/A' ?></p>
                        <p style="margin:5px 0; font-size: 0.85rem; color: var(--text);"><strong>PAN:</strong> <?= $rider['pan_number'] ?: 'N/A' ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats Card -->
            <div class="admin-card stats-earnings-card" style="padding: 24px; background: var(--primary); color: white; border: none;">
                <h4 style="margin: 0 0 15px 0; opacity: 0.9; font-size: 0.9rem;">Lifetime Earnings</h4>
                <h2 style="margin: 0;">₹<?= number_format($stats['total_earnings'] ?: 0, 2) ?></h2>
                <p style="margin: 10px 0 0 0; font-size: 0.85rem; opacity: 0.8;">Total Orders: <strong><?= $stats['total_orders'] ?></strong></p>
            </div>
        </div>

        <!-- Right Column: Documents & History -->
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <!-- Live Location Tracker -->
            <div class="admin-card" style="padding: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h4 style="margin: 0; color: var(--text);"><i class="fas fa-satellite-dish" style="color: var(--primary); margin-right: 8px;"></i> Live Location Tracker</h4>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span id="mapStatus" style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted);">
                            <i class="fas fa-circle" style="font-size: 0.5rem; color: #94a3b8; margin-right: 4px;"></i> LOADING...
                        </span>
                        <button onclick="recenterMap()" style="border:none; background:var(--bg); padding:6px 10px; border-radius:8px; cursor:pointer; font-size: 0.8rem; color: var(--text); border:1px solid var(--border);"><i class="fas fa-crosshairs"></i></button>
                    </div>
                </div>
                <div id="riderLiveMap"></div>
                <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin:0;" id="lastSeenText">Last location update: Just now</p>
                    <span id="onlineIndicator" class="badge" style="background: #e2e8f0; color: #475569;">OFFLINE</span>
                </div>
            </div>

            <!-- Documents Grid -->
            <div class="admin-card" style="padding: 24px;">
                <h4 style="margin: 0 0 20px 0; color: var(--text);">Verification Documents</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px;">
                    <?php if (empty($docs)): ?>
                        <p style="color: var(--text-muted); font-style: italic; grid-column: span 3;">No documents uploaded.</p>
                    <?php else: ?>
                        <?php foreach ($docs as $doc): ?>
                        <div style="border: 1px solid var(--border); border-radius: 12px; padding: 12px; position: relative;" class="doc-item">
                            <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px;"><?= str_replace('_', ' ', $doc['doc_type']) ?></span>
                            <div style="height: 100px; background: var(--bg); border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 10px;">
                                <img src="/uploads/rider_docs/<?= $doc['file_path'] ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;" onerror="this.src='https://placehold.co/200x120?text=No+Preview'">
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span class="badge badge-<?= $doc['status'] == 'verified' ? 'success' : ($doc['status'] == 'rejected' ? 'danger' : 'warning') ?>" style="font-size: 0.65rem;">
                                    <?= ucfirst($doc['status']) ?>
                                </span>
                                <a href="/uploads/rider_docs/<?= $doc['file_path'] ?>" target="_blank" style="font-size: 0.7rem; color: var(--primary); font-weight: 600;">VIEW</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Orders History -->
            <div class="admin-card" style="padding: 24px;">
                <h4 style="margin: 0 0 20px 0; color: var(--text);">Recent Deliveries</h4>
                <?php if (empty($orders)): ?>
                    <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                        <i class="fas fa-box-open" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                        <p>No delivery history found for this rider.</p>
                    </div>
                <?php else: ?>
                    <table style="width: 100%; border-collapse: collapse;" class="rider-mini-table">
                        <thead>
                            <tr style="text-align: left; border-bottom: 1px solid var(--border);">
                                <th style="padding: 12px 0; font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">ORDER</th>
                                <th style="padding: 12px 0; font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">DATE</th>
                                <th style="padding: 12px 0; font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">VAL</th>
                                <th style="padding: 12px 0; font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">EARN</th>
                                <th style="padding: 12px 0; font-size: 0.75rem; color: var(--text-muted); font-weight: 700;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr style="border-bottom: 1px solid var(--border-light);">
                                <td style="padding: 12px 0; font-weight: 600; font-size: 0.85rem; color: var(--text);">#<?= $order['order_number'] ?></td>
                                <td style="padding: 12px 0; font-size: 0.85rem; color: var(--text-muted);"><?= date('d M, H:i', strtotime($order['created_at'])) ?></td>
                                <td style="padding: 12px 0; font-weight: 600; color: var(--text); font-size: 0.85rem;">₹<?= number_format($order['grand_total'], 0) ?></td>
                                <td style="padding: 12px 0; font-weight: 700; color: var(--primary); font-size: 0.85rem;">₹<?= number_format($order['rider_earnings'] ?: 0, 0) ?></td>
                                <td style="padding: 12px 0;">
                                    <span class="badge badge-<?= $order['status'] == 'delivered' ? 'success' : 'warning' ?>" style="font-size: 0.65rem;">
                                        <?= ucfirst($order['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin-top: 15px; text-align: center;">
                        <a href="/admin/orders.php?rider_id=<?= $rider_id ?>" style="font-size: 0.8rem; color: var(--primary); font-weight: 700; text-decoration: none;">VIEW ALL ORDERS <i class="fas fa-chevron-right" style="font-size: 0.6rem;"></i></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.back-btn {
    border: none;
    background: var(--bg-card);
    width: 40px;
    height: 40px;
    border-radius: 12px;
    cursor: pointer;
    color: var(--text-muted);
    transition: all 0.2s;
    border: 1px solid var(--border);
}
.back-btn:hover { background: var(--bg); color: var(--primary); }
.status-badge.status-approved { background: #dcfce7; color: #15803d; }
.status-badge.status-pending { background: #fef9c3; color: #a16207; }
.status-badge.status-rejected { background: #fee2e2; color: #b91c1c; }

[data-theme="dark"] .status-badge.status-approved { background: rgba(21, 128, 61, 0.2); color: #4ade80; }
[data-theme="dark"] .status-badge.status-pending { background: rgba(161, 98, 7, 0.2); color: #facc15; }
[data-theme="dark"] .status-badge.status-rejected { background: rgba(185, 28, 28, 0.2); color: #f87171; }

.admin-card { background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); box-shadow: var(--shadow-sm); }
</style>

<script>
    let map = L.map('riderLiveMap', { zoomControl: false, attributionControl: false }).setView([<?= $rider['current_lat'] ?: '12.9716' ?>, <?= $rider['current_lng'] ?: '77.5946' ?>], 15);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png').addTo(map);

    const riderIcon = L.divIcon({
        className: 'pulse-marker',
        html: `<div style="width:16px; height:16px; background:#10b981; border:2px solid white; border-radius:50%; box-shadow: 0 0 10px rgba(0,0,0,0.1);"></div>`,
        iconSize: [16, 16],
        iconAnchor: [8, 8]
    });

    let riderMarker = L.marker([<?= $rider['current_lat'] ?: '12.9716' ?>, <?= $rider['current_lng'] ?: '77.5946' ?>], { icon: riderIcon }).addTo(map);
    
    function updateRiderLiveStatus() {
        fetch('/admin/ajax_get_rider.php?id=<?= $rider_id ?>')
            .then(r => r.json())
            .then(data => {
                if (data.current_lat && data.current_lng) {
                    const newPos = [data.current_lat, data.current_lng];
                    riderMarker.setLatLng(newPos);
                    
                    // Update UI text
                    document.getElementById('mapStatus').innerHTML = '<i class="fas fa-circle" style="font-size: 0.5rem; color: #10b981; margin-right: 4px;"></i> LIVE TRACKING';
                    
                    const indicator = document.getElementById('onlineIndicator');
                    if (data.is_online == 1) {
                        indicator.innerText = 'ONLINE';
                        indicator.style.background = '#dcfce7';
                        indicator.style.color = '#15803d';
                    } else {
                        indicator.innerText = 'OFFLINE';
                        indicator.style.background = '#e2e8f0';
                        indicator.style.color = '#475569';
                    }
                }
            });
    }

    function recenterMap() {
        map.panTo(riderMarker.getLatLng(), { animate: true });
    }

    // Poll every 15 seconds
    setInterval(updateRiderLiveStatus, 15000);
    updateRiderLiveStatus();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
