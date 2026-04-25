<?php
$pageTitle = 'Earnings Configuration';
require_once __DIR__ . '/includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $configs = $_POST['config'] ?? [];
    foreach ($configs as $key => $value) {
        $stmt = $pdo->prepare("UPDATE dg_earnings_config SET config_value = ? WHERE config_key = ?");
        $stmt->execute([$value, $key]);
    }
    $success = "Settings updated successfully!";
}

$stmt = $pdo->query("SELECT * FROM dg_earnings_config");
$settings = $stmt->fetchAll();
?>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <h3>💰 Earnings & Incentive Rules</h3>
        <p style="color: #64748b; font-size: 0.9rem;">Define how riders are paid for each delivery.</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success" style="margin: 20px; background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px;">
            <?= $success ?>
        </div>
    <?php endif; ?>

    <form method="POST" style="padding: 24px;">
        <div class="settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
            <?php foreach ($settings as $s): ?>
            <div class="setting-item" style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
                <label style="display: block; font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                    <?= ucwords(str_replace('_', ' ', $s['config_key'])) ?>
                </label>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <?php if ($s['config_key'] === 'is_raining'): ?>
                        <select name="config[<?= $s['config_key'] ?>]" style="flex: 1; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-weight: 600;">
                            <option value="0" <?= $s['config_value'] == 0 ? 'selected' : '' ?>>Off (Clear Sky)</option>
                            <option value="1" <?= $s['config_value'] == 1 ? 'selected' : '' ?>>On (Raining)</option>
                        </select>
                    <?php else: ?>
                        <span style="font-weight: 600; color: #64748b;"><?= strpos($s['config_key'], 'multiplier') !== false ? 'x' : '₹' ?></span>
                        <input type="number" step="0.01" name="config[<?= $s['config_key'] ?>]" value="<?= $s['config_value'] ?>" 
                               style="flex: 1; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-weight: 600;">
                    <?php endif; ?>
                </div>
                <small style="display: block; margin-top: 8px; color: #64748b; font-size: 0.8rem;">
                    <?= $s['description'] ?>
                </small>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 24px; text-align: right;">
            <button type="submit" class="btn btn-primary" style="padding: 12px 32px; font-weight: 700; border-radius: 10px;">
                Save Configuration
            </button>
        </div>
    </form>
</div>

<div class="admin-grid" style="grid-template-columns: 1fr 1fr; margin-top: 24px;">
    <!-- Active Incentives Table -->
    <div class="admin-table-container anim-up" style="animation-delay: 0.1s;">
        <div class="table-header" style="padding: 20px;">
            <h4 style="margin: 0;">🎯 Custom Incentives</h4>
            <button class="btn btn-outline btn-sm">+ Add Incentive</button>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Target</th>
                    <th>Type</th>
                    <th>Reward</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Daily 10 Orders</td>
                    <td><span class="badge badge-info">Target</span></td>
                    <td>₹150.00</td>
                    <td><span class="badge badge-success">Active</span></td>
                </tr>
                <tr>
                    <td>Rainy Day Bonus</td>
                    <td><span class="badge badge-warning">Weather</span></td>
                    <td>+ ₹15.00</td>
                    <td><span class="badge badge-secondary">Inactive</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Payout Overview -->
    <div class="admin-table-container anim-up" style="animation-delay: 0.2s;">
        <div class="table-header" style="padding: 20px;">
            <h4 style="margin: 0;">💸 Payout Summary</h4>
            <a href="payouts.php" class="btn btn-outline btn-sm">Manage Payouts</a>
        </div>
        <div style="padding: 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div style="background: #f0fdf4; padding: 20px; border-radius: 16px; border: 1px solid #bbf7d0;">
                <small style="color: #166534; font-weight: 700; text-transform: uppercase; font-size: 0.7rem;">Pending Payouts</small>
                <h3 style="color: #166534; margin: 4px 0;">₹12,450.00</h3>
            </div>
            <div style="background: #eff6ff; padding: 20px; border-radius: 16px; border: 1px solid #bfdbfe;">
                <small style="color: #1e40af; font-weight: 700; text-transform: uppercase; font-size: 0.7rem;">Last Payout Run</small>
                <h3 style="color: #1e40af; margin: 4px 0;">12 Mar 2026</h3>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
