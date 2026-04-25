<?php
$pageTitle = 'Products Catalog';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_GET['vendor_id'] ?? null;
$where = "";
$params = [];

if ($vendor_id) {
    $where = "WHERE p.vendor_id = ?";
    $params = [$vendor_id];
    
    // Fetch Vendor Name
    $v_stmt = $pdo->prepare("SELECT shop_name FROM dg_vendors WHERE id = ?");
    $v_stmt->execute([$vendor_id]);
    $vendor_filter_name = $v_stmt->fetchColumn() ?: "Unknown Merchant";
}

$products = $pdo->prepare("
    SELECT p.*, c.name as category_name, v.shop_name as vendor_name 
    FROM dg_products p 
    LEFT JOIN dg_categories c ON p.category_id = c.id 
    LEFT JOIN dg_vendors v ON p.vendor_id = v.id 
    $where
    ORDER BY p.id DESC
");
$products->execute($params);
$products = $products->fetchAll();
?>

<div class="admin-table-container anim-up">
    <?php if ($vendor_id): ?>
    <div style="background: rgba(52, 152, 219, 0.05); padding: 15px 25px; border-radius: 15px; margin-bottom: 25px; border: 1px solid rgba(52, 152, 219, 0.1); display: flex; justify-content: space-between; align-items: center;">
        <div>
            <span style="font-size: 0.7rem; font-weight: 800; color: #3498db; text-transform: uppercase;">Filtered Inventory</span>
            <h4 style="font-weight: 800; color: #fff; margin: 0;"><?= htmlspecialchars($vendor_filter_name) ?> <small style="color: #64748b;">(#<?= $vendor_id ?>)</small></h4>
        </div>
        <a href="products.php" style="color: #ef4444; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; text-decoration: none;"><i class="fas fa-times-circle"></i> Clear Filter</a>
    </div>
    <?php endif; ?>
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
            <div class="header-search">
                <input type="text" id="productSearch" onkeyup="filterProducts()" placeholder="Search products..." class="form-control" style="width: 300px; padding: 10px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
            </div>
        </div>
        <a href="/admin/add_product.php" class="btn btn-primary">+ Add Product</a>
    </div>
    <table class="admin-table" id="productsTable">
        <thead>
            <tr>
                <th>Image</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Vendor</th>
                <th>Price</th>
                <th>Unit</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr id="prod-<?= $p['id'] ?>">
                <td style="width: 80px;">
                    <?php $img = !empty($p['image']) ? ((strpos(trim($p['image']), 'http') === 0) ? trim($p['image']) : BASE_URL . ltrim($p['image'], '/')) : BASE_URL . 'assets/img/placeholder.png'; ?>
                    <img src="<?= $img ?>" alt="P" style="width: 50px; height: 50px; border-radius: 10px; object-fit: cover; border: 1px solid var(--border);">
                </td>
                <td>
                    <strong><?= htmlspecialchars((string)($p['name'] ?? '')) ?></strong><br>
                    <small style="color: #64748b; font-size: 0.75rem;">#<?= $p['id'] ?></small>
                </td>
                <td><span class="badge" style="background:#f1f5f9; color:#475569; border-radius:6px;"><?= htmlspecialchars((string)($p['category_name'] ?? 'Uncategorized')) ?></span></td>
                <td>
                    <span style="font-size: 0.8rem; color: #64748b;"><?= htmlspecialchars((string)($p['vendor_name'] ?? 'Admin')) ?></span>
                </td>
                <td>₹<?= number_format($p['price'], 2) ?></td>
                <td><?= $p['unit'] ?></td>
                <td>
                    <span class="badge badge-<?= ($p['stock_qty'] ?? 0) > 0 ? 'success' : 'danger' ?>">
                        <?= ($p['stock_qty'] ?? 0) > 0 ? 'In Stock ('.$p['stock_qty'].')' : 'Out of Stock' ?>
                    </span>
                </td>
                <td>
                    <div style="display: flex; gap: 8px;">
                        <a href="/product.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline btn-sm" title="View on Site">🌐</a>
                        <a href="/admin/edit_product.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" title="Edit">✏️</a>
                        <button onclick="deleteProduct(<?= $p['id'] ?>)" class="btn btn-outline btn-sm" title="Delete" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.2);">🗑️</button>
                    </div>

                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function filterProducts() {
    let input = document.getElementById('productSearch');
    let filter = input.value.toLowerCase();
    let rows = document.getElementById('productsTable').getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        let name = rows[i].getElementsByTagName('td')[1].innerText.toLowerCase();
        let cat = rows[i].getElementsByTagName('td')[2].innerText.toLowerCase();
        if (name.includes(filter) || cat.includes(filter)) {
            rows[i].style.display = "";
        } else {
            rows[i].style.display = "none";
        }
    }
}

async function deleteProduct(id) {
    if (confirm('Are you sure you want to delete this product?')) {
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);

            // We need a product action file, or we can use a GET request and showToast
            // For now, let's use a standard fetch to the same file or a new action file
            const res = await fetch('/admin/includes/product_actions.php', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            
            if (data.success) {
                showToast(data.msg, 'success');
                document.getElementById('prod-' + id).remove();
            } else {
                showToast(data.msg, 'error');
            }
        } catch (err) {
            showToast('Error deleting product', 'error');
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
