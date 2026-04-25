<?php
$pageTitle = 'Categories Management';
require_once __DIR__ . '/includes/header.php';

// Groups Categories: Parents are Sections, Children are Categories
$allCategories = $pdo->query("SELECT * FROM dg_categories ORDER BY sort_order ASC")->fetchAll();

$sections = [];
$orphans = [];

foreach ($allCategories as $cat) {
    if (!$cat['parent_id'] || $cat['parent_id'] == 0) {
        $sections[$cat['id']] = $cat;
        $sections[$cat['id']]['children'] = [];
    }
}

foreach ($allCategories as $cat) {
    if ($cat['parent_id'] > 0) {
        if (isset($sections[$cat['parent_id']])) {
            $sections[$cat['parent_id']]['children'][] = $cat;
        } else {
            $orphans[] = $cat;
        }
    }
}

// Any orphan category without a valid parent is treated as its own section
foreach ($orphans as $orphan) {
    $sections['orphan_'.$orphan['id']] = $orphan;
    $sections['orphan_'.$orphan['id']]['children'] = [];
}
?>

<div class="admin-categories-v2 anim-up">
    <!-- Page Header -->
    <div class="page-header-v2">
        <div class="header-left">
            <h3>📂 Categories Management</h3>
            <p style="color: var(--text-muted); font-size: 0.85rem;">Group your products into logical sections and manage them efficiently.</p>
        </div>
        <div class="header-actions">
            <div class="search-box-v2">
                <i class="fas fa-search"></i>
                <input type="text" id="categorySearch" placeholder="Filter categories..." onkeyup="filterCategories()">
            </div>
            <button class="btn btn-primary" onclick="openAddModal()">+ Add Category</button>
        </div>
    </div>

    <!-- Sections Loop -->
    <div class="sections-container" id="sectionsContainer">
        <?php foreach ($sections as $sid => $section): ?>
        <div class="category-section-card" data-section-name="<?= strtolower($section['name']) ?>">
            <div class="section-header-v2" onclick="toggleSection('section-<?= $sid ?>')">
                <div class="section-title">
                    <span class="section-icon"><?= $section['icon'] ?: '📁' ?></span>
                    <h4><?= htmlspecialchars($section['name']) ?></h4>
                    <span class="badge" style="background: var(--primary-light); color: var(--primary); margin-left: 10px;">
                        <?= count($section['children']) ?> Categories
                    </span>
                </div>
                <div class="section-controls">
                    <button class="btn-icon" onclick="event.stopPropagation(); editCategory(<?= htmlspecialchars(json_encode($section), ENT_QUOTES, 'UTF-8') ?>)" title="Edit Section"><i class="fas fa-edit"></i></button>
                    <i class="fas fa-chevron-down toggle-arrow" id="arrow-section-<?= $sid ?>"></i>
                </div>
            </div>

            <div class="section-content" id="section-<?= $sid ?>">
                <div class="cat-grid-v2">
                    <!-- The Parent/Section as a category itself -->
                    <div class="cat-item-card" onclick="viewProducts(<?= $section['id'] ?>, '<?= addslashes($section['name']) ?>')" data-cat-name="<?= strtolower($section['name']) ?>">
                        <div class="cat-item-icon">
                             <?php if ($section['image']): 
                                $img = (strpos(trim($section['image']), 'http') === 0) ? trim($section['image']) : BASE_URL . ltrim($section['image'], '/');
                             ?>
                                <img src="<?= $img ?>" alt="">
                            <?php else: ?>
                                <?= $section['icon'] ?: '📦' ?>
                            <?php endif; ?>
                        </div>
                        <div class="cat-item-info">
                            <h5>Main: <?= htmlspecialchars($section['name']) ?></h5>
                            <span>Manage <?= htmlspecialchars($section['name']) ?> items</span>
                        </div>
                    </div>

                    <?php foreach ($section['children'] as $child): ?>
                    <div class="cat-item-card" onclick="viewProducts( <?= $child['id'] ?> , '<?= addslashes($child['name']) ?>')" data-cat-name="<?= strtolower($child['name']) ?>">
                        <div class="cat-item-icon">
                            <?php if ($child['image']): 
                                $c_img = (strpos(trim($child['image']), 'http') === 0) ? trim($child['image']) : BASE_URL . ltrim($child['image'], '/');
                            ?>
                                <img src="<?= $c_img ?>" alt="">
                            <?php else: ?>
                                <?= $child['icon'] ?: '📦' ?>
                            <?php endif; ?>
                        </div>
                        <div class="cat-item-info">
                            <h5><?= htmlspecialchars($child['name']) ?></h5>
                            <span style="display:block; max-width:180px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($child['description'] ?: $child['slug']) ?></span>
                        </div>
                        <div class="cat-item-actions" onclick="event.stopPropagation()">
                             <button onclick='editCategory(<?= htmlspecialchars(json_encode($child), ENT_QUOTES, "UTF-8") ?>)' title="Edit"><i class="fas fa-pen"></i></button>
                             <button onclick="confirmDelete(<?= $child['id'] ?>)" title="Delete" style="color: #ef4444;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Product Drill-Down Modal -->
