<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

// Fetch metrics
$metrics = [
    'total_orders' => $pdo->query("SELECT COUNT(*) FROM dg_orders")->fetchColumn(),
    'pending_orders' => $pdo->query("SELECT COUNT(*) FROM dg_orders WHERE status IN ('placed', 'packed', 'on_way')")->fetchColumn(),
    'total_customers' => $pdo->query("SELECT COUNT(*) FROM dg_users WHERE role = 'user'")->fetchColumn(),
    'total_products' => $pdo->query("SELECT COUNT(*) FROM dg_products")->fetchColumn(),
    'low_stock' => $pdo->query("SELECT COUNT(*) FROM dg_products WHERE stock_qty <= low_stock_threshold")->fetchColumn(),
    'revenue' => $pdo->query("SELECT SUM(grand_total) FROM dg_orders WHERE status = 'delivered'")->fetchColumn() ?? 0,
    'pending_withdrawals' => $pdo->query("SELECT COUNT(*) FROM dg_rider_withdrawals WHERE status = 'pending'")->fetchColumn(),
];

// Recent orders
$recentOrders = $pdo->query("SELECT o.*, u.name as customer_name FROM dg_orders o JOIN dg_users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();
?>

<div class="stats-grid anim-up">
    <div class="stat-card-admin" onclick="location.href='<?= BASE_URL ?>admin/orders.php'" style="cursor: pointer;">
        <div class="sa-icon" style="background: #e0f2fe; color: #0ea5e9;">🛍️</div>
        <div class="sa-content">
            <h4>Total Orders</h4>
            <span class="sa-value" id="stat-total-orders"><?= number_format($metrics['total_orders']) ?></span>
            <small id="stat-pending-orders" style="color: #64748b;"><?= $metrics['pending_orders'] ?> Pending</small>
        </div>
    </div>
    <div class="stat-card-admin" onclick="location.href='<?= BASE_URL ?>admin/products.php'" style="cursor: pointer;">
        <div class="sa-icon" style="background: #fef3c7; color: #d97706;">📦</div>
        <div class="sa-content">
            <h4>Products</h4>
            <span class="sa-value" id="stat-total-products"><?= number_format($metrics['total_products']) ?></span>
            <small id="stat-low-stock" style="color: #ef4444; font-weight:600;"><?= $metrics['low_stock'] ?> Low Stock</small>
        </div>
    </div>
    <div class="stat-card-admin" onclick="location.href='<?= BASE_URL ?>admin/users.php'" style="cursor: pointer;">
        <div class="sa-icon" style="background: #dcfce7; color: #22c55e;">👥</div>
        <div class="sa-content">
            <h4>Customers</h4>
            <span class="sa-value" id="stat-total-customers"><?= number_format($metrics['total_customers']) ?></span>
            <small style="color: #64748b;">Active users</small>
        </div>
    </div>
    <div class="stat-card-admin">
        <div class="sa-icon" style="background: #fae8ff; color: #d946ef;">💰</div>
        <div class="sa-content">
            <h4>Total Revenue</h4>
            <span class="sa-value" id="stat-revenue">₹<?= number_format($metrics['revenue']) ?></span>
            <div class="live-indicator-mini">
                <span class="pulse-s"></span>
                <span>Live</span>
            </div>
        </div>
    </div>
</div>

<style>
.live-indicator-mini {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 5px;
}
.live-indicator-mini span:last-child {
    font-size: 0.7rem;
    font-weight: 700;
    color: #16a34a;
    text-transform: uppercase;
}
.pulse-s {
    width: 6px;
    height: 6px;
    background: #22c55e;
    border-radius: 50%;
    animation: pulse-s-green 2s infinite;
}
@keyframes pulse-s-green {
    0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
    70% { box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
    100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
}
</style>


<div class="admin-grid">
    <div class="admin-table-container anim-up" style="animation-delay: 0.1s; overflow-x: auto;">
        <div class="table-header">
            <h3>Recent Orders</h3>
            <a href="<?= BASE_URL ?>admin/orders.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="recent-orders-body">
                <?php foreach ($recentOrders as $order): ?>
                <tr>
                    <td><strong><?= $order['order_number'] ?></strong></td>
                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                    <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                    <td>₹<?= number_format($order['grand_total'], 2) ?></td>
                    <td>
                        <?php
                            $st = $order['status'];
                            $badgeClass = 'info';
                            if ($st == 'delivered') $badgeClass = 'success';
                            elseif (in_array($st, ['cancelled', 'rejected'])) $badgeClass = 'danger';
                            elseif (in_array($st, ['placed', 'pending'])) $badgeClass = 'warning';
                            elseif (in_array($st, ['assigned', 'packed'])) $badgeClass = 'info';
                            elseif (in_array($st, ['picked_up', 'on_way', 'in_transit'])) $badgeClass = 'primary';
                        ?>
                        <span class="badge badge-<?= $badgeClass ?>">
                            <?= strtoupper(str_replace('_', ' ', $st)) ?>
                        </span>
                    </td>

                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="display: flex; flex-direction: column; gap: 24px;">
        <!-- Payout Requests Card (Dynamic) -->
        <div id="payoutRequestsCard" class="admin-card anim-up" style="display: none; border-left: 4px solid var(--warning); animation-delay: 0.15s;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h3 style="margin:0; font-size:1.1rem;"><i class="fas fa-hand-holding-usd" style="color:var(--warning); margin-right:8px;"></i> Payout Requests</h3>
                <span class="badge badge-warning" id="payout-count-badge">0</span>
            </div>
            <div id="payout-list" style="display:flex; flex-direction:column; gap:12px;">
                <!-- Loaded via AJAX -->
            </div>
            <a href="<?= BASE_URL ?>admin/withdrawals.php" class="btn btn-outline btn-sm" style="width:100%; margin-top:15px;">Manage Withdrawals</a>
        </div>

        <div class="admin-card anim-up" style="animation-delay: 0.2s;">
            <h3 style="margin-bottom: 0;">Sales Overview</h3>
            <div class="chart-container">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            datasets: [{
                label: 'Sales (₹)',
                data: [1200, 1900, 1500, 2500, 2200, 3000, 2800],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { 
                    beginAtZero: true, 
                    grid: { color: document.documentElement.getAttribute('data-theme') === 'dark' ? 'rgba(255,255,255,0.1)' : '#f1f5f9' },
                    ticks: { color: document.documentElement.getAttribute('data-theme') === 'dark' ? 'rgba(255,255,255,0.7)' : '#64748b' }
                },
                x: { 
                    grid: { display: false },
                    ticks: { color: document.documentElement.getAttribute('data-theme') === 'dark' ? 'rgba(255,255,255,0.7)' : '#64748b' }
                }
            }
        }
    });

    // Real-time updates every 3 seconds
    setInterval(updateDashboardStats, 3000);
});

