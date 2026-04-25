<?php
require_once __DIR__ . '/../includes/config.php';

// Authentication Check (must happen before any output)
if (!isset($_SESSION['admin_user']) || ($_SESSION['admin_user']['role'] ?? '') !== 'admin') {
    header('Location: /admin/login.php');
    exit;
}

// Handle status update
if (isset($_POST['update_rider_status'])) {
    $stmt = $pdo->prepare("UPDATE dg_riders SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['rider_id']]);
    header('Location: /admin/riders.php?msg=Rider status updated');
    exit;
}

// Handle Add Rider
if (isset($_POST['add_rider'])) {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = password_hash($_POST['password'] ?? '123456', PASSWORD_DEFAULT);
    $v_type = $_POST['vehicle_type'] ?? '';
    $v_num = $_POST['vehicle_number'] ?? '';
    $pan = $_POST['pan_number'] ?? '';
    $aadhar = $_POST['aadhar_number'] ?? '';
    $voter = $_POST['voter_id'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO dg_riders (name, phone, email, password, vehicle_type, vehicle_number, pan_number, aadhar_number, voter_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')");
        $stmt->execute([$name, $phone, $email, $password, $v_type, $v_num, $pan, $aadhar, $voter]);
        $rider_id = $pdo->lastInsertId();

        // Handle File Uploads
        $uploadDir = __DIR__ . '/../uploads/rider_docs/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $docs = [
            'license' => 'license', 
            'vehicle_reg' => 'bike_document', 
            'id_proof' => 'photo_id',
            'pan_card' => 'pan_card_img'
        ];
        
        foreach ($docs as $db_key => $form_key) {
            if (isset($_FILES[$form_key]) && $_FILES[$form_key]['error'] == 0) {
                $ext = pathinfo($_FILES[$form_key]['name'], PATHINFO_EXTENSION);
                $filename = $db_key . '_' . $rider_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES[$form_key]['tmp_name'], $uploadDir . $filename)) {
                    $stmt = $pdo->prepare("INSERT INTO dg_rider_documents (rider_id, doc_type, file_path, status) VALUES (?, ?, ?, 'verified')");
                    $stmt->execute([$rider_id, $db_key, $filename]);
                }
            }
        }

        // Handle Additional Dynamic Documents
        if (isset($_FILES['add_doc_files'])) {
            $add_names = $_POST['add_doc_names'];
            foreach ($_FILES['add_doc_files']['tmp_name'] as $i => $tmp_name) {
                if ($_FILES['add_doc_files']['error'][$i] == 0) {
                    $doc_label = !empty($add_names[$i]) ? $add_names[$i] : 'Additional Doc ' . ($i+1);
                    $db_key = strtolower(preg_replace('/[^a-z0-9]/i', '_', $doc_label));
                    $ext = pathinfo($_FILES['add_doc_files']['name'][$i], PATHINFO_EXTENSION);
                    $filename = $db_key . '_' . $rider_id . '_' . time() . '_' . $i . '.' . $ext;
                    
                    if (move_uploaded_file($tmp_name, $uploadDir . $filename)) {
                        $stmt = $pdo->prepare("INSERT INTO dg_rider_documents (rider_id, doc_type, file_path, status) VALUES (?, ?, ?, 'verified')");
                        $stmt->execute([$rider_id, $db_key, $filename]);
                    }
                }
            }
        }

        $pdo->commit();
        header('Location: /admin/riders.php?msg=New rider added successfully');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = "Error adding rider: " . $e->getMessage();
    }
}

