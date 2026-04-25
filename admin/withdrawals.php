<?php
require_once __DIR__ . '/../includes/config.php';

// Handle Processing
if (isset($_POST['process_id'])) {
    $ref = $_POST['transaction_ref'] ?? '';
    $id = $_POST['process_id'];
    $stmt = $pdo->prepare("UPDATE dg_rider_withdrawals SET status = 'processed', transaction_ref = ?, processed_at = CURRENT_TIMESTAMP WHERE id = ?");
    if ($stmt->execute([$ref, $id])) {
        header('Location: withdrawals.php?msg=Payout marked as processed');
        exit;
    }
}

$pageTitle = 'Rider Payouts';
require_once __DIR__ . '/includes/header.php';

$withdrawals = $pdo->query("
    SELECT w.*, r.name as rider_name, r.phone as rider_phone, r.bank_name, r.account_number, r.ifsc_code 
    FROM dg_rider_withdrawals w 
    JOIN dg_riders r ON w.rider_id = r.id 
    ORDER BY w.requested_at DESC
")->fetchAll();
?>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
            <h3>Rider Withdrawal Requests</h3>
        </div>
    </div>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Rider</th>
                <th>Bank Details</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($withdrawals as $w): ?>
            <tr>
                <td><?= date('d M, H:i', strtotime($w['requested_at'])) ?></td>
                <td>
                    <strong><?= htmlspecialchars($w['rider_name']) ?></strong><br>
                    <small style="color: #64748b;"><?= $w['rider_phone'] ?></small>
                </td>
                <td>
                    <div style="font-size: 0.85rem; line-height: 1.4;">
                        <strong><?= htmlspecialchars($w['bank_name']) ?></strong><br>
                        A/C: <?= htmlspecialchars($w['account_number']) ?><br>
                        IFSC: <?= htmlspecialchars($w['ifsc_code']) ?>
                    </div>
                </td>
                <td><strong style="font-size: 1.1rem; color: var(--primary);">₹<?= number_format($w['amount'], 2) ?></strong></td>
                <td>
                    <span class="badge badge-<?= $w['status'] == 'processed' ? 'success' : ($w['status'] == 'pending' ? 'warning' : 'danger') ?>">
                        <?= strtoupper($w['status']) ?>
                    </span>
                    <?php if ($w['processed_at']): ?>
                        <br><small style="font-size: 0.7rem; color: #94a3b8;">on <?= date('d M', strtotime($w['processed_at'])) ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($w['status'] == 'pending'): ?>
                        <form method="POST" onsubmit="return confirm('Mark this payout as completed?')" style="display:flex; gap:8px;">
                            <input type="hidden" name="process_id" value="<?= $w['id'] ?>">
                            <input type="text" name="transaction_ref" placeholder="Ref/Tx ID" style="padding:6px; border:1px solid var(--border); border-radius:8px; font-size:0.8rem; width:100px; background:var(--bg); color:var(--text);" required>
                            <button type="submit" class="btn btn-primary btn-sm">Confirm Payment</button>
                        </form>
                    <?php else: ?>
                        <div style="font-size:0.8rem; color:var(--text-secondary);">
                            <span class="badge badge-success" style="background:#10b981; color:white;">COMPLETED</span>
                            <div style="margin-top:4px;"><strong>Ref:</strong> <?= htmlspecialchars($w['transaction_ref'] ?: 'N/A') ?></div>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($withdrawals)): ?>
            <tr>
                <td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;">No withdrawal requests found.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
