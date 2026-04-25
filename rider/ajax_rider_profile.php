<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['rider']['id'];
$action = $_POST['action'] ?? '';

header('Content-Type: application/json');

switch ($action) {
    case 'update_profile':
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $vehicle_type = $_POST['vehicle_type'] ?? '';
        $vehicle_number = $_POST['vehicle_number'] ?? '';
        $vehicle_model = $_POST['vehicle_model'] ?? '';
        $account_holder = $_POST['account_holder'] ?? '';
        $account_number = $_POST['account_number'] ?? '';
        $ifsc_code = $_POST['ifsc_code'] ?? '';
        $bank_name = $_POST['bank_name'] ?? '';

        $stmt = $pdo->prepare("UPDATE dg_riders SET 
            name = ?, email = ?, vehicle_type = ?, vehicle_number = ?, 
            vehicle_model = ?, account_holder = ?, account_number = ?, 
            ifsc_code = ?, bank_name = ? 
            WHERE id = ?");
        
        if ($stmt->execute([
            $name, $email, $vehicle_type, $vehicle_number, 
            $vehicle_model, $account_holder, $account_number, 
            $ifsc_code, $bank_name, $rider_id
        ])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database update failed']);
        }
        break;

    case 'upload_profile_photo':
        if (!isset($_FILES['photo'])) {
            echo json_encode(['error' => 'No file uploaded']);
            exit;
        }

        $file = $_FILES['photo'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'profile_' . $rider_id . '_' . time() . '.' . $ext;
        $target = __DIR__ . '/../uploads/rider_docs/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $target)) {
            $stmt = $pdo->prepare("UPDATE dg_riders SET profile_photo = ? WHERE id = ?");
            $stmt->execute([$filename, $rider_id]);
            echo json_encode(['success' => true, 'filename' => $filename]);
        } else {
            echo json_encode(['error' => 'File move failed']);
        }
        break;

    case 'upload_document':
        $doc_type = $_POST['doc_type'] ?? '';
        if (!isset($_FILES['document']) || empty($doc_type)) {
            echo json_encode(['error' => 'No file or doc type']);
            exit;
        }

        $file = $_FILES['document'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $doc_type . '_' . $rider_id . '_' . time() . '.' . $ext;
        $target = __DIR__ . '/../uploads/rider_docs/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $target)) {
            // Check if document entry exists
            $stmt = $pdo->prepare("SELECT id FROM dg_rider_documents WHERE rider_id = ? AND doc_type = ?");
            $stmt->execute([$rider_id, $doc_type]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE dg_rider_documents SET file_path = ?, status = 'pending' WHERE id = ?");
                $stmt->execute([$filename, $existing['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO dg_rider_documents (rider_id, doc_type, file_path, status) VALUES (?, ?, ?, 'pending')");
                $stmt->execute([$rider_id, $doc_type, $filename]);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'File move failed']);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
