<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    header('Location: login.php');
    exit;
}

$rider = $_SESSION['rider'];
$filter = $_GET['filter'] ?? 'all';

// Build Query based on filter
$query = "SELECT o.*, re.total_earned, u.name as customer_name, u.phone as customer_phone 
          FROM dg_orders o 
          JOIN dg_rider_earnings re ON o.id = re.order_id 
          JOIN dg_users u ON o.user_id = u.id 
          WHERE o.rider_id = ? AND o.status = 'delivered'";

switch ($filter) {
    case 'today': $query .= " AND DATE(o.created_at) = CURDATE()"; break;
    case 'week': $query .= " AND o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"; break;
    case 'month': $query .= " AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"; break;
}

$query .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$rider['id']]);
$history = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <title>Delivery History | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #d1fae5;
            --bg: #f8fafc;
            --surface: #ffffff;
            --text-main: #1e293b;
            --text-secondary: #64748b;
            --border: #e2e8f0;
            --radius: 16px;
        }

        [data-theme="dark"] {
            --bg: #0f172a;
            --surface: #1e293b;
            --text-main: #f8fafc;
            --text-secondary: #94a3b8;
            --border: #334155;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; -webkit-tap-highlight-color: transparent; }
        body { background: var(--bg); color: var(--text-main); padding-bottom: 20px; transition: background 0.3s; }

        .header {
            background: var(--surface);
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .back-btn {
            width: 40px; height: 40px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            background: var(--bg); border: none; cursor: pointer; color: var(--text-main);
        }

        .filter-bar {
            padding: 15px 20px;
            display: flex;
            gap: 10px;
            overflow-x: auto;
            white-space: nowrap;
            background: var(--bg);
        }
        .filter-chip {
            padding: 8px 16px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--text-secondary);
            text-decoration: none;
            transition: 0.2s;
        }
        .filter-chip.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            font-weight: 600;
        }

        .history-list { padding: 0 20px; }
        .order-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: 0.2s;
        }
        .order-card:active { transform: scale(0.98); }

        .order-info { display: flex; flex-direction: column; gap: 4px; }
        .order-id { font-weight: 700; font-size: 1rem; }
        .order-meta { font-size: 0.8rem; color: var(--text-secondary); }
        .order-address { font-size: 0.85rem; color: var(--text-main); margin-top: 4px; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }

        .order-earnings { text-align: right; }
        .earn-amount { display: block; font-weight: 700; color: var(--primary); font-size: 1.1rem; }
        .status-badge {
            font-size: 0.7rem;
            text-transform: uppercase;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
            background: var(--primary-light);
            color: var(--primary-dark);
        }

        /* Modal Styles */
        .modal {
            position: fixed; inset: 0; background: rgba(0,0,0,0.5);
            display: none; align-items: flex-end; z-index: 1000;
            backdrop-filter: blur(4px);
        }
        .modal-content {
            background: var(--surface);
            width: 100%;
            max-height: 90vh;
            border-radius: 24px 24px 0 0;
            padding: 24px;
            overflow-y: auto;
            transform: translateY(100%);
            transition: transform 0.3s ease;
        }
        .modal.active { display: flex; }
        .modal.active .modal-content { transform: translateY(0); }

        .detail-row {
            display: flex; justify-content: space-between; padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }
        .detail-row span:first-child { color: var(--text-secondary); }
        .detail-row span:last-child { font-weight: 600; text-align: right; }

        .item-list { background: var(--bg); border-radius: 12px; padding: 15px; margin-top: 15px; }
        .item-row { display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 8px; }

        .empty-state {
            text-align: center; padding: 60px 20px;
            color: var(--text-secondary);
        }
        .empty-state i { font-size: 3rem; margin-bottom: 15px; opacity: 0.3; }
    </style>
</head>
<body>

<header class="header">
    <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h1 style="font-size: 1.25rem;">Delivery History</h1>
</header>

<div class="filter-bar">
    <a href="?filter=all" class="filter-chip <?= $filter == 'all' ? 'active' : '' ?>">All Time</a>
    <a href="?filter=today" class="filter-chip <?= $filter == 'today' ? 'active' : '' ?>">Today</a>
    <a href="?filter=week" class="filter-chip <?= $filter == 'week' ? 'active' : '' ?>">This Week</a>
    <a href="?filter=month" class="filter-chip <?= $filter == 'month' ? 'active' : '' ?>">This Month</a>
</div>

<div class="history-list">
    <?php if (empty($history)): ?>
        <div class="empty-state">
            <i class="fas fa-history"></i>
            <p>No completed deliveries found for this period.</p>
        </div>
    <?php else: ?>
        <?php foreach ($history as $row): ?>
            <div class="order-card" onclick="showDetails(<?= $row['id'] ?>)">
                <div class="order-info">
                    <span class="order-id">#<?= $row['order_number'] ?></span>
                    <span class="order-meta"><?= date('d M Y, h:i A', strtotime($row['created_at'])) ?></span>
                    <p class="order-address"><?= htmlspecialchars($row['address_text']) ?></p>
                </div>
                <div class="order-earnings">
                    <span class="earn-amount">₹<?= number_format($row['total_earned'], 2) ?></span>
                    <span class="status-badge">Delivered</span>
                    <div style="font-size:0.7rem; color:var(--text-secondary); margin-top:4px;">Value: ₹<?= number_format($row['grand_total'], 0) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Details Modal -->
<div class="modal" id="orderModal">
    <div class="modal-content" id="modalResult">
        <div style="text-align:center; padding: 40px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary)"></i>
        </div>
    </div>
</div>

<script>
    // --- Dark Mode Sync ---
    function syncTheme() {
        const savedTheme = localStorage.getItem('riderTheme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    }
    syncTheme();

    const modal = document.getElementById('orderModal');
    
    function showDetails(orderId) {
        modal.classList.add('active');
        fetch('ajax_rider_history.php?order_id=' + orderId)
            .then(r => r.text())
            .then(html => {
                document.getElementById('modalResult').innerHTML = html;
            });
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            modal.classList.remove('active');
        }
    }
</script>

</body>
</html>
