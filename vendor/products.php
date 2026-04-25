<?php
$pageTitle = 'Product Inventory';
require_once __DIR__ . '/includes/header.php';

$vendor_id = $_SESSION['vendor']['id'];
$msg = '';

// Handle CRUD Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'save') {
                $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
                $name = $_POST['name'];
                $cat_id = (int)$_POST['category_id'];
                $price = (float)$_POST['price'];
                $mrp = (float)($_POST['mrp'] ?: $price);
                $unit = $_POST['unit'] ?: 'kg';
                $unit_val = $_POST['unit_value'] ?: '1';
                $sku = $_POST['sku'] ?: '';
                $short_desc = $_POST['short_description'] ?: '';
                $desc = $_POST['description'] ?: '';
                $meta_title = $_POST['meta_title'] ?: $name;
                $stock = (int)$_POST['stock'];
                $status = $_POST['status'] ?? 'active';
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
                
                // Handle primary image upload
                $image_path = $_POST['existing_image'] ?? '';
                $target_dir = "../uploads/products/";
                if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

                if (!empty($_FILES['image']['name'])) {
                    $file_ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
                    $file_name = $slug . '-' . time() . '.' . $file_ext;
                    if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $file_name)) {
                        $image_path = 'uploads/products/' . $file_name;
                    }
                }

                if ($id) {
                    $stmt = $pdo->prepare("UPDATE dg_products SET name = ?, category_id = ?, price = ?, mrp = ?, unit = ?, unit_value = ?, sku = ?, short_description = ?, description = ?, meta_title = ?, stock_qty = ?, image = ?, status = ?, slug = ? WHERE id = ? AND vendor_id = ?");
                    $stmt->execute([$name, $cat_id, $price, $mrp, $unit, $unit_val, $sku, $short_desc, $desc, $meta_title, $stock, $image_path, $status, $slug, $id, $vendor_id]);
                    $product_id = $id;
                    $msg = "Product updated successfully!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO dg_products (name, category_id, vendor_id, price, mrp, unit, unit_value, sku, short_description, description, meta_title, stock_qty, image, status, slug) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $cat_id, $vendor_id, $price, $mrp, $unit, $unit_val, $sku, $short_desc, $desc, $meta_title, $stock, $image_path, $status, $slug]);
                    $product_id = $pdo->lastInsertId();
                    $msg = "New product added!";
                }

                // Handle Gallery Images (Multiple)
                if (!empty($_FILES['gallery']['name'][0])) {
                    foreach($_FILES['gallery']['tmp_name'] as $key => $tmp_name) {
                        $g_name = $_FILES['gallery']['name'][$key];
                        $g_ext = pathinfo($g_name, PATHINFO_EXTENSION);
                        $g_file_name = "gal-" . $product_id . "-" . $key . "-" . time() . "." . $g_ext;
                        if (move_uploaded_file($tmp_name, $target_dir . $g_file_name)) {
                            $g_path = 'uploads/products/' . $g_file_name;
                            $pdo->prepare("INSERT INTO dg_product_images (product_id, image_path) VALUES (?, ?)")->execute([$product_id, $g_path]);
                        }
                    }
                }
            } elseif ($_POST['action'] === 'delete') {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("DELETE FROM dg_products WHERE id = ? AND vendor_id = ?");
                $stmt->execute([$id, $vendor_id]);
                $msg = "Product deleted.";
            } elseif ($_POST['action'] === 'delete_gallery') {
                $img_id = (int)$_POST['img_id'];
                $pdo->prepare("DELETE FROM dg_product_images WHERE id = ?")->execute([$img_id]);
                echo json_encode(['status' => 'success']);
                exit;
            }
        } catch (Exception $e) {
            $msg = "Error: " . $e->getMessage();
        }
    }
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM dg_categories ORDER BY name ASC")->fetchAll();

// Pagination & Search
$search = $_GET['search'] ?? '';
$page = (int)($_GET['p'] ?? 1);
$perPage = 10;
$offset = ($page - 1) * $perPage;

$query = "SELECT p.*, c.name as category_name FROM dg_products p LEFT JOIN dg_categories c ON p.category_id = c.id WHERE p.vendor_id = ?";
$params = [$vendor_id];

if ($search) {
    $query .= " AND p.name LIKE ?";
    $params[] = "%$search%";
}

$stmt_count = $pdo->prepare($query);
$stmt_count->execute($params);
$totalItems = $stmt_count->rowCount();
$totalPages = ceil($totalItems / $perPage);

$query .= " ORDER BY p.id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<?php if($msg): ?>
<div class="anim-down" style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 15px; border-radius: 12px; border: 1px solid rgba(16,185,129,0.2); margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
    <i class="fas fa-check-circle"></i> <?= $msg ?>
