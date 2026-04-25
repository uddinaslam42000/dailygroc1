<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/config.php';

// Fetch categories
$all_categories = $pdo->query("SELECT * FROM dg_categories WHERE status = 'active' ORDER BY sort_order")->fetchAll();

// Fetch top 24 categories for homepage (multiples of 6 work best for 6-column grid)
$categories = $pdo->query("SELECT * FROM dg_categories WHERE status = 'active' ORDER BY sort_order LIMIT 24")->fetchAll();

// Fetch top selling products (limited to 10 for Popular section)
$featured = $pdo->query("SELECT p.*, c.name as category_name, (SELECT SUM(quantity) FROM dg_order_items WHERE product_id = p.id) as total_sold FROM dg_products p LEFT JOIN dg_categories c ON p.category_id = c.id WHERE p.in_stock = 1 AND p.status = 'active' ORDER BY total_sold DESC, p.created_at DESC LIMIT 10")->fetchAll();

// Fetch active banners for slider
$banners = $pdo->query("SELECT * FROM dg_banners WHERE status = 'active' ORDER BY sort_order ASC")->fetchAll();

// Get wishlist if logged in
$wishlistIds = getWishlistIds($pdo);

$stmt = $pdo->query("SELECT setting_key, setting_value FROM dg_settings");
$db_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Fetch Dynamic For You Blocks
$for_you_blocks = [];
if (($db_settings['show_for_you_section'] ?? '1') === '1') {
    $for_you_blocks = $pdo->query("SELECT * FROM dg_for_you_blocks WHERE status = 'active' ORDER BY sort_order ASC, created_at DESC")->fetchAll();
}

// Fetch Homepage Sections Order & Visibility
$home_sections = $pdo->query("SELECT * FROM dg_homepage_sections WHERE is_visible = 1 ORDER BY sort_order ASC")->fetchAll();

// Fetch Active Delivery Offers
$delivery_offers = $pdo->query("SELECT * FROM dg_delivery_offers WHERE status = 'active' ORDER BY id DESC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ====== HERO SLIDER ====== */
.hero-slider-container {
    position: relative;
    max-width: 100%;
    margin: 0;
    width: 100%;
    border-radius: 0;
    overflow: hidden;
    height: auto;
}

@media (max-width: 768px) {
    .hero-slider-container { 
        margin: 0;
        width: 100%;
    }
}

.hero-slider {
    display: flex;
    transition: transform 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
    height: auto;
}

.hero-slide {
    min-width: 100%;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: transparent;
    height: auto;
}

.hero-slide img {
    width: 100%;
    height: auto;
    display: block;
    object-fit: contain;
}

.slide-content {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 0 8%;
    color: white;
}

.slide-content h1 {
    font-size: clamp(1.5rem, 4vw, 3rem);
    font-weight: 800;
    margin-bottom: 8px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.slide-content p {
    font-size: clamp(0.8rem, 1.5vw, 1.1rem);
    margin-bottom: 24px;
    max-width: 500px;
}

.slider-dots {
    position: absolute;
    bottom: 15px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    z-index: 10;
}

.dot { width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.4); cursor: pointer; transition: all 0.3s ease; }
.dot.active { background: white; width: 24px; border-radius: 4px; }

/* ====== DYNAMIC BLOCKS ====== */
.dynamic-blocks-container {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 32px;
    padding: 20px 0 40px;
    scroll-snap-type: x mandatory;
    scrollbar-width: none;
}
.dynamic-blocks-container::-webkit-scrollbar { display: none; }

.for-you-block {
    flex: 0 0 380px;
    scroll-snap-align: start;
    background: #ffffff;
    border-radius: 24px;
    padding: 32px;
    display: flex;
    flex-direction: column;
    gap: 24px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    border: 1px solid rgba(0,0,0,0.05);
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    position: relative;
    overflow: hidden;
}

[data-theme="dark"] .for-you-block {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.1);
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}

.for-you-block:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    border-color: var(--primary);
}

.for-you-block::before {
    content: '';
    position: absolute;
    top: -50px;
    right: -50px;
    width: 150px;
    height: 150px;
    background: var(--primary);
    opacity: 0.05;
    border-radius: 50%;
}

