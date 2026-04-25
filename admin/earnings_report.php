<?php
$pageTitle = 'Earnings Report';
require_once __DIR__ . '/includes/header.php';

// Fetch orders with grand_total and rider_earnings
$stmt = $pdo->query("SELECT o.*, u.name as customer_name, r.name as rider_name 
                    FROM dg_orders o 
                    JOIN dg_users u ON o.user_id = u.id 
                    LEFT JOIN dg_riders r ON o.rider_id = r.id 
                    WHERE o.status = 'delivered'
                    ORDER BY o.id DESC");
$orders = $stmt->fetchAll();

// Calculate totals
$total_value = 0;
$total_rider_pay = 0;
foreach ($orders as $o) {
    $total_value += $o['grand_total'];
    $total_rider_pay += $o['rider_earnings'];
}
$admin_share = $total_value - $total_rider_pay;
?>

<div class="stats-grid anim-up" style="margin-bottom: 24px;">
    <div class="stat-card-admin">
        <div class="sa-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;"><i class="fas fa-shopping-cart"></i></div>
        <div class="sa-content">
            <h4>Total Order Value</h4>
            <span class="sa-value">₹<?= number_format($total_value, 2) ?></span>
        </div>
    </div>
    <div class="stat-card-admin">
        <div class="sa-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;"><i class="fas fa-motorcycle"></i></div>
        <div class="sa-content">
            <h4>Total Rider Pay</h4>
            <span class="sa-value">₹<?= number_format($total_rider_pay, 2) ?></span>
        </div>
    </div>
    <div class="stat-card-admin">
        <div class="sa-icon" style="background: rgba(99, 102, 241, 0.1); color: #6366f1;"><i class="fas fa-vault"></i></div>
        <div class="sa-content">
            <h4>Admin Net Share</h4>
            <span class="sa-value">₹<?= number_format($admin_share, 2) ?></span>
        </div>
    </div>
</div>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <h3 style="color: var(--text);">Earnings Breakdown by Order</h3>
        <button onclick="window.print()" class="btn btn-outline btn-sm"><i class="fas fa-print"></i> Export</button>
    </div>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Date</th>
                <th>Rider</th>
                <th>Order Value</th>
                <th>Rider Earning</th>
                <th>Platform Share</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                <td style="font-size: 0.85rem; color: var(--text-secondary);"><?= date('d M, Y', strtotime($o['created_at'])) ?></td>
                <td><?= htmlspecialchars($o['rider_name'] ?: 'N/A') ?></td>
                <td style="font-weight: 600;">₹<?= number_format($o['grand_total'], 2) ?></td>
                <td style="color: var(--primary); font-weight: 700;">₹<?= number_format($o['rider_earnings'], 2) ?></td>
                <td style="color: var(--text-secondary); font-weight: 600;">₹<?= number_format($o['grand_total'] - $o['rider_earnings'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($orders)): ?>
            <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--text-secondary);">No delivered orders yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
