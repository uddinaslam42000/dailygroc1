<?php
$pageTitle = 'Order Details';
require_once __DIR__ . '/includes/config.php';

$orderNum = $_GET['order'] ?? '';
if (!$orderNum) { header('Location: ' . BASE_URL); exit; }

$stmt = $pdo->prepare("SELECT * FROM dg_orders WHERE order_number = ?");
$stmt->execute([$orderNum]);
$order = $stmt->fetch();

if (!$order) { header('Location: ' . BASE_URL); exit; }

// Fetch order items
$stmtItems = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
$stmtItems->execute([$order['id']]);
$items = $stmtItems->fetchAll();

// Fetch rider info if assigned
$riderInfo = null;
if ($order['rider_id']) {
    $stmtRider = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
    $stmtRider->execute([$order['rider_id']]);
    $riderInfo = $stmtRider->fetch();
}

// Status Display Mapping
$statusMap = [
    'placed' => 'placed',
    'assigned' => 'placed',
    'packed' => 'packed',
    'picked_up' => 'on_way',
    'on_way' => 'on_way',
    'arrived' => 'on_way',
    'delivered' => 'delivered',
    'cancelled' => 'cancelled'
];

$displayStatus = $statusMap[$order['status']] ?? 'placed';

// Status steps for the tracker
$statuses = [
    'placed' => 'Placed', 
    'packed' => 'Packed', 
    'on_way' => 'On Way', 
    'delivered' => 'Delivered'
];
$statusIcons = [
    'placed' => '✅', 
    'packed' => '📦', 
    'on_way' => '🚴', 
    'delivered' => '🏠'
];

// Label for the badge
$statusLabels = [
    'placed' => 'Order Placed',
    'assigned' => 'Rider Assigned',
    'packed' => 'Packed',
    'picked_up' => 'Picked Up',
    'on_way' => 'En Route',
    'arrived' => 'Arrived at Location',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled'
];

$currentIdx = array_search($displayStatus, array_keys($statuses));

$orderDate = date('d M Y', strtotime($order['created_at']));
$orderTime = date('g:i A', strtotime($order['created_at']));

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <button class="back-btn" onclick="history.back()">←</button>
    <h1 class="page-title">Order Details</h1>
</div>