<div id="productDrillModal" class="modal-overlay">
    <div class="modal modal-premium" style="max-width: 900px; width: 95%;">
        <div class="modal-header-v2">
            <div style="display:flex; align-items:center; gap:12px;">
                <span id="drillCatIcon" style="font-size: 1.5rem;">📦</span>
                <h3 id="drillCatTitle">Category Products</h3>
            </div>
            <button class="modal-close-v2" onclick="closeDrillModal()">×</button>
        </div>
        
        <div class="modal-filters-v2">
            <input type="text" id="drillSearch" placeholder="Search in this category..." onkeyup="filterDrillTable()">
            <button class="btn btn-primary" id="drillAddBtn">+ Add New Product</button>
        </div>

        <div class="drill-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="drillBody">
                    <!-- Populated via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Standard Category Modal (Add/Edit) -->
<div id="categoryModal" class="modal-overlay">
    <div class="modal modal-premium" style="max-width: 500px;">
        <h2 id="modalTitle">📂 Add New Category</h2>
        <form id="categoryForm" onsubmit="saveCategory(event)" enctype="multipart/form-data">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="catId" value="">
            
            <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="premium-input-group" style="grid-column: span 2;">
                    <label>Category Name*</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">📝</span>
                        <input type="text" name="name" id="catName" placeholder="e.g. Fresh Veggies" required onkeyup="generateSlug(this.value)">
                    </div>
                </div>

                <div class="premium-input-group">
                    <label>Slug (URL)*</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🔗</span>
                        <input type="text" name="slug" id="catSlug" placeholder="fresh-veggies" required>
                    </div>
                </div>

                <div class="premium-input-group">
                    <label>Parent Section</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">📁</span>
                        <select name="parent_id" id="catParent" style="width: 100%; border: 2px solid #f1f5f9; border-radius: 14px; padding: 12px 12px 12px 40px; font-weight:600;">
                            <option value="0">None (Top Level Section)</option>
                            <?php foreach ($sections as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="premium-input-group">
                    <label>Icon Emoji</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🎨</span>
                        <input type="text" name="icon_emoji" id="catIcon" placeholder="e.g. 🥬">
                    </div>
                </div>

                <div class="premium-input-group">
                    <label>Sort Order</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🔢</span>
                        <input type="number" name="sort_order" id="catSort" value="0">
                    </div>
                </div>

                <div class="premium-input-group" style="grid-column: span 2;">
                    <label>Short Description</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">📝</span>
                        <input type="text" name="description" id="catDesc" placeholder="e.g. Farm-to-table freshness guaranteed.">
                    </div>
                </div>

                <div class="premium-input-group" style="grid-column: span 2;">
                    <label>Icon Photo (Optional)</label>
                    <div class="image-upload-area" style="border: 2px dashed #e2e8f0; border-radius: 14px; padding: 20px; text-align: center; cursor: pointer;" onclick="document.getElementById('catFile').click()">
                        <span id="uploadText" style="color: #64748b; font-weight: 500;">Click to upload icon image</span>
                        <input type="file" name="icon_file" id="catFile" hidden onchange="previewFile(this)">
                    </div>
                </div>

                <div class="premium-input-group" style="grid-column: span 2;">
                    <label>Status</label>
                    <div style="display: flex; gap: 20px;">
                        <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                            <input type="radio" name="status" value="active" id="statusActive" checked> Active
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                            <input type="radio" name="status" value="inactive" id="statusInactive"> Inactive
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-actions-premium" style="margin-top: 25px; display: flex; gap: 12px;">
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" style="flex:1;" id="saveCatBtn">Save Category</button>
            </div>
        </form>
    </div>
</div>

<style>
.admin-categories-v2 { padding: 20px; }
.page-header-v2 { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
.header-actions { display: flex; gap: 15px; }
.search-box-v2 { 
    position: relative; 
    background: white; 
    border: 1px solid #e2e8f0; 
    border-radius: 14px; 
    padding: 0 16px; 
    display: flex; 
    align-items: center; 
    gap: 10px;
}
.search-box-v2 input { border: none; padding: 12px 0; outline: none; width: 250px; font-weight: 600; }
.search-box-v2 i { color: #94a3b8; }

.category-section-card { background: var(--bg-card); border-radius: 20px; border: 1px solid var(--border); margin-bottom: 20px; overflow: hidden; box-shadow: var(--shadow-sm); }
.section-header-v2 { padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; transition: background 0.2s; color: var(--text); }
.section-header-v2:hover { background: var(--bg); }
.section-title { display: flex; align-items: center; gap: 12px; }
.section-icon { font-size: 1.4rem; }
.section-title h4 { font-size: 1.1rem; font-weight: 700; margin: 0; }
.toggle-arrow { transition: transform 0.3s; color: #94a3b8; }
.category-section-card.collapsed .section-content { display: none; }
.category-section-card.collapsed .toggle-arrow { transform: rotate(-90deg); }

.section-content { padding: 24px; border-top: 1px solid var(--border); background: var(--bg); }
.cat-grid-v2 { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
.cat-item-card { 
    background: var(--bg-card); 
    padding: 16px; 
    border-radius: 16px; 
    border: 1px solid var(--border); 
    display: flex; 
    align-items: center; 
    gap: 16px; 
    cursor: pointer; 
    transition: all 0.2s;
    position: relative;
    color: var(--text);
}
.cat-item-card:hover { transform: translateY(-3px); border-color: var(--primary); box-shadow: var(--shadow-md); }
.cat-item-icon { width: 50px; height: 50px; background: var(--bg); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; overflow: hidden; }
.cat-item-icon img { width: 100%; height: 100%; object-fit: contain; }
.cat-item-info h5 { margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--text); }
.cat-item-info span { font-size: 0.75rem; color: var(--text-muted); font-weight: 500; }
.cat-item-actions { position: absolute; top: 12px; right: 12px; display: flex; gap: 6px; opacity: 0; transition: opacity 0.2s; }
.cat-item-card:hover .cat-item-actions { opacity: 1; }
.cat-item-actions button { background: var(--bg); color: var(--text); border: none; width: 28px; height: 28px; border-radius: 8px; font-size: 0.75rem; cursor: pointer; transition: all 0.2s; }
.cat-item-actions button:hover { background: var(--primary); color: white; }

/* Drill-Down Modal Styles */
.modal-header-v2 { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; color: var(--text); }
.modal-close-v2 { font-size: 2rem; background: none; border: none; cursor: pointer; color: var(--text-muted); }
.modal-filters-v2 { display: flex; justify-content: space-between; background: var(--bg); padding: 16px; border-radius: 14px; margin-bottom: 20px; gap: 20px; }
.modal-filters-v2 input { flex: 1; padding: 10px 16px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg-card); color: var(--text); font-weight: 600; outline: none; }
.drill-table-wrapper { max-height: 450px; overflow-y: auto; border: 1px solid var(--border); border-radius: 12px; }

@media (max-width: 768px) {
    .page-header-v2 { flex-direction: column; align-items: flex-start; gap: 20px; }
    .search-box-v2 { width: 100%; }
    .search-box-v2 input { width: 100%; }
    .cat-grid-v2 { grid-template-columns: 1fr; }
}
</style>

<script>
function toggleSection(id) {
    const section = document.getElementById(id).parentElement;
    section.classList.toggle('collapsed');
}

function filterCategories() {
    const query = document.getElementById('categorySearch').value.toLowerCase();
    const cards = document.querySelectorAll('.cat-item-card');
    const sections = document.querySelectorAll('.category-section-card');

    cards.forEach(card => {
        const name = card.getAttribute('data-cat-name');
        if (name.includes(query)) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });

    sections.forEach(sec => {
        const visibleCards = sec.querySelectorAll('.cat-item-card[style="display: flex;"]');
        if (visibleCards.length > 0) {
            sec.style.display = 'block';
        } else {
            sec.style.display = 'none';
        }
    });
}

async function viewProducts(catId, catName) {
    const drillModal = document.getElementById('productDrillModal');
    const drillBody = document.getElementById('drillBody');
    const drillTitle = document.getElementById('drillCatTitle');
    
    drillTitle.textContent = catName;
    drillBody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 40px;">⌛ Loading items...</td></tr>';
    drillModal.classList.add('active');

    try {
        const res = await fetch(`/admin/includes/product_actions.php?action=list_by_cat&cat_id=${catId}`);
        const data = await res.json();
        
        if (data.success && data.products.length > 0) {
            drillBody.innerHTML = data.products.map(p => {
                const pImg = p.image ? (p.image.startsWith('http') ? p.image : BASE_URL + p.image.replace(/^[/]+/, '')) : BASE_URL + 'assets/img/placeholder.png';
                return `
                <tr id="drill-p-${p.id}">
                    <td><img src="${pImg}" style="width:40px;height:40px;border-radius:8px;object-fit:cover;"></td>
                    <td><strong>${p.name}</strong><br><small style="color:#6b7280;">#${p.id}</small></td>
                    <td>₹${p.price}</td>
                    <td><span class="badge" style="background:#f1f5f9; color:#475569;">${p.unit}</span></td>
                    <td><span class="badge" style="background:${p.in_stock == 1 ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)'}; color:${p.in_stock == 1 ? '#10b981' : '#ef4444'};">
                        ${p.in_stock == 1 ? 'In Stock' : 'Out of Stock'}
                    </span></td>
                    <td>
                        <div style="display:flex; gap:8px;">
                            <a href="/admin/edit_product.php?id=${p.id}" class="btn btn-outline btn-sm" title="Edit" style="padding: 6px 10px;">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button onclick="deleteProductDrill(${p.id})" class="btn btn-outline btn-sm" title="Delete" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2); padding: 6px 10px;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `; }).join('');
        } else {
            drillBody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 40px; color: #94a3b8;">No products found in this category.</td></tr>';
        }
        
        document.getElementById('drillAddBtn').onclick = () => location.href = `/admin/add_product.php?cat_id=${catId}`;

    } catch (err) {
        drillBody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#ef4444;">Error loading products.</td></tr>';
    }
}

function closeDrillModal() {
    document.getElementById('productDrillModal').classList.remove('active');
}

function filterDrillTable() {
    const q = document.getElementById('drillSearch').value.toLowerCase();
    const rows = document.getElementById('drillBody').getElementsByTagName('tr');
    for (let r of rows) {
        if (r.innerText.toLowerCase().includes(q)) r.style.display = '';
        else r.style.display = 'none';
    }
}

// Reuse standard cat logic
function openAddModal() {
    document.getElementById('modalTitle').textContent = '📂 Add New Category';
    document.getElementById('formAction').value = 'add';
    document.getElementById('catId').value = '';
    document.getElementById('categoryForm').reset();
    document.getElementById('categoryModal').classList.add('active');
}

function editCategory(cat) {
    document.getElementById('modalTitle').textContent = '✏️ Edit Category';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('catId').value = cat.id;
    document.getElementById('catName').value = cat.name;
    document.getElementById('catSlug').value = cat.slug;
    document.getElementById('catParent').value = cat.parent_id || 0;
    document.getElementById('catIcon').value = cat.icon || '';
    document.getElementById('catSort').value = cat.sort_order || 0;
    document.getElementById('catDesc').value = cat.description || '';
    document.getElementById('categoryModal').classList.add('active');
}

function closeModal() { document.getElementById('categoryModal').classList.remove('active'); }

async function saveCategory(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const btn = document.getElementById('saveCatBtn');
    btn.disabled = true;
    btn.innerHTML = '⌛ Saving...';
    try {
        const res = await fetch('/admin/includes/category_actions.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) { showToast(data.msg, 'success'); setTimeout(() => location.reload(), 800); }
        else { showToast(data.msg, 'error'); btn.disabled = false; btn.innerHTML = 'Save Category'; }
    } catch (err) { showToast('Error saving', 'error'); btn.disabled = false; }
}

async function confirmDelete(id) {
    if (confirm('Delete this category? Ensure it has no products.')) {
        const fd = new FormData(); fd.append('action', 'delete'); fd.append('id', id);
        try {
            const res = await fetch('/admin/includes/category_actions.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) { showToast(data.msg, 'success'); location.reload(); }
            else showToast(data.msg, 'error');
        } catch (err) { showToast('Error deleting', 'error'); }
    }
}

async function deleteProductDrill(id) {
    if (confirm('Delete product?')) {
        const fd = new FormData(); fd.append('action', 'delete'); fd.append('id', id);
        try {
            const res = await fetch('/admin/includes/product_actions.php', { method: 'POST', body: fd });
             const data = await res.json();
             if (data.success) { showToast('Product deleted', 'success'); document.getElementById('drill-p-'+id).remove(); }
        } catch (err) { showToast('Error', 'error'); }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

