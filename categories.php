<?php
$pageTitle = 'Explore Categories';
require_once __DIR__ . '/includes/config.php';

// Fetch all active categories
$categories = $pdo->query("SELECT * FROM dg_categories WHERE status = 'active' ORDER BY sort_order")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<style>
.explore-categories-section {
    padding: 60px 5%;
    background: #f8fafc;
    min-height: 80vh;
}

[data-theme="dark"] .explore-categories-section {
    background: #0f172a;
}

.section-title-v2 {
    font-family: 'Outfit', sans-serif;
    font-size: 2.5rem;
    font-weight: 900;
    text-align: center;
    margin-bottom: 20px;
    color: #1e293b;
}

[data-theme="dark"] .section-title-v2 {
    color: #f1f5f9;
}

.section-subtitle-v2 {
    text-align: center;
    color: #64748b;
    margin-bottom: 50px;
    font-size: 1.1rem;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

.category-full-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
}

@media (max-width: 1200px) { .category-full-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 900px) { .category-full-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 480px) { .category-full-grid { grid-template-columns: 1fr; gap: 20px; } }

.category-card-v2 {
    background: #fff;
    border-radius: 24px;
    overflow: hidden;
    text-decoration: none;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    border: 1px solid rgba(0,0,0,0.02);
    display: flex;
    flex-direction: column;
}

[data-theme="dark"] .category-card-v2 {
    background: #1e293b;
    border-color: rgba(255,255,255,0.05);
}

.category-card-v2:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    border-color: var(--primary);
}

.cat-img-box {
    width: 100%;
    aspect-ratio: 16/10;
    overflow: hidden;
    position: relative;
}

.cat-img-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.category-card-v2:hover .cat-img-box img {
    transform: scale(1.1);
}

.cat-badge-float {
    position: absolute;
    top: 15px;
    right: 15px;
    background: white;
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 800;
    color: var(--primary);
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    z-index: 2;
}

.cat-info-v2 {
    padding: 24px;
    text-align: center;
}

.cat-name-v2 {
    font-family: 'Outfit', sans-serif;
    font-size: 1.4rem;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 8px;
}

[data-theme="dark"] .cat-name-v2 {
    color: #f1f5f9;
}

.cat-desc-v2 {
    font-size: 0.9rem;
    color: #64748b;
    line-height: 1.5;
}

.explore-breadcrumb {
    padding: 20px 5%;
    background: #fff;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.9rem;
    font-weight: 600;
}

[data-theme="dark"] .explore-breadcrumb {
    background: #111827;
    border-color: #1e293b;
}

.explore-breadcrumb a {
    text-decoration: none;
    color: var(--primary);
}

.explore-breadcrumb span {
    color: #94a3b8;
    margin: 0 8px;
}
</style>

<div class="explore-breadcrumb">
    <a href="<?= BASE_URL ?>">Home</a>
    <span>/</span>
    <span style="color: #64748b;">Explore Categories</span>
</div>

<section class="explore-categories-section">
    <div class="container">
        <h1 class="section-title-v2 anim-up">Explore Categories</h1>
        <p class="section-subtitle-v2 anim-up">Discover our wide range of fresh groceries, curated just for you. Quality and freshness in every pick.</p>
        
        <div class="category-full-grid">
            <?php 
            $default_descs = [
                'Fresh Vegetables' => 'Farm-to-table freshness guaranteed. Sourced directly from local farmers.',
                'Fresh Fruits' => 'Pure and wholesome organic picks. Sweet, juicy, and packed with vitamins.',
                'Munchies' => 'Crispy, crunchy, and savory snacks for your mid-day hunger pangs.',
                'Cold Drinks & Juices' => 'Refreshing drinks for every mood. From cold-pressed juices to sodas.',
                'Meat & Poultry' => 'Premium cuts, freshly sourced daily. Hormone-free and high quality.',
                'Organic Dairy' => 'Farm fresh milk and dairy products. Pure, creamy, and nutritious.',
                'Instant & Frozen Food' => 'Quick meals for your busy lifestyle. Ready in minutes, taste like home.',
                'Tea, Coffee & Milk Drinks' => 'Start your day with the best blends of premium tea and coffee.'
            ];
            
            foreach ($categories as $i => $cat): 
                $description = !empty($cat['description']) ? $cat['description'] : ($default_descs[$cat['name']] ?? 'Explore our wide selection of ' . strtolower($cat['name']) . ' products.');
            ?>
            <a href="<?= BASE_URL ?>category.php?slug=<?= urlencode($cat['slug']) ?>" class="category-card-v2 anim-up" style="animation-delay: <?= $i * 0.05 ?>s;">
                <div class="cat-img-box">
                    <?php 
                        $fallback_image = "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=800";
                        if ($cat['image']) {
                            $img_src = (strpos(trim($cat['image']), 'http') === 0) ? trim($cat['image']) : (BASE_URL . ltrim($cat['image'], '/'));
                        } else {
                            $img_src = $fallback_image;
                        }
                    ?>
                    <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($cat['name']) ?>">
                    <div class="cat-badge-float">FRESH</div>
                </div>
                <div class="cat-info-v2">
                    <h3 class="cat-name-v2"><?= htmlspecialchars($cat['name']) ?></h3>
                    <p class="cat-desc-v2"><?= htmlspecialchars($description) ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
