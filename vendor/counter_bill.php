<?php
$pageTitle = "Counter Billing (POS)";
require_once __DIR__ . '/includes/header.php'; // Includes vendor session check

$vendorId = $_SESSION['vendor']['id'];

// Handle AJAX requests for POS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'search_products') {
        $q = $_POST['query'] ?? '';
        $stmt = $pdo->prepare("SELECT id, name, price, stock_qty FROM dg_products WHERE vendor_id = ? AND status = 'active' AND name LIKE ? LIMIT 10");
        $stmt->execute([$vendorId, "%$q%"]);
        echo json_encode(['success' => true, 'products' => $stmt->fetchAll()]);
        exit;
    }
    
    if ($_POST['action'] === 'create_bill') {
        try {
            $pdo->beginTransaction();
            
            $customerName = $_POST['customer_name'] ?? 'Walk-in Customer';
            $customerPhone = $_POST['customer_phone'] ?? '';
            $items = json_decode($_POST['items'], true);
            $paymentMethod = $_POST['payment_method'] ?? 'cash';
            
            if (empty($items)) throw new Exception("No items in cart.");
            
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += floatval($item['price']) * intval($item['quantity']);
            }
            
            $taxes = round($subtotal * 0.05, 2); // Flat 5% tax or logic based
            $grandTotal = $subtotal + $taxes;
            
            $orderNumber = 'POS' . strtoupper(substr(md5(uniqid(microtime(), true)), 0, 8));
            
            // Insert into dg_orders as order_type = 'counter'
            $stmt = $pdo->prepare("INSERT INTO dg_orders 
                (vendor_id, order_number, order_type, contact_phone, delivery_type, subtotal, delivery_fee, taxes, grand_total, payment_method, status) 
                VALUES (?, ?, 'counter', ?, 'instant', ?, 0, ?, ?, ?, 'delivered')");
            $stmt->execute([
                $vendorId, $orderNumber, $customerPhone, $subtotal, $taxes, $grandTotal, $paymentMethod
            ]);
            $orderId = $pdo->lastInsertId();
            
            $invoiceNum = 'INV-' . date('Y') . '-' . str_pad($orderId, 5, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE dg_orders SET invoice_number = ? WHERE id = ?")->execute([$invoiceNum, $orderId]);
            
            // Insert into dg_invoices
            $stmtInvoice = $pdo->prepare("INSERT INTO dg_invoices 
                (order_id, invoice_number, bill_type, vendor_id, customer_name, customer_phone, subtotal, delivery_fee, taxes, grand_total, payment_method, payment_status) 
                VALUES (?, ?, 'counter', ?, ?, ?, ?, 0, ?, ?, ?, 'paid')");
            $stmtInvoice->execute([
                $orderId, $invoiceNum, $vendorId, $customerName, $customerPhone, $subtotal, $taxes, $grandTotal, $paymentMethod
            ]);
            
            $stmtItem = $pdo->prepare("INSERT INTO dg_order_items (order_id, product_id, vendor_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                $stmtItem->execute([$orderId, $item['id'], $vendorId, $item['name'], $item['quantity'], $item['price']]);
                
                // Deduct stock
                $pdo->prepare("UPDATE dg_products SET stock_qty = stock_qty - ?, in_stock = IF(stock_qty <= ?, 0, 1) WHERE id = ?")
                    ->execute([$item['quantity'], $item['quantity'], $item['id']]);
            }
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'order_id' => $orderId, 'invoice' => $invoiceNum]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}
?>

<div class="pos-container">
    <div class="pos-header">
        <h2>Counter Billing (POS)</h2>
    </div>

    <div class="pos-layout">
        <!-- Products Section -->
        <div class="pos-products">
            <div class="search-bar">
                <input type="text" id="productSearch" placeholder="Search products by name..." class="form-control" onkeyup="searchProducts(this.value)">
            </div>
            
            <div class="product-grid" id="productGrid">
                <!-- Products loaded here -->
            </div>
        </div>

        <!-- Cart Section -->
        <div class="pos-cart">
            <div class="cart-header">
                <h3>Current Bill</h3>
            </div>
            
            <div class="customer-info">
                <input type="text" id="customerName" placeholder="Customer Name (Optional)" class="form-control mb-2">
                <input type="text" id="customerPhone" placeholder="Phone Number (Optional)" class="form-control">
            </div>

            <div class="cart-items" id="cartItems">
                <!-- Cart items list -->
            </div>

            <div class="cart-summary">
                <div class="summary-row"><span>Subtotal:</span> <span id="billSubtotal">₹0.00</span></div>
                <div class="summary-row"><span>Tax (5%):</span> <span id="billTax">₹0.00</span></div>
                <div class="summary-row grand-total"><span>Total:</span> <span id="billTotal">₹0.00</span></div>
            </div>

            <div class="payment-methods">
                <label><input type="radio" name="payment_method" value="cash" checked> Cash</label>
                <label><input type="radio" name="payment_method" value="upi"> UPI/GPay</label>
                <label><input type="radio" name="payment_method" value="card"> Card</label>
            </div>

            <button class="btn btn-primary generate-bill-btn" onclick="generateBill()">Generate Bill & Print</button>
        </div>
    </div>
</div>

<style>
.pos-container { padding: 20px; height: calc(100vh - 100px); display: flex; flex-direction: column; color: var(--dark); }
.pos-header { margin-bottom: 20px; color: #fff; }
.pos-layout { display: flex; gap: 20px; flex: 1; min-height: 0; }
.pos-products { flex: 2; display: flex; flex-direction: column; background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
.pos-cart { flex: 1; background: #fff; padding: 20px; border-radius: 12px; display: flex; flex-direction: column; box-shadow: 0 4px 6px rgba(0,0,0,0.05); color: #333; }

.form-control { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; outline: none; transition: 0.3s; background: #fafafa; color: #333; }
.form-control:focus { border-color: var(--primary); background: #fff; }

.product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; overflow-y: auto; margin-top: 15px; padding-right: 5px; }
.product-card { border: 1px solid #eee; padding: 15px; border-radius: 8px; cursor: pointer; transition: 0.2s; text-align: center; background: #fff; color: #333; }
.product-card:hover { border-color: var(--primary); box-shadow: 0 4px 12px rgba(16,185,129,0.1); transform: translateY(-2px); }
.product-card h4 { font-size: 14px; margin: 0 0 10px 0; color: #333; }
.product-card p { color: var(--primary); font-weight: bold; margin: 0; }
.product-card small { display: block; color: #888; font-size: 11px; margin-top: 5px; }

.cart-header h3 { margin-top: 0; margin-bottom: 20px; color: #333; font-weight: 600; border-bottom: 1px solid #eee; padding-bottom: 10px; }
.customer-info { margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px dashed #ccc; }
.customer-info input { margin-bottom: 10px; }
.cart-items { flex: 1; overflow-y: auto; margin-bottom: 15px; padding-right: 5px; }
.cart-item { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding: 10px 0; }
.cart-item-name { flex: 1; font-size: 14px; font-weight: 500; color: #333; }
.cart-item-controls { display: flex; align-items: center; gap: 10px; color: #333; }
.qty-btn { background: #eee; border: none; width: 28px; height: 28px; border-radius: 6px; cursor: pointer; font-weight: bold; color: #333; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
.qty-btn:hover { background: #e0e0e0; color: var(--primary); }

.cart-summary { background: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 15px; border: 1px solid #eee; }
.summary-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: #555; }
.grand-total { font-weight: bold; font-size: 18px; border-top: 1px solid #ddd; padding-top: 10px; margin-top: 5px; color: var(--primary); }

.payment-methods { display: flex; gap: 15px; margin-bottom: 20px; border-top: 1px dashed #ccc; padding-top: 15px; }
.payment-methods label { display: flex; align-items: center; gap: 6px; cursor: pointer; font-size: 14px; color: #444; }

.generate-bill-btn { width: 100%; padding: 15px; font-size: 16px; border-radius: 8px; border: none; background: var(--primary); color: white; cursor: pointer; font-weight: bold; transition: 0.3s; }
.generate-bill-btn:hover { background: var(--secondary); }

/* Scrollbar styles for the pos areas */
.product-grid::-webkit-scrollbar, .cart-items::-webkit-scrollbar { width: 6px; }
.product-grid::-webkit-scrollbar-track, .cart-items::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 4px; }
.product-grid::-webkit-scrollbar-thumb, .cart-items::-webkit-scrollbar-thumb { background: #ccc; border-radius: 4px; }
.product-grid::-webkit-scrollbar-thumb:hover, .cart-items::-webkit-scrollbar-thumb:hover { background: #999; }
</style>

<script>
let cart = [];

function searchProducts(query) {
    if (query.length < 2) return;
    
    const formData = new FormData();
    formData.append('action', 'search_products');
    formData.append('query', query);
    
    fetch('counter_bill.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const grid = document.getElementById('productGrid');
                grid.innerHTML = '';
                res.products.forEach(p => {
                    grid.innerHTML += `
                        <div class="product-card" onclick="addToCart(${p.id}, '${p.name.replace(/'/g, "\\'")}', ${p.price})">
                            <h4>${p.name}</h4>
                            <p>₹${p.price}</p>
                            <small>Stock: ${p.stock_qty}</small>
                        </div>
                    `;
                });
            }
        });
}

function addToCart(id, name, price) {
    const existing = cart.find(i => i.id === id);
    if (existing) {
        existing.quantity++;
    } else {
        cart.push({ id, name, price: parseFloat(price), quantity: 1 });
    }
    renderCart();
}

function updateQty(id, delta) {
    const item = cart.find(i => i.id === id);
    if (item) {
        item.quantity += delta;
        if (item.quantity <= 0) {
            cart = cart.filter(i => i.id !== id);
        }
        renderCart();
    }
}

function renderCart() {
    const container = document.getElementById('cartItems');
    container.innerHTML = '';
    
    let subtotal = 0;
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        
        container.innerHTML += `
            <div class="cart-item">
                <div class="cart-item-name">${item.name}</div>
                <div class="cart-item-controls">
                    <button class="qty-btn" onclick="updateQty(${item.id}, -1)">-</button>
                    <span>${item.quantity}</span>
                    <button class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                    <div style="width: 60px; text-align: right;">₹${itemTotal.toFixed(2)}</div>
                </div>
            </div>
        `;
    });
    
    const tax = subtotal * 0.05;
    const total = subtotal + tax;
    
    document.getElementById('billSubtotal').innerText = '₹' + subtotal.toFixed(2);
    document.getElementById('billTax').innerText = '₹' + tax.toFixed(2);
    document.getElementById('billTotal').innerText = '₹' + total.toFixed(2);
}

function generateBill() {
    if (cart.length === 0) {
        alert('Cart is empty!');
        return;
    }
    
    const btn = document.querySelector('.generate-bill-btn');
    btn.disabled = true;
    btn.innerText = 'Processing...';
    
    const formData = new FormData();
    formData.append('action', 'create_bill');
    formData.append('customer_name', document.getElementById('customerName').value);
    formData.append('customer_phone', document.getElementById('customerPhone').value);
    formData.append('payment_method', document.querySelector('input[name="payment_method"]:checked').value);
    formData.append('items', JSON.stringify(cart));
    
    fetch('counter_bill.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                // Clear cart
                cart = [];
                renderCart();
                document.getElementById('customerName').value = '';
                document.getElementById('customerPhone').value = '';
                
                // Open invoice in new tab for thermal printing
                window.open('../invoice.php?order_id=' + res.order_id + '&format=thermal', '_blank');
            } else {
                alert('Error: ' + res.message);
            }
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerText = 'Generate Bill & Print';
        });
}

// Initial load
searchProducts('');
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