@media (max-width: 768px) { 
    .for-you-block { flex: 0 0 85%; padding: 24px; } 
}

.block-products {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin: 10px 0;
}

.product-thumb {
    aspect-ratio: 1;
    border-radius: 12px;
    background: #f8fafc;
    padding: 8px;
    border: 1px solid rgba(0,0,0,0.03);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

[data-theme="dark"] .product-thumb {
    background: rgba(255,255,255,0.05);
    border-color: rgba(255,255,255,0.05);
}

.product-thumb:hover { 
    transform: scale(1.1); 
    border-color: var(--primary);
    background: white;
}

[data-theme="dark"] .product-thumb:hover { background: #334155; }

.product-thumb img { width: 100%; height: 100%; object-fit: contain; }

.block-info {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.block-info h3 { 
    font-size: 1.5rem; 
    font-weight: 800; 
    margin-bottom: 4px; 
    color: var(--text-main);
}

.block-info p { 
    font-size: 0.95rem; 
    opacity: 0.6; 
    margin-bottom: 20px; 
    line-height: 1.4;
}

.block-cta {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--primary);
    color: white;
    padding: 12px 24px;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.95rem;
    margin-top: auto;
    transition: all 0.3s ease;
    text-decoration: none;
    gap: 8px;
}

.block-cta::after {
    content: '→';
    transition: transform 0.3s ease;
}

.block-cta:hover::after {
    transform: translateX(4px);
}

.block-cta:hover { 
    background: #059669; 
    box-shadow: 0 4px 12px rgba(16,185,129,0.25);
}

.category-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 16px;
    padding: 20px 0 40px;
}

/* Responsive Grid Adjustments */
@media (max-width: 1400px) { .category-grid { grid-template-columns: repeat(5, 1fr); } }
@media (max-width: 1024px) { .category-grid { grid-template-columns: repeat(4, 1fr); } }
@media (max-width: 768px) { .category-grid { grid-template-columns: repeat(3, 1fr); gap: 16px; } }
@media (max-width: 580px) { .category-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } }

.category-card {
    background: #1e293b;
    border-radius: 8px; /* Clean slightly rounded edges */
    padding: 0;
    border: none;
    transition: all 0.4s ease;
    text-decoration: none;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    aspect-ratio: 16/10; /* Perfect full-frame ratio for these kinds of photos */
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.category-card:hover { 
    transform: translateY(-4px); 
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.cat-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.cat-bg img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.category-card:hover .cat-bg img {
    transform: scale(1.05); /* Smooth zoom effect on hover */
}

/* Gradient overlay to ensure text readability over any background */
.cat-bg::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 60%;
    background: linear-gradient(to top, rgba(0,0,0,0.85), transparent);
    z-index: 2;
}

.cat-info {
    position: relative;
    z-index: 3;
    padding: 20px;
    text-align: center;
    width: 100%;
    box-sizing: border-box;
}

.cat-name { 
    font-family: 'Outfit', sans-serif;
    font-size: 1.1rem; 
    font-weight: 800; 
    color: #ffffff !important; 
    margin: 0;
    text-shadow: 0 2px 5px rgba(0,0,0,0.6);
    line-height: 1.2;
}

@media (max-width: 768px) {
    .cat-name { font-size: 0.95rem; }
    .cat-info { padding: 12px 8px; }
}

.cat-desc {
    display: none; /* Hide descriptions to match the clean full-frame reference design */
}

.section {
    padding: 32px 24px;
    width: 100%;
    margin: 0 auto;
    box-sizing: border-box;
}

@media (max-width: 480px) {
    .section { padding: 20px 16px; }
}

#new_arrivals {
    padding: 40px 24px;
    margin: 32px 0;
    border-radius: 0;
    background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
}

@media (max-width: 768px) {
    #new_arrivals { margin: 20px 0; padding: 30px 16px; }
}
</style>

