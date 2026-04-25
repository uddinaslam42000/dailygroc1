<?php
$pageTitle = 'Retails Network Management';
require_once __DIR__ . '/includes/header.php';

// Handle Merchant CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crud_action'])) {
    $action = $_POST['crud_action'];
    $vid = $_POST['id'] ?? null;
    $status = $_POST['status'] ?? '';

    try {
        if ($action === 'create' || $action === 'update') {
            $s_name = $_POST['shop_name'] ?? '';
            $o_name = $_POST['owner_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $addr = $_POST['address'] ?? '';
            $status = $_POST['status'] ?? ($action === 'create' ? 'pending' : '');

            // Financials
            $bank = $_POST['bank_name'] ?? '';
            $acc_no = $_POST['account_no'] ?? '';
            $acc_hold = $_POST['account_holder'] ?? '';
            $ifsc = $_POST['ifsc_code'] ?? '';
            $upi = $_POST['upi_id'] ?? '';

            // Docs
            $gst = $_POST['gst_no'] ?? '';
            $pan = $_POST['pan_no'] ?? '';
            $aadhar = $_POST['aadhar_no'] ?? '';
            
            // Expiry Alerts
            $gst_exp = !empty($_POST['gst_expiry']) ? $_POST['gst_expiry'] : null;
            $uid_exp = !empty($_POST['uid_expiry']) ? $_POST['uid_expiry'] : null;

            if ($action === 'create') {
                $pass = password_hash($_POST['password'] ?: '123456', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO dg_vendors (shop_name, owner_name, email, password, phone, address, status, bank_name, account_no, account_holder, ifsc_code, upi_id, gst_number, pan_number, aadhar_number, gst_expiry, uid_expiry, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$s_name, $o_name, $email, $pass, $phone, $addr, $status, $bank, $acc_no, $acc_hold, $ifsc, $upi, $gst, $pan, $aadhar, $gst_exp, $uid_exp]);
                $msg = "New Merchant: $s_name successfully onboarded!";
            } else {
                $sql = "UPDATE dg_vendors SET shop_name=?, owner_name=?, email=?, phone=?, address=?, status=?, bank_name=?, account_no=?, account_holder=?, ifsc_code=?, upi_id=?, gst_number=?, pan_number=?, aadhar_number=?, gst_expiry=?, uid_expiry=? ";
                $params = [$s_name, $o_name, $email, $phone, $addr, $status, $bank, $acc_no, $acc_hold, $ifsc, $upi, $gst, $pan, $aadhar, $gst_exp, $uid_exp];
                
                if (!empty($_POST['password'])) {
                    $sql .= ", password=? ";
                    $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
                }
                
                $sql .= " WHERE id=?";
                $params[] = $vid;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $msg = "Merchant #$vid identity updated!";
            }
        }
 elseif ($action === 'quick_status') {
            $pdo->prepare("UPDATE dg_vendors SET status = ? WHERE id = ?")->execute([$status, $vid]);
            $msg = "Settlement status updated to " . strtoupper($status);
        }
    } catch (Exception $e) {
        $msg = "Error: " . $e->getMessage();
    }
}

// Fetch Vendors
$vendors = $pdo->query("SELECT * FROM dg_vendors ORDER BY created_at DESC")->fetchAll();
?>

