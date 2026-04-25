<?php
$pageTitle = 'Financial Ledger';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_SESSION['vendor']['id'];
$status_msg = '';

// Handle Payout Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_payout') {
    $amount = (float)$_POST['amount'];
    $method = $_POST['payout_method'] ?? 'Bank Transfer';

    try {
        $pdo->beginTransaction();
        
        // Check current balance
        $stmt = $pdo->prepare("SELECT wallet_balance FROM dg_vendors WHERE id = ? FOR UPDATE");
        $stmt->execute([$vendor_id]);
        $balance = $stmt->fetchColumn();

        if ($amount < 100) {
            $status_msg = "Minimum withdrawal amount is ₹100.00";
            $pdo->rollBack();
        } elseif ($amount > $balance) {
            $status_msg = "Insufficient funds in your wallet.";
            $pdo->rollBack();
        } else {
            // Record Withdrawal
            $stmt = $pdo->prepare("INSERT INTO dg_vendor_withdrawals (vendor_id, amount, status, payout_method, created_at) VALUES (?, ?, 'pending', ?, NOW())");
            $stmt->execute([$vendor_id, $amount, $method]);

            // Deduct from Balance
            $stmt = $pdo->prepare("UPDATE dg_vendors SET wallet_balance = wallet_balance - ? WHERE id = ?");
            $stmt->execute([$amount, $vendor_id]);

            $pdo->commit();
            $status_msg = "Payout request of ₹" . number_format($amount, 2) . " submitted successfully!";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $status_msg = "Error: " . $e->getMessage();
    }
}

// Fetch Stats & Financial Profile
$stmt = $pdo->prepare("SELECT wallet_balance, bank_name, account_no, account_holder, ifsc_code, upi_id FROM dg_vendors WHERE id = ?");
$stmt->execute([$vendor_id]);
$v_fin = $stmt->fetch(PDO::FETCH_ASSOC);
$balance = $v_fin['wallet_balance'] ?: 0;

$stmt = $pdo->prepare("SELECT SUM(net_earned) FROM dg_vendor_earnings WHERE vendor_id = ?");
$stmt->execute([$vendor_id]);
$total_net = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT SUM(amount) FROM dg_vendor_withdrawals WHERE vendor_id = ? AND status = 'completed'");
$stmt->execute([$vendor_id]);
$total_withdrawn = $stmt->fetchColumn() ?: 0;

// Fetch History
$stmt = $pdo->prepare("SELECT e.*, o.order_number FROM dg_vendor_earnings e JOIN dg_orders o ON e.order_id = o.id WHERE e.vendor_id = ? ORDER BY e.created_at DESC LIMIT 50");
$stmt->execute([$vendor_id]);
$earnings = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM dg_vendor_withdrawals WHERE vendor_id = ? ORDER BY created_at DESC");
$stmt->execute([$vendor_id]);
$withdrawals = $stmt->fetchAll();
?>

<?php if($status_msg): ?>
<div style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 15px; border-radius: 12px; border: 1px solid rgba(16,185,129,0.2); margin-bottom: 25px;">
    <i class="fas fa-info-circle"></i> <?= $status_msg ?>
</div>
<?php endif; ?>

<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-bottom: 30px;">
    <div class="card" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
            <div style="width: 45px; height: 45px; border-radius: 10px; background: rgba(16,185,129,0.1); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                <i class="fas fa-wallet"></i>
            </div>
            <span style="font-size: 0.7rem; font-weight: 800; background: rgba(16,185,129,0.1); color: #10b981; padding: 4px 10px; border-radius: 6px; text-transform: uppercase;">Real-Time</span>
        </div>
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Available For Payout</div>
        <div style="font-size: 2rem; font-weight: 800; color: #fff; margin: 8px 0;">₹<?= number_format($balance, 2) ?></div>
        <div style="font-size: 0.75rem; color: #64748b;">Includes 10% commission deduction</div>
    </div>

    <div class="card">
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Lifetime Net Earnings</div>
        <div style="font-size: 2rem; font-weight: 800; color: #fff; margin: 8px 0;">₹<?= number_format($total_net, 2) ?></div>
        <div style="font-size: 0.75rem; color: #10b981;"><i class="fas fa-arrow-up"></i> Growing revenue</div>
    </div>

    <div class="card">
        <div style="font-size: 0.85rem; color: #94a3b8; font-weight: 500;">Successful Payouts</div>
        <div style="font-size: 2rem; font-weight: 800; color: #fff; margin: 8px 0;">₹<?= number_format($total_withdrawn, 2) ?></div>
        <div style="font-size: 0.75rem; color: #64748b;">Total funds disbursed</div>
    </div>
</div>

