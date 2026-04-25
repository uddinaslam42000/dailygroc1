<?php
$pageTitle = 'Delivery Offers Manager';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/header.php';

// Helper for numbers if not defined
if (!function_exists('number_with_commas')) {
    function number_with_commas($n) { return number_format((float)$n); }
}

// Fetch existing offers
$offers = $pdo->query("SELECT o.*, c.name as category_name FROM dg_delivery_offers o LEFT JOIN dg_categories c ON o.category_id = c.id ORDER BY o.id DESC")->fetchAll();
$categories = $pdo->query("SELECT id, name FROM dg_categories ORDER BY name ASC")->fetchAll();
?>

<div class="admin-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 style="font-size: 1.8rem; font-weight: 800;">Delivery Offers</h1>
            <p style="color: var(--text-muted);">Create and manage specific delivery promotion banners.</p>
        </div>
        <button class="btn btn-primary" onclick="openOfferModal()">+ Add New Offer</button>
    </div>

    <div class="admin-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 24px;">
        <?php foreach ($offers as $o): ?>
        <div class="admin-card anim-up" style="background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); overflow: hidden; position: relative; color: var(--text);">
            <div style="height: 120px; background: <?= $o['image'] ? "url('".BASE_URL.$o['image']."') center/cover" : "linear-gradient(135deg, #10b981 0%, #059669 100%)" ?>; display: flex; align-items: center; padding: 0 24px;">
                <span style="background: white; color: var(--primary); padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800;"><?= htmlspecialchars($o['label']) ?></span>
            </div>
            <div style="padding: 24px;">
                <h3 style="font-size: 1.1rem; margin-bottom: 8px;"><?= htmlspecialchars($o['title']) ?></h3>
                <div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <span class="badge badge-success" style="background: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7;">Min ₹<?= number_with_commas($o['min_amount']) ?></span>
                    <?php if ($o['category_id']): ?>
                        <span class="badge" style="background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe;">Category: <?= htmlspecialchars($o['category_name']) ?></span>
                    <?php else: ?>
                        <span class="badge" style="background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0;">Global Offer</span>
                    <?php endif; ?>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="display: flex; gap: 8px;">
                        <button onclick='editOffer(<?= json_encode($o) ?>)' class="btn btn-sm" style="background: var(--bg); color: var(--text); border: 1px solid var(--border);"><i class="fas fa-edit"></i> Edit</button>
                        <button onclick="deleteOffer(<?= $o['id'] ?>)" class="btn btn-sm" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2);"><i class="fas fa-trash"></i></button>
                    </div>
                    <span class="badge <?= $o['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                        <?= ucfirst($o['status']) ?>
                    </span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Offer Modal -->
<div id="offerModal" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items:center; justify-content:center;">
    <div class="modal-content" style="background: var(--bg-card); width: 95%; max-width: 600px; border-radius: 24px; padding: 32px; position: relative; color: var(--text); border: 1px solid var(--border);">
        <button onclick="closeOfferModal()" style="position: absolute; right: 24px; top: 24px; border: none; background: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);">✕</button>
        <h2 id="modalTitle" style="margin-bottom: 24px;">Add New Offer</h2>
        
        <form id="offerForm" onsubmit="saveOffer(event)">
            <input type="hidden" name="id" id="offerId">
            <input type="hidden" name="action" value="save_offer">
            <input type="hidden" name="existing_image" id="existingImage">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div class="input-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Badge Label</label>
                    <input type="text" name="label" id="offerLabel" placeholder="e.g. MEGA DEAL" class="form-control" required>
                </div>
                <div class="input-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Min Spend (₹)</label>
                    <input type="number" name="min_amount" id="offerMin" placeholder="199" class="form-control" required>
                </div>
            </div>

            <div class="input-group" style="margin-bottom: 20px;">
                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Main Title / Message</label>
                <input type="text" name="title" id="offerTitle" placeholder="Free Delivery on all Vegetables above ₹199" class="form-control" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                <div class="input-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Specific Category (Optional)</label>
                    <select name="category_id" id="offerCat" class="form-control">
                        <option value="">All Categories (Global)</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="input-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Discount Amount (₹)</label>
                    <input type="number" name="discount_amount" id="offerDiscount" placeholder="0" class="form-control" step="0.01">
                </div>
                <div class="input-group">
                    <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Banner Status</label>
                    <select name="status" id="offerStatus" class="form-control">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="input-group" style="margin-bottom: 24px;">
                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 8px;">Banner Background Image</label>
                <input type="file" name="image" class="form-control" style="width: 100%; padding: 10px;">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px;">Save Offer</button>
        </form>
    </div>
</div>

<script>
function openOfferModal() {
    document.getElementById('offerModal').classList.add('active');
    document.getElementById('offerForm').reset();
    document.getElementById('offerId').value = '';
    document.getElementById('modalTitle').innerText = 'Add New Offer';
}

function closeOfferModal() {
    document.getElementById('offerModal').classList.remove('active');
}

function editOffer(o) {
    openOfferModal();
    document.getElementById('modalTitle').innerText = 'Edit Offer';
    document.getElementById('offerId').value = o.id;
    document.getElementById('offerLabel').value = o.label;
    document.getElementById('offerMin').value = o.min_amount;
    document.getElementById('offerDiscount').value = o.discount_amount || 0;
    document.getElementById('offerTitle').value = o.title;
    document.getElementById('offerCat').value = o.category_id || '';
    document.getElementById('offerStatus').value = o.status;
    document.getElementById('existingImage').value = o.image;
}

async function saveOffer(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(BASE_URL + 'admin/includes/offer_actions.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) location.reload();
    else alert('Error: ' + data.msg);
}

async function deleteOffer(id) {
    if (!confirm('Are you sure you want to delete this offer?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_offer');
    fd.append('id', id);
    const res = await fetch(BASE_URL + 'admin/includes/offer_actions.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) location.reload();
}
</script>

<style>
.modal-overlay { 
    display: none; 
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}
.modal-overlay.active { 
    display: flex !important; 
    opacity: 1;
    pointer-events: all;
}
</style>

<?php 
// Helper for numbers if not defined
if (!function_exists('number_with_commas')) {
    function number_with_commas($n) { return number_format($n); }
}
require_once __DIR__ . '/includes/footer.php'; ?>
