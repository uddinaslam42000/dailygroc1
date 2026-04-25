<?php
$pageTitle = 'Vendor Compliance';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_SESSION['vendor']['id'];
$status_msg = '';

// Handle Document Upload (Simplified for demo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_doc') {
    $type = $_POST['doc_type'];
    $file_name = $_FILES['doc_file']['name'];
    
    // In a real app, move_uploaded_file here...
    $stored_path = 'uploads/docs/' . time() . '_' . $file_name;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO dg_vendor_documents (vendor_id, document_type, document_path, status, created_at) 
                               VALUES (?, ?, ?, 'pending', NOW()) 
                               ON DUPLICATE KEY UPDATE document_path = VALUES(document_path), status = 'pending', created_at = NOW()");
        $stmt->execute([$vendor_id, $type, $stored_path]);
        $status_msg = "$type uploaded and pending verification.";
    } catch (Exception $e) {
        $status_msg = "Error: " . $e->getMessage();
    }
}

// Fetch all documents for this vendor
$stmt = $pdo->prepare("SELECT * FROM dg_vendor_documents WHERE vendor_id = ?");
$stmt->execute([$vendor_id]);
$v_docs = $stmt->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);

$required_types = ["Shop License", "Trade License", "Owner ID Card (Front)", "Owner ID Card (Back)"];
$verified_count = 0;
foreach($required_types as $rt) {
    if(isset($v_docs[$rt]) && $v_docs[$rt]['status'] === 'verified') $verified_count++;
}
$progress = round(($verified_count / count($required_types)) * 100);
?>

<?php if($status_msg): ?>
<div style="background: rgba(52, 152, 219, 0.1); color: #3498db; padding: 15px; border-radius: 12px; border: 1px solid rgba(52,152,219,0.2); margin-bottom: 25px;">
    <i class="fas fa-info-circle"></i> <?= $status_msg ?>
</div>
<?php endif; ?>

<div class="card anim-up">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h3 style="font-weight: 700; font-size: 1.5rem;">Verification Integrity</h3>
        <div style="font-weight: 800; color: var(--primary); font-size: 1.1rem;"><?= $progress ?>% VERIFIED</div>
    </div>
    
    <div style="background: rgba(255,255,255,0.03); height: 12px; border-radius: 6px; margin-bottom: 40px; overflow: hidden; border: 1px solid rgba(255,255,255,0.05);">
        <div style="width: <?= $progress ?>%; height: 100%; background: linear-gradient(90deg, var(--primary) 0%, #2ecc71 100%); transition: 1s cubic-bezier(0.16, 1, 0.3, 1);"></div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
        <?php foreach($required_types as $type): 
            $doc = $v_docs[$type] ?? null;
            $doc_status = $doc['status'] ?? 'missing';
            $status_colors = [
                'verified' => ['bg' => 'rgba(16,185,129,0.1)', 'text' => '#10b981', 'icon' => 'fa-check-circle'],
                'pending'  => ['bg' => 'rgba(245,158,11,0.1)', 'text' => '#f59e0b', 'icon' => 'fa-clock'],
                'rejected' => ['bg' => 'rgba(239,68,68,0.1)', 'text' => '#ef4444', 'icon' => 'fa-times-circle'],
                'missing'  => ['bg' => 'rgba(255,255,255,0.05)', 'text' => '#64748b', 'icon' => 'fa-file-upload']
            ];
            $c = $status_colors[$doc_status];
        ?>
        <div class="card" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 25px; transition: 0.3s;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                <div style="font-weight: 700; color: #fff; font-size: 1rem;"><?= $type ?></div>
                <span style="background: <?= $c['bg'] ?>; color: <?= $c['text'] ?>; padding: 4px 10px; border-radius: 6px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase;">
                    <i class="fas <?= $c['icon'] ?>"></i> <?= $doc_status ?>
                </span>
            </div>
            
            <p style="font-size: 0.8rem; color: #94a3b8; line-height: 1.5; margin-bottom: 20px;">
                Official document required to validate your business operations on Daily Groc.
            </p>

            <form action="" method="POST" enctype="multipart/form-data" style="display: flex; gap: 10px;">
                <input type="hidden" name="action" value="upload_doc">
                <input type="hidden" name="doc_type" value="<?= $type ?>">
                <?php if($doc_status !== 'verified'): ?>
                    <div style="position: relative; flex: 1;">
                        <input type="file" name="doc_file" required style="position: absolute; opacity: 0; inset: 0; cursor: pointer; z-index: 2;">
                        <button type="button" class="btn" style="width: 100%; background: #1e293b; border: 1px dashed rgba(255,255,255,0.2); justify-content: center; font-size: 0.75rem;">
                            SELECT FILE
                        </button>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding: 10px 15px;"><i class="fas fa-upload"></i></button>
                <?php else: ?>
                    <button type="button" disabled class="btn" style="width: 100%; background: rgba(16,185,129,0.05); color: #10b981; border: 1px solid rgba(16,185,129,0.1); justify-content: center; cursor: default;">
                        <i class="fas fa-check-double"></i> VERIFIED
                    </button>
                <?php endif; ?>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
