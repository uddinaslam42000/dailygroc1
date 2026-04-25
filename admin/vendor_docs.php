<?php
$pageTitle = 'Vendor Verification';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_GET['id'] ?? 0;
if (!$vendor_id) {
    header('Location: vendors.php');
    exit;
}

// Fetch Vendor Details
$stmt = $pdo->prepare("SELECT * FROM dg_vendors WHERE id = ?");
$stmt->execute([$vendor_id]);
$v = $stmt->fetch();

if (!$v) {
    header('Location: vendors.php');
    exit;
}

// Handle Verification Action
if (isset($_POST['action'])) {
    $doc_id = $_POST['doc_id'];
    $status = $_POST['status'];
    $reason = $_POST['rejection_reason'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE dg_vendor_documents SET status = ?, rejection_reason = ? WHERE id = ?");
    $stmt->execute([$status, $reason, $doc_id]);
    $msg = "Document status updated.";
}

// Fetch Documents
$stmt = $pdo->prepare("SELECT * FROM dg_vendor_documents WHERE vendor_id = ?");
$stmt->execute([$vendor_id]);
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$doc_labels = [
    'shop_license' => 'Shop License / Establishment Certificate',
    'trade_license' => 'Trade License',
    'id_card' => 'Voter ID / ID Card',
    'aadhar_card' => 'Aadhar Card',
    'pharmacy_license' => 'Pharmacy License'
];
?>

<div class="admin-table-container anim-up">
    <div style="display: flex; gap: 15px; align-items: center; margin-bottom: 25px;">
        <a href="vendors.php" class="btn" style="padding: 8px 12px; background: rgba(255,255,255,0.05);"><i class="fas fa-arrow-left"></i></a>
        <div>
            <h3 style="font-weight: 600;">Verification for: <?= htmlspecialchars($v['shop_name']) ?></h3>
            <div style="font-size: 0.85rem; color: var(--text-muted);">Vendor ID: #<?= $v['id'] ?> | Contact: <?= htmlspecialchars($v['name']) ?> (<?= $v['phone'] ?>)</div>
        </div>
    </div>

    <?php if (isset($msg)): ?>
        <div class="alert alert-success" style="padding: 12px; border-radius: 10px; margin-bottom: 25px; background: rgba(46, 204, 113, 0.1); border: 1px solid #2ecc71; color: #2ecc71;">
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 24px;">
        <?php foreach ($docs as $doc): ?>
        <div class="card" style="background: var(--bg-card); border-radius: 20px; padding: 24px; border: 1px solid var(--border);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                <h4 style="font-weight: 600;"><?= $doc_labels[$doc['doc_type']] ?? ucwords(str_replace('_', ' ', $doc['doc_type'])) ?></h4>
                <span class="badge" style="background: <?= $doc['status'] == 'verified' ? 'rgba(46, 204, 113, 0.1)' : ($doc['status'] == 'rejected' ? 'rgba(231, 76, 60, 0.1)' : 'rgba(241, 196, 15, 0.1)') ?>; color: <?= $doc['status'] == 'verified' ? '#2ecc71' : ($doc['status'] == 'rejected' ? '#e74c3c' : '#f1c40f') ?>;">
                    <?= strtoupper($doc['status']) ?>
                </span>
            </div>

            <!-- Preview -->
            <div style="background: var(--bg); border: 2px dashed var(--border); border-radius: 15px; min-height: 200px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; overflow: hidden; position: relative; background-size: cover; background-position: center;">
                <?php if (in_array(pathinfo($doc['file_path'], PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'])): ?>
                    <img src="../uploads/vendor_docs/<?= $doc['file_path'] ?>" style="width: 100%; height: auto; border-radius: 8px;">
                    <a href="../uploads/vendor_docs/<?= $doc['file_path'] ?>" target="_blank" style="position: absolute; bottom: 10px; right: 10px; background: var(--bg-card); padding: 5px 12px; border-radius: 8px; font-size: 0.8rem; text-decoration: none; color: white; box-shadow: var(--shadow-sm);"><i class="fas fa-expand"></i> View Full</a>
                <?php else: ?>
                    <div style="text-align: center;">
                        <i class="fas fa-file-pdf" style="font-size: 3rem; color: #e74c3c; margin-bottom: 10px;"></i><br>
                        <a href="../uploads/vendor_docs/<?= $doc['file_path'] ?>" target="_blank" class="btn btn-sm btn-outline">Open PDF Document</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Actions -->
            <form method="POST">
                <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-bottom: 8px;">Update Status:</label>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" name="status" value="verified" class="btn btn-sm" style="flex: 1; background: rgba(46, 204, 113, 0.1); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.2);">Approve</button>
                        <button type="button" onclick="this.parentElement.nextElementSibling.style.display='block'" class="btn btn-sm" style="flex: 1; background: rgba(231, 76, 60, 0.1); color: #e74c3c; border: 1px solid rgba(231, 76, 60, 0.2);">Decline</button>
                    </div>
                </div>
                
                <div style="display: none; margin-top: 15px;">
                    <textarea name="rejection_reason" placeholder="Explain the reason for decline..." style="width: 100%; border-radius: 10px; padding: 10px; background: var(--bg); border: 1px solid var(--border); color: white; font-size: 0.85rem; margin-bottom: 10px;"></textarea>
                    <button type="submit" name="status" value="rejected" class="btn btn-sm" style="background: #e74c3c; width: 100%;">Confirm Decline</button>
                </div>
                <input type="hidden" name="action" value="update">
            </form>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($docs)): ?>
        <div style="text-align: center; padding: 60px; color: var(--text-muted);">
            <i class="fas fa-file-invoice" style="font-size: 3rem; opacity: 0.2; margin-bottom: 15px;"></i>
            <p>No documents uploaded by this merchant yet.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
