<?php
$pageTitle = 'Home Sections — Daily Groc';
require_once __DIR__ . '/includes/header.php';

// Fetch Blocks
$blocks = $pdo->query("SELECT * FROM dg_for_you_blocks ORDER BY sort_order ASC, created_at DESC")->fetchAll();

// Fetch All Categories
$categories = $pdo->query("SELECT id, name FROM dg_categories ORDER BY name ASC")->fetchAll();

// Fetch All Products for the selector (with category_id)
$all_products = $pdo->query("SELECT id, name, image, category_id FROM dg_products ORDER BY name ASC")->fetchAll();

// Get Global Toggle
$stmt = $pdo->query("SELECT setting_value FROM dg_settings WHERE setting_key = 'show_for_you_section'");
$global_on = ($stmt->fetchColumn() ?? '1') === '1';
?>

<div class="admin-content">
    <div class="dashboard-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:32px;">
        <div>
            <h1 style="font-size:1.8rem; font-weight:800; color:var(--text);">Home "For You" Sections</h1>
            <p style="color:var(--text-muted); font-size:0.9rem;">Manage curated product blocks for your homepage.</p>
        </div>
        
        <div style="display:flex; align-items:center; gap:20px;">
            <div style="display:flex; align-items:center; gap:12px; background:var(--bg-card); padding:8px 16px; border-radius:12px; border:1px solid var(--border);">
                <span style="font-weight:700; font-size:0.85rem; color:var(--text);">Global Section:</span>
                <label class="switch">
                    <input type="checkbox" id="globalToggle" <?= $global_on ? 'checked' : '' ?> onchange="toggleGlobal(this.checked)">
                    <span class="slider round"></span>
                </label>
            </div>
            <button class="btn btn-primary" onclick="openBlockModal()">+ Add New Block</button>
        </div>
    </div>

    <!-- Blocks List -->
    <div class="admin-card anim-up" style="background:var(--bg-card); border-radius:15px; border:1px solid var(--border); overflow:hidden;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--bg); border-bottom:1px solid var(--border);">
                    <th style="padding:16px; text-align:left; color:var(--text-muted); font-size:0.85rem;">Block Title</th>
                    <th style="padding:16px; text-align:left; color:var(--text-muted); font-size:0.85rem;">Button Label</th>
                    <th style="padding:16px; text-align:left; color:var(--text-muted); font-size:0.85rem;">Products</th>
                    <th style="padding:16px; text-align:left; color:var(--text-muted); font-size:0.85rem;">Status</th>
                    <th style="padding:16px; text-align:right; color:var(--text-muted); font-size:0.85rem;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($blocks)): ?>
                    <tr><td colspan="5" style="padding:32px; text-align:center; color:var(--text-muted);">No blocks added yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($blocks as $b): 
                    // Count products
                    $p_count = $pdo->prepare("SELECT COUNT(*) FROM dg_for_you_products WHERE block_id = ?");
                    $p_count->execute([$b['id']]);
                    $count = $p_count->fetchColumn();
                ?>
                    <tr style="border-bottom:1px solid var(--border-light); transition:background 0.2s;" onmouseover="this.style.background='var(--primary-light)'" onmouseout="this.style.background='transparent'">
                        <td style="padding:16px;">
                            <span style="display:block; font-weight:700; color:var(--text);"><?= htmlspecialchars($b['title']) ?></span>
                            <span style="display:block; font-size:0.8rem; color:var(--text-muted);"><?= htmlspecialchars($b['description']) ?></span>
                        </td>
                        <td style="padding:16px;"><span class="badge" style="background:var(--bg); color:var(--text);"><?= htmlspecialchars($b['btn_label']) ?></span></td>
                        <td style="padding:16px;"><span style="font-weight:600; color:var(--text);"><?= $count ?> Products</span></td>
                        <td style="padding:16px;">
                            <span class="badge" style="background:<?= $b['status'] === 'active' ? '#10b98122' : 'var(--bg)' ?>; color:<?= $b['status'] === 'active' ? '#10b981' : 'var(--text-muted)' ?>;">
                                <?= ucfirst($b['status']) ?>
                            </span>
                        </td>
                        <td style="padding:16px; text-align:right;">
                            <button onclick='editBlock(<?= json_encode($b) ?>)' class="btn btn-sm" style="background:var(--bg); color:var(--text); border:none; margin-right:8px;"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteBlock(<?= $b['id'] ?>)" class="btn btn-sm" style="background:rgba(239, 68, 68, 0.1); color:#ef4444; border:none;"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="blockModal">
    <div class="modal" style="max-width:800px; width:95%;">
        <button class="modal-close" onclick="closeBlockModal()">✕</button>
        <h2 id="modalTitle">Add New Block</h2>
        <p class="modal-sub">Customise your home page highlight.</p>

        <form id="blockForm" onsubmit="saveBlock(event)">
            <input type="hidden" name="id" id="blockId">
            <input type="hidden" name="action" value="save_block">
            
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-top:24px;">
                <div class="form-group">
                    <label>Block Title (e.g., Breakfast Essentials)</label>
                    <input type="text" name="title" id="block_title" placeholder="Enter title" required>
                </div>
                <div class="form-group">
                    <label>Description (Sub-headline)</label>
                    <input type="text" name="description" id="block_description" placeholder="Start your day right">
                </div>
                <div class="form-group">
                    <label>Button Label (e.g., Shop Breakfast)</label>
                    <input type="text" name="btn_label" id="block_btn_label" placeholder="Shop Now">
                </div>
                <div class="form-group">
                    <label>Button Link (Category slug or URL)</label>
                    <input type="text" name="btn_link" id="block_btn_link" placeholder="breakfast">
                </div>
            </div>

            <div class="form-group" style="margin-top:10px;">
                <label>Select Featured Products</label>
                <div style="border:1px solid var(--border); border-radius:12px; padding:15px; max-height:350px; overflow-y:auto; background:var(--bg);">
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:12px;">
                        <select id="categoryFilter" onchange="filterByCategory(this.value)" style="padding:10px; border-radius:8px; border:1px solid var(--border); background:var(--bg-card); color:var(--text);">
                            <option value="all">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" placeholder="🔍 Search products..." onkeyup="filterProducts(this.value)" style="width:100%; padding:10px; border-radius:8px; border:1px solid var(--border); background:var(--bg-card); color:var(--text);">
                    </div>
                        <?php foreach ($all_products as $p): 
                            $img_src = (strpos($p['image'], 'http') === 0) ? $p['image'] : BASE_URL . $p['image'];
                        ?>
                        <label class="product-item" data-name="<?= strtolower(htmlspecialchars($p['name'])) ?>" data-category-id="<?= $p['category_id'] ?>" style="display:flex; align-items:center; gap:12px; padding:8px; background:var(--bg-card); border-radius:8px; margin-bottom:8px; cursor:pointer; border:1px solid var(--border); color:var(--text);">
                            <input type="checkbox" name="products[]" value="<?= $p['id'] ?>" class="p-check">
                            <img src="<?= $img_src ?>" style="width:40px; height:40px; object-fit:cover; border-radius:6px;">
                            <span style="font-weight:600; font-size:0.9rem;"><?= htmlspecialchars($p['name']) ?></span>
                        </label>
                        <?php endforeach; ?>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:32px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <span style="font-weight:700;">Block Status:</span>
                    <select name="status" id="block_status" style="padding:8px; border-radius:8px; border:1px solid #cbd5e1;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div style="display:flex; gap:16px;">
                    <button type="button" class="btn" style="background:var(--bg); color:var(--text-muted);" onclick="closeBlockModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Block</button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.admin-content { padding: 40px; max-width: 1200px; margin: 0 auto; }
