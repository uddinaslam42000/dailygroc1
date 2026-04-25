<?php
require_once __DIR__ . '/../includes/config.php';

// Check Admin Auth (Duplicated from header for early redirection)
if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Location: /admin/login.php');
    exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: /admin/products.php');
    exit;
}

// Fetch Product
$stmt = $pdo->prepare("SELECT * FROM dg_products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /admin/products.php?msg=Product not found');
    exit;
}

// Fetch Active Categories for dropdown
$categories = $pdo->query("SELECT * FROM dg_categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = $_POST['name'] ?? '';
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        $category_id = $_POST['category_id'] ?? 0;
        $sku = $_POST['sku'] ?? $product['sku'];
        $unit = $_POST['unit'] ?? 'kg';
        $unit_value = $_POST['unit_value'] ?? '1';
        $price = $_POST['price'] ?? 0;
        $mrp = $_POST['mrp'] ?? 0;
        $gst_rate = $_POST['gst_rate'] ?? 0;
        $stock_qty = $_POST['stock_qty'] ?? 0;
        $low_stock = $_POST['low_stock_threshold'] ?? 5;
        $description = $_POST['description'] ?? '';
        $short_desc = $_POST['short_description'] ?? '';
        $meta_title = $_POST['meta_title'] ?? $name;
        $meta_desc = $_POST['meta_description'] ?? '';
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $status = $_POST['status'] ?? 'active';
        $in_stock = ($stock_qty > 0) ? 1 : 0;
        $rating = $_POST['rating'] ?? $product['rating'];

        // Image Handling (Optimized for High Quality - 5MB Limit)
        $imagePath = $product['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            if ($_FILES['image']['size'] > 5000000) {
                throw new Exception("Image size exceeds 5MB limit.");
            }
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fileName = $slug . '-' . time() . '.webp'; 
            $uploadDir = __DIR__ . '/../assets/img/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $targetFile = $uploadDir . $fileName;
            
            if (extension_loaded('gd') && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $sourceImage = null;
                if ($ext === 'jpg' || $ext === 'jpeg') $sourceImage = @imagecreatefromjpeg($_FILES['image']['tmp_name']);
                elseif ($ext === 'png') $sourceImage = @imagecreatefrompng($_FILES['image']['tmp_name']);
                elseif ($ext === 'webp') $sourceImage = @imagecreatefromwebp($_FILES['image']['tmp_name']);
                
                if ($sourceImage) {
                    imagewebp($sourceImage, $targetFile, 90); 
                    imagedestroy($sourceImage);
                    $imagePath = '/assets/img/products/' . $fileName;
                } else {
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $slug . '-' . time() . '.' . $ext)) {
                        $imagePath = '/assets/img/products/' . $slug . '-' . time() . '.' . $ext;
                    }
                }
            } else {
                $directFileName = $slug . '-' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $directFileName)) {
                    $imagePath = '/assets/img/products/' . $directFileName;
                } else {
                    throw new Exception("Failed to upload image.");
                }
            }
        }

        $stmt = $pdo->prepare("UPDATE dg_products SET 
            category_id=?, name=?, slug=?, sku=?, price=?, mrp=?, gst_rate=?, unit=?, unit_value=?, image=?, short_description=?, description=?, stock_qty=?, low_stock_threshold=?, meta_title=?, meta_description=?, is_featured=?, in_stock=?, status=?, rating=? 
            WHERE id=?");
        
        $stmt->execute([
            $category_id, $name, $slug, $sku, $price, $mrp, $gst_rate, $unit, $unit_value, $imagePath, $short_desc, $description, $stock_qty, $low_stock, $meta_title, $meta_desc, $is_featured, $in_stock, $status, $rating, $id
        ]);


        header('Location: /admin/products.php?msg=Product updated successfully');
        exit;

    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$pageTitle = 'Edit Product';
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-form-container anim-up">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 style="margin: 0;">✏️ <?= $pageTitle ?></h2>
        <a href="/admin/products.php" class="btn btn-outline btn-sm">← Back to List</a>
    </div>

    <?php if ($error): ?>
        <div class="badge badge-danger" style="display: block; padding: 12px; margin-bottom: 20px; text-transform: none; font-size: 0.9rem;"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-section">
            <h3>Basic Information</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Product Name*</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>SKU</label>
                    <input type="text" name="sku" class="form-control" value="<?= htmlspecialchars($product['sku'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Pack Size / Quantity</label>
                    <input type="text" name="unit_value" class="form-control" value="<?= htmlspecialchars($product['unit_value'] ?? '1') ?>">
                </div>
                <div class="form-group">
                    <label>Category*</label>
                    <select name="category_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= $cat['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="unit" class="form-control">
                        <option value="kg" <?= $product['unit'] == 'kg' ? 'selected' : '' ?>>kilogram (kg)</option>
                        <option value="gm" <?= $product['unit'] == 'gm' ? 'selected' : '' ?>>gram (gm)</option>
                        <option value="pc" <?= $product['unit'] == 'pc' ? 'selected' : '' ?>>piece (pc)</option>
                        <option value="pack" <?= $product['unit'] == 'pack' ? 'selected' : '' ?>>pack</option>
                        <option value="ltr" <?= $product['unit'] == 'ltr' ? 'selected' : '' ?>>liter (ltr)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Pricing, Inventory & Rating</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Price ₹*</label>
                    <input type="number" name="price" step="0.01" class="form-control" value="<?= $product['price'] ?>" required>
                </div>
                <div class="form-group">
                    <label>MRP ₹</label>
                    <input type="number" name="mrp" step="0.01" class="form-control" value="<?= $product['mrp'] ?? 0 ?>">
                </div>
                <div class="form-group">
                    <label>Stock Qty*</label>
                    <input type="number" name="stock_qty" class="form-control" value="<?= $product['stock_qty'] ?? 0 ?>" required>
                </div>
                <div class="form-group">
                    <label>Current Rating (1-5)</label>
                    <input type="number" name="rating" step="0.1" min="1" max="5" class="form-control" value="<?= $product['rating'] ?? 4.5 ?>">
                </div>
            </div>
        </div>


        <div class="form-section">
            <h3>Product Media</h3>
            <div class="form-group">
                <label>Change Image (Leave empty to keep current)</label>
                <div class="image-upload-area" onclick="document.getElementById('imageInp').click()">
                    <span>📸</span>
                    <?php if ($product['image']): ?>
                        <p>Current image exists. Click to change.</p>
                        <img src="<?= $product['image'] ?>" style="width: 100px; margin-top: 10px; border-radius: 8px;">
                    <?php else: ?>
                        <p>Click to upload product image</p>
                    <?php endif; ?>
                    <input type="file" name="image" id="imageInp" hidden onchange="previewImg(this)" accept="image/*">
                </div>
                <div class="image-preview" id="imgPrevZone"></div>
            </div>
        </div>

        <div class="form-section">
            <h3>Description & SEO</h3>
            <div class="form-group">
                <label>Short Description (for list tracking)</label>
                <textarea name="short_description" class="form-control" placeholder="Brief info about product..."><?= htmlspecialchars($product['short_description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Long Description (Detailed)</label>
                <textarea name="description" class="form-control" style="height: 120px;" placeholder="Full details, benefits, usage..."><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" class="form-control" value="<?= htmlspecialchars($product['meta_title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Meta Description</label>
                    <input type="text" name="meta_description" class="form-control" value="<?= htmlspecialchars($product['meta_description'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Status & Visibility</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= $product['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $product['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="form-group" style="display: flex; align-items: center; gap: 12px; height: 100%;">
                    <input type="checkbox" name="is_featured" id="featCheck" <?= $product['is_featured'] ? 'checked' : '' ?>>
                    <label for="featCheck" style="margin: 0;">Featured Product</label>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">UPDATE PRODUCT</button>
            <a href="/admin/products.php" class="btn btn-outline btn-lg">CANCEL</a>
        </div>
    </form>
</div>

<script>
function previewImg(input) {
    const zone = document.getElementById('imgPrevZone');
    zone.innerHTML = '';
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            zone.innerHTML = `<img src="${e.target.result}" style="width: 150px; border-radius: 12px; margin-top: 15px; border: 2px solid var(--primary);">`;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
