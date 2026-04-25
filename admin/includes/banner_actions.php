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
    $title = $_POST['title'] ?? '';
    $subtitle = $_POST['subtitle'] ?? '';
    $link = $_POST['link'] ?? '';
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $status = $_POST['status'] ?? 'active';

    $imagePath = '';
    // Handle optional file upload for edit, required for add
    if (isset($_FILES['slide']) && $_FILES['slide']['error'] === 0) {
        if ($_FILES['slide']['size'] > 5000000) {
            echo json_encode(['success' => false, 'msg' => 'Banner image exceeds 5MB limit.']);
            exit;
        }
        $uploadDir = '../../assets/img/banners/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $ext = strtolower(pathinfo($_FILES['slide']['name'], PATHINFO_EXTENSION));
        $allowed = ['webp', 'svg', 'jpg', 'jpeg', 'png'];
        
        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'msg' => 'Unsupported format']);
            exit;
        }

        $fileName = 'banner_' . time() . '_' . rand(100, 999) . '.' . $ext;
        if (move_uploaded_file($_FILES['slide']['tmp_name'], $uploadDir . $fileName)) {
            $imagePath = '/assets/img/banners/' . $fileName;
        }
    }

    try {
        if ($action === 'add') {
            if (!$imagePath) {
                echo json_encode(['success' => false, 'msg' => 'Image is required for new slides']);
                exit;
            }
            $stmt = $pdo->prepare("INSERT INTO dg_banners (image, title, subtitle, link, sort_order, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$imagePath, $title, $subtitle, $link, $sort_order, $status]);
            echo json_encode(['success' => true, 'msg' => 'Slide uploaded successfully!']);
        } else {
            // Edit
            if ($imagePath) {
                $stmt = $pdo->prepare("UPDATE dg_banners SET image = ?, title = ?, subtitle = ?, link = ?, sort_order = ?, status = ? WHERE id = ?");
                $stmt->execute([$imagePath, $title, $subtitle, $link, $sort_order, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE dg_banners SET title = ?, subtitle = ?, link = ?, sort_order = ?, status = ? WHERE id = ?");
                $stmt->execute([$title, $subtitle, $link, $sort_order, $status, $id]);
            }
            echo json_encode(['success' => true, 'msg' => 'Slide updated successfully!']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Database error: ' . $e->getMessage()]);
    }
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM dg_banners WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'msg' => 'Slide deleted successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Delete failed: ' . $e->getMessage()]);
    }
}
?>
