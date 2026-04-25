<?php
require_once __DIR__ . '/../includes/config.php';

// Check Admin Auth (Duplicated from header for early redirection)
if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Location: /admin/login.php');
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
        $sku = $_POST['sku'] ?? 'DG-' . rand(1000, 9999);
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
        $rating = $_POST['rating'] ?? 4.5;

        // Image Handling (Optimized for High Quality - 5MB Limit)
        $imagePath = '';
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

        $stmt = $pdo->prepare("INSERT INTO dg_products 
            (category_id, name, slug, sku, price, mrp, gst_rate, unit, unit_value, image, short_description, description, stock_qty, low_stock_threshold, meta_title, meta_description, is_featured, in_stock, status, rating) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $category_id, $name, $slug, $sku, $price, $mrp, $gst_rate, $unit, $unit_value, $imagePath, $short_desc, $description, $stock_qty, $low_stock, $meta_title, $meta_desc, $is_featured, $in_stock, $status, $rating
        ]);


        if (isset($_POST['save_and_add'])) {
            $msg = "Product added successfully! You can add another one.";
        } else {
            header('Location: /admin/products.php?msg=Product added successfully');
            exit;
        }

    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$pageTitle = 'Add New Product';
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-form-container anim-up">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 style="margin: 0;"><?= $pageTitle ?></h2>
        <a href="/admin/products.php" class="btn btn-outline btn-sm">← Back to List</a>
    </div>

    <?php if ($msg): ?>
        <div class="badge badge-success" style="display: block; padding: 12px; margin-bottom: 20px; text-transform: none; font-size: 0.9rem;"><?= $msg ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="badge badge-danger" style="display: block; padding: 12px; margin-bottom: 20px; text-transform: none; font-size: 0.9rem;"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="addProductForm">
        <div class="form-section">
            <h3>Basic Information</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Product Name*</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Fresh Red Apple" required>
                </div>
                <div class="form-group">
                    <label>SKU (Auto-generated if empty)</label>
                    <input type="text" name="sku" class="form-control" placeholder="e.g. DG-APP-001">
                </div>
                <div class="form-group">
                    <label>Category*</label>
                    <select name="category_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Pack Size / Quantity (e.g. 500, 1, 10)</label>
                    <input type="text" name="unit_value" class="form-control" placeholder="e.g. 500 or 1" value="1">
                </div>
                <div class="form-group">
                    <label>Unit</label>
                    <select name="unit" class="form-control">
                        <option value="kg">kilogram (kg)</option>
                        <option value="gm">gram (gm)</option>
                        <option value="pc">piece (pc)</option>
                        <option value="pack">pack</option>
                        <option value="ltr">liter (ltr)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Pricing & GST</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Price (Selling Price)*</label>
                    <input type="number" name="price" step="0.01" class="form-control" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>MRP (Market Price)</label>
                    <input type="number" name="mrp" step="0.01" class="form-control" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>GST Rate (%)</label>
                    <select name="gst_rate" class="form-control">
                        <option value="0">0% (Nil)</option>
                        <option value="5">5% (Essential)</option>
                        <option value="12">12%</option>
                        <option value="18">18%</option>
                        <option value="28">28%</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Stock & Rating</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Stock Quantity*</label>
                    <input type="number" name="stock_qty" class="form-control" placeholder="0" required>
                </div>
                <div class="form-group">
                    <label>Low Stock Threshold</label>
                    <input type="number" name="low_stock_threshold" class="form-control" value="5">
                </div>
                <div class="form-group">
                    <label>Initial Rating (1-5)</label>
                    <input type="number" name="rating" step="0.1" min="1" max="5" class="form-control" value="4.5">
                </div>
            </div>
        </div>


        <div class="form-section">
            <h3>Product Media</h3>
            <div class="form-group">
                <label>Main Image*</label>
                <div class="image-upload-area" onclick="document.getElementById('imageInp').click()">
                    <span>📸</span>
                    <p>Click to upload product image</p>
                    <input type="file" name="image" id="imageInp" hidden onchange="previewImg(this)" accept="image/*" required>
                </div>
                <div class="image-preview" id="imgPrevZone"></div>
            </div>
        </div>

        <div class="form-section">
            <h3>Description & SEO</h3>
            <div class="form-group">
                <label>Short Description (for list tracking)</label>
                <textarea name="short_description" class="form-control" placeholder="Brief info about product..."></textarea>
            </div>
            <div class="form-group">
                <label>Long Description (Detailed)</label>
                <textarea name="description" class="form-control" style="height: 120px;" placeholder="Full details, benefits, usage..."></textarea>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" class="form-control">
                </div>
                <div class="form-group">
                    <label>Meta Description</label>
                    <input type="text" name="meta_description" class="form-control">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Status & Visibility</h3>
            <div class="form-grid">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active">Active (Visible)</option>
                        <option value="inactive">Inactive (Hidden)</option>
                    </select>
                </div>
                <div class="form-group" style="display: flex; align-items: center; gap: 12px; height: 100%;">
                    <input type="checkbox" name="is_featured" id="featCheck">
                    <label for="featCheck" style="margin: 0;">Featured Product</label>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="save" class="btn btn-primary btn-lg">SAVE PRODUCT</button>
            <button type="submit" name="save_and_add" class="btn btn-outline btn-lg" style="color: var(--primary); border-color: var(--primary);">SAVE & ADD ANOTHER</button>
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
            zone.innerHTML = `
                <div class="preview-box">
                    <img src="${e.target.result}">
                    <button type="button" class="remove-img" onclick="clearInp()">✕</button>
                </div>
            `;
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function clearInp() {
    document.getElementById('imageInp').value = '';
    document.getElementById('imgPrevZone').innerHTML = '';
}

// Client-side validation
document.getElementById('addProductForm').onsubmit = function(e) {
    const price = this.price.value;
    const stock = this.stock_qty.value;
    
    if (parseFloat(price) <= 0) {
        alert("Price must be greater than zero");
        e.preventDefault();
        return;
    }
    if (parseInt(stock) < 0) {
        alert("Stock cannot be negative");
        e.preventDefault();
        return;
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