.badge { padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; }
.switch { position: relative; display: inline-block; width: 44px; height: 24px; }
.switch input { opacity: 0; width: 0; height: 0; }
.slider { position: absolute; cursor: pointer; inset: 0; background-color: #cbd5e1; transition: .4s; border-radius: 24px; }
.slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
input:checked + .slider { background-color: #10b981; }
input:checked + .slider:before { transform: translateX(20px); }

/* Modal overlay */
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1000; padding: 20px; }
.modal-overlay.active { display: flex; }
.modal { background: var(--bg-card); border-radius: 24px; padding: 32px; position: relative; max-width: 500px; width: 100%; box-shadow: var(--shadow-lg); border: 1px solid var(--border); animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
@keyframes modalIn { from { transform: scale(0.9) translateY(20px); opacity: 0; } to { transform: scale(1) translateY(0); opacity: 1; } }
.modal-close { position: absolute; top: 24px; right: 24px; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-light); }
.modal h2 { font-size: 1.5rem; font-weight: 800; color: var(--text); margin-bottom: 8px; }
.modal-sub { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 24px; }

[data-theme="dark"] .slider:before { background-color: #1e293b; }
</style>

<script>
function openBlockModal() {
    document.getElementById('modalTitle').textContent = 'Add New Block';
    document.getElementById('blockId').value = '';
    document.getElementById('blockForm').reset();
    document.querySelectorAll('.p-check').forEach(c => c.checked = false);
    document.getElementById('blockModal').classList.add('active');
}

function closeBlockModal() {
    document.getElementById('blockModal').classList.remove('active');
}

let currentCategory = 'all';
let currentSearch = '';

function updateProductVisibility() {
    document.querySelectorAll('.product-item').forEach(item => {
        const name = item.getAttribute('data-name');
        const catId = item.getAttribute('data-category-id');
        
        const matchesSearch = name.includes(currentSearch);
        const matchesCategory = currentCategory === 'all' || catId === currentCategory;
        
        item.style.display = (matchesSearch && matchesCategory) ? 'flex' : 'none';
    });
}

function filterProducts(q) {
    currentSearch = q.toLowerCase();
    updateProductVisibility();
}

function filterByCategory(cat) {
    currentCategory = cat;
    updateProductVisibility();
}

async function saveBlock(e) {
    e.preventDefault();
    const btn = document.getElementById('saveBtn');
    if (btn.disabled) return;
    
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Saving...';
    
    const formData = new FormData(e.target);
    try {
        const res = await fetch(BASE_URL + 'admin/includes/for_you_actions.php', { 
            method: 'POST', 
            body: formData 
        });
        const text = await res.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.error("Server output:", text);
            throw new Error("Invalid server response");
        }
        
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.msg);
            btn.disabled = false;
            btn.innerHTML = 'Save Block';
        }
    } catch (err) {
        console.error(err);
        alert('Connection error or invalid response. Check console.');
        btn.disabled = false;
        btn.innerHTML = 'Save Block';
    }
}

async function editBlock(b) {
    openBlockModal();
    document.getElementById('modalTitle').textContent = 'Edit Block';
    document.getElementById('blockId').value = b.id;
    document.getElementById('block_title').value = b.title;
    document.getElementById('block_description').value = b.description;
    document.getElementById('block_btn_label').value = b.btn_label;
    document.getElementById('block_btn_link').value = b.btn_link;
    document.getElementById('block_status').value = b.status;
    
    // Fetch and check active products
    // We'll just fetch from a new endpoint or pass them in
    const res = await fetch(BASE_URL + 'admin/api/for_you_products.php?id=' + b.id);
    const products = await res.json();
    
    document.querySelectorAll('.p-check').forEach(cb => {
        cb.checked = products.includes(parseInt(cb.value));
    });
}

async function deleteBlock(id) {
    if (!confirm('Are you sure you want to delete this block?')) return;
    const res = await fetch(BASE_URL + 'admin/includes/for_you_actions.php?action=delete_block', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + id
    });
    const data = await res.json();
    if (data.success) location.reload();
}

async function toggleGlobal(val) {
    const res = await fetch(BASE_URL + 'admin/includes/for_you_actions.php?action=toggle_global', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'value=' + (val ? '1' : '0')
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
