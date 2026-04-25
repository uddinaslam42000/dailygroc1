<?php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

// Check permission (assuming admin for simplicity)
if (!isset($_SESSION['admin_user'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add' || $action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $parent_id = intval($_POST['parent_id'] ?? 0);
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $description = $_POST['description'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $icon = $_POST['icon_emoji'] ?? '';

    if (!$name || !$slug) {
        echo json_encode(['success' => false, 'msg' => 'Name and Slug are required']);
        exit;
    }

    // Check slug uniqueness for other categories
    $stmt = $pdo->prepare("SELECT id FROM dg_categories WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'msg' => 'Slug already exists']);
        exit;
    }

    // Handle Icon/Image Upload
    $imagePath = '';
    if (isset($_FILES['icon_file']) && $_FILES['icon_file']['error'] == 0) {
        if ($_FILES['icon_file']['size'] > 5000000) {
            echo json_encode(['success' => false, 'msg' => 'Category icon exceeds 5MB limit.']);
            exit;
        }
        $uploadDir = '../../images/categories/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        $ext = pathinfo($_FILES['icon_file']['name'], PATHINFO_EXTENSION);
        $fileName = $slug . '-' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['icon_file']['tmp_name'], $uploadDir . $fileName)) {
            $imagePath = '/images/categories/' . $fileName;
        }
    }

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO dg_categories (name, slug, parent_id, sort_order, description, status, icon, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $parent_id, $sort_order, $description, $status, $icon, $imagePath]);
            $newId = $pdo->lastInsertId();
            $msg = 'Category added successfully!';
        } else {
            if ($imagePath) {
                $stmt = $pdo->prepare("UPDATE dg_categories SET name=?, slug=?, parent_id=?, sort_order=?, description=?, status=?, icon=?, image=? WHERE id=?");
                $stmt->execute([$name, $slug, $parent_id, $sort_order, $description, $status, $icon, $imagePath, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE dg_categories SET name=?, slug=?, parent_id=?, sort_order=?, description=?, status=?, icon=? WHERE id=?");
                $stmt->execute([$name, $slug, $parent_id, $sort_order, $description, $status, $icon, $id]);
            }
            $newId = $id;
            $msg = 'Category updated successfully!';
        }

        echo json_encode([
            'success' => true,
            'msg' => $msg,
            'category' => [
                'id' => $newId,
                'name' => $name,
                'slug' => $slug,
                'icon' => $icon,
                'image' => $imagePath,
                'sort_order' => $sort_order
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Database error: ' . $e->getMessage()]);
    }
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    try {
        // Check if category has products
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_products WHERE category_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'msg' => 'Cannot delete: Category has products']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM dg_categories WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'msg' => 'Category deleted!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'msg' => 'Delete failed: ' . $e->getMessage()]);
    }
}
?>
