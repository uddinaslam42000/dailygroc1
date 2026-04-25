<?php
$pageTitle = 'My Wishlist';
require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . 'auth.php?view=login&redirect=wishlist.php');
    exit;
}

// Fetch wishlist items
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM dg_wishlist w JOIN dg_products p ON w.product_id = p.id LEFT JOIN dg_categories c ON p.category_id = c.id WHERE w.user_id = ? ORDER BY w.created_at DESC");
$stmt->execute([$_SESSION['user']['id']]);
$wishlistItems = $stmt->fetchAll();

$wishlistIds = getWishlistIds($pdo); // For the heart icon state

require_once __DIR__ . '/includes/header.php';
?>

<div class="nav-subheader">
    <div class="container container-dashboard">
        <a href="<?= BASE_URL ?>profile.php" class="back-link">
            <span class="back-icon">←</span>
            <span class="back-text">My Profile</span>
        </a>
    </div>
</div>

<div class="container container-dashboard anim-up">
    <div class="wishlist-header">
        <div>
            <h1 style="font-size: 2rem; margin-bottom: 4px;">❤️ My Wishlist</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Manage your favorite items in one place</p>
        </div>
        <div class="wishlist-count-badge">
            <?= count($wishlistItems) ?> Items
        </div>
    </div>

    <?php if (empty($wishlistItems)): ?>
        <div class="empty-wishlist anim-up" style="background: var(--bg-card); border-radius: 20px; padding: 60px 20px; box-shadow: var(--shadow-sm);">
            <div style="font-size: 4.5rem; margin-bottom: 24px; filter: grayscale(1); opacity: 0.5;">🛍️</div>
            <h3 style="font-size: 1.5rem; margin-bottom: 12px;">Your wishlist is empty</h3>
            <p style="margin-bottom: 32px; max-width: 300px; margin-inline: auto;">Start adding items you love to keep track of them and never miss a deal!</p>
            <a href="<?= BASE_URL ?>" class="btn btn-primary" style="padding: 14px 40px; border-radius: 12px; font-weight: 700;">Explore Products</a>
        </div>
    <?php else: ?>
        <div class="wishlist-list">
            <?php foreach ($wishlistItems as $p): 
                $mrp = floatval($p['mrp'] ?? 0);
                $price = floatval($p['price']);
                $img = $p['image'];
                $imageSrc = (strpos(trim($img), 'http') === 0) ? trim($img) : BASE_URL . ltrim($img, '/') ;
            ?>
            <div class="wishlist-item-horizontal anim-up" id="wishlist-item-<?= $p['id'] ?>">
                <a href="<?= BASE_URL ?>product.php?id=<?= $p['id'] ?>" class="wih-img">
                    <img src="<?= $imageSrc ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                </a>
                <div class="wih-info">
                    <h3 class="wih-name"><?= htmlspecialchars($p['name']) ?></h3>
                    <div class="wih-meta">
                        <span><?= $p['unit_value'] ?> <?= $p['unit'] ?></span>
                        <span class="dot"></span>
                        <span class="wih-price">₹<?= number_format($price) ?></span>
                        <?php if ($mrp > $price): ?>
                            <span style="text-decoration: line-through; font-size: 0.75rem; opacity: 0.6;">₹<?= number_format($mrp) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <button class="wih-remove" onclick="removeFromWishlist(event, <?= $p['id'] ?>)" title="Remove">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
<?php endif; ?>
</div>

<script>
async function removeFromWishlist(e, productId) {
    e.preventDefault();
    e.stopPropagation();
    
    const res = await fetch(BASE_URL + 'includes/wishlist_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}&action=toggle`
    });
    const data = await res.json();
    if (data.success && data.action === 'removed') {
        const item = document.getElementById('wishlist-item-' + productId);
        item.style.opacity = '0';
        item.style.transform = 'translateX(20px)';
        setTimeout(() => {
            item.remove();
            if (document.querySelectorAll('.wishlist-item-horizontal').length === 0) {
                location.reload();
            }
        }, 300);
        showToast('Removed from wishlist', 'success');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
