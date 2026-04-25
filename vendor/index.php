<?php
$pageTitle = 'Merchant Command Center';
require_once __DIR__ . '/includes/header.php';

// Fetch REAL Data from DB for current vendor
$vendor_id = $_SESSION['vendor']['id'];

// 1. Stats
$stmt = $pdo->prepare("SELECT wallet_balance FROM dg_vendors WHERE id = ?");
$stmt->execute([$vendor_id]);
$wallet_balance = $stmt->fetchColumn();

// Total Sales (Delivered only)
$stmt = $pdo->prepare("SELECT SUM(grand_total) FROM dg_orders o JOIN dg_order_items oi ON o.id = oi.order_id JOIN dg_products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND o.status = 'delivered'");
$stmt->execute([$vendor_id]);
$total_sales = $stmt->fetchColumn() ?: 0;

// Total Orders
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT o.id) FROM dg_orders o JOIN dg_order_items oi ON o.id = oi.order_id JOIN dg_products p ON oi.product_id = p.id WHERE p.vendor_id = ?");
$stmt->execute([$vendor_id]);
$total_orders = $stmt->fetchColumn();

// Live Products
$stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_products WHERE vendor_id = ? AND status = 'active'");
$stmt->execute([$vendor_id]);
$live_products = $stmt->fetchColumn();

// 2. Recent Orders
$stmt = $pdo->prepare("SELECT DISTINCT o.* FROM dg_orders o JOIN dg_order_items oi ON o.id = oi.order_id JOIN dg_products p ON oi.product_id = p.id WHERE p.vendor_id = ? ORDER BY o.created_at DESC LIMIT 5");
$stmt->execute([$vendor_id]);
$recent_orders = $stmt->fetchAll();


// 3. Last 7 Days Sales Trend (Fixed overcounting & logic)
$trend_data = [];
$labels = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D', strtotime($date));
    
    // Calculate Vendor's item-wise share for that day
    $stmt = $pdo->prepare("
        SELECT SUM(oi.price * oi.quantity) 
        FROM dg_order_items oi 
        JOIN dg_orders o ON oi.order_id = o.id 
        JOIN dg_products p ON oi.product_id = p.id 
        WHERE p.vendor_id = ? 
        AND DATE(o.created_at) = ? 
        AND o.status != 'cancelled'
    ");
    $stmt->execute([$vendor_id, $date]);
    $trend_data[] = (float)($stmt->fetchColumn() ?: 0);
}
?>

<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px; margin-bottom: 30px;">
    <div class="card stat-card" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid rgba(16, 185, 129, 0.2); position: relative; overflow: hidden;">
        <div style="position: absolute; top: -10px; right: -10px; opacity: 0.1; font-size: 5rem; color: #10b981;"><i class="fas fa-wallet"></i></div>
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Wallet Escrow</div>
        <div style="font-size: 1.85rem; font-weight: 700; color: #10b981; margin: 8px 0;">₹<?= number_format($wallet_balance, 2) ?></div>
        <div style="font-size: 0.75rem; color: #64748b;"><i class="fas fa-history"></i> Current balance</div>
    </div>

    <div class="card stat-card">
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Settled Revenue</div>
        <div style="font-size: 1.85rem; font-weight: 700; color: #fff; margin: 8px 0;">₹<?= number_format($total_sales, 2) ?></div>
        <div style="font-size: 0.75rem; color: #64748b;">Delivered orders only</div>
    </div>

    <div class="card stat-card">
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Merchant Rating</div>
        <div style="font-size: 1.85rem; font-weight: 700; color: #f59e0b; margin: 8px 0;">4.8 <span style="font-size: 1rem; color: #64748b;">★</span></div>
        <div style="font-size: 0.75rem; color: #64748b;">Based on 12 reviews</div>
    </div>

    <div class="card stat-card">
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Platform Rank</div>
        <div style="font-size: 1.85rem; font-weight: 700; color: #fff; margin: 8px 0;">#12</div>
        <div style="font-size: 0.75rem; color: #64748b;">Top 10% in category</div>
    </div>
</div>