<div class="admin-table-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 20px;">
        <div>
            <h3 style="font-weight: 800; font-size: 1.5rem; color: #fff;">Managed Merchants</h3>
            <p style="color: #64748b; font-size: 0.85rem;">Global retail network oversight & control center</p>
        </div>
        <button onclick="openMerchantModal()" class="btn btn-primary" style="padding: 12px 24px; border-radius: 12px; font-weight: 800; text-transform: uppercase; font-size: 0.8rem; box-shadow: 0 10px 25px rgba(52, 152, 219, 0.2);">
            <i class="fas fa-plus"></i> Manual Onboard
        </button>
    </div>

    <?php if (isset($msg)): ?>
        <div class="alert anim-down" style="padding: 15px; border-radius: 12px; margin-bottom: 30px; background: rgba(52, 152, 219, 0.1); border: 1px solid rgba(52, 152, 219, 0.2); color: #3498db; font-weight: 600;">
            <i class="fas fa-info-circle"></i> <?= $msg ?>
        </div>
    <?php endif; ?>

    <table class="admin-table">
        <thead>
            <tr style="text-align: left; border-bottom: 1px solid rgba(255,255,255,0.05);">
                <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Identity</th>
                <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Contact Data</th>
                <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Compliance</th>
                <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Financials</th>
                <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase;">Status</th>
                <th style="padding: 15px; color: #64748b; font-size: 0.75rem; text-transform: uppercase; text-align: right;">Registry Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($vendors as $v): ?>
            <tr style="border-bottom: 1px solid rgba(255,255,255,0.02); transition: background 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.01)'" onmouseout="this.style.background='transparent'">
                <td style="padding: 20px;">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 45px; height: 45px; border-radius: 12px; background: linear-gradient(135deg, var(--primary) 0%, #1e293b 100%); display: flex; justify-content: center; align-items: center; font-weight: 900; color: #fff; font-size: 1.1rem; box-shadow: 0 5px 15px rgba(0,0,0,0.2);">
                            <?= substr($v['shop_name'], 0, 1) ?>
                        </div>
                        <div>
                            <div style="font-weight: 700; color: #fff;"><?= htmlspecialchars((string)($v['shop_name'] ?? '')) ?></div>
                            <div style="font-size: 0.7rem; color: #3498db; font-weight: 800;">REG_ID: #<?= str_pad($v['id'], 4, '0', STR_PAD_LEFT) ?></div>
                        </div>
                    </div>
                </td>
                <td style="padding: 20px;">
                    <div style="font-weight: 600; color: #fff; font-size: 0.9rem;"><?= htmlspecialchars((string)($v['owner_name'] ?? '')) ?></div>
                    <div style="font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars((string)($v['phone'] ?? '')) ?></div>
                    <div style="font-size: 0.7rem; color: #94a3b8;"><?= htmlspecialchars((string)($v['email'] ?? '')) ?></div>
                </td>
                <td style="padding: 20px;">
                    <div style="display: flex; gap: 6px; flex-wrap: wrap; position: relative;">
                        <?php 
                            $nearExpiry = false;
                            $daysRemaining = 0;
                            if (!empty($v['gst_expiry'])) {
                                $rem = (strtotime($v['gst_expiry']) - time()) / 86400;
                                if ($rem <= 30) { $nearExpiry = true; $daysRemaining = round($rem); }
                            }
                            if (!$nearExpiry && !empty($v['uid_expiry'])) {
                                $rem = (strtotime($v['uid_expiry']) - time()) / 86400;
                                if ($rem <= 30) { $nearExpiry = true; $daysRemaining = round($rem); }
                            }
                        ?>
                        
                        <span class="compliance-toggle" 
                              data-label="GST" 
                              data-value="<?= htmlspecialchars((string)($v['gst_number'] ?? 'N/A')) ?>"
                              data-orig-bg="<?= $v['gst_number'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>"
                              data-orig-color="<?= $v['gst_number'] ? '#10b981' : '#ef4444' ?>"
                              onclick="toggleCompliance(this)"
                              style="cursor: pointer; font-size: 0.6rem; font-weight: 800; background: <?= $v['gst_number'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>; color: <?= $v['gst_number'] ? '#10b981' : '#ef4444' ?>; padding: 4px 8px; border-radius: 6px; transition: all 0.2s; border: 1px solid rgba(255,255,255,0.05);">GST</span>
                        
                        <span class="compliance-toggle" 
                              data-label="PAN" 
                              data-value="<?= htmlspecialchars((string)($v['pan_number'] ?? 'N/A')) ?>"
                              data-orig-bg="<?= $v['pan_number'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>"
                              data-orig-color="<?= $v['pan_number'] ? '#10b981' : '#ef4444' ?>"
                              onclick="toggleCompliance(this)"
                              style="cursor: pointer; font-size: 0.6rem; font-weight: 800; background: <?= $v['pan_number'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>; color: <?= $v['pan_number'] ? '#10b981' : '#ef4444' ?>; padding: 4px 8px; border-radius: 6px; transition: all 0.2s; border: 1px solid rgba(255,255,255,0.05);">PAN</span>
                        
                        <span class="compliance-toggle" 
                              data-label="UID" 
                              data-value="<?= htmlspecialchars((string)($v['aadhar_number'] ?? 'N/A')) ?>"
                              data-orig-bg="<?= $v['aadhar_number'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>"
                              data-orig-color="<?= $v['aadhar_number'] ? '#10b981' : '#ef4444' ?>"
                              onclick="toggleCompliance(this)"
                              style="cursor: pointer; font-size: 0.6rem; font-weight: 800; background: <?= $v['aadhar_number'] ? 'rgba(16,185,129,0.1)' : 'rgba(239,68,68,0.1)' ?>; color: <?= $v['aadhar_number'] ? '#10b981' : '#ef4444' ?>; padding: 4px 8px; border-radius: 6px; transition: all 0.2s; border: 1px solid rgba(255,255,255,0.05);">UID</span>

                        <?php if ($nearExpiry): ?>
                            <div class="expiry-alert pulse" title="Near Expiry: <?= $daysRemaining ?> days left" style="position: absolute; -top: 10px; -right: 15px; background: #ef4444; color: #fff; border-radius: 50%; width: 14px; height: 14px; display: flex; justify-content: center; align-items: center; font-size: 0.6rem; border: 2px solid #0f172a; cursor: help;">
                                <i class="fas fa-exclamation"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($v['shop_logo'])): ?>
                    <div style="margin-top: 8px;">
                        <button onclick="viewMerchantImage('<?= $v['shop_logo'] ?>')" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6; border: none; font-size: 0.6rem; font-weight: 800; padding: 3px 6px; border-radius: 4px; cursor: pointer; display: flex; align-items: center; gap: 3px;">
                            <i class="fas fa-image"></i> LOGO
                        </button>
                    </div>
                    <?php endif; ?>
                </td>
                <td style="padding: 20px;">
                    <div style="font-weight: 800; color: #3498db; font-size: 1rem;">₹<?= number_format($v['wallet_balance'], 2) ?></div>
                    <div style="font-size: 0.65rem; color: #64748b; text-transform: uppercase;">Escrow Balance</div>
                </td>
                <td style="padding: 20px;">
                    <span class="badge" style="background: <?= $v['status'] == 'approved' ? 'rgba(16, 185, 129, 0.1)' : ($v['status'] == 'active' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(241, 196, 15, 0.1)') ?>; color: <?= $v['status'] == 'approved' || $v['status'] == 'active' ? '#10b981' : '#f1c40f' ?>;">
                        <?= strtoupper($v['status']) ?>
                    </span>
                </td>
                <td style="padding: 20px; text-align: right;">
                    <div style="display: flex; gap: 8px; justify-content: flex-end;">
                        <button onclick='openMerchantModal(<?= json_encode($v) ?>)' class="btn btn-sm" style="background: rgba(255,255,255,0.05); color: #fff; padding: 8px 12px; border-radius: 8px;"><i class="fas fa-edit"></i> Edit</button>
                        <a href="products.php?vendor_id=<?= $v['id'] ?>" class="btn btn-sm" style="background: rgba(52, 152, 219, 0.1); color: #3498db; padding: 8px 12px; border-radius: 8px;"><i class="fas fa-cubes"></i> Inventory</a>
                        
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="id" value="<?= $v['id'] ?>">
                            <input type="hidden" name="crud_action" value="quick_status">
                            <?php if ($v['status'] === 'blocked'): ?>
                                <button name="status" value="active" type="submit" class="btn btn-sm" style="background: rgba(16,185,129,0.1); color: #10b981;"><i class="fas fa-undo"></i></button>
                            <?php else: ?>
                                <button name="status" value="blocked" type="submit" class="btn btn-sm" style="background: rgba(239,68,68,0.1); color: #ef4444;"><i class="fas fa-ban"></i></button>
                            <?php endif; ?>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Onboard/Edit Merchant Modal -->
