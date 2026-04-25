<?php
$pageTitle = 'Order Details';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

$orderId = $_GET['id'] ?? 0;
$userId = $_SESSION['user']['id'];

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM dg_orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: ' . BASE_URL . 'orders.php');
    exit;
}

// Fetch order items
$stmt = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$statuses = ['placed', 'assigned', 'picked_up', 'on_way', 'delivered'];
$currentStatusIdx = array_search($order['status'], $statuses);

// Fetch rider if exists
$rider = null;
if ($order['rider_id']) {
    $rst = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
    $rst->execute([$order['rider_id']]);
    $rider = $rst->fetch();
}

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="page-header" style="background:var(--bg); border-bottom:1px solid var(--border); padding: 20px 0; margin-bottom:0;">
    <div class="container" style="display:flex; align-items:center; gap:15px;">
        <button class="back-btn" onclick="location.href='<?= BASE_URL ?>orders.php'" style="background:var(--bg-card); border:1px solid var(--border); box-shadow:0 2px 5px rgba(0,0,0,0.05); width:40px; height:40px; border-radius:12px; display:flex; align-items:center; justify-content:center; cursor:pointer;">←</button>
        <div>
            <h1 class="page-title" style="font-size:1.2rem; font-weight:800; margin-bottom:2px;">Order #<?= $order['order_number'] ?></h1>
            <p style="font-size:0.8rem; color:var(--text-muted);"><?= date('d M, Y • H:i', strtotime($order['created_at'])) ?></p>
        </div>
    </div>
</div>

