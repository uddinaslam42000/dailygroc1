<?php
$pageTitle = 'Business Intelligence';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_SESSION['vendor']['id'];

// 1. Weekly Sales Data (Last 7 Days)
$labels = [];
$sales_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D', strtotime($date));
    
    $stmt = $pdo->prepare("SELECT SUM(o.grand_total) FROM dg_orders o JOIN dg_order_items oi ON o.id = oi.order_id JOIN dg_products p ON oi.product_id = p.id WHERE p.vendor_id = ? AND DATE(o.created_at) = ? AND o.status = 'delivered'");
    $stmt->execute([$vendor_id, $date]);
    $sales_data[] = (float)($stmt->fetchColumn() ?: 0);
}

// 2. Top Selling Products
$stmt = $pdo->prepare("SELECT p.id, p.name, p.image, c.name as category, SUM(oi.quantity) as total_sold, SUM(oi.price * oi.quantity) as total_revenue
                       FROM dg_order_items oi 
                       JOIN dg_products p ON oi.product_id = p.id 
                       LEFT JOIN dg_categories c ON p.category_id = c.id
                       WHERE p.vendor_id = ?
                       GROUP BY p.id
                       ORDER BY total_sold DESC
                       LIMIT 5");
$stmt->execute([$vendor_id]);
$top_products = $stmt->fetchAll();
?>

<div class="grid" style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px; margin-bottom: 30px;">
    <div class="card">
        <h3 style="margin-bottom: 25px; font-weight: 700;">Revenue Velocity (7D)</h3>
        <div style="height: 350px;">
            <canvas id="salesVelocityChart"></canvas>
        </div>
    </div>
    
    <div class="card">
        <h3 style="margin-bottom: 20px; font-weight: 700;">Top Performers</h3>
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <?php if(empty($top_products)): ?>
                <div style="text-align: center; padding: 40px; color: #64748b;">No sales data recorded yet.</div>
            <?php else: foreach($top_products as $idx => $p): ?>
            <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: rgba(255,255,255,0.02); border-radius: 15px; border: 1px solid rgba(255,255,255,0.05);">
                <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--primary); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.1rem;">
                    <?= $idx + 1 ?>
                </div>
                <div style="flex: 1;">
                    <div style="font-weight: 700; color: #fff; font-size: 0.95rem;"><?= htmlspecialchars($p['name']) ?></div>
                    <div style="font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($p['category']) ?> • <?= $p['total_sold'] ?> sold</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-weight: 800; color: #10b981;">₹<?= number_format($p['total_revenue'], 2) ?></div>
                    <div style="font-size: 0.65rem; color: #64748b;">REV</div>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('salesVelocityChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Daily Revenue (₹)',
                data: <?= json_encode($sales_data) ?>,
                backgroundColor: 'rgba(52, 152, 219, 0.1)',
                borderColor: '#3498db',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#3498db',
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { 
                    beginAtZero: true, 
                    grid: { color: 'rgba(255,255,255,0.05)' }, 
                    ticks: { color: '#94a3b8', font: { size: 10 } } 
                },
                x: { 
                    grid: { display: false }, 
                    ticks: { color: '#94a3b8', font: { size: 10 } } 
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
