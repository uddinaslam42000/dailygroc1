<?php
$pageTitle = 'Order Management';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_SESSION['vendor']['id'];
$status_msg = '';

// Handle Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    try {
        $pdo->beginTransaction();

        // 1. Get current order and check if earnings already processed
        $stmt = $pdo->prepare("SELECT o.*, (SELECT COUNT(*) FROM dg_vendor_earnings WHERE order_id = o.id AND vendor_id = ?) as earnings_processed 
                               FROM dg_orders o WHERE o.id = ?");
        $stmt->execute([$vendor_id, $order_id]);
        $order = $stmt->fetch();

        if ($order) {
            $stmt = $pdo->prepare("UPDATE dg_orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);

            // 2. Earnings Logic: If Delivered and not yet processed
            if (strtolower($new_status) === 'delivered' && !$order['earnings_processed']) {
                // Calculate only for items belonging to THIS vendor
                $stmt = $pdo->prepare("SELECT SUM(price * quantity) FROM dg_order_items oi JOIN dg_products p ON oi.product_id = p.id WHERE oi.order_id = ? AND p.vendor_id = ?");
                $stmt->execute([$order_id, $vendor_id]);
                $vendor_order_total = $stmt->fetchColumn() ?: 0;

                if ($vendor_order_total > 0) {
                    $commission = $vendor_order_total * 0.10;
                    $net_earned = $vendor_order_total - $commission;

                    // Record earning
                    $stmt = $pdo->prepare("INSERT INTO dg_vendor_earnings (vendor_id, order_id, amount, commission, net_earned) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$vendor_id, $order_id, $vendor_order_total, $commission, $net_earned]);

                    // Update wallet
                    $stmt = $pdo->prepare("UPDATE dg_vendors SET wallet_balance = wallet_balance + ? WHERE id = ?");
                    $stmt->execute([$net_earned, $vendor_id]);
                }
            }
            $pdo->commit();
            $status_msg = "Order status updated to " . strtoupper($new_status);
        } else {
            $pdo->rollBack();
            $status_msg = "Order not found.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $status_msg = "Error: " . $e->getMessage();
    }
}

// Fetch Orders for this vendor
$query = "SELECT DISTINCT o.* FROM dg_orders o 
          JOIN dg_order_items oi ON o.id = oi.order_id 
          JOIN dg_products p ON oi.product_id = p.id 
          WHERE p.vendor_id = ? 
          ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$vendor_id]);
$orders = $stmt->fetchAll();
?>

<?php if($status_msg): ?>
<div style="background: rgba(52, 152, 219, 0.1); color: #3498db; padding: 15px; border-radius: 12px; border: 1px solid rgba(52,152,219,0.2); margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-info-circle"></i> <?= $status_msg ?>
</div>
<?php endif; ?>

<div class="card anim-up">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;" class="responsive-grid">
        <h3 style="font-weight: 700; font-size: 1.5rem;">Order Manifest</h3>
        <button onclick="location.reload()" class="btn" style="background: rgba(255,255,255,0.05); color: #94a3b8;"><i class="fas fa-sync-alt"></i> Refresh Feed</button>
    </div>

    <div class="table-responsive">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <th style="padding: 15px; color: #64748b; font-weight: 600; font-size: 0.8rem; text-transform: uppercase;">Order Ref</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 600; font-size: 0.8rem; text-transform: uppercase;">Date</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 600; font-size: 0.8rem; text-transform: uppercase;">Status</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 600; font-size: 0.8rem; text-transform: uppercase;">Total (₹)</th>
                    <th style="padding: 15px; color: #64748b; font-weight: 600; font-size: 0.8rem; text-transform: uppercase;">Management</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($orders)): ?>
                    <tr><td colspan="5" style="text-align: center; padding: 50px; color: #64748b;">No matching orders found.</td></tr>
                <?php else: foreach($orders as $o): 
                    $stat = strtolower($o['status']);
                    $colors = [
                        'pending'   => ['bg' => 'rgba(245,158,11,0.1)', 'text' => '#f59e0b'],
                        'shipped'   => ['bg' => 'rgba(52,152,219,0.1)', 'text' => '#3498db'],
                        'delivered' => ['bg' => 'rgba(16,185,129,0.1)', 'text' => '#10b981'],
                        'cancelled' => ['bg' => 'rgba(239,68,68,0.1)', 'text' => '#ef4444']
                    ];
                    $c = $colors[$stat] ?? ['bg' => '#333', 'text' => '#fff'];
                ?>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                    <td style="padding: 15px;"><span style="font-weight: 700; color: #fff;">#<?= $o['order_number'] ?: $o['id'] ?></span></td>
                    <td style="padding: 15px; color: #94a3b8; font-size: 0.85rem;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                    <td style="padding: 15px;">
                        <span style="background: <?= $c['bg'] ?>; color: <?= $c['text'] ?>; padding: 5px 12px; border-radius: 6px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase;">
                            <?= $o['status'] ?>
                        </span>
                    </td>
                    <td style="padding: 15px; font-weight: 700; color: #fff;">₹<?= number_format($o['grand_total'], 2) ?></td>
                    <td style="padding: 15px;">
                        <button onclick="openStatusModal(<?= $o['id'] ?>, '<?= $o['status'] ?>')" class="btn" style="padding: 6px 12px; background: rgba(52,152,219,0.1); color: #3498db; border: 1px solid rgba(52,152,219,0.2); font-size: 0.75rem; font-weight: 700;">UPDATE STATUS</button>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(10px); padding: 20px;">
    <div class="card" style="width: 100%; max-width: 400px; background: #1e293b;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h3 style="font-weight: 700;">Update Order Status</h3>
            <button onclick="closeStatusModal()" style="background: none; border: none; color: #64748b; cursor: pointer; font-size: 1.5rem;"><i class="fas fa-times"></i></button>
        </div>
        <form action="" method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="order_id" id="modalOrderId">
            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem;">Select New Status</label>
                <select name="status" id="modalStatus" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none; font-size: 1rem;">
                    <option value="pending">PENDING</option>
                    <option value="shipped">SHIPPED</option>
                    <option value="delivered">DELIVERED</option>
                    <option value="cancelled">CANCELLED</option>
                </select>
                <p style="margin-top: 15px; font-size: 0.75rem; color: #64748b; line-height: 1.5;">
                    <i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i> Transitioning to <strong>DELIVERED</strong> will finalize the transaction and credit 90% of the sale to your wallet.
                </p>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; height: 50px; font-weight: 700; font-size: 1rem; border-radius: 12px;">CONFIRM UPDATE</button>
        </form>
    </div>
</div>

<script>
    function openStatusModal(id, status) {
        document.getElementById('modalOrderId').value = id;
        document.getElementById('modalStatus').value = status.toLowerCase();
        document.getElementById('statusModal').style.display = 'flex';
    }
    function closeStatusModal() {
        document.getElementById('statusModal').style.display = 'none';
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
