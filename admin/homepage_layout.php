<?php
$pageTitle = 'Homepage Sections Layout';
require_once __DIR__ . '/includes/header.php';

// If table doesn't exist, create it via PHP
$pdo->exec("CREATE TABLE IF NOT EXISTS dg_homepage_sections (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    section_key VARCHAR(50) UNIQUE, 
    section_name VARCHAR(100), 
    sort_order INT DEFAULT 0, 
    is_visible TINYINT(1) DEFAULT 1
)");

// Insert default sections if empty
$check = $pdo->query("SELECT COUNT(*) FROM dg_homepage_sections")->fetchColumn();
if ($check == 0) {
    $sections = [
        ['categories', 'Shop by Category', 1],
        ['for_you', 'Home "For You" Blocks', 2],
        ['delivery_offer', 'Delivery Offer Banner', 3],
        ['popular', 'Popular Right Now', 4],
        ['new_arrivals', 'New Arrivals Rail', 5],
        ['top_brands', 'Top Brands Slider', 6],
        ['vegetables', 'Fresh Vegetables Section', 7],
        ['veggies_extra', 'Extra Veggies Section', 8],
        ['fruits', 'Fresh Fruits Section', 9]
    ];
    $stmt = $pdo->prepare("INSERT INTO dg_homepage_sections (section_key, section_name, sort_order) VALUES (?, ?, ?)");
    foreach ($sections as $s) { $stmt->execute($s); }
} else {
    // Check if new specific sections exist
    $existing = $pdo->query("SELECT section_key FROM dg_homepage_sections")->fetchAll(PDO::FETCH_COLUMN);
    $extra = [
        ['new_arrivals', 'New Arrivals Rail', 5],
        ['top_brands', 'Top Brands Slider', 6]
    ];
    $ins = $pdo->prepare("INSERT IGNORE INTO dg_homepage_sections (section_key, section_name, sort_order) VALUES (?, ?, ?)");
    foreach ($extra as $e) {
        if (!in_array($e[0], $existing)) $ins->execute($e);
    }
}

$sections = $pdo->query("SELECT * FROM dg_homepage_sections ORDER BY sort_order ASC")->fetchAll();
?>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()">←</button>
            <h3>Homepage Layout & Sections</h3>
        </div>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Drag to reorder or toggle visibility of homepage content.</p>
    </div>

    <div class="sections-list" id="sortableSections" style="display: flex; flex-direction: column; gap: 12px; margin-top: 24px;">
        <?php foreach ($sections as $s): ?>
        <div class="section-item" data-key="<?= $s['section_key'] ?>" data-id="<?= $s['id'] ?>" style="background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; cursor: grab; transition: all 0.2s ease;">
            <div style="display: flex; align-items: center; gap: 20px;">
                <span style="font-size: 1.2rem; color: #94a3b8;">☰</span>
                <div>
                    <h4 style="margin: 0; font-size: 1rem;"><?= htmlspecialchars($s['section_name']) ?></h4>
                    <code style="font-size: 0.75rem; color: #64748b; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?= $s['section_key'] ?></code>
                </div>
            </div>
            
            <div style="display: flex; align-items: center; gap: 20px;">
                <label class="switch-premium">
                    <input type="checkbox" <?= $s['is_visible'] ? 'checked' : '' ?> onchange="toggleSection(<?= $s['id'] ?>, this.checked)">
                    <span class="slider-p round"></span>
                </label>
                <span class="badge <?= $s['is_visible'] ? 'badge-success' : 'badge-warning' ?>" id="badge-<?= $s['id'] ?>">
                    <?= $s['is_visible'] ? 'Visible' : 'Hidden' ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div style="margin-top: 32px; display: flex; justify-content: flex-end;">
        <button class="btn btn-primary" onclick="saveNewOrder()" id="saveOrderBtn" style="padding: 12px 32px; font-weight: 700;">Save New Order</button>
    </div>
</div>

<style>
.section-item.dragging { opacity: 0.5; transform: scale(0.98); background: #f8fafc; border-style: dashed; }
.switch-premium { position: relative; display: inline-block; width: 44px; height: 24px; }
.switch-premium input { opacity: 0; width: 0; height: 0; }
.slider-p { position: absolute; cursor: pointer; inset: 0; background-color: #e2e8f0; transition: .4s; border-radius: 24px; }
.slider-p:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
input:checked + .slider-p { background-color: var(--primary); }
input:checked + .slider-p:before { transform: translateX(20px); }
</style>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('sortableSections');
    new Sortable(el, {
        animation: 150,
        ghostClass: 'dragging',
        onEnd: () => {
            document.getElementById('saveOrderBtn').innerHTML = '💾 Save New Order';
            document.getElementById('saveOrderBtn').style.background = '#0ea5e9';
        }
    });
});

async function toggleSection(id, isVisible) {
    const badge = document.getElementById('badge-' + id);
    badge.className = 'badge ' + (isVisible ? 'badge-success' : 'badge-warning');
    badge.innerText = isVisible ? 'Visible' : 'Hidden';
    
    const fd = new FormData();
    fd.append('action', 'toggle_visibility');
    fd.append('id', id);
    fd.append('is_visible', isVisible ? 1 : 0);
    
    await fetch(BASE_URL + 'admin/includes/section_actions.php', { method: 'POST', body: fd });
}

async function saveNewOrder() {
    const btn = document.getElementById('saveOrderBtn');
    btn.disabled = true;
    btn.innerHTML = '⌛ Saving...';
    
    const items = document.querySelectorAll('.section-item');
    const orderData = [];
    items.forEach((item, index) => {
        const isVisible = item.querySelector('input[type="checkbox"]').checked ? 1 : 0;
        orderData.push({ key: item.dataset.key, order: index + 1, is_visible: isVisible });
    });
    
    const fd = new FormData();
    fd.append('action', 'update_order');
    // Using simple array notation for easy PHP parsing
    orderData.forEach((d, i) => {
        fd.append(`orders[${i}][key]`, d.key);
        fd.append(`orders[${i}][order]`, d.order);
        fd.append(`orders[${i}][is_visible]`, d.is_visible);
    });
    
    try {
        const res = await fetch(BASE_URL + 'admin/includes/section_actions.php', { method: 'POST', body: fd });
        const data = await res.json();
        if(data.success) {
            btn.innerHTML = '✅ Order Saved!';
            btn.style.background = 'var(--primary)';
            setTimeout(() => {
                location.reload();
            }, 1000);
        }
    } catch(e) {
        alert('Error saving order');
        btn.disabled = false;
        btn.innerHTML = 'Save New Order';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