<div class="order-page">
    <!-- Order Header -->
    <div class="order-header anim-up">
        <div>
            <h1>Order #<?= htmlspecialchars($orderNum) ?></h1>
            <div class="order-date"><?= $orderDate ?></div>
        </div>
        <span class="btn btn-sm btn-outline" style="text-transform:uppercase; font-size:0.72rem;"><?= $statusLabels[$order['status']] ?? 'Processing' ?></span>
    </div>

    <!-- Status Tracker -->
    <div class="status-tracker anim-up" style="animation-delay:0.1s">
        <?php $i = 0; foreach ($statuses as $key => $label): 
            $class = '';
            if ($i < $currentIdx) $class = 'done';
            elseif ($i === $currentIdx) $class = 'done current';
        ?>
        <div class="status-step <?= $class ?>">
            <div class="status-dot"><?= $class ? $statusIcons[$key] : '' ?></div>
            <div class="status-label"><?= $label ?></div>
            <?php if ($i === $currentIdx): ?>
                <div class="status-time"><?= $orderTime ?></div>
            <?php endif; ?>
        </div>
        <?php $i++; endforeach; ?>
    </div>

    <!-- Delivery Partner -->
    <div class="partner-card anim-up" style="animation-delay:0.15s">
        <?php if ($riderInfo): ?>
            <div class="partner-avatar">
                <?php if ($riderInfo['profile_photo']): ?>
                    <img src="/uploads/rider_docs/<?= $riderInfo['profile_photo'] ?>" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                <?php else: ?>
                    🧑‍💼
                <?php endif; ?>
            </div>
            <div class="partner-info">
                <div class="partner-name"><?= htmlspecialchars($riderInfo['name']) ?></div>
                <div class="partner-rating">⭐ 4.8 • Delivery Partner</div>
            </div>
            <div class="partner-actions">
                <a href="tel:<?= $riderInfo['phone'] ?>" class="partner-action-btn" title="Call" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">📞</a>
                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $riderInfo['phone']) ?>" class="partner-action-btn" title="Chat" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">💬</a>
            </div>
        <?php else: ?>
            <div class="partner-avatar">⏳</div>
            <div class="partner-info">
                <div class="partner-name">Assigning Partner...</div>
                <div class="partner-rating">Searching for nearby riders</div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Delivery Details -->
    <div class="checkout-section anim-up" style="animation-delay:0.2s">
        <h3>📍 Delivery Details</h3>
        <div class="bill-row muted"><span>Address</span> <span><?= htmlspecialchars($order['address_text']) ?></span></div>
        <div class="bill-row muted"><span>Type</span> <span><?= ucfirst($order['delivery_type']) ?></span></div>
        <?php if ($order['time_slot']): ?>
        <div class="bill-row muted"><span>Slot</span> <span><?= htmlspecialchars($order['time_slot']) ?></span></div>
        <?php endif; ?>
    </div>

    <!-- Items -->
    <div class="order-items-card anim-up" style="animation-delay:0.25s">
        <h3 style="font-size:1rem; font-weight:700; margin-bottom:12px;">🛍️ Items</h3>
        <?php foreach ($items as $item): ?>
        <div class="order-item-row">
            <div>
                <div class="oi-name"><?= htmlspecialchars($item['product_name']) ?></div>
                <div class="oi-qty"><?= $item['quantity'] ?> × ₹<?= number_format($item['price']) ?></div>
            </div>
            <div class="oi-price">₹<?= number_format($item['price'] * $item['quantity']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Payment -->
    <div class="checkout-section anim-up" style="animation-delay:0.3s">
        <h3>💳 Payment</h3>
        <div class="bill-row"><span><?= ucfirst($order['payment_method']) ?></span> <span style="font-weight:700;">₹<?= number_format($order['grand_total']) ?></span></div>
    </div>

    <!-- Bill -->
    <div class="bill-card anim-up" style="animation-delay:0.35s">
        <h3>Bill Details</h3>
        <div class="bill-row muted"><span>Item Total</span> <span>₹<?= number_format($order['subtotal']) ?></span></div>
        <div class="bill-row muted"><span>Delivery Fee</span> <span><?= $order['delivery_fee'] > 0 ? '₹' . number_format($order['delivery_fee']) : 'FREE' ?></span></div>
        <div class="bill-row muted"><span>Taxes & Charges</span> <span>₹<?= number_format($order['taxes']) ?></span></div>
        <div class="bill-row muted"><span>Packaging</span> <span>₹<?= number_format($order['packaging']) ?></span></div>
        <div class="bill-row total"><span>Grand Total</span> <span>₹<?= number_format($order['grand_total']) ?></span></div>
    </div>

    <!-- Actions -->
    <div class="order-actions anim-up" style="animation-delay:0.4s">
        <button class="btn btn-primary">🔄 Reorder</button>
        <button class="btn btn-outline">🎧 Contact Support</button>
        <button class="btn btn-outline" onclick="shareOrder()">📤 Share</button>
    </div>
</div>

<script>
function shareOrder() {
    if (navigator.share) {
        navigator.share({
            title: 'My Daily Groc Order',
            text: 'Order #<?= $orderNum ?> — ₹<?= number_format($order['grand_total']) ?>',
            url: window.location.href
        });
    } else {
        navigator.clipboard.writeText(window.location.href);
    }
}

// Real-time Status Polling
function pollStatus() {
    const orderNum = '<?= $orderNum ?>';
    fetch(BASE_URL + `api_order_status.php?order=${orderNum}`)
        .then(r => r.json())
        .then(data => {
            if (data.status) {
                // Update badge
                const labels = <?= json_encode($statusLabels) ?>;
                const badge = document.querySelector('.order-header .btn');
                if (badge) badge.innerText = labels[data.status] || data.status;
                
                // Update tracker
                const statusMap = <?= json_encode($statusMap) ?>;
                const displayStatus = statusMap[data.status] || 'placed';
                const statuses = <?= json_encode(array_keys($statuses)) ?>;
                const currentIdx = statuses.indexOf(displayStatus);
                
                document.querySelectorAll('.status-step').forEach((step, i) => {
                    step.classList.remove('done', 'current');
                    if (i < currentIdx) step.classList.add('done');
                    else if (i === currentIdx) step.classList.add('done', 'current');
                });

                // Update Partner Card
                const partnerCard = document.querySelector('.partner-card');
                if (data.rider && partnerCard && !partnerCard.dataset.assigned) {
                    partnerCard.dataset.assigned = "true";
                    const riderPhoto = data.rider.photo ? `/uploads/rider_docs/${data.rider.photo}` : null;
                    const cleanPhone = data.rider.phone.replace(/[^0-9]/g, '');
                    
                    partnerCard.innerHTML = `
                        <div class="partner-avatar">
                            ${riderPhoto ? `<img src="${riderPhoto}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">` : '🧑‍💼'}
                        </div>
                        <div class="partner-info">
                            <div class="partner-name">${data.rider.name}</div>
                            <div class="partner-rating">⭐ 4.8 • Delivery Partner</div>
                        </div>
                        <div class="partner-actions">
                            <a href="tel:${data.rider.phone}" class="partner-action-btn" title="Call" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">📞</a>
                            <a href="https://wa.me/${cleanPhone}" class="partner-action-btn" title="Chat" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">💬</a>
                        </div>
                    `;
                }
            }
        });
}
setInterval(pollStatus, 5000);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