<!-- Hero Slider (Static at top) -->
<div class="hero-slider-container anim-up">
    <div class="hero-slider" id="mainSlider">
        <?php foreach ($banners as $index => $b): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>">
            <img src="<?= (strpos(trim($b['image']), 'http') === 0) ? trim($b['image']) : BASE_URL . ltrim($b['image'], '/') ?>" alt="<?= htmlspecialchars($b['title']) ?>">
            <?php if ($b['title'] || $b['subtitle']): ?>
            <div class="slide-content">
                <h1><?= htmlspecialchars($b['title']) ?></h1>
                <p><?= htmlspecialchars($b['subtitle']) ?></p>
                <a href="<?= $b['link'] ?: '#categories' ?>" class="hero-cta" style="width: fit-content; margin-top: 10px;">🛒 Start Shopping</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="slider-dots" id="sliderDots">
        <?php foreach ($banners as $index => $b): ?>
        <div class="dot <?= $index === 0 ? 'active' : '' ?>" onclick="goToSlide(<?= $index ?>)"></div>
        <?php endforeach; ?>
    </div>
</div>

<script>
let currentSlide = 0;
function goToSlide(n) {
    const slider = document.getElementById('mainSlider');
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.dot');
    currentSlide = n;
    if (slider) slider.style.transform = `translateX(-${currentSlide * 100}%)`;
    slides.forEach((s, i) => i === currentSlide ? s.classList.add('active') : s.classList.remove('active'));
    dots.forEach((d, i) => i === currentSlide ? d.classList.add('active') : d.classList.remove('active'));
}
if (document.querySelectorAll('.hero-slide').length > 1) {
    setInterval(() => goToSlide((currentSlide + 1) % document.querySelectorAll('.hero-slide').length), 5000);
}
</script>

