<?php
$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

$userId = $_SESSION['user']['id'];
$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? 'all';

// Fetch orders
$query = "SELECT * FROM dg_orders WHERE user_id = ?";
$params = [$userId];

if ($statusFilter === 'pending') {
    $query .= " AND status IN ('placed', 'packed', 'on_way')";
}
if ($typeFilter !== 'all') {
    $query .= " AND order_type = ?";
    $params[] = $typeFilter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="nav-subheader" style="background: var(--bg); border-bottom: 1px solid var(--border); padding: 15px 0;">
    <div class="container container-dashboard" style="display:flex; align-items:center; justify-content:space-between; padding:0 24px;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="<?= BASE_URL ?>profile.php" class="back-link" style="color:var(--text); font-weight:800; display:flex; align-items:center; gap:10px; text-decoration:none;">
                <span class="back-icon" style="background:var(--bg-card); width:32px; height:32px; border-radius:10px; display:flex; align-items:center; justify-content:center; border:1px solid var(--border); box-shadow:var(--shadow-sm);">←</span>
                <span class="back-text"><?= ($statusFilter === 'pending') ? 'Pending Orders' : __('my_orders') ?></span>
            </a>
        </div>
        <?php if ($statusFilter === 'pending'): ?>
            <a href="<?= BASE_URL ?>orders.php" class="btn-clear-filter" style="font-size: 0.7rem; font-weight: 700; color: white; background: var(--primary); padding: 6px 12px; border-radius: 100px; text-decoration: none;">Show All</a>
        <?php endif; ?>
    </div>
</div>

<div class="container container-dashboard anim-up">
    <div class="main-content-column" style="grid-column: 1 / -1;">
        <div class="tabs-container" style="margin-bottom: 24px; display:flex; gap:12px;">
            <a href="?type=all" class="cat-bar-item <?= $typeFilter === 'all' ? 'active' : '' ?>">All</a>
            <a href="?type=delivery" class="cat-bar-item <?= $typeFilter === 'delivery' ? 'active' : '' ?>">🚚 Delivery</a>
            <a href="?type=counter" class="cat-bar-item <?= $typeFilter === 'counter' ? 'active' : '' ?>">🏪 Store Bills</a>
        </div>
    <?php if (empty($orders)): ?>
        <div class="cart-empty" style="margin-top:40px;">
            <div class="empty-icon">📦</div>
            <h2><?= __('no_orders') ?></h2>
            <p>You haven't placed any orders yet.</p>
            <a href="<?= BASE_URL ?>" class="btn btn-primary" style="margin-top:20px;"><?= __('start_shopping') ?></a>
        </div>
    <?php else: ?>
        <div class="order-list">
            <?php foreach ($orders as $o): ?>
            <a href="<?= BASE_URL ?>order_details.php?id=<?= $o['id'] ?>" class="order-card" style="display:flex; justify-content:space-between; padding:20px; border:1px solid var(--border); border-radius:20px; margin-bottom:16px; text-decoration:none; color:inherit; background:var(--bg-card); transition:var(--transition); box-shadow:var(--shadow-sm);">
                <div class="order-info">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <span class="order-id" style="font-weight:900; font-size:1.05rem; color:var(--text);">#<?= htmlspecialchars($o['invoice_number'] ?: $o['order_number']) ?></span>
                        <?php if ($o['order_type'] === 'counter'): ?>
                            <span style="font-size:0.65rem; font-weight:800; background:rgba(22, 163, 74, 0.1); color:#16a34a; padding:4px 10px; border-radius:8px;">🏪 STORE BILL</span>
                        <?php else: ?>
                            <span style="font-size:0.65rem; font-weight:800; background:rgba(37, 99, 235, 0.1); color:#2563eb; padding:4px 10px; border-radius:8px;">🚚 DELIVERY</span>
                        <?php endif; ?>
                    </div>
                    <div class="order-meta" style="font-size:0.9rem; color:var(--text-muted); display:flex; gap:15px;">
                        <span>📅 <?= date('d M, Y', strtotime($o['created_at'])) ?></span>
                        <span style="font-weight:800; color:var(--primary);">₹<?= number_format($o['grand_total']) ?></span>
                    </div>
                    <div class="order-status" style="margin-top:12px;">
                        <span class="status-badge status-<?= $o['status'] ?>" style="font-size:0.7rem; font-weight:800; padding:6px 12px; border-radius:10px; text-transform:uppercase; letter-spacing:0.5px;">
                            <?= __( $o['status'] ) ?>
                        </span>
                    </div>
                </div>
                <div class="menu-arrow" style="align-self:center; width:40px; height:40px; border-radius:50%; background:var(--bg); display:flex; align-items:center; justify-content:center; color:var(--text-light); transition:var(--transition);">›</div>
            </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
