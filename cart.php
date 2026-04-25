<?php
$pageTitle = 'Cart & Checkout';
$hide_category_bar = true;
require_once __DIR__ . '/includes/config.php';

$cartItems = getCartItems($pdo);
if (empty($cartItems)) {
    // If cart is empty, we just show the empty state normally
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="luxury-cart-page">
        <header class="luxury-header">
            <button type="button" class="back-btn-luxury" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
            <h1>Your Shopping Cart</h1>
        </header>
        <div style="text-align: center; padding: 100px 20px;">
            <div style="font-size: 5rem; margin-bottom: 20px;">🛒</div>
            <h2 style="font-family: 'Outfit'; font-size: 2rem; font-weight: 800;">Your cart is empty</h2>
            <p style="color: #64748b; margin-bottom: 30px;">Add some fresh groceries to get started!</p>
            <a href="<?= BASE_URL ?>" class="btn-luxury-checkout" style="display:inline-flex; width:auto; margin: 0 auto;">Start Shopping</a>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$user = $_SESSION['user'] ?? null;
$addresses = [];
$activeAddr = null;
if ($user) {
    $stmt = $pdo->prepare("SELECT * FROM dg_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
    $stmt->execute([$user['id']]);
    $addresses = $stmt->fetchAll();
    if (!empty($addresses)) $activeAddr = $addresses[0];
}

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$deliveryType = $_SESSION['cart_delivery_type'] ?? ($_SESSION['delivery_type'] ?? 'instant');
$_SESSION['delivery_type'] = $deliveryType;
$deliveryFee = $deliveryType === 'instant' ? 20 : 0;
$taxes = round($subtotal * 0.05, 2);
$packaging = 9;

// Promo & Discount Exclusive Selection
$applicableOffer = null;
$discountAmt = 0;
$offers = $pdo->query("SELECT * FROM dg_delivery_offers WHERE status = 'active' ORDER BY min_amount DESC")->fetchAll();
foreach ($offers as $of) {
    if ($of['category_id']) {
        $catSubtotal = 0;
        foreach ($cartItems as $ci) { if ($ci['category_id'] == $of['category_id']) $catSubtotal += ($ci['price'] * $ci['quantity']); }
        if ($catSubtotal >= $of['min_amount']) {
            $applicableOffer = $of;
            $discountAmt = floatval($of['discount_amount'] ?? 0);
            break; 
        }
    } else {
        if ($subtotal >= $of['min_amount']) {
            $applicableOffer = $of;
            $discountAmt = floatval($of['discount_amount'] ?? 0);
            break; 
        }
    }
}

$isOfferValid = ($applicableOffer !== null);
$grandTotal = $subtotal + $deliveryFee + $taxes + $packaging - $discountAmt;

// Serviceable Pincodes
$serviceablePincodes = $pdo->query("SELECT pincode FROM dg_pincodes WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
$serviceablePincodesJson = json_encode($serviceablePincodes);

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    if (!$user) { header('Location: ' . BASE_URL . 'auth.php?view=login&msg=auth_required'); exit; }
    
    $addressId = $_POST['address_id'] ?? null;
    $paymentMethod = $_POST['payment_method'] ?? 'cod';
    
    if (!$addressId) { 
        header('Location: ' . BASE_URL . 'add_address.php?redirect=cart.php'); 
        exit; 
    }
    
    $stmtAddr = $pdo->prepare("SELECT * FROM dg_addresses WHERE id = ? AND user_id = ?");
    $stmtAddr->execute([$addressId, $user['id']]);
    $address = $stmtAddr->fetch();
    if (!$address) { header('Location: cart.php?error=inv_address'); exit; }

    // re-verify pincode
    if (!in_array($address['pincode'], $serviceablePincodes)) {
        header('Location: cart.php?error=nopincode&pin='.$address['pincode']); 
        exit;
    }

    $fullAddrText = $address['label'] . ": " . $address['address_line_1'] . ($address['address_line_2'] ? ", " . $address['address_line_2'] : "") . ", " . $address['city'] . ", " . $address['state'] . " - " . $address['pincode'];
    
    $orderNumber = 'OD' . strtoupper(substr(md5(uniqid(microtime(), true)), 0, 8));

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO dg_orders (user_id, order_number, address_text, contact_phone, delivery_type, subtotal, delivery_fee, taxes, packaging, grand_total, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'placed')");
        $stmt->execute([$user['id'], $orderNumber, $fullAddrText, $address['phone'] ?? $user['phone'], $deliveryType, $subtotal, $deliveryFee, $taxes, $packaging, max(0, $grandTotal), $paymentMethod]);
        $orderId = $pdo->lastInsertId();

        // Generate Invoice Number
        $invoiceNum = 'INV-' . date('Y') . '-' . str_pad($orderId, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE dg_orders SET invoice_number = ? WHERE id = ?")->execute([$invoiceNum, $orderId]);

        // Insert into dg_invoices
        $stmtInvoice = $pdo->prepare("INSERT INTO dg_invoices 
            (order_id, invoice_number, bill_type, customer_name, customer_phone, subtotal, delivery_fee, taxes, discount, grand_total, payment_method, payment_status) 
            VALUES (?, ?, 'delivery', ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmtInvoice->execute([
            $orderId, $invoiceNum, $user['name'] ?? 'Guest', $address['phone'] ?? $user['phone'], 
            $subtotal, $deliveryFee, $taxes, $discountAmt, max(0, $grandTotal), $paymentMethod
        ]);

        $stmtItem = $pdo->prepare("INSERT INTO dg_order_items (order_id, product_id, vendor_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($cartItems as $item) {
            $vendorId = $item['vendor_id'] ?? null;
            $stmtItem->execute([$orderId, $item['id'], $vendorId, $item['name'], $item['quantity'], $item['price']]);
            $pdo->prepare("UPDATE dg_products SET stock_qty = stock_qty - ?, in_stock = IF(stock_qty <= 0, 0, 1) WHERE id = ?")->execute([$item['quantity'], $item['id']]);
        }

        $_SESSION['cart'] = [];
        $pdo->commit();

        // Send Email Invoice
        $stmtEmail = $pdo->prepare("SELECT email FROM dg_users WHERE id = ?");
        $stmtEmail->execute([$user['id']]);
        $latestEmail = $stmtEmail->fetchColumn();

        if ($latestEmail) {
            require_once __DIR__ . '/includes/mailer.php';
            try {
                sendInvoiceEmail($latestEmail, $orderId, $pdo);
            } catch (Exception $e) {
                error_log("Failed to send invoice email: " . $e->getMessage());
            }
        }

        header('Location: ' . BASE_URL . 'confirmation.php?order=' . $orderNumber);
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        header('Location: cart.php?error=order_failed');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.luxury-cart-page { width: 100%; min-height: 100vh; background: #f8fafc; padding-bottom: 20px; font-family: 'Inter', sans-serif; }
[data-theme="dark"] .luxury-cart-page { background: #0f172a; color: #f1f5f9; }
.cart-grid-container { display: grid; grid-template-columns: 1fr 400px; gap: 20px; padding: 20px 5%; }

@media (max-width: 1100px) {
    .cart-grid-container { grid-template-columns: 1fr; padding: 15px; }
    .cart-sidebar-col { order: 2; margin-top: 20px; }
    .cart-main-col { order: 1; }
}

.luxury-header { display: flex; align-items: center; padding: 15px 5%; background: #fff; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
[data-theme="dark"] .luxury-header { background: #1e293b; border-bottom: 1px solid #334155; }
.luxury-header h1 { font-family: 'Outfit'; font-size: 1.15rem; font-weight: 800; margin-left: 12px; }

.luxury-cart-card { background: #fff; border-radius: 20px; padding: 20px; border: 1px solid rgba(0,0,0,0.03); box-shadow: 0 10px 30px -5px rgba(0,0,0,0.04); margin-bottom: 20px; }
[data-theme="dark"] .luxury-cart-card { background: #1e293b; border-color: rgba(255,255,255,0.05); }

.cart-item-luxury { display: flex; align-items: center; gap: 16px; padding: 12px; border-radius: 18px; background: #fff; border: 1px solid #f1f5f9; margin-bottom: 10px; transition: 0.3s; }
[data-theme="dark"] .cart-item-luxury { background: #0f172a; border-color: #334155; }
.item-img-box { width: 65px; height: 65px; border-radius: 12px; overflow: hidden; background: #f1f5f9; }

.section-title { font-family: 'Outfit'; font-weight: 800; font-size: 1.05rem; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
.section-title i { color: var(--primary); font-size: 0.9rem; }

.addr-preview-box { background: #f8fafc; border: 1.5px solid #f1f5f9; border-radius: 16px; padding: 15px; position: relative; margin-bottom: 20px; }
[data-theme="dark"] .addr-preview-box { background: #0f172a; border-color: #334155; }
.btn-change-addr { position: absolute; right: 15px; top: 15px; font-weight: 800; color: var(--primary); cursor: pointer; font-size: 0.85rem; }

.payment-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; }
.payment-tile { border: 2px solid #f1f5f9; border-radius: 14px; padding: 12px; cursor: pointer; transition: 0.3s; text-align: center; }
[data-theme="dark"] .payment-tile { border-color: #334155; }
.payment-tile.active { border-color: var(--primary); background: var(--primary-light); }
[data-theme="dark"] .payment-tile.active { background: #064e3b33; }
.payment-tile i { font-size: 1.3rem; margin-bottom: 5px; display: block; color: #64748b; }
.payment-tile.active i { color: var(--primary); }
.payment-tile span { font-weight: 700; font-size: 0.85rem; }

.bill-summary-luxury { border-top: 1.5px dashed #e2e8f0; margin-top: 20px; padding-top: 20px; }
[data-theme="dark"] .bill-summary-luxury { border-color: #334155; }
.grand-total-highlight { background: var(--primary-light); border-radius: 16px; padding: 15px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }

/* Slide Panel for Address */
.luxury-address-panel { position: fixed; bottom: 0; left: 50%; transform: translateX(-50%) translateY(100%); width: 100%; max-width: 500px; background: #fff; border-radius: 28px 28px 0 0; z-index: 3000; padding: 24px; transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 0 -15px 50px rgba(0,0,0,0.15); }
[data-theme="dark"] .luxury-address-panel { background: #1e293b; color: #fff; }
.back-btn-luxury {
    width: 38px; height: 38px; border: none; background: #f1f5f9; color: #1e293b;
    border-radius: 12px; display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: 0.3s; font-size: 0.95rem;
}
[data-theme="dark"] .back-btn-luxury { background: #334155; color: #fff; }
.back-btn-luxury:hover { transform: scale(1.1); background: var(--primary); color: #fff; }
</style>

<div class="luxury-cart-page">
    <?php if (isset($_GET['error'])): 
        $e = $_GET['error'];
        $msg = "Something went wrong. Please try again.";
        if($e === 'no_address') $msg = "Please select a delivery address first.";
        if($e === 'nopincode') $msg = "Oops! We don't deliver to " . ($_GET['pin'] ?? "") . " yet.";
        if($e === 'inv_address') $msg = "Invalid address selected.";
    ?>
    <div class="error-toast-luxury" id="errToast">
        <div class="toast-icon"><i class="fas fa-triangle-exclamation"></i></div>
        <span class="toast-msg"><?= htmlspecialchars($msg) ?></span>
        <button onclick="document.getElementById('errToast').style.display='none'" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:1rem; margin-left:10px;">✕</button>
    </div>
    <script>setTimeout(() => { if(document.getElementById('errToast')) document.getElementById('errToast').style.display='none'; }, 5000);</script>
    <?php endif; ?>

    <header class="luxury-header">
        <button type="button" class="back-btn-luxury" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
        <h1>Your Shopping Cart</h1>
    </header>

    <div class="cart-grid-container">
        <div class="cart-main-col">
            <?php foreach ($cartItems as $i => $item): ?>
            <div class="cart-item-luxury anim-up" style="animation-delay: <?= $i * 0.08 ?>s" id="cartItem-<?= $item['id'] ?>">
                <div class="item-img-box">
                    <?php 
                        $img = $item['image'];
                        $img_src = (strpos(trim($img), 'http') === 0) ? trim($img) : BASE_URL . ltrim($img, '/');
                    ?>
                    <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div class="item-details" style="flex:1;">
                    <span style="font-family: 'Outfit'; font-weight: 800; font-size: 1rem; display:block;"><?= htmlspecialchars($item['name']) ?></span>
                    <span style="color: #64748b; font-size: 0.8rem;"><?= $item['weight'] ?? '500g' ?> • ₹<?= number_format($item['price']) ?>/unit</span>
                    <div style="display:inline-flex; align-items:center; background:#f1f5f9; border-radius:10px; padding:2px 4px; gap:4px; margin-top:8px;" class="qty-pill-control">
                        <button style="width:24px; height:24px; border:none; background:#fff; border-radius:6px; cursor:pointer;" onclick="updateCartQty(<?= $item['id'] ?>, <?= $item['quantity'] - 1 ?>)">−</button>
                        <span style="font-weight:800; font-size:0.85rem; width:20px; text-align:center;"><?= $item['quantity'] ?></span>
                        <button style="width:24px; height:24px; border:none; background:#fff; border-radius:6px; cursor:pointer;" onclick="updateCartQty(<?= $item['id'] ?>, <?= $item['quantity'] + 1 ?>)">+</button>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-family: 'Outfit'; font-weight: 900; font-size: 1.1rem; margin-bottom:8px;">₹<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
                    <button type="button" style="width:34px; height:34px; border:none; background:#fff1f2; color:#f43f5e; border-radius:10px; cursor:pointer;" onclick="removeCartItem(<?= $item['id'] ?>)"><i class="fas fa-trash-alt"></i></button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-sidebar-col">
            <form id="orderForm" method="POST">
                <input type="hidden" name="action" value="place_order">
                
                <div class="luxury-cart-card">
                    <h3 class="section-title"><i class="fas fa-location-dot"></i> Delivery Address</h3>
                    <div class="addr-preview-luxury">
                        <?php if ($activeAddr): ?>
                            <input type="hidden" name="address_id" value="<?= $activeAddr['id'] ?>" id="selected_addr_id">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                                <div>
                                    <span style="background:var(--primary-light); color:var(--primary); font-size:0.65rem; font-weight:900; padding:3px 8px; border-radius:6px; text-transform:uppercase; letter-spacing:1px;"><?= htmlspecialchars($activeAddr['label']) ?></span>
                                    <div id="disp-addr-text" style="font-size:0.85rem; font-weight:700; color:#1e293b; margin-top:8px; line-height:1.4;">
                                        <?= htmlspecialchars($activeAddr['address_line_1']) ?><br>
                                        <span style="color:#64748b; font-weight:600;"><?= htmlspecialchars($activeAddr['city']) ?> - <?= htmlspecialchars($activeAddr['pincode']) ?></span>
                                    </div>
                                </div>
                                <button type="button" onclick="showAddressPanel()" style="background:#f1f5f9; border:none; color:var(--primary); font-weight:800; font-size:0.75rem; padding:6px 12px; border-radius:10px; cursor:pointer;">CHANGE</button>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="address_id" value="" id="selected_addr_id">
                            <div style="border:2px dashed #e2e8f0; border-radius:18px; padding:20px; text-align:center;">
                                <div style="color:#f43f5e; font-size:1.5rem; margin-bottom:10px;"><i class="fas fa-location-dot"></i></div>
                                <p style="font-weight:800; font-size:0.85rem; color:#64748b; margin-bottom:15px;">Where should we deliver?</p>
                                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                                    <button type="button" onclick="showAddressPanel()" style="background:#1e293b; color:#fff; border:none; padding:10px; border-radius:12px; font-weight:800; font-size:0.75rem; cursor:pointer;">SAVED</button>
                                    <button type="button" onclick="location.href='add_address.php?redirect=cart.php'" style="background:var(--primary); color:#fff; border:none; padding:10px; border-radius:12px; font-weight:800; font-size:0.75rem; cursor:pointer;">+ NEW</button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <h3 class="section-title"><i class="fas fa-truck"></i> Delivery Option</h3>
                    <div class="payment-grid" style="margin-bottom:10px;">
                        <div class="payment-tile <?= $deliveryType === 'instant' ? 'active' : '' ?>" onclick="setDelivery('instant')">
                            <i class="fas fa-bolt"></i>
                            <strong style="display:block; font-size:0.85rem;">Instant</strong>
                            <span style="font-size:0.75rem; color:#f43f5e; font-weight:800;">₹20</span>
                        </div>
                        <div class="payment-tile <?= $deliveryType === 'scheduled' ? 'active' : '' ?>" onclick="setDelivery('scheduled')">
                            <i class="fas fa-calendar-alt"></i>
                            <strong style="display:block; font-size:0.85rem;">Scheduled</strong>
                            <span style="font-size:0.75rem; color:var(--primary); font-weight:800;">FREE</span>
                        </div>
                    </div>
                    <input type="hidden" name="delivery_type" value="<?= $deliveryType ?>" id="inp_del_type">
                    <input type="hidden" name="time_slot" value="instant" id="inp_time_slot">

                    <div id="slot-selector-box" style="<?= $deliveryType === 'scheduled' ? 'display:block' : 'display:none' ?>; margin-bottom:20px; border-top:1px dashed #f1f5f9; padding-top:10px;">
                        <span style="font-size:0.75rem; font-weight:800; color:#64748b; margin-bottom:8px; display:block;">SELECT SLOT</span>
                        <select name="scheduled_slot" class="form-control" style="width:100%; padding:8px; border-radius:10px; border:1.5px solid #f1f5f9; font-weight:700; font-size:0.85rem;" onchange="document.getElementById('inp_time_slot').value = this.value">
                            <option>Today, 4:00 PM - 6:00 PM</option>
                            <option>Today, 6:00 PM - 8:00 PM</option>
                            <option>Tomorrow, 8:00 AM - 10:00 AM</option>
                        </select>
                    </div>

                    <h3 class="section-title"><i class="fas fa-wallet"></i> Payment Method</h3>
                    <div class="payment-grid">
                        <div class="payment-tile active" onclick="setPayment('cod')">
                            <input type="radio" name="payment_method" value="cod" checked style="display:none;">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>COD</span>
                        </div>
                        <div class="payment-tile" onclick="setPayment('google_pay')">
                            <input type="radio" name="payment_method" value="google_pay" style="display:none;">
                            <i class="fab fa-google-pay"></i>
                            <span>G-Pay</span>
                        </div>
                    </div>

                    <div class="bill-summary-luxury">
                        <?php if ($isOfferValid): ?>
                        <div style="background:var(--primary-light); border-radius:14px; padding:12px; margin-bottom:15px; border:1px dashed var(--primary);">
                            <div style="font-weight:800; color:var(--primary); font-size:0.75rem;">🎉 PROMO APPLIED</div>
                            <div style="font-size:0.75rem; color:var(--primary-dark); font-weight:700;"><?= htmlspecialchars($applicableOffer['title']) ?></div>
                        </div>
                        <?php endif; ?>

                        <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9rem; color:#64748b;">
                            <span>Subtotal</span> <span>₹<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9rem; color:#64748b;">
                            <span>Delivery Fee</span> <span id="summDeliveryFee" style="<?= $deliveryFee == 0 ? 'color: var(--primary); font-weight: 800;' : '' ?>"><?= $deliveryFee == 0 ? 'FREE' : '₹'.number_format($deliveryFee, 2) ?></span>
                        </div>
                        <?php if ($discountAmt > 0): ?>
                            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:0.9rem; color:var(--primary); font-weight:800;">
                                <span>Discount</span> <span>-₹<?= number_format($discountAmt, 2) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="grand-total-highlight">
                            <span style="font-weight:800; color:var(--primary);">GRAND TOTAL</span>
                            <strong id="summGrandTotal" style="font-family:'Outfit'; font-size:1.3rem; color:var(--primary);">₹<?= number_format($grandTotal, 2) ?></strong>
                        </div>

                        <button type="submit" class="btn-luxury-place-order" style="width:100%; padding:15px; background:var(--primary); color:#fff; border:none; border-radius:14px; font-weight:900; font-size:1.1rem; cursor:pointer; box-shadow:0 10px 20px var(--primary-light);">
                            PLACE ORDER <i class="fas fa-chevron-right" style="margin-left:8px;"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Address Selection Panel -->
<div id="addressEditor" class="luxury-address-panel">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h4 style="font-family:'Outfit'; font-size:1.3rem; font-weight:800;">Select Address</h4>
        <button type="button" style="background:#f1f5f9; border:none; width:36px; height:36px; border-radius:50%; cursor:pointer;" onclick="hideAddressPanel()">✕</button>
    </div>
    <div style="max-height:400px; overflow-y:auto;">
        <?php foreach ($addresses as $addr): ?>
            <div class="addr-chip <?= ($activeAddr && $addr['id'] == $activeAddr['id']) ? 'active' : '' ?>" onclick="selectAddress(<?= $addr['id'] ?>, '<?= addslashes($addr['label']) ?>', '<?= addslashes($addr['address_line_1'] . ', ' . $addr['city']) ?>', '<?= $addr['pincode'] ?>')">
                <i class="fas fa-home" style="font-size:1.2rem; color:var(--primary);"></i>
                <div style="flex:1;">
                    <strong style="display:block;"><?= htmlspecialchars($addr['label']) ?></strong>
                    <p style="font-size:0.8rem; color:#64748b;"><?= htmlspecialchars($addr['address_line_1']) ?> (<?= htmlspecialchars($addr['pincode']) ?>)</p>
                </div>
                <?php if ($activeAddr && $addr['id'] == $activeAddr['id']): ?><i class="fas fa-check-circle" style="color:var(--primary);"></i><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button type="button" style="width:100%; padding:15px; border:2px dashed var(--primary); color:var(--primary); background:none; border-radius:16px; font-weight:700; cursor:pointer;" onclick="location.href='add_address.php?redirect=cart.php'">+ Add New Address</button>
    </div>
</div>

<script>
function updateCartQty(id, qty) {
    if(qty < 1) return removeCartItem(id);
    fetch(BASE_URL + 'includes/cart_actions.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'action=update&product_id=' + id + '&quantity=' + qty }).then(() => location.reload());
}
function removeCartItem(id) {
    fetch(BASE_URL + 'includes/cart_actions.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'action=remove&product_id=' + id }).then(() => location.reload());
}
function showAddressPanel() { document.getElementById('addressEditor').classList.add('active'); }
function hideAddressPanel() { document.getElementById('addressEditor').classList.remove('active'); }
function selectAddress(id, label, text, pin) {
    document.getElementById('selected_addr_id').value = id;
    document.getElementById('disp-addr-label').innerText = label;
    document.getElementById('disp-addr-text').innerText = text + " (" + pin + ")";
    hideAddressPanel();
}
function setDelivery(type) {
    document.getElementById('inp_del_type').value = type;
    const tiles = document.querySelectorAll('.payment-grid')[0].querySelectorAll('.payment-tile');
    tiles.forEach(t => t.classList.remove('active'));
    event.currentTarget.classList.add('active');
    
    // Toggle slot selector
    const slotBox = document.getElementById('slot-selector-box');
    slotBox.style.display = (type === 'scheduled') ? 'block' : 'none';
    document.getElementById('inp_time_slot').value = (type === 'instant') ? 'instant' : slotBox.querySelector('select').value;
    
    // Recalculate Totals
    const subtotal = <?= $subtotal ?>;
    const taxes = <?= $taxes ?>;
    const pkg = <?= $packaging ?>;
    const disc = <?= $discountAmt ?>;
    let fee = (type === 'instant' ? 20 : 0);
    let total = subtotal + fee + taxes + pkg - disc;
    
    // Update summary labels
    // We should give IDs to these elements to update them
    const feeLabel = document.getElementById('summDeliveryFee');
    if(feeLabel) {
        feeLabel.innerText = fee === 0 ? 'FREE' : '₹'+fee.toFixed(2);
        feeLabel.style.color = fee === 0 ? 'var(--primary)' : 'inherit';
    }
    const gtLabel = document.getElementById('summGrandTotal');
    if(gtLabel) gtLabel.innerText = '₹' + total.toFixed(2);
}
function setPayment(method) {
    document.querySelectorAll('.payment-grid')[1].querySelectorAll('.payment-tile').forEach(t => t.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.querySelector('input[name="payment_method"][value="'+method+'"]').checked = true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>