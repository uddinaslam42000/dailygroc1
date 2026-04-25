<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'msg' => 'Please login to submit a review.']);
    exit;
}

$userId = $_SESSION['user']['id'];
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'submit_review':
        $productId = intval($_POST['product_id'] ?? 0);
        $rating = intval($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($productId <= 0 || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'msg' => 'Invalid rating or product.']);
            break;
        }

        // Check if already reviewed
        $stmt = $pdo->prepare("SELECT id FROM dg_reviews WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'msg' => 'You have already reviewed this product.']);
            break;
        }

        $stmt = $pdo->prepare("INSERT INTO dg_reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$userId, $productId, $rating, $comment])) {
            echo json_encode(['success' => true, 'msg' => 'Review submitted successfully!']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Failed to save review.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'msg' => 'Invalid action.']);
}
