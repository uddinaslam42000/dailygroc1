<?php
require_once __DIR__ . '/../../includes/config.php';

if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    die("Unauthorized Access.");
}

$start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end = $_GET['end'] ?? date('Y-m-d');

// Format dates nicely
$startDateFmt = date('d M Y', strtotime($start));
$endDateFmt   = date('d M Y', strtotime($end));

// Fetch Metrics for this period
$metricsStmt = $pdo->prepare("
    SELECT 
        COUNT(id) as total_orders,
        SUM(CASE WHEN status = 'delivered' THEN grand_total ELSE 0 END) as total_revenue,
        SUM(CASE WHEN status = 'delivered' THEN delivery_fee ELSE 0 END) as total_delivery_fee,
        SUM(CASE WHEN status = 'delivered' THEN taxes ELSE 0 END) as platform_profit
    FROM dg_orders 
    WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?
");
$metricsStmt->execute([$start, $end]);
$metrics = $metricsStmt->fetch(PDO::FETCH_ASSOC);

// Top Selling Products in this period
$topProdStmt = $pdo->prepare("
    SELECT p.name, p.unit_value, p.unit, SUM(oi.quantity) as qty_sold, SUM(oi.price * oi.quantity) as product_revenue
    FROM dg_order_items oi
    JOIN dg_orders o ON oi.order_id = o.id
    JOIN dg_products p ON oi.product_id = p.id
    WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ? AND o.status = 'delivered'
    GROUP BY p.id
    ORDER BY qty_sold DESC
    LIMIT 15
");
$topProdStmt->execute([$start, $end]);
$topProducts = $topProdStmt->fetchAll(PDO::FETCH_ASSOC);

// Vendor Performance
$vendorStmt = $pdo->prepare("
    SELECT v.shop_name, v.owner_name, v.phone, COUNT(o.id) as orders_handled, SUM(o.grand_total) as gmv
    FROM dg_orders o
    JOIN dg_vendors v ON o.vendor_id = v.id
    WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ? AND o.status = 'delivered'
    GROUP BY v.id
    ORDER BY gmv DESC
");
$vendorStmt->execute([$start, $end]);
$vendorPerformance = $vendorStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Analytics | Daily Groc</title>
    <!-- Google Fonts for Professional Typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            color: #1e293b;
            background: #fff;
            margin: 0;
            padding: 0;
        }

        .report-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
        }

        /* Header */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-bottom: 30px;
            border-bottom: 4px solid #10b981;
            margin-bottom: 40px;
        }
        
        .company-info img {
            width: auto;
            height: 60px;
            margin-bottom: 10px;
        }
        
        .company-details {
            font-size: 0.85rem;
            color: #64748b;
            line-height: 1.5;
        }
        
        .company-details strong {
            color: #0f172a;
            font-size: 1rem;
        }

        .report-meta {
            text-align: right;
        }

        .report-meta h1 {
            color: #10b981;
            margin: 0 0 10px 0;
            font-weight: 800;
            font-size: 2.2rem;
            letter-spacing: -1px;
        }

        .report-meta p {
            margin: 2px 0;
            font-size: 0.9rem;
            color: #475569;
            font-weight: 500;
        }

        /* Executive Summary Matrix */
        .executive-summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .metric-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }

        .metric-box span {
            display: block;
            font-size: 0.8rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        .metric-box h2 {
            margin: 0;
            color: #0f172a;
            font-size: 1.6rem;
            font-weight: 800;
        }

        /* Tables */
        .section-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            margin-bottom: 40px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        td {
            color: #334155;
            font-weight: 500;
        }

        tr:nth-child(even) td {
            background: #fafbfc;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .revenue-td { font-weight: 700; color: #10b981; }

        /* Footer */
        .report-footer {
            margin-top: 60px;
            text-align: center;
            font-size: 0.8rem;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 20px;
        }

        /* Print Specific Styling */
        @media print {
            body { 
                background: none; 
                -webkit-print-color-adjust: exact; 
                color-adjust: exact; 
            }
            .report-container { 
                padding: 0; 
                border: none; 
                max-width: 100%; 
            }
            @page { margin: 15mm; size: A4; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="report-container">
    
    <!-- HEADER -->
    <div class="report-header">
        <div class="company-info">
            <img src="<?= BASE_URL ?>images/logo.png" alt="Daily Groc Logo">
            <div class="company-details">
                <strong>Daily Groc Platform</strong><br>
                123 Commerce Avenue, Digital City<br>
                Enterprise Registry: DG-482910<br>
                Email: reports@dailygroc.com
            </div>
        </div>
        <div class="report-meta">
            <h1>Platform Report</h1>
            <p><strong>Generated On:</strong> <?= date('d M Y, h:i A') ?></p>
            <p><strong>Period:</strong> <?= $startDateFmt ?> — <?= $endDateFmt ?></p>
            <p><strong>Authorized By:</strong> <?= htmlspecialchars($_SESSION['admin_user']['name'] ?? 'System') ?></p>
        </div>
    </div>

    <!-- EXECUTIVE SUMMARY -->
    <div class="executive-summary">
        <div class="metric-box">
            <span>Total Orders</span>
            <h2><?= number_format((int)$metrics['total_orders']) ?></h2>
        </div>
        <div class="metric-box">
            <span>Gross Revenue (GMV)</span>
            <h2 style="color: #10b981;">₹<?= number_format((float)$metrics['total_revenue'], 2) ?></h2>
        </div>
        <div class="metric-box">
            <span>Logistics Fees</span>
            <h2 style="color: #3b82f6;">₹<?= number_format((float)$metrics['total_delivery_fee'], 2) ?></h2>
        </div>
        <div class="metric-box">
            <span>Platform Yield</span>
            <h2 style="color: #6366f1;">₹<?= number_format((float)$metrics['platform_profit'], 2) ?></h2>
        </div>
    </div>

    <!-- VENDOR PERFORMANCE -->
    <h3 class="section-title">Merchant Fleet Performance</h3>
    <table>
        <thead>
            <tr>
                <th>Vendor Entity</th>
                <th>Owner Ref.</th>
                <th class="text-center">Orders Fulfilled</th>
                <th class="text-right">Volume (GMV)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($vendorPerformance)): ?>
                <tr><td colspan="4" class="text-center">No successful vendor metrics for this period.</td></tr>
            <?php else: ?>
                <?php foreach ($vendorPerformance as $v): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($v['shop_name']) ?></strong></td>
                    <td><?= htmlspecialchars($v['owner_name']) ?> <br><small style="color:#94a3b8;"><?= htmlspecialchars($v['phone']) ?></small></td>
                    <td class="text-center"><?= number_format($v['orders_handled']) ?></td>
                    <td class="text-right revenue-td">₹<?= number_format($v['gmv'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- DISCOVERY & VOLUME -->
    <h3 class="section-title">Top Moving Consumables</h3>
    <table>
        <thead>
            <tr>
                <th>Product Index</th>
                <th>SKU Format</th>
                <th class="text-center">Qty Liquidated</th>
                <th class="text-right">Generated Revenue</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($topProducts)): ?>
                <tr><td colspan="4" class="text-center">No product analytics for this period.</td></tr>
            <?php else: ?>
                <?php foreach ($topProducts as $p): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                    <td><?= htmlspecialchars($p['unit_value'] . ' ' . $p['unit']) ?></td>
                    <td class="text-center"><?= number_format($p['qty_sold']) ?></td>
                    <td class="text-right revenue-td">₹<?= number_format($p['product_revenue'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- FOOTER -->
    <div class="report-footer">
        CONFIDENTIAL REPORT • SYSTEM GENERATED DOCUMENT • NOT FOR UNAUTHORIZED DISTRIBUTION<br>
        This digital snapshot is certified by the Daily Groc Corporate Analysis Engine on <?= date('Y-m-d H:i:s') ?>.
    </div>

</div>

</body>
</html>
