<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'includes/config.php';
require 'includes/mailer.php';

$to = 'uddinaslam420@gmail.com';
$orderId = 38;

echo "Attempting to send invoice for Order ID: $orderId to $to...\n";

try {
    $result = sendInvoiceEmail($to, $orderId, $pdo);
    if ($result) {
        echo "SUCCESS: Email sent.\n";
    } else {
        echo "FAILURE: sendInvoiceEmail returned false.\n";
    }
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
