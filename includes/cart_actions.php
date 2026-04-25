<?php
/**
 * Cart AJAX handler — add, remove, update
 * POST: action=add|remove|update, product_id, quantity
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$action    = $_POST['action'] ?? '';
$productId = intval($_POST['product_id'] ?? 0);
$quantity  = intval($_POST['quantity'] ?? 1);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$productId] = ['quantity' => $quantity];
        }
        echo json_encode(['success' => true, 'cartCount' => getCartCount(), 'msg' => 'Added to Cart!']);
        break;

    case 'update':
        $delta = intval($_POST['delta'] ?? 0);
        
        if (!isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] = ['quantity' => 0];
        }
        
        if ($delta !== 0) {
            $_SESSION['cart'][$productId]['quantity'] += $delta;
        } else {
            $_SESSION['cart'][$productId]['quantity'] = $quantity;
        }
        
        $newQty = $_SESSION['cart'][$productId]['quantity'];
        
        if ($newQty < 1) {
            unset($_SESSION['cart'][$productId]);
            $newQty = 0;
        }
        
        echo json_encode([
            'success' => true, 
            'cartCount' => getCartCount(), 
            'newQty' => $newQty
        ]);
        break;

    case 'remove':
        unset($_SESSION['cart'][$productId]);
        echo json_encode(['success' => true, 'cartCount' => getCartCount()]);
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true, 'cartCount' => 0]);
        break;

    case 'set_delivery':
        $_SESSION['delivery_type'] = $_POST['type'] ?? 'instant';
        echo json_encode(['success' => true]);
        break;


    default:
        echo json_encode(['success' => false, 'msg' => 'Invalid action']);
}