<div id="merchantModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.85); backdrop-filter:blur(10px); z-index:1000; align-items:center; justify-content:center; padding: 20px;">
    <div class="card" style="max-width:950px; width:100%; max-height:90vh; overflow-y:auto; border: 1px solid rgba(255,255,255,0.05); box-shadow: 0 25px 50px rgba(0,0,0,0.5);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 20px;">
            <h3 id="modalTitle" style="font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #fff;">Identity Management</h3>
            <button onclick="closeMerchantModal()" style="background:none; border:none; color:#64748b; font-size:1.5rem; cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>

        <form method="POST" id="merchantForm">
            <input type="hidden" name="id" id="formId">
            <input type="hidden" name="crud_action" id="formAction" value="create">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px;">
                <!-- Main Identity -->
                <div>
                    <h5 style="color: #3498db; font-weight: 800; margin-bottom: 20px; text-transform: uppercase; font-size: 0.75rem;">1. Business Credentials</h5>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Shop Entity Name</label>
                            <input type="text" name="shop_name" id="formShopName" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Lead Contact Name</label>
                            <input type="text" name="owner_name" id="formOwnerName" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Email Identifier</label>
                            <input type="email" name="email" id="formEmail" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                        <div>
                            <label id="passLabel" style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Security Key</label>
                            <input type="password" name="password" id="formPassword" placeholder="Leave blank to keep" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 25px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Phone Nexus</label>
                            <input type="text" name="phone" id="formPhone" required style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Merchant Status</label>
                            <select name="status" id="formStatus" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                                <option value="active">ACTIVE</option>
                                <option value="pending">PENDING</option>
                                <option value="blocked">BLOCKED</option>
                            </select>
                        </div>
                    </div>

                    <h5 style="color: #3498db; font-weight: 800; margin-bottom: 20px; text-transform: uppercase; font-size: 0.75rem;">2. Compliance Documentation</h5>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">GSTIN & Expiry</label>
                            <div style="display: flex; gap: 5px;">
                                <input type="text" name="gst_no" id="formGst" placeholder="Tax Identity" style="flex: 2; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                                <input type="date" name="gst_expiry" id="formGstExpiry" style="flex: 1; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; font-size: 0.7rem;">
                            </div>
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">PAN Card</label>
                            <input type="text" name="pan_no" id="formPan" placeholder="Legal Identity" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">AUID (Aadhar) & Expiry</label>
                        <div style="display: flex; gap: 5px;">
                            <input type="text" name="aadhar_no" id="formAadhar" placeholder="Unique Identity (12 Digits)" style="flex: 2; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                            <input type="date" name="uid_expiry" id="formUidExpiry" style="flex: 1; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; font-size: 0.7rem;">
                        </div>
                    </div>
                </div>

                <!-- Financials & Address -->
                <div>
                    <h5 style="color: #10b981; font-weight: 800; margin-bottom: 20px; text-transform: uppercase; font-size: 0.75rem;">3. Settlement Nexus (Financials)</h5>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Beneficiary Bank</label>
                            <input type="text" name="bank_name" id="formBank" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Beneficiary Account</label>
                            <input type="text" name="account_no" id="formAccNo" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">IFSC Code</label>
                            <input type="text" name="ifsc_code" id="formIfsc" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Direct UPI ID</label>
                            <input type="text" name="upi_id" id="formUpi" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff;">
                        </div>
                    </div>

                    <div style="margin-bottom: 25px;">
                        <label style="display: block; margin-bottom: 8px; color: #94a3b8; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Holdings Address</label>
                        <textarea name="address" id="formAddress" rows="3" style="width: 100%; padding: 12px; background: #0f172a; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; color: #fff; resize:none;"></textarea>
                    </div>

                    <div style="padding: 20px; background: rgba(52,152,219,0.05); border-radius: 15px; border: 1px solid rgba(52,152,219,0.1);">
                        <p style="font-size: 0.75rem; color: #64748b; line-height: 1.6; margin: 0;">
                            <i class="fas fa-info-circle" style="color: #3498db;"></i> Professional onboarding ensures a secure retail environment. Please verify all legal identity documents (GST/PAN) against Physical records before approval.
                        </p>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 15px; margin-top: 40px;">
                <button type="submit" class="btn btn-primary" style="flex: 3; height: 60px; font-weight: 800; text-transform: uppercase; border-radius: 18px; box-shadow: 0 10px 30px rgba(52, 152, 219, 0.2);">Commit Registry Changes</button>
                <button type="button" onclick="closeMerchantModal()" class="btn" style="flex: 1; background: rgba(255,255,255,0.05); color: #fff; border-radius: 18px;">Discard</button>
            </div>
        </form>
    </div>
