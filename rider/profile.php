<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    header('Location: login.php');
    exit;
}

$rider = $_SESSION['rider'];
// Refresh rider data
$stmt = $pdo->prepare("SELECT * FROM dg_riders WHERE id = ?");
$stmt->execute([$rider['id']]);
$rider = $stmt->fetch();
$_SESSION['rider'] = $rider;

// Fetch documents
$stmtDocs = $pdo->prepare("SELECT * FROM dg_rider_documents WHERE rider_id = ?");
$stmtDocs->execute([$rider['id']]);
$documents = $stmtDocs->fetchAll(PDO::FETCH_UNIQUE); // Fetch with doc_type as key
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <title>Profile & Documents | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #d1fae5;
            --bg: #f8fafc;
            --surface: #ffffff;
            --text-main: #1e293b;
            --text-secondary: #64748b;
            --border: #e2e8f0;
            --radius: 16px;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        [data-theme="dark"] {
            --bg: #0f172a;
            --surface: #1e293b;
            --text-main: #f8fafc;
            --text-secondary: #94a3b8;
            --border: #334155;
            --primary-light: rgba(16, 185, 129, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; -webkit-tap-highlight-color: transparent; }
        body { background: var(--bg); color: var(--text-main); padding-bottom: 40px; transition: background 0.3s; }

        .header {
            background: var(--surface); padding: 20px; display: flex; align-items: center; gap: 15px;
            position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .back-btn {
            width: 40px; height: 40px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            background: var(--bg); border: none; cursor: pointer; color: var(--text-main);
        }

        .profile-hero {
            background: var(--surface); padding: 30px 20px; text-align: center;
            border-bottom: 1px solid var(--border);
        }
        .avatar-container {
            position: relative; width: 100px; height: 100px; margin: 0 auto 15px;
        }
        .avatar-container img {
            width: 100%; height: 100%; border-radius: 50%; object-fit: cover;
            border: 4px solid var(--primary-light);
        }
        .edit-avatar {
            position: absolute; bottom: 0; right: 0; width: 32px; height: 32px;
            background: var(--primary); color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            border: 2px solid var(--surface); cursor: pointer;
        }

        .content-tabs {
            display: flex; background: var(--surface); padding: 0 20px;
            border-bottom: 1px solid var(--border); position: sticky; top: 80px; z-index: 90;
        }
        .tab {
            padding: 15px 20px; font-weight: 600; color: var(--text-secondary);
            border-bottom: 2px solid transparent; cursor: pointer;
        }
        .tab.active { color: var(--primary); border-color: var(--primary); }

        .section { padding: 20px; display: none; }
        .section.active { display: block; }

        .card { background: var(--surface); border-radius: var(--radius); padding: 20px; margin-bottom: 20px; border: 1px solid var(--border); }
        .card-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 20px; color: var(--text-main); }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 6px; }
        .form-control {
            width: 100%; padding: 12px 16px; border-radius: 10px; border: 1px solid var(--border);
            background: var(--bg); color: var(--text-main); font-size: 0.95rem; outline: none; transition: 0.2s;
        }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-light); }
        .form-control[readonly] { opacity: 0.7; cursor: not-allowed; }

        .doc-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px; border-radius: 12px; background: var(--bg); margin-bottom: 12px;
        }
        .doc-info h4 { font-size: 0.95rem; margin-bottom: 2px; }
        .doc-status { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .status-verified { color: var(--primary); }
        .status-pending { color: var(--warning); }
        .status-rejected { color: var(--danger); }

        .btn {
            width: 100%; padding: 14px; border-radius: 12px; border: none;
            font-weight: 700; font-size: 1rem; cursor: pointer; transition: 0.2s;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-outline { background: var(--surface); border: 1px solid var(--border); color: var(--text-secondary); }

        input[type="file"] { display: none; }
    </style>
</head>
<body>

<header class="header">
    <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <h1 style="font-size: 1.25rem;">Profile & Documents</h1>
</header>

<div class="profile-hero">
    <div class="avatar-container">
        <img id="profilePreview" src="<?= $rider['profile_photo'] ? '/uploads/rider_docs/'.$rider['profile_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($rider['name']).'&background=d1fae5&color=059669' ?>" alt="Profile">
        <label for="profile_photo_input" class="edit-avatar"><i class="fas fa-camera"></i></label>
        <input type="file" id="profile_photo_input" accept="image/*" onchange="uploadProfilePhoto(this)">
    </div>
    <h2 style="font-size: 1.4rem;"><?= htmlspecialchars($rider['name']) ?></h2>
    <p style="color: var(--text-secondary); font-size: 0.9rem;">Rider ID: #RID<?= str_pad($rider['id'], 5, '0', STR_PAD_LEFT) ?></p>
</div>

<div class="content-tabs">
    <div class="tab active" onclick="switchTab(event, 'details')">Details</div>
    <div class="tab" onclick="switchTab(event, 'documents')">Documents</div>
</div>

<!-- Details Section -->
<div id="details" class="section active">
    <form id="profileForm">
        <div class="card">
            <h3 class="card-title">Personal Information</h3>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($rider['name']) ?>">
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($rider['phone']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($rider['email'] ?? '') ?>">
            </div>
        </div>

        <div class="card">
            <h3 class="card-title">Vehicle Information</h3>
            <div class="form-group">
                <label>Vehicle Type</label>
                <select name="vehicle_type" class="form-control">
                    <option value="Bike" <?= ($rider['vehicle_type'] ?? '') == 'Bike' ? 'selected' : '' ?>>Bike</option>
                    <option value="Scooter" <?= ($rider['vehicle_type'] ?? '') == 'Scooter' ? 'selected' : '' ?>>Scooter</option>
                    <option value="Car" <?= ($rider['vehicle_type'] ?? '') == 'Car' ? 'selected' : '' ?>>Car</option>
                    <option value="Bicycle" <?= ($rider['vehicle_type'] ?? '') == 'Bicycle' ? 'selected' : '' ?>>Bicycle</option>
                </select>
            </div>
            <div class="form-group">
                <label>Vehicle Number</label>
                <input type="text" name="vehicle_number" class="form-control" value="<?= htmlspecialchars($rider['vehicle_number'] ?? '') ?>" placeholder="e.g. KA 01 AB 1234">
            </div>
            <div class="form-group">
                <label>Vehicle Model</label>
                <input type="text" name="vehicle_model" class="form-control" value="<?= htmlspecialchars($rider['vehicle_model'] ?? '') ?>" placeholder="e.g. Honda Activa 6G">
            </div>
        </div>

        <div class="card">
            <h3 class="card-title">Bank Details (for Payouts)</h3>
            <div class="form-group">
                <label>Account Holder Name</label>
                <input type="text" name="account_holder" class="form-control" value="<?= htmlspecialchars($rider['account_holder'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Account Number</label>
                <input type="text" name="account_number" class="form-control" value="<?= htmlspecialchars($rider['account_number'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>IFSC Code</label>
                <input type="text" name="ifsc_code" class="form-control" value="<?= htmlspecialchars($rider['ifsc_code'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($rider['bank_name'] ?? '') ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-primary">SAVE CHANGES</button>
    </form>
</div>

<!-- Documents Section -->
<div id="documents" class="section">
    <div class="card">
        <h3 class="card-title">Required Documents</h3>
        
        <?php 
        $reqDocs = [
            'license' => 'Driving License',
            'id_proof' => 'ID Proof (Aadhar/Voter ID)',
            'vehicle_reg' => 'Vehicle Registration (RC)'
        ];
        foreach ($reqDocs as $key => $label): 
            $doc = $documents[$key] ?? null;
        ?>
        <div class="doc-item">
            <div class="doc-info">
                <h4><?= $label ?></h4>
                <?php if ($doc): ?>
                    <span class="doc-status status-<?= $doc['status'] ?>"><?= ucfirst($doc['status']) ?></span>
                <?php else: ?>
                    <span class="doc-status" style="color:var(--text-secondary)">Not Uploaded</span>
                <?php endif; ?>
            </div>
            <div class="doc-actions">
                <label for="doc_<?= $key ?>" class="btn btn-outline" style="padding: 6px 15px; font-size: 0.8rem; width: auto; cursor: pointer;">
                    <?= $doc ? 'REPLACE' : 'UPLOAD' ?>
                </label>
                <input type="file" id="doc_<?= $key ?>" onchange="uploadDocument('<?= $key ?>', this)">
            </div>
        </div>
        <?php endforeach; ?>

        <div style="margin-top: 20px; padding: 15px; background: var(--primary-light); border-radius: 12px; font-size: 0.85rem; color: var(--primary-dark);">
            <i class="fas fa-info-circle"></i> Once uploaded, our team will verify your documents within 24-48 hours.
        </div>
    </div>
</div>

<script>
    // --- Dark Mode Sync ---
    function syncTheme() {
        const savedTheme = localStorage.getItem('riderTheme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    }
    syncTheme();

    function switchTab(e, tabId) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        e.target.classList.add('active');
        document.getElementById(tabId).classList.add('active');
    }

    // Profile Form Submission
    document.getElementById('profileForm').onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'update_profile');

        fetch('ajax_rider_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                alert('Profile updated successfully!');
            } else {
                alert(data.error || 'Failed to update profile.');
            }
        });
    };

    function uploadProfilePhoto(input) {
        if (!input.files || !input.files[0]) return;
        const formData = new FormData();
        formData.append('action', 'upload_profile_photo');
        formData.append('photo', input.files[0]);

        fetch('ajax_rider_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                document.getElementById('profilePreview').src = '/uploads/rider_docs/' + data.filename;
                alert('Photo updated!');
            } else {
                alert(data.error);
            }
        });
    }

    function uploadDocument(type, input) {
        if (!input.files || !input.files[0]) return;
        const formData = new FormData();
        formData.append('action', 'upload_document');
        formData.append('doc_type', type);
        formData.append('document', input.files[0]);

        fetch('ajax_rider_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if(data.success) {
                alert('Document uploaded and is pending verification.');
                location.reload();
            } else {
                alert(data.error);
            }
        });
    }
</script>

</body>
</html>
