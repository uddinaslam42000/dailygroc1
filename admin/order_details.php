<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_GET['id'])) {
    header('Location: /admin/orders.php');
    exit;
}

if (isset($_POST['edit_order'])) {
    $stmt = $pdo->prepare("UPDATE dg_orders SET address_text=?, delivery_type=?, time_slot=?, status=? WHERE id=?");
    $stmt->execute([$_POST['address_text'], $_POST['delivery_type'], $_POST['time_slot'], $_POST['status'], $_GET['id']]);
    
    // Add history log if status changed
    if ($_POST['status'] !== $_POST['old_status']) {
        $pdo->prepare("INSERT INTO dg_order_status_history (order_id, status) VALUES (?, ?)")->execute([$_GET['id'], $_POST['status']]);
    }
    
    header("Location: /admin/order_details.php?id=" . (int)$_GET['id'] . "&msg=UpdateSuccessful");
    exit;
}

$pageTitle = 'Order Details';
require_once __DIR__ . '/includes/header.php';
?>
<!-- Leaflet CSS & JS for Admin -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<?php

$stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone FROM dg_orders o JOIN dg_users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$_GET['id']]);
$order = $stmt->fetch();

if (!$order) {
    echo "Order not found";
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
$stmt->execute([$order['id']]);
$items = $stmt->fetchAll();

// Fetch History
$stmt = $pdo->prepare("SELECT * FROM dg_order_status_history WHERE order_id = ? ORDER BY created_at DESC");
$stmt->execute([$order['id']]);
$history = $stmt->fetchAll();

// Fetch Rider Info
$rider = null;
if ($order['rider_id']) {
    $stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
    $stmt->execute([$order['rider_id']]);
    $rider = $stmt->fetch();
}
?>

<div class="admin-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px;">
    <div class="anim-up">
        <div class="admin-table-container " style="margin-bottom: 32px;">
            <div class="table-header">
                <h3 style="color: var(--text);">Order Items</h3>
                <span class="badge badge-info" style="margin-left: 10px;">#<?= $order['invoice_number'] ?: $order['order_number'] ?></span>
                <?php if($order['order_type'] === 'counter'): ?>
                    <span class="badge badge-success" style="margin-left: 10px;">🏪 Shop Bill</span>
                <?php else: ?>
                    <span class="badge badge-primary" style="margin-left: 10px;">🚚 Delivery</span>
                <?php endif; ?>
                <a href="/invoice.php?order_id=<?= $order['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-left: auto; padding: 6px 16px;"><i class="fas fa-file-invoice"></i> View Invoice</a>
                <button onclick="document.getElementById('editOrderModal').style.display='flex'" class="btn btn-primary btn-sm" style="margin-left: 10px; padding: 6px 16px;"><i class="fas fa-edit"></i> Edit Order</button>
            </div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td>₹<?= number_format($item['price'], 2) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div style="padding: 24px; border-top: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: flex-end; gap: 40px; font-size: 0.95rem;">
                    <div style="color: var(--text-secondary);">
                        <p>Subtotal:</p>
                        <p>Delivery Fee:</p>
                        <p>Packaging:</p>
                        <p style="font-weight: 800; color: var(--text); font-size: 1.1rem; margin-top: 10px;">Grand Total:</p>
                    </div>
                    <div style="text-align: right; font-weight: 700; color: var(--text);">
                        <p>₹<?= number_format($order['subtotal'], 2) ?></p>
                        <p>₹<?= number_format($order['delivery_fee'], 2) ?></p>
                        <p>₹<?= number_format($order['packaging'], 2) ?></p>
                        <p style="font-weight: 800; color: var(--primary); font-size: 1.1rem; margin-top: 10px;">₹<?= number_format($order['grand_total'], 2) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($order['order_type'] === 'delivery'): ?>
        <!-- Status History -->
        <div class="admin-card anim-up" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 24px; animation-delay: 0.2s;">
            <h4 style="margin-bottom: 20px; color: var(--text);">Delivery Timeline</h4>
            <div class="timeline-container" style="position: relative; padding-left: 30px;">
                <?php if (empty($history)): ?>
                    <p style="color:#94a3b8; font-size:0.9rem;">No status updates yet.</p>
                <?php endif; ?>
                <?php foreach ($history as $idx => $h): ?>
                <div class="timeline-item" style="position: relative; padding-bottom: 24px;">
                    <?php if ($idx < count($history) - 1): ?>
                        <div class="timeline-line" style="position: absolute; left: -21px; top: 10px; bottom: -10px; width: 2px; background: var(--border);"></div>
                    <?php endif; ?>
                    <div class="timeline-dot" style="position: absolute; left: -25px; top: 2px; width: 10px; height: 10px; border-radius: 50%; background: <?= $idx == 0 ? 'var(--primary)' : 'var(--text-muted)' ?>; border: 3px solid var(--bg-card); box-shadow: 0 0 0 1px var(--border); z-index: 2;"></div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <span style="font-weight: 700; font-size: 0.9rem; color: var(--text); text-transform: uppercase;"><?= str_replace('_', ' ', $h['status']) ?></span>
                            <p style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 4px;"><?= $h['notes'] ?: 'No additional notes' ?></p>
                        </div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;"><?= date('d M, H:i', strtotime($h['created_at'])) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="anim-up" style="animation-delay: 0.1s;">
        <!-- Rider Info -->
        <?php if ($rider && $order['order_type'] === 'delivery'): ?>
        <div class="admin-card" style="border-radius: 20px; border: 1px solid var(--border); padding: 24px; margin-bottom: 24px; background: var(--bg-card);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h4 style="margin:0; color: var(--text);">Assigned Rider</h4>
                <span class="badge" style="background: <?= $rider['is_online'] ? '#10b981' : '#ef4444' ?>; color: white;"><?= $rider['is_online'] ? 'Online' : 'Offline' ?></span>
            </div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                <img src="<?= $rider['profile_photo'] ? '/uploads/rider_docs/'.$rider['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($rider['name']).'&background=6366f1&color=fff' ?>" style="width: 56px; height: 56px; border-radius: 16px; object-fit: cover;">
                <div>
                    <h5 style="margin: 0; font-size: 1.05rem;"><?= htmlspecialchars($rider['name']) ?></h5>
                    <small style="color: #64748b;"><?= htmlspecialchars($rider['vehicle_type']) ?> • <?= htmlspecialchars($rider['vehicle_number']) ?></small>
                </div>
            </div>
            <div style="display:flex; gap:10px;">
                <a href="tel:<?= $rider['phone'] ?>" class="btn btn-outline btn-sm" style="flex:1; text-align:center; text-decoration:none;"><i class="fas fa-phone"></i> Call</a>
                <button class="btn btn-outline btn-sm" style="flex:1;"><i class="fas fa-map-marker-alt"></i> Track</button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Customer Info -->
        <div class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 24px; margin-bottom: 24px;">
            <h4 style="margin-bottom: 16px; color: var(--text);">Customer Details</h4>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($order['customer_name']) ?>&background=10b981&color=fff" style="width: 48px; height: 48px; border-radius: 50%;">
                <div>
                    <h5 style="margin: 0; color: var(--text);"><?= htmlspecialchars($order['customer_name']) ?></h5>
                    <small style="color: var(--text-secondary);"><?= htmlspecialchars($order['customer_email']) ?></small>
                </div>
            </div>
            <p style="font-size: 0.9rem; margin: 8px 0; color: var(--text);">📱 <?= htmlspecialchars($order['customer_phone'] ?? 'N/A') ?></p>
            <hr style="border: none; border-top: 1px solid var(--border); margin: 16px 0;">
            
            <?php if ($order['order_type'] === 'delivery'): ?>
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h4 style="margin-bottom: 12px; color: var(--text);">Delivery Address</h4>
                <?php if ($order['lat'] && $order['lng']): ?>
                    <a href="https://maps.google.com/?q=<?= $order['lat'] ?>,<?= $order['lng'] ?>" target="_blank" class="btn btn-sm btn-outline" style="border-radius:12px; font-size:0.75rem;"><i class="fas fa-external-link-alt"></i> Google Maps</a>
                <?php endif; ?>
            </div>
            <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; margin-bottom:12px;"><?= nl2br(htmlspecialchars($order['address_text'])) ?></p>
            
            <?php if ($order['lat'] && $order['lng']): ?>
                <div id="adminOrderMap" style="height: 180px; width:100%; border-radius: 12px; z-index: 1; border:1px solid var(--border);"></div>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const lat = <?= $order['lat'] ?>;
                        const lng = <?= $order['lng'] ?>;
                        const map = L.map('adminOrderMap').setView([lat, lng], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap'
                        }).addTo(map);
                        
                        const customIcon = L.icon({
                            iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
                            shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
                            iconSize: [25, 41],
                            iconAnchor: [12, 41]
                        });
                        L.marker([lat, lng], {icon: customIcon}).addTo(map);
                    });
                </script>
            <?php else: ?>
                <div style="background:#f1f5f9; padding:12px; border-radius:12px; font-size:0.8rem; color:#64748b; text-align:center;">
                    No GPS coordinates captured for this order.
                </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Order Summary -->
        <div class="admin-card" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); padding: 24px;">
            <h4 style="margin-bottom: 16px; color: var(--text);">Order Summary</h4>
            <div style="font-size: 0.9rem; color: var(--text-secondary);">
                <p>Status: <span class="badge" style="background: var(--bg); color: var(--text); font-size: 0.75rem; vertical-align: middle;"><?= strtoupper($order['status']) ?></span></p>
                <p>Payment: <span style="color: var(--text); font-weight: 600;"><?= strtoupper($order['payment_method']) ?></span></p>
                <p>Delivery: <span style="color: var(--text); font-weight: 600;"><?= ucfirst($order['delivery_type']) ?></span></p>
                <p>Slot: <span style="color: var(--text); font-weight: 600;"><?= $order['time_slot'] ?: 'Instant' ?></span></p>
                <p>Date: <span style="color: var(--text); font-weight: 600;"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span></p>
            </div>
        </div>
    </div>