</div>
<?php endif; ?>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 20px;">
        <h3 style="font-weight: 800; font-size: 1.6rem; letter-spacing: -0.5px;">Inventory Control</h3>
        <div style="display: flex; gap: 15px; flex-grow: 1; justify-content: flex-end; align-items: center;">
            <form action="" method="GET" style="position: relative; max-width: 350px; width: 100%;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search product name..." style="width: 100%; padding: 14px 15px 14px 45px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 15px; color: #fff; outline: none; font-size: 0.9rem;">
                <i class="fas fa-search" style="position: absolute; left: 18px; top: 16px; color: #64748b;"></i>
            </form>
            <button onclick="openProductModal()" class="btn btn-primary" style="padding: 0 25px; height: 50px; border-radius: 15px; font-weight: 700; box-shadow: 0 8px 20px rgba(52, 152, 219, 0.25);">
                <i class="fas fa-plus-circle"></i> ADD PRODUCT
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <th style="padding: 20px; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Product Info</th>
                    <th style="padding: 20px; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Category</th>
                    <th style="padding: 20px; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Price Architecture</th>
                    <th style="padding: 20px; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Availability</th>
                    <th style="padding: 20px; color: #64748b; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($products)): ?>
                    <tr><td colspan="5" style="text-align: center; padding: 60px; color: #64748b; font-size: 1.1rem;">No products in your catalog yet.</td></tr>
                <?php else: foreach($products as $p): 
                    $isLowStock = ($p['stock_qty'] <= 5);
                ?>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.03); transition: 0.2s;">
                    <td style="padding: 20px;">
                        <div style="display: flex; align-items: center; gap: 20px;">
                            <div style="width: 65px; height: 65px; border-radius: 12px; background: #0f172a; overflow: hidden; border: 1px solid rgba(255,255,255,0.05); flex-shrink: 0;">
                                <img src="<?= $p['image'] ? '../' . $p['image'] : 'https://placehold.co/100x100?text=No+Img' ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            </div>
                            <div>
                                <div style="font-weight: 700; color: #fff; margin-bottom: 4px; font-size: 1rem;"><?= htmlspecialchars($p['name'] ?? '') ?></div>
                                <div style="font-size: 0.75rem; color: #64748b; display: flex; gap: 10px;">
                                    <span><?= htmlspecialchars($p['unit_value'] ?? '') ?> <?= htmlspecialchars($p['unit'] ?? '') ?></span>
                                    <span>•</span>
                                    <span>SKU: <?= htmlspecialchars($p['sku'] ?: 'N/A') ?></span>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 20px;">
                        <span style="color: #3498db; font-size: 0.8rem; font-weight: 700; background: rgba(52,152,219,0.08); padding: 5px 12px; border-radius: 8px; border: 1px solid rgba(52,152,219,0.15);">
                            <?= htmlspecialchars($p['category_name'] ?: 'Uncategorized') ?>
                        </span>
                    </td>
                    <td style="padding: 20px;">
                        <div style="font-weight: 800; color: #fff; font-size: 1.1rem;">₹<?= number_format($p['price'], 2) ?></div>
                        <div style="font-size: 0.7rem; color: #64748b; text-decoration: line-through;">MRP: ₹<?= number_format($p['mrp'], 2) ?></div>
                    </td>
                    <td style="padding: 20px;">
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <span style="font-weight: 800; color: <?= $isLowStock ? '#ef4444' : '#10b981' ?>; font-size: 0.95rem;"><?= $p['stock_qty'] ?> in stock</span>
                            <?php if($isLowStock): ?>
                            <span style="font-size: 0.6rem; color: #ef4444; font-weight: 900; background: rgba(239,68,68,0.1); padding: 3px 8px; border-radius: 6px; width: fit-content; border: 1px solid rgba(239,68,68,0.2);">LOW QUANTITY</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td style="padding: 20px;">
                        <div style="display: flex; gap: 12px;">
                            <button onclick='editProduct(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="btn" style="width: 38px; height: 38px; padding: 0; justify-content: center; background: rgba(16,185,129,0.1); color: #10b981; border: 1px solid rgba(16,185,129,0.2);"><i class="fas fa-edit"></i></button>
                            <form action="" method="POST" onsubmit="return confirm('Delete this product permanently?');" style="display: inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn" style="width: 38px; height: 38px; padding: 0; justify-content: center; background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2);"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="display: flex; justify-content: center; gap: 10px; margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.05);">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="?p=<?= $i ?>&search=<?= urlencode($search) ?>" class="btn" style="min-width: 45px; height: 45px; justify-content: center; background: <?= $i == $page ? 'var(--primary)' : '#0f172a' ?>; color: #fff; border: 1px solid <?= $i == $page ? 'var(--primary)' : 'rgba(255,255,255,0.1)' ?>; font-weight: 700; border-radius: 12px;"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Add/Edit Product Modal -->