// Handle Edit Rider
if (isset($_POST['edit_rider'])) {
    $rider_id = $_POST['rider_id'];
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $v_type = $_POST['vehicle_type'] ?? '';
    $v_num = $_POST['vehicle_number'] ?? '';
    $pan = $_POST['pan_number'] ?? '';
    $aadhar = $_POST['aadhar_number'] ?? '';
    $voter = $_POST['voter_id'] ?? '';
    $status = $_POST['status'] ?? 'pending';

    try {
        $pdo->beginTransaction();

        $sql = "UPDATE dg_riders SET name = ?, phone = ?, email = ?, vehicle_type = ?, vehicle_number = ?, pan_number = ?, aadhar_number = ?, voter_id = ?, status = ?";
        $params = [$name, $phone, $email, $v_type, $v_num, $pan, $aadhar, $voter, $status];

        if (!empty($_POST['password'])) {
            $sql .= ", password = ?";
            $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }

        $sql .= " WHERE id = ?";
        $params[] = $rider_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $uploadDir = __DIR__ . '/../uploads/rider_docs/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        // Update Profile Photo
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
            $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $rider_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadDir . $filename)) {
                $pdo->prepare("UPDATE dg_riders SET profile_photo = ? WHERE id = ?")->execute([$filename, $rider_id]);
            }
        }

        // Update Specific Documents
        $edit_docs = [
            'license' => 'edit_license', 
            'vehicle_reg' => 'edit_bike_document', 
            'id_proof' => 'edit_photo_id',
            'pan_card' => 'edit_pan_card_img'
        ];
        foreach ($edit_docs as $db_key => $form_key) {
            if (isset($_FILES[$form_key]) && $_FILES[$form_key]['error'] == 0) {
                $ext = pathinfo($_FILES[$form_key]['name'], PATHINFO_EXTENSION);
                $filename = $db_key . '_' . $rider_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES[$form_key]['tmp_name'], $uploadDir . $filename)) {
                    // Check if exists
                    $check = $pdo->prepare("SELECT id FROM dg_rider_documents WHERE rider_id = ? AND doc_type = ?");
                    $check->execute([$rider_id, $db_key]);
                    if ($res = $check->fetch()) {
                        $pdo->prepare("UPDATE dg_rider_documents SET file_path = ?, status = 'verified' WHERE id = ?")->execute([$filename, $res['id']]);
                    } else {
                        $pdo->prepare("INSERT INTO dg_rider_documents (rider_id, doc_type, file_path, status) VALUES (?, ?, ?, 'verified')")->execute([$rider_id, $db_key, $filename]);
                    }
                }
            }
        }

        // Handle Additional Dynamic Documents for Edit
        if (isset($_FILES['add_doc_files'])) {
            $add_names = $_POST['add_doc_names'];
            foreach ($_FILES['add_doc_files']['tmp_name'] as $i => $tmp_name) {
                if ($_FILES['add_doc_files']['error'][$i] == 0) {
                    $doc_label = !empty($add_names[$i]) ? $add_names[$i] : 'Additional Doc ' . ($i+1);
                    $db_key = strtolower(preg_replace('/[^a-z0-9]/i', '_', $doc_label));
                    $ext = pathinfo($_FILES['add_doc_files']['name'][$i], PATHINFO_EXTENSION);
                    $filename = $db_key . '_' . $rider_id . '_' . time() . '_' . $i . '.' . $ext;
                    
                    if (move_uploaded_file($tmp_name, $uploadDir . $filename)) {
                        $pdo->prepare("INSERT INTO dg_rider_documents (rider_id, doc_type, file_path, status) VALUES (?, ?, ?, 'verified')")->execute([$rider_id, $db_key, $filename]);
                    }
                }
            }
        }

        $pdo->commit();
        header('Location: /admin/riders.php?msg=Rider updated successfully');
        exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = "Error updating rider: " . $e->getMessage();
    }
}

$riders = $pdo->query("SELECT * FROM dg_riders ORDER BY id DESC")->fetchAll();

