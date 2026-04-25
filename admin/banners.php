<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    header('Location: /admin/login.php');
    exit;
}

$pageTitle = 'Home Slider';
require_once __DIR__ . '/includes/header.php';

$banners = $pdo->query("SELECT * FROM dg_banners ORDER BY sort_order ASC")->fetchAll();
?>

<style>
/* Specific fix for scrolling */
#bannerModal {
    overflow-y: auto !important;
    display: none;
    align-items: flex-start !important;
    padding: 30px 15px !important;
}
#bannerModal.active {
    display: flex;
}
.modal-premium {
    margin-bottom: 50px; /* Space at bottom for scrolling */
}
</style>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()">←</button>
            <h3>Homepage Banners</h3>
        </div>
        <button class="btn btn-primary" onclick="openBannerModal()">+ Add New Slide</button>
    </div>
    
    <div class="banner-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
        <?php foreach ($banners as $b): ?>
        <div class="banner-card" id="banner-<?= $b['id'] ?>" style="background: var(--bg-card); border-radius: 14px; overflow: hidden; border: 1px solid var(--border); box-shadow: var(--shadow-sm); transition: all 0.3s ease;">
            <div style="height: 150px; background: var(--bg); overflow: hidden; position: relative;">
                <img src="<?= $b['image'] ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                <div style="position: absolute; top: 10px; right: 10px; display: flex; gap: 5px;">
                     <button onclick='editBanner(<?= htmlspecialchars(json_encode($b), ENT_QUOTES, "UTF-8") ?>)' class="btn btn-white btn-sm" style="background: var(--bg-card); color: var(--text); border: none; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm); cursor: pointer;">✏️</button>
                </div>
            </div>
            <div style="padding: 16px;">
                <h4 style="margin: 0 0 4px;"><?= htmlspecialchars($b['title']) ?: 'No Title' ?></h4>
                <p style="margin: 0 0 12px; font-size: 0.85rem; color: #6b7280;"><?= htmlspecialchars($b['subtitle']) ?: 'No Subtitle' ?></p>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span class="badge <?= $b['status'] == 'active' ? 'badge-success' : 'badge-warning' ?>">
                        <?= ucfirst($b['status']) ?>
                    </span>
                    <button onclick="confirmDelete(this, <?= $b['id'] ?>)" class="btn btn-outline btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2); cursor: pointer;">🗑️ Delete</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Banner Modal -->
<div id="bannerModal" class="modal-overlay">
    <div class="modal modal-premium" style="max-width: 500px;">
        <h2 id="modalTitle">📸 Add Hero Slide</h2>
        <form id="bannerForm" onsubmit="saveBanner(event)" enctype="multipart/form-data">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="bannerId" value="">
            
            <div class="premium-input-group">
                <label>Banner Image (WebP/SVG/JPG)*</label>
                <div class="image-upload-area" style="border: 2px dashed var(--border); border-radius: 14px; padding: 30px; text-align: center; cursor: pointer; background: var(--bg); color: var(--text);" onclick="document.getElementById('slideFile').click()">
                    <span id="uploadStatus">📸 Click to upload new banner</span>
                    <input type="file" name="slide" id="slideFile" hidden onchange="updatePreview(this)" accept=".webp,.svg,.jpg,.jpeg,.png">
                </div>
                <p id="editNotice" style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px; display: none;">Leave empty to keep current image</p>
            </div>

            <div class="premium-input-group">
                <label>Heading</label>
                <div class="premium-input-wrapper">
                    <span class="input-icon">📝</span>
                    <input type="text" name="title" id="titleField" placeholder="e.g. Fresh Groceries">
                </div>
            </div>

            <div class="premium-input-group">
                <label>Subheading</label>
                <div class="premium-input-wrapper">
                    <span class="input-icon">🖋️</span>
                    <input type="text" name="subtitle" id="subtitleField" placeholder="e.g. Delivered in Minutes">
                </div>
            </div>

            <div class="premium-input-group">
                <label>Link URL</label>
                <div class="premium-input-wrapper">
                    <span class="input-icon">🔗</span>
                    <input type="text" name="link" id="linkField" placeholder="e.g. /products/category/fresh-produce">
                </div>
            </div>

            <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="premium-input-group">
                    <label>Sort Order</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🔢</span>
                        <input type="number" name="sort_order" id="sortField" value="0">
                    </div>
                </div>
                <div class="premium-input-group">
                    <label>Status</label>
                    <select name="status" id="statusField" style="width: 100%; border: 2px solid var(--border); border-radius: 14px; padding: 12px; font-weight:600; background: var(--bg); color: var(--text);">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="modal-actions-premium">
                <button type="button" class="btn-premium-cancel" onclick="closeBannerModal()">Cancel</button>
                <button type="submit" class="btn-premium-save" id="saveBannerBtn">Save Slide</button>
            </div>
        </form>
    </div>
</div>

<script>
function openBannerModal() {
    document.getElementById('modalTitle').textContent = '📸 Add Hero Slide';
    document.getElementById('formAction').value = 'add';
    document.getElementById('bannerForm').reset();
    document.getElementById('editNotice').style.display = 'none';
    document.getElementById('slideFile').required = true;
    document.getElementById('bannerModal').classList.add('active');
}

function editBanner(banner) {
    document.getElementById('modalTitle').textContent = '✏️ Edit Hero Slide';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('bannerId').value = banner.id;
    document.getElementById('titleField').value = banner.title;
    document.getElementById('subtitleField').value = banner.subtitle;
    document.getElementById('linkField').value = banner.link || '';
    document.getElementById('sortField').value = banner.sort_order;
    document.getElementById('statusField').value = banner.status;
    
    document.getElementById('editNotice').style.display = 'block';
    document.getElementById('slideFile').required = false;
    document.getElementById('uploadStatus').textContent = '📸 Click to change image';
    document.getElementById('bannerModal').classList.add('active');
}

function closeBannerModal() {
    document.getElementById('bannerModal').classList.remove('active');
}

function updatePreview(input) {
    if (input.files[0]) {
        document.getElementById('uploadStatus').textContent = 'Selected: ' + input.files[0].name;
    }
}

async function saveBanner(e) {
    e.preventDefault();
    const btn = document.getElementById('saveBannerBtn');
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⌛ Saving...';

    const formData = new FormData(e.target);
    
    try {
        const res = await fetch('/admin/includes/banner_actions.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            showToast(data.msg, 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.msg, 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    } catch (err) {
        showToast('Server error', 'error');
        btn.disabled = false;
        btn.innerHTML = originalText;
    }
}

async function confirmDelete(btn, id) {
    if (confirm('⚠️ Are you sure you want to PERMANENTLY delete this slide? This action cannot be undone.')) {
        await deleteBanner(btn, id);
    }
}

async function deleteBanner(btn, id) {
    const card = document.getElementById('banner-' + id);
    if (!card) return;

    // Visual feedback on the button
    const deleteBtn = btn;
    
    // Visual feedback on the button
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '⌛...';
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);

    try {
        const res = await fetch('/admin/includes/banner_actions.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            showToast(data.msg, 'success');
            // Advanced removal animation
            card.style.transform = 'scale(0.9) translateY(20px)';
            card.style.opacity = '0';
            card.style.filter = 'grayscale(1)';
            setTimeout(() => card.remove(), 400);
        } else {
            showToast(data.msg, 'error');
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = originalText;
        }
    } catch (err) {
        showToast('Connection error', 'error');
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalText;
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
