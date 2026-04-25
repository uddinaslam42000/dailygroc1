<?php
require_once __DIR__ . '/includes/config.php';

$slug = $_GET['slug'] ?? '';
$search = $_GET['search'] ?? '';

if ($search) {
    $pageTitle = 'Search Results: ' . $search;
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM dg_products p LEFT JOIN dg_categories c ON p.category_id = c.id WHERE p.status = 'active' AND p.in_stock = 1 AND (p.name LIKE ? OR c.name LIKE ?) ORDER BY p.name");
    $stmt->execute(["%$search%", "%$search%"]);
    $products = $stmt->fetchAll();
    $category = ['name' => 'Search Results']; // Dummy for header
} elseif ($slug) {
    // Fetch category (Ensure it is active)
    $stmt = $pdo->prepare("SELECT * FROM dg_categories WHERE slug = ? AND status = 'active'");
    $stmt->execute([$slug]);
    $category = $stmt->fetch();
    if (!$category) { header('Location: ' . BASE_URL); exit; }
    $pageTitle = $category['name'];

    // Fetch products
    $stmt = $pdo->prepare("SELECT * FROM dg_products WHERE category_id = ? AND in_stock = 1 AND status = 'active' ORDER BY name");
    $stmt->execute([$category['id']]);
    $products = $stmt->fetchAll();
} else {
    header('Location: ' . BASE_URL);
    exit;
}

$wishlistIds = getWishlistIds($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* Hide the default global navbar and footer pieces on this specific app-like view */
.navbar, .site-footer, .breadcrumbs, .bottom-info-bar, .page-header { display: none !important; }
body { padding-bottom: 80px; background-color: #fff; }


.cat-product-card {
    background: #fff;
    border: 1px solid #f0f0f0;
    border-radius: 20px;
    overflow: hidden;
    position: relative;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.cat-product-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.06); }

.cpc-image-wrapper {
    width: 100%;
    aspect-ratio: 1/1;
    background: transparent;
    padding: 0; /* Zero Padding for full immersion */
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.cpc-image-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: contain; /* Professional full image view */
    background: #ffffff;
}

.cpc-placeholder { font-size: 3rem; opacity: 0.2; }

.cpc-add-btn {
    position: absolute;
    bottom: 12px;
    right: 12px;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    z-index: 5;
    transition: transform 0.2s ease;
}

.cpc-add-btn:hover { transform: scale(1.1); background: var(--primary-dark); }

.cpc-info { padding: 12px; }

.cpc-weight {
    font-size: 0.8rem;
    color: #6b7280;
    margin-bottom: 4px;
    font-weight: 500;
}

.cpc-name {
    font-size: 0.95rem;
    font-weight: 700;
    color: #111827;
    margin: 0 0 10px 0;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    height: 2.5em; /* Keep layout consistent */
}

.cpc-price-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
}

.cpc-price {
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--primary);
}

.cpc-mrp {
    font-size: 0.8rem;
    color: #9ca3af;
    text-decoration: line-through;
    font-weight: 500;
}

.discount-tag {
    position: absolute;
    top: 10px;
    left: 10px;
    background: var(--primary);
    color: #fff !important;
    font-size: 0.65rem;
    font-weight: 800;
    padding: 4px 8px;
    border-radius: 8px;
    z-index: 2;
}

.minimal-product-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    padding: 16px 4px;
}

