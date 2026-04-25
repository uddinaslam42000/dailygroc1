<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) exit;

$orderId = $_GET['order_id'] ?? 0;

$stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.phone as customer_phone, re.* 
                      FROM dg_orders o 
                      JOIN dg_users u ON o.user_id = u.id 
                      JOIN dg_rider_earnings re ON o.id = re.order_id 
                      WHERE o.id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    echo "Order not found.";
    exit;
}

$stmtItems = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
    <h2 style="font-size: 1.5rem;">Order Details</h2>
    <span class="status-badge" style="padding: 6px 12px; font-size: 0.8rem;">Delivered</span>
</div>

<div class="detail-row">
    <span>Order ID</span>
    <span>#<?= $order['order_number'] ?></span>
</div>
<div class="detail-row">
    <span>Date & Time</span>
    <span><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span>
</div>
<div class="detail-row">
    <span>Customer</span>
    <span><?= htmlspecialchars($order['customer_name']) ?></span>
</div>
<div class="detail-row">
    <span>Address</span>
    <span style="max-width: 60%; font-weight: 400;"><?= htmlspecialchars($order['address_text']) ?></span>
</div>

<div class="item-list">
    <h4 style="margin-bottom: 10px; font-size: 0.9rem;">Order Items</h4>
    <?php foreach ($items as $item): ?>
        <div class="item-row">
            <span><?= $item['quantity'] ?>x <?= htmlspecialchars($item['product_name']) ?></span>
            <span>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
        </div>
    <?php endforeach; ?>
    <div class="item-row" style="margin-top: 8px; border-top: 1px dashed var(--border); padding-top: 8px; font-weight: 700;">
        <span>Order Total</span>
        <span>₹<?= number_format($order['grand_total'], 2) ?></span>
    </div>
</div>

<div style="margin-top: 24px;">
    <h4 style="margin-bottom: 15px; font-size: 1rem;">Earnings Breakdown</h4>
    <div class="detail-row">
        <span>Base Pay</span>
        <span>₹<?= number_format($order['base_pay'], 2) ?></span>
    </div>
    <div class="detail-row">
        <span>Distance Pay (<?= $order['distance_km'] ?> km)</span>
        <span>₹<?= number_format($order['distance_pay'], 2) ?></span>
    </div>
    <?php if ($order['peak_multiplier'] > 1): ?>
    <div class="detail-row">
        <span>Peak Multiplier (x<?= $order['peak_multiplier'] ?>)</span>
        <span>₹<?= number_format(($order['base_pay'] + $order['distance_pay']) * ($order['peak_multiplier'] - 1), 2) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($order['rain_bonus'] > 0): ?>
    <div class="detail-row">
        <span>Rain Bonus</span>
        <span>₹<?= number_format($order['rain_bonus'], 2) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($order['tip_amount'] > 0): ?>
    <div class="detail-row">
        <span>Customer Tip</span>
        <span>₹<?= number_format($order['tip_amount'], 2) ?></span>
    </div>
    <?php endif; ?>
    <div class="detail-row" style="border: none; margin-top: 5px;">
        <span style="font-size: 1.1rem; color: var(--text-main); font-weight: 700;">Total Earned</span>
        <span style="font-size: 1.25rem; color: var(--primary); font-weight: 800;">₹<?= number_format($order['total_earned'], 2) ?></span>
    </div>
</div>

<button onclick="document.getElementById('orderModal').classList.remove('active')" class="filter-chip active" style="width: 100%; margin-top: 25px; height: 50px; border-radius: 14px;">CLOSE</button>
