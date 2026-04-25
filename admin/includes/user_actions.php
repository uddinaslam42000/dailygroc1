<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_user']) || $_SESSION['admin_user']['role'] !== 'admin') {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add' || $action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if (!$name || !$email) {
        echo json_encode(['success' => false, 'msg' => 'Name and Email are required']);
        exit;
    }

    // Check email uniqueness
    $stmt = $pdo->prepare("SELECT id FROM dg_users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'msg' => 'Email already registered']);
        exit;
    }

    try {
        if ($action === 'add') {
            if (!$password) {
                echo json_encode(['success' => false, 'msg' => 'Password is required for new users']);
                exit;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO dg_users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'user', ?)");
            $stmt->execute([$name, $email, $phone, $hash, $status]);
            echo json_encode(['success' => true, 'msg' => 'User created successfully!']);
        } else {
            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE dg_users SET name=?, email=?, phone=?, password_hash=?, status=? WHERE id=?");
                $stmt->execute([$name, $email, $phone, $hash, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE dg_users SET name=?, email=?, phone=?, status=? WHERE id=?");
                $stmt->execute([$name, $email, $phone, $status, $id]);
            }
            echo json_encode(['success' => true, 'msg' => 'User updated successfully!']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Database error: ' . $e->getMessage()]);
    }
}

if ($action === 'toggle_status') {
    $id = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    try {
        $stmt = $pdo->prepare("UPDATE dg_users SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        echo json_encode(['success' => true, 'msg' => 'Status updated to ' . $status]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Update failed']);
    }
}
?>
