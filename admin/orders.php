<?php
require_once __DIR__ . '/../includes/config.php';

// Handle status update
if (isset($_POST['update_status'])) {
    $stmt = $pdo->prepare("UPDATE dg_orders SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['order_id']]);
    header('Location: /admin/orders.php?msg=Status updated');
    exit;
}

$pageTitle = 'Orders';
require_once __DIR__ . '/includes/header.php';

$typeFilter = $_GET['type'] ?? 'all';

$query = "SELECT o.*, u.name as customer_name FROM dg_orders o LEFT JOIN dg_users u ON o.user_id = u.id";
if ($typeFilter !== 'all') {
    $query .= " WHERE o.order_type = " . $pdo->quote($typeFilter);
}
$query .= " ORDER BY o.id DESC";

$orders = $pdo->query($query)->fetchAll();
?>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
            <h3>Manage Orders</h3>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="?type=all" class="btn <?= $typeFilter === 'all' ? 'btn-primary' : 'btn-outline' ?> btn-sm">All</a>
            <a href="?type=delivery" class="btn <?= $typeFilter === 'delivery' ? 'btn-primary' : 'btn-outline' ?> btn-sm">🚚 Delivery</a>
            <a href="?type=counter" class="btn <?= $typeFilter === 'counter' ? 'btn-primary' : 'btn-outline' ?> btn-sm">🏪 Counter</a>
        </div>
        <div style="display: flex; gap: 12px; align-items: center;">
            <div class="header-search">
                <input type="text" id="orderSearch" onkeyup="filterOrders()" placeholder="Order # or Name..." class="form-control" style="width: 200px; padding: 10px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
            </div>
            <select id="statusFilter" onchange="filterOrders()" class="form-control" style="padding: 10px; border-radius: 12px; width: 140px; border: 1px solid #e2e8f0;">
                <option value="">All Statuses</option>
                <option value="placed">Placed</option>
                <option value="packed">Packed</option>
                <option value="on_way">On Way</option>
                <option value="delivered">Delivered</option>
            </select>
        </div>
    </div>
    <table class="admin-table" id="ordersTable">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Order Value</th>
                <th>Rider Pay</th>
                <th>Status</th>
                <th>Rider</th>
                <th>Payment</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td>
                    <strong><?= $o['invoice_number'] ?: $o['order_number'] ?></strong>
                    <?php if($o['order_type'] === 'counter'): ?>
                        <br><span class="badge badge-success" style="font-size:0.6rem;">Shop Bill</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($o['customer_name'] ?? 'Walk-in Customer') ?></td>
                <td><span style="font-weight:700;">₹<?= number_format($o['grand_total'], 2) ?></span></td>
                <td>
                    <?php if($o['order_type'] === 'delivery'): ?>
                        <span style="color:var(--primary); font-weight:700;">₹<?= number_format($o['rider_earnings'], 2) ?></span>
                    <?php else: ?>
                        <span style="color:#94a3b8;">N/A</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex; flex-direction:column; gap:5px;">
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                            <select name="status" onchange="this.form.submit()" class="form-control badge badge-<?= $o['status'] == 'delivered' ? 'success' : ($o['status'] == 'assigned' ? 'info' : ($o['status'] == 'cancelled' ? 'danger' : 'warning')) ?>" style="padding: 4px 8px; font-size: 0.75rem; border: none; cursor: pointer; height: auto;">
                                <?php foreach(['placed','assigned','packed','picked_up','on_way','arrived','delivered','cancelled'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $o['status'] == $st ? 'selected' : '' ?> style="color: black;"><?= strtoupper(str_replace('_', ' ', $st)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <?php if($o['status'] == 'placed'): ?>
                            <button onclick="openAssignModal(<?= $o['id'] ?>, '<?= $o['order_number'] ?>')" class="btn btn-primary btn-sm" style="font-size:0.7rem; padding:4px;">Assign Rider</button>
                        <?php endif; ?>
                    </div>
                </td>
                <td>
                    <?php if($o['order_type'] === 'delivery'): ?>
                        <?php if($o['rider_id']): 
                            $rst = $pdo->prepare("SELECT name FROM dg_riders WHERE id = ?");
                            $rst->execute([$o['rider_id']]);
                            $rnm = $rst->fetchColumn();
                        ?>
                            <span style="font-size:0.85rem; font-weight:600;"><?= htmlspecialchars($rnm ?: 'Unknown') ?></span>
                        <?php else: ?>
                            <span style="color:#94a3b8; font-size:0.85rem;">Not Assigned</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:#94a3b8; font-size:0.85rem;">N/A</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-info"><?= strtoupper($o['payment_method']) ?></span></td>
                <td><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
                <td>
                    <a href="/admin/order_details.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">👁️ View</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Assign Rider Modal -->
<div id="assignModal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">
    <div style="background:white; padding:30px; border-radius:20px; max-width:450px; width:100%; position:relative; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
        <button onclick="closeAssignModal()" style="position:absolute; right:20px; top:20px; border:none; background:none; font-size:1.5rem; cursor:pointer; color:#94a3b8;">&times;</button>
        <h4 style="font-size:1.25rem; font-weight:700; color:#1e293b; margin-bottom:5px;">Assign Rider</h4>
        <p id="assignOrderNo" style="color:#64748b; font-size:0.9rem; margin-bottom:20px;">Order #</p>
        
        <div style="margin-bottom:20px;">
            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:8px; color:#475569;">Select Available Rider</label>
            <div id="ridersList" style="max-height:300px; overflow-y:auto; display:flex; flex-direction:column; gap:10px;">
                <!-- Loaded via AJAX -->
            </div>
        </div>
        
        <input type="hidden" id="assignOrderId">
        <button id="confirmAssignBtn" onclick="processAssignment()" class="btn btn-primary" style="width:100%; padding:14px; border-radius:12px; font-weight:700; display:none;">Confirm Assignment</button>
    </div>
</div>

<script>
let selectedRiderId = null;

function openAssignModal(orderId, orderNo) {
    document.getElementById('assignOrderId').value = orderId;
    document.getElementById('assignOrderNo').innerText = 'Assigning Rider for Order: ' + orderNo;
    document.getElementById('assignModal').style.display = 'flex';
    document.getElementById('ridersList').innerHTML = '<p style="text-align:center; padding:20px; color:#64748b;">Finding online riders...</p>';
    document.getElementById('confirmAssignBtn').style.display = 'none';
    selectedRiderId = null;
    
    fetch('/admin/api/riders_available.php')
        .then(r => r.json())
        .then(data => {
            if(data.length === 0) {
                document.getElementById('ridersList').innerHTML = '<div style="text-align:center; padding:30px;"><div style="font-size:2rem; margin-bottom:10px;">📴</div><p style="color:#64748b;">No riders are currently online.</p></div>';
            } else {
                let html = '';
                data.forEach(r => {
                    html += `
                        <div class="rider-select-item" onclick="selectRider(this, ${r.id})" style="padding:12px; border:2px solid #f1f5f9; border-radius:14px; cursor:pointer; display:flex; align-items:center; gap:12px; transition:all 0.2s;">
                            <div style="width:40px; height:40px; border-radius:10px; background:#e0f2fe; color:#0ea5e9; display:flex; align-items:center; justify-content:center; font-weight:700;">${r.name.charAt(0)}</div>
                            <div style="flex-grow:1;">
                                <div style="font-weight:600; font-size:0.95rem; color:#1e293b;">${r.name}</div>
                                <div style="font-size:0.75rem; color:#64748b;">${r.vehicle_type.toUpperCase()} • ${r.phone}</div>
                            </div>
                            <div class="check-icon" style="opacity:0; color:#10b981;"><i class="fas fa-check-circle"></i></div>
                        </div>
                    `;
                });
                document.getElementById('ridersList').innerHTML = html;
            }
        });
}

function selectRider(el, id) {
    document.querySelectorAll('.rider-select-item').forEach(item => {
        item.style.borderColor = '#f1f5f9';
        item.style.background = 'white';
        item.querySelector('.check-icon').style.opacity = '0';
    });
    el.style.borderColor = '#10b981';
    el.style.background = '#f0fdf4';
    el.querySelector('.check-icon').style.opacity = '1';
    
    selectedRiderId = id;
    document.getElementById('confirmAssignBtn').style.display = 'block';
}

function closeAssignModal() {
    document.getElementById('assignModal').style.display = 'none';
}

function processAssignment() {
    const orderId = document.getElementById('assignOrderId').value;
    const btn = document.getElementById('confirmAssignBtn');
    btn.disabled = true;
    btn.innerText = 'Assigning...';
    
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('rider_id', selectedRiderId);
    
    fetch('/admin/api/assign_rider.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            location.reload();
        } else {
            alert('Error: ' + res.error);
            btn.disabled = false;
            btn.innerText = 'Confirm Assignment';
        }
    });
}

function filterOrders() {
    let input = document.getElementById('orderSearch');
    let filter = input.value.toLowerCase();
    let status = document.getElementById('statusFilter').value.toLowerCase();
    let rows = document.getElementById('ordersTable').getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        let orderNo = rows[i].cells[0].innerText.toLowerCase();
        let name = rows[i].cells[1].innerText.toLowerCase();
        // Since we changed the layout, status is now in a div/badge
        let rowStatusText = rows[i].cells[3].innerText.toLowerCase();
        
        let matchesSearch = orderNo.includes(filter) || name.includes(filter);
        let matchesStatus = status === "" || rowStatusText.includes(status);

        if (matchesSearch && matchesStatus) {
            rows[i].style.display = "";
        } else {
            rows[i].style.display = "none";
        }
    }
}
</script>

<style>
.rider-select-item:hover {
    border-color: #cbd5e1 !important;
    background: #f8fafc;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