</div>

<!-- Doc/Image Viewer Modal -->
<div id="imageModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.9); z-index:2000; align-items:center; justify-content:center; padding: 40px;" onclick="this.style.display='none'">
    <img id="modalImg" src="" style="max-width:100%; max-height:100%; border-radius:15px; box-shadow: 0 0 50px rgba(0,0,0,0.5);">
    <div style="position:absolute; top:30px; right:30px; color:#fff; font-size:2rem; cursor:pointer;"><i class="fas fa-times"></i></div>
</div>

<script>
function toggleCompliance(el) {
    const label = el.getAttribute('data-label');
    const value = el.getAttribute('data-value');
    
    if (el.innerText === label) {
        el.innerText = value;
        el.style.background = 'rgba(255,255,255,0.1)';
        el.style.color = '#fff';
        el.style.fontSize = '0.75rem';
    } else {
        el.innerText = label;
        el.style.background = el.getAttribute('data-orig-bg');
        el.style.color = el.getAttribute('data-orig-color');
        el.style.fontSize = '0.6rem';
    }
}

function viewMerchantImage(src) {
    const modal = document.getElementById('imageModal');
    const img = document.getElementById('modalImg');
    img.src = src;
    modal.style.display = 'flex';
}

function openMerchantModal(v = null) {
    const modal = document.getElementById('merchantModal');
    const title = document.getElementById('modalTitle');
    const action = document.getElementById('formAction');
    const passLabel = document.getElementById('passLabel');
    const id = document.getElementById('formId');

    // Show modal
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (v) {
        title.innerText = 'Sync Merchant Registry';
        action.value = 'update';
        id.value = v.id;
        passLabel.innerText = 'Rotate Access Key';
        
        document.getElementById('formShopName').value = v.shop_name || '';
        document.getElementById('formOwnerName').value = v.owner_name || '';
        document.getElementById('formEmail').value = v.email || '';
        document.getElementById('formPhone').value = v.phone || '';
        document.getElementById('formAddress').value = v.address || '';
        document.getElementById('formStatus').value = v.status || '';
        
        document.getElementById('formBank').value = v.bank_name || '';
        document.getElementById('formAccNo').value = v.account_no || '';
        document.getElementById('formIfsc').value = v.ifsc_code || '';
        document.getElementById('formUpi').value = v.upi_id || '';
        
        document.getElementById('formGst').value = v.gst_number || '';
        document.getElementById('formPan').value = v.pan_number || '';
        document.getElementById('formAadhar').value = v.aadhar_number || '';
        document.getElementById('formGstExpiry').value = v.gst_expiry || '';
        document.getElementById('formUidExpiry').value = v.uid_expiry || '';
    } else {
        title.innerText = 'New Merchant Onboarding';
        action.value = 'create';
        id.value = '';
        passLabel.innerText = 'Initial Access Key';
        document.getElementById('merchantForm').reset();
        document.getElementById('formGstExpiry').value = '';
        document.getElementById('formUidExpiry').value = '';
    }
}

function closeMerchantModal() {
    document.getElementById('merchantModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close on outside click
window.onclick = function(event) {
    const modal = document.getElementById('merchantModal');
    if (event.target == modal) {
        closeMerchantModal();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
