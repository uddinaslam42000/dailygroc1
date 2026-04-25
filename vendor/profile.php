<?php
$pageTitle = 'Vendor Profile';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_SESSION['vendor']['id'];
$status_msg = '';

// Handle Profile & Payout Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $owner_name = $_POST['owner_name'];
    $shop_name = $_POST['shop_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    
    // Bank/UPI
    $bank_name = $_POST['bank_name'] ?? '';
    $acc_no = $_POST['account_no'] ?? '';
    $acc_holder = $_POST['account_holder'] ?? '';
    $ifsc = $_POST['ifsc_code'] ?? '';
    $upi = $_POST['upi_id'] ?? '';

    try {
        $stmt = $pdo->prepare("UPDATE dg_vendors SET owner_name = ?, shop_name = ?, phone = ?, address = ?, bank_name = ?, account_no = ?, account_holder = ?, ifsc_code = ?, upi_id = ? WHERE id = ?");
        $stmt->execute([$owner_name, $shop_name, $phone, $address, $bank_name, $acc_no, $acc_holder, $ifsc, $upi, $vendor_id]);
        
        // Refresh session data if needed
        $_SESSION['vendor']['shop_name'] = $shop_name;
        $_SESSION['vendor']['owner_name'] = $owner_name;

        $status_msg = "Profile and Payout settings updated successfully!";
    } catch (Exception $e) {
        $status_msg = "Error: " . $e->getMessage();
    }
}

// Fetch current vendor data
$stmt = $pdo->prepare("SELECT * FROM dg_vendors WHERE id = ?");
$stmt->execute([$vendor_id]);
$v = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$v) {
    $v = ['owner_name' => '', 'shop_name' => 'Unknown Shop', 'email' => '', 'phone' => '', 'address' => '', 'bank_name'=>'', 'account_no'=>'', 'account_holder'=>'', 'ifsc_code'=>'', 'upi_id'=>'', 'created_at' => date('Y-m-d H:i:s'), 'id' => $vendor_id];
}
?>

<?php if($status_msg): ?>
<div class="anim-down" style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 15px; border-radius: 12px; border: 1px solid rgba(16,185,129,0.2); margin-bottom: 25px;">
    <i class="fas fa-check-circle"></i> <?= $status_msg ?>
</div>
<?php endif; ?>

<div class="card anim-up" style="max-width: 900px; margin: auto;">
    <div style="display: flex; align-items: center; gap: 30px; margin-bottom: 40px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 30px;">
        <div style="width: 120px; height: 120px; border-radius: 25px; background: linear-gradient(135deg, var(--primary) 0%, #1e293b 100%); display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: 800; color: #fff; box-shadow: 0 10px 20px rgba(0,0,0,0.2);">
            <?= substr($v['shop_name'] ?? 'S', 0, 1) ?>
        </div>
        <div>
            <h2 style="font-weight: 800; font-size: 1.8rem; margin-bottom: 5px; color: #fff;"><?= htmlspecialchars($v['shop_name'] ?? 'Daily Groc Merchant') ?></h2>
            <div style="display: flex; gap: 15px; align-items: center; color: #64748b; font-size: 0.9rem;">
                <span><i class="fas fa-id-badge" style="color: var(--primary);"></i> VENDOR_ID #<?= $v['id'] ?></span>
                <span><i class="fas fa-calendar" style="color: var(--primary);"></i> MEMBER SINCE <?= date('M Y', strtotime($v['created_at'] ?? date('Y-m-d'))) ?></span>
            </div>
            <div style="margin-top: 10px;">
                <span style="font-size: 0.7rem; font-weight: 800; background: rgba(16,185,129,0.1); color: #10b981; padding: 4px 10px; border-radius: 6px; text-transform: uppercase;">
                    <i class="fas fa-shield-alt"></i> VERIFIED PARTNER
                </span>
            </div>
        </div>
    </div>

    <form action="" method="POST">
        <input type="hidden" name="action" value="update_profile">
        
        <div style="margin-bottom: 40px;">
            <h4 style="font-weight: 800; color: #fff; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
                <i class="fas fa-store" style="color: var(--primary);"></i> Identity & Establishment
            </h4>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Lead Contact Person</label>
                    <input type="text" name="owner_name" value="<?= htmlspecialchars($v['owner_name'] ?? '') ?>" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Official Shop Name</label>
                    <input type="text" name="shop_name" value="<?= htmlspecialchars($v['shop_name'] ?? '') ?>" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Business Phone</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($v['phone'] ?? '') ?>" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Email Address (Read-Only)</label>
                    <input type="email" value="<?= htmlspecialchars($v['email'] ?? '') ?>" disabled style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; color: #64748b; cursor: not-allowed; outline: none;">
                </div>
            </div>

            <div style="margin-bottom: 35px;">
                <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Full Shop Address</label>
                <textarea name="address" rows="3" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none; resize: none;"><?= htmlspecialchars($v['address'] ?? '') ?></textarea>
            </div>
        </div>

        <div style="margin-bottom: 40px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 40px;">
            <h4 style="font-weight: 800; color: #fff; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px;">
                <i class="fas fa-university" style="color: var(--primary);"></i> Financial & Payout Channels
            </h4>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Beneficiary Bank Name</label>
                    <input type="text" name="bank_name" value="<?= htmlspecialchars($v['bank_name'] ?? '') ?>" placeholder="Ex: State Bank of India" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Bank Account Number</label>
                    <input type="text" name="account_no" value="<?= htmlspecialchars($v['account_no'] ?? '') ?>" placeholder="0000 0000 0000 0000" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Account Holder Name</label>
                    <input type="text" name="account_holder" value="<?= htmlspecialchars($v['account_holder'] ?? '') ?>" placeholder="AS SHOWN ON PASSBOOK" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-weight: 600; font-size: 0.85rem;">Bank IFSC Code</label>
                    <input type="text" name="ifsc_code" value="<?= htmlspecialchars($v['ifsc_code'] ?? '') ?>" placeholder="SBIN0000000" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
            </div>

            <div style="margin-bottom: 10px; background: rgba(52,152,219,0.03); padding: 25px; border-radius: 20px; border: 1px solid rgba(52,152,219,0.1);">
                <label style="display: block; margin-bottom: 10px; color: #3498db; font-weight: 800; font-size: 0.85rem; text-transform: uppercase;">Direct UPI Address (Instant Settlements)</label>
                <div style="position: relative;">
                    <input type="text" name="upi_id" value="<?= htmlspecialchars($v['upi_id'] ?? '') ?>" placeholder="username@upi" style="width: 100%; padding: 15px 15px 15px 50px; background: #0f172a; border: 1px solid rgba(52,152,219,0.2); border-radius: 12px; color: #fff; outline: none; font-weight: 700;">
                    <i class="fas fa-qrcode" style="position: absolute; left: 18px; top: 18px; color: #3498db; font-size: 1.2rem;"></i>
                </div>
                <small style="color: #64748b; margin-top: 10px; display: block;">Settlements made via UPI are typically 70% faster than traditional bank transfers.</small>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; height: 60px; font-weight: 800; font-size: 1.2rem; border-radius: 18px; box-shadow: 0 10px 30px rgba(52, 152, 219, 0.3); text-transform: uppercase; letter-spacing: 1px;">
            Update Professional Registry
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
