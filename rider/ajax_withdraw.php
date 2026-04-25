<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['rider'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['rider']['id'];
$amount = $_POST['amount'] ?? 0;

if ($amount < 100) {
    echo json_encode(['success' => false, 'error' => 'Minimum withdrawal is ₹100']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Double check balance
    $stmt = $pdo->prepare("SELECT wallet_balance FROM dg_riders WHERE id = ? FOR UPDATE");
    $stmt->execute([$rider_id]);
    $current_balance = $stmt->fetchColumn();

    if ($amount > $current_balance) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Insufficient balance']);
        exit;
    }

    // 2. Deduct from wallet
    $stmt = $pdo->prepare("UPDATE dg_riders SET wallet_balance = wallet_balance - ? WHERE id = ?");
    $stmt->execute([$amount, $rider_id]);

    // 3. Create withdrawal request
    $stmt = $pdo->prepare("INSERT INTO dg_rider_withdrawals (rider_id, amount, status) VALUES (?, ?, 'pending')");
    $stmt->execute([$rider_id, $amount]);

    $pdo->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
