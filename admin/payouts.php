<?php
$pageTitle = 'Vendor Payouts';
require_once __DIR__ . '/includes/header.php';

// Handle Action
if (isset($_POST['action'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $tx_id = $_POST['transaction_id'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE dg_vendor_withdrawals SET status = ?, transaction_id = ?, payout_date = NOW() WHERE id = ?");
    $stmt->execute([$status, $tx_id, $id]);
    $msg = "Withdrawal request updated to " . strtoupper($status);
}

// Fetch Withdrawal Requests
$withdrawals = $pdo->query("
    SELECT w.*, v.shop_name, v.name as vendor_name 
    FROM dg_vendor_withdrawals w 
    JOIN dg_vendors v ON w.vendor_id = v.id 
    ORDER BY w.created_at DESC
")->fetchAll();
?>

<div class="admin-table-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h3 style="font-weight: 600;">Withdrawal Requests</h3>
    </div>

    <?php if (isset($msg)): ?>
        <div class="alert alert-success" style="padding: 12px; border-radius: 10px; margin-bottom: 20px; background: rgba(46, 204, 113, 0.1); border: 1px solid #2ecc71; color: #2ecc71;">
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <table class="admin-table">
        <thead>
            <tr>
                <th>Vendor</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Request Date</th>
                <th>Details</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($withdrawals as $w): ?>
            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                <td>
                    <div style="font-weight:600;"><?= htmlspecialchars($w['shop_name']) ?></div>
                    <div style="font-size:0.75rem; color:var(--text-muted);"><?= htmlspecialchars($w['vendor_name']) ?></div>
                </td>
                <td style="font-weight:700; color:var(--primary);">₹<?= number_format($w['amount'], 2) ?></td>
                <td>
                    <span class="badge" style="background: <?= $w['status'] == 'pending' ? 'rgba(241, 196, 15, 0.1)' : ($w['status'] == 'paid' ? 'rgba(46, 204, 113, 0.1)' : 'rgba(231, 76, 60, 0.1)') ?>; color: <?= $w['status'] == 'pending' ? '#f1c40f' : ($w['status'] == 'paid' ? '#2ecc71' : '#e74c3c') ?>;">
                        <?= strtoupper($w['status']) ?>
                    </span>
                </td>
                <td style="font-size:0.85rem;"><?= date('M d, Y', strtotime($w['created_at'])) ?></td>
                <td style="font-size:0.75rem; color:var(--text-muted);">
                    <?= $w['transaction_id'] ? "TX: ".$w['transaction_id'] : "No transaction ID" ?>
                </td>
                <td>
                    <?php if ($w['status'] == 'pending'): ?>
                    <form method="POST" style="display:flex; gap:5px;">
                        <input type="hidden" name="id" value="<?= $w['id'] ?>">
                        <input type="text" name="transaction_id" placeholder="Txn ID" style="padding:4px 8px; font-size:0.75rem; border-radius:5px; border:1px solid var(--border); background:var(--bg);">
                        <button type="submit" name="action" value="paid" class="btn btn-sm btn-primary">Mark as Paid</button>
                        <button type="submit" name="action" value="rejected" class="btn btn-sm" style="background:rgba(231, 76, 60, 0.1); color:#e74c3c;">Reject</button>
                        <input type="hidden" name="status" id="status_<?= $w['id'] ?>" value="paid">
                    </form>
                    <?php else: ?>
                        <span style="font-size:0.8rem; color:var(--text-muted);">Processed</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