<?php 
// RENDER DYNAMIC SECTIONS
foreach ($home_sections as $section):
    switch ($section['section_key']):
        
        case 'delivery_offer':
            // RENDER MULTIPLE STORE OFFERS
            if (!empty($delivery_offers)) {
                foreach ($delivery_offers as $offer) {
                    $bg_img = !empty($offer['image']) ? BASE_URL . $offer['image'] : '';
                    $card_style = $bg_img ? "background: url('$bg_img') center/cover no-repeat; margin:0;" : "margin: 0;";
                    ?>
                    <section class="section">
                        <div class="banner-offer-card anim-up" style="<?= $card_style ?>">
                            <div class="banner-content">
                                <span class="banner-label"><?= htmlspecialchars($offer['label'] ?? 'Limited Time Offer') ?></span>
                                <h2 class="banner-title" style="<?= $bg_img ? 'text-shadow: 0 2px 10px rgba(0,0,0,0.5);' : '' ?>"><?= htmlspecialchars($offer['title']) ?></h2>
                                <a href="#categories" class="banner-btn">Claim Now</a>
                            </div>
                            <?php if (!$bg_img): ?>
                            <div class="banner-visual">
                                <svg viewBox="0 0 24 24" fill="white" style="width: 60px; height: 60px;"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>
                            </div>
                            <?php endif; ?>
                        </div>
                    </section>
                    <?php
                }
            } else {
                // Fallback to LEGACY Settings Banner
                $is_active = ($db_settings['banner_offer_status'] ?? 'active') === 'active';
                $expiry = $db_settings['banner_offer_expiry'] ?? '';
                if ($expiry && strtotime($expiry) < time()) $is_active = false;

                if ($is_active): 
                    $bg_img = isset($db_settings['banner_offer_image']) && !empty($db_settings['banner_offer_image']) ? BASE_URL . $db_settings['banner_offer_image'] : '';
                    $card_style = $bg_img ? "background: url('$bg_img') center/cover no-repeat; margin:0;" : "margin: 0;";
                ?>
                <section class="section">
                    <div class="banner-offer-card anim-up" style="<?= $card_style ?>">
                        <div class="banner-content">
                            <span class="banner-label"><?= htmlspecialchars($db_settings['banner_offer_label'] ?? 'Limited Time Offer') ?></span>
                            <h2 class="banner-title" style="<?= $bg_img ? 'text-shadow: 0 2px 10px rgba(0,0,0,0.5);' : '' ?>"><?= htmlspecialchars($db_settings['banner_offer_title'] ?? 'Free Delivery on all orders above ₹500') ?></h2>
                            <a href="#categories" class="banner-btn">Claim Now</a>
                        </div>
                        <?php if (!$bg_img): ?>
                        <div class="banner-visual">
                            <svg viewBox="0 0 24 24" fill="white" style="width: 60px; height: 60px;"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>
                        </div>
                        <?php endif; ?>
                    </div>
                </section>
                <?php endif;
            }
            break;

        case 'categories': ?>
            <section class="section" id="categories">
                <div class="section-header">
                    <h2>Explore Categories</h2>
                    <a href="<?= BASE_URL ?>categories.php" class="see-all">View All →</a>
                </div>
                <div class="category-grid">
                    <?php 
                    $default_descs = [
                        'Fresh Vegetables' => 'Farm-to-table freshness guaranteed.',
                        'Fresh Fruits' => 'Pure and wholesome organic picks.',
                        'Munchies' => 'Crispy, crunchy, and savory snacks.',
                        'Cold Drinks & Juices' => 'Refreshing drinks for every mood.',
                        'Meat & Poultry' => 'Premium cuts, freshly sourced daily.',
                        'Organic Dairy' => 'Farm fresh milk and dairy products.',
                        'Instant & Frozen Food' => 'Quick meals for your busy lifestyle.',
                        'Tea, Coffee & Milk Drinks' => 'Start your day with the best blends.'
                    ];
                    
                    foreach ($categories as $i => $cat): 
                        $description = !empty($cat['description']) ? $cat['description'] : ($default_descs[$cat['name']] ?? 'Quality products curated for you.');
                    ?>
                    <a href="<?= BASE_URL ?>category.php?slug=<?= urlencode($cat['slug']) ?>" class="category-card anim-up">
                        <div class="cat-bg">
                            <?php 
                                // Default high-res generic grocery placeholder if no image exists
                                $fallback_image = "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800";
                                if ($cat['image']) {
                                    $img_src = (strpos(trim($cat['image']), 'http') === 0) ? trim($cat['image']) : (BASE_URL . ltrim($cat['image'], '/'));
                                } else {
                                    $img_src = $fallback_image;
                                }
                            ?>
                            <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($cat['name']) ?>">
                        </div>
                        <div class="cat-info">
                            <h3 class="cat-name"><?= htmlspecialchars($cat['name']) ?></h3>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php break;

        case 'for_you':
            if (!empty($for_you_blocks)): ?>
            <section class="section">
                <div class="section-header"><h2>For You</h2></div>
                <div class="dynamic-blocks-container">
                    <?php foreach ($for_you_blocks as $b): 
                        $stmt = $pdo->prepare("SELECT p.id, p.name, p.image FROM dg_products p JOIN dg_for_you_products fyp ON p.id = fyp.product_id WHERE fyp.block_id = ? LIMIT 12");
                        $stmt->execute([$b['id']]);
                        $b_products = $stmt->fetchAll();
                        if (empty($b_products)) continue;
                    ?>
                        <div class="for-you-block anim-up">
                            <div class="block-info">
                                <h3><?= htmlspecialchars($b['title']) ?></h3>
                                <p><?= htmlspecialchars($b['description']) ?></p>
                                <div class="block-products">
                                    <?php foreach ($b_products as $bp): 
                                        $bp_img = (strpos(trim($bp['image']), 'http') === 0) ? trim($bp['image']) : (BASE_URL . ltrim($bp['image'], '/'));
                                    ?>
                                        <a href="<?= BASE_URL ?>product.php?id=<?= $bp['id'] ?>" class="product-thumb" title="<?= htmlspecialchars($bp['name']) ?>"><img src="<?= $bp_img ?>" alt=""></a>
                                    <?php endforeach; ?>
                                </div>
                                <a href="<?= (strpos($b['btn_link'], '/') === false) ? BASE_URL . 'category.php?slug=' . $b['btn_link'] : $b['btn_link'] ?>" class="block-cta"><?= htmlspecialchars($b['btn_label'] ?: 'Shop Now') ?></a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif;
            break;

        case 'popular':
            if (!empty($featured)): ?>
            <section class="section">
                <div class="section-header">
                    <h2>Popular Right Now 🔥</h2>
                    <a href="<?= BASE_URL ?>category.php?slug=fresh-vegetables" class="see-all">View All →</a>
                </div>
                <div class="product-grid">
                    <?php foreach ($featured as $i => $p): 
                        $mrp = floatval($p['mrp'] ?? 0);
                        $price = floatval($p['price']);
                        $discount = ($mrp > $price) ? round((($mrp - $price) / $mrp) * 100) : 0;
                    ?>
                    <a href="<?= BASE_URL ?>product.php?id=<?= $p['id'] ?>" class="product-card anim-up">
                        <div class="product-img">
                            <button class="wishlist-btn <?= in_array($p['id'], $wishlistIds) ? 'active' : '' ?>" onclick="toggleWishlist(event, <?= $p['id'] ?>)">
                                <i class="<?= in_array($p['id'], $wishlistIds) ? 'fas' : 'far' ?> fa-heart"></i>
                            </button>
                            <?php if ($discount > 0): ?><div class="discount-badge"><?= $discount ?>% OFF</div><?php endif; ?>
                            <img src="<?= (strpos(trim($p['image']), 'http') === 0) ? trim($p['image']) : BASE_URL . ltrim($p['image'], '/') ?>" alt="">
                            <button class="cpc-add-btn" onclick="event.preventDefault(); shareProduct(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>')">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path><polyline points="16 6 12 2 8 6"></polyline><line x1="12" y1="2" x2="12" y2="15"></line></svg>
                            </button>
                        </div>
                        <div class="product-info">
                            <div class="product-brand"><?= htmlspecialchars($p['category_name'] ?? 'Daily Groc') ?></div>
                            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="product-weight-selector"><span><?= $p['unit_value'] ?> <?= $p['unit'] ?></span></div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: auto;">
                                <div class="product-pricing" style="margin-bottom:0;"><div class="product-price">₹<?= number_format($price) ?></div><?php if ($mrp > $price): ?><div class="mrp-price">₹<?= number_format($mrp) ?></div><?php endif; ?></div>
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
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif;
            break;

        case 'new_arrivals':
            $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM dg_products p LEFT JOIN dg_categories c ON p.category_id = c.id WHERE p.status = 'active' AND p.in_stock = 1 ORDER BY p.created_at DESC LIMIT 50");
            $new_arrivals = $stmt->fetchAll();
            if (!empty($new_arrivals)): ?>
            <section class="section" id="new_arrivals">
                <div class="section-header"><h2>✨ New Arrivals</h2><a href="<?= BASE_URL ?>category.php?slug=fresh-vegetables" class="see-all">Explore All →</a></div>
                <div class="product-rail">
                    <?php foreach ($new_arrivals as $p): 
                        $price = floatval($p['price']); $mrp = floatval($p['mrp'] ?? 0);
                        $discount = ($mrp > $price) ? round((($mrp - $price) / $mrp) * 100) : 0;
                    ?>
                    <a href="<?= BASE_URL ?>product.php?id=<?= $p['id'] ?>" class="product-card anim-up">
                        <div class="product-img">
                            <button class="wishlist-btn <?= in_array($p['id'], $wishlistIds) ? 'active' : '' ?>" onclick="toggleWishlist(event, <?= $p['id'] ?>)">
                                <i class="<?= in_array($p['id'], $wishlistIds) ? 'fas' : 'far' ?> fa-heart"></i>
                            </button>
                            <div class="new-badge">New</div>
                            <?php if ($discount > 0): ?><div class="discount-badge"><?= $discount ?>% OFF</div><?php endif; ?><img src="<?= (strpos(trim($p['image']), 'http') === 0) ? trim($p['image']) : BASE_URL . ltrim($p['image'], '/') ?>" alt="">
                        </div>
                        <div class="product-info">
                            <div class="product-brand"><?= htmlspecialchars($p['category_name'] ?? 'New') ?></div>
                            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: auto;">
                                <div class="product-pricing" style="margin-bottom:0;"><div class="product-price">₹<?= number_format($price) ?></div></div>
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
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif;
            break;

        case 'top_brands': ?>
            <section class="section" id="top_brands">
                <div class="section-header"><h2>🏷️ Top Brands & Categories</h2></div>
                <div class="category-grid" style="grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));">
                    <?php foreach ($categories as $cat): ?>
                    <a href="<?= BASE_URL ?>category.php?slug=<?= $cat['slug'] ?>" class="brand-card anim-up">
                        <div class="brand-logo-container"><img src="<?= (strpos(trim($cat['image']), 'http') === 0) ? trim($cat['image']) : BASE_URL . ltrim($cat['image'], '/') ?>" alt=""></div>
                        <div class="brand-name"><?= htmlspecialchars($cat['name']) ?></div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php break;

        case 'vegetables':
            $stmt = $pdo->prepare("SELECT * FROM dg_products WHERE category_id = 1 AND status = 'active' AND in_stock = 1 ORDER BY id DESC LIMIT 8");
            $stmt->execute();
            $veg_products = $stmt->fetchAll();
            if (!empty($veg_products)): ?>
            <section class="section">
                <div class="section-header"><h2>🥦 Fresh Vegetables</h2><a href="<?= BASE_URL ?>category.php?slug=fresh-vegetables" class="see-all">View All →</a></div>
                <div class="product-rail">
                    <?php foreach ($veg_products as $i => $p): 
                        $price = floatval($p['price']); $mrp = floatval($p['mrp'] ?? 0);
                        $discount = ($mrp > $price) ? round((($mrp - $price) / $mrp) * 100) : 0;
                    ?>
                    <a href="<?= BASE_URL ?>product.php?id=<?= $p['id'] ?>" class="product-card anim-up">
                        <div class="product-img"><?php if ($discount > 0): ?><div class="discount-badge"><?= $discount ?>% OFF</div><?php endif; ?><img src="<?= (strpos(trim($p['image']), 'http') === 0) ? trim($p['image']) : BASE_URL . ltrim($p['image'], '/') ?>" alt=""></div>
                        <div class="product-info">
                            <div class="product-brand">Fresh Veggies</div>
                            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="product-weight-selector"><span><?= $p['unit_value'] ?> <?= $p['unit'] ?></span></div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: auto;">
                                <div class="product-pricing" style="margin-bottom:0;"><div class="product-price">₹<?= number_format($price) ?></div><?php if ($mrp > $price): ?><div class="mrp-price">₹<?= number_format($mrp) ?></div><?php endif; ?></div>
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
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif;
            break;

        case 'veggies_extra':
            // Logic for extra veggies
            break;

        case 'fruits':
            $stmt = $pdo->prepare("SELECT * FROM dg_products WHERE category_id = 2 AND status = 'active' AND in_stock = 1 ORDER BY id DESC LIMIT 8");
            $stmt->execute();
            $fruit_products = $stmt->fetchAll();
            if (!empty($fruit_products)): ?>
            <section class="section">
                <div class="section-header"><h2>🍎 Fresh Fruits</h2><a href="<?= BASE_URL ?>category.php?slug=fresh-fruits" class="see-all">View All →</a></div>
                <div class="product-rail">
                    <?php foreach ($fruit_products as $i => $p): 
                        $price = floatval($p['price']); $mrp = floatval($p['mrp'] ?? 0);
                        $discount = ($mrp > $price) ? round((($mrp - $price) / $mrp) * 100) : 0;
                    ?>
                    <a href="<?= BASE_URL ?>product.php?id=<?= $p['id'] ?>" class="product-card anim-up">
                        <div class="product-img"><img src="<?= (strpos(trim($p['image']), 'http') === 0) ? trim($p['image']) : BASE_URL . ltrim($p['image'], '/') ?>" alt=""></div>
                        <div class="product-info">
                            <div class="product-brand">Fresh Fruits</div>
                            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                            <div class="product-weight-selector"><span><?= $p['unit_value'] ?> <?= $p['unit'] ?></span></div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: auto;">
                                <div class="product-pricing" style="margin-bottom:0;"><div class="product-price">₹<?= number_format($price) ?></div></div>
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
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif;
            break;
    endswitch;
endforeach; 
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