async function updateDashboardStats() {
    try {
        const response = await fetch('<?= BASE_URL ?>admin/api/dashboard_stats.php');
        const data = await response.json();
        
        if (data.error) return;

        // Update KPI Cards
        document.getElementById('stat-total-orders').innerText = data.metrics.total_orders_fmt;
        document.getElementById('stat-pending-orders').innerText = data.metrics.pending_orders + ' Pending';
        document.getElementById('stat-total-products').innerText = data.metrics.total_products_fmt;
        document.getElementById('stat-low-stock').innerText = data.metrics.low_stock + ' Low Stock';
        document.getElementById('stat-total-customers').innerText = data.metrics.total_customers_fmt;
        document.getElementById('stat-revenue').innerText = data.metrics.revenue_fmt;

        // Update Recent Orders Table
        const tbody = document.getElementById('recent-orders-body');
        let html = '';
        data.recent_orders.forEach(order => {
            const st = order.status;
            let badgeClass = 'info';
            if (st === 'delivered') badgeClass = 'success';
            else if (['cancelled', 'rejected'].includes(st)) badgeClass = 'danger';
            else if (['placed', 'pending'].includes(st)) badgeClass = 'warning';
            else if (['assigned', 'packed'].includes(st)) badgeClass = 'info';
            else if (['picked_up', 'on_way', 'in_transit'].includes(st)) badgeClass = 'primary';
            const date = new Date(order.created_at).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });

            
            html += `
                <tr>
                    <td><strong>${order.order_number}</strong></td>
                    <td>${order.customer_name}</td>
                    <td>${date}</td>
                    <td>₹${parseFloat(order.grand_total).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                    <td>
                        <span class="badge badge-${badgeClass}">
                            ${order.status.toUpperCase().replace('_', ' ')}
                        </span>
                    </td>

                </tr>
            `;
        });
        tbody.innerHTML = html;

        // Update Payout Requests
        const payoutCard = document.getElementById('payoutRequestsCard');
        const payoutBadge = document.getElementById('payout-count-badge');
        const payoutList = document.getElementById('payout-list');

        if (data.metrics.pending_withdrawals > 0) {
            payoutCard.style.display = 'block';
            payoutBadge.innerText = data.metrics.pending_withdrawals;
            
            let phtml = '';
            data.pending_withdrawals.forEach((pw, index) => {
                const timeStr = new Date(pw.requested_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                phtml += `
                    <div class="anim-up" style="display:flex; justify-content:space-between; align-items:center; padding:12px; background:var(--bg-card); border: 1px solid var(--border); border-radius:14px; animation-delay: ${0.1 + (index * 0.1)}s;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div style="width:36px; height:36px; border-radius:10px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; display:flex; align-items:center; justify-content:center; font-size:0.9rem;"><i class="fas fa-wallet"></i></div>
                            <div>
                                <div style="font-weight:700; font-size:0.9rem; color: var(--text);">${pw.rider_name}</div>
                                <div style="font-size:0.75rem; color:var(--text-muted);">${timeStr}</div>
                            </div>
                        </div>
                        <div style="font-weight:800; color:var(--primary); font-size:1rem;">₹${parseFloat(pw.amount).toFixed(0)}</div>
                    </div>
                `;
            });
            payoutList.innerHTML = phtml;
        } else {
            payoutCard.style.display = 'none';
        }

    } catch (e) {
        console.error("Dashboard sync error:", e);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