<div class="web-container anim-up">
    <!-- Left Column: Primary Tracking Info -->
    <div class="main-tracking-column">
        <!-- Live Map Card -->
        <div id="trackingMapCard" class="order-details-card" style="padding:0; overflow:hidden; display:<?= (in_array($order['status'], ['on_way', 'picked_up']) && $order['order_type'] === 'delivery') ? 'block' : 'none' ?>;">
            <div id="liveMap" style="height:350px; width:100%;"></div>
            <div style="padding: 15px 20px; border-top: 1px solid var(--border); display:flex; align-items:center; gap:10px;">
                <div style="width:10px; height:10px; background:#10b981; border-radius:50%; animation: pulse-live 1.5s infinite;"></div>
                <span style="font-size:0.85rem; font-weight:700; color:var(--text-muted);">LIVE ORDER TRACKING</span>
            </div>
        </div>

        <?php if ($order['order_type'] === 'delivery'): ?>
        <!-- Status Tracker -->
        <div class="order-details-card">
            <div class="status-tracker" id="statusTrackerUI" style="display:flex; justify-content:space-between; position:relative; margin-bottom:10px;">
                <?php 
                $icons = ['📝', '👤', '📦', '🛵', '✅'];
                foreach ($statuses as $i => $s): 
                    $class = '';
                    if ($i < $currentStatusIdx) $class = 'completed';
                    if ($i == $currentStatusIdx) $class = 'active';
                ?>
                <div class="step <?= $class ?>" data-status="<?= $s ?>" style="display:flex; flex-direction:column; align-items:center; z-index:1; flex:1; text-align:center;">
                    <div class="step-icon" style="width:40px; height:40px; border-radius:50%; background:var(--border-light); display:flex; align-items:center; justify-content:center; font-size:1.1rem; border:2px solid var(--bg-card); transition:all 0.3s;"><?= $icons[$i] ?></div>
                    <div class="step-label" style="font-size:0.65rem; font-weight:700; color:var(--text-light); margin-top:8px; text-transform:uppercase; letter-spacing:0.5px;"><?= str_replace('_', ' ', $s) ?></div>
                </div>
                <?php endforeach; ?>
                <div class="tracker-line" style="position:absolute; top:20px; left:10%; right:10%; height:2px; background:var(--border-light); z-index:0;">
                    <div id="trackerProgress" style="height:100%; background:var(--primary); width:<?= ($currentStatusIdx / (count($statuses)-1)) * 100 ?>%; transition:width 0.5s;"></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Items Card -->
        <div class="order-details-card">
            <h4 style="font-size:1.1rem; font-weight:800; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                <span>📦</span> Order Items
            </h4>
            <div class="detail-section">
                <?php foreach ($items as $item): ?>
                <div class="item-row" style="display:flex; justify-content:space-between; padding:12px 0; border-bottom:1px solid var(--border-light);">
                    <div style="display:flex; gap:12px;">
                        <span style="color:var(--primary); font-weight:700;"><?= $item['quantity'] ?>x</span>
                        <span style="font-weight:600; color:var(--text);"><?= htmlspecialchars($item['product_name']) ?></span>
                    </div>
                    <span style="font-weight:700; color:var(--text);">₹<?= number_format($item['price'] * $item['quantity']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="padding-top:20px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.95rem; color:var(--text-muted);"><span>Subtotal</span> <span>₹<?= number_format($order['subtotal']) ?></span></div>
                <?php if ($order['order_type'] === 'delivery'): ?>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.95rem; color:var(--text-muted);"><span>Delivery Fee</span> <span>₹<?= number_format($order['delivery_fee']) ?></span></div>
                <?php endif; ?>
                <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:0.95rem; color:var(--text-muted);"><span>Taxes (GST Included)</span> <span>₹<?= number_format($order['taxes']) ?></span></div>
                <div style="display:flex; justify-content:space-between; margin-top:15px; padding-top:15px; border-top:2px dashed var(--border-light); font-weight:900; font-size:1.3rem; color:var(--text);">
                    <span>Grand Total</span> 
                    <span style="color:var(--primary)">₹<?= number_format($order['grand_total']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Secondary Info -->
    <div class="side-info-column">
        <!-- Rider Card -->
        <div id="riderCard" class="order-details-card" style="background:var(--primary); color:white; border:none; display:<?= $rider ? 'flex' : 'none' ?>; align-items:center; gap:15px;">
            <img id="riderImg" src="<?= $rider && $rider['profile_photo'] ? BASE_URL . 'uploads/rider_docs/'.$rider['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($rider['name'] ?? 'R').'&background=fff&color=10b981' ?>" style="width:60px; height:60px; border-radius:18px; border:3px solid rgba(255,255,255,0.2); object-fit:cover;">
            <div style="flex:1">
                <h4 style="font-size:1.05rem; font-weight:800; margin-bottom:2px; color:white;" id="riderName"><?= htmlspecialchars($rider['name'] ?? '') ?> is assigned</h4>
                <p style="font-size:0.85rem; opacity:0.9; color:white;" id="riderStatus">Delivery partner on the way</p>
            </div>
            <a id="riderPhone" href="tel:<?= $rider['phone'] ?? '' ?>" style="width:45px; height:45px; border-radius:15px; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; text-decoration:none; color:white;"><i class="fas fa-phone"></i></a>
        </div>

        <?php if ($order['order_type'] === 'delivery'): ?>
        <!-- Delivery Address -->
        <div class="order-details-card">
            <h4 style="font-size:1.1rem; font-weight:800; margin-bottom:15px; color:var(--text);">📍 Delivery Address</h4>
            <div style="background:var(--bg); border:1px solid var(--border); padding:15px; border-radius:16px;">
                <p style="font-size:0.9rem; line-height:1.6; color:var(--text); font-weight:500;">
                    <?= nl2br(htmlspecialchars($order['address_text'] ?? 'N/A')) ?>
                </p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Payment Info -->
        <div class="order-details-card">
            <h4 style="font-size:1.1rem; font-weight:800; margin-bottom:15px; color:var(--text);">💳 Payment Details</h4>
            <div style="display:flex; justify-content:space-between; font-size:0.95rem;">
                <span style="color:var(--text-muted);">Method</span>
                <span style="font-weight:700; color:var(--text);"><?= strtoupper($order['payment_method']) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-top:8px; font-size:0.95rem;">
                <span style="color:var(--text-muted);">Status</span>
                <span class="badge" style="background:<?= $order['payment_status'] === 'paid' ? '#10b981' : '#f59e0b' ?>1a; color:<?= $order['payment_status'] === 'paid' ? '#10b981' : '#f59e0b' ?>; border:none; padding:4px 12px; border-radius:8px; font-weight:800;"><?= strtoupper($order['payment_status']) ?></span>
            </div>
        </div>

        <!-- Actions -->
        <div class="confirm-actions" style="display:grid; grid-template-columns:1fr; gap:12px;">
            <a href="<?= BASE_URL ?>invoice.php?order_id=<?= $orderId ?>" target="_blank" class="btn btn-primary" style="padding:18px; border-radius:18px; font-weight:800; text-align:center; text-decoration:none; display:flex; align-items:center; justify-content:center; gap:10px;">
                <i class="fas fa-file-invoice"></i> Download Invoice
            </a>
            <button class="btn btn-outline" style="padding:15px; border-radius:18px; font-weight:700; border-width:2px;">
                <i class="fas fa-headset"></i> Need Help?
            </button>
        </div>
    </div>
</div>

<script>
const orderId = <?= $orderId ?>;
const allStatuses = ['placed', 'assigned', 'picked_up', 'on_way', 'delivered'];

// Map Variables
let map = null;
let riderMarker = null;
let customerMarker = null;
const customerLoc = [<?= $order['lat'] ?? 0 ?>, <?= $order['lng'] ?? 0 ?>];

// Rider Icon (Scooter) - Create a custom div icon for a modern look
const riderIcon = L.divIcon({
    html: '<div style="background:var(--primary); width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; border:2px solid white; box-shadow:0 4px 10px rgba(0,0,0,0.2); font-size:1.4rem;">🛵</div>',
    className: 'custom-rider-icon',
    iconSize: [40, 40],
    iconAnchor: [20, 20]
});

function initMap() {
    if (map) return;
    if (customerLoc[0] === 0) return;

    map = L.map('liveMap', { zoomControl: false, attributionControl: false }).setView(customerLoc, 15);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png').addTo(map);

    // Add Customer Marker
    customerMarker = L.marker(customerLoc).addTo(map)
        .bindPopup('Your Delivery Point').openPopup();
}

function pollStatus() {
    fetch(BASE_URL + 'api_order_status.php?order_id=' + orderId)
        .then(r => r.json())
        .then(res => {
            if (res.success || res.status) {
                const status = res.status;
                const rider = res.rider;
                
                updateTrackingUI(status);
                
                if (rider) {
                    updateRiderUI(res);
                    
                    // Update Map if on the way
                    if (['on_way', 'picked_up'].includes(status)) {
                        document.getElementById('trackingMapCard').style.display = 'block';
                        initMap();
                        
                        if (rider.lat && rider.lng) {
                            const riderPos = [parseFloat(rider.lat), parseFloat(rider.lng)];
                            if (!riderMarker) {
                                riderMarker = L.marker(riderPos, { icon: riderIcon }).addTo(map);
                            } else {
                                riderMarker.setLatLng(riderPos);
                            }
                            
                            // Fit both markers in view
                            const bounds = L.latLngBounds([customerLoc, riderPos]);
                            map.fitBounds(bounds, { padding: [50, 50] });
                        }
                    } else {
                        document.getElementById('trackingMapCard').style.display = 'none';
                    }
                }
                
                if (status === 'delivered') {
                    clearInterval(pollInterval);
                    document.getElementById('trackingMapCard').style.display = 'none';
                }
            }
        });
}

function updateTrackingUI(currentStatus) {
    const activeIdx = allStatuses.indexOf(currentStatus);
    const steps = document.querySelectorAll('.step');
    
    steps.forEach((step, idx) => {
        step.classList.remove('active', 'completed');
        if (idx < activeIdx) step.classList.add('completed');
        if (idx === activeIdx) step.classList.add('active');
        
        // Visual updates
        const icon = step.querySelector('.step-icon');
        if (idx <= activeIdx) {
            icon.style.background = 'var(--primary)';
            icon.style.color = 'white';
        } else {
            icon.style.background = '#f1f5f9';
            icon.style.color = '#94a3b8';
        }
    });
    
    document.getElementById('trackerProgress').style.width = (activeIdx / (allStatuses.length - 1) * 100) + '%';
}

function updateRiderUI(data) {
    const order = data; // Structure: { status, rider: { name, phone, photo, lat, lng } }
    const rider = order.rider;
    const card = document.getElementById('riderCard');
    card.style.display = 'flex';
    document.getElementById('riderName').innerText = rider.name + ' is managing your order';
    
    let statusText = 'Rider is assigned';
    if(order.status === 'picked_up') statusText = 'Order picked up from store';
    if(order.status === 'on_way') statusText = 'Rider is on the way to you';
    if(order.status === 'delivered') statusText = 'Order safely delivered!';
    
    document.getElementById('riderStatus').innerText = statusText;
    document.getElementById('riderPhone').href = 'tel:' + rider.phone;
    if(rider.photo) {
        document.getElementById('riderImg').src = BASE_URL + 'uploads/rider_docs/' + rider.photo;
    }
}

// Initial Map check on load
if (['on_way', 'picked_up'].includes('<?= $order['status'] ?>')) {
    initMap();
}

const pollInterval = setInterval(pollStatus, 4000); // Poll every 4 seconds
pollStatus(); // Start immediately
</script>

<style>
@keyframes pulse-live {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.5); opacity: 0.5; }
    100% { transform: scale(1); opacity: 1; }
}
.step.active .step-icon {
    transform: scale(1.2);
    box-shadow: 0 0 15px rgba(16, 185, 129, 0.4);
}
.step.completed .step-icon {
    background: var(--primary) !important;
    color: white !important;
}
.step.active .step-label {
    color: var(--primary) !important;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