$pageTitle = 'Manage Riders';
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
            <h3>Manage Riders</h3>
        </div>
        <div style="display: flex; gap: 12px; align-items: center;">
            <div class="header-search">
                <input type="text" id="riderSearch" onkeyup="filterRiders()" placeholder="Name or Phone..." class="form-control" style="width: 200px; padding: 10px 16px; border-radius: 12px; border: 1px solid var(--border); background: var(--bg); color: var(--text);">
            </div>
            <select id="statusFilter" onchange="filterRiders()" class="form-control" style="padding: 10px; border-radius: 12px; width: 140px; border: 1px solid var(--border); background: var(--bg); color: var(--text);">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
            <button onclick="openAddRiderModal()" class="btn btn-primary" style="padding: 10px 20px; border-radius: 12px; height: 42px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus"></i> Add Rider
            </button>
        </div>
    </div>
    
    <table class="admin-table" id="ridersTable">
        <thead>
            <tr>
                <th>Rider</th>
                <th>Contact</th>
                <th>Vehicle</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($riders as $r): ?>
            <tr>
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <?php if($r['profile_photo']): ?>
                            <img src="/uploads/rider_docs/<?= $r['profile_photo'] ?>" style="width:40px; height:40px; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <div style="width:40px; height:40px; border-radius:50%; background:#eee; display:flex; align-items:center; justify-content:center;"><i class="fas fa-user"></i></div>
                        <?php endif; ?>
                        <strong><?= htmlspecialchars($r['name']) ?></strong>
                    </div>
                </td>
                <td>
                    <?= htmlspecialchars($r['email']) ?><br>
                    <small><?= htmlspecialchars($r['phone']) ?></small>
                </td>
                <td>
                    <?= strtoupper($r['vehicle_type']) ?><br>
                    <small><?= htmlspecialchars($r['vehicle_number']) ?></small>
                </td>
                <td>
                    <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                        <input type="hidden" name="rider_id" value="<?= $r['id'] ?>">
                        <select name="status" onchange="this.form.submit()" style="padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; border: 1px solid var(--border); background: var(--bg); color: var(--text); font-weight: 600;">
                            <option value="pending" <?= $r['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= $r['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= $r['status'] == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            <option value="deactivated" <?= $r['status'] == 'deactivated' ? 'selected' : '' ?>>Deactivated</option>
                        </select>
                        <input type="hidden" name="update_rider_status" value="1">
                    </form>
                </td>
                <td><?= date('d M, Y', strtotime($r['created_at'])) ?></td>
                <td>
                    <div style="display:flex; gap:8px;">
                        <button onclick="viewDocs(<?= $r['id'] ?>, '<?= addslashes($r['name']) ?>')" class="btn" style="background:var(--bg); border:1px solid var(--border); padding:8px; border-radius:8px; cursor:pointer;" title="Documents">📜</button>
                        <button onclick="openEditRiderModal(<?= $r['id'] ?>)" class="btn" style="background:var(--bg); border:1px solid var(--border); padding:8px; border-radius:8px; cursor:pointer;" title="Edit Profile">✏️</button>
                        <a href="/admin/rider_details.php?id=<?= $r['id'] ?>" class="btn" style="background:var(--bg); border:1px solid var(--border); padding:8px; border-radius:8px; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;" title="View Details">👁️</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal for Editing Rider -->
<div id="editRiderModal" style="display:none; position:fixed; z-index:1100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter: blur(8px); padding: 20px;">
    <div style="background:var(--bg-card); padding:32px; border-radius:24px; max-width:800px; width:100%; max-height: 90vh; position:relative; overflow-y: auto; border: 1px solid var(--border); box-shadow: var(--shadow-lg);">
        <button onclick="closeEditRiderModal()" style="position:absolute; right:20px; top:20px; border:none; background:var(--bg); width:36px; height:36px; border-radius:50%; font-size:1.2rem; cursor:pointer; color:var(--text-muted); transition: all 0.2s;">&times;</button>
        <h3 style="margin-bottom: 25px; color: var(--text); display: flex; align-items: center; gap: 12px;">
            <i class="fas fa-user-edit" style="color: var(--primary);"></i> Edit Rider Profile
        </h3>
        
        <form method="POST" id="editRiderForm" enctype="multipart/form-data">
            <input type="hidden" name="edit_rider" value="1">
            <input type="hidden" name="rider_id" id="edit_rider_id">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <!-- Basic Info Segment -->
                <div style="grid-column: span 2; padding: 10px 0; border-bottom: 1px solid var(--border); margin-bottom: 10px;">
                    <strong style="font-size: 0.85rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Account Information</strong>
                </div>

                <div class="form-group">
                    <label>FULL NAME</label>
                    <input type="text" name="name" id="edit_name" required class="form-control">
                </div>
                <div class="form-group">
                    <label>PHONE NUMBER</label>
                    <input type="text" name="phone" id="edit_phone" required class="form-control">
                </div>
                <div class="form-group">
                    <label>EMAIL ADDRESS</label>
                    <input type="email" name="email" id="edit_email" required class="form-control">
                </div>
                <div class="form-group">
                    <label>ACCOUNT STATUS</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="pending">Pending Review</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="deactivated">Deactivated</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>NEW PASSWORD <small style="font-weight: 400; opacity: 0.7;">(leave blank to keep current)</small></label>
                    <input type="password" name="password" placeholder="Leave empty for no change" class="form-control">
                </div>

                <!-- Vehicle Segment -->
                <div style="grid-column: span 2; padding: 10px 0; border-bottom: 1px solid var(--border); margin: 15px 0 10px 0;">
                    <strong style="font-size: 0.85rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Vehicle & Identity</strong>
                </div>

                <div class="form-group">
                    <label>VEHICLE TYPE</label>
                    <select name="vehicle_type" id="edit_vehicle_type" class="form-control">
                        <option value="bike">Bike</option>
                        <option value="scooter">Scooter</option>
                        <option value="car">Car</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>VEHICLE NO</label>
                    <input type="text" name="vehicle_number" id="edit_vehicle_number" class="form-control">
                </div>
                <div class="form-group">
                    <label>AADHAR NO</label>
                    <input type="text" name="aadhar_number" id="edit_aadhar_number" class="form-control">
                </div>
                <div class="form-group">
                    <label>PAN NO</label>
                    <input type="text" name="pan_number" id="edit_pan_number" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>VOTER ID (OPTIONAL)</label>
                    <input type="text" name="voter_id" id="edit_voter_id" class="form-control">
                </div>

                <!-- Documents Segment -->
                <div style="grid-column: span 2; padding: 10px 0; border-bottom: 1px solid var(--border); margin: 15px 0 10px 0;">
                    <strong style="font-size: 0.85rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Update Verification Files</strong>
                </div>

                <div class="form-group">
                    <label>PROFILE PHOTO</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="profile_photo" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group">
                    <label>DRIVING LICENSE</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="edit_license" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group">
                    <label>AADHAR IMAGE</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="edit_photo_id" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group">
                    <label>PAN CARD IMAGE</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="edit_pan_card_img" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>BIKE RC DOCUMENT</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="edit_bike_document" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>

                <div style="grid-column: span 2; margin-top: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <strong style="font-size: 0.85rem; color: var(--text); text-transform: uppercase;">Manage Extra Documents</strong>
                        <button type="button" onclick="addEditDocRow()" style="background: var(--primary-light); color: var(--primary); border: none; padding: 6px 14px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 0.75rem;">
                            <i class="fas fa-plus"></i> ADD ROW
                        </button>
                    </div>
                    <div id="edit_additionalDocsContainer" style="display: flex; flex-direction: column; gap: 10px;">
                        <!-- Rows added via JS -->
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; border-top: 1px solid var(--border); padding-top: 25px;">
                <button type="submit" class="btn btn-primary" style="width:100%; height:55px; font-size: 1rem; font-weight: 800; border-radius: 14px;">
                    SAVE UPDATED PROFILE & DOCUMENTS
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for Adding Rider -->
<div id="addRiderModal" style="display:none; position:fixed; z-index:1100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter: blur(8px); padding: 20px;">
    <div style="background:var(--bg-card); padding:32px; border-radius:24px; max-width:800px; width:100%; max-height: 90vh; position:relative; overflow-y: auto; border: 1px solid var(--border); box-shadow: var(--shadow-lg);">
        <button onclick="closeAddRiderModal()" style="position:absolute; right:20px; top:20px; border:none; background:var(--bg); width:36px; height:36px; border-radius:50%; font-size:1.2rem; cursor:pointer; color:var(--text-muted); transition: all 0.2s;">&times;</button>
        <h3 style="margin-bottom: 25px; color: var(--text); display: flex; align-items: center; gap: 12px;">
            <i class="fas fa-user-plus" style="color: var(--primary);"></i> Add New Rider
        </h3>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="add_rider" value="1">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <!-- Basic Info Segment -->
                <div style="grid-column: span 2; padding: 10px 0; border-bottom: 1px solid var(--border); margin-bottom: 10px;">
                    <strong style="font-size: 0.85rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Personal Information</strong>
                </div>

                <div class="form-group">
                    <label>FULL NAME</label>
                    <input type="text" name="name" required placeholder="John Doe" class="form-control">
                </div>
                <div class="form-group">
                    <label>PHONE NUMBER</label>
                    <input type="text" name="phone" required placeholder="9876543210" class="form-control">
                </div>
                <div class="form-group">
                    <label>EMAIL ADDRESS</label>
                    <input type="email" name="email" required placeholder="john@example.com" class="form-control">
                </div>
                <div class="form-group">
                    <label>PASSWORD</label>
                    <input type="password" name="password" required placeholder="••••••••" class="form-control">
                </div>

                <!-- Vehicle Info Segment -->
                <div style="grid-column: span 2; padding: 10px 0; border-bottom: 1px solid var(--border); margin: 15px 0 10px 0;">
                    <strong style="font-size: 0.85rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Vehicle & Identity</strong>
                </div>

                <div class="form-group">
                    <label>VEHICLE TYPE</label>
                    <select name="vehicle_type" class="form-control">
                        <option value="bike">Bike</option>
                        <option value="scooter">Scooter</option>
                        <option value="car">Car</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>VEHICLE NO</label>
                    <input type="text" name="vehicle_number" placeholder="KA 01 AB 1234" class="form-control">
                </div>
                <div class="form-group">
                    <label>AADHAR NO</label>
                    <input type="text" name="aadhar_number" placeholder="1234 5678 9012" class="form-control">
                </div>
                <div class="form-group">
                    <label>PAN NO</label>
                    <input type="text" name="pan_number" placeholder="ABCDE1234F" class="form-control">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>VOTER ID (OPTIONAL)</label>
                    <input type="text" name="voter_id" placeholder="XYZ1234567" class="form-control">
                </div>

                <!-- Document Upload Section -->
                <div style="grid-column: span 2; padding: 10px 0; border-bottom: 1px solid var(--border); margin: 15px 0 10px 0;">
                    <strong style="font-size: 0.85rem; color: var(--primary); text-transform: uppercase; letter-spacing: 1px;">Upload Documents</strong>
                </div>

                <div class="form-group">
                    <label>DRIVING LICENSE</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="license" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group">
                    <label>BIKE DOCUMENT (RC)</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="bike_document" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group">
                    <label>PHOTO / ID PROOF</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="photo_id" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>
                <div class="form-group">
                    <label>PAN CARD PROOF</label>
                    <div style="padding: 10px; background: var(--bg); border: 1px solid var(--border); border-radius: 12px;">
                        <input type="file" name="pan_card_img" style="font-size: 0.75rem; color: var(--text);">
                    </div>
                </div>

                <!-- Additional Documents -->
                <div style="grid-column: span 2; padding: 10px 0; margin-top: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <strong style="font-size: 0.85rem; color: var(--text); text-transform: uppercase;">Additional Documents</strong>
                        <button type="button" onclick="addDocRow()" style="background: var(--primary-light); color: var(--primary); border: none; padding: 6px 14px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 0.75rem;">
                            <i class="fas fa-plus"></i> ADD ROW
                        </button>
                    </div>
                    <div id="additionalDocsContainer" style="display: flex; flex-direction: column; gap: 10px;">
                        <!-- Rows added via JS -->
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; border-top: 1px solid var(--border); padding-top: 25px;">
                <button type="submit" class="btn btn-primary" style="width:100%; height:55px; font-size: 1rem; font-weight: 800; border-radius: 14px; box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.2);">
                    CREATE ACCOUNT & UPLOAD ALL
                </button>
            </div>
        </form>
    </div>
</div>


<!-- Modal for Documents -->
<div id="docsModal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; backdrop-filter: blur(5px); padding: 20px;">
    <div style="background:var(--bg-card); padding:30px; border-radius:24px; max-width:800px; width:100%; max-height: 90vh; position:relative; overflow-y: auto; border: 1px solid var(--border); box-shadow: var(--shadow-lg);">
        <button onclick="closeDocs()" style="position:absolute; right:20px; top:20px; border:none; background:var(--bg); width:36px; height:36px; border-radius:50%; font-size:1.2rem; cursor:pointer; color:var(--text-muted);">&times;</button>
        <h3 style="margin-bottom: 5px; color: var(--text);">Rider Verification</h3>
        <p id="docsRiderName" style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px;">Review documents for John Doe</p>
        
        <div id="docsContent" style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Loaded via AJAX -->
        </div>
    </div>
</div>

<script>
function filterRiders() {
    let input = document.getElementById('riderSearch');
    let filter = input.value.toLowerCase();
    let status = document.getElementById('statusFilter').value.toLowerCase();
    let rows = document.getElementById('ridersTable').getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        let name = rows[i].cells[0].innerText.toLowerCase();
        let contact = rows[i].cells[1].innerText.toLowerCase();
        let rowStatus = rows[i].querySelector('select').value.toLowerCase();
        
        let matchesSearch = name.includes(filter) || contact.includes(filter);
        let matchesStatus = status === "" || rowStatus === status;

        if (matchesSearch && matchesStatus) {
            rows[i].style.display = "";
        } else {
            rows[i].style.display = "none";
        }
    }
}