<div class="grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 30px;">
    <div class="card" style="padding: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px;">
            <div>
                <h3 style="font-weight: 700; color: #fff;"><i class="fas fa-chart-line" style="color: var(--primary); margin-right: 10px;"></i> Sales Dynamics</h3>
                <p style="font-size: 0.8rem; color: #64748b;">Daily revenue flow visualization</p>
            </div>
            <div style="background: rgba(52, 152, 219, 0.1); color: var(--primary); padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700;">LIVE TREND</div>
        </div>
        <div style="height: 280px;">
            <canvas id="salesTrendChart"></canvas>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 20px; font-weight: 600;">Quick Actions</h3>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <button onclick="window.location='products.php#add'" class="btn btn-primary" style="justify-content: center; height: 50px; font-weight: 700; letter-spacing: 0.5px;">
                <i class="fas fa-plus-circle"></i> ADD NEW PRODUCT
            </button>
            <button onclick="window.location='earnings.php#payout'" class="btn" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.2); justify-content: center; height: 50px; font-weight: 700;">
                <i class="fas fa-piggy-bank"></i> REQUEST PAYOUT
            </button>
            <button onclick="simulateOrder()" class="btn" style="background: rgba(16, 185, 129, 0.05); color: #10b981; border: 1px dashed rgba(16, 185, 129, 0.3); justify-content: center; height: 50px; font-weight: 600;">
                <i class="fas fa-vial"></i> SIMULATE CUSTOMER ORDER
            </button>
        </div>
    </div>
</div>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3 style="font-weight: 600;">Recent Transactions</h3>
        <a href="orders.php" style="color: var(--primary); font-size: 0.85rem; text-decoration: none; font-weight: 600;">Manage Orders <i class="fas fa-chevron-right" style="font-size: 0.7rem;"></i></a>
    </div>
    <div class="table-responsive">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <th style="padding: 15px; color: #64748b; font-weight: 500; font-size: 0.8rem; text-transform: uppercase;">ID</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 500; font-size: 0.8rem; text-transform: uppercase;">Date</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 500; font-size: 0.8rem; text-transform: uppercase;">Status</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 500; font-size: 0.8rem; text-transform: uppercase;">Total</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 500; font-size: 0.8rem; text-transform: uppercase;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_orders)): ?>
                    <tr><td colspan="5" style="text-align: center; padding: 40px; color: #64748b;">No recent orders.</td></tr>
                <?php else: foreach ($recent_orders as $o): 
                    $status_colors = [
                        'pending'   => ['bg' => 'rgba(245,158,11,0.1)', 'text' => '#f59e0b'],
                        'shipped'   => ['bg' => 'rgba(52,152,219,0.1)', 'text' => '#3498db'],
                        'delivered' => ['bg' => 'rgba(16,185,129,0.1)', 'text' => '#10b981'],
                        'cancelled' => ['bg' => 'rgba(239,68,68,0.1)', 'text' => '#ef4444']
                    ];
                    $c = $status_colors[strtolower($o['status'])] ?? ['bg' => '#333', 'text' => '#fff'];
                ?>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                    <td style="padding: 15px; font-weight: 600;">#<?= $o['order_number'] ?: $o['id'] ?></td>
                    <td style="padding: 15px; font-size: 0.85rem; color: #94a3b8;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                    <td style="padding: 15px;">
                        <span style="background: <?= $c['bg'] ?>; color: <?= $c['text'] ?>; padding: 4px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">
                            <?= $o['status'] ?>
                        </span>
                    </td>
                    <td style="padding: 15px; font-weight: 700;">₹<?= number_format($o['grand_total'], 2) ?></td>
                    <td style="padding: 15px;"><a href="orders.php?id=<?= $o['id'] ?>" class="btn" style="padding: 6px 12px; font-size: 0.75rem; background: rgba(52,152,219,0.1); color: #3498db; border: 1px solid rgba(52,152,219,0.2);">DETAILS</a></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('salesTrendChart').getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(52, 152, 219, 0.4)');
    gradient.addColorStop(1, 'rgba(52, 152, 219, 0.0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Earnings',
                data: <?= json_encode($trend_data) ?>,
                borderColor: '#3498db',
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#3498db',
                pointRadius: 4,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(30, 41, 59, 0.9)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: (context) => `Revenue: ₹${context.parsed.y.toLocaleString()}`
                    }
                }
            },
            scales: {
                y: { 
                    beginAtZero: true, 
                    grid: { color: 'rgba(255,255,255,0.05)' }, 
                    ticks: { 
                        color: '#94a3b8',
                        callback: (value) => '₹' + value.toLocaleString()
                    } 
                },
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
            }
        }
    });

    function simulateOrder() {
        if (!confirm("This will create a random mock order for your products. Proceed?")) return;
        fetch('ajax/simulate_order.php')
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    alert("Order #"+data.order_id+" created successfully!");
                    window.location.reload();
                } else {
                    alert("Error: " + data.message);
                }
            });
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
