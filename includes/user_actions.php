<?php
/**
 * AJAX handler for user profile and address management
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user']['id'];
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'update_profile':
        $name  = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';

        // Check unique for others
        $stmt = $pdo->prepare("SELECT id FROM dg_users WHERE (email = ? OR phone = ?) AND id != ?");
        $stmt->execute([$email, $phone, $userId]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'msg' => 'Email or Phone already in use by another account.']);
            break;
        }

        $stmt = $pdo->prepare("UPDATE dg_users SET name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $userId]);
        
        // Update session
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['phone'] = $phone;
        
        echo json_encode(['success' => true, 'msg' => 'Profile updated!']);
        break;

    case 'upload_photo':
        if (!isset($_FILES['photo'])) {
            echo json_encode(['success' => false, 'msg' => 'No file uploaded']);
            break;
        }
        
        $file = $_FILES['photo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'msg' => 'Invalid file type.']);
            break;
        }
        
        if ($file['size'] > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'msg' => 'File too large (max 2MB).']);
            break;
        }
        
        $fileName = 'user_' . $userId . '_' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/../uploads/profiles/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            // Remove old photo
            if ($_SESSION['user']['profile_photo']) {
                @unlink($uploadDir . basename($_SESSION['user']['profile_photo']));
            }
            
            $path = '/uploads/profiles/' . $fileName;
            $stmt = $pdo->prepare("UPDATE dg_users SET profile_photo = ? WHERE id = ?");
            $stmt->execute([$path, $userId]);
            
            $_SESSION['user']['profile_photo'] = $path;
            echo json_encode(['success' => true, 'path' => $path]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Upload failed.']);
        }
        break;

    case 'change_password':
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        
        $stmt = $pdo->prepare("SELECT password_hash FROM dg_users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!password_verify($current, $user['password_hash'])) {
            echo json_encode(['success' => false, 'msg' => 'Current password incorrect.']);
            break;
        }
        
        if (strlen($new) < 8) {
            echo json_encode(['success' => false, 'msg' => 'New password too short.']);
            break;
        }
        
        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare("UPDATE dg_users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $userId]);
        
        echo json_encode(['success' => true, 'msg' => 'Password changed successfully!']);
        break;

    case 'add_address':
    case 'edit_address':
        $label    = $_POST['label'] ?? 'Home';
        $line1    = $_POST['address_line_1'] ?? '';
        $line2    = $_POST['address_line_2'] ?? '';
        $city     = $_POST['city'] ?? '';
        $state    = $_POST['state'] ?? '';
        $pincode  = trim($_POST['pincode'] ?? '');
        $isDefault = isset($_POST['is_default']) && $_POST['is_default'] === 'true' ? 1 : 0;
        $addressId = $_POST['address_id'] ?? null;
        $lat      = $_POST['lat'] ?? null;
        $lng      = $_POST['lng'] ?? null;
        $phone    = $_POST['phone'] ?? '';
        $altPhone = $_POST['alt_phone'] ?? '';

        if ($isDefault) {
            $pdo->prepare("UPDATE dg_addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
        }

        if ($action === 'add_address') {
            $stmt = $pdo->prepare("INSERT INTO dg_addresses (user_id, label, address_line_1, address_line_2, city, state, pincode, is_default, lat, lng, phone, alt_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $label, $line1, $line2, $city, $state, $pincode, $isDefault, $lat, $lng, $phone, $altPhone]);
        } else {
            $stmt = $pdo->prepare("UPDATE dg_addresses SET label = ?, address_line_1 = ?, address_line_2 = ?, city = ?, state = ?, pincode = ?, is_default = ?, lat = ?, lng = ?, phone = ?, alt_phone = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$label, $line1, $line2, $city, $state, $pincode, $isDefault, $lat, $lng, $phone, $altPhone, $addressId, $userId]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'delete_address':
        $addressId = $_POST['address_id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM dg_addresses WHERE id = ? AND user_id = ?");
        $stmt->execute([$addressId, $userId]);
        echo json_encode(['success' => true]);
        break;

    case 'set_default_address':
        $addressId = $_POST['address_id'] ?? 0;
        $pdo->prepare("UPDATE dg_addresses SET is_default = 0 WHERE user_id = ?")->execute([$userId]);
        $pdo->prepare("UPDATE dg_addresses SET is_default = 1 WHERE id = ? AND user_id = ?")->execute([$addressId, $userId]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'msg' => 'Invalid action']);
}
