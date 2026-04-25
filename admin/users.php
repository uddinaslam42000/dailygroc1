<?php
$pageTitle = 'Users';
require_once __DIR__ . '/includes/header.php';

$users = $pdo->query("SELECT * FROM dg_users WHERE role = 'user' ORDER BY id DESC")->fetchAll();
?>

<div class="admin-table-container anim-up">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="back-btn" onclick="history.back()"><i class="fas fa-arrow-left"></i></button>
            <h3>Customer List</h3>
        </div>
        <button class="btn btn-primary" onclick="openUserModal()">+ New User</button>
    </div>
    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Avatar</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Joined Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr id="user-<?= $u['id'] ?>">
                <td>#<?= $u['id'] ?></td>
                <td>
                    <img src="<?= $u['profile_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($u['name']).'&background=10b981&color=fff' ?>" alt="U" style="width: 40px; height: 40px; border-radius: 12px; object-fit: cover;">
                </td>
                <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['phone']) ?></td>
                <td>
                    <span class="badge <?= ($u['status'] ?? 'active') == 'active' ? 'badge-success' : 'badge-danger' ?>" style="cursor: pointer;" onclick="toggleUserStatus(<?= $u['id'] ?>, '<?= ($u['status'] ?? 'active') == 'active' ? 'inactive' : 'active' ?>')">
                        <?= ucfirst($u['status'] ?? 'active') ?>
                    </span>
                </td>
                <td><?= date('d M, Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <div style="display: flex; gap: 8px;">
                        <button class="btn btn-outline btn-sm" title="Edit" onclick='editUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8") ?>)'>✏️</button>
                        <button class="btn btn-outline btn-sm" title="Manage" style="color: #6366f1; border-color: rgba(99, 102, 241, 0.2);"><i class="fas fa-cog"></i></button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- User Modal -->
<div id="userModal" class="modal-overlay">
    <div class="modal modal-premium" style="max-width: 500px;">
        <h2 id="modalTitle">👤 New Customer</h2>
        <form id="userForm" onsubmit="saveUser(event)">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="userId" value="">
            
            <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="premium-input-group" style="grid-column: span 2;">
                    <label>Full Name*</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" name="name" id="userName" required>
                    </div>
                </div>

                <div class="premium-input-group" style="grid-column: span 2;">
                    <label>Email Address*</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">📧</span>
                        <input type="email" name="email" id="userEmail" required>
                    </div>
                </div>

                <div class="premium-input-group">
                    <label>Phone Number</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">📞</span>
                        <input type="text" name="phone" id="userPhone">
                    </div>
                </div>

                <div class="premium-input-group">
                    <label>Status</label>
                    <select name="status" id="userStatus" style="width: 100%; border: 2px solid #f1f5f9; border-radius: 14px; padding: 12px; font-weight:600;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="premium-input-group" style="grid-column: span 2;">
                    <label id="passLabel">Password*</label>
                    <div class="premium-input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" id="userPass" placeholder="Leave empty to keep current">
                    </div>
                </div>
            </div>

            <div class="modal-actions-premium" style="margin-top: 25px;">
                <button type="button" class="btn-premium-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-premium-save" id="saveUserBtn">Save User</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUserModal() {
    document.getElementById('modalTitle').textContent = '👤 New Customer';
    document.getElementById('formAction').value = 'add';
    document.getElementById('userId').value = '';
    document.getElementById('userForm').reset();
    document.getElementById('passLabel').textContent = 'Password*';
    document.getElementById('userPass').required = true;
    document.getElementById('userModal').classList.add('active');
}

function editUser(u) {
    document.getElementById('modalTitle').textContent = '✏️ Edit Customer';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('userId').value = u.id;
    document.getElementById('userName').value = u.name;
    document.getElementById('userEmail').value = u.email;
    document.getElementById('userPhone').value = u.phone;
    document.getElementById('userStatus').value = u.status || 'active';
    document.getElementById('passLabel').textContent = 'Change Password (Optional)';
    document.getElementById('userPass').required = false;
    document.getElementById('userModal').classList.add('active');
}

function closeModal() {
    document.getElementById('userModal').classList.remove('active');
}

async function saveUser(e) {
    e.preventDefault();
    const btn = document.getElementById('saveUserBtn');
    btn.disabled = true;
    btn.innerHTML = '⌛ Saving...';

    const formData = new FormData(e.target);
    
    try {
        const res = await fetch('/admin/includes/user_actions.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        
        if (data.success) {
            showToast(data.msg, 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.msg, 'error');
            btn.disabled = false;
            btn.innerHTML = 'Save User';
        }
    } catch (err) {
        showToast('Connection error', 'error');
        btn.disabled = false;
        btn.innerHTML = 'Save User';
    }
}

async function toggleUserStatus(id, newStatus) {
    const formData = new FormData();
    formData.append('action', 'toggle_status');
    formData.append('id', id);
    formData.append('status', newStatus);

    try {
        const res = await fetch('/admin/includes/user_actions.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.msg, 'success');
            setTimeout(() => location.reload(), 500);
        }
    } catch (err) {
        showToast('Failed to update status', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