function viewDocs(riderId, riderName) {
    document.getElementById('docsModal').style.display = 'flex';
    document.getElementById('docsRiderName').innerText = 'Review documents for ' + riderName;
    document.getElementById('docsContent').innerHTML = '<div style="text-align:center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #10b981"></i></div>';
    
    fetch('/admin/ajax_rider_docs.php?rider_id=' + riderId)
        .then(response => response.json())
        .then(data => {
            let html = '';
            if(!data || data.length === 0) {
                html = '<div style="text-align:center; padding: 40px; color: #94a3b8;"><i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 10px; display: block;"></i><p>No documents uploaded yet.</p></div>';
            } else {
                data.forEach(doc => {
                    const statusColors = { 'pending': '#f59e0b', 'verified': '#10b981', 'rejected': '#ef4444' };
                    const statusColor = statusColors[doc.status] || '#64748b';
                    
                    html += `
                        <div style="display: flex; gap: 20px; padding: 20px; background: var(--bg); border-radius: 16px; border: 1px solid var(--border);">
                            <div style="flex-shrink: 0; width: 240px; height: 160px; background: var(--bg-card); border-radius: 12px; overflow: hidden; border: 1px solid var(--border);">
                                <a href="/uploads/rider_docs/${doc.file_path}" target="_blank">
                                    <img src="/uploads/rider_docs/${doc.file_path}" style="width: 100%; height: 100%; object-fit: cover;">
                                </a>
                            </div>
                            <div style="flex-grow: 1; display: flex; flex-direction: column;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                                    <div>
                                        <h4 style="margin-bottom: 4px; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; color: var(--text-muted);">${doc.doc_type.replace('_', ' ')}</h4>
                                        <div style="display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; background: ${statusColor}20; color: ${statusColor}; border: 1px solid ${statusColor}40;">
                                            ${doc.status.toUpperCase()}
                                        </div>
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-light);">Uploaded: ${new Date(doc.uploaded_at).toLocaleDateString()}</div>
                                </div>
                                
                                ${doc.rejection_reason ? `<p style="font-size: 0.85rem; color: #ef4444; margin-bottom: 15px; padding: 8px; background: rgba(239, 68, 68, 0.1); border-radius: 8px; border: 1px solid rgba(239, 68, 68, 0.2);"><strong>Reason:</strong> ${doc.rejection_reason}</p>` : ''}
                                
                                <div style="margin-top: auto; display: flex; gap: 10px;">
                                    <button onclick="updateDocStatus(${riderId}, ${doc.id}, 'verified')" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.85rem; height: auto; flex: 1;">APPROVE</button>
                                    <button onclick="rejectDoc(${riderId}, ${doc.id})" class="btn btn-outline" style="padding: 8px 16px; font-size: 0.85rem; height: auto; flex: 1; border-color: #ef4444; color: #ef4444;">REJECT</button>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            document.getElementById('docsContent').innerHTML = html;
        });
}

function updateDocStatus(riderId, docId, status, reason = '') {
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('doc_id', docId);
    formData.append('status', status);
    formData.append('reason', reason);

    fetch('/admin/ajax_rider_docs.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            viewDocs(riderId, ''); // Reload docs view
        }
    });
}

function rejectDoc(riderId, docId) {
    const reason = prompt("Enter reason for rejection:");
    if (reason) {
        updateDocStatus(riderId, docId, 'rejected', reason);
    }
}

function closeDocs() {
    document.getElementById('docsModal').style.display = 'none';
}

function openAddRiderModal() {
    document.getElementById('addRiderModal').style.display = 'flex';
    const container = document.getElementById('additionalDocsContainer');
    if (container.children.length === 0) {
        addDocRow();
    }
}

function closeAddRiderModal() {
    document.getElementById('addRiderModal').style.display = 'none';
}

function openEditRiderModal(riderId) {
    document.getElementById('editRiderModal').style.display = 'flex';
    // Fetch rider data
    fetch('/admin/ajax_get_rider.php?id=' + riderId)
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                closeEditRiderModal();
                return;
            }
            document.getElementById('edit_rider_id').value = data.id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_phone').value = data.phone;
            document.getElementById('edit_email').value = data.email;
            document.getElementById('edit_status').value = data.status;
            document.getElementById('edit_vehicle_type').value = data.vehicle_type;
            document.getElementById('edit_vehicle_number').value = data.vehicle_number || '';
            document.getElementById('edit_aadhar_number').value = data.aadhar_number || '';
            document.getElementById('edit_pan_number').value = data.pan_number || '';
            document.getElementById('edit_voter_id').value = data.voter_id || '';
        });
}

function closeEditRiderModal() {
    document.getElementById('editRiderModal').style.display = 'none';
}

function addEditDocRow() {
    const container = document.getElementById('edit_additionalDocsContainer');
    const div = document.createElement('div');
    div.style.display = 'grid';
    div.style.gridTemplateColumns = '1fr 1fr auto';
    div.style.gap = '10px';
    div.style.alignItems = 'center';
    div.style.padding = '12px';
    div.style.background = 'var(--bg)';
    div.style.borderRadius = '12px';
    div.style.border = '1px solid var(--border)';
    
    div.innerHTML = `
        <input type="text" name="add_doc_names[]" placeholder="Doc Name (e.g. Insurance)" style="padding:8px; border-radius:8px; border:1px solid var(--border); font-size:0.8rem; background: var(--bg-card); color: var(--text);">
        <input type="file" name="add_doc_files[]" style="font-size:0.75rem; color: var(--text);">
        <button type="button" onclick="this.parentElement.remove()" style="border:none; background:none; color:#ef4444; cursor:pointer; font-size: 1rem;"><i class="fas fa-trash"></i></button>
    `;
    container.appendChild(div);
}

function addDocRow() {
    const container = document.getElementById('additionalDocsContainer');
    const div = document.createElement('div');
    div.style.display = 'grid';
    div.style.gridTemplateColumns = '1fr 1fr auto';
    div.style.gap = '10px';
    div.style.alignItems = 'center';
    div.style.padding = '12px';
    div.style.background = 'var(--bg)';
    div.style.borderRadius = '12px';
    div.style.border = '1px solid var(--border)';
    
    div.innerHTML = `
        <input type="text" name="add_doc_names[]" placeholder="Doc Name (e.g. Insurance)" style="padding:8px; border-radius:8px; border:1px solid var(--border); font-size:0.8rem; background: var(--bg-card); color: var(--text);">
        <input type="file" name="add_doc_files[]" style="font-size:0.75rem; color: var(--text);">
        <button type="button" onclick="this.parentElement.remove()" style="border:none; background:none; color:#ef4444; cursor:pointer; font-size: 1rem;"><i class="fas fa-trash"></i></button>
    `;
    container.appendChild(div);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
