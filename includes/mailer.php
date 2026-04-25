<?php
/**
 * Professional Mailer Helper for Daily Groc
 * Uses PHPMailer for secure Gmail SMTP delivery
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

function sendOTPEmail($to, $otp) {
    global $db_settings;

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $db_settings['smtp_host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $db_settings['smtp_username'] ?? '';
        $mail->Password   = $db_settings['smtp_password'] ?? '';
        $mail->SMTPSecure = ($db_settings['smtp_encryption'] ?? 'tls') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $db_settings['smtp_port'] ?? 587;

        // Force UTF-8
        $mail->CharSet = 'UTF-8';

        // Recipients
        $fromName = $db_settings['smtp_from_name'] ?? 'Daily Groc';
        $mail->setFrom($mail->Username, $fromName);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Verify your email — $fromName";
        $mail->Body    = "
        <div style=\"font-family: 'Inter', sans-serif; padding: 40px; background: #f8fafc; border-radius: 24px; color: #1e293b; max-width: 500px; margin: auto; border: 1px solid #e2e8f0;\">
            <div style=\"margin-bottom: 24px;\">
                <img src=\"" . BASE_URL . "images/logo.png\" alt=\"Daily Groc\" style=\"height: 40px; width: auto; display: block;\">
            </div>
            <h3 style=\"margin-top: 24px; font-size: 20px; color: #0f172a;\">Verify your account</h3>
            <p style=\"font-size: 16px; line-height: 1.6; color: #475569;\">Welcome to Daily Groc! Use the code below to complete your registration and start your journey with us.</p>
            
            <div style=\"font-size: 36px; font-weight: 800; color: #10b981; letter-spacing: 10px; text-align: center; background: #ffffff; padding: 24px; border-radius: 16px; border: 2px solid #10b981; margin: 32px 0; box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.1);\">$otp</div>
            
            <p style=\"font-size: 14px; color: #64748b;\">This code will expire in 15 minutes. If you didn't request this, you can safely ignore this email.</p>
            <hr style=\"border: none; border-top: 1px solid #e2e8f0; margin: 32px 0;\">
            <div style=\"font-size: 12px; color: #94a3b8; text-align: center;\">
                Sent with ❤️ from Daily Groc Team.
            </div>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendResetEmail($to, $token) {
    global $db_settings;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $db_settings['smtp_host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $db_settings['smtp_username'] ?? '';
        $mail->Password   = $db_settings['smtp_password'] ?? '';
        $mail->SMTPSecure = ($db_settings['smtp_encryption'] ?? 'tls') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $db_settings['smtp_port'] ?? 587;

        $mail->CharSet = 'UTF-8';

        $fromName = $db_settings['smtp_from_name'] ?? 'Daily Groc';
        $mail->setFrom($mail->Username, $fromName);
        $mail->addAddress($to);

        $resetLink = BASE_URL . "reset_password.php?token=" . $token;

        $mail->isHTML(true);
        $mail->Subject = "Reset your password — $fromName";
        $mail->Body    = "
        <div style=\"font-family: 'Inter', sans-serif; padding: 40px; background: #f8fafc; border-radius: 24px; color: #1e293b; max-width: 500px; margin: auto; border: 1px solid #e2e8f0;\">
            <div style=\"margin-bottom: 24px;\">
                <img src=\"" . BASE_URL . "images/logo.png\" alt=\"Daily Groc\" style=\"height: 40px; width: auto; display: block;\">
            </div>
            <h3 style=\"margin-top: 24px; font-size: 20px; color: #0f172a;\">Password Reset Request</h3>
            <p style=\"font-size: 16px; line-height: 1.6; color: #475569;\">We received a request to reset your password. Click the button below to secure your account:</p>
            
            <div style=\"text-align: center; margin: 32px 0;\">
                <a href=\"$resetLink\" style=\"background: #10b981; color: white; padding: 16px 32px; border-radius: 12px; font-weight: 700; text-decoration: none; display: inline-block; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);\">Reset Password</a>
            </div>
            
            <p style=\"font-size: 14px; color: #64748b;\">This link will expire in 1 hour. If you didn't request a password reset, please ignore this email.</p>
            <p style=\"font-size: 12px; color: #94a3b8; word-break: break-all; margin-top: 20px;\">If button doesn't work, copy-paste this link: <br> $resetLink</p>
            <hr style=\"border: none; border-top: 1px solid #e2e8f0; margin: 32px 0;\">
            <div style=\"font-size: 12px; color: #94a3b8; text-align: center;\">
                Sent with ❤️ from Daily Groc Team.
            </div>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendInvoiceEmail($to, $orderId, $pdo) {
    global $db_settings;

    $stmt = $pdo->prepare("SELECT i.*, o.order_number, o.address_text, o.created_at as order_date 
                           FROM dg_invoices i 
                           JOIN dg_orders o ON i.order_id = o.id 
                           WHERE o.id = ?");
    $stmt->execute([$orderId]);
    $invoice = $stmt->fetch();

    if (!$invoice) return false;

    $stmtItems = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
    $stmtItems->execute([$orderId]);
    $items = $stmtItems->fetchAll();

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $db_settings['smtp_host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $db_settings['smtp_username'] ?? '';
        $mail->Password   = $db_settings['smtp_password'] ?? '';
        $mail->SMTPSecure = ($db_settings['smtp_encryption'] ?? 'tls') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $db_settings['smtp_port'] ?? 587;

        $mail->CharSet = 'UTF-8';

        $fromName = $db_settings['smtp_from_name'] ?? 'Daily Groc';
        $mail->setFrom($mail->Username, $fromName);
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = "Invoice for your Order #" . $invoice['order_number'] . " — " . $fromName;
        
        $invoiceLink = BASE_URL . "invoice.php?order_id=" . $orderId;
        
        $itemsHtml = '';
        foreach ($items as $item) {
            $itemsHtml .= "
                <tr>
                    <td style=\"padding: 12px; border-bottom: 1px solid #f1f5f9; color: #334155;\">
                        <div style=\"font-weight: 600; font-size: 14px;\">" . htmlspecialchars($item['product_name']) . "</div>
                    </td>
                    <td style=\"padding: 12px; border-bottom: 1px solid #f1f5f9; text-align: center; color: #64748b; font-size: 14px;\">" . $item['quantity'] . "</td>
                    <td style=\"padding: 12px; border-bottom: 1px solid #f1f5f9; text-align: right; color: #334155; font-size: 14px;\">₹" . number_format($item['price'], 2) . "</td>
                    <td style=\"padding: 12px; border-bottom: 1px solid #f1f5f9; text-align: right; color: #0f172a; font-size: 14px; font-weight: 700;\">₹" . number_format($item['price'] * $item['quantity'], 2) . "</td>
                </tr>
            ";
        }

        $mail->Body = "
        <div style=\"background-color: #f8fafc; padding: 40px 20px; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.5;\">
            <div style=\"max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); border: 1px solid #e2e8f0;\">
                
                <!-- Brand Header -->
                <div style=\"padding: 40px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); text-align: center;\">
                    <img src=\"" . BASE_URL . "images/logo.png\" alt=\"Daily Groc\" style=\"height: 50px; width: auto; margin-bottom: 20px; filter: brightness(0) invert(1);\">
                    <h1 style=\"color: #ffffff; margin: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px;\">Payment Confirmed!</h1>
                    <p style=\"color: rgba(255, 255, 255, 0.9); margin: 8px 0 0; font-size: 16px;\">Here is your digital invoice for order #" . $invoice['order_number'] . "</p>
                </div>

                <div style=\"padding: 40px;\">
                    <!-- Quick Info -->
                    <div style=\"display: table; width: 100%; border-bottom: 2px dashed #e2e8f0; padding-bottom: 30px; margin-bottom: 30px;\">
                        <div style=\"display: table-cell; width: 50%;\">
                            <p style=\"margin: 0; color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em;\">Invoice ID</p>
                            <p style=\"margin: 4px 0 0; color: #0f172a; font-size: 15px; font-weight: 700;\">" . $invoice['invoice_number'] . "</p>
                        </div>
                        <div style=\"display: table-cell; width: 50%; text-align: right;\">
                            <p style=\"margin: 0; color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em;\">Order Date</p>
                            <p style=\"margin: 4px 0 0; color: #0f172a; font-size: 15px; font-weight: 700;\">" . date('d M Y, h:i A', strtotime($invoice['order_date'])) . "</p>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <table style=\"width: 100%; border-collapse: collapse; margin-bottom: 30px;\">
                        <thead>
                            <tr style=\"background-color: #f8fafc;\">
                                <th style=\"padding: 12px; text-align: left; color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; border-bottom: 2px solid #e2e8f0; letter-spacing: 0.05em;\">Product Delivery</th>
                                <th style=\"padding: 12px; text-align: center; color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; border-bottom: 2px solid #e2e8f0; letter-spacing: 0.05em;\">Qty</th>
                                <th style=\"padding: 12px; text-align: right; color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; border-bottom: 2px solid #e2e8f0; letter-spacing: 0.05em;\">Price</th>
                                <th style=\"padding: 12px; text-align: right; color: #64748b; font-size: 11px; text-transform: uppercase; font-weight: 700; border-bottom: 2px solid #e2e8f0; letter-spacing: 0.05em;\">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            $itemsHtml
                        </tbody>
                    </table>

                    <!-- Summary Table -->
                    <div style=\"margin-left: auto; width: 100%; max-width: 280px;\">
                        <table style=\"width: 100%; border-collapse: collapse;\">
                            <tr>
                                <td style=\"padding: 8px 0; color: #64748b; font-size: 14px;\">Subtotal:</td>
                                <td style=\"padding: 8px 0; text-align: right; color: #0f172a; font-size: 14px; font-weight: 600;\">₹" . number_format($invoice['subtotal'], 2) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding: 8px 0; color: #64748b; font-size: 14px;\">Delivery Fee:</td>
                                <td style=\"padding: 8px 0; text-align: right; color: #0f172a; font-size: 14px; font-weight: 600;\">₹" . number_format($invoice['delivery_fee'], 2) . "</td>
                            </tr>
                            <tr>
                                <td style=\"padding: 8px 0; color: #64748b; font-size: 14px;\">Taxes (GST):</td>
                                <td style=\"padding: 8px 0; text-align: right; color: #0f172a; font-size: 14px; font-weight: 600;\">₹" . number_format($invoice['taxes'], 2) . "</td>
                            </tr>
                            " . ($invoice['discount'] > 0 ? "
                            <tr>
                                <td style=\"padding: 8px 0; color: #ef4444; font-size: 14px;\">Coupon Discount:</td>
                                <td style=\"padding: 8px 0; text-align: right; color: #ef4444; font-size: 14px; font-weight: 600;\">-₹" . number_format($invoice['discount'], 2) . "</td>
                            </tr>" : "") . "
                            <tr>
                                <td style=\"padding: 16px 0; border-top: 2px solid #f1f5f9; color: #10b981; font-weight: 800; font-size: 18px;\">Grand Total:</td>
                                <td style=\"padding: 16px 0; border-top: 2px solid #f1f5f9; text-align: right; color: #10b981; font-weight: 800; font-size: 22px;\">₹" . number_format($invoice['grand_total'], 2) . "</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Payment Details Card -->
                    <div style=\"margin-top: 40px; padding: 25px; background: #f0fdf4; border-radius: 20px; border: 1px solid #dcfce7;\">
                        <div style=\"display: flex; align-items: center; gap: 12px;\">
                             <div style=\"font-size: 14px; color: #166534; font-weight: 700;\">💳 Payment Method</div>
                        </div>
                        <div style=\"margin-top: 8px; font-size: 16px; color: #065f46; font-weight: 800; text-transform: uppercase;\">" . htmlspecialchars($invoice['payment_method']) . "</div>
                        <div style=\"margin-top: 4px; font-size: 12px; color: #15803d; font-weight: 500;\">Transaction Status: " . strtoupper($invoice['payment_status']) . "</div>
                    </div>

                    <div style=\"text-align: center; margin-top: 40px;\">
                        <a href=\"$invoiceLink\" style=\"display: inline-block; background-color: #10b981; color: #ffffff; padding: 18px 40px; border-radius: 16px; font-weight: 700; text-decoration: none; font-size: 16px; box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3);\">Download PDF Invoice</a>
                    </div>
                </div>

                <!-- Footer -->
                <div style=\"padding: 30px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; text-align: center;\">
                    <p style=\"color: #64748b; font-size: 13px; margin: 0;\">Deliver to: <span style=\"color: #0f172a; font-weight: 600;\">" . htmlspecialchars($invoice['address_text']) . "</span></p>
                    <p style=\"color: #94a3b8; font-size: 11px; margin: 20px 0 0;\">© " . date('Y') . " Daily Groc Enterprise. All rights reserved.<br>123 Grocery Lane, Digital Hub. If you didn't make this purchase, contact us.</p>
                </div>
            </div>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Invoice Error: " . $mail->ErrorInfo);
        return false;
    }
}
