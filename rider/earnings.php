<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    header('Location: login.php');
    exit;
}

$rider = $_SESSION['rider'];
$rider_id = $rider['id'];

// Get wallet stats
$stmt = $pdo->prepare("SELECT wallet_balance, total_earnings_lifetime, bank_name, account_number, ifsc_code FROM dg_riders WHERE id = ?");
$stmt->execute([$rider_id]);
$stats = $stmt->fetch();

// Get today's earnings details
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT SUM(total_earned) as total, COUNT(*) as count, SUM(tip_amount) as tips, SUM(distance_pay) as dist_pay 
                      FROM dg_rider_earnings 
                      WHERE rider_id = ? AND DATE(calculated_at) = ?");
$stmt->execute([$rider_id, $today]);
$todayStats = $stmt->fetch();

// Get recent transactions
$stmt = $pdo->prepare("SELECT e.*, o.order_number, o.grand_total 
                      FROM dg_rider_earnings e 
                      JOIN dg_orders o ON e.order_id = o.id 
                      WHERE e.rider_id = ? 
                      ORDER BY e.calculated_at DESC LIMIT 10");
$stmt->execute([$rider_id]);
$transactions = $stmt->fetchAll();

// Get weekly earnings sum
$stmt = $pdo->prepare("SELECT SUM(total_earned) FROM dg_rider_earnings WHERE rider_id = ? AND calculated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute([$rider_id]);
$weeklyEarnings = $stmt->fetchColumn() ?: 0;

// Get earned incentives
$stmt = $pdo->prepare("SELECT * FROM dg_rider_incentives WHERE rider_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$rider_id]);
$incentives = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Earnings | DG Rider</title>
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
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 15px -3px rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg: #0f172a;
            --surface: #1e293b;
            --text-main: #f8fafc;
            --text-secondary: #94a3b8;
            --border: #334155;
            --shadow-md: 0 10px 15px -3px rgba(0,0,0,0.3);
        }

        * { margin:0; padding:0; box-sizing:border-box; font-family:'Outfit',sans-serif; -webkit-tap-highlight-color: transparent; }
        body { background: var(--bg); color: var(--text-main); padding-bottom: 30px; transition: background 0.3s; }
        
        .header { background: var(--surface); padding: 25px 20px; border-bottom: 1px solid var(--border); display:flex; align-items:center; gap:15px; position: sticky; top: 0; z-index: 100; }
        .back-btn { width:40px; height:40px; border-radius:12px; border:1px solid var(--border); display:flex; align-items:center; justify-content:center; cursor:pointer; text-decoration:none; color:var(--text-main); background: var(--surface); }
        
        .container { padding: 20px; max-width: 600px; margin: 0 auto; }
        
        .wallet-card { 
            background: linear-gradient(135deg, var(--primary), var(--primary-dark)); 
            color: white; padding: 25px; border-radius: 24px; 
            box-shadow: 0 10px 25px rgba(16,185,129,0.3);
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }
        .wallet-card::before { content:''; position:absolute; top:-50px; right:-50px; width:150px; height:150px; background:rgba(255,255,255,0.1); border-radius:50%; }

        .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px; }
        .stat-chip { background: var(--surface); padding: 15px; border-radius: 20px; border: 1px solid var(--border); }

        .section-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; color: var(--text-main); }
        
        .transaction-item {
            background: var(--surface); padding: 15px; border-radius: 18px; 
            margin-bottom: 12px; border: 1px solid var(--border);
            display: flex; justify-content: space-between; align-items: center;
        }
        
        .amount-pos { color: var(--primary); font-weight: 700; }
        .amount-neg { color: #ef4444; font-weight: 700; }
        
        .tab-bar { display: flex; gap: 10px; margin-bottom: 20px; overflow-x: auto; padding-bottom: 5px; }
        .tab { padding: 8px 20px; border-radius: 10px; background: var(--border); color: var(--text-secondary); font-size: 0.9rem; font-weight: 600; cursor: pointer; white-space: nowrap; transition: 0.2s; }
        .tab.active { background: var(--primary); color: white; }

        .glass-panel {
            background: var(--surface);
            border-radius: 24px;
            padding: 20px;
            border: 1px solid var(--border);
            margin-bottom: 25px;
            box-shadow: var(--shadow-sm);
        }
        
        [data-theme="dark"] .stat-chip { background: #1e293b; }
        [data-theme="dark"] .transaction-item { background: #1e293b; }
        [data-theme="dark"] .glass-panel { background: #1e293b; }

    </style>
</head>
<body>

<div class="header">
    <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h1 style="font-size: 1.25rem;">My Earnings</h1>
</div>

<div class="container">
    <div class="wallet-card">
        <p style="opacity: 0.8; font-size: 0.9rem; font-weight: 500;">Currently in Wallet</p>
        <h2 style="font-size: 2.2rem; margin: 8px 0;">₹<?= number_format($stats['wallet_balance'], 2) ?></h2>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
            <div style="opacity:0.9; font-size:0.85rem;">Lifetime: ₹<?= number_format($stats['total_earnings_lifetime'], 0) ?></div>
            <button onclick="openWithdrawModal()" style="background:white; border:none; color:#059669; padding:8px 16px; border-radius:10px; font-weight:700; font-size:0.85rem; cursor:pointer;">WITHDRAW</button>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: -10px; margin-bottom: 25px;">
        <div class="stat-chip" style="padding: 15px; border-radius: 20px;">
            <p style="font-size:0.65rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Today</p>
            <h3 style="margin-top:4px; font-size:1.15rem; color: var(--primary);">₹<?= number_format($todayStats['total'], 0) ?></h3>
        </div>
        <div class="stat-chip" style="padding: 15px; border-radius: 20px;">
            <p style="font-size:0.65rem; color:var(--text-secondary); font-weight:700; text-transform:uppercase;">Weekly</p>
            <h3 style="margin-top:4px; font-size:1.15rem;">₹<?= number_format($weeklyEarnings, 0) ?></h3>
        </div>
    </div>

    <!-- Bank Details Section -->
    <div class="glass-panel" style="padding: 20px; border-left: 4px solid var(--primary); margin-bottom: 30px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <span style="font-size:0.75rem; font-weight:700; color:var(--text-secondary); text-transform:uppercase;">Payout Account</span>
                <h4 style="font-size:1.1rem; margin: 4px 0;"><?= htmlspecialchars($stats['bank_name'] ?: 'Not Linked') ?></h4>
                <div style="display:flex; gap:15px; margin-top:5px; font-family:monospace; font-size:0.85rem; color:var(--text-secondary);">
                    <span>A/C: <?= $stats['account_number'] ? '****'.substr($stats['account_number'], -4) : 'Update in profile' ?></span>
                    <span>IFSC: <?= htmlspecialchars($stats['ifsc_code'] ?: 'N/A') ?></span>
                </div>
            </div>
            <div style="width:50px; height:50px; border-radius:15px; background:var(--bg); display:flex; align-items:center; justify-content:center; color:var(--primary); font-size:1.5rem;">
                <i class="fas fa-university"></i>
            </div>
        </div>
    </div>

    <!-- Withdrawal Modal -->
    <div id="withdrawModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; padding:20px;">
        <div style="background:var(--surface); width:100%; max-width:400px; padding:30px; border-radius:24px; position:relative;">
            <h3 style="margin-bottom:10px;">Withdraw Funds</h3>
            <p style="color:var(--text-secondary); font-size:0.9rem; margin-bottom:20px;">Your balance: <strong style="color:var(--primary)">₹<?= number_format($stats['wallet_balance'], 2) ?></strong></p>
            
            <div style="margin-bottom:20px;">
                <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin-bottom:8px; text-transform:uppercase;">Amount to Withdraw</label>
                <input type="number" id="withdrawAmount" placeholder="Min. ₹100" style="width:100%; padding:15px; border-radius:14px; border:1px solid var(--border); background:var(--bg); color:var(--text-main); font-size:1.1rem; font-weight:700;" min="100" max="<?= $stats['wallet_balance'] ?>">
            </div>

            <div style="display:flex; gap:10px;">
                <button onclick="closeWithdrawModal()" style="flex:1; padding:15px; border-radius:12px; border:1px solid var(--border); background:none; color:var(--text-secondary); font-weight:600; cursor:pointer;">Cancel</button>
                <button onclick="processWithdrawal()" style="flex:2; padding:15px; border-radius:12px; border:none; background:var(--primary); color:white; font-weight:700; cursor:pointer;">Confirm Request</button>
            </div>
            
            <p style="margin-top:15px; font-size:0.75rem; color:var(--text-secondary); text-align:center;">Funds will be credited to your linked bank account within 24 hours.</p>
        </div>
    </div>

    <!-- Bank Details Card -->
    <div class="glass-panel" style="margin-top: -10px; padding: 15px; border-left: 4px solid #fff; background: rgba(255,255,255,0.1); color: white; border: none; margin-bottom: 25px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <p style="font-size:0.7rem; font-weight:700; opacity: 0.8; text-transform:uppercase;">Payout Account</p>
                <div style="font-weight:600; font-size:0.95rem; margin-top:4px;">
                    <?= htmlspecialchars($stats['bank_name'] ?: 'No Bank Linked') ?>
                </div>
                <p style="font-size:0.75rem; opacity: 0.7;"><?= $stats['account_number'] ? 'A/C: ****'.substr($stats['account_number'], -4) : 'Update in profile' ?> • <?= htmlspecialchars($stats['ifsc_code']) ?></p>
            </div>
            <i class="fas fa-university" style="font-size:1.5rem; opacity:0.3;"></i>
        </div>
    </div>

    <div class="tab-bar">
        <div class="tab active" onclick="switchTab('today', this)">Today</div>
        <div class="tab" onclick="switchTab('weekly', this)">Weekly</div>
        <div class="tab" onclick="switchTab('monthly', this)">Monthly</div>
        <div class="tab" onclick="switchTab('history', this)">History</div>
    </div>

    <!-- Chart Section -->
    <div id="statsView" style="display:none;" class="glass-panel">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h4 id="statsTitle" style="font-size:0.9rem; color:var(--text-secondary); text-transform:uppercase; letter-spacing:1px;">Weekly Earnings</h4>
            <span id="statsTotal" style="font-weight:700; color:var(--primary); font-size:1.1rem;">₹0</span>
        </div>
        <div style="height: 200px;">
            <canvas id="earningsChart"></canvas>
        </div>
    </div>

    <div id="todayView">
        <div class="stat-grid">
            <div class="stat-chip">
                <p style="color:var(--text-secondary); font-size:0.75rem; font-weight:700; text-transform:uppercase;">Orders</p>
                <h3 style="margin-top:4px;"><?= $todayStats['count'] ?></h3>
            </div>
            <div class="stat-chip">
                <p style="color:var(--text-secondary); font-size:0.75rem; font-weight:700; text-transform:uppercase;">Today's Pay</p>
                <h3 style="margin-top:4px; color:var(--primary);">₹<?= number_format($todayStats['total'], 0) ?></h3>
            </div>
        </div>

        <div class="section-title">
            <span>Detailed Breakdown</span>
            <i class="fas fa-info-circle" style="color:var(--text-secondary); font-size:0.9rem;"></i>
        </div>
        <div class="glass-panel">
            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                <span style="color:var(--text-secondary);">Base Pay Total</span>
                <span style="font-weight:600;">₹<?= number_format($todayStats['total'] - $todayStats['tips'] - $todayStats['dist_pay'], 2) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                <span style="color:var(--text-secondary);">Distance Pay</span>
                <span style="font-weight:600;">₹<?= number_format($todayStats['dist_pay'], 2) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                <span style="color:var(--text-secondary);">Customer Tips</span>
                <span style="font-weight:600;">₹<?= number_format($todayStats['tips'], 2) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; padding-top:12px; border-top:1px dashed var(--border); font-weight:800;">
                <span>Total Earned</span>
                <span style="color:var(--primary);">₹<?= number_format($todayStats['total'], 2) ?></span>
            </div>
        </div>

        <?php if ($incentives): ?>
        <div class="section-title">🔥 Incentives Earned</div>
        <?php foreach ($incentives as $inc): ?>
        <div class="transaction-item" style="background:#f0fdf4; border-color:#bbf7d0;">
            <div>
                <h4 style="font-size:0.9rem;">Daily Target Bonus</h4>
                <p style="font-size:0.75rem; color:#166534;"><?= date('d M, Y', strtotime($inc['earned_date'])) ?></p>
            </div>
            <div class="amount-pos">+ ₹<?= number_format($inc['amount'], 0) ?></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <div class="section-title" style="margin-top:25px;">Recent Deliveries</div>
        <?php if (empty($transactions)): ?>
            <p style="text-align:center; color:var(--text-secondary); padding:20px;">No deliveries yet today.</p>
        <?php endif; ?>
        <?php foreach ($transactions as $tx): ?>
        <div class="transaction-item">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px; height:40px; border-radius:50%; background:var(--bg); display:flex; align-items:center; justify-content:center; color:var(--primary);"><i class="fas fa-box"></i></div>
                <div>
                    <h4 style="font-size:0.9rem;">Order #<?= $tx['order_number'] ?></h4>
                    <p style="font-size:0.75rem; color:var(--text-secondary);"><?= date('h:i A', strtotime($tx['calculated_at'])) ?> • Value: ₹<?= number_format($tx['grand_total'] ?? 0, 0) ?></p>
                </div>
            </div>
            <div class="amount-pos">₹<?= number_format($tx['total_earned'], 0) ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- History View Placeholder -->
    <div id="historyView" style="display:none;">
        <div class="section-title">All Time History</div>
        <p style="text-align:center; color:var(--muted); padding:40px;">Detailed history list loading...</p>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // --- Dark Mode Sync ---
    function syncTheme() {
        const savedTheme = localStorage.getItem('riderTheme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    }
    syncTheme();

    let myChart = null;

    function switchTab(tab, el) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        el.classList.add('active');

        const todayView = document.getElementById('todayView');
        const statsView = document.getElementById('statsView');
        const historyView = document.getElementById('historyView');

        // Hide all
        todayView.style.display = 'none';
        statsView.style.display = 'none';
        historyView.style.display = 'none';

        if (tab === 'today') {
            todayView.style.display = 'block';
        } else if (tab === 'history') {
            historyView.style.display = 'block';
            loadHistoryList();
        } else {
            statsView.style.display = 'block';
            loadStats(tab);
            if (tab === 'weekly') {
                loadWeeklyBreakdown();
            }
        }
    }

    function loadWeeklyBreakdown() {
        const statsView = document.getElementById('statsView');
        let breakdownDiv = document.getElementById('weeklyBreakdown');
        if (!breakdownDiv) {
            breakdownDiv = document.createElement('div');
            breakdownDiv.id = 'weeklyBreakdown';
            breakdownDiv.style.marginTop = '20px';
            statsView.appendChild(breakdownDiv);
        }
        breakdownDiv.innerHTML = '<p style="text-align:center; padding:10px; color:var(--text-secondary); font-size:0.8rem;">Loading breakdown...</p>';
        
        fetch('api_earnings_stats.php?period=weekly')
            .then(r => r.json())
            .then(res => {
                if (res.success && res.data.length > 0) {
                    let html = '<h5 style="font-size:0.8rem; margin:15px 0 10px; color:var(--text-secondary); text-transform:uppercase;">Daily Breakdown</h5>';
                    res.data.reverse().forEach(day => {
                        html += `
                            <div style="display:flex; justify-content:space-between; padding:10px; border-bottom:1px solid var(--border); font-size:0.9rem;">
                                <span style="font-weight:500;">${day.label}</span>
                                <span style="font-weight:700; color:var(--primary);">₹${parseFloat(day.value).toFixed(0)}</span>
                            </div>
                        `;
                    });
                    breakdownDiv.innerHTML = html;
                } else {
                    breakdownDiv.innerHTML = '';
                }
            });
    }

function loadHistoryList() {
    const historyView = document.getElementById('historyView');
    historyView.innerHTML = '<div class="section-title">All Time History</div><div style="text-align:center; padding:40px;"><i class="fas fa-spinner fa-spin" style="font-size:2rem; color:var(--primary);"></i></div>';
    
    fetch('ajax_get_history_list.php')
        .then(r => r.json())
        .then(res => {
            if (res.success && res.data.length > 0) {
                let html = '<div class="section-title">All Time History</div>';
                res.data.forEach(item => {
                    const date = new Date(item.tx_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
                    const isOrder = item.type === 'order';
                    const icon = isOrder ? 'fas fa-box' : 'fas fa-wallet';
                    const title = isOrder ? `Order #${item.ref}` : 'Withdrawal Request';
                    const amountClass = isOrder ? 'amount-pos' : 'amount-neg';
                    let detailText = item.status.toUpperCase();
                    if (!isOrder && item.extra) {
                        detailText += ` • Ref: ${item.extra}`;
                    }
                    const subtext = isOrder ? date : `${date} • ${detailText}`;
                    const onClick = isOrder ? `window.location.href='history.php?order_id=${item.id}'` : '';
                    
                    html += `
                        <div class="transaction-item" onclick="${onClick}" style="cursor:${isOrder ? 'pointer' : 'default'};">
                            <div style="display:flex; align-items:center; gap:12px;">
                                <div style="width:40px; height:40px; border-radius:50%; background:var(--bg); display:flex; align-items:center; justify-content:center; color:${isOrder ? 'var(--primary)' : '#f59e0b'};"><i class="${icon}"></i></div>
                                <div>
                                    <h4 style="font-size:0.9rem;">${title}</h4>
                                    <p style="font-size:0.75rem; color:var(--text-secondary);">${subtext}</p>
                                </div>
                            </div>
                            <div class="${amountClass}" style="font-weight:700; color:${isOrder ? 'var(--primary)' : '#ef4444'};">
                                ${isOrder ? '+' : '-'} ₹${parseFloat(item.amount).toFixed(0)}
                            </div>
                        </div>
                    `;
                });
                historyView.innerHTML = html;
            } else {
                historyView.innerHTML = '<div class="section-title">All Time History</div><p style="text-align:center; color:var(--text-secondary); padding:40px;">No history found.</p>';
            }
        });
}

function loadStats(period) {
    document.getElementById('statsTitle').innerText = period + ' View';
    fetch('api_earnings_stats.php?period=' + period)
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                renderChart(res.data, period);
                document.getElementById('statsTotal').innerText = '₹' + (res.stats.total || 0);
            }
        });
}

    function renderChart(data, period) {
    const ctx = document.getElementById('earningsChart').getContext('2d');
    
    if (myChart) myChart.destroy();

    const labels = data.map(d => d.label);
    const values = data.map(d => d.value);

    myChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Earnings',
                data: values,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#10b981',
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { display: false } },
                x: { grid: { display: false } }
            }
        }
    });
}

function openWithdrawModal() {
    const balance = <?= $stats['wallet_balance'] ?>;
    if (balance < 100) {
        alert('Minimum withdrawal amount is ₹100');
        return;
    }
    document.getElementById('withdrawModal').style.display = 'flex';
}

function closeWithdrawModal() {
    document.getElementById('withdrawModal').style.display = 'none';
}

function processWithdrawal() {
    const amount = document.getElementById('withdrawAmount').value;
    const balance = <?= $stats['wallet_balance'] ?>;

    if (!amount || amount < 100) {
        alert('Please enter an amount of at least ₹100');
        return;
    }

    if (parseFloat(amount) > parseFloat(balance)) {
        alert('Insufficient balance');
        return;
    }

    const btn = event.target;
    btn.disabled = true;
    const oldText = btn.innerText;
    btn.innerText = 'Processing...';

    const formData = new FormData();
    formData.append('amount', amount);

    fetch('ajax_withdraw.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Withdrawal request submitted successfully!');
            location.reload();
        } else {
            alert(data.error || 'Withdrawal failed');
            btn.disabled = false;
            btn.innerText = oldText;
        }
    });
}
</script>

</body>
</html>