</div>

<!-- Edit Order Modal -->
<div id="editOrderModal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">
    <div style="background:var(--surface); padding:30px; border-radius:20px; max-width:500px; width:100%; position:relative; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
        <button onclick="document.getElementById('editOrderModal').style.display='none'" style="position:absolute; right:20px; top:20px; border:none; background:none; font-size:1.5rem; cursor:pointer; color:var(--text-muted);">&times;</button>
        <h4 style="font-size:1.25rem; font-weight:700; color:var(--text); margin-bottom:20px;">Edit Order</h4>
        
        <form method="POST">
            <input type="hidden" name="edit_order" value="1">
            <input type="hidden" name="old_status" value="<?= htmlspecialchars($order['status']) ?>">
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px; font-weight:600;">Status</label>
                <select name="status" class="form-control">
                    <?php foreach(['placed','assigned','packed','picked_up','on_way','arrived','delivered','cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $order['status'] == $st ? 'selected' : '' ?>><?= strtoupper(str_replace('_', ' ', $st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px; font-weight:600;">Delivery Type</label>
                <select name="delivery_type" class="form-control">
                    <option value="instant" <?= $order['delivery_type'] == 'instant' ? 'selected' : '' ?>>Instant Delivery</option>
                    <option value="scheduled" <?= $order['delivery_type'] == 'scheduled' ? 'selected' : '' ?>>Scheduled Delivery</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px; font-weight:600;">Time Slot</label>
                <input type="text" name="time_slot" class="form-control" value="<?= htmlspecialchars($order['time_slot'] ?? '') ?>" placeholder="e.g. 10:00 AM - 11:00 AM">
            </div>

            <div class="form-group" style="margin-bottom: 25px;">
                <label style="display:block; margin-bottom:5px; font-weight:600;">Delivery Address</label>
                <textarea name="address_text" class="form-control" rows="3"><?= htmlspecialchars($order['address_text']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:14px; border-radius:12px; font-weight:700;">Save Changes</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