.btn-add-primary:hover { background: var(--primary); color: #fff; }

@media (max-width: 1024px) {
    .minimal-product-grid {
        grid-template-columns: repeat(3, 1fr); /* 3 columns for Tablets */
    }
}

@media (max-width: 768px) {
    .minimal-product-grid {
        grid-template-columns: repeat(2, 1fr); /* 2 columns for Mobile */
        gap: 12px;
    }
}
</style>

<!-- Custom Mobile App Header -->
<div class="app-header">
    <button class="back-btn-app" onclick="history.back()">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
    </button>
    <h1 class="app-title"><?= htmlspecialchars($category['name']) ?></h1>
    <a href="<?= BASE_URL ?>cart.php" class="app-cart-icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
        <?php if (getCartCount() > 0): ?>
            <span class="app-cart-badge"><?= getCartCount() ?></span>
        <?php endif; ?>
    </a>
</div>

<!-- Search & Filters -->
<div class="app-filters-wrapper">
    <div class="app-search-bar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <input type="text" placeholder="Search in <?= htmlspecialchars($category['name']) ?>..." onkeypress="if(event.key === 'Enter') location.href = '<?= BASE_URL ?>category.php?search=' + encodeURIComponent(this.value)">
    </div>
    <div class="app-filter-pills">
        <button class="filter-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg> 
            Sort 
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </button>
        <button class="filter-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg> 
            Filter 
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
        </button>
    </div>
</div>

<section class="section" style="padding: 10px 16px;">
    <?php if (empty($products)): ?>
        <div class="cart-empty">
            <div class="empty-icon">📦</div>
            <h2>No products yet</h2>
            <p>Products in this category are coming soon!</p>
            <a href="<?= BASE_URL ?>" class="btn btn-primary">Back to Home</a>
        </div>
    <?php else: ?>
        <div class="minimal-product-grid">
            <?php foreach ($products as $i => $p): 
                $price = floatval($p['price']);
            ?>
            <div class="cat-product-card anim-up" style="animation-delay: <?= $i * 0.04 ?>s">
                <a href="<?= BASE_URL ?>product.php?id=<?= $p['id'] ?>" style="display:block; text-decoration:none;">
                    <div class="cpc-image-wrapper">
                        <?php if ($p['mrp'] > $price): 
                            $discount = round((($p['mrp'] - $price) / $p['mrp']) * 100);
                        ?>
                            <div class="discount-tag"><?= $discount ?>% OFF</div>
                        <?php endif; ?>

                        <?php if ($p['image']): ?>
                            <img src="<?= (strpos(trim($p['image']), 'http') === 0) ? trim($p['image']) : BASE_URL . ltrim($p['image'], '/') ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                        <?php else: ?>
                            <div class="cpc-placeholder">🛒</div>
                        <?php endif; ?>
                        
                        <button class="wishlist-btn <?= in_array($p['id'], $wishlistIds) ? 'active' : '' ?>" onclick="toggleWishlist(event, <?= $p['id'] ?>)">
                            <i class="<?= in_array($p['id'], $wishlistIds) ? 'fas' : 'far' ?> fa-heart"></i>
                        </button>

                        <button class="cpc-add-btn" onclick="event.preventDefault(); shareProduct(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>')" title="Share">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path><polyline points="16 6 12 2 8 6"></polyline><line x1="12" y1="2" x2="12" y2="15"></line></svg>
                        </button>
                    </div>
                    
                    <div class="cpc-info">
                        <div class="cpc-weight"><?= htmlspecialchars($p['unit_value'] ?? '1') ?> <?= htmlspecialchars($p['unit'] ?? 'pc') ?></div>
                        <h3 class="cpc-name"><?= htmlspecialchars($p['name']) ?></h3>
                        <div class="cpc-price-row" style="margin-bottom:12px;">
                            <span class="cpc-price">₹<?= number_format($price) ?></span>
                            <?php if ($p['mrp'] > $price): ?>
                                <span class="cpc-mrp">₹<?= number_format($p['mrp']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div id="qty-wrapper-<?= $p['id'] ?>">
                            <?php $qty = $_SESSION['cart'][$p['id']]['quantity'] ?? 0; ?>
                            <?php if ($qty > 0): ?>
                                <div class="qty-control">
                                    <button onclick="event.preventDefault(); updateQty(<?= $p['id'] ?>, -1)">−</button>
                                    <span class="qty-num"><?= $qty ?></span>
                                    <button onclick="event.preventDefault(); updateQty(<?= $p['id'] ?>, 1)">+</button>
                                </div>
                            <?php else: ?>
                                <button class="btn-quick-add" onclick="event.preventDefault(); updateQty(<?= $p['id'] ?>, 1)">+</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
