<?php
$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/config.php';

$cartItems = getCartItems($pdo);
if (empty($cartItems)) { header('Location: ' . BASE_URL . 'cart.php'); exit; }

$user = $_SESSION['user'] ?? null;
$addresses = [];
if ($user) {
    $stmt = $pdo->prepare("SELECT * FROM dg_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
    $stmt->execute([$user['id']]);
    $addresses = $stmt->fetchAll();
}

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$deliveryType = $_SESSION['delivery_type'] ?? 'instant';
// Fetch Settings
$stmtSettings = $pdo->query("SELECT setting_key, setting_value FROM dg_settings");
$db_settings = ($stmtSettings) ? $stmtSettings->fetchAll(PDO::FETCH_KEY_PAIR) : [];
$instantFee = floatval($db_settings['delivery_fee_instant'] ?? 20);
$scheduledFee = floatval($db_settings['delivery_fee_scheduled'] ?? 0);

// 1. Check for Active Offers from the New Delivery Offers System
$applicableOffer = null;
$offers = $pdo->query("SELECT * FROM dg_delivery_offers WHERE status = 'active' ORDER BY min_amount DESC")->fetchAll();

foreach ($offers as $of) {
    if ($subtotal >= $of['min_amount']) {
        if ($of['category_id']) {
            $catMatch = false;
            foreach ($cartItems as $ci) {
                if ($ci['category_id'] == $of['category_id']) { $catMatch = true; break; }
            }
            if (!$catMatch) continue;
        }
        $applicableOffer = $of;
        break;
    }
}

$isOfferValid = false;
if ($applicableOffer) {
    $isOfferValid = true;
} else {
    // Fallback to Global Settings
    $minSpend = floatval($db_settings['banner_offer_min_amount'] ?? 500);
    $isOfferValid = ($subtotal >= $minSpend && ($db_settings['banner_offer_status'] ?? 'active') === 'active');
}

$deliveryFee = ($deliveryType === 'instant' ? $instantFee : $scheduledFee);
$discountAmt = $isOfferValid ? floatval($applicableOffer['discount_amount'] ?? 0) : 0;

if ($isOfferValid && $deliveryType === 'scheduled') {
    $deliveryFee = 0;
}

// Fetch Serviceable Pincodes for Frontend Validation
$serviceablePincodes = $pdo->query("SELECT pincode FROM dg_pincodes WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
$serviceablePincodesJson = json_encode($serviceablePincodes);

$taxes = round($subtotal * 0.05, 2);
$packaging = 9;
$grandTotal = $subtotal + $deliveryFee + $taxes + $packaging - $discountAmt;
$itemCount = count($cartItems);

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        header('Location: ' . BASE_URL . 'checkout.php?login=required');
        exit;
    }
    
    $addressId = $_POST['address_id'] ?? null;
    $contactPhone = $_POST['phone'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? 'cod';
    $userId = $user['id'];

    if (!$addressId || !$contactPhone) {
        die("Missing address or contact number!");
    }

    // Fetch full address text
    $stmtAddr = $pdo->prepare("SELECT * FROM dg_addresses WHERE id = ? AND user_id = ?");
    $stmtAddr->execute([$addressId, $userId]);
    $address = $stmtAddr->fetch();
    if (!$address) die("Invalid address selection!");

    // BACKEND STRIKE: Re-verify Pincode Serviceability
    $checkPin = $pdo->prepare("SELECT COUNT(*) FROM dg_pincodes WHERE pincode = ? AND status = 'active'");
    $checkPin->execute([trim($address['pincode'])]);
    if ($checkPin->fetchColumn() == 0) {
        header('Location: ' . BASE_URL . 'checkout.php?error=not_serviceable&pin=' . urlencode($address['pincode']));
        exit;
    }

    $fullAddrText = $address['label'] . ": " . $address['address_line_1'] . 
                   ($address['address_line_2'] ? ", " . $address['address_line_2'] : "") . 
                   ", " . $address['city'] . ", " . $address['state'] . " - " . $address['pincode'];

    // Fallback: Use address record for lat/lng/phone if not in POST
    $lat = !empty($_POST['lat']) ? floatval($_POST['lat']) : ($address['lat'] ?? null);
    $lng = !empty($_POST['lng']) ? floatval($_POST['lng']) : ($address['lng'] ?? null);
    $orderPhone = !empty($_POST['phone']) ? $_POST['phone'] : ($address['phone'] ?? $user['phone'] ?? '');

    $orderNumber = 'OD' . strtoupper(substr(md5(uniqid(microtime(), true)), 0, 8));

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO dg_orders (user_id, order_number, address_text, order_type, contact_phone, delivery_type, time_slot, subtotal, delivery_fee, taxes, packaging, grand_total, payment_method, lat, lng, status) 
                               VALUES (?, ?, ?, 'delivery', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'placed')");
        $stmt->execute([
            $userId, $orderNumber, $fullAddrText, $orderPhone, 
            $deliveryType, $_POST['time_slot'] ?? '', 
            $subtotal, $deliveryFee, $taxes, $packaging, max(0, $grandTotal), $paymentMethod,
            $lat, $lng
        ]);
        $orderId = $pdo->lastInsertId();

        // Generate Invoice Number
        $invoiceNum = 'INV-' . date('Y') . '-' . str_pad($orderId, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE dg_orders SET invoice_number = ? WHERE id = ?")->execute([$invoiceNum, $orderId]);

        // Insert into dg_invoices
        $stmtInvoice = $pdo->prepare("INSERT INTO dg_invoices 
            (order_id, invoice_number, bill_type, customer_phone, subtotal, delivery_fee, taxes, discount, grand_total, payment_method, payment_status) 
            VALUES (?, ?, 'delivery', ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmtInvoice->execute([
            $orderId, $invoiceNum, $orderPhone, 
            $subtotal, $deliveryFee, $taxes, $discountAmt, max(0, $grandTotal), $paymentMethod
        ]);

        $stmtItem = $pdo->prepare("INSERT INTO dg_order_items (order_id, product_id, vendor_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($cartItems as $item) {
            // Include vendor_id, defaulting to 1 or null if not available
            $vendorId = $item['vendor_id'] ?? null;
            $stmtItem->execute([$orderId, $item['id'], $vendorId, $item['name'], $item['quantity'], $item['price']]);
            
            // Deduct stock
            $pdo->prepare("UPDATE dg_products SET stock_qty = stock_qty - ?, in_stock = IF(stock_qty <= ?, 0, 1) WHERE id = ?")
                ->execute([$item['quantity'], $item['quantity'], $item['id']]);
        }

        // Clear cart
        $_SESSION['cart'] = [];
        
        $pdo->commit();

        // Send Email Invoice
        $stmtEmail = $pdo->prepare("SELECT email FROM dg_users WHERE id = ?");
        $stmtEmail->execute([$userId]);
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
        die("Error placing order: " . $e->getMessage());
    }
}

require_once __DIR__ . '/includes/header.php';

// --- Force Login View for Guests ---
if (!$user): ?>
<div class="auth-required-container anim-up">
    <div class="auth-card">
        <div class="auth-icon-box">
            <i class="fas fa-lock luxury-glow"></i>
        </div>
        <h2>One Last Step</h2>
        <p>Please login or create an account to finalize your order and enjoy a faster checkout experience.</p>
        
        <div class="auth-action-btns">
            <button class="btn-luxury-login" onclick="openLoginModal({title: 'Welcome Back', sub: 'Login to continue your order'})">
                Login to Continue
            </button>
            <button class="btn-luxury-signup" onclick="openLoginModal({title: 'Join Daily Groc', tab: 'signup'})">
                Create Account
            </button>
        </div>
        
        <a href="<?= BASE_URL ?>cart.php" class="back-to-cart">← Back to Shopping Bag</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('login') === 'required') {
        setTimeout(() => {
            if (typeof openLoginModal === 'function') {
                openLoginModal({title: 'Welcome Back', sub: 'Login to continue to checkout'});
            }
        }, 500);
    }
});
</script>

