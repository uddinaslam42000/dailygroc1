<?php
require 'includes/config.php';
$orderId = 38;
$invoiceNum = 'TEST-INV-123';
$orderPhone = '1234567890';
$subtotal = 1000;
$deliveryFee = 50;
$taxes = 50;
$discountAmt = 0;
$grandTotal = 1100;
$paymentMethod = 'cod';

try {
    $stmtInvoice = $pdo->prepare("INSERT INTO dg_invoices 
        (order_id, invoice_number, bill_type, customer_phone, subtotal, delivery_fee, taxes, discount, grand_total, payment_method, payment_status) 
        VALUES (?, ?, 'delivery', ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmtInvoice->execute([
        $orderId, $invoiceNum, $orderPhone, 
        $subtotal, $deliveryFee, $taxes, $discountAmt, max(0, $grandTotal), $paymentMethod
    ]);
    echo "INSERT SUCCESSFUL\n";
} catch (Exception $e) {
    echo "INSERT FAILED: " . $e->getMessage() . "\n";
}
