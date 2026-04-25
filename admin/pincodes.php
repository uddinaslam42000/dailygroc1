<?php
/**
 * Daily Groc - Pincode Management (Final Refactored Version)
 */
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'Pincode Management';
require_once __DIR__ . '/includes/header.php';

// Fetch all pincodes
$pincodes = $pdo->query("SELECT * FROM dg_pincodes ORDER BY pincode ASC")->fetchAll();
?>

<div class="admin-pincodes anim-up">
    <!-- Page Header -->
    <div class="page-header-v2">
        <div class="header-left">
            <h3>📍 Pincode Management</h3>
            <p style="color: var(--text-muted); font-size: 0.85rem;">Manage delivery areas for your store.</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary" onclick="openPincodeModal()">+ Add Pincode</button>
        </div>
    </div>

    <!-- Pincode Table -->
    <div class="card luxury-card" style="margin-top: 20px; padding: 0; overflow: hidden;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Pincode</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pincodes as $pin): ?>
                <tr>
                    <td style="font-weight: 800; font-size: 1.1rem;"><?= htmlspecialchars($pin['pincode']) ?></td>
                    <td>
                        <span class="status-badge <?= $pin['status'] ?>" onclick="toggleStatus(<?= $pin['id'] ?>, '<?= $pin['status'] ?>')">
                            <?= ucfirst($pin['status']) ?>
                        </span>
                    </td>
                    <td style="color: var(--text-muted); font-size: 0.85rem;"><?= date('d M, Y', strtotime($pin['created_at'])) ?></td>
                    <td style="text-align: right; display: flex; justify-content: flex-end; gap: 8px;">
                        <button class="btn-icon edit" onclick="openPincodeModal(<?= $pin['id'] ?>, '<?= $pin['pincode'] ?>')"><i class="fas fa-edit"></i></button>
                        <button class="btn-icon delete" onclick="deletePincode(<?= $pin['id'] ?>)"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($pincodes)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 40px; color: var(--text-muted);">No pincodes yet.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Modal -->
<div id="pincodeModal" class="modal-v2">
    <div class="modal-content-v2">
        <h4 id="modalTitle">Add New Pincode</h4>
        <input type="hidden" id="editId">
        <div class="form-group" style="margin-top: 20px;">
            <label>Serviceable Pincode</label>
            <input type="text" id="newPincode" class="form-control" placeholder="e.g. 560034" maxlength="10">
        </div>
        <div class="modal-footer" style="margin-top: 30px; display: flex; justify-content: flex-end; gap: 12px;">
            <button class="btn btn-outline" onclick="closePincodeModal()">Cancel</button>
            <button class="btn btn-primary" onclick="savePincode()">Save Pincode</button>
        </div>
    </div>
</div>

<style>
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th { background: #f8fafc; padding: 16px 24px; text-align: left; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color: #64748b; border-bottom: 1px solid #f1f5f9; }
[data-theme="dark"] .admin-table th { background: #0f172a; border-color: #334155; }
.admin-table td { padding: 16px 24px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
[data-theme="dark"] .admin-table td { border-color: #334155; }

.status-badge { padding: 6px 14px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; cursor: pointer; transition: 0.3s; }
.status-badge.active { background: #dcfce7; color: #10b981; }
.status-badge.inactive { background: #fee2e2; color: #ef4444; }
.status-badge:hover { filter: brightness(0.95); transform: scale(1.05); }

.btn-icon.delete { color: #ef4444; background: #fee2e2; border: none; width: 36px; height: 36px; border-radius: 10px; cursor: pointer; transition: 0.3s; }
.btn-icon.delete:hover { background: #ef4444; color: #fff; transform: translateY(-2px); }

.btn-icon.edit { color: #3b82f6; background: #dbeafe; border: none; width: 36px; height: 36px; border-radius: 10px; cursor: pointer; transition: 0.3s; }
.btn-icon.edit:hover { background: #3b82f6; color: #fff; transform: translateY(-2px); }

.modal-v2 { position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 2000; }
.modal-v2.active { display: flex; }
.modal-content-v2 { background: #fff; padding: 32px; border-radius: 24px; width: 100%; max-width: 400px; box-shadow: 0 20px 50px rgba(0,0,0,0.2); border: 1px solid #e2e8f0; }
[data-theme="dark"] .modal-content-v2 { background: #1e293b; color: #fff; border-color: #334155; }

.form-control { width: 100%; padding: 12px 16px; border-radius: 12px; border: 1.5px solid #e2e8f0; font-size: 1rem; outline: none; transition: 0.3s; background: transparent; color: inherit; }
[data-theme="dark"] .form-control { border-color: #334155; }
.form-control:focus { border-color: var(--primary); }
</style>

<script>
async function toggleStatus(id, current) {
    const fd = new FormData();
    fd.append('action', 'toggle');
    fd.append('id', id);
    fd.append('status', current === 'active' ? 'inactive' : 'active');

    try {
        const r = await fetch(BASE_URL + 'admin/includes/pincode_actions.php', { method: 'POST', body: fd });
        const res = await r.json();
        if (res.success) location.reload();
        else alert('Error: ' + (res.error || 'Unknown occurred'));
    } catch(e) { alert('Network error. Check connection.'); }
}

function openPincodeModal(id = null, pin = '') {
    const m = document.getElementById('pincodeModal');
    if (!m) return;
    document.getElementById('editId').value = id || '';
    document.getElementById('newPincode').value = pin;
    document.getElementById('modalTitle').innerText = id ? 'Edit Pincode' : 'Add New Pincode';
    m.classList.add('active');
    document.getElementById('newPincode').focus();
}

function closePincodeModal() {
    document.getElementById('pincodeModal').classList.remove('active');
}

async function savePincode() {
    try {
        const eid = document.getElementById('editId');
        const pinInp = document.getElementById('newPincode');
        if (!pinInp || !eid) throw new Error("Elements missing!");
        
        const pin = pinInp.value.trim();
        if (!pin) { alert('Please enter a pincode'); return; }

        const fd = new FormData();
        fd.append('action', 'save');
        fd.append('pincode', pin);
        if (eid.value) fd.append('id', eid.value);

        const r = await fetch(BASE_URL + 'admin/includes/pincode_actions.php', { method: 'POST', body: fd });
        const res = await r.json();
        
        if (res.success) location.reload();
        else alert('Error: ' + res.error);
    } catch(e) {
        console.error(e);
        alert('Server/Script Error: ' + e.message);
    }
}

async function deletePincode(id) {
    if (!confirm('Are you sure you want to delete?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    try {
        const r = await fetch(BASE_URL + 'admin/includes/pincode_actions.php', { method: 'POST', body: fd });
        const res = await r.json();
        if (res.success) location.reload();
    } catch(e) { alert('Delete failed'); }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
