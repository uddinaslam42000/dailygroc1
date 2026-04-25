<?php
require_once __DIR__ . '/../includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $vehicle_type = $_POST['vehicle_type'] ?? '';
    $vehicle_number = $_POST['vehicle_number'] ?? '';
    $vehicle_model = $_POST['vehicle_model'] ?? '';
    $bank_name = $_POST['bank_name'] ?? '';
    $account_number = $_POST['account_number'] ?? '';
    $ifsc_code = $_POST['ifsc_code'] ?? '';

    // Simple validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "Please fill all required fields.";
    } else {
        try {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            
            $stmt = $pdo->prepare("INSERT INTO dg_riders (name, email, phone, password, vehicle_type, vehicle_number, vehicle_model, bank_name, account_number, ifsc_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $phone, $password_hash, $vehicle_type, $vehicle_number, $vehicle_model, $bank_name, $account_number, $ifsc_code]);
            
            $rider_id = $pdo->lastInsertId();

            // Handle File Uploads
            $upload_dir = '../uploads/rider_docs/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $docs = ['license', 'id_proof', 'vehicle_reg', 'photo'];
            foreach ($docs as $doc) {
                if (isset($_FILES[$doc]) && $_FILES[$doc]['error'] === UPLOAD_ERR_OK) {
                    $ext = pathinfo($_FILES[$doc]['name'], PATHINFO_EXTENSION);
                    $filename = $doc . '_' . $rider_id . '_' . time() . '.' . $ext;
                    move_uploaded_file($_FILES[$doc]['tmp_name'], $upload_dir . $filename);
                    
                    if ($doc === 'photo') {
                        $pdo->prepare("UPDATE dg_riders SET profile_photo = ? WHERE id = ?")->execute([$filename, $rider_id]);
                    } else {
                        $pdo->prepare("INSERT INTO dg_rider_documents (rider_id, doc_type, file_path) VALUES (?, ?, ?)")->execute([$rider_id, $doc, $filename]);
                    }
                }
            }

            $success = "Registration successful! Your account is pending admin approval.";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Email or Phone already registered.";
            } else {
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rider Registration | Daily Groc</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2ecc71;
            --secondary: #27ae60;
            --dark: #1a1a1a;
            --light: #ffffff;
            --grey: #f4f4f4;
            --accent: #f1c40f;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background-color: var(--dark);
            color: var(--light);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #1a1a1a 0%, #2c3e50 100%);
        }

        .container {
            width: 100%;
            max-width: 800px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border-radius: 24px;
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 2.5rem;
            background: linear-gradient(to right, #2ecc71, #f1c40f);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .header p {
            color: rgba(255, 255, 255, 0.6);
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }

        .step-indicator::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 2px;
            background: rgba(255, 255, 255, 0.1);
            z-index: 0;
        }

        .step {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--dark);
            border: 2px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 0.8rem;
            z-index: 1;
            transition: 0.3s;
            background: #1a1a1a;
        }

        .step.active {
            border-color: var(--primary);
            background: var(--primary);
            color: var(--dark);
            box-shadow: 0 0 15px var(--primary);
        }

        form .form-step {
            display: none;
        }

        form .form-step.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
        }

        .input-group input, .input-group select {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--light);
            outline: none;
            transition: 0.3s;
        }

        .input-group input:focus, .input-group select:focus {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.1);
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn-group {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }

        .btn {
            padding: 14px 28px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--dark);
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-prev {
            background: rgba(255, 255, 255, 0.1);
            color: var(--light);
        }

        .btn-prev:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid #e74c3c;
            color: #e74c3c;
        }

        .alert-success {
            background: rgba(46, 204, 113, 0.2);
            border: 1px solid #2ecc71;
            color: #2ecc71;
        }

        .file-upload {
            position: relative;
            background: rgba(255, 255, 255, 0.05);
            border: 2px dashed rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: 0.3s;
            cursor: pointer;
        }

        .file-upload:hover {
            border-color: var(--primary);
            background: rgba(46, 204, 113, 0.05);
        }

        .file-upload i {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .file-upload input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        @media (max-width: 600px) {
            .grid {
                grid-template-columns: 1fr;
            }
            .container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>DG Rider Program</h1>
        <p>Join the fastest growing delivery network</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            <br><small>You can close this page now. We will contact you soon.</small>
        </div>
    <?php else: ?>

    <div class="step-indicator">
        <div class="step active" data-step="1">1</div>
        <div class="step" data-step="2">2</div>
        <div class="step" data-step="3">3</div>
        <div class="step" data-step="4">4</div>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" id="regForm">
        <!-- Step 1: Personal Info -->
        <div class="form-step active" id="step1">
            <div class="input-group">
                <label>Full Name *</label>
                <input type="text" name="name" required placeholder="John Doe">
            </div>
            <div class="grid">
                <div class="input-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" required placeholder="john@example.com">
                </div>
                <div class="input-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" required placeholder="+91 98765 43210">
                </div>
            </div>
            <div class="input-group">
                <label>Create Password *</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <div class="btn-group">
                <span></span>
                <button type="button" class="btn btn-primary next-btn">Next Step <i class="fas fa-arrow-right"></i></button>
            </div>
        </div>

        <!-- Step 2: Vehicle Info -->
        <div class="form-step" id="step2">
            <div class="grid">
                <div class="input-group">
                    <label>Vehicle Type</label>
                    <select name="vehicle_type">
                        <option value="bike">Bike / Motorcycle</option>
                        <option value="scooter">Scooter</option>
                        <option value="bicycle">Bicycle</option>
                        <option value="ev">Electric Vehicle</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Vehicle Model</label>
                    <input type="text" name="vehicle_model" placeholder="e.g. Honda Activa">
                </div>
            </div>
            <div class="input-group">
                <label>Vehicle Registration Number</label>
                <input type="text" name="vehicle_number" placeholder="KA-01-AB-1234">
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-prev prev-btn"><i class="fas fa-arrow-left"></i> Previous</button>
                <button type="button" class="btn btn-primary next-btn">Next Step <i class="fas fa-arrow-right"></i></button>
            </div>
        </div>

        <!-- Step 3: Bank Details -->
        <div class="form-step" id="step3">
            <div class="input-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" placeholder="SBI / HDFC / ICICI">
            </div>
            <div class="grid">
                <div class="input-group">
                    <label>Account Number</label>
                    <input type="text" name="account_number" placeholder="0000 0000 0000 0000">
                </div>
                <div class="input-group">
                    <label>IFSC Code</label>
                    <input type="text" name="ifsc_code" placeholder="HDFC0001234">
                </div>
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-prev prev-btn"><i class="fas fa-arrow-left"></i> Previous</button>
                <button type="button" class="btn btn-primary next-btn">Next Step <i class="fas fa-arrow-right"></i></button>
            </div>
        </div>

        <!-- Step 4: Documents Upload -->
        <div class="form-step" id="step4">
            <div class="grid">
                <div class="input-group">
                    <label>Driving License</label>
                    <div class="file-upload">
                        <i class="fas fa-id-card"></i>
                        <p>Upload License</p>
                        <input type="file" name="license" accept="image/*,.pdf">
                    </div>
                </div>
                <div class="input-group">
                    <label>ID Proof (Aadhar/PAN)</label>
                    <div class="file-upload">
                        <i class="fas fa-file-invoice"></i>
                        <p>Upload ID Proof</p>
                        <input type="file" name="id_proof" accept="image/*,.pdf">
                    </div>
                </div>
            </div>
            <div class="grid">
                <div class="input-group">
                    <label>Vehicle Registration (RC)</label>
                    <div class="file-upload">
                        <i class="fas fa-motorcycle"></i>
                        <p>Upload RC</p>
                        <input type="file" name="vehicle_reg" accept="image/*,.pdf">
                    </div>
                </div>
                <div class="input-group">
                    <label>Profile Photo</label>
                    <div class="file-upload">
                        <i class="fas fa-camera"></i>
                        <p>Upload Selfie</p>
                        <input type="file" name="photo" accept="image/*">
                    </div>
                </div>
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-prev prev-btn"><i class="fas fa-arrow-left"></i> Previous</button>
                <button type="submit" class="btn btn-primary">Submit Application <i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </form>
    <?php endif; ?>
</div>

<script>
    const steps = document.querySelectorAll('.form-step');
    const stepIndicators = document.querySelectorAll('.step');
    const nextBtns = document.querySelectorAll('.next-btn');
    const prevBtns = document.querySelectorAll('.prev-btn');
    let currentStep = 0;

    nextBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (validateStep(currentStep)) {
                steps[currentStep].classList.remove('active');
                currentStep++;
                steps[currentStep].classList.add('active');
                updateIndicators();
            }
        });
    });

    prevBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            steps[currentStep].classList.remove('active');
            currentStep--;
            steps[currentStep].classList.add('active');
            updateIndicators();
        });
    });

    function updateIndicators() {
        stepIndicators.forEach((ind, idx) => {
            if (idx <= currentStep) {
                ind.classList.add('active');
            } else {
                ind.classList.remove('active');
            }
        });
    }

    function validateStep(step) {
        const inputs = steps[step].querySelectorAll('input[required]');
        let valid = true;
        inputs.forEach(input => {
            if (!input.value) {
                valid = false;
                input.style.borderColor = '#e74c3c';
            } else {
                input.style.borderColor = 'rgba(255, 255, 255, 0.1)';
            }
        });
        return valid;
    }

    // Highlight selected files
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const parent = this.parentElement;
                parent.querySelector('p').innerText = this.files[0].name;
                parent.style.borderColor = '#2ecc71';
                parent.style.background = 'rgba(46, 204, 113, 0.1)';
            }
        });
    });
</script>

</body>
</html>