<div class="grid" style="display: grid; grid-template-columns: 1.8fr 1.2fr; gap: 24px; align-items: start;">
    <div class="card">
        <h3 style="margin-bottom: 25px; font-weight: 700;">Earnings Breakdown</h3>
        <div class="table-responsive">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05);">
                        <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Order</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Gross</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Comm.</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Net</th>
                        <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($earnings)): ?>
                        <tr><td colspan="5" style="text-align: center; padding: 40px; color: #64748b;">No recent earnings.</td></tr>
                    <?php else: foreach($earnings as $e): ?>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                        <td style="padding: 15px; font-weight: 700; color: #fff;">#<?= $e['order_number'] ?></td>
                        <td style="padding: 15px; color: #94a3b8;">₹<?= number_format($e['amount'], 2) ?></td>
                        <td style="padding: 15px; color: #ef4444;">-₹<?= number_format($e['commission'], 2) ?></td>
                        <td style="padding: 15px; color: #10b981; font-weight: 800;">₹<?= number_format($e['net_earned'], 2) ?></td>
                        <td style="padding: 15px; font-size: 0.8rem; color: #64748b;"><?= date('M d, Y', strtotime($e['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom: 24px; border: 1px solid rgba(255,255,255,0.05); background: #1e293b;">
            <h4 style="margin-bottom: 25px; font-weight: 800; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 0.5px; color: #fff;">
                <i class="fas fa-paper-plane" style="color: var(--primary);"></i> Initiate Payout
            </h4>
            <form action="" method="POST">
                <input type="hidden" name="action" value="request_payout">
                <div style="margin-bottom: 25px;">
                    <label style="display: block; margin-bottom: 12px; color: #94a3b8; font-size: 0.8rem; font-weight: 700; text-transform: uppercase;">Withdrawal Amount (₹)</label>
                    <input type="number" name="amount" min="100" step="0.01" value="<?= min(max(100, $balance), $balance) ?>" required style="width: 100%; padding: 18px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 15px; color: #10b981; outline: none; font-size: 1.5rem; font-weight: 800; letter-spacing: -1px;">
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 10px; display: flex; justify-content: space-between;">
                        <span>Floor: ₹100.00</span>
                        <span>Wallet: ₹<?= number_format($balance, 2) ?></span>
                    </div>
                </div>
                <div style="margin-bottom: 30px;">
                    <label style="display: block; margin-bottom: 12px; color: #94a3b8; font-size: 0.8rem; font-weight: 700; text-transform: uppercase;">Disbursement Endpoint</label>
                    <select name="payout_method" id="payoutMethod" onchange="updatePayoutNote()" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none; font-weight: 600;">
                        <option value="Direct UPI">UPI System (Instant)</option>
                        <option value="Bank Transfer">Bank Account (RTGS/NEFT)</option>
                        <option value="GCash">GCash Wallet</option>
                        <option value="PayMaya">PayMaya</option>
                    </select>
                    
                    <!-- Dynamic Note -->
                    <div id="methodDetail" style="margin-top: 15px; padding: 15px; background: rgba(52,152,219,0.05); border-radius: 12px; border: 1px solid rgba(52,152,219,0.1); font-size: 0.8rem; line-height: 1.5;">
                        <!-- JS injected -->
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; height: 60px; font-weight: 800; font-size: 1.1rem; border-radius: 18px; box-shadow: 0 10px 25px rgba(52, 152, 219, 0.2);">
                    REQUEST SETTLEMENT
                </button>
            </form>
        </div>

        <script>
            function updatePayoutNote() {
                const method = document.getElementById('payoutMethod').value;
                const note = document.getElementById('methodDetail');
                const fin = <?= json_encode($v_fin) ?>;
                
                if (method === 'Direct UPI') {
                    if (fin.upi_id) {
                        note.innerHTML = `<span style="color: #3498db; font-weight: 800;"><i class="fas fa-check-circle"></i> TARGET UPI:</span> ${fin.upi_id}`;
                        note.style.border = '1px solid rgba(52,152,219,0.2)';
                    } else {
                        note.innerHTML = `<span style="color: #ef4444; font-weight: 800;"><i class="fas fa-exclamation-triangle"></i> UPI NOT LINKED:</span> <a href="profile.php" style="color: #fff; text-decoration: underline;">Sync UPI ID in Profile</a>`;
                        note.style.border = '1px solid rgba(239,68,68,0.2)';
                    }
                } else if (method === 'Bank Transfer') {
                    if (fin.account_no && fin.bank_name) {
                        note.innerHTML = `<span style="color: #3498db; font-weight: 800;"><i class="fas fa-university"></i> TARGET BANK:</span> ${fin.bank_name}<br><small style="color:#64748b">${fin.account_no} • ${fin.ifsc_code}</small>`;
                        note.style.border = '1px solid rgba(52,152,219,0.2)';
                    } else {
                        note.innerHTML = `<span style="color: #ef4444; font-weight: 800;"><i class="fas fa-exclamation-triangle"></i> NO BANK DETAILS:</span> <a href="profile.php" style="color: #fff; text-decoration: underline;">Link Bank Account first</a>`;
                        note.style.border = '1px solid rgba(239,68,68,0.2)';
                    }
                } else {
                    note.innerHTML = `<span style="color: #94a3b8; font-weight: 600;"><i class="fas fa-info-circle"></i> DISBURSEMENT:</span> Fund transfer to your linked Mobile Wallet.`;
                    note.style.border = '1px solid rgba(255,255,255,0.05)';
                }
            }
            window.onload = updatePayoutNote;
        </script>

        <div class="card">
            <h3 style="margin-bottom: 20px; font-weight: 700;">Withdrawal Log</h3>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php if(empty($withdrawals)): ?>
                    <div style="text-align: center; color: #64748b; padding: 20px; font-size: 0.85rem;">No history found.</div>
                <?php else: foreach($withdrawals as $w): 
                    $wstat = strtolower($w['status']);
                    $wc = ($wstat === 'completed') ? '#10b981' : (($wstat === 'cancelled') ? '#ef4444' : '#f59e0b');
                    $wbg = ($wstat === 'completed') ? 'rgba(16,185,129,0.1)' : (($wstat === 'cancelled') ? 'rgba(239,68,68,0.1)' : 'rgba(245,158,11,0.1)');
                ?>
                <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 15px; border-radius: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <div style="font-weight: 700; color: #fff; font-size: 1.1rem;">₹<?= number_format($w['amount'], 2) ?></div>
                        <span style="font-size: 0.65rem; font-weight: 800; background: <?= $wbg ?>; color: <?= $wc ?>; padding: 4px 8px; border-radius: 6px; text-transform: uppercase;"><?= $w['status'] ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: #64748b;">
                        <div><?= $w['payout_method'] ?></div>
                        <div><?= date('M d, Y', strtotime($w['created_at'])) ?></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