<div id="productModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.9); z-index: 1100; align-items: start; justify-content: center; overflow-y: auto; padding: 40px 20px; backdrop-filter: blur(15px);">
    <div class="card anim-up" style="width: 100%; max-width: 750px; background: #1e293b; border: 1px solid rgba(255,255,255,0.08); padding: 40px; box-shadow: 0 25px 50px rgba(0,0,0,0.5);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px;">
            <h3 id="modalTitle" style="font-weight: 800; font-size: 1.8rem; letter-spacing: -1px;">Catalog Management</h3>
            <button onclick="closeProductModal()" style="background: rgba(255,255,255,0.05); border: none; color: #94a3b8; cursor: pointer; width: 45px; height: 45px; border-radius: 50%; font-size: 1.2rem; transition: 0.3s;" onmouseover="this.style.background='rgba(239,68,68,0.1)'; this.style.color='#ef4444'"><i class="fas fa-times"></i></button>
        </div>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="formProductId">
            <input type="hidden" name="existing_image" id="formExistingImage">

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Product Descriptor</label>
                    <input type="text" name="name" id="formName" required placeholder="Ex: Organic Alphonso Mango" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none; font-size: 1rem;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Reference SKU</label>
                    <input type="text" name="sku" id="formSku" placeholder="PRD-0001" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Class/Category</label>
                    <select name="category_id" id="formCategory" required style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none; appearance: none;">
                        <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Unit of Measure</label>
                    <select name="unit" id="formUnit" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                        <option value="kg">Kilograms (kg)</option>
                        <option value="g">Grams (g)</option>
                        <option value="ml">Milliliters (ml)</option>
                        <option value="l">Liters (l)</option>
                        <option value="pcs">Pieces (pcs)</option>
                        <option value="pack">Pack</option>
                        <option value="case">Case</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Value per Unit</label>
                    <input type="text" name="unit_value" id="formUnitValue" placeholder="1 or 500" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px;">
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Sale Price (₹)</label>
                    <input type="number" step="0.01" name="price" id="formPrice" required placeholder="0.00" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #10b981; outline: none; font-weight: 800;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Original MRP (₹)</label>
                    <input type="number" step="0.01" name="mrp" id="formMrp" placeholder="0.00" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #ef4444; outline: none;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Stock Units</label>
                    <input type="number" name="stock" id="formStock" required placeholder="0" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                </div>
            </div>

            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Short Teaser Description</label>
                <input type="text" name="short_description" id="formShortDescription" placeholder="Brief 1-line highlight..." style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
            </div>

            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Extended Product Details</label>
                <textarea name="description" id="formDescription" rows="4" placeholder="Describe the product, benefits, usage instructions..." style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none; resize: none; line-height: 1.6;"></textarea>
            </div>

            <div style="margin-bottom: 25px;">
                <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">SEO Page Title</label>
                <input type="text" name="meta_title" id="formMetaTitle" placeholder="Browser tab title..." style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                <div class="field-box">
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Hero Identity (Primary Image)</label>
                    <div style="display: flex; gap: 15px; align-items: center; background: #0f172a; padding: 10px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.05);">
                        <div id="imagePreviewBox" style="width: 50px; height: 50px; border-radius: 10px; background: #1e293b; border: 1px dashed rgba(255,255,255,0.1); overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-camera" style="color: #4b5563;"></i>
                        </div>
                        <input type="file" name="image" onchange="previewHero(this)" accept="image/*" style="opacity: 0; position: absolute; width: 50px; cursor: pointer;">
                        <span style="font-size: 0.75rem; color: #64748b; pointer-events: none;"><i class="fas fa-cloud-upload-alt"></i> Click to change Hero Image</span>
                    </div>
                </div>
                <div class="field-box">
                    <label style="display: block; margin-bottom: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Product Analytics Status</label>
                    <select name="status" id="formStatus" style="width: 100%; padding: 15px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; color: #fff; outline: none;">
                        <option value="active">ACTIVE IN MARKET</option>
                        <option value="inactive">UNLISTED / DARK</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 40px;">
                <label style="display: block; margin-bottom: 12px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;">Media Gallery (Multiple Uploads)</label>
                <div style="background: rgba(255,255,255,0.02); border: 2px dashed rgba(255,255,255,0.1); border-radius: 20px; padding: 30px; text-align: center; position: relative;">
                    <input type="file" name="gallery[]" multiple onchange="previewGallery(this)" accept="image/*" style="position: absolute; inset: 0; opacity: 0; cursor: pointer; z-index: 2;">
                    <div id="galleryContainer" style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: center;">
                        <div style="color: #64748b; font-size: 0.9rem;">
                            <i class="fas fa-images" style="font-size: 2.5rem; display: block; margin-bottom: 10px; opacity: 0.5;"></i>
                            Drag & Drop additional images or click to browse
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; height: 60px; font-weight: 800; font-size: 1.2rem; border-radius: 18px; letter-spacing: 0.5px; box-shadow: 0 15px 30px rgba(52, 152, 219, 0.3);">
                SYNCHRONIZE TO MARKETPLACE
            </button>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('productModal');
    
    function openProductModal() {
        document.getElementById('modalTitle').innerText = 'Bootstrap New Product';
        document.getElementById('formProductId').value = '';
        document.getElementById('formName').value = '';
        document.getElementById('formPrice').value = '';
        document.getElementById('formMrp').value = '';
        document.getElementById('formSku').value = '';
        document.getElementById('formUnitValue').value = '1';
        document.getElementById('formShortDescription').value = '';
        document.getElementById('formDescription').value = '';
        document.getElementById('formMetaTitle').value = '';
        document.getElementById('formStock').value = '';
        document.getElementById('formStatus').value = 'active';
        document.getElementById('formExistingImage').value = '';
        document.getElementById('imagePreviewBox').innerHTML = '<i class="fas fa-camera" style="color: #4b5563;"></i>';
        document.getElementById('galleryContainer').innerHTML = '<div style="color: #64748b; font-size: 0.9rem;"><i class="fas fa-images" style="font-size: 2.5rem; display: block; margin-bottom: 10px; opacity: 0.5;"></i>Drag & Drop additional images or click to browse</div>';
        modal.style.display = 'flex';
    }

    function closeProductModal() {
        modal.style.display = 'none';
        modal.scrollTo(0,0);
    }

    function editProduct(p) {
        document.getElementById('modalTitle').innerText = 'Architect Product: ' + p.name;
        document.getElementById('formProductId').value = p.id;
        document.getElementById('formName').value = p.name;
        document.getElementById('formCategory').value = p.category_id;
        document.getElementById('formPrice').value = p.price;
        document.getElementById('formMrp').value = p.mrp || p.price;
        document.getElementById('formUnit').value = p.unit || 'kg';
        document.getElementById('formUnitValue').value = p.unit_value || '1';
        document.getElementById('formSku').value = p.sku || '';
        document.getElementById('formShortDescription').value = p.short_description || '';
        document.getElementById('formDescription').value = p.description || '';
        document.getElementById('formMetaTitle').value = p.meta_title || '';
        document.getElementById('formStock').value = p.stock_qty;
        document.getElementById('formStatus').value = p.status;
        document.getElementById('formExistingImage').value = p.image;
        
        if (p.image) {
            document.getElementById('imagePreviewBox').innerHTML = `<img src="../${p.image}" style="width:100%; height:100%; object-fit:cover;">`;
        } else {
            document.getElementById('imagePreviewBox').innerHTML = '<i class="fas fa-camera" style="color: #4b5563;"></i>';
        }

        // Fetch Gallery (Real implementation would need an AJAX endpoint)
        fetch(`ajax/get_product_images.php?id=${p.id}`)
            .then(res => res.json())
            .then(images => {
                const container = document.getElementById('galleryContainer');
                container.innerHTML = '';
                if(images.length === 0) {
                   container.innerHTML = '<div style="color: #64748b; font-size: 0.9rem;"><i class="fas fa-images" style="font-size: 2.5rem; display: block; margin-bottom: 10px; opacity: 0.5;"></i>No gallery images found. Upload new ones below.</div>';
                }
                images.forEach(img => {
                    container.innerHTML += `
                        <div style="position:relative; width: 80px; height: 80px; border-radius: 12px; overflow:hidden; border:1px solid rgba(255,255,255,0.1);">
                            <img src="../${img.image_path}" style="width:100%; height:100%; object-fit:cover;">
                            <button type="button" onclick="deleteGallery(${img.id}, this)" style="position:absolute; top:5px; right:5px; background:rgba(239,68,68,0.8); color:#fff; border:none; border-radius:50%; width:20px; height:20px; font-size:10px; cursor:pointer;"><i class="fas fa-times"></i></button>
                        </div>
                    `;
                });
            });

        modal.style.display = 'flex';
    }

    function previewHero(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('imagePreviewBox').innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewGallery(input) {
        const container = document.getElementById('galleryContainer');
        container.innerHTML = '';
        if (input.files) {
            Array.from(input.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.style = "width: 80px; height: 80px; border-radius:12px; overflow:hidden; border:1px solid var(--primary);";
                    div.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
                    container.appendChild(div);
                }
                reader.readAsDataURL(file);
            });
        }
    }

    function deleteGallery(id, btn) {
        if(!confirm('Discard this image?')) return;
        fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=delete_gallery&img_id=${id}`
        }).then(() => btn.parentElement.remove());
    }

    if(window.location.hash === '#add') openProductModal();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
