<?php
require_once __DIR__ . '/includes/config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL); exit; }

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon FROM dg_products p JOIN dg_categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) { header('Location: ' . BASE_URL); exit; }

$pageTitle = $product['name'];

// Global Pricing Variables
$mrp = floatval($product['mrp'] ?? 0);
$price = floatval($product['price']);
$discount = ($mrp > $price) ? round((($mrp - $price) / $mrp) * 100) : 0;

require_once __DIR__ . '/includes/header.php';

$icons = ['🥬','🍎','🥛','🍞','🍗','🍿','🥤','🌶️'];
$catIdx = ($product['category_id'] - 1) % count($icons);

// Fetch Reviews Data
$stmtRev = $pdo->prepare("SELECT r.*, u.name as user_name FROM dg_reviews r JOIN dg_users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC");
$stmtRev->execute([$id]);
$reviews = $stmtRev->fetchAll();
$reviewCount = count($reviews);
$totalRating = 0;
foreach($reviews as $r) $totalRating += $r['rating'];
$avgRating = ($reviewCount > 0) ? round($totalRating / $reviewCount, 1) : 0;
?>
<style>
.luxury-product-page {
    width: 100%; min-height: 100vh; background: #f8fafc; padding-bottom: 40px; font-family: 'Inter', sans-serif;
}
[data-theme="dark"] .luxury-product-page { background: #0f172a; color: #f1f5f9; }

.product-grid-container {
    display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 40px; padding: 30px 5%;
}
@media (max-width: 1100px) {
    .product-grid-container { grid-template-columns: 1fr; padding: 15px; }
    .product-image-col { order: 1; }
    .product-info-col { order: 2; }
}

.luxury-pd-card {
    position: relative; background: #fff; border-radius: 24px; padding: 30px; display: flex; align-items: center; justify-content: center;
    min-height: 420px; box-shadow: 0 10px 40px rgba(0,0,0,0.03); border: 1px solid rgba(0,0,0,0.02); overflow: hidden;
}
[data-theme="dark"] .luxury-pd-card { background: #1e293b; border-color: rgba(255,255,255,0.05); }

.pd-img-backdrop {
    width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
    background: radial-gradient(circle at center, #f8fafc 0%, #fff 100%); border-radius: 18px;
}
[data-theme="dark"] .pd-img-backdrop { background: radial-gradient(circle at center, #334155 0%, #1e293b 100%); }

.pd-img-main {
    max-width: 85%; max-height: 340px; object-fit: contain; filter: drop-shadow(0 15px 35px rgba(0,0,0,0.1));
    mix-blend-mode: multiply;
}
[data-theme="dark"] .pd-img-main { mix-blend-mode: normal; filter: drop-shadow(0 15px 45px rgba(0,0,0,0.3)); }

.discount-badge-v2 {
    position: absolute; top: 24px; left: 24px; background: #10b981; color: #fff;
    padding: 6px 14px; border-radius: 50px; font-weight: 900; font-size: 0.85rem;
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4); z-index: 10;
}

.pd-share-btn {
    position: absolute; top: 24px; right: 24px; width: 42px; height: 42px;
    background: #fff; border: 1px solid #f1f5f9; border-radius: 12px;
    color: #64748b; font-size: 1rem; display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: 0.3s; z-index: 10; box-shadow: 0 4px 10px rgba(0,0,0,0.03);
}
[data-theme="dark"] .pd-share-btn { background: #334155; border-color: #4a5568; color: #fff; }
.pd-share-btn:hover { background: var(--primary); color: #fff; transform: rotate(-10deg) scale(1.1); }

.pd-breadcrumb-premium { 
    padding: 15px 5% 10px; display: flex; align-items: center; gap: 10px; font-size: 0.8rem; font-weight: 600; color: #94a3b8;
}
.pd-breadcrumb-premium a { text-decoration: none; color: inherit; transition: 0.2s; }
.pd-breadcrumb-premium a:hover { color: var(--primary); }

.badge-cat-tag {
    display: inline-block; padding: 4px 12px; border-radius: 10px; background: var(--primary-light);
    color: var(--primary); font-weight: 800; font-size: 0.7rem; text-transform: uppercase; margin-bottom: 12px;
}
.pd-name-v2 { font-family: 'Outfit'; font-size: 1.8rem; font-weight: 900; line-height: 1.1; margin-bottom: 10px; color: #1e293b; }
@media (max-width: 768px) { .pd-name-v2 { font-size: 1.5rem; } }
[data-theme="dark"] .pd-name-v2 { color: #f1f5f9; }

.pd-pricing-box {
    margin: 12px 0; padding: 12px 18px; border-radius: 18px; background: #fff; border: 1.5px solid #f1f5f9;
}
[data-theme="dark"] .pd-pricing-box { background: #1e293b; border-color: #334155; }
.price-main { font-family: 'Outfit'; font-size: 1.6rem; font-weight: 900; color: var(--primary); }
.mrp-strike { text-decoration: line-through; color: #94a3b8; font-size: 0.9rem; margin-right: 8px; }

.pd-description-v2 { color: #64748b; font-size: 0.9rem; line-height: 1.5; margin-bottom: 20px; }
[data-theme="dark"] .pd-description-v2 { color: #94a3b8; }

.del-choice-row { display: flex; gap: 8px; margin-bottom: 15px; }
.del-tile-pd {
    flex: 1; padding: 8px; border: 2.5px solid #f1f5f9; border-radius: 14px; 
    cursor: pointer; transition: all 0.4s; background: #fff; 
    display: flex; flex-direction: column; align-items: center; text-align: center; gap: 1px;
    position: relative;
}
[data-theme="dark"] .del-tile-pd { background: #1e293b; border-color: #334155; }
.del-tile-pd.active { border-color: var(--primary); background: var(--primary-light); }
[data-theme="dark"] .del-tile-pd.active { background: #064e3b44; }
.pd-m-check { position: absolute; top: 6px; right: 6px; color: var(--primary); opacity: 0; transform: scale(0); transition: 0.3s; font-size: 0.65rem; }
.del-tile-pd.active .pd-m-check { opacity: 1; transform: scale(1); }

.qty-control-v2 {
    display: flex; align-items: center; gap: 12px; padding: 15px 0; border-top: 1.5px solid #f1f5f9; margin-top: 20px;
}
[data-theme="dark"] .qty-control-v2 { border-color: #334155; }
.qty-pill-v2 {
    display: inline-flex; align-items: center; background: #f1f5f9; border-radius: 12px; padding: 4px; gap: 6px;
}
[data-theme="dark"] .qty-pill-v2 { background: #334155; }
.qty-action-v2 {
    width: 32px; height: 32px; border: none; background: #fff; border-radius: 10px;
    font-size: 1rem; font-weight: 800; cursor: pointer; transition: 0.2s;
}
[data-theme="dark"] .qty-action-v2 { background: #1e293b; color: #fff; }
.qty-num-v2 { font-weight: 900; font-size: 0.9rem; width: 20px; text-align: center; }

.btn-luxury-add {
    flex: 1; height: 48px; border: none; border-radius: 14px; background: var(--primary);
    color: #fff; font-family: 'Outfit'; font-weight: 900; font-size: 0.95rem; cursor: pointer;
    box-shadow: 0 6px 20px var(--primary-light); transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.btn-luxury-add:hover { transform: translateY(-3px); box-shadow: 0 12px 35px var(--primary-light); }
.btn-luxury-add:active { transform: scale(0.98); }

/* Time Slot Picker Improvements */
.time-slot-box { margin-bottom: 20px; padding: 15px; background: #fff; border-radius: 16px; border: 1.5px solid #f1f5f9; transition: 0.3s; }
[data-theme="dark"] .time-slot-box { background: #1e293b; border-color: #334155; }

.time-slot-label { font-weight: 800; font-size: 0.75rem; color: #64748b; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; }
[data-theme="dark"] .time-slot-label { color: #94a3b8; }

.time-slot {
    padding: 8px 12px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc;
    font-size: 0.75rem; font-weight: 700; cursor: pointer; transition: 0.2s; color: #475569;
}
[data-theme="dark"] .time-slot { background: #334155; border-color: #4a5568; color: #cbd5e1; }
.time-slot.active { border-color: var(--primary); background: var(--primary-light); color: var(--primary); }
[data-theme="dark"] .time-slot.active { background: #064e3b44; border-color: var(--primary); color: #10b981; }

/* Review System Styles */
.review-form-card { background: #fff; padding: 20px; border-radius: 20px; border: 1.5px solid #f1f5f9; }
[data-theme="dark"] .review-form-card { background: #1e293b; border-color: #334155; }
.review-form-card textarea { background: #fff; color: #1e293b; }
[data-theme="dark"] .review-form-card textarea { background: #334155; border-color: #4a5568; color: #fff; }
</style>

<div class="luxury-product-page">
    <div class="pd-breadcrumb-premium">
        <a href="<?= BASE_URL ?>"><i class="fas fa-home"></i> Home</a> 
        <span style="opacity: 0.3;">/</span>
        <a href="<?= BASE_URL ?>category.php?slug=<?= urlencode($product['category_slug']) ?>"><?= htmlspecialchars($product['category_name']) ?></a>
        <span style="opacity: 0.3;">/</span>
        <span style="color: #64748b;"><?= htmlspecialchars($product['name']) ?></span>
    </div>

    <div class="product-grid-container">
        <!-- Left: Image Showcase -->
        <div class="product-image-col">
            <div class="luxury-pd-card anim-up">
                <?php if ($discount > 0): ?>
                    <div class="discount-badge-v2"><?= $discount ?>% OFF</div>
                <?php endif; ?>
                
                <div class="pd-img-backdrop">
                    <img src="<?= (strpos(trim($product['image']), 'http') === 0) ? trim($product['image']) : BASE_URL . ltrim($product['image'], '/') ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="pd-img-main">
                </div>
                
                <button class="pd-share-btn" onclick="shareProduct()">
                    <i class="fas fa-share-nodes"></i>
                </button>
            </div>
        </div>


        <!-- Right: Detail Panel -->
        <div class="product-info-col anim-up" style="animation-delay: 0.1s;">
            <span class="badge-cat-tag"><?= htmlspecialchars($product['category_name']) ?></span>
            <h1 class="pd-name-v2"><?= htmlspecialchars($product['name']) ?></h1>
            
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 24px;">
                <div style="background: #fff9db; color: #fcc419; padding: 4px 10px; border-radius: 8px; font-weight: 900; font-size: 0.9rem;">
                   <i class="fas fa-star"></i> <?= ($avgRating > 0) ? number_format($avgRating, 1) : 'New' ?>
                </div>
                <span style="color: #94a3b8; font-weight: 600; font-size: 0.9rem;"><?= $reviewCount ?> Reviews</span>
                <span style="color: var(--primary); font-weight: 800;"><?= $product['unit'] ?></span>
            </div>

            <div class="pd-pricing-box">
                <?php if ($mrp > $price): ?>
                    <span class="mrp-strike">₹<?= number_format($mrp) ?></span>
                <?php endif; ?>
                <span class="price-main">₹<?= number_format($price) ?> <small style="font-size: 1rem; color: #94a3b8;">/<?= $product['unit'] ?></small></span>
            </div>

            <p class="pd-description-v2"><?= htmlspecialchars($product['description']) ?></p>

            <h3 style="font-family: 'Outfit'; font-weight: 800; font-size: 1.1rem; margin-bottom: 16px;">Delivery Speed</h3>
            <div class="del-choice-row">
                <div class="del-tile-pd active" data-type="instant" onclick="selectDelivery('instant')">
                    <i class="fas fa-check-circle pd-m-check"></i>
                    <span style="font-size: 1.5rem; margin-bottom: 4px;">⚡</span>
                    <strong style="font-family: 'Outfit';">Instant</strong>
                    <span style="font-size: 0.8rem; color: #f43f5e; font-weight: 800;">₹20 Fee</span>
                </div>
                <div class="del-tile-pd" data-type="scheduled" onclick="selectDelivery('scheduled')">
                    <i class="fas fa-check-circle pd-m-check"></i>
                    <span style="font-size: 1.5rem; margin-bottom: 4px;">📅</span>
                    <strong style="font-family: 'Outfit';">Scheduled</strong>
                    <span style="font-size: 0.8rem; color: var(--primary); font-weight: 900;">FREE</span>
                </div>
            </div>

            <div id="timeSlotPicker" class="time-slot-box" style="display: none;">
                <p class="time-slot-label">Select Time Slot</p>
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <div class="time-slot" onclick="selectSlot(this)">Today, 2-4 PM</div>
                    <div class="time-slot" onclick="selectSlot(this)">Today, 4-6 PM</div>
                    <div class="time-slot" onclick="selectSlot(this)">Tomorrow, 8-10 AM</div>
                </div>
            </div>

            <div class="qty-control-v2">
                <div class="qty-pill-v2">
                    <button class="qty-action-v2" onclick="changeQty(-1)"><i class="fas fa-minus"></i></button>
                    <span class="qty-num-v2" id="qtyVal">1</span>
                    <button class="qty-action-v2" onclick="changeQty(1)"><i class="fas fa-plus"></i></button>
                </div>
                <button class="btn-luxury-add" id="addToCartBtn" onclick="addToCartDetail(<?= $product['id'] ?>)">
                    <i class="fas fa-shopping-basket"></i> ADD TO CART <span style="opacity: 0.5; margin: 0 5px;">•</span> <span id="cartBtnTotal" style="color: #fff; font-weight: 900;">₹<?= number_format($price + 20) ?></span>
                </button>
            </div>
        </div>
    </div>
    <div class="reviews-section-v2 anim-up" style="animation-delay: 0.2s; margin: 30px 5%;">
        <h2 style="font-family: 'Outfit'; font-weight: 800; font-size: 1.5rem; margin-bottom: 20px; display: flex; align-items: center; gap:10px;">Customer Reviews <span style="font-size: 0.8rem; color: #94a3b8; letter-spacing: 1px;">(<?= $reviewCount ?>)</span></h2>
        
        <div class="reviews-grid-v2">
            <!-- Review Submission Form -->
            <div class="review-form-card">
                <h3 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 15px;">Write a Review</h3>
                <?php if (isset($_SESSION['user'])): ?>
                    <form id="reviewSubmitForm" onsubmit="handleReview(event)">
                        <input type="hidden" name="action" value="submit_review">
                        <input type="hidden" name="product_id" value="<?= $id ?>">
                        <input type="hidden" name="rating" id="inpRating" value="5">
                        
                        <div class="star-rating-select" style="margin-bottom: 15px;">
                            <i class="fas fa-star active" data-val="1" onclick="setStar(1)"></i>
                            <i class="fas fa-star active" data-val="2" onclick="setStar(2)"></i>
                            <i class="fas fa-star active" data-val="3" onclick="setStar(3)"></i>
                            <i class="fas fa-star active" data-val="4" onclick="setStar(4)"></i>
                            <i class="fas fa-star active" data-val="5" onclick="setStar(5)"></i>
                        </div>
                        
                        <textarea name="comment" placeholder="Tell others how you liked this grocery item..." style="width: 100%; height: 90px; border-radius: 12px; border: 1.5px solid #f1f5f9; padding: 12px; font-family: 'Inter'; font-size: 0.85rem; margin-bottom: 15px; resize: none;"></textarea>
                        
                        <button type="submit" class="btn-luxury-add" id="revBtn" style="height: 42px; font-size: 0.85rem; border-radius: 12px; width: 100%; white-space: nowrap; padding: 0 20px;">SUBMIT REVIEW</button>
                    </form>
                <?php else: ?>
                    <div style="background: #f8fafc; padding: 20px; border-radius: 15px; text-align: center; border: 1.5px dashed #cbd5e1;">
                        <p style="font-weight: 700; color: #64748b; margin-bottom: 15px;">Want to review this item?</p>
                        <button onclick="openLoginModal()" style="background: #1e293b; color: white; border: none; padding: 10px 25px; border-radius: 12px; font-weight: 800; font-size: 0.85rem; cursor: pointer;">Log in to continue</button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Review Items -->
            <div class="reviews-list-v2">
                <?php if ($reviewCount > 0): ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="rev-card-luxury">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div style="width: 34px; height: 34px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.75rem;">
                                        <?= strtoupper(substr($rev['user_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p style="font-weight: 800; font-size: 0.85rem; color: #1e293b;"><?= htmlspecialchars($rev['user_name']) ?></p>
                                        <p style="font-size: 0.7rem; color: #94a3b8; font-weight: 600;"><?= date('d M, Y', strtotime($rev['created_at'])) ?></p>
                                    </div>
                                </div>
                                <div style="color: #fcc419; font-size: 0.75rem;">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <i class="<?= ($i <= $rev['rating']) ? 'fas' : 'far' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p style="color: #64748b; font-size: 0.85rem; line-height: 1.5; font-weight: 500;"><?= htmlspecialchars($rev['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 0;">
                        <span style="font-size: 2.5rem; opacity: 0.2; display: block; margin-bottom: 15px;">⭐</span>
                        <p style="font-weight: 700; color: #94a3b8;">No reviews yet. Be the first to try!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.reviews-grid-v2 { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }
@media (max-width: 900px) { .reviews-grid-v2 { grid-template-columns: 1fr; } }

.rev-card-luxury { background: #fff; padding: 18px; border-radius: 18px; border: 1.5px solid #f1f5f9; margin-bottom: 15px; transition: 0.3s; }
.rev-card-luxury:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.03); border-color: var(--primary-light); }
[data-theme="dark"] .rev-card-luxury { background: #1e293b; border-color: #334155; }

.star-rating-select i { font-size: 1.2rem; color: #e2e8f0; cursor: pointer; transition: 0.2s; margin-right: 4px; }
.star-rating-select i.active { color: #fcc419; }
.star-rating-select i:hover { transform: scale(1.15); }
</style>

<script>
    function setStar(val) {
        document.getElementById('inpRating').value = val;
        const stars = document.querySelectorAll('.star-rating-select i');
        stars.forEach(s => {
            if(parseInt(s.dataset.val) <= val) s.classList.add('active');
            else s.classList.remove('active');
        });
    }

    async function handleReview(e) {
        e.preventDefault();
        const btn = document.getElementById('revBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Submitting...';
        
        const formData = new FormData(e.target);
        try {
            const res = await fetch('includes/review_actions.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                btn.style.background = '#10b981';
                btn.innerHTML = 'Review Submitted!';
                setTimeout(() => location.reload(), 1500);
            } else {
                alert(data.msg);
                btn.disabled = false;
                btn.innerHTML = 'SUBMIT REVIEW';
            }
        } catch (e) { alert("Error connecting to server."); btn.disabled = false; }
    }
</script>

<script>
    const PRICE = <?= $product['price'] ?>;
    let qty = 1;
    let deliveryFee = 20;

    function changeQty(delta) {
        qty = Math.max(1, qty + delta);
        document.getElementById('qtyVal').textContent = qty;
        updateTotal();
    }

    function updateTotal() {
        const total = PRICE * qty;
        const btnTotal = document.getElementById('cartBtnTotal');
        if (btnTotal) {
            btnTotal.textContent = '₹' + (total + deliveryFee).toLocaleString('en-IN');
        }
    }

    function selectDelivery(type) {
        document.querySelectorAll('.del-tile-pd').forEach(el => el.classList.remove('active'));
        const target = document.querySelector('[data-type="' + type + '"]');
        if (target) target.classList.add('active');
        deliveryFee = type === 'instant' ? 20 : 0;
        const picker = document.getElementById('timeSlotPicker');
        if (picker) picker.style.display = type === 'scheduled' ? 'block' : 'none';
        updateTotal();
    }

    function selectSlot(el) {
        document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('active'));
        el.classList.add('active');
    }

    function shareProduct() {
        if (navigator.share) {
            navigator.share({
                title: '<?= addslashes($product['name']) ?> - Daily Groc',
                text: 'Check out this <?= addslashes($product['name']) ?> on Daily Groc!',
                url: window.location.href
            }).catch(console.error);
        } else {
            // Fallback: Copy to clipboard
            const el = document.createElement('textarea');
            el.value = window.location.href;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            alert('Link copied to clipboard!');
        }
    }

    function addToCartDetail(productId) {
        const btn = document.getElementById('addToCartBtn');
        btn.disabled = true;
        btn.innerHTML = '⏳ Adding...';

        fetch(BASE_URL + 'includes/cart_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=add&product_id=' + productId + '&quantity=' + qty
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '🛒 ADD TO CART • <span id="cartBtnTotal">₹' + (PRICE * qty + deliveryFee).toLocaleString('en-IN') + '</span>';
            if (data.success) {
                updateCartBadge(data.cartCount);
            }
        });
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
