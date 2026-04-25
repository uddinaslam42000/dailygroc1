<?php
/**
 * Billing System Migration
 * Adds support for two types of bills: 'delivery' and 'counter'
 */
require_once __DIR__ . '/includes/config.php';

try {
    echo "Starting Billing System Migration...\n";

    // 1. Add order_type to dg_orders
    echo "Modifying dg_orders table...\n";
    $pdo->exec("ALTER TABLE dg_orders 
        ADD COLUMN IF NOT EXISTS order_type ENUM('delivery', 'counter') DEFAULT 'delivery' AFTER contact_phone,
        ADD COLUMN IF NOT EXISTS vendor_id INT NULL AFTER user_id,
        ADD COLUMN IF NOT EXISTS invoice_number VARCHAR(30) NULL AFTER order_type
    ");
    
    // Add Foreign Key for vendor_id if it doesn't exist
    // We'll wrap in a try-catch in case it already exists or there's an issue
    try {
        $pdo->exec("ALTER TABLE dg_orders ADD CONSTRAINT fk_orders_vendor FOREIGN KEY (vendor_id) REFERENCES dg_vendors(id) ON DELETE SET NULL");
    } catch(PDOException $e) {
         // Ignore if constraint exists
    }

    // 2. Create dg_invoices table
    echo "Creating dg_invoices table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS dg_invoices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        invoice_number VARCHAR(30) NOT NULL UNIQUE,
        bill_type ENUM('delivery', 'counter') DEFAULT 'delivery',
        vendor_id INT NULL,
        customer_name VARCHAR(100) NULL,
        customer_phone VARCHAR(20) NULL,
        subtotal DECIMAL(10,2) DEFAULT 0.00,
        delivery_fee DECIMAL(10,2) DEFAULT 0.00,
        taxes DECIMAL(10,2) DEFAULT 0.00,
        discount DECIMAL(10,2) DEFAULT 0.00,
        grand_total DECIMAL(10,2) DEFAULT 0.00,
        payment_method VARCHAR(50) DEFAULT 'cod',
        payment_status ENUM('paid', 'pending', 'failed') DEFAULT 'pending',
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES dg_orders(id) ON DELETE CASCADE,
        FOREIGN KEY (vendor_id) REFERENCES dg_vendors(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Backfill existing orders
    echo "Backfilling existing orders into dg_invoices...\n";
    $stmt = $pdo->query("SELECT * FROM dg_orders WHERE invoice_number IS NULL OR invoice_number = ''");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $currentDate = date('Y');
    
    $updateOrderStmt = $pdo->prepare("UPDATE dg_orders SET order_type = 'delivery', invoice_number = ? WHERE id = ?");
    $insertInvoiceStmt = $pdo->prepare("INSERT INTO dg_invoices 
        (order_id, invoice_number, bill_type, customer_phone, subtotal, delivery_fee, taxes, grand_total, payment_method, payment_status, created_at) 
        VALUES (?, ?, 'delivery', ?, ?, ?, ?, ?, ?, 'pending', ?)");

    foreach ($orders as $order) {
        $invoiceNum = 'INV-' . $currentDate . '-' . str_pad($order['id'], 5, '0', STR_PAD_LEFT);
        
        $updateOrderStmt->execute([$invoiceNum, $order['id']]);
        
        // Ensure discount is calculated from old logic if needed, but we don't have discount column in dg_orders.
        // We'll calculate it from grand_total difference if necessary, else 0
        $calculatedGrand = floatval($order['subtotal']) + floatval($order['delivery_fee']) + floatval($order['taxes']) + floatval($order['packaging']);
        $discount = $calculatedGrand - floatval($order['grand_total']);
        if ($discount < 0) $discount = 0; // Sanity check

        $insertInvoiceStmt->execute([
            $order['id'],
            $invoiceNum,
            $order['contact_phone'],
            $order['subtotal'],
            $order['delivery_fee'],
            $order['taxes'],
            $order['grand_total'],
            $order['payment_method'],
            $order['created_at']
        ]);
    }

    echo "Migration completed successfully!\n";

} catch (Exception $e) {
    echo "Error during migration: " . $e->getMessage() . "\n";
}