<style>
.auth-required-container {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: #f8fafc;
}
[data-theme="dark"] .auth-required-container { background: #0f172a; }

.auth-card {
    background: #ffffff;
    padding: 48px 32px;
    border-radius: 32px;
    text-align: center;
    max-width: 450px;
    width: 100%;
    box-shadow: 0 20px 50px rgba(0,0,0,0.08);
    border: 1px solid rgba(0,0,0,0.03);
}
[data-theme="dark"] .auth-card { background: #1e293b; border-color: rgba(255,255,255,0.05); }

.auth-icon-box {
    width: 80px;
    height: 80px;
    background: var(--primary-light);
    color: var(--primary);
    border-radius: 24px;
    display: flex;
    align-items: center; g
    justify-content: center;
    font-size: 2rem;
    margin: 0 auto 24px;
}
.luxury-glow { filter: drop-shadow(0 0 10px var(--primary)); }

.auth-card h2 { font-family: 'Outfit'; font-weight: 800; font-size: 1.8rem; margin-bottom: 12px; }
.auth-card p { color: #64748b; font-size: 0.95rem; line-height: 1.6; margin-bottom: 32px; }

.auth-action-btns { display: flex; flex-direction: column; gap: 12px; margin-bottom: 24px; }

.btn-luxury-login {
    background: var(--primary);
    color: white;
    border: none;
    padding: 16px;
    border-radius: 16px;
    font-weight: 800;
    font-size: 1rem;
    cursor: pointer;
    box-shadow: 0 10px 20px var(--primary-light);
    transition: all 0.3s;
}
.btn-luxury-login:hover { transform: translateY(-3px); filter: brightness(1.1); }

.btn-luxury-signup {
    background: transparent;
    color: var(--text);
    border: 2px solid var(--border);
    padding: 14px;
    border-radius: 16px;
    font-weight: 800;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
}
.btn-luxury-signup:hover { background: var(--bg); border-color: var(--text); }

.back-to-cart {
    color: var(--text-muted);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 600;
    display: inline-block;
    transition: color 0.2s;
}
.back-to-cart:hover { color: var(--primary); }
</style>
<?php 
require_once __DIR__ . '/includes/footer.php';
exit;
endif; ?>

<div class="luxury-checkout">
    <!-- Header -->
    <header class="luxury-header">
        <button type="button" class="back-link" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
        <h1>Checkout</h1>
    </header>

    <div class="checkout-scroll-area">
        <form id="luxuryForm" method="POST" onsubmit="return validateFinalOrder();" class="checkout-grid-container">
            <input type="hidden" name="action" value="place_order">
            
            <div class="checkout-left-col">
                <!-- 1. Delivery Address Card -->
                <div class="card luxury-card">
                    <div class="card-title-row">
                        <span class="card-icon"><i class="fas fa-location-dot"></i></span>
                        <span class="card-label">Delivery Address</span>
                        <button type="button" class="change-btn" onclick="showAddressPanel()">Change</button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($addresses)): ?>
                            <p class="addr-name">No address selected</p>
                            <p class="addr-detail">Tap change to add your delivery location.</p>
                        <?php else: 
                            $activeAddr = $addresses[0]; 
                        ?>
                            <input type="hidden" name="address_id" value="<?= $activeAddr['id'] ?>" id="selected_addr_id">
                            <p class="addr-name"><?= htmlspecialchars($activeAddr['label'] ?? 'Home') ?></p>
                            <p class="addr-detail">
                                <?= htmlspecialchars($activeAddr['address_line_1']) ?>, <?= htmlspecialchars($activeAddr['city']) ?>, <?= htmlspecialchars($activeAddr['pincode']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. Delivery Slot Card -->
                <div class="card luxury-card">
                    <div class="card-title-row">
                        <span class="card-icon"><i class="fas fa-clock"></i></span>
                        <span class="card-label">Delivery Slot</span>
                    </div>
                    <div class="card-body">
                        <div class="del-mode-toggle" style="display: flex; gap: 16px;">
                            <div class="mode-tile <?= $deliveryType === 'instant' ? 'active' : '' ?>" id="mode-instant" onclick="updateDeliverySlot('instant')">
                                <i class="fas fa-check-circle m-check"></i>
                                <div class="m-icon-box">⚡</div>
                                <strong style="font-family: 'Outfit';">Instant</strong>
                                <span style="font-size: 0.8rem; font-weight: 800; color: #f43f5e; margin-top: 4px;">₹20 Fee</span>
                            </div>
                            <div class="mode-tile <?= $deliveryType === 'scheduled' ? 'active' : '' ?>" id="mode-scheduled" onclick="updateDeliverySlot('scheduled')">
                                <i class="fas fa-check-circle m-check"></i>
                                <div class="m-icon-box">📅</div>
                                <strong style="font-family: 'Outfit';">Scheduled</strong>
                                <span style="font-size: 0.8rem; color: var(--primary); font-weight: 900; margin-top: 4px;">FREE</span>
                            </div>
                        </div>

                        <div id="scheduledSlots" class="scheduled-slots-grid" style="<?= $deliveryType === 'scheduled' ? 'display:grid' : 'display:none' ?>">
                            <?php 
                            $slots = [
                                'Today, 2:00 PM - 4:00 PM',
                                'Today, 4:00 PM - 6:00 PM',
                                'Tomorrow, 8:00 AM - 10:00 AM'
                            ];
                            foreach($slots as $idx => $s): 
                            ?>
                                <div class="slot-mini-tile <?= $idx === 0 ? 'active' : '' ?>" onclick="selectSpecificSlot(this, '<?= $s ?>')">
                                    <?= $s ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <input type="hidden" name="delivery_type" id="inp_del_type" value="<?= $deliveryType ?>">
                        <input type="hidden" name="time_slot" id="inp_time_slot" value="<?= $deliveryType === 'instant' ? 'instant' : 'Today, 2:00 PM - 4:00 PM' ?>">
                    </div>
                </div>

                <!-- 3. Payment Method Card -->
                <div class="card luxury-card">
                    <div class="card-title-row">
                        <span class="card-icon"><i class="fas fa-wallet"></i></span>
                        <span class="card-label">Payment Method</span>
                    </div>
                    <div class="card-body">
                        <!-- Google Pay Option -->
                        <label class="payment-option-label">
                            <input type="radio" name="payment_method" value="google_pay" onchange="updatePayUI(this)">
                            <div class="payment-tile">
                                <div class="pay-logo-box"><img src="https://upload.wikimedia.org/wikipedia/commons/b/b0/Google_Pay_Logo.svg" alt="GPay"></div>
                                <div class="pay-info">
                                    <strong>Google Pay</strong>
                                    <p>.... 8829</p>
                                </div>
                                <div class="selection-check"><i class="fas fa-check-circle"></i></div>
                            </div>
                        </label>

                        <!-- COD Option -->
                        <label class="payment-option-label">
                            <input type="radio" name="payment_method" value="cod" checked onchange="updatePayUI(this)">
                            <div class="payment-tile active">
                                <div class="pay-logo-box"><i class="fas fa-money-bill-wave" style="color: var(--primary); font-size: 1.2rem;"></i></div>
                                <div class="pay-info">
                                    <strong>Cash on Delivery</strong>
                                    <p>Pay at your doorstep</p>
                                </div>
                                <div class="selection-check"><i class="fas fa-check-circle"></i></div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="checkout-right-col">
                <!-- 4. Order Summary Card -->
                <div class="card luxury-card" style="position: sticky; top: 100px;">
                    <div class="card-title-row">
                        <span class="card-icon"><i class="fas fa-shopping-bag"></i></span>
                        <span class="card-label">Order Summary</span>
                    </div>
                    <div class="card-body">
                        <div class="product-summary-list">
                            <?php foreach ($cartItems as $item): ?>
                            <div class="product-item-row">
                                <div class="p-img"><img src="<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['name']) ?>"></div>
                                <div class="p-details">
                                    <strong><?= htmlspecialchars($item['name']) ?></strong>
                                    <span><?= $item['weight'] ?? '500g' ?></span>
                                    <span class="qty-pill">Qty: <?= $item['quantity'] ?></span>
                                </div>
                                <div class="p-price">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pincode Warning Message (Hidden by Default) -->
                        <div id="pincodeWarning" class="pincode-error-card" style="display: none;">
                            <div class="err-icon">📍</div>
                            <div class="err-text">
                                <strong>Not Serviceable</strong>
                                <p>We don't deliver to <span id="invalidPinText"></span> yet. Please select a different address.</p>
                            </div>
                        </div>

                        <div class="bill-details-premium">
                            <div class="b-row"><span>Item Total</span> <span>₹<?php echo number_format($subtotal, 2); ?></span></div>
                            <div class="b-row"><span>Delivery Fee</span> <span id="summDelivery" class="<?php echo $deliveryFee == 0 ? 'free-text' : ''; ?>"><?php echo $deliveryFee > 0 ? '₹' . number_format($deliveryFee, 2) : 'FREE'; ?></span></div>
                            <?php if (isset($discountAmt) && $discountAmt > 0): ?>
                                <div class="b-row" style="color: #10b981; font-weight: 800;"><span>Discount</span> <span>-₹<?php echo number_format($discountAmt, 2); ?></span></div>
                            <?php endif; ?>
                            <div class="b-row"><span>Taxes & Charges</span> <span id="summTaxes">₹<?php echo number_format($taxes, 2); ?></span></div>
                            <div class="b-row total-gold" style="margin-top: 20px; padding-top: 20px;">
                                <span style="font-size: 1rem; font-weight: 700;">Total Amount</span>
                                <strong id="summGrandTotal" style="font-size: 1.5rem; color: var(--primary);">₹<?php echo number_format($grandTotal, 2); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Phone Input Integrated Invisibly or for validation -->
            <input type="hidden" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '9876543210') ?>" id="orderPhone">
        </form>
    </div>

    <!-- Sticky Bottom Luxury -->
    <footer class="sticky-luxury-footer">
        <div class="f-total-box">
            <span>TOTAL PAYABLE</span>
            <strong id="stickyGrandTotal">₹<?php echo number_format($grandTotal, 2); ?></strong>
        </div>
        <div style="display: flex; flex-direction: column; align-items: flex-end;">
            <button type="submit" form="luxuryForm" class="btn-luxury-place">
                Place Order <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </footer>
</div>

<!-- Address Panel (Overlay Support) -->
<div id="addressEditor" class="luxury-address-panel">
    <div class="panel-header">
        <h4>Select Address</h4>
        <button type="button" class="close-panel" onclick="hideAddressPanel()">✕</button>
    </div>
    
    <div class="address-scroll">
        <?php foreach ($addresses as $addr): ?>
            <div class="addr-chip <?= $addr['id'] == ($activeAddr['id'] ?? 0) ? 'active' : '' ?>" onclick="selectAddress(<?= $addr['id'] ?>, '<?= addslashes($addr['label']) ?>', '<?= addslashes($addr['address_line_1']) ?>', '<?= $addr['pincode'] ?>')">
                <i class="fas fa-home"></i>
                <div class="chip-info">
                    <strong><?= htmlspecialchars($addr['label']) ?></strong>
                    <p><?= htmlspecialchars($addr['address_line_1']) ?> (<?= htmlspecialchars($addr['pincode']) ?>)</p>
                </div>
                <?php if ($addr['id'] == ($activeAddr['id'] ?? 0)): ?><i class="fas fa-check-circle check-icon"></i><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="add-new-flat" onclick="location.href='add_address.php?redirect=checkout.php'">+ Add New Address</button>
    </div>
</div>

<style>
.luxury-checkout {
    width: 100%;
    margin: 0;
    max-width: none;
    background: #f8fafc;
    min-height: 100vh;
    padding-bottom: 40px;
    font-family: 'Inter', sans-serif;
}

.pincode-error-card {
    background: #fff1f2;
    border: 1.5px solid #fda4af;
    border-radius: 20px;
    padding: 16px;
    margin: 15px 0;
    display: flex;
    align-items: center;
    gap: 15px;
    animation: shake 0.5s ease;
}

[data-theme="dark"] .pincode-error-card { background: #4c0519; border-color: #9f1239; }

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

.err-icon { font-size: 1.5rem; }
.err-text strong { display: block; color: #e11d48; font-family: 'Outfit'; font-weight: 800; }
.err-text p { font-size: 0.8rem; color: #9f1239; margin-top: 2px; }
[data-theme="dark"] .err-text p { color: #fecdd3; }
.checkout-grid-container {
    display: grid;
    grid-template-columns: 1fr 450px;
    gap: 32px;
    padding: 32px 5%;
}
@media (max-width: 1100px) {
    .checkout-grid-container { grid-template-columns: 1fr; padding: 20px; }
    .checkout-right-col { order: 2; }
    .checkout-left-col { order: 1; }
    .luxury-checkout { max-width: none; }
}

[data-theme="dark"] .luxury-checkout { background: #0f172a; color: #f1f5f9; }

.luxury-header {
    display: flex; align-items: center; padding: 16px 20px; background: #fff;
    position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}
[data-theme="dark"] .luxury-header { background: #1e293b; box-shadow: none; border-bottom: 1px solid #334155; }
.luxury-header h1 { font-family: 'Outfit'; font-size: 1.2rem; font-weight: 800; margin-left: 15px; }
.back-link { background: none; border: none; color: #10b981; font-size: 1.2rem; cursor: pointer; }

.luxury-card {
    margin-bottom: 24px; background: #fff; border-radius: 28px; padding: 28px; border: 1px solid rgba(0,0,0,0.03);
    box-shadow: 0 10px 30px -5px rgba(0,0,0,0.04);
}
[data-theme="dark"] .luxury-card { background: #1e293b; border-color: rgba(255,255,255,0.05); }

.card-title-row { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.card-icon { color: var(--primary); font-size: 1.3rem; }
.card-label { font-family: 'Outfit'; font-weight: 800; font-size: 1.05rem; flex: 1; }
.change-btn { background: none; border: none; color: var(--primary); font-weight: 700; font-size: 0.95rem; cursor: pointer; }

.addr-name { font-weight: 800; font-size: 1rem; margin-bottom: 4px; }
.addr-detail { color: #64748b; font-size: 0.85rem; line-height: 1.5; margin-bottom: 16px; }

.map-preview-v4 {
    height: 130px; background: var(--primary-light); border: 1.5px solid var(--primary-light); border-radius: 20px;
    position: relative; overflow: hidden; cursor: pointer;
}
.grid-layer {
    position: absolute; inset: 0;
    background-image: linear-gradient(var(--primary-light) 1px, transparent 1px), linear-gradient(90deg, var(--primary-light) 1px, transparent 1px);
    background-size: 20px 20px;
}
.pin-marker {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
    width: 16px; height: 16px; background: var(--primary); border: 3px solid #fff; border-radius: 50%;
    box-shadow: 0 0 15px var(--primary-light);
}

.slot-tile {
    display: flex; justify-content: space-between; align-items: center;
    padding: 16px 20px; background: #f0fdf4; border: 1.5px solid #dcfce7; border-radius: 16px;
}
.slot-info strong { font-size: 0.95rem; font-weight: 800; color: var(--primary-dark); }
.slot-info p { font-size: 0.8rem; color: var(--primary); }
.slot-check { color: var(--primary); font-size: 1.2rem; }

.payment-option-label { display: block; margin-bottom: 12px; cursor: pointer; }
.payment-option-label input { display: none; }
.payment-tile { 
    display: flex; align-items: center; gap: 16px; padding: 12px; 
    background: #f8fafc; border: 2px solid transparent; border-radius: 16px; transition: all 0.2s;
}
[data-theme="dark"] .payment-tile { background: #334155; }
.payment-tile.active { border-color: var(--primary); background: var(--primary-light); }
[data-theme="dark"] .payment-tile.active { background: #064e3b22; }

.pay-logo-box { width: 44px; height: 44px; background: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; padding: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
.pay-info { flex: 1; }
.pay-info strong { font-size: 0.95rem; font-weight: 800; display: block; }
.pay-info p { color: #64748b; font-size: 0.8rem; }

.selection-check { color: var(--primary); font-size: 1.2rem; opacity: 0; transition: opacity 0.2s; }
.payment-tile.active .selection-check { opacity: 1; }

.product-item-row { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; }
.p-img { width: 64px; height: 64px; border-radius: 16px; overflow: hidden; background: #f1f5f9; }
.p-img img { width: 100%; height: 100%; object-fit: cover; }
.p-details { flex: 1; }
.p-details strong { font-size: 0.95rem; font-weight: 800; display: block; }
.p-details span { font-size: 0.8rem; color: #64748b; }
.qty-pill { font-weight: 800; color: #1e293b; display: inline-block; margin-top: 4px; }
.p-price { font-family: 'Outfit'; font-weight: 800; font-size: 1rem; }

.bill-details-premium { margin-top: 24px; padding-top: 24px; border-top: 1.5px solid #f1f5f9; }
.b-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.95rem; color: #64748b; font-weight: 500; }
.b-row.total-gold { 
    padding: 20px; border-radius: 20px; background: var(--primary-light); border: none;
    margin-top: 24px; display: flex; align-items: center; justify-content: space-between;
}
[data-theme="dark"] .b-row.total-gold { background: #064e3b33; }
.total-gold strong { font-size: 1.6rem; font-weight: 900; color: var(--primary); }
.total-gold span { font-weight: 800; color: var(--primary); font-size: 1rem; }

/* Delivery Modes */
.del-mode-toggle { display: flex; gap: 12px; margin-bottom: 20px; }
.mode-tile { 
    flex: 1; padding: 24px; border: 2px solid #f1f5f9; border-radius: 24px; 
    cursor: pointer; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    background: #fff; display: flex; flex-direction: column; gap: 8px; align-items: center; text-align: center;
    position: relative; overflow: hidden;
}
[data-theme="dark"] .mode-tile { background: #1e293b; border-color: #334155; }
.mode-tile:hover { transform: translateY(-3px); border-color: var(--primary); }
.mode-tile.active { 
    border-color: var(--primary); background: var(--primary-light); 
    box-shadow: 0 10px 20px -5px var(--primary-light);
}
[data-theme="dark"] .mode-tile.active { background: #064e3b44; border-color: var(--primary); }

.m-icon-box { 
    width: 48px; height: 48px; background: #f8fafc; border-radius: 14px;
    display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
    transition: 0.3s; margin-bottom: 4px;
}
[data-theme="dark"] .m-icon-box { background: #0f172a; }
.mode-tile.active .m-icon-box { background: var(--primary); color: #fff; }

.m-check { 
    position: absolute; top: 12px; right: 12px; color: var(--primary); 
    opacity: 0; transform: scale(0); transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.mode-tile.active .m-check { opacity: 1; transform: scale(1); }
.mode-tile.active .m-check { opacity: 1; transform: scale(1); }

/* Slots Grid */
.scheduled-slots-grid { display: grid; grid-template-columns: 1fr; gap: 10px; margin-top: 15px; border-top: 1px dashed #f1f5f9; padding-top: 15px; }
[data-theme="dark"] .scheduled-slots-grid { border-color: #334155; }
.slot-mini-tile { 
    padding: 12px 16px; border-radius: 12px; background: #f8fafc; border: 1.5px solid #f1f5f9; 
    font-size: 0.85rem; font-weight: 700; color: #475569; cursor: pointer; transition: 0.2s;
}
[data-theme="dark"] .slot-mini-tile { background: #0f172a; border-color: #334155; color: #94a3b8; }
.slot-mini-tile.active { border-color: var(--primary); color: var(--primary); background: #fff; }
[data-theme="dark"] .slot-mini-tile.active { background: #1e293b; }

.sticky-luxury-footer {
    position: sticky; bottom: 20px; 
    width: 90%; max-width: 1400px; margin: 40px auto 20px;
    padding: 24px 48px; border-radius: 32px;
    background: rgba(255,255,255,0.9); backdrop-filter: blur(15px);
    border: 1px solid rgba(0,0,0,0.05);
    display: flex; align-items: center; justify-content: space-between;
    z-index: 2000; box-shadow: 0 20px 50px rgba(0,0,0,0.12);
}
[data-theme="dark"] .sticky-luxury-footer { background: rgba(30,41,59,0.9); border-color: rgba(255,255,255,0.05); }
.f-total-box span { font-size: 0.7rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; display: block; margin-bottom: 2px; }
.f-total-box strong { font-family: 'Outfit'; font-size: 1.5rem; font-weight: 900; }
.btn-luxury-place {
    background: var(--primary); color: #fff; border: none; padding: 14px 28px; border-radius: 16px;
    font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 12px;
    cursor: pointer; box-shadow: 0 8px 20px var(--primary-light);
}

/* Slide Panel */
.luxury-address-panel {
    position: fixed; bottom: 0; left: 50%; transform: translateX(-50%) translateY(100%);
    width: 100%; max-width: 500px; background: #fff; border-radius: 28px 28px 0 0;
    z-index: 3000; padding: 24px; transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 -15px 50px rgba(0,0,0,0.15);
}
[data-theme="dark"] .luxury-address-panel { background: #1e293b; }
.luxury-address-panel.active { transform: translateX(-50%) translateY(0); }
.panel-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.panel-header h4 { font-family: 'Outfit'; font-size: 1.3rem; font-weight: 800; }
.close-panel { background: #f1f5f9; border: none; width: 36px; height: 36px; border-radius: 50%; cursor: pointer; }
[data-theme="dark"] .close-panel { background: #334155; color: #fff; }

.addr-chip { display: flex; align-items: center; gap: 15px; padding: 16px; border: 2px solid #f1f5f9; border-radius: 18px; margin-bottom: 12px; cursor: pointer; }
[data-theme="dark"] .addr-chip { border-color: #334155; }
.addr-chip.active { border-color: var(--primary); background: var(--primary-light); }
[data-theme="dark"] .addr-chip.active { background: #064e3b22; }
.chip-info { flex: 1; }
.chip-info strong { display: block; font-size: 0.95rem; }
.chip-info p { font-size: 0.8rem; color: #64748b; }
.check-icon { color: var(--primary); font-size: 1.2rem; }
.add-new-flat { width: 100%; padding: 16px; border: 1.5px dashed var(--primary); color: var(--primary); background: none; border-radius: 18px; font-weight: 700; cursor: pointer; }
</style>


<!-- HTML End -->

<!-- Loader Overlay -->
<div id="globalLoader"><div class="spin-circle"></div></div>

<script>
function showAddressPanel() {
    document.getElementById('addressEditor').classList.add('active');
}

function hideAddressPanel() {
    document.getElementById('addressEditor').classList.remove('active');
}

function selectAddress(id, label, line1, pincode) {
    // Update hidden input
    document.getElementById('selected_addr_id').value = id;
    
    // Update UI Card
    const card = document.querySelector('.luxury-card .card-body');
    card.querySelector('.addr-name').innerText = label;
    card.querySelector('.addr-detail').innerText = line1 + (pincode ? ", " + pincode : "");
    
    // Check Pincode Serviceability
    validatePincode(pincode);

    // Update active state in panel
    document.querySelectorAll('.addr-chip').forEach(c => c.classList.remove('active'));
    event.currentTarget.classList.add('active');
    
    hideAddressPanel();
}

const serviceablePincodes = <?= $serviceablePincodesJson ?>;

function validatePincode(pin) {
    const warning = document.getElementById('pincodeWarning');
    const placeBtn = document.querySelector('.btn-luxury-place');
    const stickyGrand = document.getElementById('stickyGrandTotal');

    if (!pin) return;
    pin = pin.toString().trim();

    if (!serviceablePincodes.includes(pin)) {
        warning.style.display = 'flex';
        document.getElementById('invalidPinText').innerText = pin;
        placeBtn.disabled = true;
        placeBtn.style.opacity = '0.5';
        placeBtn.style.cursor = 'not-allowed';
        placeBtn.innerHTML = 'Not Serviceable';
    } else {
        warning.style.display = 'none';
        placeBtn.disabled = false;
        placeBtn.style.opacity = '1';
        placeBtn.style.cursor = 'pointer';
        placeBtn.innerHTML = 'Place Order <i class="fas fa-chevron-right"></i>';
    }
}

// Initial check on page load
document.addEventListener('DOMContentLoaded', () => {
    const initialPin = "<?= $activeAddr['pincode'] ?? '' ?>";
    if (initialPin) validatePincode(initialPin);
    
    // Check for backend error in URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('error') === 'not_serviceable') {
        alert("Sorry, we don't deliver to " + urlParams.get('pin') + " yet.");
    }
});

function updatePayUI(radio) {
    document.querySelectorAll('.payment-tile').forEach(t => t.classList.remove('active'));
    radio.nextElementSibling.classList.add('active'); 
}

function updateDeliverySlot(type) {
    document.getElementById('inp_del_type').value = type;
    document.querySelectorAll('.mode-tile').forEach(t => t.classList.remove('active'));
    
    // Delivery pricing logic
    const subtotal = <?= $subtotal ?>;
    const taxes = <?= $taxes ?>;
    const pkg = <?= $packaging ?>;
    const instantFee = <?= $instantFee ?>;
    const scheduledFee = <?= $scheduledFee ?>;
    const isOfferValid = <?= $isOfferValid ? 'true' : 'false' ?>;

    let fee = (type === 'instant' ? instantFee : scheduledFee);
    if (isOfferValid && type === 'scheduled') fee = 0;
    let total = subtotal + fee + taxes + pkg;

    // Update UI
    document.getElementById('summDelivery').innerText = fee > 0 ? '₹' + fee : 'FREE';
    document.getElementById('summDelivery').className = fee > 0 ? '' : 'free-text';
    document.getElementById('summGrandTotal').innerText = '₹' + total.toLocaleString();
    document.getElementById('stickyGrandTotal').innerText = '₹' + total.toLocaleString();

    // Toggle slot grid
    const grid = document.getElementById('scheduledSlots');
    if (type === 'scheduled') {
        document.querySelectorAll('.mode-tile')[1].classList.add('active');
        grid.style.display = 'grid';
        const firstSlot = grid.querySelector('.slot-mini-tile');
        if (firstSlot) firstSlot.click();
    } else {
        document.querySelectorAll('.mode-tile')[0].classList.add('active');
        grid.style.display = 'none';
        document.getElementById('inp_time_slot').value = 'instant';
    }
}

function selectSpecificSlot(el, val) {
    document.querySelectorAll('.slot-mini-tile').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('inp_time_slot').value = val;
}

function validateFinalOrder() {
    const addrId = document.getElementById('selected_addr_id').value;
    const phone = document.getElementById('orderPhone').value;
    
    if (!addrId) {
        alert("Please select a delivery address.");
        return false;
    }
    if (!phone || phone.length < 10) {
        alert("Please ensure your contact number is valid in your profile.");
        return false;
    }
    
    toggleLoader(true);
    return true;
}

function toggleLoader(show) {
    document.getElementById('globalLoader').classList.toggle('active', show);
}

// Map logic removed since preview is static grid for now to match image exactly
// If user needs full map functionality back, we can reintegrate it into the 'Add New' flow
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
