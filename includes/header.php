<?php if (!isset($pdo)) require_once __DIR__ . '/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' — Daily Groc' : 'Daily Groc — Fresh Groceries Delivered' ?></title>
    <meta name="description" content="<?= isset($pageDesc) ? $pageDesc : 'Order fresh groceries, fruits, veggies, dairy & more. Fast delivery to your doorstep.' ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>images/logo.png">
    <link rel="shortcut icon" href="<?= BASE_URL ?>images/logo.png" type="image/x-icon">
    <!-- Google Identity Services -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
        function darkenColor(hex, percent) {
            let r = parseInt(hex.slice(1, 3), 16);
            let g = parseInt(hex.slice(3, 5), 16);
            let b = parseInt(hex.slice(5, 7), 16);
            r = Math.floor(r * (100 - percent) / 100);
            g = Math.floor(g * (100 - percent) / 100);
            b = Math.floor(b * (100 - percent) / 100);
            return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
        }
        const BASE_URL = '<?= BASE_URL ?>';
        const GOOGLE_CLIENT_ID = '<?= GOOGLE_CLIENT_ID ?>';
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
        const savedColor = '<?= $db_settings['primary_color'] ?? "#10b981" ?>';
        document.documentElement.style.setProperty('--primary', savedColor);
        document.documentElement.style.setProperty('--primary-light', savedColor + '22');
        document.documentElement.style.setProperty('--primary-dark', darkenColor(savedColor, 20));

        async function toggleWishlist(e, productId) {
            e.preventDefault();
            e.stopPropagation();
            const res = await fetch(BASE_URL + 'includes/wishlist_action.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `product_id=${productId}&action=toggle`
            });
            const data = await res.json();
            if (data.success) {
                const btn = e.target.closest('.wishlist-btn');
                if (data.action === 'added') {
                    btn.classList.add('active');
                    btn.querySelector('i').classList.replace('far', 'fas');
                } else {
                    btn.classList.remove('active');
                    btn.querySelector('i').classList.replace('fas', 'far');
                }
                showToast(data.msg, 'success');
            } else if (data.auth === false) {
                openLoginModal();
            } else {
                showToast(data.msg || 'Error updating wishlist', 'error');
            }
        }
        }
    </script>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-left">
            <a href="<?= BASE_URL ?>" class="nav-logo">
                <img src="<?= BASE_URL ?>images/logo.png" alt="Daily Groc Logo" style="height: 80px; width: auto; object-fit: contain;">
            </a>
        </div>
        
        <div class="nav-search">
            <i class="fas fa-search" onclick="performSearch()" style="cursor:pointer; color: #64748b;"></i>
            <input type="text" placeholder="<?= __('search_placeholder') ?? 'Search groceries...' ?>" id="searchInput" onkeypress="if(event.key === 'Enter') performSearch()">
        </div>

        <div class="nav-right-mobile is-mobile">
            <button class="nav-icon theme-toggle-btn" onclick="toggleTheme()" title="Toggle Theme" style="width: 38px; height: 38px; font-size: 1rem; background: var(--border-light); border-radius: 50%; display: flex; align-items: center; justify-content: center; border: none; cursor: pointer; color: var(--text);">
                <i class="fas fa-circle-half-stroke"></i>
            </button>
        </div>
        
        <div class="nav-actions is-desktop">
            <a href="<?= BASE_URL ?>cart.php" class="nav-icon" title="Cart" style="position:relative; width: 40px; height: 40px; background: var(--bg); border: 1px solid var(--border); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: var(--text);">
                <i class="fas fa-shopping-basket"></i>
                <?php if (getCartCount() > 0): ?>
                    <span class="cart-badge" id="cartBadge"><?= getCartCount() ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>categories.php" class="nav-icon" title="Categories" style="width: 40px; height: 40px; background: var(--bg); border: 1px solid var(--border); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: var(--text);">
                <i class="fas fa-th-large"></i>
            </a>

            <a href="<?= BASE_URL ?>wishlist.php" class="nav-icon" title="Wishlist" style="width: 40px; height: 40px; background: var(--bg); border: 1px solid var(--border); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: var(--text);">
                <i class="far fa-heart"></i>
            </a>
            <button class="nav-icon theme-toggle-btn" onclick="toggleTheme()" title="Toggle Theme" style="background: var(--bg); border: 1px solid var(--border); border-radius: 50%; width: 40px; height: 40px; font-size: 1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: var(--transition); color: var(--text);">
                <i class="fas fa-circle-half-stroke"></i>
            </button>
            <?php if (isset($_SESSION['user'])): ?>
                <a href="<?= BASE_URL ?>profile.php" class="nav-icon profile-link" title="<?= __('my_profile') ?>" style="width: 40px; height: 40px;">
                    <img src="<?= $_SESSION['user']['profile_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($_SESSION['user']['name']).'&background=10b981&color=fff' ?>" alt="P" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                </a>
            <?php else: ?>
                <button class="nav-icon" onclick="openLoginModal()" title="Login" style="width: 40px; height: 40px; background: var(--bg); border: 1px solid var(--border); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: var(--text);">
                    <i class="fas fa-user-circle"></i>
                </button>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php
// Hide category bar on specific pages if requested
if (!isset($hide_category_bar) || !$hide_category_bar):
    // Fetch categories for the global category bar
    $global_categories = $pdo->query("SELECT * FROM dg_categories WHERE status = 'active' ORDER BY sort_order")->fetchAll();
?>
<div class="category-bar-wrapper">
    <div class="category-bar-container">
        <div class="category-bar">
            <?php foreach ($global_categories as $c): ?>
            <a href="<?= BASE_URL ?>category.php?slug=<?= urlencode($c['slug']) ?>" class="cat-bar-item <?= (isset($_GET['slug']) && $_GET['slug'] == $c['slug']) ? 'active' : '' ?>">
                <?= htmlspecialchars($c['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.category-bar-wrapper {
    background: var(--bg-card);
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 100px;
    z-index: 95;
    overflow: hidden;
    box-shadow: 0 4px 10px rgba(0,0,0,0.03);
}

[data-theme="dark"] .category-bar-wrapper {
    background: #111827;
}

.category-bar-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 24px;
}

.category-bar {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    scrollbar-width: none; /* Firefox */
    padding: 12px 0;
    align-items: center;
}

.category-bar::-webkit-scrollbar {
    display: none; /* Chrome/Safari */
}

.cat-bar-item {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--text-muted);
    white-space: nowrap;
    transition: var(--transition);
    padding: 6px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
}

.cat-bar-item:hover {
    color: var(--primary);
    background: var(--primary-light);
    border-color: var(--primary);
}

.cat-bar-item.active {
    color: white;
    background: var(--primary);
    border-color: var(--primary);
}

@media (max-width: 768px) {
    .category-bar-wrapper {
        display: none; 
    }
    .category-bar-container {
        padding: 0 16px;
    }
    .category-bar {
        gap: 15px;
        padding: 10px 0;
    }
    .cat-bar-item {
        font-size: 0.8rem;
    }
}
</style>

