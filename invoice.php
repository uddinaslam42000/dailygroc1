<?php
require_once __DIR__ . '/includes/config.php';

$orderId = $_GET['order_id'] ?? null;
$invoiceNum = $_GET['invoice'] ?? null;

if ($orderId) {
    $stmt = $pdo->prepare("SELECT i.*, o.order_number, o.address_text, o.delivery_type, o.created_at as order_date, v.shop_name, v.shop_address, v.phone as vendor_phone, v.gst_number
                           FROM dg_invoices i 
                           JOIN dg_orders o ON i.order_id = o.id
                           LEFT JOIN dg_vendors v ON i.vendor_id = v.id
                           WHERE o.id = ?");
    $stmt->execute([$orderId]);
} elseif ($invoiceNum) {
    $stmt = $pdo->prepare("SELECT i.*, o.order_number, o.address_text, o.delivery_type, o.created_at as order_date, v.shop_name, v.shop_address, v.phone as vendor_phone, v.gst_number
                           FROM dg_invoices i 
                           JOIN dg_orders o ON i.order_id = o.id
                           LEFT JOIN dg_vendors v ON i.vendor_id = v.id
                           WHERE i.invoice_number = ?");
    $stmt->execute([$invoiceNum]);
} else {
    die("Invoice not found");
}

$invoice = $stmt->fetch();
if (!$invoice) die("Invoice not found");

// Fetch items
$stmtItems = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
$stmtItems->execute([$invoice['order_id']]);
$items = $stmtItems->fetchAll();

$isThermal = isset($_GET['format']) && $_GET['format'] === 'thermal';

// Basic site/vendor info
$brandName = $invoice['shop_name'] ?? 'Daily Groc';
$brandAddress = $invoice['shop_address'] ?? '123 Grocery St, Tech Park, City, 560001';
$brandPhone = $invoice['vendor_phone'] ?? '+91 98765 43210';
$brandGST = $invoice['gst_number'] ?? 'GSTIN27XXXXX1234';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice - <?= htmlspecialchars($invoice['invoice_number']) ?></title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
            background: #f4f4f4;
        }
        .invoice-wrapper {
            margin: 20px auto;
            background: #fff;
            padding: 40px;
            max-width: 800px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
        .brand h1 { margin: 0; font-size: 24px; color: #10b981; }
        .brand p { margin: 2px 0; font-size: 14px; color: #666; }
        .invoice-details { text-align: right; }
        .invoice-details h2 { margin: 0; font-size: 28px; color: #333; text-transform: uppercase; }
        .invoice-details p { margin: 2px 0; font-size: 14px; }
        
        .bill-to-section { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .bill-box { width: 48%; }
        .bill-box h3 { margin: 0 0 10px 0; font-size: 16px; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        .bill-box p { margin: 4px 0; font-size: 14px; line-height: 1.5; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background: #f9f9f9; font-weight: bold; color: #333; }
        td.right, th.right { text-align: right; }
        
        .totals-section { width: 40%; margin-left: auto; }
        .totals-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee; font-size: 14px; }
        .totals-row.grand-total { font-size: 18px; font-weight: bold; border-bottom: none; border-top: 2px solid #333; margin-top: 10px; padding-top: 10px; }
        
        .footer { margin-top: 40px; text-align: center; font-size: 12px; color: #777; border-top: 1px solid #eee; padding-top: 20px; }

        .print-btn { display: block; width: 150px; margin: 20px auto; padding: 10px; background: #10b981; color: white; text-align: center; text-decoration: none; border-radius: 5px; font-weight: bold; }

        /* Thermal Printing Specific Styles */
        <?php if ($isThermal): ?>
        body { background: #fff; }
        .invoice-wrapper { margin: 0; padding: 10px; max-width: 300px; box-shadow: none; font-family: monospace; font-size: 12px; }
        .header { flex-direction: column; text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .brand h1 { font-size: 18px; color: #000; }
        .invoice-details { text-align: center; margin-top: 10px; }
        .invoice-details h2 { font-size: 16px; color: #000; }
        .bill-to-section { flex-direction: column; margin-bottom: 10px; }
        .bill-box { width: 100%; margin-bottom: 10px; }
        .bill-box h3 { font-size: 12px; border-bottom: 1px dashed #000; }
        th, td { padding: 4px 2px; font-size: 11px; border-bottom: 1px dashed #ccc; }
        .totals-section { width: 100%; margin-top: 10px; }
        .totals-row.grand-total { border-top: 1px dashed #000; font-size: 14px; }
        .footer { font-size: 10px; border-top: 1px dashed #000; margin-top: 15px; }
        .print-btn { display: none; }
        <?php endif; ?>

        @media print {
            body { background: #fff; }
            .invoice-wrapper { margin: 0; box-shadow: none; padding: 0; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

<a href="javascript:window.print()" class="print-btn">Print Invoice</a>

<div class="invoice-wrapper">
    <div class="header">
        <div class="brand">
            <h1><?= htmlspecialchars($brandName) ?></h1>
            <p><?= htmlspecialchars($brandAddress) ?></p>
            <p>Phone: <?= htmlspecialchars($brandPhone) ?></p>
            <p>GSTIN: <?= htmlspecialchars($brandGST) ?></p>
        </div>
        <div class="invoice-details">
            <h2>INVOICE</h2>
            <p><strong>Invoice #:</strong> <?= htmlspecialchars($invoice['invoice_number']) ?></p>
            <p><strong>Date:</strong> <?= date('d M Y, h:i A', strtotime($invoice['created_at'])) ?></p>
            <p><strong>Order #:</strong> <?= htmlspecialchars($invoice['order_number']) ?></p>
            <p><strong>Type:</strong> <?= ucfirst($invoice['bill_type']) ?></p>
        </div>
    </div>

    <div class="bill-to-section">
        <div class="bill-box">
            <h3>Billed To</h3>
            <p><strong><?= htmlspecialchars($invoice['customer_name'] ?? 'Guest Customer') ?></strong></p>
            <p><?= htmlspecialchars($invoice['customer_phone'] ?? 'N/A') ?></p>
        </div>
        <?php if ($invoice['bill_type'] === 'delivery' && !empty($invoice['address_text'])): ?>
        <div class="bill-box">
            <h3>Delivery Address</h3>
            <p><?= nl2br(htmlspecialchars($invoice['address_text'])) ?></p>
            <p><strong>Type:</strong> <?= ucfirst($invoice['delivery_type']) ?></p>
        </div>
        <?php endif; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th class="right">Qty</th>
                <th class="right">Price</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td class="right"><?= $item['quantity'] ?></td>
                <td class="right">₹<?= number_format($item['price'], 2) ?></td>
                <td class="right">₹<?= number_format($item['quantity'] * $item['price'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals-section">
        <div class="totals-row">
            <span>Subtotal</span>
            <span>₹<?= number_format($invoice['subtotal'], 2) ?></span>
        </div>
        <?php if ($invoice['delivery_fee'] > 0): ?>
        <div class="totals-row">
            <span>Delivery Fee</span>
            <span>₹<?= number_format($invoice['delivery_fee'], 2) ?></span>
        </div>
        <?php endif; ?>
        <div class="totals-row">
            <span>Taxes (GST)</span>
            <span>₹<?= number_format($invoice['taxes'], 2) ?></span>
        </div>
        <?php if ($invoice['discount'] > 0): ?>
        <div class="totals-row" style="color: #10b981;">
            <span>Discount</span>
            <span>-₹<?= number_format($invoice['discount'], 2) ?></span>
        </div>
        <?php endif; ?>
        <div class="totals-row grand-total">
            <span>Grand Total</span>
            <span>₹<?= number_format($invoice['grand_total'], 2) ?></span>
        </div>
        <div class="totals-row">
            <span>Payment Method</span>
            <span style="text-transform: uppercase;">
                <?= htmlspecialchars($invoice['payment_method']) ?>
                (<?= ucfirst($invoice['payment_status']) ?>)
            </span>
        </div>
    </div>

    <div class="footer">
        <p>Thank you for shopping with <?= htmlspecialchars($brandName) ?>!</p>
        <p>For support, please contact us at support@dailygroc.com.</p>
    </div>
</div>

<?php if ($isThermal): ?>
<script>
    window.onload = function() {
        window.print();
    };
</script>
<?php endif; ?>

</body>
</html>
