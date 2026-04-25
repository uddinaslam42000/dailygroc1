<?php
$pageTitle = 'Address Book';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL);
    exit;
}

$userId = $_SESSION['user']['id'];

// Fetch all addresses
$stmt = $pdo->prepare("SELECT * FROM dg_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="addresses-page anim-up container-dashboard">
    <div class="address-list">
        <div style="margin-bottom: 24px;">
            <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--text); margin-bottom: 8px;"><?= __('manage_addresses') ?></h2>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Add or change your delivery pointers</p>
        </div>

        <?php foreach ($addresses as $addr): ?>
        <div class="address-item <?= $addr['is_default'] ? 'default' : '' ?>" id="addr-<?= $addr['id'] ?>">
            <div class="addr-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <span class="addr-label" style="font-weight: 800; font-size: 1rem; color: var(--primary); display: flex; align-items: center; gap: 8px;">
                    <?= $addr['label'] == 'Home' ? '🏠' : ($addr['label'] == 'Work' ? '💼' : '📍') ?>
                    <?= htmlspecialchars($addr['label']) ?>
                </span>
                <?php if ($addr['is_default']): ?>
                    <span class="badge" style="background: var(--primary-light); color: var(--primary); border: none; font-weight: 800; padding: 4px 12px; border-radius: 8px; font-size: 0.75rem;">DEFAULT</span>
                <?php endif; ?>
            </div>
            <div class="addr-text" style="line-height: 1.6; font-size: 0.95rem; margin-bottom: 18px;">
                <strong style="color: var(--text);"><?= htmlspecialchars($addr['address_line_1']) ?></strong><br>
                <?= $addr['address_line_2'] ? htmlspecialchars($addr['address_line_2']) . '<br>' : '' ?>
                <?= htmlspecialchars($addr['city']) ?>, <?= htmlspecialchars($addr['state']) ?> - <?= htmlspecialchars($addr['pincode']) ?>
            </div>
            <div class="addr-actions" style="display: flex; gap: 10px;">
                <button class="btn btn-outline" style="padding: 8px 16px; font-size: 0.85rem; border-radius: 10px;" onclick="editAddress(<?= htmlspecialchars(json_encode($addr)) ?>)"><?= __('edit') ?></button>
                <?php if (!$addr['is_default']): ?>
                <button class="btn btn-outline" style="padding: 8px 16px; font-size: 0.85rem; border-radius: 10px;" onclick="setDefault(<?= $addr['id'] ?>)"><?= __('set_default') ?></button>
                <button class="btn btn-outline" style="padding: 8px 16px; font-size: 0.85rem; border-radius: 10px; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);" onclick="deleteAddress(<?= $addr['id'] ?>)"><?= __('delete') ?></button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <button class="btn btn-primary btn-block" style="margin-top:24px; padding: 18px; border-radius: 16px; font-weight: 800; font-size: 1.05rem;" onclick="showAddForm()">+ <?= __('add_address') ?></button>
    </div>
</div>

<!-- Address Modal -->
<div id="addressModal" class="modal-overlay">
    <div class="modal">
        <h2 id="modalTitle">Add Address</h2>
        <form id="addressForm" onsubmit="saveAddress(event)">
            <input type="hidden" name="action" id="formAction" value="add_address">
            <input type="hidden" name="address_id" id="formAddrId">
            <div class="input-group">
                <label><?= __('label') ?></label>
                <input type="text" name="label" id="formLabel" placeholder="Home" required>
            </div>
            <div class="input-group">
                <label><?= __('address_line_1') ?></label>
                <input type="text" name="address_line_1" id="formLine1" required>
            </div>
            <div class="input-group">
                <label><?= __('address_line_2') ?></label>
                <input type="text" name="address_line_2" id="formLine2">
            </div>
            <div class="row">
                <div class="input-group">
                    <label><?= __('city') ?></label>
                    <input type="text" name="city" id="formCity" required>
                </div>
                <div class="input-group">
                    <label><?= __('state') ?></label>
                    <input type="text" name="state" id="formState" required>
                </div>
            </div>
            <div class="input-group">
                <label><?= __('pincode') ?></label>
                <input type="text" name="pincode" id="formPincode" required>
            </div>
            <div class="input-group-check">
                <input type="checkbox" name="is_default" id="formDefault" value="true">
                <label for="formDefault"><?= __('set_default') ?></label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal()"><?= __('cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('save_address') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('addressModal');

function showAddForm() {
    document.getElementById('modalTitle').innerText = 'Add New Address';
    document.getElementById('formAction').value = 'add_address';
    document.getElementById('addressForm').reset();
    modal.classList.add('active');
}

function editAddress(addr) {
    document.getElementById('modalTitle').innerText = 'Edit Address';
    document.getElementById('formAction').value = 'edit_address';
    document.getElementById('formAddrId').value = addr.id;
    document.getElementById('formLabel').value = addr.label;
    document.getElementById('formLine1').value = addr.address_line_1;
    document.getElementById('formLine2').value = addr.address_line_2;
    document.getElementById('formCity').value = addr.city;
    document.getElementById('formState').value = addr.state;
    document.getElementById('formPincode').value = addr.pincode;
    document.getElementById('formDefault').checked = addr.is_default == 1;
    modal.classList.add('active');
}

function closeModal() {
    modal.classList.remove('active');
}

async function saveAddress(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const res = await fetch(BASE_URL + 'includes/user_actions.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) location.reload();
}

async function setDefault(id) {
    const res = await fetch(BASE_URL + 'includes/user_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=set_default_address&address_id=${id}`
    });
    const data = await res.json();
    if (data.success) location.reload();
}

async function deleteAddress(id) {
    if (!confirm('Are you sure you want to delete this address?')) return;
    const res = await fetch(BASE_URL + 'includes/user_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_address&address_id=${id}`
    });
    const data = await res.json();
    if (data.success) location.reload();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
