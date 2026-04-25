<?php
$pageTitle = 'Order Confirmed';
require_once __DIR__ . '/includes/config.php';

$orderNum = $_GET['order'] ?? '';
if (!$orderNum) { header('Location: ' . BASE_URL); exit; }

$stmt = $pdo->prepare("SELECT * FROM dg_orders WHERE order_number = ?");
$stmt->execute([$orderNum]);
$order = $stmt->fetch();

if (!$order) { header('Location: ' . BASE_URL); exit; }

// Get items count
$stmtItems = $pdo->prepare("SELECT COUNT(*) as cnt FROM dg_order_items WHERE order_id = ?");
$stmtItems->execute([$order['id']]);
$itemCount = $stmtItems->fetch()['cnt'];

$userName = isset($_SESSION['user']) ? $_SESSION['user']['name'] : 'there';
$deliveryEst = $order['delivery_type'] === 'instant' ? 'In 10-15 minutes' : ($order['time_slot'] ?: 'Today, 2-6 PM');

require_once __DIR__ . '/includes/header.php';
?>

<div class="confirm-page">
    <div class="confirm-check anim-up">✓</div>
    
    <h1 class="anim-up" style="animation-delay:0.1s">Order Placed Successfully!</h1>
    <p class="order-id anim-up" style="animation-delay:0.15s">Order #<?= htmlspecialchars($orderNum) ?></p>
    <p class="anim-up" style="animation-delay:0.2s; color: var(--text-muted);">Thank you, <?= htmlspecialchars($userName) ?>!</p>

    <div class="confirm-details anim-up" style="animation-delay:0.25s">
        <div class="cd-row">
            <span class="cd-label">Items</span>
            <span class="cd-value"><?= $itemCount ?> items • ₹<?= number_format($order['grand_total']) ?></span>
        </div>
        <div class="cd-row">
            <span class="cd-label">Delivery to</span>
            <span class="cd-value"><?= htmlspecialchars($order['address_text']) ?></span>
        </div>
        <div class="cd-row">
            <span class="cd-label">Est. Delivery</span>
            <span class="cd-value"><?= htmlspecialchars($deliveryEst) ?></span>
        </div>
        <div class="cd-row">
            <span class="cd-label">Payment</span>
            <span class="cd-value"><?= ucfirst($order['payment_method']) ?></span>
        </div>
    </div>

    <div class="confirm-actions anim-up" style="animation-delay:0.3s">
        <a href="<?= BASE_URL ?>order.php?order=<?= urlencode($orderNum) ?>" class="btn btn-primary btn-lg">🔍 Track Order</a>
        <a href="<?= BASE_URL ?>" class="btn btn-outline btn-lg">🛒 Continue Shopping</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
